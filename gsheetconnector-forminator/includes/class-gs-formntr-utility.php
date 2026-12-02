<?php

/*
 * Utilities class for gsheetconnector forminator
 * @since 1.0.15
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * GS_FORMNTR_Free_Utility class - singleton class
 * @since 1.0.15
 */

class GS_FORMNTR_Free_Utility
{

    /**
     *  Set things up.
     *  @since 1.0.15
     */

    private function __construct()
    {
        // Do Nothing
    }

    /**
     * Option holding the last connected Google account email. It survives
     * disconnects so the user knows which account to sign in with again.
     *
     * @since 2.0.2
     */
    const LAST_EMAIL_OPTION = 'gs_formntr_last_connected_email';

    /**
     * Live email option kept in sync by the Google lib.
     *
     * @since 2.0.2
     */
    const LIVE_EMAIL_OPTION = 'frmingf_email_account';

    /**
     * Hooks the live email option so its value is remembered before it is cleared.
     *
     * @since 2.0.2
     * @return void
     */
    public static function register_last_email_hooks()
    {
        add_filter('pre_update_option_' . self::LIVE_EMAIL_OPTION, array(__CLASS__, 'keep_email_on_update'), 10, 2);
        add_action('delete_option', array(__CLASS__, 'keep_email_on_delete'));
    }

    /**
     * @since 2.0.2
     * @param mixed $value     New value.
     * @param mixed $old_value Current value.
     * @return mixed Unchanged new value.
     */
    public static function keep_email_on_update($value, $old_value)
    {
        self::remember_connected_email(is_string($value) && '' !== trim($value) ? $value : $old_value);

        return $value;
    }

    /**
     * @since 2.0.2
     * @param string $option_name Option about to be deleted.
     * @return void
     */
    public static function keep_email_on_delete($option_name)
    {
        if (self::LIVE_EMAIL_OPTION === $option_name) {
            self::remember_connected_email(get_option(self::LIVE_EMAIL_OPTION));
        }
    }

    /**
     * @since 2.0.2
     * @param mixed $email Email address.
     * @return void
     */
    private static function remember_connected_email($email)
    {
        $email = is_string($email) ? sanitize_email($email) : '';

        if ('' === $email) {
            return;
        }

        if (get_option(self::LAST_EMAIL_OPTION) !== $email) {
            update_option(self::LAST_EMAIL_OPTION, $email, false);
        }
    }

    /**
     * Email of the Google account connected, or the one last connected.
     *
     * @since 2.0.2
     * @return string Email, or an empty string when none is known.
     */
    public static function get_connected_email()
    {
        $email = trim((string) get_option(self::LIVE_EMAIL_OPTION, ''));

        if ('' === $email) {
            $email = trim((string) get_option(self::LAST_EMAIL_OPTION, ''));
        }

        return $email;
    }

    /**
     * Prints a line naming the connected Google account, if one is known.
     *
     * @since 2.0.2
     * @param string $message Translated message with one %s for the email.
     * @param string $class   Extra CSS classes.
     * @return void
     */
    public static function render_connected_email($message, $class = '')
    {
        $email = self::get_connected_email();

        if ('' === $email) {
            return;
        }

        printf(
            '<p class="gsfrmn-connected-email %1$s">%2$s</p>',
            esc_attr($class),
            wp_kses(sprintf($message, '<strong>' . esc_html($email) . '</strong>'), array('strong' => array()))
        );
    }

    /**
     * Get the singleton instance of GS_FORMNTR_Free_Utility.
     *
     * Ensures only one instance of the utility class exists.
     *
     * @since 1.0.15
     *
     * @return GS_FORMNTR_Free_Utility The singleton instance.
     */

    public static function instance()
    {
        static $instance = NULL;
        if (is_null($instance)) {
            $instance = new GS_FORMNTR_Free_Utility();
        }
        return $instance;
    }

    /**
     * Logs a debug message if WP_DEBUG is enabled.
     *
     * Handles both string messages and exceptions by logging their messages.
     *
     * @since 1.0.15
     *
     */

    public function logger( $message ) {
    if ( WP_DEBUG === true ) {
        if ( is_array( $message ) || is_object( $message ) ) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r, WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional debug logger, gated behind WP_DEBUG; print_r() used with true (return, not echo) to serialize arrays/objects for logging.
        $message = wp_json_encode($message);
        } 

         /*  Use your custom logger instead of error_log */
         if (class_exists('GS_FORMNTR_Free_Utility')) {
            GS_FORMNTR_Free_Utility::frmgs_debug_log($message);
         }
    }
    }

    /**
     * Display error or success message in the admin section
     *
     * @param array $data containing type and message
     * @return string with html containing the error message
     * 
     * @since 1.0.15
     */

    public function admin_notice($data = array())
    {
        // extract message and type from the $data array
        $message = isset($data['message']) ? $data['message'] : "";
        $message_type = isset($data['type']) ? $data['type'] : "";
        switch ($message_type) {
            case 'error':
                $admin_notice = '<div id="message" class="error notice is-dismissible">';
                break;
            case 'update':
                $admin_notice = '<div id="message" class="updated notice is-dismissible">';
                break;
            case 'update-nag':
                $admin_notice = '<div id="message" class="update-nag">';
                break;
            case 'upgrade':
                $admin_notice = '<div id="message" class="error notice edds-gs-upgrade is-dismissible">';
                break;
            case 'auth-expired-notice':
                $admin_notice = '<div id="message" class="error notice formntr-gs-auth-expired-adds is-dismissible">';
                break;
            default:
                $message = 'There\'s something wrong with your code...';
                $admin_notice = "<div id=\"message\" class=\"error\">\n";
                break;
        }
        $admin_notice .= "    <p>" . ($message === 'There\'s something wrong with your code...' ? __('There\'s something wrong with your code...', 'gsheetconnector-forminator') : $message) . "</p>\n";
        $admin_notice .= "</div>\n";
        return $admin_notice;
    }

    /**
     * Utility function to get the current user's role
     *
     * @since 1.0.15
     */

    public function get_current_user_role()
    {
        global $wp_roles;
        foreach ($wp_roles->role_names as $role => $name):
            if (current_user_can($role))
                return $role;
        endforeach;
    }

    /**
     * Option holding the Auto Integration (Existing Method) API credentials.
     * A site option on multisite, a regular option otherwise.
     *
     * @since 2.0.2
     */
    const CREDS_OPTION = 'forminatorgsc_api_creds';

    /**
     * One-time upgrade: encrypt the Existing Method token saved as plaintext by
     * older versions. Reads stay safe either way, as decrypt() passes plaintext through.
     *
     * @since 2.0.2
     * @return void
     */
    public static function maybe_migrate_credentials_encryption()
    {
        if (get_option('gs_formntr_credentials_encrypted_v1')) {
            return;
        }

        $value = get_option('gs_formntr_token');

        if (!empty($value) && is_string($value) && !GS_FORMNTR_Credential_Crypto::is_encrypted($value)) {
            update_option('gs_formntr_token', GS_FORMNTR_Credential_Crypto::encrypt($value));
        }

        update_option('gs_formntr_credentials_encrypted_v1', 1);
    }

    /**
     * One-time upgrade: encrypt plaintext values in the API credentials.
     *
     * @since 2.0.2
     * @return void
     */
    public static function maybe_migrate_api_creds_encryption()
    {
        if (get_option('gs_formntr_api_creds_encrypted_v1')) {
            return;
        }

        $creds = is_multisite()
            ? get_site_option(self::CREDS_OPTION)
            : get_option(self::CREDS_OPTION);

        if (is_array($creds)) {
            $encrypted = self::encrypt_credentials($creds);

            if ($encrypted !== $creds) {
                if (is_multisite()) {
                    update_site_option(self::CREDS_OPTION, $encrypted);
                } else {
                    update_option(self::CREDS_OPTION, $encrypted);
                }
            }
        }

        update_option('gs_formntr_api_creds_encrypted_v1', 1);
    }

    /**
     * Returns the decrypted API credentials, or false when none are stored.
     *
     * @since 2.0.2
     * @return array|false Credential set, or false when the option is unset.
     */
    public static function get_api_credentials()
    {
        $creds = is_multisite()
            ? get_site_option(self::CREDS_OPTION)
            : get_option(self::CREDS_OPTION);

        if (!is_array($creds)) {
            return false;
        }

        // Plaintext from older versions is returned unchanged by decrypt().
        return self::decrypt_credentials($creds);
    }

    /**
     * Decrypts every string value of a credential set.
     *
     * @since 2.0.2
     * @param array $creds Stored credential set.
     * @return array
     */
    private static function decrypt_credentials($creds)
    {
        foreach ($creds as $creds_key => $creds_value) {
            if (is_string($creds_value) && '' !== $creds_value) {
                $creds[$creds_key] = GS_FORMNTR_Credential_Crypto::decrypt($creds_value);
            }
        }

        return $creds;
    }

    /**
     * Encrypts every string value of a credential set for storage.
     *
     * @since 2.0.2
     * @param array $creds Plain credential set.
     * @return array
     */
    private static function encrypt_credentials($creds)
    {
        foreach ($creds as $creds_key => $creds_value) {
            if (is_string($creds_value) && '' !== $creds_value && !GS_FORMNTR_Credential_Crypto::is_encrypted($creds_value)) {
                $creds[$creds_key] = GS_FORMNTR_Credential_Crypto::encrypt($creds_value);
            }
        }

        return $creds;
    }

    /**
     * Fetch and save Auto Integration API credentials
     *
     * @since 1.0.15
     */

    public function save_api_credentials()
    {
        // Create a nonce
        $nonce = wp_create_nonce('forminatorgsc_api_creds');

        // Prepare parameters for the API call
        $params = array(
            'action' => 'get_data',
            'nonce' => $nonce,
            'plugin' => 'FORMINATORGSC',
            'method' => 'get',
        );

        // Add nonce and any other security parameters to the API request
        $api_url = add_query_arg($params, GS_FORMNTR_API_URL);

        // Make the API call using wp_remote_get
        $response = wp_remote_get($api_url);

        // Check for errors
        if (is_wp_error($response)) {
            // Handle error
            self::frmgs_debug_log(__METHOD__ . ' Error: ' . $response->get_error_message());
        } else {
            // API call was successful, process the data
            $response = wp_remote_retrieve_body($response);

            $decoded_response = json_decode($response);

            if (isset($decoded_response->api_creds) && (!empty($decoded_response->api_creds))) {
                $api_creds = wp_parse_args($decoded_response->api_creds);

                // Already current - skip the write. Every encryption uses a new IV,
                // so saving again would change the stored value on each admin load.
                if (self::get_api_credentials() == $api_creds) {
                    return;
                }

                // Store each credential value encrypted.
                $api_creds = self::encrypt_credentials($api_creds);

                if (is_multisite()) {
                    // If it's a multisite, update the site option (network-wide)
                    update_site_option(self::CREDS_OPTION, $api_creds);
                } else {
                    // If it's not a multisite, update the regular option
                    update_option(self::CREDS_OPTION, $api_creds);
                }
            }
        }
    }

    /**
     * Utility function to get the current user's role
     *
     * @since 1.0.15
     */

    public static function frmgs_debug_log($error)
    {
         /** Insert error login in table */
      if (class_exists('GSCFORMNTR_Free_Error_Logs')) {
         GSCFORMNTR_Free_Error_Logs::formntr_log_from_debug($error);
      }
    }

    /**
     * Render a multi-checkbox for user roles
     *
     * @since 1.0.15
     * 
     * @param string $setting_name
     * @param array $selected_roles
     */

    public function gs_FORMNTR_checkbox_roles_multi($setting_name, $selected_roles)
    {
        $selected_row = '';
        $checked = '';
        $roles = array();
        $system_roles = $this->get_system_roles();
        if (!empty($selected_roles)) {
            foreach ($selected_roles as $role => $display_name) {
                array_push($roles, $role);
            }
        }
        $selected_row .= "<label style='display: block;'> <input type='checkbox' class='woforms-gs-checkbox' disabled='disabled' checked='checked'/>";
        $selected_row .= __("Administrator", 'gsheetconnector-forminator');
        $selected_row .= "</label>";
        foreach ($system_roles as $role => $display_name) {
            if ($role === "administrator") {
                continue;
            }
            if (!empty($roles) && is_array($roles) && in_array(esc_attr($role), $roles)) { // preselect specified role
                $checked = " ' checked='checked' ";
            } else {
                $checked = '';
            }
            $selected_row .= "<label style='display: block;'> <input type='checkbox' class='gs-checkbox'
			  name='" . $setting_name . "' value='" . esc_attr($role) . "'" . $checked . "/>";
            $selected_row .= esc_html($display_name);
            $selected_row .= "</label>";
        }
        echo esc_html($selected_row);
    }

    /** 
     * Get all editable roles except the subscriber role.
     *
     * @since 1.0.15
     *
     * @return array List of editable roles.
     */

    public function get_system_roles()
    {
        $participating_roles = array();
        $editable_roles = get_editable_roles();
        foreach ($editable_roles as $role => $details) {
            $participating_roles[$role] = $details['name'];
        }
        return $participating_roles;
    }
}
