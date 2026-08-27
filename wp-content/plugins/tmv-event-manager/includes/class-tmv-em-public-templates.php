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

	const SHORTCODE_CALENDAR = 'tmv_public_calendar'; /* Shortcode rendering the interactive public calendar */
	const SHORTCODE_ARCHIVE  = 'tmv_event_archive';   /* Shortcode rendering the paginated public archive */

	private static array $enqueued_asset_bundles = []; /* Asset bundles already enqueued during this request */


	/* REGISTER THE HOOKS THAT EXPOSE THE PUBLIC PAGES AND THEIR ASSETS */
	public static function init(): void {
		add_action('init', [__CLASS__, 'register_shortcodes']);

		add_filter('single_template', [__CLASS__, 'load_single_event_template']);
		add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
	}


	/* REGISTER THE PUBLIC CALENDAR AND PUBLIC ARCHIVE SHORTCODES */
	public static function register_shortcodes(): void {
		add_shortcode(self::SHORTCODE_CALENDAR, [__CLASS__, 'render_events_calendar']);
		add_shortcode(self::SHORTCODE_ARCHIVE, [__CLASS__, 'render_event_archive']);
	}


	/* RETURN THE ID OF THE SINGLE EVENT PAGE THE CURRENT VISITOR IS ALLOWED TO SEE, OR 0 */
	private static function get_viewable_single_event_id(): int {
		if (!is_singular(TMV_EM_Event_Types::CPT)) {
			return 0;
		}

		$event_id = get_queried_object_id();

		if ($event_id <= 0) {
			return 0;
		}

		/* Published and reachable events are visible to everyone */
		if (TMV_EM_Event_Types::event_is_publicly_accessible($event_id)) {
			return $event_id;
		}

		return self::current_user_can_preview_event($event_id) ? $event_id : 0; /* Otherwise only authorized users get through */
	}


	/* CHECK WHETHER THE CURRENT USER MAY PREVIEW ONE EVENT THAT IS NOT PUBLICLY ACCESSIBLE */
	private static function current_user_can_preview_event(int $event_id): bool {
		if (!is_user_logged_in()) {
			return false;
		}

		$post = get_post($event_id);

		/* The owner may always preview their own event */
		if ($post instanceof WP_Post
			&& (int) $post->post_author === get_current_user_id()
			&& current_user_can('edit_posts')
		) {
			return true;
		}

		return current_user_can('edit_post', $event_id); /* Reviewers and Administrators may preview any event */
	}


	/* LOAD THE CUSTOM SINGLE-EVENT TEMPLATE, OR SERVE A 404 WHEN THE EVENT IS NOT VIEWABLE */
	public static function load_single_event_template(string $template): string {
		if (!is_singular(TMV_EM_Event_Types::CPT)) {
			return $template;
		}

		/* An event the visitor may not see must look like a page that does not exist */
		if (self::get_viewable_single_event_id() <= 0) {
			global $wp_query;

			$wp_query->set_404();

			status_header(404);
			nocache_headers();

			$template_404 = get_404_template();

			return $template_404 !== '' ? $template_404 : $template;
		}

		$plugin_template = TMV_EM_PATH . 'templates/single-event.php';

		return file_exists($plugin_template) ? $plugin_template : $template; /* Fall back to the theme template if the plugin one is missing */
	}


	/* RENDER THE PUBLIC CALENDAR SHORTCODE, TOGETHER WITH THE SHARED EVENT DETAIL MODAL */
	public static function render_events_calendar(): string {
		self::enqueue_calendar_assets();

		return TMV_EM_Plugin::render_template('public-calendar.php') . TMV_EM_Plugin::render_template('event-modal.php');
	}


	/* RENDER THE PUBLIC EVENT ARCHIVE SHORTCODE */
	public static function render_event_archive(): string {
		self::enqueue_archive_assets();

		return TMV_EM_Plugin::render_template('public-archive.php');
	}


	/* RETURN WHETHER ONE ASSET BUNDLE HAS ALREADY BEEN ENQUEUED, AND MARK IT AS ENQUEUED */
	private static function asset_bundle_is_enqueued(string $bundle): bool {
		if (isset(self::$enqueued_asset_bundles[$bundle])) {
			return true;
		}

		self::$enqueued_asset_bundles[$bundle] = true;

		return false;
	}


	/* LOAD THE STYLES NEEDED BY THE CURRENT PUBLIC PAGE, ACCORDING TO WHAT IT ACTUALLY DISPLAYS */
	public static function enqueue_assets(): void {
		/* Accessible single event pages only need their own styles and Dashicons */
		if (self::get_viewable_single_event_id() > 0) {
			wp_enqueue_style('dashicons');

			TMV_EM_Plugin::enqueue_style('tmv-em-shared', 'assets/css/tmv-em-shared.css');
			TMV_EM_Plugin::enqueue_style('tmv-em-single-event', 'assets/css/single-event.css', ['tmv-em-shared']);

			return;
		}

		if (!is_singular()) {
			return;
		}

		$post = get_post();

		if (!$post instanceof WP_Post) {
			return;
		}

		$content = (string) $post->post_content;

		/* Any page embedding a public shortcode gets the matching asset bundle */
		if (has_shortcode($content, self::SHORTCODE_CALENDAR)) {
			self::enqueue_calendar_assets();
		}

		if (has_shortcode($content, self::SHORTCODE_ARCHIVE)) {
			self::enqueue_archive_assets();
		}
	}


	/* ENQUEUE THE ASSETS SHARED BY THE PUBLIC CALENDAR AND ARCHIVE PAGES */
	private static function enqueue_shared_public_assets(): void {
		TMV_EM_Plugin::enqueue_style('tmv-em-shared', 'assets/css/tmv-em-shared.css');

		TMV_EM_Plugin::enqueue_shared_event_ui_script();
	}


	/* ENQUEUE THE ASSETS FOR THE PUBLIC CALENDAR ONLY */
	public static function enqueue_calendar_assets(): void {
		if (self::asset_bundle_is_enqueued('calendar')) {
			return;
		}

		self::enqueue_shared_public_assets();

		/* FullCalendar library and its locales, served from a CDN */
		wp_enqueue_style('tmv-fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.css', [], '6.1.19');

		/* Shared event detail modal */
		TMV_EM_Plugin::enqueue_style('tmv-event-modal', 'assets/css/event-modal.css', ['tmv-em-shared']);
		TMV_EM_Plugin::enqueue_script('tmv-event-modal', 'assets/js/event-modal.js', ['tmv-em-event-ui-shared']);

		TMV_EM_Plugin::enqueue_style('tmv-public-calendar', 'assets/css/public-calendar.css', ['tmv-em-shared']);

		wp_enqueue_script('tmv-fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.js', [], '6.1.19', true);
		wp_enqueue_script('tmv-fullcalendar-locales', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/locales-all.global.min.js', ['tmv-fullcalendar'], '6.1.19', true);

		/* Calendar controller, loaded after every library it builds on */
		TMV_EM_Plugin::enqueue_script('tmv-public-calendar', 'assets/js/public-calendar.js', [
			'tmv-fullcalendar',
			'tmv-fullcalendar-locales',
			'tmv-event-modal',
			'tmv-em-event-ui-shared',
		]);

		/* REST endpoint and interface labels needed by the calendar */
		wp_localize_script('tmv-public-calendar', 'tmvPublicCalendar',
			[
				'eventsEndpoint' => rest_url('v1/events'),

				'labels' => [
					'today'           => __('Today', 'tmv-event-manager'),
					'month'           => __('Month', 'tmv-event-manager'),
					'week'            => __('Week', 'tmv-event-manager'),
					'day'             => __('Day', 'tmv-event-manager'),
					'list'            => __('List', 'tmv-event-manager'),
					'openEvent'       => __('Open 1 event on', 'tmv-event-manager'),
					'openEvents'      => __('Open events on', 'tmv-event-manager'),
					'eventsLoadError' => __('Events could not be loaded.', 'tmv-event-manager'),
				],
			]
		);
	}


	/* ENQUEUE THE ASSETS FOR THE PUBLIC ARCHIVE ONLY */
	public static function enqueue_archive_assets(): void {
		if (self::asset_bundle_is_enqueued('archive')) {
			return;
		}

		self::enqueue_shared_public_assets();

		TMV_EM_Plugin::enqueue_style('tmv-public-archive', 'assets/css/public-archive.css', ['tmv-em-shared']);
		TMV_EM_Plugin::enqueue_script('tmv-public-archive', 'assets/js/public-archive.js', ['tmv-em-event-ui-shared']);

		/* REST endpoint, page size, and interface labels needed by the archive */
		wp_localize_script('tmv-public-archive', 'tmvPublicArchive',
			[
				'endpoint' => rest_url('v1/archive'),
				'perPage'  => 20,

				'labels'   => [
					'loading'     => __('Loading events…', 'tmv-event-manager'),
					'error'       => __('Events could not be loaded.', 'tmv-event-manager'),
					'empty'       => __('No archived events found.', 'tmv-event-manager'),
					'page'        => __('Page', 'tmv-event-manager'),
					'of'          => __('of', 'tmv-event-manager'),
					'view'        => __('View', 'tmv-event-manager'),
					'occurrences' => __('occurrences', 'tmv-event-manager'),
					'undated'     => __('Undated', 'tmv-event-manager'),
				],
			]
		);
	}
}
