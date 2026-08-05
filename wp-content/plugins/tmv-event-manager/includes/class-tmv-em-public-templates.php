<?php

if (!defined('ABSPATH')) {
	exit;
}

/* ========================================================================================================
   TMV EM PUBLIC TEMPLATES
-----------------------------------------------------------------------------------------------------------
   Manages templates, shortcodes, and resources for the public calendar, archive, and single-event pages
======================================================================================================== */

class TMV_EM_Public_Templates {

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

	/* Load the custom single-event template */
	public static function load_single_event_template(string $template): string {
		if (!is_singular(TMV_EM_Event_Types::CPT)) {
			return $template;
		}
	
		$event_id = get_queried_object_id();
	
		$is_authorized_preview = is_preview() && is_user_logged_in() && current_user_can('edit_post', $event_id);
		
		if ($event_id <= 0 || (!$is_authorized_preview && !self::event_is_publicly_accessible($event_id))) {
			global $wp_query;
	
			$wp_query->set_404();
	
			status_header(404);
			nocache_headers();
	
			$template_404 = get_404_template();
	
			return $template_404 !== '' ? $template_404 : $template;
		}
	
		$plugin_template = TMV_EM_PATH . 'templates/single-event.php';
	
		if (file_exists($plugin_template)) {
			return $plugin_template;
		}
	
		return $template;
	}

	/* Check whether an event can be viewed on the public front end */
	private static function event_is_publicly_accessible(int $event_id): bool {
		$post = get_post($event_id);
	
		if (!$post instanceof WP_Post
			|| $post->post_type !== TMV_EM_Event_Types::CPT
			|| $post->post_status !== 'publish'
		) {
			return false;
		}
	
		$container_event_id = TMV_EM_Event_Relationships::get_container_event_id($event_id);
	
		if ($container_event_id <= 0) {
			return true;
		}
	
		return get_post_status($container_event_id) === 'publish';
	}

	/* Render the public calendar shortcode */
	public static function render_events_calendar(): string {
		$shared_css_file	= TMV_EM_PATH . 'assets/css/tmv-em-shared.css';
		$modal_css_file		= TMV_EM_PATH . 'assets/css/event-modal.css';
		$calendar_css_file	= TMV_EM_PATH . 'assets/css/public-calendar.css';
		
		$shared_js_file		= TMV_EM_PATH . 'assets/js/tmv-em-event-ui-shared.js';
		$modal_js_file		= TMV_EM_PATH . 'assets/js/event-modal.js';
		$calendar_js_file	= TMV_EM_PATH . 'assets/js/public-calendar.js';
	
		wp_enqueue_style(
			'tmv-fullcalendar',
			'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.css',
			[],
			'6.1.19'
		);
	
		wp_enqueue_style(
			'tmv-em-shared',
			TMV_EM_URL . 'assets/css/tmv-em-shared.css',
			[],
			file_exists($shared_css_file) ? (string) filemtime($shared_css_file) : null
		);

		wp_enqueue_style(
			'tmv-event-modal',
			TMV_EM_URL . 'assets/css/event-modal.css',
			['tmv-em-shared'],
			file_exists($modal_css_file) ? (string) filemtime($modal_css_file) : null
		);
	
		wp_enqueue_style(
			'tmv-public-calendar',
			TMV_EM_URL . 'assets/css/public-calendar.css',
			['tmv-em-shared'],
			file_exists($calendar_css_file) ? (string) filemtime($calendar_css_file) : null
		);
	
		wp_enqueue_script(
			'tmv-fullcalendar',
			'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.js',
			[],
			'6.1.19',
			true
		);
	
		wp_enqueue_script(
			'tmv-fullcalendar-locales',
			'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/locales-all.global.min.js',
			['tmv-fullcalendar'],
			'6.1.19',
			true
		);

		wp_enqueue_script(
			'tmv-em-event-ui-shared',
			TMV_EM_URL . 'assets/js/tmv-em-event-ui-shared.js',
			[],
			file_exists($shared_js_file) ? (string) filemtime($shared_js_file) : null,
			true
		);

		wp_enqueue_script(
			'tmv-event-modal',
			TMV_EM_URL . 'assets/js/event-modal.js',
			['tmv-em-event-ui-shared'],
			file_exists($modal_js_file) ? (string) filemtime($modal_js_file) : null,
			true
		);
	
		wp_enqueue_script(
			'tmv-public-calendar',
			TMV_EM_URL . 'assets/js/public-calendar.js',
			[
				'tmv-fullcalendar',
				'tmv-fullcalendar-locales',
				'tmv-event-modal',
				'tmv-em-event-ui-shared',
			],
			file_exists($calendar_js_file) ? (string) filemtime($calendar_js_file) : null,
			true
		);

		wp_localize_script('tmv-public-calendar', 'tmvPublicCalendar',
			[
				'eventsEndpoint' => rest_url('v1/events'),
						   
				'labels' => [
					'today' => __('Today', 'tmv-event-manager'),
					'month'	=> __('Month', 'tmv-event-manager'),
					'week'	=> __('Week', 'tmv-event-manager'),
					'day'	=> __('Day', 'tmv-event-manager'),
					'list'	=> __('List', 'tmv-event-manager'),
					'openOneEvent'			=> __('Open 1 event on %s', 'tmv-event-manager'),
					'openMultipleEvents'	=> __('Open %1$d events on %2$s', 'tmv-event-manager'),
					'eventsLoadError'		=> __('Events could not be loaded.', 'tmv-event-manager'),
				],
			]
		);
	
		ob_start();
	
		$calendar_template_path = TMV_EM_PATH . 'templates/public-calendar.php';
	
		if (file_exists($calendar_template_path)) {
			include $calendar_template_path;
		}

		$modal_template_path = TMV_EM_PATH . 'templates/event-modal.php';
		
		if (file_exists($modal_template_path)) {
			include $modal_template_path;
		}
	
		return (string) ob_get_clean();
	}

	/* Render the public event archive */
	public static function render_event_archive(): string {
		$shared_css_file	= TMV_EM_PATH . 'assets/css/tmv-em-shared.css';
		$modal_css_file		= TMV_EM_PATH . 'assets/css/event-modal.css';
		$archive_css_file	= TMV_EM_PATH . 'assets/css/public-archive.css';
		
		$shared_js_file		= TMV_EM_PATH . 'assets/js/tmv-em-event-ui-shared.js';
		$modal_js_file		= TMV_EM_PATH . 'assets/js/event-modal.js';
		$archive_js_file	= TMV_EM_PATH . 'assets/js/public-archive.js';
		
		wp_enqueue_style(
			'tmv-em-shared',
			TMV_EM_URL . 'assets/css/tmv-em-shared.css',
			[],
			file_exists($shared_css_file) ? (string) filemtime($shared_css_file) : null
		);

		wp_enqueue_style(
			'tmv-event-modal',
			TMV_EM_URL . 'assets/css/event-modal.css',
			['tmv-em-shared'],
			file_exists($modal_css_file) ? (string) filemtime($modal_css_file) : null
		);
		
		wp_enqueue_style(
			'tmv-public-archive',
			TMV_EM_URL . 'assets/css/public-archive.css',
			['tmv-em-shared'],
			file_exists($archive_css_file) ? (string) filemtime($archive_css_file) : null
		);
		
		wp_enqueue_script(
			'tmv-em-event-ui-shared',
			TMV_EM_URL . 'assets/js/tmv-em-event-ui-shared.js',
			[],
			file_exists($shared_js_file) ? (string) filemtime($shared_js_file) : null,
			true
		);

		wp_enqueue_script(
			'tmv-event-modal',
			TMV_EM_URL . 'assets/js/event-modal.js',
			['tmv-em-event-ui-shared'],
			file_exists($modal_js_file) ? (string) filemtime($modal_js_file) : null,
			true
		);
		
		wp_enqueue_script(
			'tmv-public-archive',
			TMV_EM_URL . 'assets/js/public-archive.js',
			[
				'tmv-event-modal',
				'tmv-em-event-ui-shared',
			],
			file_exists($archive_js_file) ? (string) filemtime($archive_js_file) : null,
			true
		);
	
		wp_localize_script(
			'tmv-public-archive',
			'TMVEventArchive',
			[
				'endpoint' => rest_url('v1/archive'),
				'perPage'  => 10,
				'labels'   => [
					'loading'       => __('Loading events…', 'tmv-event-manager'),
					'error'         => __('Events could not be loaded.', 'tmv-event-manager'),
					'empty'         => __('No archived events found.', 'tmv-event-manager'),
					'previous'      => __('Previous', 'tmv-event-manager'),
					'next'          => __('Next', 'tmv-event-manager'),
					'page'          => __('Page', 'tmv-event-manager'),
					'of'            => __('of', 'tmv-event-manager'),
					'speakers'      => __('Speakers', 'tmv-event-manager'),
					'venue'         => __('Venue', 'tmv-event-manager'),
					'eventTypes'    => __('Event Type', 'tmv-event-manager'),
					'institutions'  => __('Institution', 'tmv-event-manager'),
					'formats'       => __('Format', 'tmv-event-manager'),
				],
			]
		);
			
		$institutions = get_terms(
			[
				'taxonomy'   => 'tmv_institution',
				'hide_empty' => false,
			]
		);
	
		$event_types = get_terms(
			[
				'taxonomy'   => 'tmv_event_type',
				'hide_empty' => false,
			]
		);
	
		$formats = get_terms(
			[
				'taxonomy'   => 'tmv_format',
				'hide_empty' => false,
			]
		);
	
		$research_areas = get_terms(
			[
				'taxonomy'   => 'tmv_research_area',
				'hide_empty' => false,
			]
		);
	
		ob_start();

		$archive_template_path = TMV_EM_PATH . 'templates/public-archive.php';
	
		if (file_exists($archive_template_path)) {
			include $archive_template_path;
		}

		$modal_template_path = TMV_EM_PATH . 'templates/event-modal.php';
		
		if (file_exists($modal_template_path)) {
			include $modal_template_path;
		}
	
		return (string) ob_get_clean();
	}
	
	/* Load styles and Dashicons on accessible single event pages */
	public static function enqueue_assets(): void {
		if (!is_singular(TMV_EM_Event_Types::CPT)) {
			return;
		}
	
		$event_id = get_queried_object_id();
	
		$is_authorized_preview = is_preview() && is_user_logged_in() && current_user_can('edit_post', $event_id);
		
		if ($event_id <= 0 || (!$is_authorized_preview && !self::event_is_publicly_accessible($event_id))) {
			return;
		}
	
		wp_enqueue_style('dashicons');

		$shared_css_file = TMV_EM_PATH . 'assets/css/tmv-em-shared.css';
		$css_file = TMV_EM_PATH . 'assets/css/single-event.css';

		wp_enqueue_style(
			'tmv-em-shared',
			TMV_EM_URL . 'assets/css/tmv-em-shared.css',
			[],
			file_exists($shared_css_file) ? filemtime($shared_css_file) : false
		);

		wp_enqueue_style(
			'tmv-em-single-event',
			TMV_EM_URL . 'assets/css/single-event.css',
			['tmv-em-shared'],
			file_exists($css_file) ? filemtime($css_file) : false
		);
	}

	/* Return the published container event associated with a single event */
	public static function get_public_container_event(int $event_id): array {
		$container_event = TMV_EM_Event_Relationships::get_container_event($event_id);
		$container_event_id = absint($container_event['id'] ?? 0);

		if ($container_event_id <= 0 || get_post_status($container_event_id) !== 'publish') {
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
		$event_references = TMV_EM_Event_Relationships::get_contained_events($event_id);
		$contained_events = [];

		foreach ($event_references as $event_reference) {
			$contained_event_id = absint($event_reference['id'] ?? 0);

			if ($contained_event_id <= 0 || get_post_status($contained_event_id) !== 'publish') {
				continue;
			}

			$contained_event = TMV_EM_Event_Data::get($contained_event_id);

			if (empty($contained_event)) {
				continue;
			}

			$contained_events[] = $contained_event;
		}

		usort(
			$contained_events,
			static function (array $first_event, array $second_event): int {
				$first_occurrence = $first_event['occurrences'][0] ?? [];
				$second_occurrence = $second_event['occurrences'][0] ?? [];
		
				$first_start = (string) ($first_occurrence['start'] ?? '');
				$second_start = (string) ($second_occurrence['start'] ?? '');
		
				$start_comparison = strcmp($first_start, $second_start);
		
				if ($start_comparison !== 0) {
					return $start_comparison;
				}
		
				return strcasecmp((string) ($first_event['title'] ?? ''), (string) ($second_event['title'] ?? ''));
			}
		);

		return $contained_events;
	}

	/* Normalize URLs used by front-end links */
	public static function normalize_url(string $url): string {
		$url = trim($url);

		if ($url === '') {
			return '';
		}

		if (!preg_match('#^https?://#i', $url)) {
			$url = 'https://' . $url;
		}

		return $url;
	}

	/* Render speaker or organizer links */
	public static function render_person_links(array $person, string $person_name = ''): void {
		$email = !empty($person['email']) ? sanitize_email($person['email']) : '';
		$website = !empty($person['website']) ? self::normalize_url((string) $person['website']) : '';

		$person_label = $person_name !== '' ? $person_name : __('this person', 'tmv-event-manager');

		if ($email === '' && $website === '') {
			return;
		}
		?>

		<div class="tmv-se-person-links">

			<?php if ($email !== '') : ?>
				<a
					class="tmv-icon"
					href="mailto:<?php echo esc_attr($email); ?>"
					aria-label="<?php
					echo esc_attr(sprintf(__('Send an email to %s', 'tmv-event-manager'), $person_label));?>"
					title="<?php echo esc_attr(sprintf(__('Send an email to %s', 'tmv-event-manager'), $person_label));?>"
				>
					<span
						class="dashicons dashicons-email-alt"
						aria-hidden="true"
					></span>
				</a>
			<?php endif; ?>

			<?php if ($website !== '') : ?>
				<a
					class="tmv-icon"
					href="<?php echo esc_url($website); ?>"
					target="_blank"
					rel="noopener noreferrer"
					aria-label="<?php echo esc_attr(sprintf(__('Open personal website of %s', 'tmv-event-manager'), $person_label));?>"
					title="<?php echo esc_attr(sprintf(__('Open personal website of %s', 'tmv-event-manager'), $person_label));?>"
				>
					<span
						class="dashicons dashicons-admin-site-alt3"
						aria-hidden="true"
					></span>
				</a>
			<?php endif; ?>

		</div>

		<?php
	}
}
