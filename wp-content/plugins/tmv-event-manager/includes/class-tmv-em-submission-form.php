<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Submission_Form {
	const NONCE_ACTION = 'tmv_public_event_form_submit';
	const SHORTCODE = 'tmv_event_submission_form';

	public static function init(): void {
		add_shortcode(self::SHORTCODE, [__CLASS__, 'render_shortcode']);
		add_action('init', [__CLASS__, 'handle_form_submission']);
	}

	public static function render_shortcode(): string {
		self::enqueue_assets();

		if (!is_user_logged_in()) {
			auth_redirect();
		}

		if (!current_user_can('edit_posts')) {
			wp_die('You are not allowed to access this page.');
		}

		$formats = self::get_terms_safe(TMV_EM_Event_Types::TAX_FORMAT);
		$institutions = self::get_terms_safe(TMV_EM_Event_Types::TAX_INSTITUTION);
		$languages = self::get_terms_safe(TMV_EM_Event_Types::TAX_LANGUAGE);
		$modalities = self::get_terms_safe(TMV_EM_Event_Types::TAX_MODALITY);

		$message = '';
		if (isset($_GET['tmv_form_status'])) {
			$status = sanitize_text_field(wp_unslash($_GET['tmv_form_status']));

			if ($status === 'success') {
				$message = '<div class="tmv-form-notice tmv-form-success">Event submitted successfully.</div>';
			} elseif ($status === 'error') {
				$message = '<div class="tmv-form-notice tmv-form-error">There was an error while submitting the event.</div>';
			}
		}

		$value_start = '';
		$value_end = '';

		ob_start();

		$template_path = TMV_EM_PATH . 'templates/submission-form.php';

		if (!file_exists($template_path)) {
			return '<div class="tmv-form-notice tmv-form-error">Form template not found.</div>';
		}

		$topics_data = TMV_EM_Event_Types::get_topics_template_data();
		include $template_path;

		return ob_get_clean();
	}

	public static function handle_form_submission(): void {
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			return;
		}

		if (empty($_POST['tmv_public_event_form_submitted'])) {
			return;
		}

		if (!is_user_logged_in() || !current_user_can('edit_posts')) {
			self::redirect_with_status('error');
		}

		if (!empty($_POST['tmv_hp_field'])) {
			wp_die('Spam detected');
		}

		if (
			empty($_POST['tmv_public_event_form_nonce']) ||
			!wp_verify_nonce(
				sanitize_text_field(wp_unslash($_POST['tmv_public_event_form_nonce'])),
				self::NONCE_ACTION
			)
		) {
			self::redirect_with_status('error');
		}

		$title = isset($_POST['tmv_title']) ? sanitize_text_field(wp_unslash($_POST['tmv_title'])) : '';
		$description = isset($_POST['tmv_description']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_description'])) : '';
		$datetime_start_input = isset($_POST['tmv_datetime_start']) ? sanitize_text_field(wp_unslash($_POST['tmv_datetime_start'])) : '';
		$datetime_end_input = isset($_POST['tmv_datetime_end']) ? sanitize_text_field(wp_unslash($_POST['tmv_datetime_end'])) : '';

		$format_id = isset($_POST['tmv_format']) ? absint(wp_unslash($_POST['tmv_format'])) : 0;
		$format_id = self::validate_single_term_id_for_taxonomy(
			$format_id,
			TMV_EM_Event_Types::TAX_FORMAT
		);

		$institution_ids = [];
		if (isset($_POST['tmv_institutions']) && is_array($_POST['tmv_institutions'])) {
			$institution_ids = array_map('absint', wp_unslash($_POST['tmv_institutions']));
			$institution_ids = self::validate_term_ids_for_taxonomy(
				$institution_ids,
				TMV_EM_Event_Types::TAX_INSTITUTION
			);
		}

		$language_id = isset($_POST['tmv_language']) ? absint(wp_unslash($_POST['tmv_language'])) : 0;
		$language_id = self::validate_single_term_id_for_taxonomy(
			$language_id,
			TMV_EM_Event_Types::TAX_LANGUAGE
		);

		$modality_id = isset($_POST['tmv_modality']) ? absint(wp_unslash($_POST['tmv_modality'])) : 0;
		$modality_id = self::validate_single_term_id_for_taxonomy(
			$modality_id,
			TMV_EM_Event_Types::TAX_MODALITY
		);

		$modality_slug = '';
		if ($modality_id > 0) {
			$modality_term = get_term($modality_id, TMV_EM_Event_Types::TAX_MODALITY);

			if ($modality_term instanceof WP_Term && !is_wp_error($modality_term)) {
				$modality_slug = $modality_term->slug;
			} else {
				$modality_id = 0;
			}
		}

		$parent_topic_ids = [];
		if (isset($_POST['tmv_parent_topics']) && is_array($_POST['tmv_parent_topics'])) {
			$parent_topic_ids = array_map('absint', wp_unslash($_POST['tmv_parent_topics']));
			$parent_topic_ids = self::validate_term_ids_for_taxonomy(
				$parent_topic_ids,
				TMV_EM_Event_Types::TAX_TOPIC
			);
		}

		$topic_ids = [];
		if (isset($_POST['tmv_topics']) && is_array($_POST['tmv_topics'])) {
			$topic_ids = array_map('absint', wp_unslash($_POST['tmv_topics']));
			$topic_ids = self::validate_term_ids_for_taxonomy(
				$topic_ids,
				TMV_EM_Event_Types::TAX_TOPIC
			);
		}

		$contact_email = isset($_POST['tmv_contact_email']) ? sanitize_email(wp_unslash($_POST['tmv_contact_email'])) : '';

		$venue_name = isset($_POST['tmv_venue_name']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_name'])) : '';
		$venue_building = isset($_POST['tmv_venue_building']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_building'])) : '';
		$venue_room = isset($_POST['tmv_venue_room']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_room'])) : '';
		$venue_address = isset($_POST['tmv_venue_address']) ? sanitize_text_field(wp_unslash($_POST['tmv_venue_address'])) : '';
		$venue_url = isset($_POST['tmv_venue_url']) ? esc_url_raw(wp_unslash($_POST['tmv_venue_url'])) : '';

		$online_platform = isset($_POST['tmv_online_platform']) ? sanitize_text_field(wp_unslash($_POST['tmv_online_platform'])) : '';
		$online_url = isset($_POST['tmv_online_url']) ? esc_url_raw(wp_unslash($_POST['tmv_online_url'])) : '';
		$online_notes = isset($_POST['tmv_online_notes']) ? sanitize_textarea_field(wp_unslash($_POST['tmv_online_notes'])) : '';

		$speakers = isset($_POST['tmv_speakers']) && is_array($_POST['tmv_speakers'])
			? TMV_EM_Event_Types::sanitize_people_group(wp_unslash($_POST['tmv_speakers']))
			: [];

		$organizers = isset($_POST['tmv_organizers']) && is_array($_POST['tmv_organizers'])
			? TMV_EM_Event_Types::sanitize_people_group(wp_unslash($_POST['tmv_organizers']))
			: [];

		if (
			$title === '' ||
			$format_id <= 0 ||
			empty($institution_ids) ||
			$modality_id <= 0 ||
			$datetime_start_input === '' ||
			$datetime_end_input === ''
		) {
			self::redirect_with_status('error');
		}

		$datetime_start_utc = TMV_EM_Event_Types::convert_datetime_local_to_utc_mysql($datetime_start_input);
		$datetime_end_utc = TMV_EM_Event_Types::convert_datetime_local_to_utc_mysql($datetime_end_input);

		if ($datetime_start_utc === '' || $datetime_end_utc === '') {
			self::redirect_with_status('error');
		}

		if (strtotime($datetime_end_utc) < strtotime($datetime_start_utc)) {
			self::redirect_with_status('error');
		}

		if (
			in_array($modality_slug, ['in-person', 'hybrid'], true) &&
			$venue_name === ''
		) {
			self::redirect_with_status('error');
		}

		$post_id = wp_insert_post([
			'post_type'   => TMV_EM_Event_Types::CPT,
			'post_status' => 'pending',
			'post_title'  => $title,
			'post_author' => get_current_user_id(),
		], true);

		if (is_wp_error($post_id) || !$post_id) {
			self::redirect_with_status('error');
		}

		wp_set_post_terms($post_id, [$format_id], TMV_EM_Event_Types::TAX_FORMAT, false);
		wp_set_post_terms($post_id, $institution_ids, TMV_EM_Event_Types::TAX_INSTITUTION, false);
		wp_set_post_terms($post_id, [$modality_id], TMV_EM_Event_Types::TAX_MODALITY, false);

		if ($language_id > 0) {
			wp_set_post_terms($post_id, [$language_id], TMV_EM_Event_Types::TAX_LANGUAGE, false);
		}

		$all_topic_ids = array_values(array_unique(array_merge($parent_topic_ids, $topic_ids)));

		if (!empty($all_topic_ids)) {
			wp_set_post_terms($post_id, $all_topic_ids, TMV_EM_Event_Types::TAX_TOPIC, false);
		}

		update_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_START, $datetime_start_utc);
		update_post_meta($post_id, TMV_EM_Event_Types::META_DATETIME_END, $datetime_end_utc);
		update_post_meta($post_id, TMV_EM_Event_Types::META_DESCRIPTION, $description);
		update_post_meta($post_id, TMV_EM_Event_Types::META_CONTACT_EMAIL, $contact_email);

		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_NAME, $venue_name);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_BUILDING, $venue_building);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_ROOM, $venue_room);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_ADDRESS, $venue_address);
		update_post_meta($post_id, TMV_EM_Event_Types::META_VENUE_URL, $venue_url);

		update_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_PLATFORM, $online_platform);
		update_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_URL, $online_url);
		update_post_meta($post_id, TMV_EM_Event_Types::META_ONLINE_NOTES, $online_notes);

		update_post_meta($post_id, TMV_EM_Event_Types::META_SPEAKERS, $speakers);
		update_post_meta($post_id, TMV_EM_Event_Types::META_ORGANIZERS, $organizers);

		self::redirect_with_status('success');
	}

	private static function get_terms_safe(string $taxonomy): array {
		$terms = get_terms([
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		]);
	
		return is_wp_error($terms) ? [] : $terms;
	}

	private static function redirect_with_status(string $status): void {
		$redirect_url = wp_get_referer();

		if (!$redirect_url) {
			$redirect_url = home_url('/');
		}

		$redirect_url = add_query_arg('tmv_form_status', $status, $redirect_url);
		wp_safe_redirect($redirect_url);
		exit;
	}

	public static function enqueue_assets(): void {
		$css_file = TMV_EM_PATH . 'assets/css/submission-form.css';
		$js_file  = TMV_EM_PATH . 'assets/js/submission-form.js';
	
		wp_enqueue_style(
			'submission-form',
			TMV_EM_URL . 'assets/css/submission-form.css',
			[],
			file_exists($css_file) ? filemtime($css_file) : false
		);
	
		wp_enqueue_script(
			'submission-form',
			TMV_EM_URL . 'assets/js/submission-form.js',
			[],
			file_exists($js_file) ? filemtime($js_file) : false,
			true
		);
	}

	private static function validate_term_ids_for_taxonomy(array $term_ids, string $taxonomy): array {
		$valid_term_ids = [];

		foreach ($term_ids as $term_id) {
			$term_id = absint($term_id);

			if (!$term_id) {
				continue;
			}

			$term = get_term($term_id, $taxonomy);

			if ($term instanceof WP_Term && !is_wp_error($term)) {
				$valid_term_ids[] = $term_id;
			}
		}

		return array_values(array_unique($valid_term_ids));
	}

	private static function validate_single_term_id_for_taxonomy(int $term_id, string $taxonomy): int {
		$term_id = absint($term_id);

		if (!$term_id) {
			return 0;
		}

		$term = get_term($term_id, $taxonomy);

		if ($term instanceof WP_Term && !is_wp_error($term)) {
			return $term_id;
		}

		return 0;
	}
}
