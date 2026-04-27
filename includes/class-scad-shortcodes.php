<?php

if (!defined('ABSPATH')) {
    exit;
}

class SCAD_Shortcodes
{
    public static function init()
    {
        add_shortcode('scad_register', [__CLASS__, 'register_shortcode']);
        add_shortcode('scad_login', [__CLASS__, 'login_shortcode']);
        add_shortcode('scad_dashboard', [__CLASS__, 'dashboard_shortcode']);
    }

    public static function register_shortcode()
    {
        ob_start();
        include SCAD_PATH . 'templates/register.php';
        return ob_get_clean();
    }

    public static function login_shortcode()
    {
        ob_start();
        include SCAD_PATH . 'templates/login.php';
        return ob_get_clean();
    }

    public static function dashboard_shortcode()
    {
        if (!is_user_logged_in()) {
            return '<div class="scad-auth-box"><p>You must be logged in to view your dashboard.</p><a class="scad-btn" href="' . esc_url(home_url('/customer-login')) . '">Login</a></div>';
        }

        $current_user = wp_get_current_user();
        $orders = SCAD_Dashboard::get_customer_orders($current_user->ID, $current_user->user_email);

        ob_start();
        include SCAD_PATH . 'templates/dashboard.php';
        return ob_get_clean();
    }
}