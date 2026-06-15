<?php

if (!defined('ABSPATH')) {
    exit;
}

class TMV_EM_Public_Templates {

    /* Register hooks */
    public static function register(): void {
        add_filter('single_template', [__CLASS__, 'load_single_event_template']);
    }

    /* Load the custom single template for TMV events */
    public static function load_single_event_template(string $template): string {
        if (!is_singular(TMV_EM_Event_Types::CPT)) {
            return $template;
        }

        $plugin_template = TMV_EM_PATH . 'templates/single-tmv_event.php';

        if (file_exists($plugin_template)) {
            return $plugin_template;
        }

        return $template;
    }
}
