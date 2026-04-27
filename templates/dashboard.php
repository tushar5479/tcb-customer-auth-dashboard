<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="scad-dashboard-wrap">
    <div class="scad-dashboard-header">
        <div class="scad-user-meta">
            <h2>Welcome, <?php echo esc_html(ucfirst($current_user->user_login)); ?></h2>
            <p><strong>Username:</strong> <?php echo esc_html($current_user->user_login); ?></p>
            <p><strong>Email:</strong> <?php echo esc_html($current_user->user_email); ?></p>
        </div>

        <div class="scad-dashboard-actions">
            <a class="scad-btn scad-btn-home" href="<?php echo esc_url(home_url('/')); ?>">
                ← Home
            </a>

            <a class="scad-btn scad-btn-outline" href="<?php echo esc_url(add_query_arg('scad_logout', '1', home_url('/'))); ?>">
                Logout
            </a>
        </div>
    </div>

    <div class="scad-orders-section">
        <h3>My Orders</h3>

        <?php if (!empty($orders)) : ?>
            <div class="scad-orders-list">
                <?php foreach ($orders as $order) : ?>

                    <?php
                    $display_order_number = !empty($order['order_number']) ? $order['order_number'] : ('Order #' . $order['id']);
                    $display_status = 'pending';

                    // =========================
                    // DYNAMIC STATUS DETECTION
                    // =========================
                    $sgc_post = get_page_by_title($display_order_number, OBJECT, 'sgc_order');

                    if ($sgc_post && !empty($sgc_post->ID)) {
                        $sgc_post_id = (int) $sgc_post->ID;

                        // First try a few likely direct meta keys
                        $likely_status_keys = [
                            'order_status',
                            '_order_status',
                            'sgc_order_status',
                            '_sgc_order_status',
                            'status',
                            '_status',
                            'customer_order_status',
                            '_customer_order_status',
                            'confirm_order_send_email',
                            '_confirm_order_send_email',
                            'confirm_order_and_send_email',
                            '_confirm_order_and_send_email',
                            'confirm_order',
                            '_confirm_order',
                            'confirmed_date',
                            '_confirmed_date',
                            'estimated_delivery_date',
                            '_estimated_delivery_date',
                            'estimated_delivery',
                            '_estimated_delivery',
                        ];

                        $all_meta = get_post_meta($sgc_post_id);

                        $found_confirmed = false;
                        $found_pending   = false;

                        // 1) Check likely keys first
                        foreach ($likely_status_keys as $meta_key) {
                            $meta_values = get_post_meta($sgc_post_id, $meta_key, false);

                            if (empty($meta_values)) {
                                continue;
                            }

                            foreach ($meta_values as $meta_value) {
                                $meta_value_lower = strtolower(trim((string) $meta_value));

                                if ($meta_value_lower === '') {
                                    continue;
                                }

                                // confirmed-like values
                                if (
                                    in_array($meta_value_lower, ['1', 'yes', 'on', 'true', 'checked', 'confirmed', 'confirm'], true)
                                    || strpos($meta_value_lower, 'confirmed') !== false
                                ) {
                                    $found_confirmed = true;
                                    break 2;
                                }

                                // delivery/confirmed date exists and not "not confirmed yet"
                                if (
                                    (
                                        strpos($meta_key, 'confirmed_date') !== false ||
                                        strpos($meta_key, 'delivery') !== false
                                    )
                                    && $meta_value_lower !== 'not confirmed yet'
                                ) {
                                    $found_confirmed = true;
                                    break 2;
                                }

                                if (
                                    strpos($meta_value_lower, 'pending') !== false ||
                                    $meta_value_lower === 'not confirmed yet'
                                ) {
                                    $found_pending = true;
                                }
                            }
                        }

                        // 2) If still not confirmed, scan all meta keys heuristically
                        if (!$found_confirmed && !empty($all_meta)) {
                            foreach ($all_meta as $meta_key => $meta_values) {
                                $meta_key_lower = strtolower((string) $meta_key);

                                // Only inspect relevant looking meta keys
                                if (
                                    strpos($meta_key_lower, 'status') === false &&
                                    strpos($meta_key_lower, 'confirm') === false &&
                                    strpos($meta_key_lower, 'delivery') === false &&
                                    strpos($meta_key_lower, 'email') === false
                                ) {
                                    continue;
                                }

                                if (!is_array($meta_values)) {
                                    $meta_values = [$meta_values];
                                }

                                foreach ($meta_values as $meta_value) {
                                    $meta_value_lower = strtolower(trim((string) $meta_value));

                                    if ($meta_value_lower === '') {
                                        continue;
                                    }

                                    if (
                                        in_array($meta_value_lower, ['1', 'yes', 'on', 'true', 'checked', 'confirmed', 'confirm'], true)
                                        || strpos($meta_value_lower, 'confirmed') !== false
                                    ) {
                                        $found_confirmed = true;
                                        break 2;
                                    }

                                    if (
                                        strpos($meta_value_lower, 'pending') !== false ||
                                        $meta_value_lower === 'not confirmed yet'
                                    ) {
                                        $found_pending = true;
                                    }

                                    // if a delivery / confirmed date exists and it's not "not confirmed yet"
                                    if (
                                        (
                                            strpos($meta_key_lower, 'confirmed_date') !== false ||
                                            strpos($meta_key_lower, 'delivery') !== false
                                        ) &&
                                        $meta_value_lower !== 'not confirmed yet'
                                    ) {
                                        $found_confirmed = true;
                                        break 2;
                                    }
                                }
                            }
                        }

                        if ($found_confirmed) {
                            $display_status = 'confirmed';
                        } elseif ($found_pending) {
                            $display_status = 'pending';
                        } else {
                            // final fallback to order array status
                            if (!empty($order['status']) && strtolower((string) $order['status']) === 'confirmed') {
                                $display_status = 'confirmed';
                            } else {
                                $display_status = 'pending';
                            }
                        }
                    } else {
                        // fallback if no matching sgc_order found
                        if (!empty($order['status']) && strtolower((string) $order['status']) === 'confirmed') {
                            $display_status = 'confirmed';
                        } else {
                            $display_status = 'pending';
                        }
                    }
                    ?>

                    <div class="scad-order-box">
                        <div class="scad-order-top">
                            <div>
                               <h4><?php echo esc_html(str_replace('SGC-', 'TCB-', $display_order_number)); ?></h4>

                                <?php if (!empty($order['created_at'])) : ?>
                                    <p class="scad-order-date">
                                        <strong>Date:</strong> <?php echo esc_html($order['created_at']); ?>
                                    </p>
                                <?php endif; ?>

                                <?php if (!empty($order['selected_service'])) : ?>
                                    <p class="scad-order-date">
                                        <strong>Selected Tier:</strong> <?php echo esc_html($order['selected_service']); ?>
                                    </p>
                                <?php endif; ?>

                                <?php if (!empty($order['turnaround_days'])) : ?>
                                    <p class="scad-order-date">
                                        <strong>Turnaround:</strong> <?php echo esc_html($order['turnaround_days']); ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <span class="scad-order-status <?php echo esc_attr(strtolower($display_status)); ?>">
                                <?php echo esc_html(ucfirst($display_status)); ?>
                            </span>
                        </div>

                        <?php if (!empty($order['cards'])) : ?>
                            <div class="scad-cards-grid">
                                <?php foreach ($order['cards'] as $card) : ?>
                                    <div class="scad-card-item">
                                        <div class="scad-card-head">
                                            <h5>
                                                <?php
                                                $year        = isset($card['year']) ? $card['year'] : '';
                                                $player_name = isset($card['player_name']) ? $card['player_name'] : '';
                                                $card_number = isset($card['card_number']) ? $card['card_number'] : '';

                                                $title_parts = array_filter([$year, $player_name, $card_number]);
                                                echo esc_html(implode(' - ', $title_parts));
                                                ?>
                                            </h5>
                                        </div>

                                        <div class="scad-card-details">
                                            <?php if (!empty($card['selected_service'])) : ?>
                                                <p>
                                                    <span>Service:</span>
                                                    <?php echo esc_html($card['selected_service']); ?>
                                                </p>
                                            <?php endif; ?>

                                            <?php if (isset($card['declared_value']) && $card['declared_value'] !== '') : ?>
                                                <p>
                                                    <span>DV:</span>
                                                    $<?php echo esc_html($card['declared_value']); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="scad-card-images">
                                            <?php if (!empty($card['image_front_url'])) : ?>
                                                <div class="scad-img-box">
                                                    <span>Front</span>
                                                    <img src="<?php echo esc_url($card['image_front_url']); ?>" alt="Front Image">
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($card['image_back_url'])) : ?>
                                                <div class="scad-img-box">
                                                    <span>Back</span>
                                                    <img src="<?php echo esc_url($card['image_back_url']); ?>" alt="Back Image">
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else : ?>
                            <p class="scad-empty-order">No cards found in this order.</p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <div class="scad-no-orders">
                <p>No order found.</p>
            </div>
        <?php endif; ?>
    </div>
</div>


<style>


/* =========================
   DASHBOARD WRAPPER
========================= */
.scad-dashboard-wrap {
    max-width: 1920px;
    margin: 20px;
    padding: 28px;
    background: #242323;
    color: #fff;
    border-radius: 18px;
    box-shadow: 0 10px 35px rgba(0, 0, 0, 0.28);
}

/* =========================
   HEADER
========================= */
.scad-dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 28px;
}

.scad-user-meta h2 {
    margin: 0 0 14px;
    font-size: 46px;
    line-height: 1.15;
    color: #C09116;
    font-weight: 700;
}

.scad-user-meta p {
    margin: 0 0 12px;
    font-size: 17px;
    color: #fff;
}

.scad-user-meta p strong {
    color: #fff;
    font-weight: 700;
}

.scad-dashboard-actions {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}

/* =========================
   BUTTONS
========================= */
.scad-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 50px;
    padding: 0 22px;
    border-radius: 14px;
    text-decoration: none;
    font-size: 16px;
    font-weight: 700;
    transition: all 0.3s ease;
    cursor: pointer;
}

.scad-btn-home {
    background: transparent;
    color: #C09116;
    border: 1px solid #C09116;
}

.scad-btn-home:hover {
    background: #C09116;
    color: #000;
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(192, 145, 22, 0.28);
}

.scad-btn-outline {
    background: transparent;
    color: #C09116;
    border: 1px solid #C09116;
}

.scad-btn-outline:hover {
    background: #C09116;
    color: #000;
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(192, 145, 22, 0.28);
}

/* =========================
   SECTION TITLE
========================= */
.scad-orders-section h3 {
    margin: 0 0 22px;
    font-size: 28px;
    color: #C09116;
    font-weight: 700;
}

/* =========================
   ORDER LIST
========================= */
.scad-orders-list {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

/* =========================
   ORDER BOX
========================= */
.scad-order-box {
    background: #171717;
    border: 1px solid #2f2f2f;
    border-radius: 18px;
    padding: 20px;
}

.scad-order-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 18px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.scad-order-top h4 {
    margin: 0 0 10px;
    font-size: 24px;
    line-height: 1.3;
    color: #fff;
    font-weight: 700;
    word-break: break-word;
}

.scad-order-date {
    margin: 0;
    color: #fff;
    font-size: 15px;
}

.scad-order-date strong {
    font-weight: 700;
}

/* =========================
   ORDER STATUS
========================= */
.scad-order-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 42px;
    padding: 8px 16px;
    border-radius: 999px;
    background: rgba(192, 145, 22, 0.16);
    border: 1px solid rgba(192, 145, 22, 0.28);
    color: #C09116;
    font-size: 14px;
    font-weight: 700;
    text-transform: capitalize;
    white-space: nowrap;
}

/* =========================
   CARDS GRID
========================= */
.scad-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 18px;
}

.scad-card-item {
    background: linear-gradient(180deg, #252525 0%, #1f1f1f 100%);
    border: 1px solid #343434;
    border-radius: 14px;
    padding: 18px;
}

.scad-card-head h5 {
    margin: 0 0 14px;
    font-size: 16px;
    line-height: 1.5;
    color: #C09116;
    font-weight: 700;
}

.scad-card-details {
    display: grid;
    gap: 10px;
    margin-bottom: 16px;
}

.scad-card-details p {
    margin: 0;
    color: #f1f1f1;
    font-size: 15px;
    line-height: 1.5;
}

.scad-card-details p span {
    color: #b7b7b7;
    font-weight: 600;
}

/* =========================
   CARD IMAGES
========================= */
.scad-card-images {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    align-items: start;
}

.scad-img-box {
    background: #111;
    border: 1px solid #2f2f2f;
    border-radius: 12px;
    padding: 12px;
    text-align: center;
}

.scad-img-box span {
    display: block;
    margin-bottom: 10px;
    font-weight: 700;
    font-size: 13px;
    color: #666666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.scad-img-box img {
    width: 100%;
    max-width: 170px;
    height: 220px;
    object-fit: contain;
    margin: 0 auto;
    border-radius: 8px;
    border: 1px solid #3c3c3c;
    display: block;
    background: #000;
}

/* =========================
   EMPTY STATES
========================= */
.scad-empty-order,
.scad-no-orders {
    padding: 22px;
    border-radius: 14px;
    background: #1a1a1a;
    text-align: center;
    color: #8f8f8f;
    border: 1px solid #333;
    font-size: 15px;
}

/* DEFAULT STATUS BADGE */
.scad-order-status {
    padding: 10px 16px;
    border-radius: 50px;
    font-size: 13px;
    font-weight: 600;
    display: inline-block;
    background: #3a2f0f;
    color: #C09116;
    border: 1px solid #C09116;
}

/* ✅ CONFIRMED = GREEN */
.scad-order-status.confirmed {
    background: rgba(34, 197, 94, 0.15);
    color: #22c55e;
    border: 1px solid #22c55e;
    box-shadow: 0 0 10px rgba(34, 197, 94, 0.4);
}

/* ❌ PENDING = GOLD */
.scad-order-status.pending {
    background: rgba(192, 145, 22, 0.15);
    color: #C09116;
    border: 1px solid #C09116;
}

/* 🔴 CANCELLED */
.scad-order-status.cancelled {
    background: rgba(239, 68, 68, 0.15);
    color: #ef4444;
    border: 1px solid #ef4444;
}
.scad-order-status.confirmed {
    box-shadow: 0 0 14px rgba(34, 197, 94, 0.6);
}
/* =========================
   RESPONSIVE
========================= */
@media (max-width: 991px) {
    .scad-dashboard-wrap {
        margin: 16px;
        padding: 22px;
    }

    .scad-user-meta h2 {
        font-size: 36px;
    }

    .scad-order-top h4 {
        font-size: 22px;
    }

    .scad-cards-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 767px) {
    .scad-dashboard-wrap {
        margin: 12px;
        padding: 18px;
        border-radius: 14px;
    }

    .scad-dashboard-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .scad-dashboard-actions {
        width: 100%;
    }

    .scad-btn {
        min-height: 46px;
        padding: 0 18px;
        font-size: 15px;
    }

    .scad-user-meta h2 {
        font-size: 30px;
    }

    .scad-user-meta p {
        font-size: 16px;
    }

    .scad-orders-section h3 {
        font-size: 24px;
    }

    .scad-card-images {
        grid-template-columns: 1fr;
    }

    .scad-img-box img {
        max-width: 150px;
        height: 200px;
    }

    .scad-order-status {
        min-height: 38px;
        font-size: 13px;
        padding: 7px 14px;
    }
}   
</style>