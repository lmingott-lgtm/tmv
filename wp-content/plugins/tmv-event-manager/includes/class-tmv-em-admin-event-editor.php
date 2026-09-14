<?php

if (!defined('ABSPATH')) {
	exit;
}

/* ===============================================================
   TMV EM ADMIN EVENT EDITOR
------------------------------------------------------------------
   Manages the editorial interface of events in the back-office
=============================================================== */

final class TMV_EM_Admin_Event_Editor {

	public const META_NOTES_TO_REVIEWER = '_tmv_notes_to_reviewer'; /* Note the Contributor addresses to the Reviewers */
	public const META_REVIEW_NOTE       = '_tmv_review_note';       /* Note the Reviewer addresses to the Contributor */

	private const META_REVIEW_NOTE_BY = '_tmv_review_note_by'; /* ID of the Reviewer who wrote the review note */
	private const META_REVIEW_NOTE_AT = '_tmv_review_note_at'; /* Timestamp of the review note */

	private static array $events_being_saved = []; /* Events currently being saved, to prevent nested save_post executions */

	/* Parsed request data, computed once per request */
	/* NOTE: $_POST cannot change while a request is being processed, so the occurrences and the venue
	   fields are parsed by the first caller and reused by the following ones */
	private static ?array $submitted_occurrences = null;
	private static ?array $submitted_venue_validation = null;

	private static array $verified_meta_boxes = []; /* Nonce verification results, computed once per meta box */


	/* REGISTER THE META BOXES, THE ADMIN ASSETS, THE VALIDATION FILTERS, AND THE SAVE ROUTINE */
	public static function init(): void {
		add_action('add_meta_boxes', [__CLASS__, 'add_meta_boxes']);

		add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_assets']);

		/* Deferred notices, each of them consumed once and then discarded */
		add_action('admin_notices', [__CLASS__, 'show_publish_validation_notice']);
		add_action('admin_notices', [__CLASS__, 'show_review_note_required_notice']);
		add_action('admin_notices', [__CLASS__, 'show_occurrences_not_saved_notice']);

		add_action('transition_post_status', [__CLASS__, 'clear_editorial_flags_on_final_status'], 10, 3);

		/* Both filters run before the post row is written, so they can still alter or block it */
		add_filter('wp_insert_post_data', [__CLASS__, 'validate_admin_submission_before_save'], 15, 2);
		add_filter('wp_insert_post_data', [__CLASS__, 'prevent_incomplete_publication_before_save'], 20, 2);

		add_action('save_post_' . TMV_EM_Event_Types::CPT, [__CLASS__, 'save_admin_meta_boxes'], 10, 1);
	}


	/* RETURN THE CONFIGURATION OF EVERY CUSTOM META BOX RENDERED IN THE EVENT EDITOR */
	/* NOTE: Each meta box carries its own nonce so that a partial request can never overwrite the
	   fields of a box that was not submitted */
	private static function get_meta_box_configs(): array {
		return [
			'relationships' => [
				'id'            => 'tmv-event-relationships',
				'title'         => __('Event Relationships', 'tmv-event-manager'),
				'context'       => 'side',
				'priority'      => 'core',
				'template'      => 'admin-event-relationships-meta-box.php',
				'data_callback' => null, /* The template reads its data from the autocomplete configuration */
				'nonce_action'  => 'tmv_save_admin_event_relationships',
				'nonce_name'    => 'tmv_admin_event_relationships_nonce',
			],

			'taxonomies' => [
				'id'            => 'tmv_taxonomies_box',
				'title'         => __('Taxonomies', 'tmv-event-manager'),
				'context'       => 'side',
				'priority'      => 'core',
				'template'      => 'admin-event-taxonomies-meta-box.php',
				'data_callback' => 'get_taxonomies_template_data',
				'nonce_action'  => 'tmv_save_admin_event_meta',
				'nonce_name'    => 'tmv_admin_event_meta_nonce',
			],

			'review' => [
				'id'            => 'tmv_editorial_review_box',
				'title'         => __('Editorial Review', 'tmv-event-manager'),
				'context'       => 'normal',
				'priority'      => 'high',
				'template'      => 'admin-event-editorial-review-meta-box.php',
				'data_callback' => 'get_editorial_review_template_data',
				'nonce_action'  => 'tmv_save_admin_event_review',
				'nonce_name'    => 'tmv_admin_event_review_nonce',
			],

			'details' => [
				'id'            => 'tmv_event_details_box',
				'title'         => __('Event Details', 'tmv-event-manager'),
				'context'       => 'normal',
				'priority'      => 'default',
				'template'      => 'admin-event-details-meta-box.php',
				'data_callback' => 'get_event_details_template_data',
				'nonce_action'  => 'tmv_save_admin_event_details',
				'nonce_name'    => 'tmv_admin_event_details_nonce',
			],
		];
	}


	/* REGISTER THE CUSTOM META BOXES USED IN THE EVENT EDITOR */
	public static function add_meta_boxes(): void {
		/* One shared renderer for every box, which identifies itself through its key */
		foreach (self::get_meta_box_configs() as $box_key => $config) {
			add_meta_box(
				$config['id'],
				$config['title'],
				[__CLASS__, 'render_meta_box'],
				TMV_EM_Event_Types::CPT,
				$config['context'],
				$config['priority'],
				[
					'tmv_meta_box_key' => $box_key,
				]
			);
		}
	}


	/* LOAD THE CSS/JS ASSETS USED BY THE CUSTOM ADMIN EDITOR UI */
	public static function enqueue_admin_assets(string $hook): void {
		/* Only the two screens that edit a single post */
		if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
			return;
		}

		$screen = get_current_screen();

		if (!$screen || $screen->post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}

		TMV_EM_Plugin::enqueue_style('tmv-em-shared', 'assets/css/tmv-em-shared.css');
		TMV_EM_Plugin::enqueue_style('tmv-em-admin-event-editor', 'assets/css/admin-event-editor.css', ['tmv-em-shared']);

		TMV_EM_Plugin::enqueue_shared_event_ui_script(); /* Occurrences, people, venue, and autocomplete modules */

		TMV_EM_Plugin::enqueue_script('tmv-em-admin-event-editor', 'assets/js/admin-event-editor.js', ['tmv-em-event-ui-shared']);
	}


	/* RENDER ONE CUSTOM META BOX: EMIT ITS NONCE, PREPARE ITS DATA, LOAD ITS TEMPLATE */
	/* NOTE: extract() makes each data key available to the template as a local variable, the same way
	   WordPress does in load_template() */
	public static function render_meta_box(\WP_Post $post, array $box): void {
		$box_key = (string) ($box['args']['tmv_meta_box_key'] ?? '');

		$config = self::get_meta_box_configs()[$box_key] ?? null;

		if ($config === null) {
			return;
		}

		wp_nonce_field($config['nonce_action'], $config['nonce_name']); /* Identifies this box in the submitted request */

		$template_path = TMV_EM_PATH . 'templates/' . $config['template'];

		if (!is_readable($template_path)) {
			return;
		}

		$data_callback = $config['data_callback'] ?? null;

		if ($data_callback !== null) {
			extract(call_user_func([__CLASS__, $data_callback], (int) $post->ID), EXTR_SKIP);
		}

		require $template_path;
	}


	/* RETURN THE CONFIGURATION USED BOTH FOR RENDERING AND SAVING THE TAXONOMIES SHOWN IN THE EDITOR */
	private static function get_taxonomy_configs(): array {
		$configs = [
			TMV_EM_Event_Types::TAX_EVENT_TYPE => [
				'label'    => __('Event Type', 'tmv-event-manager'),
				'field'    => 'tmv_tax_event_type',
				'multiple' => false,
			],

			TMV_EM_Event_Types::TAX_INSTITUTION => [
				'label'    => __('Institutions', 'tmv-event-manager'),
				'field'    => 'tmv_tax_institutions',
				'multiple' => true,
			],

			TMV_EM_Event_Types::TAX_FORMAT => [
				'label'    => __('Format', 'tmv-event-manager'),
				'field'    => 'tmv_tax_format',
				'multiple' => false,
			],

			TMV_EM_Event_Types::TAX_RESEARCH_AREA => [
				'label'    => __('Research Areas', 'tmv-event-manager'),
				'field'    => 'tmv_tax_research_areas',
				'multiple' => true,
			],
		];

		/* Field name and input type follow from whether the taxonomy accepts several values */
		foreach ($configs as $taxonomy => $config) {
			$configs[$taxonomy]['name']  = $config['field'] . ($config['multiple'] ? '[]' : '');
			$configs[$taxonomy]['input'] = $config['multiple'] ? 'checkbox' : 'radio';
		}

		return $configs;
	}


	/* PREPARE THE TAXONOMY TERMS NEEDED BY THE TAXONOMIES TEMPLATE */
	private static function get_taxonomies_template_data(int $post_id): array {
		$taxonomy_configs = self::get_taxonomy_configs();
		$taxonomies       = [];

		foreach ($taxonomy_configs as $taxonomy => $config) {
			$terms = TMV_EM_Event_Types::get_taxonomy_terms($taxonomy); /* Every selectable term */

			/* Terms currently assigned to this event */
			$current_terms = wp_get_post_terms($post_id, $taxonomy, ['fields' => 'ids']);
			$current_terms = is_wp_error($current_terms) ? [] : array_map('intval', $current_terms);

			$taxonomies[] = [
				'taxonomy'      => $taxonomy,
				'label'         => $config['label'],
				'input'         => $config['input'],
				'name'          => $config['name'],
				'terms'         => $terms,
				'current_terms' => $current_terms,
			];
		}

		return [
			'taxonomies' => $taxonomies,
		];
	}


	/* SAVE THE EVENT RELATIONSHIPS SUBMITTED FROM THE RELATIONSHIPS META BOX */
	private static function save_event_relationships(int $post_id): void {
		$event_type_slug = self::get_submitted_term_slug('tmv_tax_event_type', TMV_EM_Event_Types::TAX_EVENT_TYPE); /* Decides which of the two fields applies */

		$container_event_id  = isset($_POST['tmv_container_event_id_admin']) ? absint(wp_unslash($_POST['tmv_container_event_id_admin'])) : 0;
		$contained_event_ids = isset($_POST['tmv_contained_event_ids_admin']) && is_array($_POST['tmv_contained_event_ids_admin'])
			? array_values(array_unique(array_filter(array_map('absint', wp_unslash($_POST['tmv_contained_event_ids_admin'])))))
			: [];

		TMV_EM_Event_Relationships::save_event_relationships($post_id, $event_type_slug, $container_event_id, $contained_event_ids);
	}


	/* RETURN THE SLUG OF ONE TAXONOMY TERM SUBMITTED IN THE ADMIN EDITOR */
	private static function get_submitted_term_slug(string $field_name, string $taxonomy): string {
		/* Single-value fields only: an array here means the wrong field was read */
		if (!isset($_POST[$field_name]) || is_array($_POST[$field_name])) {
			return '';
		}

		$term_id = absint(wp_unslash($_POST[$field_name]));

		if ($term_id <= 0) {
			return '';
		}

		$term = get_term($term_id, $taxonomy);

		return $term instanceof WP_Term && !is_wp_error($term) ? $term->slug : ''; /* The term must really exist in that taxonomy */
	}


	/* RETURN THE OCCURRENCES SUBMITTED WITH THE CURRENT REQUEST, PARSED ONCE */
	private static function get_submitted_occurrences(): array {
		if (self::$submitted_occurrences !== null) {
			return self::$submitted_occurrences;
		}

		$raw_occurrences = isset($_POST['tmv_occurrences_admin']) && is_array($_POST['tmv_occurrences_admin'])
			? wp_unslash($_POST['tmv_occurrences_admin'])
			: [];

		self::$submitted_occurrences = TMV_EM_Event_Datetime::build_occurrences_from_form($raw_occurrences);

		return self::$submitted_occurrences;
	}


	/* RETURN THE VENUE FIELDS SUBMITTED WITH THE CURRENT REQUEST, VALIDATED ONCE */
	private static function get_submitted_venue_validation(): array {
		if (self::$submitted_venue_validation !== null) {
			return self::$submitted_venue_validation;
		}

		/* The submitted Format decides whether a venue is expected at all */
		$has_venue_fields = TMV_EM_Event_Types::format_has_venue(
			self::get_submitted_term_slug('tmv_tax_format', TMV_EM_Event_Types::TAX_FORMAT));

		self::$submitted_venue_validation = TMV_EM_Event_Types::validate_venue_fields(
			TMV_EM_Event_Types::get_posted_venue_fields('_admin'), $has_venue_fields);

		return self::$submitted_venue_validation;
	}


	/* PREPARE THE EDITORIAL VALUES NEEDED BY THE EDITORIAL REVIEW TEMPLATE */
	private static function get_editorial_review_template_data(int $post_id): array {
		return [
			'details' => [
				'notes_to_reviewer'       => (string) get_post_meta($post_id, self::META_NOTES_TO_REVIEWER, true),
				'review_note'             => (string) get_post_meta($post_id, self::META_REVIEW_NOTE, true),
				'editorial_flag'          => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true),
				'review_note_by'          => TMV_EM_Event_Data::get_user_display_name((int) get_post_meta($post_id, self::META_REVIEW_NOTE_BY, true)),
				'review_note_at'          => (string) get_post_meta($post_id, self::META_REVIEW_NOTE_AT, true),
				'container_holds_back'    => self::container_holds_back_publication($post_id),
			],
		];
	}


	/* CHECK WHETHER A PUBLISHED EVENT IS KEPT OFF THE PUBLIC SITE BY AN UNPUBLISHED CONTAINER */
	/* NOTE: Mirrors TMV_EM_Event_Types::event_is_publicly_accessible(), but reports only this one
	   cause, so that the editor can explain a Published status that produces no public page */
	private static function container_holds_back_publication(int $post_id): bool {
		if (get_post_status($post_id) !== 'publish') {
			return false;
		}

		$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($post_id);

		return $container_event_id > 0 && get_post_status($container_event_id) !== 'publish';
	}


	/* PREPARE ALL EVENT META VALUES NEEDED BY THE EVENT DETAILS TEMPLATE */
	private static function get_event_details_template_data(int $post_id): array {
		$details = TMV_EM_Event_Data::get_editable_fields($post_id);

		/* NOTE: A new event has no stored occurrences: the first empty row is rendered server-side,
		   as the public form already does, so both editors behave the same without JavaScript */
		if ($details['occurrences'] === []) {
			$details['occurrences'] = [TMV_EM_Event_Datetime::get_empty_occurrence_row()];
		}

		return [
			'details' => $details + [
				'institution_terms' => TMV_EM_Event_Types::get_taxonomy_terms(TMV_EM_Event_Types::TAX_INSTITUTION), /* Feed the venue name dropdown */
			],
		];
	}


	/* SAVE ALL TAXONOMY AND META-BOX VALUES SUBMITTED FROM THE ADMIN EDITOR */
	/* NOTE: This method runs on save_post and internally triggers wp_update_post(),
	   which fires save_post again; the guard below prevents the nested execution */
	public static function save_admin_meta_boxes(int $post_id): void {
		if (isset(self::$events_being_saved[$post_id])) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		if (get_post_type($post_id) !== TMV_EM_Event_Types::CPT) {
			return;
		}

		self::$events_being_saved[$post_id] = true;

		/* NOTE: The order below is significant and must not be rearranged.
		   Taxonomies come first because the relationship rules are validated against the stored
		   Event Type; details come after because the venue and online fields depend on the stored
		   Format; the cache is invalidated last, when every value is final. */
		try {
			if (self::meta_box_was_submitted('taxonomies')) {
				self::save_standard_taxonomies($post_id);
			}

			/* NOTE: The submitted selections require their own meta box, but relationships that have
			   become incompatible with the current Event Type must be released in any case */
			if (self::meta_box_was_submitted('relationships')) {
				self::save_event_relationships($post_id);
			} else {
				TMV_EM_Event_Relationships::prune_incompatible_relationships($post_id);
			}

			if (self::meta_box_was_submitted('details')) {
				self::save_meta_fields($post_id);
				self::save_people_groups($post_id);
			}

			if (self::meta_box_was_submitted('review')) {
				self::save_editorial_review_action($post_id);
			}
		} finally {
			/* Released even if one of the save routines throws, so the guard can never stay locked */
			unset(self::$events_being_saved[$post_id]);

			TMV_EM_REST_API::invalidate_public_cache();
		}

		/* NOTE: Every cached value about this event is now stale */
		TMV_EM_Event_Data::invalidate_event($post_id);
	}


	/* SAVE THE NON-HIERARCHICAL TAXONOMIES RENDERED IN THE SIDE META BOX */
	private static function save_standard_taxonomies(int $post_id): void {
		foreach (self::get_taxonomy_configs() as $taxonomy => $config) {
			$field_name = $config['field'];

			/* NOTE: This runs only when the Taxonomies box was actually submitted, so a field missing
			   from the request means the user cleared every option: the assignment is emptied, not
			   kept. An incomplete event is then sent back to Draft by the publication check */
			$raw_value     = isset($_POST[$field_name]) ? wp_unslash($_POST[$field_name]) : [];
			$submitted_ids = is_array($raw_value) ? $raw_value : [$raw_value]; /* Radio inputs submit a scalar, checkboxes an array */

			$term_ids = self::filter_existing_term_ids($submitted_ids, $taxonomy);

			/* Single-value taxonomies keep the first selection only */
			if (!$config['multiple']) {
				$term_ids = array_slice($term_ids, 0, 1);
			}

			wp_set_post_terms($post_id, $term_ids, $taxonomy, false); /* Replaces the previous assignment */
		}
	}


	/* RETURN THE SUBMITTED IDS THAT CORRESPOND TO AN EXISTING TERM OF ONE TAXONOMY */
	private static function filter_existing_term_ids(array $submitted_ids, string $taxonomy): array {
		$term_ids = [];

		foreach ($submitted_ids as $submitted_id) {
			$term_id = absint($submitted_id);

			/* Invalid and repeated IDs are discarded */
			if ($term_id <= 0 || in_array($term_id, $term_ids, true)) {
				continue;
			}

			$term = get_term($term_id, $taxonomy);

			if ($term instanceof WP_Term && !is_wp_error($term)) {
				$term_ids[] = $term_id;
			}
		}

		return $term_ids;
	}


	/* CHECK WHETHER ONE SPECIFIC META BOX WAS ACTUALLY SUBMITTED WITH THE REQUEST */
	private static function meta_box_was_submitted(string $box_key): bool {
		if (isset(self::$verified_meta_boxes[$box_key])) {
			return self::$verified_meta_boxes[$box_key];
		}

		$config = self::get_meta_box_configs()[$box_key] ?? null;

		/* No nonce in the request means the box was not part of the submitted form */
		if ($config === null || !isset($_POST[$config['nonce_name']])) {
			return self::$verified_meta_boxes[$box_key] = false;
		}

		return self::$verified_meta_boxes[$box_key] = (bool) wp_verify_nonce(
			sanitize_text_field(wp_unslash($_POST[$config['nonce_name']])),
			$config['nonce_action']
		);
	}


	/* SAVE THE SCALAR META FIELDS OF THE EVENT DETAILS META BOX */
	private static function save_meta_fields(int $post_id): void {
		$format_slug = self::get_submitted_term_slug('tmv_tax_format', TMV_EM_Event_Types::TAX_FORMAT);

		$has_online_fields = TMV_EM_Event_Types::format_has_online($format_slug);

		/* Plain text fields: submitted field name => meta key and sanitizer */
		$meta_map = [
			'tmv_abstract_admin'      => [TMV_EM_Event_Types::META_ABSTRACT, 'sanitize_textarea_field'],
			'tmv_notes_admin'         => [TMV_EM_Event_Types::META_NOTES, 'sanitize_textarea_field'],
			'tmv_contact_email_admin' => [TMV_EM_Event_Types::META_CONTACT_EMAIL, 'sanitize_email'],
		];

		foreach ($meta_map as $field_name => [$meta_key, $sanitize_callback]) {
			$raw_value = isset($_POST[$field_name]) ? wp_unslash($_POST[$field_name]) : '';

			update_post_meta($post_id, $meta_key, call_user_func($sanitize_callback, $raw_value));
		}

		/* Event occurrences */
		$occurrence_result = self::get_submitted_occurrences();

		if ($occurrence_result['occurrences'] !== []) {
			TMV_EM_Event_Datetime::save_event_occurrences($post_id, $occurrence_result['occurrences']);

		} elseif ($occurrence_result['missing'] !== []) {
			/* Incomplete dates keep the stored ones, and the Reviewer is told about it */
			set_transient('tmv_occurrences_not_saved_notice_' . get_current_user_id(), array_map('strval', $occurrence_result['missing']), 60);
		}

		/* Venue fields, already validated and cleared of whatever does not apply to the venue type */
		$venue_meta_keys = [
			'venue_name'     => TMV_EM_Event_Types::META_VENUE_NAME,
			'venue_building' => TMV_EM_Event_Types::META_VENUE_BUILDING,
			'venue_room'     => TMV_EM_Event_Types::META_VENUE_ROOM,
			'venue_address'  => TMV_EM_Event_Types::META_VENUE_ADDRESS,
			'venue_notes'    => TMV_EM_Event_Types::META_VENUE_NOTES,
		];

		$venue_values = self::get_submitted_venue_validation()['values'];

		foreach ($venue_meta_keys as $value_key => $meta_key) {
			update_post_meta($post_id, $meta_key, (string) ($venue_values[$value_key] ?? ''));
		}

		/* Online fields */
		$online_map = [
			'tmv_online_platform_admin' => [TMV_EM_Event_Types::META_ONLINE_PLATFORM, 'sanitize_text_field'],
			'tmv_online_url_admin'      => [TMV_EM_Event_Types::META_ONLINE_URL, [TMV_EM_Event_Types::class, 'sanitize_public_url']],
			'tmv_online_notes_admin'    => [TMV_EM_Event_Types::META_ONLINE_NOTES, 'sanitize_textarea_field'],
		];

		foreach ($online_map as $field_name => [$meta_key, $sanitize_callback]) {
			$value = ''; /* A Format with no online part clears the stored values */

			if ($has_online_fields && isset($_POST[$field_name])) {
				$value = call_user_func($sanitize_callback, (string) wp_unslash($_POST[$field_name]));
			}

			update_post_meta($post_id, $meta_key, $value);
		}
	}


	/* SAVE THE REPEATABLE SPEAKER AND ORGANIZER GROUPS */
	private static function save_people_groups(int $post_id): void {
		update_post_meta(
			$post_id,
			TMV_EM_Event_Types::META_SPEAKERS,
			TMV_EM_Event_Data::sanitize_people_group(self::get_submitted_people('tmv_speakers_admin'), true)
		);

		update_post_meta(
			$post_id,
			TMV_EM_Event_Types::META_ORGANIZERS,
			TMV_EM_Event_Data::sanitize_people_group(self::get_submitted_people('tmv_organizers_admin'), false)
		);
	}


	/* RETURN ONE SUBMITTED PEOPLE GROUP AS A RAW ARRAY */
	/* NOTE: Shared with the publication check, so that validation and saving always read the same
	   POST field in the same way */
	private static function get_submitted_people(string $field_name): array {
		if (!isset($_POST[$field_name]) || !is_array($_POST[$field_name])) {
			return [];
		}

		return (array) wp_unslash($_POST[$field_name]);
	}


	/* PREVENT SAVING AN EVENT WITH INCONSISTENT VENUE, OCCURRENCE, OR RELATIONSHIP DATA */
	public static function validate_admin_submission_before_save(array $data, array $postarr): array {
		if (($data['post_type'] ?? '') !== TMV_EM_Event_Types::CPT) {
			return $data;
		}

		/* Nothing to validate when the editor form was not the source of the request */
		if (!self::meta_box_was_submitted('taxonomies')) {
			return $data;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return $data;
		}

		$post_id          = absint($postarr['ID'] ?? 0);
		$venue_validation = self::get_submitted_venue_validation();

		/* Only inconsistent values block the save: empty required fields are reported by
		   prevent_incomplete_publication_before_save(), which saves the event as a draft */
		if (!empty($venue_validation['errors'])) {
			self::die_with_validation_error(implode(' ', array_map('strval', $venue_validation['errors'])));
		}

		$occurrence_result = self::get_submitted_occurrences();

		$occurrences       = $occurrence_result['occurrences'];
		$occurrence_errors = $occurrence_result['errors'];

		/* NOTE: Only inconsistent occurrence values block the save. Empty required fields are collected in
		   'missing' and reported by prevent_incomplete_publication_before_save(), which saves a draft */
		if ($occurrence_errors !== []) {
			self::die_with_validation_error(implode(' ', $occurrence_errors));
		}

		/* Relationship dates can only be checked against a complete set of occurrences */
		$validation_error = $occurrences === [] ? '' : self::get_admin_relationship_validation_error($post_id, $occurrences);

		if ($validation_error === '') {
			return $data;
		}

		self::die_with_validation_error($validation_error);

		return $data; /* Never reached: die_with_validation_error() stops the request */
	}


	/* STOP THE SAVE AND REPORT AN INCONSISTENT-DATA ERROR TO THE EDITOR */
	private static function die_with_validation_error(string $message): void {
		wp_die(
			esc_html($message !== '' ? $message : __('Please enter valid event information.', 'tmv-event-manager')),
			esc_html__('Event not saved', 'tmv-event-manager'),
			[
				'back_link' => true, /* Lets the Reviewer go back and correct the form */
			]
		);
	}


	/* VALIDATE THE SUBMITTED ADMIN EVENT RELATIONSHIPS AND THEIR DATES */
	/* NOTE: A missing Event Type is an incomplete-event matter, not an inconsistent-data one:
	   it is reported by prevent_incomplete_publication_before_save(), which saves the event as a draft */
	private static function get_admin_relationship_validation_error(int $post_id, array $occurrences): string {
		$event_type_slug = self::get_submitted_term_slug('tmv_tax_event_type', TMV_EM_Event_Types::TAX_EVENT_TYPE);

		/* A single event may carry one container event */
		if (TMV_EM_Event_Relationships::is_single_event_type($event_type_slug)) {
			$container_event_id = isset($_POST['tmv_container_event_id_admin']) ? absint(wp_unslash($_POST['tmv_container_event_id_admin'])) : 0;

			if ($container_event_id <= 0) {
				return ''; /* No relationship, nothing to validate */
			}

			if (!TMV_EM_Event_Relationships::container_is_valid_for_single_type($container_event_id, $event_type_slug, $post_id)) {
				return __('The selected container event is not compatible with this Event Type or cannot be associated with this event.', 'tmv-event-manager');
			}

			if (!TMV_EM_Event_Datetime::occurrences_fit_container($occurrences, $container_event_id)) {
				return __('Every occurrence of the single event must take place entirely within one occurrence of the selected container event.', 'tmv-event-manager');
			}

			return '';
		}

		/* A container event may carry several contained events */
		if (TMV_EM_Event_Relationships::is_container_event_type($event_type_slug)) {
			$contained_event_ids = isset($_POST['tmv_contained_event_ids_admin']) && is_array($_POST['tmv_contained_event_ids_admin'])
					? array_values(array_unique(array_filter(array_map('absint', wp_unslash($_POST['tmv_contained_event_ids_admin'])))))
					: [];

			if (empty($contained_event_ids)) {
				return '';
			}

			if (!TMV_EM_Event_Relationships::contained_events_are_valid_for_container_type($contained_event_ids, $event_type_slug, $post_id, get_current_user_id())) {
				return __('One or more selected contained events are not compatible or cannot be associated with this event.', 'tmv-event-manager');
			}

			$incompatible_events = TMV_EM_Event_Datetime::get_occurrence_incompatible_contained_events($occurrences, $contained_event_ids);

			if (!empty($incompatible_events)) {
				$titles = [];

				/* The offending events are named, so the Reviewer knows which ones to fix */
				foreach ($incompatible_events as $event) {
					$title = trim((string) ($event['title'] ?? ''));

					if ($title !== '') {
						$titles[] = $title;
					}
				}

				if (!empty($titles)) {
					return sprintf(
						__('The container occurrences are not compatible with the following contained events: %s.', 'tmv-event-manager'), implode(', ', $titles));
				}

				/* Generic message, when none of the incompatible events has a usable title */
				return __('Every occurrence of each selected contained event must take place entirely within one occurrence of the container event.', 'tmv-event-manager');
			}
		}

		return '';
	}


	/* PREVENT INCOMPLETE EVENTS FROM BEING SAVED AS PUBLISHED OR PENDING FROM THE FULL ADMIN EDITOR */
	public static function prevent_incomplete_publication_before_save(array $data, array $postarr): array {
		if (($data['post_type'] ?? '') !== TMV_EM_Event_Types::CPT) {
			return $data;
		}

		/* An incomplete event may sit in Draft, but never in one of the two workflow statuses */
		if (!in_array($data['post_status'] ?? '', ['publish', 'pending'], true)) {
			return $data;
		}

		$post_id = isset($postarr['ID']) ? absint($postarr['ID']) : 0;

		if ($post_id <= 0) {
			return $data;
		}

		/* NOTE: The status-transition helpers call wp_update_post() from inside save_post, which
		   fires this filter a second time. Those calls carry a status the editorial workflow has
		   already decided — requesting corrections moves the event to Pending Review on purpose —
		   and must not be second-guessed here */
		if (isset(self::$events_being_saved[$post_id])) {
			return $data;
		}

		/* Nothing to check when the editor form was not the source of the request */
		if (!self::meta_box_was_submitted('taxonomies')) {
			return $data;
		}

		$missing_fields = self::get_missing_required_fields_for_publication_from_request($data);

		if (empty($missing_fields)) {
			return $data;
		}

		$data['post_status'] = 'draft'; /* The event is saved, but not published */

		set_transient('tmv_publish_validation_notice_' . get_current_user_id(), $missing_fields, 60); /* Reported by the deferred notice */

		return $data;
	}


	/* RETURN THE MISSING REQUIRED FIELDS USING THE VALUES SUBMITTED IN THE ADMIN EDITOR REQUEST */
	private static function get_missing_required_fields_for_publication_from_request(array $data): array {
		$missing = [];

		if (trim((string) ($data['post_title'] ?? '')) === '') {
			$missing[] = __('Title', 'tmv-event-manager');
		}

		$occurrence_result = self::get_submitted_occurrences();

		if ($occurrence_result['errors'] !== [] || $occurrence_result['occurrences'] === []) {
			$missing[] = __('Dates and times', 'tmv-event-manager');
		}

		/* NOTE: Every check runs, and the missing fields are reported together: the Format used to
		   return early, so a Reviewer who forgot both the Format and the venue was told about one,
		   fixed it, saved, and only then discovered the other */
		$event_type_ids = self::filter_existing_term_ids(
			isset($_POST['tmv_tax_event_type']) ? (array) wp_unslash($_POST['tmv_tax_event_type']) : [],
			TMV_EM_Event_Types::TAX_EVENT_TYPE
		);

		if ($event_type_ids === []) {
			$missing[] = __('Event type', 'tmv-event-manager');
		}

		$institution_ids = self::filter_existing_term_ids(
			isset($_POST['tmv_tax_institutions']) ? (array) wp_unslash($_POST['tmv_tax_institutions']) : [],
			TMV_EM_Event_Types::TAX_INSTITUTION
		);

		if ($institution_ids === []) {
			$missing[] = __('Institution', 'tmv-event-manager');
		}

		$format_ids = self::filter_existing_term_ids(
			isset($_POST['tmv_tax_format']) ? (array) wp_unslash($_POST['tmv_tax_format']) : [],
			TMV_EM_Event_Types::TAX_FORMAT
		);

		if ($format_ids === []) {
			$missing[] = __('Format', 'tmv-event-manager');
		}

		$venue_validation = self::get_submitted_venue_validation();

		if (!empty($venue_validation['errors']) || !empty($venue_validation['missing'])) {
			$missing[] = __('Venue name', 'tmv-event-manager');
		}

		if (!TMV_EM_Event_Data::validate_people_group(self::get_submitted_people('tmv_speakers_admin'), true)) {
			$missing[] = __('Speaker names', 'tmv-event-manager');
		}

		if (!TMV_EM_Event_Data::validate_people_group(self::get_submitted_people('tmv_organizers_admin'), false)) {
			$missing[] = __('Organizer names', 'tmv-event-manager');
		}

		return array_values(array_unique($missing));
	}


	/* READ ONE SINGLE-USE ADMIN NOTICE VALUE AND CONSUME IT */
	private static function consume_notice_transient(string $notice_key): mixed {
		$transient_key = $notice_key . '_' . get_current_user_id(); /* Notices are per user */

		$value = get_transient($transient_key);

		if ($value === false) {
			return null;
		}

		delete_transient($transient_key); /* Consumed, so the notice is shown only once */

		return $value;
	}


	/* SHOW AN ADMIN NOTICE WHEN CORRECTIONS ARE REQUESTED WITHOUT A REVIEW NOTE */
	public static function show_review_note_required_notice(): void {
		if (self::consume_notice_transient('tmv_review_note_required_notice') === null) {
			return;
		}

		printf(
			'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
			esc_html__('Please enter a review note before requesting corrections.', 'tmv-event-manager')
		);
	}


	/* SHOW AN ADMIN NOTICE WHEN THE SUBMITTED OCCURRENCES COULD NOT BE SAVED */
	public static function show_occurrences_not_saved_notice(): void {
		$missing = self::consume_notice_transient('tmv_occurrences_not_saved_notice');

		if (!is_array($missing) || $missing === []) {
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html(sprintf(
				/* translators: %s: comma-separated list of incomplete occurrence messages */
				__('The dates and times were not saved and the previous ones were kept: %s', 'tmv-event-manager'),
				implode(' ', $missing)
			))
		);
	}


	/* SHOW AN ADMIN NOTICE LISTING THE FIELDS THAT PREVENTED PUBLICATION */
	public static function show_publish_validation_notice(): void {
		$missing_fields = self::consume_notice_transient('tmv_publish_validation_notice');

		if (!is_array($missing_fields) || $missing_fields === []) {
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			esc_html(sprintf(
				/* translators: %s: comma-separated list of missing field names */
				__('The event was saved as a draft: the following required fields are missing or invalid: %s', 'tmv-event-manager'),
				implode(', ', array_map('strval', $missing_fields))
			))
		);
	}


	/* CLEAR THE TEMPORARY EDITORIAL FLAGS WHEN AN EVENT IS PUBLISHED OR TRASHED */
	public static function clear_editorial_flags_on_final_status(string $new_status, string $old_status, WP_Post $post): void {
		if ($post->post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}

		/* Publication and deletion are the two states that close an editorial cycle */
		if (!in_array($new_status, ['publish', 'trash'], true)) {
			return;
		}

		if ($old_status === $new_status) {
			return;
		}

		$flag = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);

		/* Only the flags this plugin manages are removed */
		if (!TMV_EM_Event_Types::is_valid_editorial_flag($flag)) {
			return;
		}

		delete_post_meta($post->ID, TMV_EM_Event_Types::META_EDITORIAL_FLAG);
	}


	/* SAVE THE EDITORIAL REVIEW NOTE AND OPTIONALLY REQUEST CORRECTIONS FROM THE CONTRIBUTOR */
	private static function save_editorial_review_action(int $post_id): void {
		$request_corrections = isset($_POST['tmv_request_corrections'])
			&& sanitize_text_field(wp_unslash($_POST['tmv_request_corrections'])) === '1';

		$review_note = isset($_POST['tmv_review_note'])
			? sanitize_textarea_field(wp_unslash($_POST['tmv_review_note']))
			: '';

		/* The note is stored with its author and timestamp, or removed altogether */
		if ($review_note !== '') {
			update_post_meta($post_id, self::META_REVIEW_NOTE, $review_note);
			update_post_meta($post_id, self::META_REVIEW_NOTE_BY, get_current_user_id());
			update_post_meta($post_id, self::META_REVIEW_NOTE_AT, current_time('mysql'));
		} else {
			delete_post_meta($post_id, self::META_REVIEW_NOTE);
			delete_post_meta($post_id, self::META_REVIEW_NOTE_BY);
			delete_post_meta($post_id, self::META_REVIEW_NOTE_AT);
		}

		if (!$request_corrections) {
			return;
		}

		/* Corrections cannot be requested without telling the Contributor what to correct */
		if ($review_note === '') {
			set_transient('tmv_review_note_required_notice_' . get_current_user_id(), true, 60);

			return;
		}

		update_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION);

		$post = get_post($post_id);

		/* The Contributor already receives a dedicated "Corrections requested" notification */
		if ($post && $post->post_status !== 'pending') {
			TMV_EM_Notifications::without_status_change_notification($post_id, static function () use ($post_id) {
				wp_update_post([
					'ID'          => $post_id,
					'post_status' => 'pending',
				]);
			});
		}

		do_action('tmv_em_event_needs_correction', $post_id, $review_note); /* Triggers the notification to the owner */
	}
}
