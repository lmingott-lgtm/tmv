<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Admin_Event_Quick_Edit {

	// Register all hooks needed for the custom Quick Edit interface
	public static function init(): void {
		add_action(
			'quick_edit_custom_box',
			[self::class, 'render_quick_edit_fields'],
			10,
			2
		);

		add_action(
			'admin_enqueue_scripts',
			[self::class, 'enqueue_quick_edit_assets']
		);

		add_action(
			'save_post_' . TMV_EM_Event_Types::CPT,
			[self::class, 'save_quick_edit_terms']
		);
	}

	// Render the custom Quick Edit fields for the event CPT
	public static function render_quick_edit_fields(string $column_name, string $post_type): void {
		if ($post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}

		// Prevent the custom fields from being rendered multiple times
		static $printed = false;
		if ($printed) {
			return;
		}
		$printed = true;

		// Add a nonce field to validate Quick Edit submissions securely
		wp_nonce_field('tmv_quick_edit_terms', 'tmv_quick_edit_terms_nonce');

		// Load all available Format taxonomy terms
		$format_terms = get_terms([
			'taxonomy'   => TMV_EM_Event_Types::TAX_FORMAT,
			'hide_empty' => false,
		]);

		// Load all available Institution taxonomy terms
		$institution_terms = get_terms([
			'taxonomy'   => TMV_EM_Event_Types::TAX_INSTITUTION,
			'hide_empty' => false,
		]);

		// Load the HTML template containing the custom Quick Edit UI
		require TMV_EM_PATH . 'templates/admin-event-quick-edit-fields.php';
	}

	// Load the CSS and JS files needed by the custom Quick Edit UI
	public static function enqueue_quick_edit_assets(string $hook): void {
		if ($hook !== 'edit.php') {
			return;
		}

		$screen = get_current_screen();
		if (!$screen || $screen->post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}

		$css_file = TMV_EM_PATH . 'assets/css/admin-event-quick-edit-fields.css';
		$js_file  = TMV_EM_PATH . 'assets/js/admin-event-quick-edit.js';

		wp_enqueue_style(
			'admin-event-quick-edit',
			TMV_EM_URL . 'assets/css/admin-event-quick-edit-fields.css',
			[],
			file_exists($css_file) ? filemtime($css_file) : false
		);

		wp_enqueue_script(
			'admin-event-quick-edit',
			TMV_EM_URL . 'assets/js/admin-event-quick-edit.js',
			['jquery', 'inline-edit-post'],
			file_exists($js_file) ? filemtime($js_file) : false,
			true
		);
	}

	// Save the taxonomy values submitted through the custom Quick Edit form
	public static function save_quick_edit_terms(int $post_id): void {
		if (get_post_type($post_id) !== TMV_EM_Event_Types::CPT) {
			return;
		}

		if (
			!isset($_POST['tmv_quick_edit_terms_nonce']) ||
			!wp_verify_nonce(
				sanitize_text_field(wp_unslash($_POST['tmv_quick_edit_terms_nonce'])),
				'tmv_quick_edit_terms'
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

		// Save the selected Format term if present and valid
		$format_id = isset($_POST['tmv_quick_edit_format'])
			? absint(wp_unslash($_POST['tmv_quick_edit_format']))
			: 0;

		if ($format_id > 0) {
			$term = get_term($format_id, TMV_EM_Event_Types::TAX_FORMAT);

			if ($term instanceof WP_Term && !is_wp_error($term)) {
				wp_set_post_terms(
					$post_id,
					[$format_id],
					TMV_EM_Event_Types::TAX_FORMAT,
					false
				);
			}
		}

		// Save the selected Institution terms if present and valid
		$institution_ids = [];

		if (
			isset($_POST['tmv_quick_edit_institutions']) &&
			is_array($_POST['tmv_quick_edit_institutions'])
		) {
			$institution_ids = array_map(
				'absint',
				wp_unslash($_POST['tmv_quick_edit_institutions'])
			);

			$institution_ids = array_values(array_filter(
				$institution_ids,
				function ($term_id) {
					$term = get_term($term_id, TMV_EM_Event_Types::TAX_INSTITUTION);

					return $term instanceof WP_Term && !is_wp_error($term);
				}
			));

			$institution_ids = array_values(array_unique($institution_ids));
		}

		wp_set_post_terms(
			$post_id,
			$institution_ids,
			TMV_EM_Event_Types::TAX_INSTITUTION,
			false
		);
	}
}

TMV_EM_Admin_Event_Quick_Edit::init();
