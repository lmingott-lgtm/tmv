<?php
/**
 * Plugin Name: TMV Public Event Form
 * Description: Plugin for the creation and management of events within the Trieste Math Village.
 * Version: 1.0.0
 * Author: Luca Mingotti Landriani
 */

if (!defined('ABSPATH')) {
	exit;
}

define('TMV_EM_FILE', __FILE__);
define('TMV_EM_PATH', plugin_dir_path(__FILE__));
define('TMV_EM_URL', plugin_dir_url(__FILE__));

require_once TMV_EM_PATH . 'includes/class-tmv-em-plugin.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-event-types.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-auth.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-submission-form.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-admin-columns.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-admin-event-editor.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-admin-event-quick-edit.php';

TMV_PEF_Plugin::init();

register_activation_hook(TMV_EM_FILE, [TMV_EM_Plugin::class, 'activate']);
register_deactivation_hook(TMV_EM_FILE, [TMV_EM_Plugin::class, 'deactivate']);
