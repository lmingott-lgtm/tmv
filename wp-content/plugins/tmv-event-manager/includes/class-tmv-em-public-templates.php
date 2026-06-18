<?php

if (!defined('ABSPATH')) {
    exit;
}

class TMV_EM_Public_Templates {

    /* Register hooks */
    public static function register(): void {
        add_filter('single_template', [__CLASS__, 'load_single_event_template']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
    }

	/* Register shortcodes */
	public static function register_shortcodes() {
	    add_shortcode('tmv_public_calendar', array(__CLASS__, 'render_events_calendar'));
	}

    /* Load the custom single template for TMV events */
    public static function load_single_event_template(string $template): string {
        if (!is_singular(TMV_EM_Event_Types::CPT)) {
            return $template;
        }

        $plugin_template = TMV_EM_PATH . 'templates/single-event.php';

        if (file_exists($plugin_template)) {
            return $plugin_template;
        }

        return $template;
    }

	/* Render public event calendar */
	public static function render_events_calendar() {
		wp_enqueue_style(
	        'tmv-fullcalendar',
	        'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.css',
	        array(),
	        '6.1.19'
	    );

		wp_enqueue_style(
			'tmv-em-shared',
			TMV_EM_URL . 'assets/css/tmv-em-shared.css',
			[],
		);
	
		wp_enqueue_style(
			'tmv-public-calendar',
			TMV_EM_URL . 'assets/css/public-calendar.css',
			['tmv-em-shared'],
		);

		wp_enqueue_script(
	        'tmv-fullcalendar',
	        'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.js',
	        array(),
	        '6.1.19',
	        true
	    );

	    wp_enqueue_script(
	        'tmv-fullcalendar-locales',
	        'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/locales-all.global.min.js',
	        array('tmv-fullcalendar'),
	        '6.1.19',
	        true
	    );

	    wp_enqueue_script(
	        'tmv-public-calendar',
	        TMV_EM_URL . 'assets/js/public-calendar.js',
	        array('tmv-fullcalendar', 'tmv-fullcalendar-locales'),
	        '1.0.0',
	        true
	    );

		wp_localize_script(
		    'tmv-public-calendar',
		    'tmvPublicCalendar',
		    array(
		        'eventsEndpoint' => esc_url_raw(rest_url('v1/events')),
		    )
		);
		
	    ob_start();
	
	    $template = TMV_EM_PATH . 'templates/public-calendar.php';
	
	    if (file_exists($template)) {
	        include $template;
	    }
	
	    return ob_get_clean();
	}

    /* Load style and icons (Dashicons) */
    public static function enqueue_assets(): void {
        if (!is_singular(TMV_EM_Event_Types::CPT)) {
            return;
        }
    
        wp_enqueue_style('dashicons');

		$shared_css_file = TMV_EM_PATH . 'assets/css/tmv-em-shared.css';
		$css_file        = TMV_EM_PATH . 'assets/css/single-event.css';
	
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

    /* Format dates and times separately */
    public static function tmv_format_local_datetime(string $datetime_raw): array {
        if (empty($datetime_raw)) {
            return [
                'date' => '',
                'time' => '',
            ];
        }
    
        $utc_timezone = new DateTimeZone('UTC');
        $site_timezone = wp_timezone();
    
        $datetime = DateTime::createFromFormat('Y-m-d H:i:s', $datetime_raw, $utc_timezone);
    
        if (!$datetime instanceof DateTime) {
            return [
                'date' => '',
                'time' => '',
            ];
        }
    
        $datetime->setTimezone($site_timezone);
    
        return [
            'date' => $datetime->format('d/m/Y'),
            'time' => $datetime->format('H:i'),
        ];
    }

    /* Get taxonomy term fields safely */
    public static function get_terms_field(int $post_id, string $taxonomy, string $field = 'name'): array {
        $terms = get_the_terms($post_id, $taxonomy);
    
        if (empty($terms) || is_wp_error($terms)) {
            return array();
        }
    
        return wp_list_pluck($terms, $field);
    }
    
    /* Normalize URLs for front-end links */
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
    
    /* Check if a speaker/organizer entry is empty */
    public static function is_empty_person($person): bool {
        if (!is_array($person)) {
            return true;
        }
    
        return empty($person['first_name'])
            || empty($person['last_name']);
    }
    
    /* Build a display name for speakers/organizers */
    public static function get_person_name(array $person): string {
        return trim(
            ($person['first_name'] ?? '') . ' ' . ($person['last_name'] ?? '')
        );
    }
    
    /* Render speaker/organizer icon links */
    public static function render_person_links(array $person, string $person_name = ''): void {
        $email = !empty($person['email']) ? sanitize_email($person['email']) : '';
        $website = !empty($person['website']) ? self::normalize_url((string) $person['website']) : '';
    
        $person_label = !empty($person_name)
            ? $person_name
            : __('this person', 'tmv-event-manager');
    
        if (empty($email) && empty($website)) {
            return;
        }
        ?>
    
        <div class="tmv-se-person-links">
            <?php if (!empty($email)) : ?>
                <a class="tmv-se-icon-link"
                    href="mailto:<?php echo esc_attr($email); ?>"
                    aria-label="<?php echo esc_attr(sprintf(
                        __('Send an email to %s', 'tmv-event-manager'),
                        $person_label
                    )); ?>"
                    title="<?php echo esc_attr(sprintf(
                        __('Send an email to %s', 'tmv-event-manager'),
                        $person_label
                    )); ?>">
                    <span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
                </a>
            <?php endif; ?>
    
            <?php if (!empty($website)) : ?>
                <a class="tmv-se-icon-link"
                    href="<?php echo esc_url($website); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="<?php echo esc_attr(sprintf(
                        __('Open personal website of %s', 'tmv-event-manager'),
                        $person_label
                    )); ?>"
                    title="<?php echo esc_attr(sprintf(
                        __('Open personal website of %s', 'tmv-event-manager'),
                        $person_label
                    )); ?>">
                    <span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>
                </a>
            <?php endif; ?>
        </div>
    
        <?php
    }
    
}
