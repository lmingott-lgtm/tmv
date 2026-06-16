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

    /* Load icons with Dashicons */
    public static function enqueue_assets(): void {
        wp_enqueue_style('dashicons');
    }

    /* Format dates and times sepaarately */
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
    
}
