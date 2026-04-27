<?php

if (!defined('ABSPATH')) {
    exit;
}

class SCAD_Auth
{
    public static function init()
    {
        add_action('init', [__CLASS__, 'handle_register']);
        add_action('init', [__CLASS__, 'handle_login']);
        add_action('init', [__CLASS__, 'handle_logout']);
    }

    public static function handle_register()
    {
        if (!isset($_POST['scad_register_submit'])) {
            return;
        }

        if (!isset($_POST['scad_register_nonce']) || !wp_verify_nonce($_POST['scad_register_nonce'], 'scad_register_action')) {
            return;
        }

        $username = isset($_POST['username']) ? sanitize_user(wp_unslash($_POST['username'])) : '';
        $email    = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

        $redirect = isset($_POST['redirect_to']) ? esc_url_raw(wp_unslash($_POST['redirect_to'])) : home_url('/dashboard');

        if (empty($username) || empty($email) || empty($password)) {
            self::redirect_with_message($redirect, 'register_error', 'All fields are required.');
        }

        if (username_exists($username)) {
            self::redirect_with_message($redirect, 'register_error', 'Username already exists.');
        }

        if (email_exists($email)) {
            self::redirect_with_message($redirect, 'register_error', 'Email already exists.');
        }

        if (!is_email($email)) {
            self::redirect_with_message($redirect, 'register_error', 'Invalid email address.');
        }

        $user_id = wp_create_user($username, $password, $email);

        if (is_wp_error($user_id)) {
            self::redirect_with_message($redirect, 'register_error', $user_id->get_error_message());
        }

        wp_update_user([
            'ID'   => $user_id,
            'role' => 'subscriber',
        ]);

        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id, true);
        do_action('wp_login', $username, get_user_by('id', $user_id));

        wp_redirect(home_url('/customer-dashboard'));
        exit;
    }

    public static function handle_login()
    {
        if (!isset($_POST['scad_login_submit'])) {
            return;
        }

        if (!isset($_POST['scad_login_nonce']) || !wp_verify_nonce($_POST['scad_login_nonce'], 'scad_login_action')) {
            return;
        }

        $login_input = isset($_POST['login']) ? sanitize_text_field(wp_unslash($_POST['login'])) : '';
        $password    = isset($_POST['password']) ? (string) $_POST['password'] : '';
        $remember    = !empty($_POST['remember_me']);
        $redirect    = isset($_POST['redirect_to']) ? esc_url_raw(wp_unslash($_POST['redirect_to'])) : home_url('/customer-dashboard');

        if (empty($login_input) || empty($password)) {
            self::redirect_with_message($redirect, 'login_error', 'Login field and password are required.');
        }

        $user = get_user_by('email', $login_input);

        if (!$user) {
            $user = get_user_by('login', $login_input);
        }

        if (!$user) {
            self::redirect_with_message($redirect, 'login_error', 'Invalid username/email or password.');
        }

        $creds = [
            'user_login'    => $user->user_login,
            'user_password' => $password,
            'remember'      => $remember,
        ];

        $signon = wp_signon($creds, is_ssl());

        if (is_wp_error($signon)) {
            self::redirect_with_message($redirect, 'login_error', 'Invalid username/email or password.');
        }

        wp_redirect(home_url('/customer-dashboard'));
        exit;
    }

    public static function handle_logout()
    {
        if (!isset($_GET['scad_logout'])) {
            return;
        }

        wp_logout();
        wp_redirect(home_url('/customer-login'));
        exit;
    }

    private static function redirect_with_message($url, $key, $message)
    {
        $url = add_query_arg($key, rawurlencode($message), $url);
        wp_redirect($url);
        exit;
    }
}