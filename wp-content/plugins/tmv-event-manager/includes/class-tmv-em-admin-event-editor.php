<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Admin_Event_Editor {

	// Register admin hooks for:
	// - adding the custom meta boxes
	// - enqueueing admin CSS/JS assets
	// - saving submitted taxonomy/meta values
	public static function init(): void {
		add_action('add_meta_boxes', [__CLASS__, 'add_meta_boxes']);
		add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_assets']);
		add_action(
			'save_post_' . TMV_EM_Event_Types::CPT,
			[__CLASS__, 'save_admin_meta_boxes'],
			10,
			2
		);
	}

	// Register the two admin meta boxes used in the event editor:
	// - Taxonomies
	// - Event Details
	public static function add_meta_boxes(): void {
		add_meta_box(
			'tmv_taxonomies_box',
			'Taxonomies',
			[__CLASS__, 'render_taxonomies_meta_box'],
			TMV_EM_Event_Types::CPT,
			'side',
			'default'
		);

		add_meta_box(
			'tmv_event_details_box',
			'Event Details',
			[__CLASS__, 'render_event_details_meta_box'],
			TMV_EM_Event_Types::CPT,
			'normal',
			'default'
		);
	}

	// Load the CSS/JS assets used by the custom admin editor UI
	public static function enqueue_admin_assets(string $hook): void {
		if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
			return;
		}

		$screen = get_current_screen();
		if (!$screen || $screen->post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}

		$css_file = TMV_EM_PATH . 'assets/css/admin-event-editor.css';
		$js_file  = TMV_EM_PATH . 'assets/js/admin-event-editor.js';

		wp_enqueue_style(
			'tmv-admin-event-editor',
			TMV_EM_URL . 'assets/css/admin-event-editor.css',
			[],
			file_exists($css_file) ? filemtime($css_file) : false
		);

		wp_enqueue_script(
			'tmv-admin-event-editor',
			TMV_EM_URL . 'assets/js/admin-event-editor.js',
			[],
			file_exists($js_file) ? filemtime($js_file) : false,
			true
		);
	}

	// Render the Taxonomies meta box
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

		$topics_data = self::get_topics_template_data($post->ID);

		require TMV_EM_PATH . 'templates/admin-event-taxonomies-meta-box.php';
	}

	// Render the Event Details meta box
	public static function render_event_details_meta_box(\WP_Post $post): void {
		wp_nonce_field('tmv_save_admin_event_meta', 'tmv_admin_event_meta_nonce');

		$details = self::get_event_details_template_data($post->ID);

		require TMV_EM_PATH . 'templates/admin-event-details-meta-box.php';
	}

	// Return the configuration used both for rendering and saving the non-hierarchical taxonomies shown in the editor
	private static function get_taxonomy_configs(): array {
		return [
			TMV_EM_Event_Types::TAX_FORMAT => [
				'label'    => 'Format',
				'multiple' => false,
				'input'    => 'radio',
				'name'     => 'tmv_tax_format',
				'field'    => 'tmv_tax_format',
			],
			TMV_EM_Event_Types::TAX_INSTITUTION => [
				'label'    => 'Institutions',
				'multiple' => true,
				'input'    => 'checkbox',
				'name'     => 'tmv_tax_institutions[]',
				'field'    => 'tmv_tax_institutions',
			],
			TMV_EM_Event_Types::TAX_LANGUAGE => [
				'label'    => 'Language',
				'multiple' => false,
				'input'    => 'radio',
				'name'     => 'tmv_tax_language',
				'field'    => 'tmv_tax_language',
			],
			TMV_EM_Event_Types::TAX_MODALITY => [
				'label'    => 'Modality',
				'multiple' => false,
				'input'    => 'radio',
				'name'     => 'tmv_tax_modality',
				'field'    => 'tmv_tax_modality',
			],
		];
	}

	// Prepare hierarchical Topics data for the Topics template
	private static function get_topics_template_data(int $post_id): array {
		$all_topics = get_terms([
			'taxonomy'   => TMV_EM_Event_Types::TAX_TOPIC,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		]);

		if (is_wp_error($all_topics) || empty($all_topics)) {
			return [
				'has_topics' => false,
				'parent_topics' => [],
				'child_topics_by_parent' => [],
				'current_terms' => [],
			];
		}

		$current_terms = wp_get_post_terms($post_id, TMV_EM_Event_Types::TAX_TOPIC, ['fields' => 'ids']);
		$current_terms = is_wp_error($current_terms) ? [] : array_map('intval', $current_terms);

		$parent_topics = [];
		$child_topics_by_parent = [];

		foreach ($all_topics as $topic) {
			if ((int) $topic->parent === 0) {
				$parent_topics[$topic->term_id] = $topic;
			} else {
				$child_topics_by_parent[$topic->parent][] = $topic;
			}
		}

		return [
			'has_topics' => true,
			'parent_topics' => $parent_topics,
			'child_topics_by_parent' => $child_topics_by_parent,
			'current_terms' => $current_terms,
		];
	}

	// Prepare all event meta values needed by the Event Details template
	private static function get_event_details_template_data(int $post_id): array {
		$datetime_start = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_START, true);
		$datetime_end = (string) get_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_END, true);

		return [
			'datetime_start_for_input' => $datetime_start !== ''
				? TMV_EM_Event_Types::convert_utc_mysql_to_trieste_datetime_local($datetime_start)
				: '',
			'datetime_end_for_input' => $datetime_end !== ''
				? TMV_EM_Event_Types::convert_utc_mysql_to_trieste_datetime_local($datetime_end)
				: '',
			'description'      => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_DESCRIPTION, true),
			'contact_email'    => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_CONTACT_EMAIL, true),
			'venue_name'       => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_NAME, true),
			'venue_building'   => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_BUILDING, true),
			'venue_room'       => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_ROOM, true),
			'venue_address'    => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_ADDRESS, true),
			'venue_url'        => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_URL, true),
			'online_platform'  => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_PLATFORM, true),
			'online_url'       => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_URL, true),
			'online_notes'     => (string) get_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_NOTES, true),
			'speakers'         => get_post_meta($post_id, TMV_EM_Event_Types::META_SPEAKERS, true),
			'organizers'       => get_post_meta($post_id, TMV_EM_Event_Types::META_ORGANIZERS, true),
		];
	}

	// Normalize a repeatable people group so templates always receive a clean array of person entries
	private static function normalize_people_group($people): array {
		if (!is_array($people)) {
			return [];
		}

		return array_values(array_filter($people, function ($person) {
			return is_array($person);
		}));
	}

	// Build the fixed-size data structure used to render Speaker/Organizer fields
	private static function get_people_group_rows(array $people, int $max_items = 5): array {
		$people = self::normalize_people_group($people);
		$rows = [];

		for ($i = 0; $i < $max_items; $i++) {
			$rows[] = $people[$i] ?? [
				'first_name'  => '',
				'last_name'   => '',
				'affiliation' => '',
				'email'       => '',
			];
		}

		return $rows;
	}

	// Save all taxonomy and meta-box values submitted from the admin editor
	public static function save_admin_meta_boxes(int $post_id): void {
		if (
			!isset($_POST['tmv_admin_event_meta_nonce']) ||
			!wp_verify_nonce(
				sanitize_text_field(wp_unslash($_POST['tmv_admin_event_meta_nonce'])),
				'tmv_save_admin_event_meta'
			)
		) {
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
		self::save_topic_taxonomy($post_id);
		self::save_meta_fields($post_id);
		self::save_people_groups($post_id);
		self::maybe_set_post_pending($post_id);
	}

	// Save the non-hierarchical taxonomies rendered in the side meta box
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

	// Save the hierarchical Topics taxonomy by merging selected parent and child terms into a single final term set
	private static function save_topic_taxonomy(int $post_id): void {
		$parent_topic_ids = [];
		if (isset($_POST['tmv_tax_parent_topics']) && is_array($_POST['tmv_tax_parent_topics'])) {
			$parent_topic_ids = array_map('absint', wp_unslash($_POST['tmv_tax_parent_topics']));
			$parent_topic_ids = array_values(array_filter($parent_topic_ids, function ($term_id) {
				$term = get_term($term_id, TMV_EM_Event_Types::TAX_TOPIC);
				return $term instanceof WP_Term && !is_wp_error($term);
			}));
			$parent_topic_ids = array_values(array_unique($parent_topic_ids));
		}

		$child_topic_ids = [];
		if (isset($_POST['tmv_tax_child_topics']) && is_array($_POST['tmv_tax_child_topics'])) {
			$child_topic_ids = array_map('absint', wp_unslash($_POST['tmv_tax_child_topics']));
			$child_topic_ids = array_values(array_filter($child_topic_ids, function ($term_id) {
				$term = get_term($term_id, TMV_EM_Event_Types::TAX_TOPIC);
				return $term instanceof WP_Term && !is_wp_error($term);
			}));
			$child_topic_ids = array_values(array_unique($child_topic_ids));
		}

		$topic_ids = array_values(array_unique(array_merge($parent_topic_ids, $child_topic_ids)));

		wp_set_post_terms($post_id, $topic_ids, TMV_EM_Event_Types::TAX_TOPIC, false);
	}

	// Save scalar meta fields from the Event Details meta box
	private static function save_meta_fields(int $post_id): void {
		$meta_map = [
			'tmv_description_admin'      => [TMV_EM_Event_Types::META_DESCRIPTION, 'sanitize_textarea_field'],
			'tmv_contact_email_admin'    => [TMV_EM_Event_Types::META_CONTACT_EMAIL, 'sanitize_email'],
			'tmv_venue_name_admin'       => [TMV_EM_Event_Types::META_VENUE_NAME, 'sanitize_text_field'],
			'tmv_venue_building_admin'   => [TMV_EM_Event_Types::META_VENUE_BUILDING, 'sanitize_text_field'],
			'tmv_venue_room_admin'       => [TMV_EM_Event_Types::META_VENUE_ROOM, 'sanitize_text_field'],
			'tmv_venue_address_admin'    => [TMV_EM_Event_Types::META_VENUE_ADDRESS, 'sanitize_text_field'],
			'tmv_venue_url_admin'        => [TMV_EM_Event_Types::META_VENUE_URL, 'esc_url_raw'],
			'tmv_online_platform_admin'  => [TMV_EM_Event_Types::META_ONLINE_PLATFORM, 'sanitize_text_field'],
			'tmv_online_url_admin'       => [TMV_EM_Event_Types::META_ONLINE_URL, 'esc_url_raw'],
			'tmv_online_notes_admin'     => [TMV_EM_Event_Types::META_ONLINE_NOTES, 'sanitize_textarea_field'],
		];

		foreach ($meta_map as $field_name => [$meta_key, $sanitize_callback]) {
			if (!isset($_POST[$field_name])) {
				continue;
			}

			$raw_value = wp_unslash($_POST[$field_name]);
			$value = call_user_func($sanitize_callback, $raw_value);
			update_post_meta($post_id, $meta_key, $value);
		}

		if (isset($_POST['tmv_datetime_start_admin'])) {
			$start_local = sanitize_text_field(wp_unslash($_POST['tmv_datetime_start_admin']));
			$start_utc = $start_local !== ''
				? TMV_EM_Event_Types::convert_trieste_datetime_local_to_utc_mysql($start_local)
				: '';

			if ($start_utc === '') {
				delete_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_START);
			} else {
				update_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_START, $start_utc);
			}
		}

		if (isset($_POST['tmv_datetime_end_admin'])) {
			$end_local = sanitize_text_field(wp_unslash($_POST['tmv_datetime_end_admin']));
			$end_utc = $end_local !== ''
				? TMV_EM_Event_Types::convert_trieste_datetime_local_to_utc_mysql($end_local)
				: '';

			if ($end_utc === '') {
				delete_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_END);
			} else {
				update_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_END, $end_utc);
			}
		}
	}

	// Save repeatable Speaker and Organizer groups
	private static function save_people_groups(int $post_id): void {
		$speakers = isset($_POST['tmv_speakers_admin']) && is_array($_POST['tmv_speakers_admin'])
			? TMV_EM_Event_Types::sanitize_people_group(wp_unslash($_POST['tmv_speakers_admin']))
			: [];

		$organizers = isset($_POST['tmv_organizers_admin']) && is_array($_POST['tmv_organizers_admin'])
			? TMV_EM_Event_Types::sanitize_people_group(wp_unslash($_POST['tmv_organizers_admin']))
			: [];

		if (empty($speakers)) {
			delete_post_meta($post_id, TMV_EM_Event_Types::META_SPEAKERS);
		} else {
			update_post_meta($post_id, TMV_EM_Event_Types::META_SPEAKERS, $speakers);
		}

		if (empty($organizers)) {
			delete_post_meta($post_id, TMV_EM_Event_Types::META_ORGANIZERS);
		} else {
			update_post_meta($post_id, TMV_EM_Event_Types::META_ORGANIZERS, $organizers);
		}
	}

	// If a non-publisher edits a published event in the admin editor, send the event back to pending review
	private static function maybe_set_post_pending(int $post_id): void {
		$post = get_post($post_id);
		if (!$post) {
			return;
		}

		if (
			$post->post_status === 'publish' &&
			current_user_can('edit_post', $post_id) &&
			!current_user_can('publish_posts')
		) {
			wp_update_post([
				'ID'          => $post_id,
				'post_status' => 'pending',
			]);
		}
	}

	// Expose people-group rows to the person-fields template
	public static function get_template_people_rows(array $people, int $max_items = 5): array {
		return self::get_people_group_rows($people, $max_items);
	}
}

TMV_EM_Admin_Event_Editor::init();
