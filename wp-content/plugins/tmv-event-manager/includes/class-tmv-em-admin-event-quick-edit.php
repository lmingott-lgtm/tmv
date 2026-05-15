<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Admin_Event_Quick_Edit {

	// Register hooks needed for minor Quick Edit layout adjustments
	public static function init(): void {
		add_action(
			'admin_enqueue_scripts',
			[self::class, 'enqueue_quick_edit_assets']
		);
	}

	// Load the JS file used to adjust the native WordPress Quick Edit layout
	public static function enqueue_quick_edit_assets(string $hook): void {
		if ($hook !== 'edit.php') {
			return;
		}

		$screen = get_current_screen();
		if (!$screen || $screen->post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}

		$js_file = TMV_EM_PATH . 'assets/js/admin-event-quick-edit.js';

		wp_enqueue_script(
			'admin-event-quick-edit',
			TMV_EM_URL . 'assets/js/admin-event-quick-edit.js',
			['jquery', 'inline-edit-post'],
			file_exists($js_file) ? filemtime($js_file) : false,
			true
		);
	}
}
