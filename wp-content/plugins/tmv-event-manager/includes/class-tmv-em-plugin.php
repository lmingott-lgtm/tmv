<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Plugin {
	public static function init(): void {
		add_action('init', [TMV_EM_Event_Types::class, 'register']);
		add_action('init', [TMV_EM_Event_Types::class, 'register_meta']);
		add_action('init', array('TMV_EM_Public_Templates', 'register_shortcodes'));

		TMV_EM_Auth::init();
		TMV_EM_Submission_Form::init();
		TMV_EM_Admin_Columns::init();
		TMV_EM_Admin_Event_Editor::init();
		TMV_EM_My_Events::init();
		TMV_EM_Notifications::init();
		TMV_EM_Public_Templates::register();
		TMV_EM_SE_REST_API::init();
	}

	public static function activate(): void {
		TMV_EM_Event_Types::register();
		TMV_EM_Event_Types::register_meta();
		TMV_EM_Event_Types::ensure_default_terms();
		
		TMV_EM_Auth::register_reviewer_role();
		update_option('tmv_em_reviewer_role_version', TMV_EM_Auth::REVIEWER_ROLE_VERSION);
		
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
