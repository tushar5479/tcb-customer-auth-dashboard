<?php
if (!defined('ABSPATH')) {
    exit;
}

if (is_user_logged_in()) {
    echo '<div class="scad-auth-box">';
    echo '<p>You are already logged in.</p>';
    echo '<a class="scad-btn" href="' . esc_url(home_url('/customer-dashboard')) . '">Go to Dashboard</a>';
    echo '</div>';
    return;
}

$error = isset($_GET['register_error']) ? sanitize_text_field(wp_unslash($_GET['register_error'])) : '';
?>

<div class="scad-auth-box">

      <div class="scad-logo-wrap">
        <img src="http://gosctitan.local/wp-content/uploads/2026/04/photo_2026-04-01_1-25-11.jpg" alt="Logo">
    </div>
    <h2>Create Account</h2>

    <?php if ($error) : ?>
        <div class="scad-alert scad-alert-error"><?php echo esc_html($error); ?></div>
    <?php endif; ?>

    <form method="post" class="scad-form">
        <p>
            <label>Username</label>
            <input type="text" name="username" required>
        </p>

        <p>
            <label>Email</label>
            <input type="email" name="email" required>
        </p>

        <p>
            <label>Password</label>
            <span class="scad-password-wrap">
                <input type="password" name="password" class="scad-password-input" required>
                <span class="scad-toggle-password" tabindex="0" role="button" aria-label="Show password">👁</span>
            </span>
        </p>

        <?php wp_nonce_field('scad_register_action', 'scad_register_nonce'); ?>
        <input type="hidden" name="redirect_to" value="<?php echo esc_url(home_url('/customer-register')); ?>">

        <button type="submit" name="scad_register_submit" class="scad-btn">Register</button>
    </form>

    <p class="scad-bottom-link">
        Already have an account?
        <a href="<?php echo esc_url(home_url('/customer-login')); ?>">Sign In</a>
    </p>
</div>