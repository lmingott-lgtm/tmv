<?php
/*
 * Plugin Name:			TMV Event Manager
 * Description:			Plugin for the creation and management of events within the Trieste Math Village.
 * Version:				1.1.0
 * Author:				Luca Mingotti Landriani
 * License:				GPL-2.0-or-later
 * License URI:			https://www.gnu.org/licenses/gpl-2.0.html
 * Requires PHP: 		8.0
 * Requires at least: 	6.4
 * Text Domain:			tmv-event-manager
 * Update URI:        	https://github.com/lmingott-lgtm/tmv
 */

if (!defined('ABSPATH')) {
	exit;
}

define('TMV_EM_FILE', __FILE__);
define('TMV_EM_PATH', plugin_dir_path(__FILE__));
define('TMV_EM_URL', plugin_dir_url(__FILE__));
define('TMV_EM_VERSION', '1.1.0');

require_once TMV_EM_PATH . 'includes/class-tmv-em-event-datetime.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-event-types.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-event-relationships.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-event-data.php';

require_once TMV_EM_PATH . 'includes/class-tmv-em-auth.php';

require_once TMV_EM_PATH . 'includes/class-tmv-em-admin-columns.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-admin-event-editor.php';

require_once TMV_EM_PATH . 'includes/class-tmv-em-submission-form.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-my-events.php';

require_once TMV_EM_PATH . 'includes/class-tmv-em-notifications.php';

require_once TMV_EM_PATH . 'includes/class-tmv-em-event-search.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-rest-api.php';
require_once TMV_EM_PATH . 'includes/class-tmv-em-public-templates.php';

require_once TMV_EM_PATH . 'includes/class-tmv-em-plugin.php';

TMV_EM_Plugin::init();

register_activation_hook(TMV_EM_FILE, [TMV_EM_Plugin::class, 'activate']);
register_deactivation_hook(TMV_EM_FILE, [TMV_EM_Plugin::class, 'deactivate']);
