<?php

if (!defined('ABSPATH')) {
	exit;
}

/* ========================================================================================================
   TMV EM PUBLIC TEMPLATES
-----------------------------------------------------------------------------------------------------------
   Manages templates, shortcodes, and resources for the public calendar, archive, and single-event pages
======================================================================================================== */

final class TMV_EM_Public_Templates {

	/* Register hooks */
	public static function register(): void {
		add_filter('single_template', [__CLASS__, 'load_single_event_template']);
		add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
	}

	/* Register shortcodes */
	public static function register_shortcodes(): void {
		add_shortcode('tmv_public_calendar', [__CLASS__, 'render_events_calendar']);
		add_shortcode('tmv_event_archive', [__CLASS__, 'render_event_archive']);
	}

	/* Return the ID of the single event page the current visitor is allowed to see */
	private static function get_viewable_single_event_id(): int {
		if (!is_singular(TMV_EM_Event_Types::CPT)) {
			return 0;
		}

		$event_id = get_queried_object_id();

		if ($event_id <= 0) {
			return 0;
		}

		if (TMV_EM_Event_Types::event_is_publicly_accessible($event_id)) {
			return $event_id;
		}

		$is_authorized_preview = is_user_logged_in() && current_user_can('edit_post', $event_id);

		return $is_authorized_preview ? $event_id : 0;
	}

	/* Check whether a single event page is visible only as an editorial preview */
	public static function event_is_preview_only(int $event_id): bool {
		return $event_id > 0 && !TMV_EM_Event_Types::event_is_publicly_accessible($event_id);
	}

	/* Load the custom single-event template */
	public static function load_single_event_template(string $template): string {
		if (!is_singular(TMV_EM_Event_Types::CPT)) {
			return $template;
		}

		if (self::get_viewable_single_event_id() <= 0) {
			global $wp_query;

			$wp_query->set_404();

			status_header(404);
			nocache_headers();

			$template_404 = get_404_template();

			return $template_404 !== '' ? $template_404 : $template;
		}

		$plugin_template = TMV_EM_PATH . 'templates/single-event.php';

		return file_exists($plugin_template) ? $plugin_template : $template;
	}

	/* Render one or more plugin templates into a string */
	private static function render_templates(array $template_files): string {
		ob_start();

		foreach (array_unique($template_files) as $template_file) {
			$template_path = TMV_EM_PATH . 'templates/' . $template_file;

			if (file_exists($template_path)) {
				include $template_path;
			}
		}

		return (string) ob_get_clean();
	}

	/* Render the public calendar shortcode */
	public static function render_events_calendar(): string {
		wp_enqueue_style('tmv-fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.css', [], '6.1.19');

		self::enqueue_shared_public_assets();
		self::enqueue_event_modal_assets();

		TMV_EM_Plugin::enqueue_style('tmv-public-calendar', 'assets/css/public-calendar.css', ['tmv-em-shared']);

		wp_enqueue_script('tmv-fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.js', [], '6.1.19', true);
		wp_enqueue_script('tmv-fullcalendar-locales', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/locales-all.global.min.js', ['tmv-fullcalendar'], '6.1.19', true);

		TMV_EM_Plugin::enqueue_script('tmv-public-calendar', 'assets/js/public-calendar.js', [
			'tmv-fullcalendar',
			'tmv-fullcalendar-locales',
			'tmv-event-modal',
			'tmv-em-event-ui-shared',
		]);

		wp_localize_script('tmv-public-calendar', 'tmvPublicCalendar',
			[
				'eventsEndpoint' => rest_url('v1/events'),
						   
				'labels' => [
					'today' => __('Today', 'tmv-event-manager'),
					'month'	=> __('Month', 'tmv-event-manager'),
					'week'	=> __('Week', 'tmv-event-manager'),
					'day'	=> __('Day', 'tmv-event-manager'),
					'list'	=> __('List', 'tmv-event-manager'),
					'openEvent'		=> __('Open 1 event on', 'tmv-event-manager'),
					'openEvents'	=> __('Open events on', 'tmv-event-manager'),
					'eventsLoadError'		=> __('Events could not be loaded.', 'tmv-event-manager'),
				],
			]
		);

		return self::render_templates(['public-calendar.php', 'event-modal.php']);
	}

	/* Render the public event archive */
	public static function render_event_archive(): string {
		self::enqueue_shared_public_assets();

		TMV_EM_Plugin::enqueue_style('tmv-public-archive', 'assets/css/public-archive.css', ['tmv-em-shared']);

		TMV_EM_Plugin::enqueue_script('tmv-public-archive', 'assets/js/public-archive.js', ['tmv-em-event-ui-shared',]);
	
		wp_localize_script('tmv-public-archive', 'tmvPublicArchive',
			[
				'endpoint' => rest_url('v1/archive'),
				'perPage'  => 20,
				'labels'   => [
					'loading'       => __('Loading events…', 'tmv-event-manager'),
					'error'         => __('Events could not be loaded.', 'tmv-event-manager'),
					'empty'         => __('No archived events found.', 'tmv-event-manager'),
					'page'          => __('Page', 'tmv-event-manager'),
					'of'            => __('of', 'tmv-event-manager'),
					'view'			=> __('View', 'tmv-event-manager'),
					'occurrences'   => __('occurrences', 'tmv-event-manager'),
					'undated'       => __('Undated', 'tmv-event-manager'),
				],
			]
		);

		return self::render_templates(['public-archive.php']);
	}
	
	/* Load styles and Dashicons on accessible single event pages */
	public static function enqueue_assets(): void {
		if (self::get_viewable_single_event_id() <= 0) {
			return;
		}

		wp_enqueue_style('dashicons');

		TMV_EM_Plugin::enqueue_style('tmv-em-shared', 'assets/css/tmv-em-shared.css');
		TMV_EM_Plugin::enqueue_style('tmv-em-single-event', 'assets/css/single-event.css', ['tmv-em-shared']);
	}

	/* Enqueue the assets shared by the public calendar and archive pages */
	private static function enqueue_shared_public_assets(): void {
		TMV_EM_Plugin::enqueue_style('tmv-em-shared', 'assets/css/tmv-em-shared.css');

		TMV_EM_Plugin::enqueue_shared_event_ui_script();
	}

	/* Enqueue the event modal assets */
	private static function enqueue_event_modal_assets(): void {
		TMV_EM_Plugin::enqueue_style('tmv-event-modal', 'assets/css/event-modal.css', ['tmv-em-shared']);

		TMV_EM_Plugin::enqueue_script('tmv-event-modal', 'assets/js/event-modal.js', ['tmv-em-event-ui-shared']);
	}

	/* Return the published container event associated with a single event */
	/* NOTE: Only the three public fields are needed here, so the relationship reference is not built:
	   validity is established by events_can_be_associated() plus the publish check */
	public static function get_public_container_event(int $event_id): array {
		$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($event_id);

		if ($container_event_id <= 0
			|| get_post_status($container_event_id) !== 'publish'
			|| !TMV_EM_Event_Relationships::events_can_be_associated($event_id, $container_event_id)
		) {
			return [];
		}

		return [
			'id'    => $container_event_id,
			'title' => get_the_title($container_event_id),
			'url'   => get_permalink($container_event_id),
		];
	}

	/* Return published contained events ordered by starting datetime */
	public static function get_public_contained_events(int $event_id): array {
		$contained_events = [];

		foreach (TMV_EM_Event_Relationships::get_published_contained_event_ids($event_id) as $contained_event_id) {
			$contained_event = TMV_EM_Event_Data::get($contained_event_id);

			if ($contained_event !== []) {
				$contained_events[] = $contained_event;
			}
		}

		return $contained_events;
	}
}
