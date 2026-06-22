<?php

if (!defined('ABSPATH')) {
	exit;
}

class TMV_EM_Public_Templates {

	/* Register hooks */
	public static function register(): void {
		add_filter(
			'single_template',
			[__CLASS__, 'load_single_event_template']
		);

		add_action(
			'wp_enqueue_scripts',
			[__CLASS__, 'enqueue_assets']
		);
	}

	/* Register shortcodes */
	public static function register_shortcodes(): void {
		add_shortcode(
			'tmv_public_calendar',
			[__CLASS__, 'render_events_calendar']
		);
	}

	/* Load the custom single-event template */
	public static function load_single_event_template(
		string $template
	): string {
		if (!is_singular(TMV_EM_Event_Types::CPT)) {
			return $template;
		}

		$plugin_template = TMV_EM_PATH
			. 'templates/single-event.php';

		if (file_exists($plugin_template)) {
			return $plugin_template;
		}

		return $template;
	}

	/* Render the public calendar shortcode */
	public static function render_events_calendar(): string {
		$shared_css_file = TMV_EM_PATH
			. 'assets/css/tmv-em-shared.css';
	
		$calendar_css_file = TMV_EM_PATH
			. 'assets/css/public-calendar.css';
	
		$calendar_js_file = TMV_EM_PATH
			. 'assets/js/public-calendar.js';
	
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
			file_exists($shared_css_file)
				? (string) filemtime($shared_css_file)
				: null
		);
	
		wp_enqueue_style(
			'tmv-public-calendar',
			TMV_EM_URL . 'assets/css/public-calendar.css',
			['tmv-em-shared'],
			file_exists($calendar_css_file)
				? (string) filemtime($calendar_css_file)
				: null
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
			'tmv-public-calendar',
			TMV_EM_URL . 'assets/js/public-calendar.js',
			[
				'tmv-fullcalendar',
				'tmv-fullcalendar-locales',
			],
			file_exists($calendar_js_file)
				? (string) filemtime($calendar_js_file)
				: null,
			true
		);
	
		wp_localize_script(
			'tmv-public-calendar',
			'tmvPublicCalendar',
			[
				'eventsEndpoint' => esc_url_raw(
					rest_url('v1/events')
				),
			]
		);
	
		ob_start();
	
		$template = TMV_EM_PATH
			. 'templates/public-calendar.php';
	
		if (file_exists($template)) {
			include $template;
		}
	
		return (string) ob_get_clean();
	}
	
	/* Load styles and Dashicons on single event pages */
	public static function enqueue_assets(): void {
		if (!is_singular(TMV_EM_Event_Types::CPT)) {
			return;
		}

		wp_enqueue_style('dashicons');

		$shared_css_file = TMV_EM_PATH
			. 'assets/css/tmv-em-shared.css';

		$css_file = TMV_EM_PATH
			. 'assets/css/single-event.css';

		wp_enqueue_style(
			'tmv-em-shared',
			TMV_EM_URL . 'assets/css/tmv-em-shared.css',
			[],
			file_exists($shared_css_file)
				? filemtime($shared_css_file)
				: false
		);

		wp_enqueue_style(
			'tmv-em-single-event',
			TMV_EM_URL . 'assets/css/single-event.css',
			['tmv-em-shared'],
			file_exists($css_file)
				? filemtime($css_file)
				: false
		);
	}

	/* Normalize URLs used by front-end links */
	public static function normalize_url(
		string $url
	): string {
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
	public static function render_person_links(
		array $person,
		string $person_name = ''
	): void {
		$email = !empty($person['email'])
			? sanitize_email($person['email'])
			: '';

		$website = !empty($person['website'])
			? self::normalize_url(
				(string) $person['website']
			)
			: '';

		$person_label = $person_name !== ''
			? $person_name
			: __('this person', 'tmv-event-manager');

		if ($email === '' && $website === '') {
			return;
		}
		?>

		<div class="tmv-se-person-links">

			<?php if ($email !== '') : ?>
				<a
					class="tmv-se-icon-link"
					href="mailto:<?php echo esc_attr($email); ?>"
					aria-label="<?php
					echo esc_attr(
						sprintf(
							__(
								'Send an email to %s',
								'tmv-event-manager'
							),
							$person_label
						)
					);
					?>"
					title="<?php
					echo esc_attr(
						sprintf(
							__(
								'Send an email to %s',
								'tmv-event-manager'
							),
							$person_label
						)
					);
					?>"
				>
					<span
						class="dashicons dashicons-email-alt"
						aria-hidden="true"
					></span>
				</a>
			<?php endif; ?>

			<?php if ($website !== '') : ?>
				<a
					class="tmv-se-icon-link"
					href="<?php echo esc_url($website); ?>"
					target="_blank"
					rel="noopener noreferrer"
					aria-label="<?php
					echo esc_attr(
						sprintf(
							__(
								'Open personal website of %s',
								'tmv-event-manager'
							),
							$person_label
						)
					);
					?>"
					title="<?php
					echo esc_attr(
						sprintf(
							__(
								'Open personal website of %s',
								'tmv-event-manager'
							),
							$person_label
						)
					);
					?>"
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
