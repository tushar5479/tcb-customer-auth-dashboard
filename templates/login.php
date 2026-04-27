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

$error = isset($_GET['login_error']) ? sanitize_text_field(wp_unslash($_GET['login_error'])) : '';
?>

            <div class="scad-auth-box">
            <div class="scad-logo-wrap">
                <a href="<?php echo esc_url(home_url('/')); ?>">
                    <img src="http://gosctitan.local/wp-content/uploads/2026/04/photo_2026-04-01_1-25-11.jpg" alt="Logo">
                </a>
            </div>
             <h2>Sign In</h2>

    <?php if ($error) : ?>
        <div class="scad-alert scad-alert-error"><?php echo esc_html($error); ?></div>
    <?php endif; ?>

    <form method="post" class="scad-form">
        <p>
            <label>Username or Email</label>
            <input type="text" name="login" required>
        </p>

        <p>
            <label>Password</label>
            <span class="scad-password-wrap">
                <input type="password" name="password" class="scad-password-input" required>
                <span class="scad-toggle-password" tabindex="0" role="button" aria-label="Show password">👁</span>
            </span>
        </p>

        <p class="scad-remember">
            <label>
                <input type="checkbox" name="remember_me" value="1">
                Remember Me
            </label>
        </p>

        <?php wp_nonce_field('scad_login_action', 'scad_login_nonce'); ?>
        <input type="hidden" name="redirect_to" value="<?php echo esc_url(home_url('/customer-login')); ?>">

        <button type="submit" name="scad_login_submit" class="scad-btn">Login</button>
    </form>

    <p class="scad-bottom-link">
        Don't have an account?
        <a href="<?php echo esc_url(home_url('/customer-register')); ?>">Register</a>
    </p>
</div>