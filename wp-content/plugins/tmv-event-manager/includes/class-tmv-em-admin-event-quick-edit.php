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

}
