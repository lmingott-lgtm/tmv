<?php

if (!defined('ABSPATH')) {
	exit;
}

/* =================================================================================
   TMV EM PLUGIN
------------------------------------------------------------------------------------
   Coordinates the plugin components initialization, activation, and deactivation
================================================================================= */

final class TMV_EM_Plugin {
	
	/* Register all necessary hooks */
	public static function init(): void {
		add_action('init', [TMV_EM_Event_Types::class, 'register']);
		add_action('init', [TMV_EM_Event_Types::class, 'register_event_meta']);
		add_action('init', [TMV_EM_Public_Templates::class, 'register_shortcodes']);

		TMV_EM_Auth::init();
		TMV_EM_Submission_Form::init();
		TMV_EM_Admin_Columns::init();
		TMV_EM_Admin_Event_Editor::init();
		TMV_EM_My_Events::init();
		TMV_EM_Notifications::init();
		TMV_EM_Public_Templates::register();
		TMV_EM_REST_API::init();
	}

	/* Run all the operations needed for plugin activation */
	public static function activate(): void {
		TMV_EM_Event_Types::register();
		TMV_EM_Event_Types::ensure_default_terms();

		TMV_EM_Auth::install_reviewer_role();

		flush_rewrite_rules();
	}

	/* Run all the operations needed for plugin deactivation */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/* Enqueue a plugin stylesheet using its file modification time as version */
	public static function enqueue_style(string $handle, string $relative_path, array $dependencies = []): void {
		$file = TMV_EM_PATH . $relative_path;

		wp_enqueue_style(
			$handle,
			TMV_EM_URL . $relative_path,
			$dependencies,
			file_exists($file) ? (string) filemtime($file) : false
		);
	}

	/* Enqueue a plugin script using its file modification time as version */
	public static function enqueue_script(string $handle, string $relative_path, array $dependencies = []): void {
		$file = TMV_EM_PATH . $relative_path;

		wp_enqueue_script(
			$handle,
			TMV_EM_URL . $relative_path,
			$dependencies,
			file_exists($file) ? (string) filemtime($file) : false,
			true
		);
	}

	/* Enqueue the shared event UI script with its localized labels */
	public static function enqueue_shared_event_ui_script(): void {
		self::enqueue_script('tmv-em-event-ui-shared', 'assets/js/tmv-em-event-ui-shared.js');

		wp_localize_script('tmv-em-event-ui-shared', 'tmvEventUIL10n',
			[
				'singleDayLastMinuteError'	=> __('For a single-day occurrence, start time cannot be 23:59.', 'tmv-event-manager'),
				'removeEvent'				=> __('Remove event', 'tmv-event-manager'),
				'suggestionsError'			=> __('Event suggestions could not be loaded.', 'tmv-event-manager'),
				'characters'				=> __('characters', 'tmv-event-manager'),
			]
		);
	}

	/* Return the validation labels shared by the submission form and the admin event editor */
	public static function get_shared_event_form_labels(): array {
		return [
			'singleRelationshipError'		=> __('Every occurrence of the single event must take place entirely within one occurrence of the selected container event.', 'tmv-event-manager'),
			'containerRelationshipError'	=> __('Every occurrence of each selected contained event must take place entirely within one occurrence of the container event.', 'tmv-event-manager'),
			'selectBuilding'				=> __('Select building', 'tmv-event-manager'),
			'selectRoom'					=> __('Select room', 'tmv-event-manager'),
		];
	}

	/* Check whether the page currently being served contains one plugin shortcode */
	public static function current_page_has_shortcode(string $shortcode): bool {
		if (!is_singular()) {
			return false;
		}

		$post = get_post();

		return $post instanceof WP_Post && has_shortcode((string) $post->post_content, $shortcode);
	}
}
