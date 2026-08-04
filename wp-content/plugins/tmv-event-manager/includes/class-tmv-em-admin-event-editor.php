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

	/* Register admin hooks for:
	- adding the custom meta boxes
	- enqueueing admin CSS/JS assets
	- saving submitted taxonomy/meta values */
	public static function init(): void {
		
		add_action('add_meta_boxes', [__CLASS__, 'add_meta_boxes']);
		add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_assets']);
		add_action('admin_notices', [__CLASS__, 'show_publish_validation_notice']);
		add_action('admin_notices', [__CLASS__, 'show_review_note_required_notice']);

		add_filter('wp_insert_post_data', [__CLASS__, 'validate_admin_submission_before_save'], 15, 2);
		add_filter('wp_insert_post_data', [__CLASS__, 'prevent_incomplete_publication_before_save'], 20, 2);

		add_action('save_post_' . TMV_EM_Event_Types::CPT, [__CLASS__, 'save_admin_meta_boxes'], 10, 2);
	}

	/* Register the admin meta boxes used in the event editor: Taxonomies; Editorial Review; Event Details */
	public static function add_meta_boxes(): void {		
		add_meta_box(
			'tmv_taxonomies_box',
			__('Taxonomies', 'tmv-event-manager'),
			[__CLASS__, 'render_taxonomies_meta_box'],
			TMV_EM_Event_Types::CPT,
			'side',
			'core'
		);

		add_meta_box(
			'tmv-event-relationships',
			__('Event Relationships', 'tmv-event-manager'),
			[__CLASS__, 'render_event_relationships_meta_box'],
			TMV_EM_Event_Types::CPT,
			'side',
			'core'
		);

		add_meta_box(
			'tmv_editorial_review_box',
			__('Editorial Review', 'tmv-event-manager'),
			[__CLASS__, 'render_editorial_review_meta_box'],
			TMV_EM_Event_Types::CPT,
			'normal',
			'high'
		);

		add_meta_box(
			'tmv_event_details_box',
			__('Event Details', 'tmv-event-manager'),
			[__CLASS__, 'render_event_details_meta_box'],
			TMV_EM_Event_Types::CPT,
			'normal',
			'default'
		);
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

		$shared_css_file    = TMV_EM_PATH . 'assets/css/tmv-em-shared.css';
		$css_file       	= TMV_EM_PATH . 'assets/css/admin-event-editor.css';
		$shared_js_file 	= TMV_EM_PATH . 'assets/js/tmv-event-ui-shared.js';
		$js_file        	= TMV_EM_PATH . 'assets/js/admin-event-editor.js';

		wp_enqueue_style(
			'tmv-em-shared',
			TMV_EM_URL . 'assets/css/tmv-em-shared.css',
			[],
			file_exists($shared_css_file) ? filemtime($shared_css_file) : false
		);
		
		wp_enqueue_style(
			'tmv-admin-event-editor',
			TMV_EM_URL . 'assets/css/admin-event-editor.css',
			[],
			file_exists($css_file) ? filemtime($css_file) : false
		);
		
		wp_enqueue_script(
			'tmv-em-event-ui-shared',
			TMV_EM_URL . 'assets/js/tmv-event-ui-shared.js',
			[],
			file_exists($shared_js_file) ? filemtime($shared_js_file) : false,
			true
		);
		
		wp_enqueue_script(
			'tmv-em-admin-event-editor',
			TMV_EM_URL . 'assets/js/admin-event-editor.js',
			['tmv-em-event-ui-shared'],
			file_exists($js_file) ? filemtime($js_file) : false,
			true
		);
	}

	/* Render the Taxonomies meta box */
	public static function render_taxonomies_meta_box(\WP_Post $post): void {
		wp_nonce_field('tmv_save_admin_event_meta', 'tmv_admin_event_meta_nonce');

		$taxonomy_configs = self::get_taxonomy_configs();
		$taxonomies = [];

		foreach ($taxonomy_configs as $taxonomy => $config) {
			$terms = get_terms([
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			]);

			$current_terms = wp_get_post_terms($post->ID, $taxonomy, ['fields' => 'ids']);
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

		require TMV_EM_PATH . 'templates/admin-event-taxonomies-meta-box.php';
	}

	/* Render the Event Relationships meta box */
	public static function render_event_relationships_meta_box(WP_Post $post): void {
		$relationship_data = self::get_relationship_template_data($post->ID);
	
		require TMV_EM_PATH . 'templates/admin-event-relationships-meta-box.php';
	}
	
	/* Render the Editorial Review meta box */
	public static function render_editorial_review_meta_box(\WP_Post $post): void {
		$details = self::get_event_details_template_data($post->ID);
	
		require TMV_EM_PATH . 'templates/admin-event-editorial-review-meta-box.php';
	}

	/* Render the Event Details meta box */
	public static function render_event_details_meta_box(\WP_Post $post): void {
		$details = self::get_event_details_template_data($post->ID);
		
		require TMV_EM_PATH . 'templates/admin-event-details-meta-box.php';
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

	/* Check whether the current user may use an event in an admin relationship */
	private static function current_user_can_use_related_event(int $event_id): bool {
		if ($event_id <= 0 || get_post_type($event_id) !== TMV_EM_Event_Types::CPT) {
			return false;
		}
	
		if (current_user_can('edit_others_posts')) {
			return current_user_can('edit_post', $event_id);
		}
	
		$post = get_post($event_id);
	
		if (!$post instanceof WP_Post) {
			return false;
		}
	
		if ((int) $post->post_author === get_current_user_id()) {
			return current_user_can('edit_post', $event_id);
		}
	
		return $post->post_status === 'publish';
	}

	/* Prepare all relationship data needed by the Taxonomies meta-box template */
	private static function get_relationship_template_data(int $post_id): array {
		$current_container_event_id = absint(get_post_meta($post_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID, true));

		$current_contained_events = TMV_EM_Event_Relationships::get_contained_events($post_id);

		$current_contained_event_ids = array_map(
			static function (array $event): int {
				return absint($event['id'] ?? 0);
			},
			$current_contained_events
		);

		$event_ids = get_posts([
			'post_type'      => TMV_EM_Event_Types::CPT,
			'post_status'    => [
				'publish',
				'pending',
				'draft',
				'future',
				'private',
			],
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
			'post__not_in'   => [$post_id],
		]);

		$containers = [];
		$single_events = [];

		foreach ($event_ids as $event_id) {
			$event_id = absint($event_id);
		
			if (!self::current_user_can_use_related_event($event_id)) {
				continue;
			}
		
			$event_type = TMV_EM_Event_Relationships::get_event_type_term($event_id);

			if (!$event_type instanceof WP_Term) {
				continue;
			}

			$item = [
				'id' => $event_id,
				'title' => get_the_title($event_id),
				'event_type_name' => $event_type->name,
				'event_type_slug' => $event_type->slug,
				'container_event_id' => absint(get_post_meta($post_id, TMV_EM_Event_Types::META_CONTAINER_EVENT_ID, true)),
			];

			if (TMV_EM_Event_Relationships::is_container_event_type($event_type->slug)) {
				$containers[] = $item;
				continue;
			}

			if (TMV_EM_Event_Relationships::is_single_event_type($event_type->slug)) {
				$single_events[] = $item;
			}
		}

		return [
			'current_container_event_id' 	=> $current_container_event_id,
			'current_contained_event_ids'	=> $current_contained_event_ids,
			'containers' 					=> $containers,
			'single_events' 				=> $single_events,
		];
	}

	/* Save the single/container relationship submitted from the admin Taxonomies meta box */
	private static function save_event_relationships(int $post_id): void {
		$event_type_slug = self::get_submitted_event_type_slug();

		if (TMV_EM_Event_Relationships::is_single_event_type($event_type_slug)) {
			self::remove_contained_events($post_id);

			$container_event_id = isset($_POST['tmv_container_event_id_admin'])
				? absint(wp_unslash($_POST['tmv_container_event_id_admin']))
				: 0;

			if (
				$container_event_id > 0
				&& self::submitted_admin_container_is_valid($post_id,$event_type_slug,$container_event_id
				)
			) {
				TMV_EM_Event_Relationships::set_container_event($post_id, $container_event_id);
			} else {
				TMV_EM_Event_Relationships::remove_container_event($post_id);
			}

			return;
		}

		TMV_EM_Event_Relationships::remove_container_event($post_id);

		if (!TMV_EM_Event_Relationships::is_container_event_type($event_type_slug)) {
			self::remove_contained_events($post_id);
			return;
		}

		$selected_single_event_ids = isset($_POST['tmv_contained_event_ids_admin']) && is_array($_POST['tmv_contained_event_ids_admin'])
			? array_values(array_unique(array_filter(array_map('absint', wp_unslash($_POST['tmv_contained_event_ids_admin'])))))
			: [];

		$valid_single_event_ids = [];

		foreach ($selected_single_event_ids as $single_event_id) {
			$single_type_slug = TMV_EM_Event_Relationships::get_event_type_slug($single_event_id);

			if ($single_event_id !== $post_id
				&& self::current_user_can_use_related_event($single_event_id)
				&& TMV_EM_Event_Relationships::is_valid_event_type_association($single_type_slug, $event_type_slug)
			) {
				$valid_single_event_ids[] = $single_event_id;
			}
		}

		self::synchronize_contained_events($post_id, $valid_single_event_ids);
	}

	/* Return the Event Type slug submitted in the admin editor */
	private static function get_submitted_event_type_slug(): string {
		$event_type_id = isset($_POST['tmv_tax_event_type']) && !is_array($_POST['tmv_tax_event_type'])
			? absint(wp_unslash($_POST['tmv_tax_event_type']))
			: 0;

		if ($event_type_id <= 0) {
			return '';
		}

		$event_type = get_term($event_type_id, TMV_EM_Event_Types::TAX_EVENT_TYPE);

		return $event_type instanceof WP_Term && !is_wp_error($event_type) ? $event_type->slug : '';
	}

	/* Validate the container selected for a single event in admin */
	private static function submitted_admin_container_is_valid(int $single_event_id, string $single_type_slug, int $container_event_id): bool {
		if ($container_event_id <= 0
			|| $container_event_id === $single_event_id
			|| get_post_type($container_event_id) !== TMV_EM_Event_Types::CPT
			|| !self::current_user_can_use_related_event($container_event_id)
		) {
			return false;
		}

		$container_type_slug = TMV_EM_Event_Relationships::get_event_type_slug($container_event_id);

		return TMV_EM_Event_Relationships::is_valid_event_type_association($single_type_slug, $container_type_slug);
	}

	/* Synchronize all single events selected for one container */
	private static function synchronize_contained_events(int $container_event_id, array $selected_single_event_ids): void {
		$current_contained_events = TMV_EM_Event_Relationships::get_contained_events($container_event_id);

		$current_contained_event_ids = array_map(
			static function (array $event): int {
				return absint($event['id'] ?? 0);
			},
			$current_contained_events
		);

		foreach ($current_contained_event_ids as $single_event_id) {
			if (!in_array($single_event_id, $selected_single_event_ids, true)) {
				TMV_EM_Event_Relationships::remove_container_event($single_event_id);
			}
		}

		foreach ($selected_single_event_ids as $single_event_id) {
			TMV_EM_Event_Relationships::set_container_event($single_event_id,$container_event_id);
		}
	}

	/* Remove all single events currently contained in one event */
	private static function remove_contained_events(int $event_id): void {
		$contained_events = TMV_EM_Event_Relationships::get_contained_events($event_id);

		foreach ($contained_events as $contained_event) {
			$single_event_id = absint($contained_event['id'] ?? 0);

			if ($single_event_id > 0) {TMV_EM_Event_Relationships::remove_container_event($single_event_id);
			}
		}
	}

	/* Prepare all event meta values needed by the Event Details template */
	private static function get_event_details_template_data(int $post_id): array {
		$speakers = TMV_EM_Event_Data::get_people($post_id, TMV_EM_Event_Types::META_SPEAKERS);
		$organizers = TMV_EM_Event_Data::get_people($post_id, TMV_EM_Event_Types::META_ORGANIZERS);

		$venue_name = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_NAME, true);
		$venue_data = TMV_EM_Event_Types::get_venue_data();
		
		$venue_is_other = $venue_name !== '' && !array_key_exists($venue_name, $venue_data);
		
		$venue_select_value = $venue_is_other ? 'other' : $venue_name;
		$venue_custom_name = $venue_is_other ? $venue_name : '';

		return [
			'abstract'			=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_ABSTRACT, true),
			'contact_email'		=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_CONTACT_EMAIL, true),
			'notes'				=> (string) get_post_meta($post_id, TMV_EM_Event_Types::META_NOTES, true),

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

			'notes_to_reviewer' => (string) get_post_meta($post_id, self::META_NOTES_TO_REVIEWER, true),

			'review_note' => (string) get_post_meta($post_id, self::META_REVIEW_NOTE, true),
			'editorial_flag' => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_EDITORIAL_FLAG, true),
			'review_note_by' => self::get_review_note_author_label($post_id),
			'review_note_at' => (string) get_post_meta($post_id, self::META_REVIEW_NOTE_AT, true),
		];
	}

	/* Build the fixed-size data structure used to render Speaker/Organizer fields */
	public static function get_people_group_rows(array $people, int $max_items = 5, bool $is_speaker = false): array {
		$rows = [];
	
		foreach ($people as $person) {
			if (!is_array($person)) {
				continue;
			}
	
			$first_name  = isset($person['first_name']) ? trim((string) $person['first_name']) : '';
			$last_name   = isset($person['last_name']) ? trim((string) $person['last_name']) : '';
			$affiliation = isset($person['affiliation']) ? trim((string) $person['affiliation']) : '';
			$email       = isset($person['email']) ? trim((string) $person['email']) : '';
			$website     = isset($person['website']) ? trim((string) $person['website']) : '';
	
			if (TMV_EM_Event_Data::is_empty_person($person, $include_presence_dates)) {
				continue;
			}
	
			$row = [
				'first_name'  => $first_name,
				'last_name'   => $last_name,
				'affiliation' => $affiliation,
				'email'       => $email,
			];
			
			if ($is_speaker) {
				$row['website'] = isset($person['website']) ? trim((string) $person['website']) : '';
				$row['presence_date_start'] = isset($person['presence_date_start']) ? trim((string) $person['presence_date_start']) : '';
				$row['presence_date_end'] = isset($person['presence_date_end'])? trim((string) $person['presence_date_end']): '';
			}
			
			$rows[] = $row;
	
			if (count($rows) >= $max_items) {
				break;
			}
		}
	
		return $rows;
	}

	/* Save all taxonomy and meta-box values submitted from the admin editor */
	public static function save_admin_meta_boxes(int $post_id): void {
		if (!isset($_POST['tmv_admin_event_meta_nonce'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tmv_admin_event_meta_nonce'])),'tmv_save_admin_event_meta')) {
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

		self::save_standard_taxonomies($post_id);
		self::save_event_relationships($post_id);
		self::save_meta_fields($post_id);
		self::save_people_groups($post_id);
		self::save_editorial_review_action($post_id);
		self::maybe_prevent_incomplete_publication($post_id);
		self::maybe_set_post_pending($post_id);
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

	/* Return the slug of the Format term currently submitted in the admin editor */
	private static function get_submitted_format_slug(): string {
		if (!isset($_POST['tmv_tax_format'])) {
			return '';
		}
	
		$format_id = absint(wp_unslash($_POST['tmv_tax_format']));
	
		if ($format_id <= 0) {
			return '';
		}
	
		$term = get_term($format_id, TMV_EM_Event_Types::TAX_FORMAT);
	
		if (!$term instanceof WP_Term || is_wp_error($term)) {
			return '';
		}
	
		return $term->slug;
	}

	/* Save scalar meta fields from the Event Details meta box */
	private static function save_meta_fields(int $post_id): void {
		$format_slug = self::get_submitted_format_slug();
	
		$has_venue_fields = in_array($format_slug, ['in-person', 'hybrid'], true);
		$has_online_fields = in_array($format_slug, ['online', 'hybrid'], true);
	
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

		/* Contact email */
		$contact_email = isset($_POST['tmv_contact_email_admin'])
			? TMV_EM_Event_Types::sanitize_optional_email((string) wp_unslash($_POST['tmv_contact_email_admin']))
			: '';
		
		update_post_meta($post_id, TMV_EM_Event_Types::META_CONTACT_EMAIL, $contact_email);

		/* Event occurrences */
		$raw_occurrences = isset($_POST['tmv_occurrences_admin']) && is_array($_POST['tmv_occurrences_admin'])
			? wp_unslash($_POST['tmv_occurrences_admin'])
			: [];

		if ($raw_occurrences !== null) {
			$occurrences = TMV_EM_Event_Datetime::build_occurrences_from_form($raw_occurrences);
		
			if (!empty($occurrences)) {
				TMV_EM_Event_Datetime::save_event_occurrences($post_id, $occurrences);
			}
		}
		
		TMV_EM_Event_Datetime::save_event_occurrences($post_id,$occurrences);

		/* Venue fields */
		$venue_name = isset($_POST['tmv_venue_name_admin'])
			? sanitize_text_field(wp_unslash($_POST['tmv_venue_name_admin']))
			: '';
		
		$venue_custom_name = isset($_POST['tmv_venue_custom_name_admin'])
			? sanitize_text_field(wp_unslash($_POST['tmv_venue_custom_name_admin']))
			: '';
		
		$venue_building = isset($_POST['tmv_venue_building_admin'])
			? sanitize_text_field(wp_unslash($_POST['tmv_venue_building_admin']))
			: '';
		
		$venue_room = isset($_POST['tmv_venue_room_admin'])
			? sanitize_text_field(wp_unslash($_POST['tmv_venue_room_admin']))
			: '';
		
		$venue_address = isset($_POST['tmv_venue_address_admin'])
			? sanitize_text_field(wp_unslash($_POST['tmv_venue_address_admin']))
			: '';
		
		$venue_notes = isset($_POST['tmv_venue_notes_admin'])
			? sanitize_textarea_field(wp_unslash($_POST['tmv_venue_notes_admin']))
			: '';
		
		$venue_validation = TMV_EM_Event_Types::validate_venue_fields(
			[
				'venue_name'        => $venue_name,
				'venue_custom_name' => $venue_custom_name,
				'venue_building'    => $venue_building,
				'venue_room'        => $venue_room,
				'venue_address'     => $venue_address,
				'venue_notes'       => $venue_notes,
			],
			$has_venue_fields
		);
		
		$venue_values = $venue_validation['values'];
		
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
		$organizers = TMV_EM_Event_Data::sanitize_people_group($raw_organizers);
	
		update_post_meta($post_id, TMV_EM_Event_Types::META_SPEAKERS, is_array($speakers) ? $speakers : []);
		update_post_meta($post_id, TMV_EM_Event_Types::META_ORGANIZERS, is_array($organizers) ? $organizers : []);
	}

	/* Prevent saving an event with incompatible relationship dates */
	public static function validate_admin_submission_before_save(array $data, array $postarr): array {
		if (($data['post_type'] ?? '') !== TMV_EM_Event_Types::CPT) {
			return $data;
		}

		if (!isset($_POST['tmv_admin_event_meta_nonce'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tmv_admin_event_meta_nonce'])), 'tmv_save_admin_event_meta')) {
			return $data;
		}

		if (defined('DOING_AUTOSAVE')&& DOING_AUTOSAVE) {
			return $data;
		}

		$format_slug = self::get_submitted_format_slug();

		$has_venue_fields = in_array($format_slug, ['in-person', 'hybrid'],true); 
		
		$venue_validation = TMV_EM_Event_Types::validate_venue_fields( 
			[
				'venue_name'		=> isset($_POST['tmv_venue_name_admin']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_name_admin'])) : '',
				'venue_custom_name'	=> isset($_POST['tmv_venue_custom_name_admin']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_custom_name_admin'])) : '',
				'venue_building'	=> isset($_POST['tmv_venue_building_admin']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_building_admin'])) : '',
				'venue_room'		=> isset($_POST['tmv_venue_room_admin']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_room_admin'])) : '',
				'venue_address'		=> isset($_POST['tmv_venue_address_admin']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_address_admin'])) : '',
				'venue_notes'		=> isset($_POST['tmv_venue_notes_admin']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_venue_notes_admin'])) : '',
			],
			$has_venue_fields
		);
		
		if (!empty($venue_validation['errors'])) {
			$error_message = implode(' ', array_map('strval', $venue_validation['errors']));
		
			wp_die(
				esc_html($error_message !== '' ? $error_message : __('Please enter valid venue information.', 'tmv-event-manager'),
				esc_html__('Event not saved', 'tmv-event-manager'),
				[
					'back_link' => true,
				]
			);
		}

		$raw_occurrences = isset($_POST['tmv_occurrences_admin']) && is_array($_POST['tmv_occurrences_admin'])
			? wp_unslash($_POST['tmv_occurrences_admin'])
			: [];
		
		$occurrences = TMV_EM_Event_Datetime::build_occurrences_from_form($raw_occurrences);
		
		if (empty($occurrences)) {
			wp_die(
				esc_html,__('Please enter at least one complete and valid occurrence.', 'tmv-event-manager'),
				esc_html__('Event not saved', 'tmv-event-manager'),
				[
					'back_link' => true,
				]
			);
		}

		$validation_error =
			self::get_admin_relationship_datetime_error($post_id);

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
	}

	/* Validate submitted admin relationship dates */
	private static function get_admin_relationship_datetime_error(int $post_id): string {
		$raw_occurrences = isset($_POST['tmv_occurrences_admin']) && is_array($_POST['tmv_occurrences_admin'])
			? wp_unslash($_POST['tmv_occurrences_admin'])
			: [];
		
		$occurrences = TMV_EM_Event_Datetime::build_occurrences_from_form($raw_occurrences);
		
		if (empty($occurrences)) {
			return '';
		}

		$event_type_slug = self::get_submitted_event_type_slug();

		if (TMV_EM_Event_Relationships::is_single_event_type($event_type_slug)) {
			$container_event_id = isset($_POST['tmv_container_event_id_admin'])
				? absint(wp_unslash($_POST['tmv_container_event_id_admin']))
				: 0;

			if ($container_event_id > 0
				&& !TMV_EM_Event_Datetime::occurrences_fit_container($occurrences, $container_event_id)
			) {
				return __('The single event must take place entirely within the selected container event.', 'tmv-event-manager');
			}

			if ($container_event_id > 0
				&& !TMV_EM_Event_Relationships::container_is_valid_for_single_type($container_event_id, $event_type_slug, $post_id)
			) {
				return __('The selected container event is not compatible with this Event Type.', 'tmv-event-manager');
			}

			return '';
		}

		if (!TMV_EM_Event_Relationships::is_container_event_type($event_type_slug)) {
			return '';
		}

		$contained_event_ids = isset($_POST['tmv_contained_event_ids_admin']) && is_array($_POST['tmv_contained_event_ids_admin'])
			? array_values(array_unique(array_filter(array_map('absint', wp_unslash($_POST['tmv_contained_event_ids_admin'])))))
			: [];

		$incompatible_events = TMV_EM_Event_Datetime::get_occurrence_incompatible_contained_events($occurrences, $contained_event_ids);

		if (empty($incompatible_events)) {
			return '';
		}

		$titles = array_values(array_filter(array_map(
			static function (array $event): string {
				return trim((string) ($event['title'] ?? ''));
				},
			$incompatible_events
		)));

		return empty($titles)
			? return __('The container dates are not compatible with the selected contained events.', 'tmv-event-manager')
			: __('The container dates are not compatible with the following contained events: ', 'tmv-event-manager') . implode(', ', $titles) . '.';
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
	
		if (
			!isset($_POST['tmv_admin_event_meta_nonce'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tmv_admin_event_meta_nonce'])), 'tmv_save_admin_event_meta')
		) {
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
	
		$raw_occurrences = isset($_POST['tmv_occurrences_admin']) && is_array($_POST['tmv_occurrences_admin'])
			? wp_unslash($_POST['tmv_occurrences_admin'])
			: [];
	
		$occurrences = TMV_EM_Event_Datetime::build_occurrences_from_form($raw_occurrences);
	
		if (empty($occurrences)) {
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
		$has_venue_fields = in_array($format_slug, ['in-person', 'hybrid'], true);
	
		$venue_validation = TMV_EM_Event_Types::validate_venue_fields(
			[
				'venue_name'        => isset($_POST['tmv_venue_name_admin'])
					? sanitize_text_field(wp_unslash($_POST['tmv_venue_name_admin']))
					: '',
				'venue_custom_name' => isset($_POST['tmv_venue_custom_name_admin'])
					? sanitize_text_field(wp_unslash($_POST['tmv_venue_custom_name_admin']))
					: '',
				'venue_building'    => isset($_POST['tmv_venue_building_admin'])
					? sanitize_text_field(wp_unslash($_POST['tmv_venue_building_admin']))
					: '',
				'venue_room'        => isset($_POST['tmv_venue_room_admin'])
					? sanitize_text_field(wp_unslash($_POST['tmv_venue_room_admin']))
					: '',
				'venue_address'     => isset($_POST['tmv_venue_address_admin'])
					? sanitize_text_field(wp_unslash($_POST['tmv_venue_address_admin']))
					: '',
				'venue_notes'       => isset($_POST['tmv_venue_notes_admin'])
					? sanitize_textarea_field(wp_unslash($_POST['tmv_venue_notes_admin']))
					: '',
			],
			$has_venue_fields
		);
	
		if (!empty($venue_validation['errors'])) {
			$missing[] = 'Venue name';
		}
	
		return array_values(array_unique($missing));
	}

	/* Prevent publishing events that do not have the required fields */
	private static function maybe_prevent_incomplete_publication(int $post_id): void {
		static $is_updating = false;
	
		if ($is_updating) {
			return;
		}
	
		$post = get_post($post_id);
	
		if (!$post || $post->post_status !== 'publish') {
			return;
		}
	
		$missing_fields = self::get_missing_required_fields_for_publication($post_id);
	
		if (empty($missing_fields)) {
			return;
		}
	
		$is_updating = true;
	
		wp_update_post([
			'ID'          => $post_id,
			'post_status' => 'draft',
		]);
	
		$is_updating = false;
	
		set_transient('tmv_publish_validation_notice_' . get_current_user_id(), $missing_fields, 60);
	}

	/* If a non-publisher edits a published event in the admin editor, send the event back to pending review */
	private static function maybe_set_post_pending(int $post_id): void {
		$post = get_post($post_id);
		if (!$post) {
			return;
		}

		if (
			$post->post_status === 'publish'
			&& current_user_can('edit_post', $post_id)
			&& !current_user_can('publish_posts')
		) {
			wp_update_post([
				'ID'          => $post_id,
				'post_status' => 'pending',
			]);
		}
	}

	/* Return the list of required fields missing from an event */
	private static function get_missing_required_fields_for_publication(int $post_id): array {
		$missing = [];
	
		$post = get_post($post_id);
	
		if (!$post || trim($post->post_title) === '') {
			$missing[] = __('Title', 'tmv-event-manager');
		}
	
		$occurrences =TMV_EM_Event_Datetime::get_event_occurrences($post_id);
		
		if (empty($occurrences)) {
			$missing[] = __('Dates and times', 'tmv-event-manager');
		}
	
		$event_type_ids = wp_get_post_terms($post_id, TMV_EM_Event_Types::TAX_EVENT_TYPE, ['fields' => 'ids']);
		
		if (
			is_wp_error($event_type_ids)
			|| count($event_type_ids) !== 1
		) {
			$missing[] = __('Exactly one event type', 'tmv-event-manager');
		}
	
		$institution_ids = wp_get_post_terms($post_id, TMV_EM_Event_Types::TAX_INSTITUTION, ['fields' => 'ids']);
	
		if (is_wp_error($institution_ids) || empty($institution_ids)) {
			$missing[] = __('Institution', 'tmv-event-manager');
		}
	
		$format_terms = wp_get_post_terms($post_id, TMV_EM_Event_Types::TAX_FORMAT);
	
		if (is_wp_error($format_terms) || empty($format_terms)) {
			$missing[] = __('Format', 'tmv-event-manager');
			return $missing;
		}
	
		$format_slug = $format_terms[0]->slug;
	
		$venue_name = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_NAME, true);
	
		if (
			in_array($format_slug, ['in-person', 'hybrid'], true) &&
			$venue_name === ''
		) {
			$missing[] = __('Venue name', 'tmv-event-manager');
		}

		$raw_speakers = isset($_POST['tmv_speakers_admin']) && is_array($_POST['tmv_speakers_admin'])
			? wp_unslash($_POST['tmv_speakers_admin'])
			: [];
		
		$raw_organizers = isset($_POST['tmv_organizers_admin']) && is_array($_POST['tmv_organizers_admin'])
			? wp_unslash($_POST['tmv_organizers_admin'])
			: [];
		
		if (!TMV_EM_Event_Data::validate_people_group($raw_speakers, true)) {
			$missing[] = __('First and last name for every speaker, and valid speaker presence dates', 'tmv-event-manager');
		}
		
		if (!TMV_EM_Event_Data::validate_people_group($raw_organizers)) {
			$missing[] = __('First and last name for every organizer', 'tmv-event-manager');
		}
	
		return $missing;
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

		if ($post && $post->post_status !== 'pending') {
			wp_update_post([
				'ID'          => $post_id,
				'post_status' => 'pending',
			]);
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
