<?php
/**
 * Plugin Name: TMV Public Event Form
 * Description: Form pubblico per creare CPT Events con tassonomie Institution/Topic e meta Date/URL.
 * Version: 0.1.0
 * Author: Luca Mingotti Landriani
 */

if (!defined('ABSPATH')) {
	exit;
}

define('TMV_PEF_FILE', __FILE__);
define('TMV_PEF_PATH', plugin_dir_path(__FILE__));
define('TMV_PEF_URL', plugin_dir_url(__FILE__));

require_once TMV_PEF_PATH . 'includes/class-tmv-pef-post-types.php';
require_once TMV_PEF_PATH . 'includes/class-tmv-pef-public-form.php';
require_once TMV_PEF_PATH . 'includes/class-tmv-pef-admin.php';
require_once TMV_PEF_PATH . 'includes/class-tmv-pef-auth.php';
require_once TMV_PEF_PATH . 'includes/class-tmv-pef-plugin.php';

TMV_PEF_Plugin::init();

register_activation_hook(__FILE__, ['TMV_PEF_Plugin', 'activate']);
register_deactivation_hook(__FILE__, ['TMV_PEF_Plugin', 'deactivate']);
