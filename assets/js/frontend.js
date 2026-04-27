jQuery(function ($) {
    function togglePassword($toggle) {
        let $input = $toggle.siblings('.scad-password-input');

        if ($input.attr('type') === 'password') {
            $input.attr('type', 'text');
            $toggle.text('🙈');
            $toggle.attr('aria-label', 'Hide password');
        } else {
            $input.attr('type', 'password');
            $toggle.text('👁');
            $toggle.attr('aria-label', 'Show password');
        }
    }

    $(document).on('click', '.scad-toggle-password', function () {
        togglePassword($(this));
    });

    $(document).on('keydown', '.scad-toggle-password', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            togglePassword($(this));
        }
    });
});