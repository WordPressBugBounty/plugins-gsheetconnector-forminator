<?php

/**
 * Global admin notices for GSheetConnector Forminator Forms.
 *
 * Shown on every admin screen except the plugin's own page: an
 * authentication notice until the Google account is connected, plus a review
 * request once the plugin has been active for two days.
 *
 * @since 2.0.2
 */

if (!defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
class GS_FORMNTR_Global_Notices
{
    /**
     * Plugin admin screen slug (has its own notices).
     */
    const EXCLUDED_PAGE = 'formntr-gsheet-config';

    /**
     * Transient caching the "is Google authenticated" result.
     */
    const AUTH_TRANSIENT = 'gs_formntr_global_auth_state';

    public function __construct()
    {
        add_action('admin_notices', array($this, 'render'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('wp_ajax_gsfrmng_global_notice_action', array($this, 'notice_ajax'));

        // Clear the cached auth state whenever an auth-related option changes.
        foreach (array('gs_formntr_token', 'gs_formntr_verify') as $option) {
            add_action('add_option_' . $option, array($this, 'clear_auth_cache'));
            add_action('update_option_' . $option, array($this, 'clear_auth_cache'));
            add_action('delete_option_' . $option, array($this, 'clear_auth_cache'));
        }
    }

    /**
     * Drop the cached authentication state.
     *
     * @return void
     */
    public function clear_auth_cache()
    {
        delete_transient(self::AUTH_TRANSIENT);
    }

    /**
     * Same logic as the plugin's own Dashboard, cached so Google is not
     * called on every admin page load.
     *
     * @return bool
     */
    private function is_authenticated()
    {
        $cached = get_transient(self::AUTH_TRANSIENT);
        if (false !== $cached) {
            return 'yes' === $cached;
        }

        $token            = get_option('gs_formntr_token');
        $verify           = get_option('gs_formntr_verify');
        $is_authenticated = false;

        if (!empty($token) && 'valid' === $verify && class_exists('FORMI_GSC_googlesheet')) {
            try {
                $google_sheet     = new FORMI_GSC_googlesheet();
                $email            = $google_sheet->gsheet_print_google_account_email();
                $is_authenticated = !empty($email);
            } catch (Exception $e) {
                $is_authenticated = false;
            }
        }

        set_transient(self::AUTH_TRANSIENT, $is_authenticated ? 'yes' : 'no', 10 * MINUTE_IN_SECONDS);

        return $is_authenticated;
    }

    /**
     * Notice snoozed within the last $days days?
     *
     * @param string $key  Notice key.
     * @param int    $days Snooze window.
     * @return bool
     */
    private function is_snoozed($key, $days = 3)
    {
        $time = (int) get_option('gsfrmng_notice_' . $key . '_time');
        return $time && (time() - $time < absint($days) * DAY_IN_SECONDS);
    }

    /**
     * Whether the current request is the plugin's own screen.
     *
     * @return bool
     */
    private function is_plugin_page()
    {
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading the page slug only.
        return self::EXCLUDED_PAGE === $page;
    }

    /**
     * Whether the authentication notice must show on this request.
     *
     * @return bool
     */
    private function should_show_auth()
    {
        if (!current_user_can('manage_options') || $this->is_plugin_page()) {
            return false;
        }

        if ($this->is_authenticated()) {
            delete_option('gsfrmng_notice_auth_time');
            return false;
        }

        return !$this->is_snoozed('auth');
    }

    /**
     * Whether the review notice must show on this request (2 days after
     * activation, only once authenticated). Shares its dismiss / snooze state
     * with the review notice on the plugin screen.
     *
     * @return bool
     */
    private function should_show_review()
    {
        if (
            !current_user_can('manage_options')
            || $this->is_plugin_page()
            || !$this->is_authenticated()
            || 'dismissed' === get_option('formntr_notice_review')
        ) {
            return false;
        }

        $activated_at = (int) get_option('formntr_plugin_activated_at');
        if (!$activated_at) {
            // First sight of the plugin: start the 2-day clock now.
            update_option('formntr_plugin_activated_at', time());
            return false;
        }
        if (time() - $activated_at < 2 * DAY_IN_SECONDS) {
            return false;
        }

        $snoozed_at = (int) get_option('formntr_notice_review_time');
        return !$snoozed_at || time() - $snoozed_at >= 15 * DAY_IN_SECONDS;
    }

    /**
     * Load CSS and JS only when a notice is going to be printed.
     *
     * @return void
     */
    public function enqueue_assets()
    {
        if (!$this->should_show_auth() && !$this->should_show_review()) {
            return;
        }

        wp_enqueue_style(
            'gsfrmng-global-notices',
            GS_FORMNTR_URL . 'assets/css/gsfrmng-notices.css',
            array(),
            GS_FORMNTR_VERSION
        );

        wp_enqueue_style(
            'gs-formntr-responsive',
            GS_FORMNTR_URL . 'assets/css/responsive.css',
            array(),
            GS_FORMNTR_VERSION
        );

        wp_enqueue_script(
            'gsfrmng-global-notices',
            GS_FORMNTR_URL . 'assets/js/gsfrmng-notices.js',
            array(),
            GS_FORMNTR_VERSION,
            true
        );

        wp_localize_script(
            'gsfrmng-global-notices',
            'gsfrmngGlobal',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('gsfrmng_global_notice'),
            )
        );
    }

    /**
     * Print the notices.
     *
     * @return void
     */
    public function render()
    {
        $show_auth   = $this->should_show_auth();
        $show_review = $this->should_show_review();
        if (!$show_auth && !$show_review) {
            return;
        }


        $logo = GS_FORMNTR_URL . 'assets/img/forminator-addon.webp';
?>
        <div class="gsfrmng-free">
            <?php if ($show_auth) : ?>
                <div class="gsfrmng-activate-banner">
                    <div class="gsfrmng-activate-logo">
                        <img src="<?php echo esc_url($logo); ?>" alt="<?php esc_attr_e('GSheetConnector', 'gsheetconnector-forminator'); ?>" />
                    </div>
                    <div class="gsfrmng-activate-content">
                        <div class="gsfrmng-activate-content-header">
                            <?php esc_html_e('Authenticate with Your Google Account', 'gsheetconnector-forminator'); ?>
                        </div>
                        <p><?php esc_html_e('Your connection has expired or hasn’t been set up yet.', 'gsheetconnector-forminator'); ?></p>
                        <p>
                            <?php
                            echo wp_kses_post(
                                __('Your Google connection for <strong>GSheetConnector for Forminator Forms</strong> is missing or expired. Please authenticate to continue syncing data without interruptions.', 'gsheetconnector-forminator')
                            );
                            ?>
                        </p>
                        <div class="gsfrmng-activate-actions">
                            <a href="<?php echo esc_url(admin_url('admin.php?page=' . self::EXCLUDED_PAGE . '&tab=integration')); ?>" class="gsfrmng-btn-activate">
                                <?php esc_html_e('Authenticate Now', 'gsheetconnector-forminator'); ?>
                            </a>
                            <a href="<?php echo esc_url('https://www.gsheetconnector.com/docs/forminator-forms-gsheetconnector'); ?>" target="_blank" rel="noopener noreferrer" class="gsfrmng-btn-secondary">
                                <?php esc_html_e('Learn How', 'gsheetconnector-forminator'); ?>
                            </a>
                        </div>
                    </div>
                    <button type="button" class="gsfrmng-upgrade-close" data-do="snooze" data-notice="auth" aria-label="<?php esc_attr_e('Dismiss', 'gsheetconnector-forminator'); ?>">✕</button>
                </div>
            <?php endif; ?>
            <?php if ($show_review) : ?>
                <div class="gsfrmng-review-banner">
                    <div class="gsfrmng-activate-logo">
                        <img src="<?php echo esc_url($logo); ?>" alt="<?php esc_attr_e('GSheetConnector', 'gsheetconnector-forminator'); ?>" />
                    </div>
                    <div class="gsfrmng-review-content">
                        <div class="gsfrmng-review-heading"><?php esc_html_e('Enjoying the Plugin?', 'gsheetconnector-forminator'); ?></div>
                        <p>
                            <?php
                            echo wp_kses_post(
                                __('If you are enjoying <strong>GSheetConnector for Forminator Forms</strong> please consider leaving a 5-star review. Your support helps us improve and grow.', 'gsheetconnector-forminator')
                            );
                            ?>
                        </p>
                        <div class="gsfrmng-review-actions">
                            <a href="<?php echo esc_url('https://wordpress.org/plugins/gsheetconnector-forminator/#reviews'); ?>" target="_blank" rel="noopener noreferrer" class="gsfrmng-review-button"><?php esc_html_e('Ok, you deserve it!', 'gsheetconnector-forminator'); ?></a>
                            <button type="button" data-do="dismiss" data-notice="review" class="gsfrmng-review-dismiss"><?php esc_html_e('I already did', 'gsheetconnector-forminator'); ?></button>
                            <a href="<?php echo esc_url('https://www.gsheetconnector.com/docs/forminator-forms-gsheetconnector'); ?>" target="_blank" rel="noopener noreferrer" class="gsfrmng-review-help"><?php esc_html_e('I need help', 'gsheetconnector-forminator'); ?></a>
                            <button type="button" data-do="snooze" data-notice="review" class="gsfrmng-review-dismiss"><?php esc_html_e('Maybe Later', 'gsheetconnector-forminator'); ?></button>
                        </div>
                    </div>
                    <button type="button" class="gsfrmng-review-close" data-do="dismiss" data-notice="review" aria-label="<?php esc_attr_e('Dismiss review notice', 'gsheetconnector-forminator'); ?>">&times;</button>
                </div>
            <?php endif; ?>
        </div>
<?php
    }

    /**
     * AJAX: snooze the auth notice or dismiss / snooze the review notice.
     *
     * @return void
     */
    public function notice_ajax()
    {
        check_ajax_referer('gsfrmng_global_notice', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }

        $notice = isset($_POST['notice']) ? sanitize_key(wp_unslash($_POST['notice'])) : '';
        $action = isset($_POST['do']) ? sanitize_key(wp_unslash($_POST['do'])) : '';

        if ('auth' === $notice && 'snooze' === $action) {
            update_option('gsfrmng_notice_auth_time', time());
            wp_send_json_success();
        }

        if ('review' !== $notice || !in_array($action, array('dismiss', 'snooze'), true)) {
            wp_send_json_error();
        }

        if ('dismiss' === $action) {
            update_option('formntr_notice_review', 'dismissed');
        } else {
            update_option('formntr_notice_review_time', time());
        }

        wp_send_json_success();
    }
}

new GS_FORMNTR_Global_Notices();
