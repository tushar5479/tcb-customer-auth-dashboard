<?php

if (!defined('ABSPATH')) {
    exit;
}

class SCAD_Dashboard
{
    public static function init()
    {
        // Reserved for future hooks if needed
    }

    public static function get_customer_orders($user_id, $email = '')
    {
        global $wpdb;

        $orders_table      = $wpdb->prefix . 'sgc_orders';
        $order_cards_table = $wpdb->prefix . 'sgc_order_cards';

        $user_id = absint($user_id);
        $email   = sanitize_email($email);

        if (empty($user_id) && empty($email)) {
            return [];
        }

        if (!empty($user_id) && !empty($email)) {
            $orders = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                     FROM {$orders_table}
                     WHERE user_id = %d OR customer_email = %s
                     ORDER BY id DESC",
                    $user_id,
                    $email
                ),
                ARRAY_A
            );
        } elseif (!empty($user_id)) {
            $orders = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                     FROM {$orders_table}
                     WHERE user_id = %d
                     ORDER BY id DESC",
                    $user_id
                ),
                ARRAY_A
            );
        } else {
            $orders = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                     FROM {$orders_table}
                     WHERE customer_email = %s
                     ORDER BY id DESC",
                    $email
                ),
                ARRAY_A
            );
        }

        if (empty($orders)) {
            return [];
        }

        foreach ($orders as &$order) {
            $order_id = isset($order['id']) ? (int) $order['id'] : 0;

            if ($order_id <= 0) {
                $order['cards']            = [];
                $order['selected_service'] = '';
                $order['turnaround_days']  = '';
                $order['status']           = 'pending';
                continue;
            }

            $cards = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                     FROM {$order_cards_table}
                     WHERE order_id = %d
                     ORDER BY id DESC",
                    $order_id
                ),
                ARRAY_A
            );

            $order['cards'] = !empty($cards) ? $cards : [];

            if (!isset($order['order_number']) || $order['order_number'] === '') {
                $order['order_number'] = 'Order #' . $order_id;
            }

            $selected_service = '';
            if (!empty($cards) && !empty($cards[0]['selected_service'])) {
                $selected_service = $cards[0]['selected_service'];
            }

            $order['selected_service'] = $selected_service;
            $order['turnaround_days']  = self::get_turnaround_days($selected_service);

            // only admin meta/column logic should decide confirmed vs pending
            $order['status'] = self::get_dynamic_order_status($order);
        }

        unset($order);

        return $orders;
    }

    public static function get_turnaround_days($service_name = '')
    {
        $service = strtolower(trim((string) $service_name));

        $map = [
            'standard'         => '15–20 business days',
            'raw card grading' => '15–20 business days',
            'pristine 10'      => '7–10 business days',
            'elite / rare'     => '5–10 business days',
            'elite/rare'       => '5–10 business days',
            'vintage'          => '10–15 business days',
            'ultra / 1 of 1'   => '2–5 business days',
            'ultra/1 of 1'     => '2–5 business days',
        ];

        return isset($map[$service]) ? $map[$service] : '';
    }

    private static function get_dynamic_order_status($order)
    {
        $order_number = isset($order['order_number']) ? trim((string) $order['order_number']) : '';

        if ($order_number === '') {
            return 'pending';
        }

        $post = get_page_by_title($order_number, OBJECT, 'sgc_order');

        if (!$post || empty($post->ID)) {
            return 'pending';
        }

        $post_id = (int) $post->ID;

        /*
         * 1) First check explicit status meta saved by admin order screen
         * Add more keys here if your CPT uses another meta key
         */
        $status_meta_keys = [
            'order_status',
            '_order_status',
            'sgc_order_status',
            '_sgc_order_status',
            'status',
            '_status',
            'customer_order_status',
            '_customer_order_status',
        ];

        foreach ($status_meta_keys as $meta_key) {
            $meta_value = get_post_meta($post_id, $meta_key, true);

            if ($meta_value !== '' && $meta_value !== null) {
                $normalized = self::normalize_status($meta_value);

                if ($normalized !== '') {
                    return $normalized;
                }
            }
        }

        /*
         * 2) Then check admin confirmation checkbox/meta
         */
        $checkbox_meta_keys = [
            'confirm_order_send_email',
            '_confirm_order_send_email',
            'confirm_order_and_send_email',
            '_confirm_order_and_send_email',
            'confirm_order',
            '_confirm_order',
            'order_confirm_email',
            '_order_confirm_email',
        ];

        foreach ($checkbox_meta_keys as $meta_key) {
            $meta_value = get_post_meta($post_id, $meta_key, true);

            if (self::is_truthy_meta($meta_value)) {
                return 'confirmed';
            }
        }

        /*
         * 3) Check confirmed/estimated date style metas
         * Your screenshots show admin list has estimated delivery and confirmed state,
         * so if delivery/confirmed date exists and is not "Not confirmed yet",
         * treat as confirmed.
         */
        $date_meta_keys = [
            'confirmed_date',
            '_confirmed_date',
            'estimated_delivery_date',
            '_estimated_delivery_date',
            'estimated_delivery',
            '_estimated_delivery',
        ];

        foreach ($date_meta_keys as $meta_key) {
            $meta_value = get_post_meta($post_id, $meta_key, true);

            if (!empty($meta_value)) {
                $value = strtolower(trim((string) $meta_value));

                if ($value !== 'not confirmed yet') {
                    return 'confirmed';
                }
            }
        }

        return 'pending';
    }

    private static function is_truthy_meta($value)
    {
        if (is_bool($value)) {
            return $value;
        }

        $value = strtolower(trim((string) $value));

        $truthy_values = [
            '1',
            'yes',
            'on',
            'true',
            'checked',
            'confirm',
            'confirmed',
        ];

        return in_array($value, $truthy_values, true);
    }

    private static function normalize_status($status)
    {
        $status = strtolower(trim((string) $status));

        if ($status === '') {
            return '';
        }

        $map = [
            'confirmed'  => 'confirmed',
            'pending'    => 'pending',
            'processing' => 'processing',
            'cancelled'  => 'cancelled',
            'canceled'   => 'cancelled',
            'completed'  => 'completed',
            'complete'   => 'completed',
            'draft'      => 'pending',
        ];

        return isset($map[$status]) ? $map[$status] : '';
    }
}