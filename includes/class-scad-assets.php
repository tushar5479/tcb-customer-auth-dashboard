<?php

if (!defined('ABSPATH')) {
    exit;
}

class SCAD_Assets
{
    public static function init()
    {
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue']);
    }

    public static function enqueue()
    {
        wp_enqueue_style(
            'scad-frontend-style',
            SCAD_URL . 'assets/css/frontend.css',
            [],
            SCAD_VERSION
        );

        wp_enqueue_script(
            'scad-frontend-script',
            SCAD_URL . 'assets/js/frontend.js',
            ['jquery'],
            SCAD_VERSION,
            true
        );
    }
}