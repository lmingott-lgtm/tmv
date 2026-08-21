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

	/* Front-end pages reserved to authenticated users with event-editing capabilities */
	private const PROTECTED_SHORTCODES = [
		TMV_EM_Submission_Form::SHORTCODE,
		TMV_EM_My_Events::SHORTCODE,
	];

	/* Template partials that define shared rendering functions */
	private const TEMPLATE_FUNCTION_FILES = [
		'autocomplete-field.php',
		'occurrence-fields.php',
		'person-fields.php',
		'event-filters.php',
		'person-links.php',
		'icons.php',
	];

	/* Load every template partial that defines rendering functions */
	/* NOTE: Loaded once, centrally, so that no template has to remember its own require_once and
	   the front-end and the admin editor always have the same partials available */
	public static function load_template_functions(): void {
		foreach (self::TEMPLATE_FUNCTION_FILES as $template_file) {
			$template_path = TMV_EM_PATH . 'templates/' . $template_file;

			if (file_exists($template_path)) {
				require_once $template_path;
			}
		}
	}
	
	/* Register all necessary hooks */
	public static function init(): void {
		self::load_template_functions();
	
		add_action('init', [TMV_EM_Event_Types::class, 'register']);
		add_action('init', [TMV_EM_Event_Types::class, 'register_event_meta']);
		add_action('template_redirect', [__CLASS__, 'enforce_protected_page_access'], 5);
	
		TMV_EM_Event_Types::init();
		TMV_EM_Event_Relationships::init();
		TMV_EM_Auth::init();
		TMV_EM_Submission_Form::init();
		TMV_EM_Admin_Columns::init();
		TMV_EM_Admin_Event_Editor::init();
		TMV_EM_My_Events::init();
		TMV_EM_Notifications::init();
		TMV_EM_Public_Templates::init();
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

	/* Enqueue the shared event UI script with every label and limit its modules need */
	/* NOTE: Single localization object: the shared module is the only consumer of all of these, and
	   splitting them across per-page objects gave no benefit while doubling the naming conventions */
	public static function enqueue_shared_event_ui_script(): void {
		static $is_localized = false;
		
		self::enqueue_script('tmv-em-event-ui-shared', 'assets/js/tmv-em-event-ui-shared.js');
		
		if ($is_localized) {
			return;
		}
		
		$is_localized = true;

		wp_localize_script('tmv-em-event-ui-shared', 'tmvEventUIL10n',
			[
				/* Limits */
				'maxOccurrences'				=> TMV_EM_Event_Datetime::MAX_OCCURRENCES,
				'maxPeople'						=> TMV_EM_Event_Data::MAX_PEOPLE,
				'formatsWithVenue'				=> TMV_EM_Event_Types::FORMATS_WITH_VENUE,
				'formatsWithOnline'				=> TMV_EM_Event_Types::FORMATS_WITH_ONLINE,

				/* Occurrence validation */
				'singleDayLastMinuteError'		=> __('For a single-day occurrence, start time cannot be 23:59.', 'tmv-event-manager'),
				'occurrenceOverlapError'		=> __('Occurrences of the same event cannot overlap. Please choose a different date or time.', 'tmv-event-manager'),
				'singleRelationshipError'		=> __('Every occurrence of the single event must take place entirely within one occurrence of the selected container event.', 'tmv-event-manager'),
				'containerRelationshipError'	=> __('Every occurrence of each selected contained event must take place entirely within one occurrence of the container event.', 'tmv-event-manager'),

				/* Venue fields */
				'selectBuilding'				=> __('Select building', 'tmv-event-manager'),
				'selectRoom'					=> __('Select room', 'tmv-event-manager'),

				/* Autocomplete and counters */
				'removeEvent'					=> __('Remove event', 'tmv-event-manager'),
				'suggestionsError'				=> __('Event suggestions could not be loaded.', 'tmv-event-manager'),
				'characters'					=> __('characters', 'tmv-event-manager'),

				/* Submission form */
				'institutionRequired'			=> __('Please select at least one organizing institution.', 'tmv-event-manager'),
			]
		);
	}

	/* Send anonymous or unauthorized visitors away from the protected pages before any output is produced */
	public static function enforce_protected_page_access(): void {
		if (!is_singular()) {
			return;
		}

		$post = get_post();

		if (!$post instanceof WP_Post) {
			return;
		}

		$page_is_protected = false;

		foreach (self::PROTECTED_SHORTCODES as $shortcode) {
			if (has_shortcode((string) $post->post_content, $shortcode)) {
				$page_is_protected = true;

				break;
			}
		}

		if (!$page_is_protected) {
			return;
		}

		if (!is_user_logged_in()) {
			auth_redirect();
		}
	}

	/* Render one plugin template into a string, with its variables in scope */
	/* NOTE: extract() is used deliberately and only with an explicit, caller-built array: templates
	   read plain variable names, and EXTR_SKIP prevents any collision with local scope */
	public static function render_template(string $template_file, array $variables = []): string {
		$template_path = TMV_EM_PATH . 'templates/' . $template_file;

		if (!file_exists($template_path)) {
			return '<div class="tmv-notice tmv-notice--error">'
				. esc_html__('Template not found.', 'tmv-event-manager')
				. '</div>';
		}

		extract($variables, EXTR_SKIP);

		ob_start();

		include $template_path;

		return (string) ob_get_clean();
	}
}
