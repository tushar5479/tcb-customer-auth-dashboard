<?php
/**
 * Plugin Name: TCB Customer Auth Dashboard
 * Description: Custom signup, login, remember me, and customer dashboard for SGC orders.
 * Version: 1.1.1
 * Author: TCB DEV TEAM
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SCAD_VERSION', '1.0.0');
define('SCAD_FILE', __FILE__);
define('SCAD_PATH', plugin_dir_path(__FILE__));
define('SCAD_URL', plugin_dir_url(__FILE__));

require_once SCAD_PATH . 'includes/class-scad-activator.php';
require_once SCAD_PATH . 'includes/class-scad-assets.php';
require_once SCAD_PATH . 'includes/class-scad-auth.php';
require_once SCAD_PATH . 'includes/class-scad-dashboard.php';
require_once SCAD_PATH . 'includes/class-scad-shortcodes.php';

register_activation_hook(__FILE__, ['SCAD_Activator', 'activate']);

add_action('plugins_loaded', function () {
    SCAD_Assets::init();
    SCAD_Auth::init();
    SCAD_Dashboard::init();
    SCAD_Shortcodes::init();
});