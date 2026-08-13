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
	
	public const META_NOTES_TO_REVIEWER = '_tmv_notes_to_reviewer';
	public const META_REVIEW_NOTE = '_tmv_review_note';
	
	private const META_REVIEW_NOTE_BY = '_tmv_review_note_by';
	private const META_REVIEW_NOTE_AT = '_tmv_review_note_at';

	/* Events currently being saved, to prevent nested save_post executions */
	private static array $events_being_saved = [];

	/* Parsed request data, computed once per request */
	/* NOTE: $_POST cannot change while a request is being processed, so the occurrences and the venue
	   fields are parsed by the first caller and reused by the following ones */
	private static ?array $submitted_occurrences = null;
	private static ?array $submitted_venue_validation = null;

	/* Register admin hooks for:
	- adding the custom meta boxes
	- enqueueing admin CSS/JS assets
	- saving submitted taxonomy/meta values */
	public static function init(): void {
		add_action('add_meta_boxes', [__CLASS__, 'add_meta_boxes']);
		add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_assets']);
		add_action('admin_notices', [__CLASS__, 'show_publish_validation_notice']);
		add_action('admin_notices', [__CLASS__, 'show_review_note_required_notice']);
		add_action('transition_post_status', [__CLASS__, 'clear_editorial_flags_on_final_status'], 10, 3);

		add_filter('wp_insert_post_data', [__CLASS__, 'validate_admin_submission_before_save'], 15, 2);
		add_filter('wp_insert_post_data', [__CLASS__, 'prevent_incomplete_publication_before_save'], 20, 2);

		add_action('save_post_' . TMV_EM_Event_Types::CPT, [__CLASS__, 'save_admin_meta_boxes'], 10, 2);
	}

	/* Return the configuration of every custom meta box rendered in the event editor */
	/* NOTE: Each meta box carries its own nonce so that a partial request can never overwrite the
	   fields of a box that was not submitted */
	private static function get_meta_box_configs(): array {
		return [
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

			'relationships' => [
				'id'            => 'tmv-event-relationships',
				'title'         => __('Event Relationships', 'tmv-event-manager'),
				'context'       => 'side',
				'priority'      => 'core',
				'template'      => 'admin-event-relationships-meta-box.php',
				'data_callback' => 'get_relationship_template_data',
				'nonce_action'  => 'tmv_save_admin_event_relationships',
				'nonce_name'    => 'tmv_admin_event_relationships_nonce',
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

	/* Register the custom meta boxes used in the event editor */
	public static function add_meta_boxes(): void {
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
	
	/* Load the CSS/JS assets used by the custom admin editor UI */
	public static function enqueue_admin_assets(string $hook): void {
		if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
			return;
		}

		$screen = get_current_screen();
		if (!$screen || $screen->post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}

		TMV_EM_Plugin::enqueue_style('tmv-em-shared', 'assets/css/tmv-em-shared.css');
		TMV_EM_Plugin::enqueue_style('tmv-em-admin-event-editor', 'assets/css/admin-event-editor.css', ['tmv-em-shared']);
		
		TMV_EM_Plugin::enqueue_shared_event_ui_script();
		
		TMV_EM_Plugin::enqueue_script('tmv-em-admin-event-editor', 'assets/js/admin-event-editor.js', ['tmv-em-event-ui-shared']);

		wp_localize_script('tmv-em-admin-event-editor', 'tmvAdminEventEditorL10n', TMV_EM_Plugin::get_shared_event_form_labels());
	}

	/* Render one custom meta box: emit its nonce, prepare its data, load its template */
	/* NOTE: extract() makes each data key available to the template as a local variable, the same way
	   WordPress does in load_template() */
	public static function render_meta_box(\WP_Post $post, array $box): void {
		$box_key = (string) ($box['args']['tmv_meta_box_key'] ?? '');

		$config = self::get_meta_box_configs()[$box_key] ?? null;

		if ($config === null) {
			return;
		}

		wp_nonce_field($config['nonce_action'], $config['nonce_name']);

		$template_path = TMV_EM_PATH . 'templates/' . $config['template'];

		if (!is_readable($template_path)) {
			return;
		}

		extract(call_user_func([__CLASS__, $config['data_callback']], (int) $post->ID), EXTR_SKIP);

		require $template_path;
	}
	
	/* Return the configuration used both for rendering and saving the taxonomies shown in the editor */
	private static function get_taxonomy_configs(): array {
		return [
			TMV_EM_Event_Types::TAX_EVENT_TYPE => [
				'label'    => __('Event Type', 'tmv-event-manager'),
				'multiple' => false,
				'input'    => 'radio',
				'name'     => 'tmv_tax_event_type',
				'field'    => 'tmv_tax_event_type',
			],
			TMV_EM_Event_Types::TAX_INSTITUTION => [
				'label'    => __('Institutions', 'tmv-event-manager'),
				'multiple' => true,
				'input'    => 'checkbox',
				'name'     => 'tmv_tax_institutions[]',
				'field'    => 'tmv_tax_institutions',
			],
			TMV_EM_Event_Types::TAX_FORMAT => [
				'label'    => __('Format', 'tmv-event-manager'),
				'multiple' => false,
				'input'    => 'radio',
				'name'     => 'tmv_tax_format',
				'field'    => 'tmv_tax_format',
			],
			TMV_EM_Event_Types::TAX_RESEARCH_AREA => [
				'label'    => __('Research Areas', 'tmv-event-manager'),
				'multiple' => true,
				'input'    => 'checkbox',
				'name'     => 'tmv_tax_research_areas[]',
				'field'    => 'tmv_tax_research_areas',
			],
		];
	}

	/* Prepare the taxonomy terms needed by the Taxonomies template */
	private static function get_taxonomies_template_data(int $post_id): array {
		$taxonomy_configs = self::get_taxonomy_configs();
		$taxonomies = [];

		foreach ($taxonomy_configs as $taxonomy => $config) {
			$terms = TMV_EM_Event_Types::get_taxonomy_terms($taxonomy);

			$current_terms = wp_get_post_terms($post_id, $taxonomy, ['fields' => 'ids']);
			$current_terms = is_wp_error($current_terms) ? [] : array_map('intval', $current_terms);

			$taxonomies[] = [
				'taxonomy'      => $taxonomy,
				'label'         => $config['label'],
				'input'         => $config['input'],
				'name'          => $config['name'],
				'multiple'      => $config['multiple'],
				'terms'         => is_wp_error($terms) ? [] : $terms,
				'current_terms' => $current_terms,
			];
		}

		return [
			'taxonomies' => $taxonomies,
		];
	}

	/* Prepare the relationship data needed by the Event Relationships template */
	private static function get_relationship_template_data(int $post_id): array {
		return [
			'relationship_data' => [
				'current_container_event_id'  => absint(get_post_meta($post_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID, true)),
				'current_contained_event_ids' => TMV_EM_Event_Relationships::get_contained_event_ids($post_id),
			],
		];
	}

	/* Save submitted event relationships */
	private static function save_event_relationships(int $post_id): void {
		$event_type_slug = self::get_submitted_term_slug('tmv_tax_event_type', TMV_EM_Event_Types::TAX_EVENT_TYPE);
	
		$container_event_id = isset($_POST['tmv_container_event_id_admin']) ? absint(wp_unslash($_POST['tmv_container_event_id_admin'])) : 0;
		$contained_event_ids = isset($_POST['tmv_contained_event_ids_admin']) && is_array($_POST['tmv_contained_event_ids_admin'])
			? array_values(array_unique(array_filter(array_map('absint', wp_unslash($_POST['tmv_contained_event_ids_admin'])))))
			: [];
	
		TMV_EM_Event_Relationships::save_event_relationships($post_id, $event_type_slug, $container_event_id, $contained_event_ids);
	}

	/* Return the slug of one taxonomy term submitted in the admin editor */
	private static function get_submitted_term_slug(string $field_name, string $taxonomy): string {
		if (!isset($_POST[$field_name]) || is_array($_POST[$field_name])) {
			return '';
		}

		$term_id = absint(wp_unslash($_POST[$field_name]));

		if ($term_id <= 0) {
			return '';
		}

		$term = get_term($term_id, $taxonomy);

		return $term instanceof WP_Term && !is_wp_error($term) ? $term->slug : '';
	}

	/* Return the occurrences submitted with the current request, parsed once */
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

	/* Return the venue fields submitted with the current request, validated once */
	private static function get_submitted_venue_validation(): array {
		if (self::$submitted_venue_validation !== null) {
			return self::$submitted_venue_validation;
		}

		$has_venue_fields = TMV_EM_Event_Types::format_has_venue(
			self::get_submitted_term_slug('tmv_tax_format', TMV_EM_Event_Types::TAX_FORMAT));

		self::$submitted_venue_validation = TMV_EM_Event_Types::validate_venue_fields(
			TMV_EM_Event_Types::get_posted_venue_fields('_admin'), $has_venue_fields);

		return self::$submitted_venue_validation;
	}

	/* Prepare the editorial values needed by the Editorial Review template */
	private static function get_editorial_review_template_data(int $post_id): array {
		return [
			'details' => [
				'notes_to_reviewer'	=> (string) get_post_meta($post_id, self::META_NOTES_TO_REVIEWER, true),
				'review_note'		=> (string) get_post_meta($post_id, self::META_REVIEW_NOTE, true),
				'editorial_flag'	=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true),
				'review_note_by'	=> self::get_review_note_author_label($post_id),
				'review_note_at'	=> (string) get_post_meta($post_id, self::META_REVIEW_NOTE_AT, true),
			],
		];
	}

	/* Prepare all event meta values needed by the Event Details template */
	private static function get_event_details_template_data(int $post_id): array {
		$speakers = TMV_EM_Event_Data::get_people($post_id, TMV_EM_Event_Types::META_SPEAKERS);
		$organizers = TMV_EM_Event_Data::get_people($post_id, TMV_EM_Event_Types::META_ORGANIZERS);

		$venue_name = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_NAME, true);

		$venue_is_other = TMV_EM_Event_Types::venue_is_custom($venue_name);

		$venue_select_value = $venue_is_other ? 'other' : $venue_name;
		$venue_custom_name = $venue_is_other ? $venue_name : '';

		return [
			'details' => [
				'abstract'			=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_ABSTRACT, true),
				'contact_email'		=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_CONTACT_EMAIL, true),
				'notes'				=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_NOTES, true),

				'institution_terms' => TMV_EM_Event_Types::get_taxonomy_terms(TMV_EM_Event_Types::TAX_INSTITUTION),
			
				'occurrences' => TMV_EM_Event_Datetime::get_occurrences_for_form($post_id),
	
				'speakers'   => $speakers,
				'organizers' => $organizers,
				
				'venue_name'        => $venue_select_value,
				'venue_is_other'    => $venue_is_other,
				'venue_custom_name' => $venue_custom_name,
				'venue_building'   	=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_BUILDING, true),
				'venue_room'       	=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_ROOM, true),
				'venue_address'    	=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_ADDRESS, true),
				'venue_notes'       => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_NOTES, true),
				
				'online_platform'  	=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_PLATFORM, true),
				'online_url'       	=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_URL, true),
				'online_notes'     	=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_NOTES, true),
			],
		];
	}

	/* Render one Speaker or Organizer field block */
	public static function render_single_person_fields(string $type, int|string $index, array $person): void {
		$template_path = TMV_EM_PATH . 'templates/admin-event-person-fields.php';
	
		if (!is_readable($template_path)) {
			return;
		}
	
		$type = $type === 'speaker' ? 'speaker' : 'organizer';
		$label = $type === 'speaker' ? __('Speaker', 'tmv-event-manager') : __('Organizer', 'tmv-event-manager');
		$remove_label = $type === 'speaker' ? __('Remove speaker', 'tmv-event-manager')	: __('Remove organizer', 'tmv-event-manager');
	
		require $template_path;
	}

	/* Save all taxonomy and meta-box values submitted from the admin editor */
	/* NOTE: This method runs on save_post and internally triggers wp_update_post(),
	   which fires save_post again; the guard below prevents the nested execution */
	public static function save_admin_meta_boxes(int $post_id): void {
		if (isset(self::$events_being_saved[$post_id])) {
			return;
		}

		/* NOTE: The Taxonomies nonce doubles as the request-level gate: its presence proves that the
		   request comes from the custom editor form and not from a programmatic wp_update_post() */
		if (!self::meta_box_was_submitted('taxonomies')) {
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

		try {
			if (self::meta_box_was_submitted('taxonomies')) {
				self::save_standard_taxonomies($post_id);
			}

			/* NOTE: The submitted selections require their own meta box, but relationships that have
			   become incompatible with the current Event Type must be released in any case.
			   This runs after save_standard_taxonomies(), so the stored Event Type is already up to date */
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
			unset(self::$events_being_saved[$post_id]);

			TMV_EM_REST_API::invalidate_public_cache();
		}
	}

	/* Save the non-hierarchical taxonomies rendered in the side meta box */
	private static function save_standard_taxonomies(int $post_id): void {
		$taxonomy_configs = self::get_taxonomy_configs();

		foreach ($taxonomy_configs as $taxonomy => $config) {
			$field_name = $config['field'];

			if ($config['multiple']) {
				$term_ids = [];

				if (isset($_POST[$field_name]) && is_array($_POST[$field_name])) {
					$term_ids = array_map('absint', wp_unslash($_POST[$field_name]));
					$term_ids = array_values(array_filter($term_ids, function ($term_id) use ($taxonomy) {
						$term = get_term($term_id, $taxonomy);
						return $term instanceof WP_Term && !is_wp_error($term);
					}));
					$term_ids = array_values(array_unique($term_ids));
				}

				wp_set_post_terms($post_id, $term_ids, $taxonomy, false);
				continue;
			}

			if (!isset($_POST[$field_name])) {
				continue;
			}

			$term_id = absint(wp_unslash($_POST[$field_name]));

			if ($term_id > 0) {
				$term = get_term($term_id, $taxonomy);

				if ($term instanceof WP_Term && !is_wp_error($term)) {
					wp_set_post_terms($post_id, [$term_id], $taxonomy, false);
				}
			} else {
				wp_set_post_terms($post_id, [], $taxonomy, false);
			}
		}
	}

	/* Check whether one specific meta box was actually submitted with the request */
	private static function meta_box_was_submitted(string $box_key): bool {
		$config = self::get_meta_box_configs()[$box_key] ?? null;

		if ($config === null || !isset($_POST[$config['nonce_name']])) {
			return false;
		}

		return (bool) wp_verify_nonce(
			sanitize_text_field(wp_unslash($_POST[$config['nonce_name']])), $config['nonce_action']);
	}

	/* Save scalar meta fields from the Event Details meta box */
	private static function save_meta_fields(int $post_id): void {
		$format_slug = self::get_submitted_term_slug('tmv_tax_format', TMV_EM_Event_Types::TAX_FORMAT);

		$has_online_fields = TMV_EM_Event_Types::format_has_online($format_slug);
	
		$meta_map = [
			'tmv_abstract_admin'       => [TMV_EM_Event_Types::META_ABSTRACT, 'sanitize_textarea_field'],
			'tmv_notes_admin'         => [TMV_EM_Event_Types::META_NOTES, 'sanitize_textarea_field'],
		];

		foreach ($meta_map as $field_name => [$meta_key, $sanitize_callback]) {
			if (!isset($_POST[$field_name])) {
				continue;
			}

			$raw_value = wp_unslash($_POST[$field_name]);
			$value = call_user_func($sanitize_callback, $raw_value);
			update_post_meta($post_id, $meta_key, $value);
		}

		/* Contact e-mail */
		$contact_email = isset($_POST['tmv_contact_email_admin']) ? sanitize_email((string) wp_unslash($_POST['tmv_contact_email_admin'])) : '';
		
		update_post_meta($post_id, TMV_EM_Event_Types::META_CONTACT_EMAIL, $contact_email);

		/* Event occurrences */
		$occurrence_result = TMV_EM_Event_Datetime::build_occurrences_from_form(self::get_submitted_occurrences());
		
		if ($occurrence_result['errors'] === [] && $occurrence_result['occurrences'] !== []) {
			TMV_EM_Event_Datetime::save_event_occurrences($post_id, $occurrence_result['occurrences']);
		}

		/* Venue fields */
		$venue_values = self::get_submitted_venue_validation()['values'];
		
		$venue_name = $venue_values['venue_name'];
		$venue_building = $venue_values['venue_building'];
		$venue_room = $venue_values['venue_room'];
		$venue_address = $venue_values['venue_address'];
		$venue_notes = $venue_values['venue_notes'];
		
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_NAME, $venue_name);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_BUILDING, $venue_building);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_ROOM, $venue_room);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_ADDRESS, $venue_address);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_NOTES, $venue_notes);

		/* Online fields */
		$online_platform = isset($_POST['tmv_online_platform_admin'])
			? sanitize_text_field(wp_unslash($_POST['tmv_online_platform_admin']))
			: '';
		
		$online_url = isset($_POST['tmv_online_url_admin'])
			? TMV_EM_Event_Types::sanitize_public_url((string) wp_unslash($_POST['tmv_online_url_admin']))
			: '';
		
		$online_notes = isset($_POST['tmv_online_notes_admin'])
			? sanitize_textarea_field(wp_unslash($_POST['tmv_online_notes_admin']))
			: '';
		
		if (!$has_online_fields) {
			$online_platform = '';
			$online_url = '';
			$online_notes = '';
		}

		update_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_PLATFORM, $online_platform);
		update_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_URL, $online_url);
		update_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_NOTES, $online_notes);
	}

	/* Save repeatable Speaker and Organizer groups */
	private static function save_people_groups(int $post_id): void {
		$raw_speakers = isset($_POST['tmv_speakers_admin']) && is_array($_POST['tmv_speakers_admin'])
			? wp_unslash($_POST['tmv_speakers_admin'])
			: [];
	
		$raw_organizers = isset($_POST['tmv_organizers_admin']) && is_array($_POST['tmv_organizers_admin'])
			? wp_unslash($_POST['tmv_organizers_admin'])
			: [];
	
		$speakers = TMV_EM_Event_Data::sanitize_people_group($raw_speakers, true);
		$organizers = TMV_EM_Event_Data::sanitize_people_group($raw_organizers, false);
	
		update_post_meta($post_id, TMV_EM_Event_Types::META_SPEAKERS, is_array($speakers) ? $speakers : []);
		update_post_meta($post_id, TMV_EM_Event_Types::META_ORGANIZERS, is_array($organizers) ? $organizers : []);
	}

	/* Prevent saving an event with incompatible relationship dates */
	public static function validate_admin_submission_before_save(array $data, array $postarr): array {
		if (($data['post_type'] ?? '') !== TMV_EM_Event_Types::CPT) {
			return $data;
		}

		if (!self::meta_box_was_submitted('taxonomies')) {
			return $data;
		}

		if (defined('DOING_AUTOSAVE')&& DOING_AUTOSAVE) {
			return $data;
		}

		$post_id = absint($postarr['ID'] ?? 0);
		$venue_validation = self::get_submitted_venue_validation();
		
		/* Only inconsistent values block the save: empty required fields are reported by
		   prevent_incomplete_publication_before_save(), which saves the event as a draft */
		if (!empty($venue_validation['errors'])) {
			$error_message = implode(' ', array_map('strval', $venue_validation['errors']));
		
			wp_die(
				esc_html($error_message !== '' ? $error_message : __('Please enter valid venue information.', 'tmv-event-manager')),
				esc_html__('Event not saved', 'tmv-event-manager'),
				[
					'back_link' => true,
				]
			);
		}

		$occurrence_result = self::get_submitted_occurrences();
		
		$occurrences	   = $occurrence_result['occurrences'];
		$occurrence_errors = $occurrence_result['errors'];
		
		/* NOTE: Only inconsistent occurrence values block the save. Empty required fields are collected in
		   'missing' and reported by prevent_incomplete_publication_before_save(), which saves a draft */
		if ($occurrence_errors !== []) {
			wp_die(esc_html(implode(' ', $occurrence_errors)), esc_html__('Event not saved', 'tmv-event-manager'),
				[
					'back_link' => true,
				]
			);
		}

		$validation_error = $occurrences === [] ? '' : self::get_admin_relationship_validation_error($post_id, $occurrences);

		if ($validation_error === '') {
			return $data;
		}

		wp_die(
			esc_html($validation_error),
			esc_html__('Event not saved', 'tmv-event-manager'),
			[
				'back_link' => true,
			]
		);

		return $data;
	}

	/* Validate submitted admin event relationships and their dates */
	/* NOTE: A missing Event Type is an incomplete-event matter, not an inconsistent-data one:
	   it is reported by prevent_incomplete_publication_before_save(), which saves the event as a draft */
	private static function get_admin_relationship_validation_error(int $post_id, array $occurrences): string {
		$event_type_slug = self::get_submitted_term_slug('tmv_tax_event_type', TMV_EM_Event_Types::TAX_EVENT_TYPE);
	
		if (TMV_EM_Event_Relationships::is_single_event_type($event_type_slug)) {
			$container_event_id = isset($_POST['tmv_container_event_id_admin']) ? absint(wp_unslash($_POST['tmv_container_event_id_admin'])) : 0;
	
			if ($container_event_id <= 0) {
				return '';
			}
	
			if (!TMV_EM_Event_Relationships::container_is_valid_for_single_type($container_event_id, $event_type_slug, $post_id)) {
				return __('The selected container event is not compatible with this Event Type or cannot be associated with this event.', 'tmv-event-manager');
			}
	
			if (!TMV_EM_Event_Datetime::occurrences_fit_container($occurrences, $container_event_id)) {
				return __('Every occurrence of the single event must take place entirely within one occurrence of the selected container event.', 'tmv-event-manager');
			}
	
			return '';
		}
	
		if (TMV_EM_Event_Relationships::is_container_event_type($event_type_slug)) {
			$contained_event_ids = isset($_POST['tmv_contained_event_ids_admin']) && is_array($_POST['tmv_contained_event_ids_admin'])
					? array_values(array_unique(array_filter(array_map('absint',wp_unslash($_POST['tmv_contained_event_ids_admin'])))))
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
	
				return __('Every occurrence of each selected contained event must take place entirely within one occurrence of the container event.', 'tmv-event-manager');
			}
		}
	
		return '';
	}

	/* Prevent incomplete events from being saved as published from the full admin editor */
	public static function prevent_incomplete_publication_before_save(array $data, array $postarr): array {
		if (($data['post_type'] ?? '') !== TMV_EM_Event_Types::CPT) {
			return $data;
		}
	
		if (($data['post_status'] ?? '') !== 'publish') {
			return $data;
		}
	
		$post_id = isset($postarr['ID']) ? absint($postarr['ID']) : 0;
	
		if ($post_id <= 0) {
			return $data;
		}
	
		if (!self::meta_box_was_submitted('taxonomies')) {
			return $data;
		}
	
		$missing_fields = self::get_missing_required_fields_for_publication_from_request($data);
	
		if (empty($missing_fields)) {
			return $data;
		}
	
		$data['post_status'] = 'draft';
	
		set_transient('tmv_publish_validation_notice_' . get_current_user_id(), $missing_fields, 60);
	
		return $data;
	}

	/* Return missing required fields using the values submitted in the admin editor request */
	private static function get_missing_required_fields_for_publication_from_request(array $data): array {
		$missing = [];
	
		if (trim((string) ($data['post_title'] ?? '')) === '') {
			$missing[] = __('Title', 'tmv-event-manager');
		}
	
		$occurrence_result = self::get_submitted_occurrences();

		if ($occurrence_result['errors'] !== [] || $occurrence_result['occurrences'] === []) {
			$missing[] = __('Dates and times', 'tmv-event-manager');
		}
	
		$event_type_id = isset($_POST['tmv_tax_event_type']) && !is_array($_POST['tmv_tax_event_type'])
				? absint(wp_unslash($_POST['tmv_tax_event_type']))
				: 0;
		
		if ($event_type_id <= 0) {
			$missing[] = __('Event type', 'tmv-event-manager');
		} else {
			$event_type_term = get_term($event_type_id, TMV_EM_Event_Types::TAX_EVENT_TYPE);
		
			if (!$event_type_term instanceof WP_Term || is_wp_error($event_type_term)) {
				$missing[] = __('Valid event type', 'tmv-event-manager');
			}
		}
	
		$institution_ids = [];
	
		if (isset($_POST['tmv_tax_institutions']) && is_array($_POST['tmv_tax_institutions'])) {
			$institution_ids = array_filter(array_map('absint', wp_unslash($_POST['tmv_tax_institutions'])));
		}
	
		if (empty($institution_ids)) {
			$missing[] = __('Institution', 'tmv-event-manager');
		}
	
		$format_id = isset($_POST['tmv_tax_format']) ? absint(wp_unslash($_POST['tmv_tax_format'])) : 0;
	
		if ($format_id <= 0) {
			$missing[] = __('Format', 'tmv-event-manager');
			return array_values(array_unique($missing));
		}
	
		$format_term = get_term($format_id, TMV_EM_Event_Types::TAX_FORMAT);
	
		if (!$format_term instanceof WP_Term || is_wp_error($format_term)) {
			$missing[] = __('Format', 'tmv-event-manager');
			return array_values(array_unique($missing));
		}
	
		$format_slug = $format_term->slug;
		
		$venue_validation = self::get_submitted_venue_validation();
	
		if (!empty($venue_validation['errors']) || !empty($venue_validation['missing'])) {
			$missing[] = __('Venue name', 'tmv-event-manager');
		}
	
		return array_values(array_unique($missing));
	}

	/* Show an admin notice when publication was blocked because required fields are missing */
	public static function show_publish_validation_notice(): void {
		$transient_key = 'tmv_publish_validation_notice_' . get_current_user_id();
		$missing_fields = get_transient($transient_key);
	
		if (empty($missing_fields) || !is_array($missing_fields)) {
			return;
		}
	
		delete_transient($transient_key);
	
		echo '<div class="notice notice-error is-dismissible">';
		echo '<p><strong>' . esc_html__('Event not published.', 'tmv-event-manager') . '</strong><br>'
			. esc_html__('The event was moved back to draft because the following required fields are missing or invalid:', 'tmv-event-manager') . '</p>';
		echo '<ul>';
	
		foreach ($missing_fields as $field) {
			echo '<li>' . esc_html($field) . '</li>';
		}
	
		echo '</ul>';
		echo '</div>';
	}

	/* Clear temporary editorial flags when an event is published or trashed */
	public static function clear_editorial_flags_on_final_status(string $new_status, string $old_status, WP_Post $post): void {
		if ($post->post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}

		if (!in_array($new_status, ['publish', 'trash'], true)) {
			return;
		}

		if ($old_status === $new_status) {
			return;
		}

		$flag = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true);

		if (!TMV_EM_Event_Types::is_valid_editorial_flag($flag)) {
			return;
		}

		delete_post_meta($post->ID, TMV_EM_Event_Types::META_EDITORIAL_FLAG);
	}

	/* Save editorial review note and optionally request corrections from the contributor */
	private static function save_editorial_review_action(int $post_id): void {
		$request_corrections = isset($_POST['tmv_request_corrections'])
			&& sanitize_text_field(wp_unslash($_POST['tmv_request_corrections'])) === '1';

		$review_note = isset($_POST['tmv_review_note'])
			? sanitize_textarea_field(wp_unslash($_POST['tmv_review_note']))
			: '';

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

		if ($review_note === '') {
			set_transient('tmv_review_note_required_notice_' . get_current_user_id(), true, 60);

			return;
		}

		update_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, TMV_EM_Event_Types::FLAG_NEEDS_CORRECTION);

		$post = get_post($post_id);

		/* The Contributor already receives a dedicated "Corrections requested" notification */
		if ($post && $post->post_status !== 'pending') {
			TMV_EM_Notifications::suppress_status_change_notification($post_id);

			wp_update_post([
				'ID'          => $post_id,
				'post_status' => 'pending',
			]);

			TMV_EM_Notifications::restore_status_change_notification();
		}

		do_action('tmv_em_event_needs_correction', $post_id, $review_note);
	}

	/* Show an admin notice when corrections are requested without a review note */
	public static function show_review_note_required_notice(): void {
		$transient_key = 'tmv_review_note_required_notice_' . get_current_user_id();

		if (!get_transient($transient_key)) {
			return;
		}

		delete_transient($transient_key);

		echo '<div class="notice notice-error is-dismissible">';
		echo '<p>' . esc_html__('Please add a review note before requesting corrections from the contributor.', 'tmv-event-manager') . '</p>';
		echo '</div>';
	}

	/* Return the label of the Reviewer who last saved the review note. */
	private static function get_review_note_author_label(int $post_id): string {
		$user_id = (int) get_post_meta($post_id, self::META_REVIEW_NOTE_BY, true);

		if ($user_id <= 0) {
			return '';
		}

		$user = get_userdata($user_id);

		if (!$user) {
			return '';
		}

		return $user->display_name ?: $user->user_login;
	}
}
