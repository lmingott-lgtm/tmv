<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_PEF_Public_Form {
	const NONCE_ACTION = 'tmv_public_event_form_submit';
	const SHORTCODE = 'tmv_event_submission_form';

	public static function init(): void {
		add_shortcode(self::SHORTCODE, [__CLASS__, 'render_shortcode']);
		add_action('init', [__CLASS__, 'handle_form_submission']);
	}

	public static function render_shortcode(): string {
		if (!is_user_logged_in()) {
			auth_redirect();
		}

		if (!current_user_can('edit_posts')) {
			wp_die('You are not allowed to access this page.');
		}
		
		$formats = get_terms([
			'taxonomy'   => TMV_PEF_Post_Types::TAX_FORMAT,
			'hide_empty' => false,
		]);
		
		$institutions = get_terms([
			'taxonomy'   => TMV_PEF_Post_Types::TAX_INSTITUTION,
			'hide_empty' => false,
		]);

		$languages = get_terms([
			'taxonomy'   => TMV_PEF_Post_Types::TAX_LANGUAGE,
			'hide_empty' => false,
		]);
		
		$modalities = get_terms([
			'taxonomy'   => TMV_PEF_Post_Types::TAX_MODALITY,
			'hide_empty' => false,
		]);

		$topics = get_terms([
			'taxonomy'   => TMV_PEF_Post_Types::TAX_TOPIC,
			'hide_empty' => false,
		]);

		$message = '';
		if (isset($_GET['tmv_form_status'])) {
			$status = sanitize_text_field(wp_unslash($_GET['tmv_form_status']));
			if ($status === 'success') {
				$message = '<div class="tmv-form-notice tmv-form-success">Event submitted successfully.</div>';
			} elseif ($status === 'error') {
				$message = '<div class="tmv-form-notice tmv-form-error">There was an error while submitting the event.</div>';
			}
		}

		ob_start();
		
    include TMV_PEF_PATH . 'templates/public-event-form.php';

		return ob_get_clean();
	}

	public static function handle_form_submission(): void {
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			return;
		}

		if (empty($_POST['tmv_public_event_form_submitted'])) {
			return;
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
		$format_id = isset($_POST['tmv_format']) ? absint($_POST['tmv_format']) : 0;
		$institution_id = isset($_POST['tmv_institution']) ? absint($_POST['tmv_institution']) : 0;
		$modality_id = isset($_POST['tmv_modality']) ? absint($_POST['tmv_modality']) : 0;
		$datetime_start_input = isset($_POST['tmv_datetime_start']) ? sanitize_text_field(wp_unslash($_POST['tmv_datetime_start'])) : '';
		$datetime_end_input = isset($_POST['tmv_datetime_end']) ? sanitize_text_field(wp_unslash($_POST['tmv_datetime_end'])) : '';
		$url = isset($_POST['tmv_url']) ? esc_url_raw(wp_unslash($_POST['tmv_url'])) : '';

		$topic_ids = [];
		if (isset($_POST['tmv_topics']) && is_array($_POST['tmv_topics'])) {
			$topic_ids = array_map('absint', wp_unslash($_POST['tmv_topics']));
			$topic_ids = array_filter($topic_ids);
		}

		if ($title === '' || $format_id <= 0 || $institution_id <= 0 || $modality_id <= 0 || $datetime_start_input === '' || $datetime_end_input === '' || empty($topic_ids) || $url === '') {
			self::redirect_with_status('error');
		}

		$datetime_start_utc = TMV_PEF_Post_Types::convert_datetime_local_to_utc_mysql($datetime_start_input);
		$datetime_end_utc   = TMV_PEF_Post_Types::convert_datetime_local_to_utc_mysql($datetime_end_input);

		if ($datetime_start_utc === '' || $datetime_end_utc === '') {
			self::redirect_with_status('error');
		}

		$post_id = wp_insert_post([
			'post_type'   => TMV_PEF_Post_Types::CPT,
			'post_status' => 'pending',
			'post_title'  => $title,
		], true);

		if (is_wp_error($post_id) || !$post_id) {
			self::redirect_with_status('error');
		}

		wp_set_post_terms($post_id, [$format_id], TMV_PEF_Post_Types::TAX_FORMAT, false);
		wp_set_post_terms($post_id, [$institution_id], TMV_PEF_Post_Types::TAX_INSTITUTION, false);
		wp_set_post_terms($post_id, [$modality_id], TMV_PEF_Post_Types::TAX_MODALITY, false);
		wp_set_post_terms($post_id, $topic_ids, TMV_PEF_Post_Types::TAX_TOPIC, false);

		update_post_meta($post_id, TMV_PEF_Post_Types::META_DATETIME_START, $datetime_start_utc);
		update_post_meta($post_id, TMV_PEF_Post_Types::META_DATETIME_END, $datetime_end_utc);
		update_post_meta($post_id, TMV_PEF_Post_Types::META_URL, $url);

		self::redirect_with_status('success');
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
}
