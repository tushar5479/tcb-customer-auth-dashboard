<?php

if (!defined('ABSPATH')) {
    exit;
}

class SCAD_Activator
{
    public static function activate()
    {
        global $wpdb;

        $orders_table = $wpdb->prefix . 'sgc_orders';

        $table_exists = $wpdb->get_var($wpdb->prepare(
            "SHOW TABLES LIKE %s",
            $orders_table
        ));

        if ($table_exists !== $orders_table) {
            return;
        }

        $columns = $wpdb->get_col("DESC {$orders_table}", 0);

        if (!in_array('user_id', $columns, true)) {
            $wpdb->query("ALTER TABLE {$orders_table} ADD COLUMN user_id BIGINT(20) UNSIGNED NULL AFTER id");
        }

        if (!in_array('customer_email', $columns, true)) {
            $wpdb->query("ALTER TABLE {$orders_table} ADD COLUMN customer_email VARCHAR(190) NULL AFTER user_id");
        }

        if (!in_array('customer_username', $columns, true)) {
            $wpdb->query("ALTER TABLE {$orders_table} ADD COLUMN customer_username VARCHAR(190) NULL AFTER customer_email");
        }
    }
}