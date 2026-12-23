<?php
//require_once( forminator_plugin_dir() . '/admin/class-forminator-form-editor-panel.php' );

/*
 * Service class for eddcommerce google sheet connector pro
 * @since 1.0.15
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * GS_FORMNTR_Service class
 * @since 1.0.15
 */

class GS_FORMNTR_Service
{
    public $class_name = "GS_FORMNTR_Service";
    public $entry_id;
    public $form_id;
    //protected $form_settings_instance;

    /**
     * Initialize plugin hooks and actions.
     *
     * - Registers AJAX handler for deleting a feed.
     * - Hooks into Forminator form submission to send data to Google Sheets.
     * - Handles saving feed settings on admin initialization.
     * - Adds form feed names during admin initialization.
     *
     * @since 1.0.15
     */

    public function init()
    {
        // delete feed
        add_action('wp_ajax_delete_feed_forminator', array($this, 'delete_feed_forminator'));

        // form submit send entry in sheet
        add_filter('forminator_custom_form_submit_field_data', array($this, 'send_form_submission_to_google_sheets'), 100, 20);

        // form feed settings sheet details save in table
        add_action('admin_init', array($this, 'execute_post_data'));

        // add feed name
        add_action('admin_init', array($this, 'add_form_feed_name'), 10, 3);

        // Export feed: normal request, because the response is a file download.
        add_action('admin_post_gsfrmn_import_feed', array($this, 'forminator_feed_import'));

        // Import feed: normal HTML form submit (page reloads after upload).
        add_action('wp_ajax_gsfrmn_import_feed', array($this, 'forminator_feed_import'));

        // Import feed: AJAX call (no page reload, returns a JSON response).
        add_action('admin_post_gsfrmn_export_feed', array($this, 'forminator_feed_export'));
    }

    /**
     * Send form submission entry to Google Sheets.
     *
     * Triggered on form submit to send entry data to the connected Google Sheet.
     *
     * @since 1.0.15
     */

    public function send_form_submission_to_google_sheets($field_data_array, $form_id)
    {

        $data = array();
        $subject_data = array();
        $feeds_details = array();
        $grouped_subject = array();

        try {
            $Forminator_API = new Forminator_API();
            $form_settings = $Forminator_API->get_form($form_id);

            $form = $form_settings->fields;

            $form_field_label = [];
            $form_field_labels = array();


            foreach ($form as $item) {
                if (isset($item->raw['field_label'])) {
                    $form_field_label[$item->slug] = $item->raw['field_label'];
                    $form_field_labels[] = $item->raw['field_label'];
                }
            }
            $group_labels = array();

            foreach ($form as $item) {

                if (
                    isset($item->raw['type']) &&
                    $item->raw['type'] === 'group'
                ) {

                    $group_labels[$item->slug] = $item->raw['field_label'];
                }
            } // ADD: collect "Other" texts (custom-radio-1 => text)
            $custom_other = array();
            foreach ($field_data_array as $cv) {
                if (isset($cv['name']) && strpos($cv['name'], 'custom-') === 0 && is_scalar($cv['value'] ?? null)) {
                    $custom_other[substr($cv['name'], 7)] = $cv['value'];   // "radio-1" => "radio others"
                }
            }

            foreach ($field_data_array as $key => $value) {

                $field_value = "";
                // ADD: the "Other" text is merged into its parent field, so skip it here
                if (isset($value['name']) && strpos($value['name'], 'custom-') === 0) {
                    continue;
                }
                $field_label = (isset($form_field_label[$value['name']]) && $form_field_label[$value['name']] != "")
                    ? $form_field_label[$value['name']]
                    : $value['name'];

                if (
                    isset($value['name']) &&
                    strpos($value['name'], 'calculation-') === 0
                ) {

                    $calc_value = is_array($value['value'])
                        ? ($value['value']['formatting_result'] ?? implode(',', $value['value']))
                        : $value['value'];

                    // calculation-5-2 => calculation-5
                    $parent_slug = preg_replace('/-\d+$/', '', $value['name']);

                    $field_label = $form_field_label[$parent_slug]
                        ?? $form_field_label[$value['name']]
                        ?? $parent_slug;

                    if (!isset($grouped_subject[$field_label])) {
                        $grouped_subject[$field_label] = array();
                    }

                    $grouped_subject[$field_label][] = $calc_value;

                    continue;
                }


                if (!empty($value['field_array']['parent_group'])) {

                    $label = $value['field_array']['field_label'] ?? $value['name'];

                    if (
                        isset($value['field_type']) &&
                        $value['field_type'] === 'radio'
                    ) {

                        $selected_value = $value['value'];
                        $field_value = $selected_value;

                        foreach ($value['field_array']['options'] as $option) {

                            if ($option['value'] === $selected_value) {
                                $field_value = $option['label'];
                                break;
                            }
                        }
                    } elseif (
                        isset($value['field_type']) &&
                        $value['field_type'] === 'checkbox'
                    ) {

                        $field_value = is_array($value['value'])
                            ? implode(', ', $value['value'])
                            : $value['value'];
                    } else {

                        $field_value = is_array($value['value'])
                            ? implode(', ', $value['value'])
                            : $value['value'];
                    }

                    if (!isset($grouped_subject[$label])) {
                        $grouped_subject[$label] = array();
                    }
                    // ADD: Other value support
                    if (isset($value['field_type']) && in_array($value['field_type'], ['radio', 'checkbox', 'select'], true)) {
                        $has_other = false;
                        $other_text = $this->resolve_choice_value($value['value'], $value['field_array']['options'] ?? array(), $has_other, $this->get_other_text($value, $custom_other));
                        if ($has_other) {
                            $field_value = $other_text;
                        }
                    }
                    $grouped_subject[$label][] = $field_value;

                    continue;
                }


                if (isset($value['field_type']) && $value['field_type'] === 'select') {

                    if (is_array($value['value'])) {

                        $field_value = implode(', ', $value['value']);
                    } else {

                        $selected_value = $value['value'];

                        foreach ($value['field_array']['options'] as $option) {

                            if ($option['value'] === $selected_value) {
                                $field_value = $option['label'];
                                break;
                            }
                        }
                    }
                } elseif (isset($value['field_type']) && $value['field_type'] === 'postdata') {

                    $post_mapping = [
                        'post-title'   => $value['field_array']['post_title_label'] ?? 'Post Title',
                        'post-content' => $value['field_array']['post_content_label'] ?? 'Post Content',
                        'post-excerpt' => $value['field_array']['post_excerpt_label'] ?? 'Post Excerpt',
                    ];

                    foreach ($post_mapping as $field_key => $field_label) {

                        if (isset($value['value'][$field_key])) {

                            $data[$field_label] = $value['value'][$field_key];
                        }
                    }

                    continue;
                } elseif (isset($value['field_type']) && $value['field_type'] === 'radio') {
                    $selected_value = $value['value'];
                    foreach ($value['field_array']['options'] as $option) {
                        if ($option['value'] === $selected_value) {
                            $field_value = $option['label'];
                            break;
                        }
                    }
                } elseif (is_array($value['value'])) {
                    if (isset($value['field_type']) && $value['field_type'] === 'time') {
                        $field_value = implode(':', $value['value']);
                    } elseif (isset($value['field_type']) && $value['field_type'] === 'upload') {
                        $field_value = $value['value']['file']['name'];
                    } elseif (isset($value['field_type']) && $value['field_type'] === 'name') {

                        $name_mapping = [
                            'prefix'      => $value['field_array']['prefix_label'] ?? 'Prefix',
                            'first-name'  => $value['field_array']['fname_label'] ?? 'First Name',
                            'middle-name' => $value['field_array']['mname_label'] ?? 'Middle Name',
                            'last-name'   => $value['field_array']['lname_label'] ?? 'Last Name',
                        ];

                        foreach ($name_mapping as $value_key => $header_label) {

                            if (isset($value['value'][$value_key])) {
                                $data[$header_label] = $value['value'][$value_key];
                            }
                        }

                        continue;
                    } elseif (isset($value['field_type']) && $value['field_type'] === 'address') {
                        if (isset($value['field_array'])) {
                            $address_mapping = [
                                'street_address' => $value['field_array']['street_address_label'] ?? 'Street Address',
                                'address_line' => $value['field_array']['address_line_label'] ?? 'Apartment, suite, etc',
                                'city' => $value['field_array']['address_city_label'] ?? 'City',
                                'state' => $value['field_array']['address_state_label'] ?? 'State/Province',
                                'zip' => $value['field_array']['address_zip_label'] ?? 'ZIP / Postal Code',
                                'country' => $value['field_array']['address_country_label'] ?? 'Country',
                            ];
                            foreach ($address_mapping as $field_key => $field_label) {
                                if (isset($value['value'][$field_key])) {
                                    $data[$field_label] = $value['value'][$field_key];
                                }
                            }
                        }
                    } else {
                        $field_value = isset($value['value']['formatting_result'])
                            ? $value['value']['formatting_result']
                            : implode(',', $value['value']);
                    }
                } else {
                    $field_value = $value['value'];
                }
                // ADD: Other value support
                if (isset($value['field_type']) && in_array($value['field_type'], ['radio', 'checkbox', 'select'], true)) {
                    $has_other = false;
                    $other_text = $this->resolve_choice_value($value['value'], $value['field_array']['options'] ?? array(), $has_other, $this->get_other_text($value, $custom_other));
                    if ($has_other) {
                        $field_value = $other_text;
                    }
                }

                if (isset($field_value) && (strpos($field_value, '+') === 0 || strpos($field_value, '=') === 0)) {
                    $field_value = "'" . $field_value;
                }

                if (!isset($value['field_type']) || $value['field_type'] != 'address') {
                    $data[$field_label] = $field_value;
                }
            }

            if (!empty($grouped_subject)) {


                $subject_parts = array();

                foreach ($grouped_subject as $label => $values) {

                    $combined_value = implode(' | ', $values);

                    $data[$label] = $combined_value;

                    $subject_parts[] = $label . ' : ' . $combined_value;
                }

                $data['Subject'] = implode(' | ', $subject_parts);
            }

            // Get a reference to the global WordPress database object
            global $wpdb;

            // All feeds for this form (custom tables, with legacy postmeta fallback).
            $feeds = GS_FORMNTR_Feed_Store::get_for_form($form_id);
            if (empty($feeds)) {
                return $field_data_array;
            }

            // Submission ID - sequential entry number for this form, synced like PRO's pinned "Submission ID" field.
            // Computed only once at least one feed exists, avoiding an unnecessary query otherwise.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- MAX() aggregation has no core API; must read live, uncached data to correctly compute the next sequential submission ID.
            $latest_entry_id = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT MAX(entry_id) FROM {$wpdb->prefix}frmt_form_entry WHERE form_id = %d",
                    $form_id
                )
            );
            $data['Submission ID'] = $latest_entry_id !== null ? $latest_entry_id + 1 : 1;

            foreach ($feeds as $feed) {

                // Skip feeds that have been disabled.
                if ((int) $feed['status'] === 0) {
                    continue;
                }

                $feed_details = is_array($feed['data']) ? $feed['data'] : array();
                $sheet_id = isset($feed_details['sheet_id']) ? $feed_details['sheet_id'] : '';
                $tab_id   = isset($feed_details['tab_id']) ? $feed_details['tab_id'] : '';

                if ($sheet_id === '' || $tab_id === '') {
                    continue;
                }

                // Get the form data
                include_once(GS_FORMNTR_ROOT . '/lib/google-sheets.php');
                $doc = new FORMI_GSC_googlesheet();
                $doc->auth();
                $doc->setSpreadsheetId($sheet_id);
                $doc->setWorkTabId($tab_id);

                // Fetch the local date and time
                $local_date = date_i18n(get_option('date_format'));
                $local_time = date_i18n(get_option('time_format'));

                // Check if the user has manually added a header for date and time
                $manual_date_header = isset($feed_details['date_header']) ? $feed_details['date_header'] : 'date';
                $manual_time_header = isset($feed_details['time_header']) ? $feed_details['time_header'] : 'time';

                // Pass the date and time to the data array using the headers
                $data[$manual_date_header] = $local_date;
                $data[$manual_time_header] = $local_time;

                // Add the row to Google Sheets (add_row() also re-checks the feed status).
                $doc->add_row($data, $field_data_array, isset($feed['status']) ? (int) $feed['status'] : 1);
            }
            return $field_data_array;
        } catch (Exception $e) {
            GS_FORMNTR_Free_Utility::frmgs_debug_log($e->getMessage());
            return $field_data_array;
        }
        return $field_data_array;
    }
    /**
     * Get the text typed in the "Other" input of a field.
     */

    private function get_other_text($value, $custom_other)
    {
        $name = $value['name'] ?? '';
        return isset($custom_other[$name]) ? (string) $custom_other[$name] : '';
    }

    /**
     * redio,select
     *
     * @since 1.0.15
     */

    private function resolve_choice_value($value, $options, &$has_other = false, $other_text = '')
    {
        $selected = is_array($value) ? $value : array($value);

        $map = array();
        if (is_array($options)) {
            foreach ($options as $option) {
                if (isset($option['value'])) {
                    $map[(string) $option['value']] = $option['label'] ?? $option['value'];
                }
            }
        }

        $result = array();
        foreach ($selected as $v) {
            if (!is_scalar($v) || $v === '') {
                continue;
            }
            $lower = strtolower(trim((string) $v));

            if ($lower === 'custom_option' || $lower === 'other') {
                // "Other" option selected
                $result[] = $other_text !== '' ? 'Other: ' . $other_text : 'Other';
                $has_other = true;
            } elseif (isset($map[(string) $v])) {
                $result[] = $map[(string) $v];
            } else {
                $result[] = 'Other: ' . $v;
                $has_other = true;
            }
        }

        return implode(', ', $result);
    }
    /**
     * Deleting Feed.
     *
     * @since 1.0.15
     */

    public function delete_feed_forminator()
    {
        try {
            check_ajax_referer('frmntr-gs-ajax-nonce', 'security');
            $feedId = isset($_POST['feed_id'])
                ? intval(sanitize_text_field(wp_unslash($_POST['feed_id'])))
                : 0;



            if ($feedId) {
                $deleted1 = GS_FORMNTR_Feed_Store::delete($feedId);

                if ($deleted1) {
                    echo 'success';
                } else {
                    echo 'error';
                }
            }
            wp_die();
        } catch (Exeption $e) {
            GS_FORMNTR_Free_Utility::frmgs_debug_log($e->getMessage());
        }
    }

    /**
     * Display success notice when Forminator data settings are saved.
     *
     * @since 1.0.15
     */

    public function forminator_success_notice()
    {
        try {
            $success_msg = GS_FORMNTR_Free_Utility::instance()->admin_notice(array(
                'type' => 'update',
                'message' => __('Forminator Data Settings saved successfully.', 'gsheetconnector-forminator')
            ));
            echo wp_kses_post($success_msg);
        } catch (Exception $e) {
            GS_FORMNTR_Free_Utility::frmgs_debug_log($e->getMessage());
            return;
        }
    }

    /**
     * Process and handle POST data for various admin settings and feed edits.
     *
     * - Saves uninstall plugin settings with nonce verification.
     * - Handles feed edit form submission with permission and nonce checks.
     * - Updates feed meta data in the database.
     *
     * @since 1.0.15
     */

    public function execute_post_data()
    {
        try {

            if (isset($_POST['execute-edit-feed-forminator'])) {




                // nonce check
                if (
                    !isset($_POST['frmntr-form-gs-ajax-nonce']) ||
                    !wp_verify_nonce(
                        sanitize_text_field(wp_unslash($_POST['frmntr-form-gs-ajax-nonce'])),
                        'frmntr-form-gs-ajax-nonce'
                    )
                ) {
                    wp_die('Invalid nonce'); // Die with an error message if nonce fails verification
                }

                // Check if the user is logged in and has permissions to edit feeds
                if (!is_user_logged_in() || !current_user_can('edit_posts')) {
                    echo 'You do not have permission to edit feeds.';
                    exit;
                }

                // Get the feed ID and form ID from the form
                $feed_id = isset($_POST['edit_feed_id']) ? sanitize_text_field(wp_unslash($_POST['edit_feed_id'])) : "";
                $form_id = isset($_POST['edit_form_id']) ? sanitize_text_field(wp_unslash($_POST['edit_form_id'])) : "";

                // Get the updated feed data from the form
                $sheet_name = isset($_POST['edit_sheet_name']) ? sanitize_text_field(wp_unslash($_POST['edit_sheet_name'])) : "";
                $sheet_id = isset($_POST['edit_sheet_id']) ? sanitize_text_field(wp_unslash($_POST['edit_sheet_id'])) : "";
                $tab_name = isset($_POST['edit_tab_name']) ? sanitize_text_field(wp_unslash($_POST['edit_tab_name'])) : "";
                $tab_id = isset($_POST['edit_tab_id']) ? sanitize_text_field(wp_unslash($_POST['edit_tab_id'])) : '';

                // Update the feed data in the database
                if ($feed_id !== "" && $sheet_name !== "" && $sheet_id !== "" && $tab_name !== "" && $tab_id !== "") {
                    $meta_value = array(
                        'sheet_name' => $sheet_name,
                        'sheet_id' => $sheet_id,
                        'tab_name' => $tab_name,
                        'tab_id' => $tab_id,
                    );
                    GS_FORMNTR_Feed_Store::save_data($feed_id, $meta_value);
                    add_action('admin_notices', array($this, 'forminator_success_notice'));
                }
            }
        } catch (Exception $e) {
            GS_FORMNTR_Free_Utility::frmgs_debug_log($e->getMessage());
        }
    }

    /**
     * Display a success notice when a feed is added successfully.
     *
     * @since 1.0.15
     */

    public function forminator_feed_success_notice()
    {
        try {
            $success_msg = GS_FORMNTR_Free_Utility::instance()->admin_notice(array(
                'type' => 'update',
                'message' => __('Feed added successfully.', 'gsheetconnector-forminator')
            ));
            echo wp_kses_post($success_msg);
        } catch (Exception $e) {
            GS_FORMNTR_Free_Utility::frmgs_debug_log($e->getMessage());
            return;
        }
    }

    /**
     * Display an error notice when a feed name already exists.
     *
     * @since 1.0.15
     */

    public function forminator_feed_error_notice()
    {
        try {
            $success_msg = GS_FORMNTR_Free_Utility::instance()->admin_notice(array(
                'type' => 'error',
                'message' => __('Feed name already exists in the list, Please enter unique name of feed.', 'gsheetconnector-forminator')
            ));
            echo wp_kses_post($success_msg);
        } catch (Exception $e) {
            GS_FORMNTR_Free_Utility::frmgs_debug_log($e->getMessage());
            return;
        }
    }

    /**
     * Adding Feed.
     *
     * @since 1.0.15
     */

    public function add_form_feed_name()
    {
        try {
            if (isset($_POST['execute-submit-feed-forminator'])) {

                // Nonce check
                if (
                    !isset($_POST['frmntr-gs-feed-ajax-nonce']) ||
                    !wp_verify_nonce(
                        sanitize_text_field(wp_unslash($_POST['frmntr-gs-feed-ajax-nonce'])),
                        'frmntr-gs-feed-ajax-nonce'
                    )
                ) {
                    wp_die('Invalid nonce');
                }

                // Sanitize input
                $feed_name = isset($_POST['feed_name'])
                    ? sanitize_text_field(wp_unslash($_POST['feed_name']))
                    : '';

                $form_id = isset($_GET['form_id'])
                    ? intval(sanitize_text_field(wp_unslash($_GET['form_id'])))
                    : '';

                if ($form_id != "") {
                    if (GS_FORMNTR_Feed_Store::name_exists($form_id, $feed_name)) {
                        // Show error
                        add_action('admin_notices', array($this, 'forminator_feed_error_notice'));
                    } else {
                        // Insert new feed
                        GS_FORMNTR_Feed_Store::create($form_id, $feed_name);
                        add_action('admin_notices', array($this, 'forminator_feed_success_notice'));
                    }
                } else {
                    add_action('admin_notices', array($this, 'forminator_feed_error_notice'));
                }
            }
        } catch (Exception $e) {
            GS_FORMNTR_Free_Utility::frmgs_debug_log($e->getMessage());
        }
    }


    /**
     * Retrieve feed details for a given form ID.
     *
     * Fetches the 'forminator_forms_feed' meta data for the specified form.
     *
     * @since 1.0.15
     *
     * @return array Feed data array or empty array on failure.
     */

    public function get_feed_details()
    {
        $feed_data = array();
        try {
            $form_id = isset($_GET['form_id']) ? intval(wp_unslash($_GET['form_id'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $feed_data = GS_FORMNTR_Feed_Store::get_for_form($form_id);
        } catch (Exception $e) {
            GS_FORMNTR_Free_Utility::frmgs_debug_log($e->getMessage());
        }
        return $feed_data;
    }

    /**
     * Retrieve the list of Forminator forms.
     *
     * Fetches all posts of post type 'forminator_forms' with status 'publish' or 'draft'.
     *
     * @since 1.0.15
     *
     * @return array List of form posts.
     */

    public function get_form_list()
    {
        $forms = array();
        try {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching -- form list must reflect current post state (newly created/edited forms); caching risks showing a stale list.
            $forms = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->posts}
                    WHERE post_type = %s
                    AND (post_status = %s OR post_status = %s)",
                    'forminator_forms',
                    'publish',
                    'draft'
                )
            );
        } catch (Exception $e) {
            GS_FORMNTR_Free_Utility::frmgs_debug_log($e->getMessage());
        }
        return $forms;
    }

    /**
     * Function - fetch contant form list that is connected with google sheet
     * @since 1.0.15
     */

    public function get_forms_connected_to_sheet()
    {
        $rows = array();
        foreach (GS_FORMNTR_Feed_Store::all() as $feed) {
            $rows[] = (object) array(
                'form_id'    => $feed['form_id'],
                'form_title' => get_the_title($feed['form_id']),
                'feed_id'    => $feed['id'],
                'feed_name'  => $feed['feed_name'],
                'data'       => $feed['data'],
            );
        }
        return $rows;
    }

    /**
     * Displays success notice after uninstall plugin settings are saved.
     *
     * @access public
     * @since 1.0.15
     */

    public function gs_formntr_uninstall_plugin_notice()
    {
        $success_msg = GS_FORMNTR_Free_Utility::instance()->admin_notice(array(
            'type' => 'update',
            'message' => esc_html('Uninstall Plugin Settings saved successfully.', 'gsheetconnector-forminator')
        ));
        echo wp_kses_post($success_msg);
    }

    /**
     * Displays error message on plugin settings page if triggered by form submission.
     *
     * @access public
     * @since 1.0.15
     */

    public function error_message($error)
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (is_admin() && isset($_GET['page']) && sanitize_text_field(wp_unslash($_GET['page'])) === 'admin.php?page=formntr-gsheet-config') {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (
                isset($_POST['formntr-save-btn'], $_POST['formntr-save-nonce']) &&
                wp_verify_nonce(
                    sanitize_text_field(wp_unslash($_POST['formntr-save-nonce'])),
                    'formntr-save-action'
                )
            ) {
                $plugin_error = GS_FORMNTR_Free_Utility::instance()->admin_notice(array(
                    'type' => 'error',
                    'message' => esc_html($error, 'gsheetconnector-forminator')
                ));
                echo esc_html($plugin_error, 'gsheetconnector-forminator');
            }
        }
    }
    /**
     * EXport feed settings from an dwonload file.
     *
     * Verifies the nonce and the user's capability before doing anything.
     */
    public function forminator_feed_export()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Not allowed.', 'gsheetconnector-forminator'), '', array('response' => 403));
        }
        check_admin_referer('gsfrmn_export_feed');

        $feed_id = isset($_GET['feed_id']) ? absint($_GET['feed_id']) : 0;
        $feed    = $feed_id ? GS_FORMNTR_Feed_Store::get($feed_id) : null;
        if (!$feed) {
            wp_die(esc_html('Feed not found. ID: ' . $feed_id), '', array('response' => 404));
        }

        $form = Forminator_API::get_form($feed['form_id']);
        if (empty($form) || is_wp_error($form)) {
            wp_die(esc_html__('The form for this feed could not be found.', 'gsheetconnector-forminator'), '', array('response' => 404));
        }

        $feed_data   = GS_FORMNTR_Feed_Store::get_data($feed['id']);
        $form_slugs  = $this->gsfrmn_form_field_labels($feed['form_id']);
        $form_fields = array();

        if (is_array($feed_data) && !empty($feed_data['sheet_header']) && is_array($feed_data['sheet_header'])) {
            foreach ($feed_data['sheet_header'] as $key => $enabled) {
                if ($enabled && in_array($this->gsfrmn_slug($key), $form_slugs, true)) {
                    $form_fields[] = $key; // only real form fields
                }
            }
        }

        $out = array(
            'plugin' => 'gsheetconnector-forminator',
            'feeds'  => array(array(
                'form_id'     => (int) $feed['form_id'],
                'form_name'   => sanitize_text_field(get_the_title($feed['form_id'])),
                'feed_name'   => $feed['feed_name'],
                'status'      => (int) $feed['status'],
                'form_fields' => $form_fields,
                'contains_postdata_field' => $this->gsfrmn_form_has_postdata($form),
                'data'        => $feed_data,
            )),
        );
        while (ob_get_level()) {
            ob_end_clean();
        }
        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="gsheet-feed-' . sanitize_file_name($feed['feed_name']) . '.json"');
        echo wp_json_encode($out, JSON_PRETTY_PRINT);
        exit;
    }
    /**
     * Import feed settings from an uploaded file.
     *
     * Handles both the admin_post and AJAX requests.
     * Verifies the nonce and the user's capability before doing anything.
     */
    public function forminator_feed_import()
    {
        $is_ajax = wp_doing_ajax();

        if (!current_user_can('manage_options')) {
            if ($is_ajax) {
                wp_send_json_error(__('Not allowed.', 'gsheetconnector-forminator'), 403);
            }
            wp_die(esc_html__('Not allowed.', 'gsheetconnector-forminator'), '', array('response' => 403));
        }
        if ($is_ajax) {
            if (!check_ajax_referer('gsfrmn_import_feed', '_wpnonce', false)) {
                wp_send_json_error(__('Invalid security token.', 'gsheetconnector-forminator'), 403);
            }
        } else {
            check_admin_referer('gsfrmn_import_feed');
        }

        $imported = 0;
        $skipped  = 0;
        $mismatch = array();
        $type_mismatch = false;
        $type_info_missing = false;
        $form_mismatch = false;
        $source_form_info_missing = false;
        $form_id  = isset($_POST['gsfrmn_target_form']) ? absint($_POST['gsfrmn_target_form']) : 0;
        $form     = $form_id ? Forminator_API::get_form($form_id) : null;

        if (
            $form && !is_wp_error($form)
            && !empty($_FILES['gsfrmn_import_file']['tmp_name'])
            && is_uploaded_file($_FILES['gsfrmn_import_file']['tmp_name'])
        ) {
            $file        = json_decode(file_get_contents($_FILES['gsfrmn_import_file']['tmp_name']), true); // phpcs:ignore
            $form_labels = $this->gsfrmn_form_field_labels($form_id);
            $target_has_postdata = $this->gsfrmn_form_has_postdata($form);

            if (is_array($file) && !empty($file['feeds']) && is_array($file['feeds'])) {
                foreach ($file['feeds'] as $f) {
                    if (!is_array($f)) {
                        $skipped++;
                        continue;
                    }

                    $name = isset($f['feed_name']) ? sanitize_text_field($f['feed_name']) : '';
                    if ($name === '') {
                        $skipped++;
                        continue;
                    }

                    $source_form_name = isset($f['form_name']) ? sanitize_text_field($f['form_name']) : '';
                    $target_form_name = sanitize_text_field(get_the_title($form_id));
                    // Older exports only carry form_id: resolve its title on this site as a fallback.
                    if ($source_form_name === '' && !empty($f['form_id'])) {
                        $source_form_name = sanitize_text_field(get_the_title(absint($f['form_id'])));
                    }
                    if ($source_form_name === '') {
                        $source_form_info_missing = true;
                        $skipped++;
                        continue;
                    }

                    if (strcasecmp(trim($source_form_name), trim($target_form_name)) !== 0) {
                        $form_mismatch = true;
                        $skipped++;
                        continue;
                    }

                    if (!array_key_exists('contains_postdata_field', $f) || !is_bool($f['contains_postdata_field'])) {
                        $type_info_missing = true;
                        $skipped++;
                        continue;
                    }

                    if ($f['contains_postdata_field'] !== $target_has_postdata) {
                        $type_mismatch = true;
                        $skipped++;
                        continue;
                    }

                    // the feed's fields must exist on the selected form
                    $missing = $this->gsfrmn_missing_fields(isset($f['form_fields']) ? $f['form_fields'] : array(), $form_labels);
                    if (!empty($missing)) {
                        $mismatch = array_unique(array_merge($mismatch, $missing));
                        $skipped++;
                        continue;
                    }

                    $base = $name;
                    $n    = 1;
                    while (GS_FORMNTR_Feed_Store::name_exists($form_id, $name)) {
                        $name = $base . ' (' . ++$n . ')';
                    }

                    $new_id = GS_FORMNTR_Feed_Store::create($form_id, $name);
                    if (!$new_id) {
                        $skipped++;
                        continue;
                    }
                    if (!empty($f['data']) && is_array($f['data'])) {
                        GS_FORMNTR_Feed_Store::save_data($new_id, $f['data']);
                    }
                    GS_FORMNTR_Feed_Store::set_status($new_id, !empty($f['status']));
                    $imported++;
                }
            } else {
                $skipped++;
            }
        } else {
            $skipped++;
        }

        $args = array(
            'page'            => 'formntr-gsheet-config',
            'tab'             => 'google-sheet',
            'gsfrmn_imported' => $imported,
            'gsfrmn_skipped'  => $skipped,
        );
        if (!empty($mismatch)) {
            $args['gsfrmn_mismatch'] = rawurlencode(implode(', ', $mismatch));
        }
        if ($type_mismatch) {
            $args['gsfrmn_type_mismatch'] = 1;
        }
        if ($type_info_missing) {
            $args['gsfrmn_type_info_missing'] = 1;
        }
        if ($form_mismatch) {
            $args['gsfrmn_form_mismatch'] = 1;
        }
        if ($source_form_info_missing) {
            $args['gsfrmn_source_form_info_missing'] = 1;
        }

        if ($is_ajax) {
            if ($imported > 0) {
                $message = sprintf(
                    _n('%d feed imported.', '%d feeds imported.', $imported, 'gsheetconnector-forminator'),
                    $imported
                );
                if ($skipped > 0) {
                    $message .= ' ' . sprintf(
                        _n('%d feed skipped.', '%d feeds skipped.', $skipped, 'gsheetconnector-forminator'),
                        $skipped
                    );
                }
                wp_send_json_success($message);
            }

            if ($form_mismatch) {
                wp_send_json_error(__('The import file is invalid or could not be uploaded.', 'gsheetconnector-forminator'));
            }
            if ($source_form_info_missing) {
                wp_send_json_error(__('The import file is invalid or could not be uploaded.', 'gsheetconnector-forminator'));
            }
            if ($type_mismatch) {
                wp_send_json_error(__('The import file is invalid or could not be uploaded.', 'gsheetconnector-forminator'));
            }
            if ($type_info_missing) {
                wp_send_json_error(__('The import file is invalid or could not be uploaded.', 'gsheetconnector-forminator'));
            }
            if (!empty($mismatch)) {
                wp_send_json_error(sprintf(
                    /* translators: %s: list of missing field names */
                    __('Your fields do not match this form. Missing on the selected form: %s', 'gsheetconnector-forminator'),
                    implode(', ', $mismatch)
                ));
            }

            wp_send_json_error(__('The import file is invalid or could not be uploaded.', 'gsheetconnector-forminator'));
        }

        wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
        exit;
    }

    /**
     * Check if the form contains a Post Data field.
     *
     * @param object $form Form object that contains the fields.
     * @return bool True if a "postdata" field exists, false otherwise.
     */
    private function gsfrmn_form_has_postdata($form)
    {
        if (empty($form->fields)) {
            return false;
        }

        foreach ($form->fields as $field) {
            $raw = isset($field->raw) ? $field->raw : array();
            if (isset($raw['type']) && $raw['type'] === 'postdata') {
                return true;
            }
        }

        return false;
    }
    /**
     * Convert a field label into a slug.
     *
     * Example: "Your Email" becomes "your_email".
     *
     * @param string $label Field label.
     * @return string Slug using underscores instead of dashes.
     */
    private function gsfrmn_slug($label)
    {
        return str_replace('-', '_', sanitize_title((string) $label));
    }

    // names (slugs) of the fields that exist on the selected form,
    // built exactly like the "Select Fields to Sync" screen does
    private function gsfrmn_form_field_labels($form_id)
    {
        $slugs = array();
        $form  = Forminator_API::get_form($form_id);
        if (empty($form) || is_wp_error($form) || empty($form->fields)) {
            return $slugs;
        }
        foreach ($form->fields as $field) {
            $raw = isset($field->raw) ? $field->raw : array();
            if (isset($raw['type']) && $raw['type'] === 'address') {
                $slugs[] = $this->gsfrmn_slug('Address');
            } elseif (!empty($raw['field_label'])) {
                $slugs[] = $this->gsfrmn_slug($raw['field_label']);
            }
        }
        return $slugs;
    }

    /**
     * Find feed fields that no longer exist in the form.
     *
     * Useful to warn the user when a field was renamed or deleted
     * after the feed was created.
     *
     * @param array $feed_fields Field labels saved in the feed.
     * @param array $form_slugs  Slugs of the fields currently in the form.
     * @return array Missing fields, formatted as "Label (slug)".
     */
    private function gsfrmn_missing_fields($feed_form_fields, $form_slugs)
    {
        $missing = array();
        foreach ((array) $feed_form_fields as $key) {
            $slug = $this->gsfrmn_slug($key);
            if ($slug !== '' && !in_array($slug, $form_slugs, true)) {
                $missing[] = $key . ' (' . $slug . ')';
            }
        }
        return $missing;
    }
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$gs_formntr_service = new GS_FORMNTR_Service();
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$gs_formntr_service->init();
