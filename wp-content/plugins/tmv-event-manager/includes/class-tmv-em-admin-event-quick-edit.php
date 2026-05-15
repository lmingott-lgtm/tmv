<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Admin_Event_Quick_Edit {

	public static function init(): void {
		add_action(
			'admin_head-edit.php',
			[self::class, 'print_quick_edit_alignment_css']
		);
	}

	public static function print_quick_edit_alignment_css(): void {
		$screen = get_current_screen();

		if (!$screen || $screen->post_type !== TMV_EM_Event_Types::CPT) {
			return;
		}
		?>
		<style>
			body.post-type-<?php echo esc_attr(TMV_EM_Event_Types::CPT); ?> .inline-edit-row fieldset.inline-edit-col-right {
				padding-top: 13px;
			}
		</style>
		<?php
	}
}
