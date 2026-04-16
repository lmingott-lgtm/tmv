<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_PEF_Plugin {
	public static function init(): void {
		add_action('init', [TMV_PEF_Post_Types::class, 'register']);
		add_action('init', [TMV_PEF_Post_Types::class, 'register_meta']);

		TMV_PEF_Public_Form::init();
		TMV_PEF_Admin_Columns::init();
		TMV_PEF_Admin_Event_Edit::init();
		TMV_PEF_Auth::init();
	}

	public static function activate(): void {
		TMV_PEF_Post_Types::register();
		TMV_PEF_Post_Types::register_meta();
		TMV_PEF_Post_Types::ensure_default_terms();
		TMV_PEF_Auth::register_reviewer_role();
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
