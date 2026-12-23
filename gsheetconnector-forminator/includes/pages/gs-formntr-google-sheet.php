<?php
if (!defined('ABSPATH')) {
    exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$service_obj = new GS_FORMNTR_Service();
$forms = $service_obj->get_form_list();
$num_forms = count($forms); // Count the number of active forms

// Define $entry_type and $sql_month_start_date
$entry_type = 'forminator_custom_form'; // Assuming the entry type is forminator_custom_form
$sql_month_start_date = gmdate('Y-m-d', strtotime('-30 days')); // Calculate the date 30 days ago

// Count total entries from last 30 days.
// get_newer_entry_ids() is deprecated since Forminator 1.58.3 in favour of count_newer_entries().
if (method_exists('Forminator_Form_Entry_Model', 'count_newer_entries')) {
    $total_entries_from_last_month = Forminator_Form_Entry_Model::count_newer_entries($entry_type, $sql_month_start_date);
} else {
    $total_entries_from_last_month = count(Forminator_Form_Entry_Model::get_newer_entry_ids($entry_type, $sql_month_start_date));
}

$most_entry = Forminator_Form_Entry_Model::get_most_entry($entry_type);

// Check if the user is authenticated
$authenticated = get_option('gs_formntr_token');
$per = get_option('gs_formntr_verify');

// Check user is authenticated when save existing API method
$show_setting = 0;

if (!empty($authenticated) && $per == "valid") {
    $show_setting = 1;
} else {
    $formntr_selected_method = '   Existing Client / Secret Key (Auto Setup) ';
?>
    <div class="gsc-setup-alert">
        <div class="gsc-alert-icon">
            <svg width="30px" height="30px" viewBox="-0.5 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M18.2202 21.25H5.78015C5.14217 21.2775 4.50834 21.1347 3.94373 20.8364C3.37911 20.5381 2.90402 20.095 2.56714 19.5526C2.23026 19.0101 2.04372 18.3877 2.02667 17.7494C2.00963 17.111 2.1627 16.4797 2.47015 15.92L8.69013 5.10999C9.03495 4.54078 9.52077 4.07013 10.1006 3.74347C10.6804 3.41681 11.3346 3.24518 12.0001 3.24518C12.6656 3.24518 13.3199 3.41681 13.8997 3.74347C14.4795 4.07013 14.9654 4.54078 15.3102 5.10999L21.5302 15.92C21.8376 16.4797 21.9907 17.111 21.9736 17.7494C21.9566 18.3877 21.7701 19.0101 21.4332 19.5526C21.0963 20.095 20.6211 20.5381 20.0565 20.8364C19.4919 21.1347 18.8581 21.2775 18.2202 21.25V21.25Z" stroke="#9a3412" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M10.8809 17.15C10.8809 17.0021 10.9102 16.8556 10.9671 16.7191C11.024 16.5825 11.1074 16.4586 11.2125 16.3545C11.3175 16.2504 11.4422 16.1681 11.5792 16.1124C11.7163 16.0567 11.8629 16.0287 12.0109 16.03C12.2291 16.034 12.4413 16.1021 12.621 16.226C12.8006 16.3499 12.9398 16.5241 13.0211 16.7266C13.1023 16.9292 13.122 17.1512 13.0778 17.3649C13.0335 17.5786 12.9272 17.7745 12.7722 17.9282C12.6172 18.0818 12.4203 18.1863 12.2062 18.2287C11.9921 18.2711 11.7703 18.2494 11.5685 18.1663C11.3666 18.0833 11.1938 17.9426 11.0715 17.7618C10.9492 17.5811 10.8829 17.3683 10.8809 17.15ZM11.2409 14.42L11.1009 9.20001C11.0876 9.07453 11.1008 8.94766 11.1398 8.82764C11.1787 8.70761 11.2424 8.5971 11.3268 8.5033C11.4112 8.40949 11.5144 8.33449 11.6296 8.28314C11.7449 8.2318 11.8697 8.20526 11.9959 8.20526C12.1221 8.20526 12.2469 8.2318 12.3621 8.28314C12.4774 8.33449 12.5805 8.40949 12.6649 8.5033C12.7493 8.5971 12.8131 8.70761 12.852 8.82764C12.8909 8.94766 12.9042 9.07453 12.8909 9.20001L12.7609 14.42C12.7609 14.6215 12.6808 14.8149 12.5383 14.9574C12.3957 15.0999 12.2024 15.18 12.0009 15.18C11.7993 15.18 11.606 15.0999 11.4635 14.9574C11.321 14.8149 11.2409 14.6215 11.2409 14.42Z" fill="#9a3412" />
            </svg>
        </div>
        <div class="gsc-alert-content">
            <div class="feed-alert-header"><?php esc_html_e('Google Sheets Setup Required', 'gsheetconnector-forminator'); ?></div>
            <p><?php esc_html_e('your selected Method is : ', 'gsheetconnector-forminator'); ?><?php echo esc_html($formntr_selected_method); ?></p>
            <p><?php esc_html_e('To start sending form entries to Google Sheets, please connect your Google account first.', 'gsheetconnector-forminator'); ?></p>
            <ul>
                <li><?php esc_html_e('✔ Click on the Sign in with Google button', 'gsheetconnector-forminator'); ?></li>
                <li><?php esc_html_e('✔ Log in using your Google account', 'gsheetconnector-forminator'); ?></li>
                <li><?php esc_html_e('✔ Select the Google account where your Sheets are stored', 'gsheetconnector-forminator'); ?></li>
                <li><?php esc_html_e('✔ Grant access to: Google Drive & Google Sheets', 'gsheetconnector-forminator'); ?></li>
                <li><?php esc_html_e('✔ Save the authentication code if prompted', 'gsheetconnector-forminator'); ?></li>
            </ul>
            <a href="admin.php?page=formntr-gsheet-config&tab=integration" class="gsc-alert-btn link-hover-white">
                <?php esc_html_e('Go to Integration Setup', 'gsheetconnector-forminator'); ?>
            </a>
        </div>
    </div>
<?php
}

if ($show_setting == 1) {
    // phpcs:disable WordPress.Security.NonceVerification
    $gsfrmn_imported = isset($_GET['gsfrmn_imported']) ? absint($_GET['gsfrmn_imported']) : null;
    $gsfrmn_skipped  = isset($_GET['gsfrmn_skipped']) ? absint($_GET['gsfrmn_skipped']) : 0;
    $gsfrmn_mismatch = !empty($_GET['gsfrmn_mismatch']) ? sanitize_text_field(wp_unslash($_GET['gsfrmn_mismatch'])) : '';
    $gsfrmn_type_mismatch = !empty($_GET['gsfrmn_type_mismatch']) ? absint($_GET['gsfrmn_type_mismatch']) : 0;
    $gsfrmn_type_info_missing = !empty($_GET['gsfrmn_type_info_missing']) ? absint($_GET['gsfrmn_type_info_missing']) : 0;
    $gsfrmn_form_mismatch = !empty($_GET['gsfrmn_form_mismatch']) ? absint($_GET['gsfrmn_form_mismatch']) : 0;
    $gsfrmn_source_form_info_missing = !empty($_GET['gsfrmn_source_form_info_missing']) ? absint($_GET['gsfrmn_source_form_info_missing']) : 0;
    // phpcs:enable WordPress.Security.NonceVerification

    $gsfrmn_import_error = '';
    $gsfrmn_import_success = '';
    if ($gsfrmn_form_mismatch) {
        $gsfrmn_import_error = __('The import file is invalid or could not be uploaded.', 'gsheetconnector-forminator');
    } elseif ($gsfrmn_source_form_info_missing) {
        $gsfrmn_import_error = __('The import file is invalid or could not be uploaded.', 'gsheetconnector-forminator');
    } elseif ($gsfrmn_type_mismatch) {
        $gsfrmn_import_error = __('The import file is invalid or could not be uploaded.', 'gsheetconnector-forminator');
    } elseif ($gsfrmn_type_info_missing) {
        $gsfrmn_import_error = __('The import file is invalid or could not be uploaded.', 'gsheetconnector-forminator');
    } elseif ($gsfrmn_mismatch !== '') {
        $gsfrmn_import_error = sprintf(
            /* translators: %s: list of missing field names */
            __('Your fields do not match this form. Missing on the selected form: %s', 'gsheetconnector-forminator'),
            $gsfrmn_mismatch
        );
    } elseif ($gsfrmn_imported !== null) {
        $gsfrmn_import_success = sprintf(
            _n('%d feed imported.', '%d feeds imported.', $gsfrmn_imported, 'gsheetconnector-forminator'),
            $gsfrmn_imported
        );
        if ($gsfrmn_skipped > 0) {
            $gsfrmn_import_success .= ' ' . sprintf(
                _n('%d feed skipped.', '%d feeds skipped.', $gsfrmn_skipped, 'gsheetconnector-forminator'),
                $gsfrmn_skipped
            );
        }
    }
?>

    <div class="feed-error-message gsc-msg gsc-error fw-400 text-dark text-center pt-10 pb-10" role="alert" style="<?php echo '' === $gsfrmn_import_error ? 'display:none' : ''; ?>"><?php echo esc_html($gsfrmn_import_error); ?></div>
    <div class="feed-success-message gsc-msg gsc-success fw-400 text-dark text-center pt-10 pb-10" role="status" style="<?php echo '' === $gsfrmn_import_success ? 'display:none' : ''; ?>"><?php echo esc_html($gsfrmn_import_success); ?></div>
    <div class="formntr-main">
        <div class="heading mt-0"> <?php echo esc_html(__('Sheet Sync Feeds', 'gsheetconnector-forminator')); ?></div>
        <p><?php echo esc_html(__("Create, connect, manage, and monitor how your form submissions are automatically synced to Google Sheets in real time.", 'gsheetconnector-forminator')); ?>
        <div class="formntr-row">
            <div>
                <button class="btn btn-primary formntr-btn mt-20 mr-5" id="add-new-feed">
                    <?php echo esc_html__('+ Add Form Feed', 'gsheetconnector-forminator'); ?>
                </button>
                <button class="btn btn-primary formntr-close-btn mt-20 mr-5" id="close-feed" style="display:none">
                    <?php echo esc_html__('- Close Form Feed', 'gsheetconnector-forminator'); ?>
                </button>
                <button type="button" class="btn formntr-btn mt-20 import-form-feed-table" id="gsfrmn-open-import">
                    <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;overflow: hidden;" version="1.1" viewBox="0 0 1024 1024">
                        <path fill="currentcolor" d="M854.4 661.312a32 32 0 0 1 31.68 27.648l0.32 4.352v128c0 39.168-30.208 71.296-68.544 74.432l-6.144 0.256h-598.4a74.688 74.688 0 0 1-74.368-68.544l-0.256-6.144v-128a32 32 0 0 1 63.68-4.352l0.32 4.352v128c0 5.12 3.456 9.28 8.192 10.432l2.432 0.256h598.4a10.688 10.688 0 0 0 10.368-8.192l0.32-2.496v-128a32 32 0 0 1 32-32zM512 128c17.664 0 32 16.768 32 37.376v434.56l183.744-183.68 3.264-2.88a32 32 0 0 1 41.984 48.128L535.04 699.52l-3.2 2.88a32 32 0 0 1-42.048-2.88L251.776 461.44l-2.88-3.264a32 32 0 0 1 2.88-41.984l3.2-2.88a32 32 0 0 1 42.048 2.88L480 599.296v-433.92C480 144.768 494.336 128 512 128z" />
                    </svg>
                    <?php echo esc_html__('Import', 'gsheetconnector-forminator'); ?>
                </button>
                <!-- Import popup: choose target form + file -->
                <div id="gsfrmn-import-popup" class="frmntr-popup-overlay d-none">
                    <div class="frmntr-popup text-center">
                        <div class="gsc-modal-title"><?php echo esc_html__('Import Feed', 'gsheetconnector-forminator'); ?></div>
                        <p class="gsfrmnp-modal-text mb-15"><?php esc_html_e('Upload a GSheetConnector for Forminator Forms feed file to import.', 'gsheetconnector-forminator'); ?></p>
                        <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <input type="hidden" name="action" value="gsfrmn_import_feed">
                            <?php wp_nonce_field('gsfrmn_import_feed'); ?>
                            <select name="gsfrmn_target_form" class="form-control w-100" required>
                                <option value=""><?php echo esc_html__('Select Form', 'gsheetconnector-forminator'); ?></option>
                                <?php if (!empty($forms)) : foreach ($forms as $gsfrmn_form) : ?>
                                        <option value="<?php echo esc_attr($gsfrmn_form->ID); ?>"><?php echo esc_html($gsfrmn_form->post_title); ?></option>
                                <?php endforeach;
                                endif; ?>
                            </select>
                            <small class="gsc-upload-help text-left">
                                <?php echo esc_html__('Select the form to import this feed into.', 'gsheetconnector-forminator'); ?>
                            </small>
                            <input type="file" id="gsfrmn_import_file" name="gsfrmn_import_file" accept=".json,application/json" class="d-none" required>
                            <label name="gsfrmn_import_file" for="gsfrmn_import_file"
                                class="gsc-upload-box justify-center mt-20" accept=".json,application/json">
                                <span class="gsc-upload-icon">
                                    <svg viewBox="0 0 24 24" fill="none" width="22" height="22">
                                        <path d="M12 16V4" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                                        <path d="M8 8L12 4L16 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                        <path d="M4 16V18C4 19.1046 4.89543 20 6 20H18C19.1046 20 20 19.1046 20 18V16" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                                    </svg>
                                </span>

                                <div class="gsc-upload-text">
                                    <strong><?php echo esc_html__('Upload JSON File', 'gsheetconnector-forminator'); ?></strong>
                                    <span><?php echo esc_html__('Click to select your .json file', 'gsheetconnector-forminator'); ?></span>
                                </div>
                            </label>
                            <div id="gsfrmn-import-msg" class="gsc-msg fw-400 text-dark text-center pt-10 pb-10 mt-15 d-none" role="alert" aria-live="polite"></div>
                            <div class="popup-actions d-flex justify-center gap-10 mt-20">
                                <button type="button" class="btn deactivate-btn gsfrmn-popup-close"><?php echo esc_html__('Cancel', 'gsheetconnector-forminator'); ?></button>
                                <button type="submit" id="gsfrmn-import-submit" class="btn btn-primary text-decoration-none">

                                    <?php echo esc_html__('Import', 'gsheetconnector-forminator'); ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
            <div class="formntr-pro-feed shadow-box mt-50 p-30">
                <div class="heading mt-0"> <?php echo esc_html(__('Create Sheet Sync Feeds', 'gsheetconnector-forminator')); ?></div>
                <p><?php echo esc_html(__("Select a form and give your feed a name to start syncing form submissions with Google Sheets in real time.", 'gsheetconnector-forminator')); ?>
                <div class="add-feed-form">
                    <form method="post">
                        <div class="row">
                            <div class="col-4">
                                <div class="mr-10">
                                    <label
                                        for="feed_name"><?php echo esc_html__('Feed Name', 'gsheetconnector-forminator'); ?></label><br />
                                    <input type="text" id="formntr_feed_name" class="feedName form-control mt-5" name="feed_name" />
                                    <div class="input-msg d-none"><?php echo esc_html__('Please fill out this field', 'gsheetconnector-forminator'); ?></div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="mr-10">
                                    <label
                                        for="gsc-formntr_form_select"><?php echo esc_html__('Select Form', 'gsheetconnector-forminator'); ?></label><br />
                                    <div class="auto-select mt-5 w-100">
                                        <select id="formntr_form_select" name="formntr_formId" class="formntr_formId auto-select-display w-100">
                                            <option value="" class="auto-select-options"><?php echo esc_html__('Select Form', 'gsheetconnector-forminator'); ?>
                                            </option>

                                            <?php
                                            /*  Display fetched Forminator Forms */

                                            if (!empty($forms)) {
                                                foreach ($forms as $formntr_pro_form) { ?>
                                                    <option value="<?php echo esc_attr($formntr_pro_form->ID); ?>">
                                                        <?php echo esc_html($formntr_pro_form->post_title); ?>
                                                    </option>
                                            <?php }
                                            }
                                            ?>
                                        </select>
                                        <div class="input-msg d-none"><?php echo esc_html('Please Select this field', 'gsheetconnector-forminator'); ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4 mt-25">
                                <div class="mr-10">
                                    <input type="hidden" name="formntr-ajax-nonce" id="formntr-ajax-nonce"
                                        value="<?php echo esc_attr(wp_create_nonce('formntr-ajax-nonce')); ?>" />
                                    <input type="button" name="execute-submit-feed-formntr" class="gsc-formntr-sub-btn btn btn-primary"
                                        value="<?php echo esc_html__('Submit', 'gsheetconnector-forminator'); ?>">
                                    <span class="formntr-fetch-load">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <?php
    $feeds_per_page = 10;
    $current_page = isset($_GET['feed_page']) ? max(1, absint($_GET['feed_page'])) : 1;
    $total_feeds = GS_FORMNTR_Feed_Store::count_all();
    $total_pages = (int) ceil($total_feeds / $feeds_per_page);
    $current_page = min($current_page, max(1, $total_pages));
    $feedList = GS_FORMNTR_Feed_Store::get_page($feeds_per_page, ($current_page - 1) * $feeds_per_page);
    if (!empty($feedList)) {
    ?>
        <div class="formntr-forminatorform-feeds-list form-feed-table-common mt-30">
            <table id="gsc-forminatorformformtable" class="full-table">
                <tr class="pt-30">
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Form ID', 'gsheetconnector-forminator'); ?></th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Form Name', 'gsheetconnector-forminator'); ?></th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Feed Name', 'gsheetconnector-forminator'); ?></th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Timestamp', 'gsheetconnector-forminator'); ?></th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Actions', 'gsheetconnector-forminator'); ?></th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Spreadsheet Connected', 'gsheetconnector-forminator'); ?></th>
                    <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Status', 'gsheetconnector-forminator'); ?></th>
                </tr>
                <?php

                foreach ($feedList as $fl) {
                    $form_id = $fl['form_id'];
                    $feed_id = $fl['id'];

                    $feed_name = $fl['feed_name'];
                    $form_name = get_the_title($form_id);
                    $form_url = admin_url('admin.php?page=forminator-cform-wizard&id=' . $form_id);
                    $feed_url = admin_url('admin.php?page=formntr-gsheet-config&tab=google-sheet&form_id=' . $form_id . '&feed_id=' . $feed_id);

                    $get_feed_sheet = is_array($fl['data']) ? $fl['data'] : array();
                    $sheet_id = isset($get_feed_sheet['sheet_id']) ? $get_feed_sheet['sheet_id'] : '';
                    $sheet_name   = isset($get_feed_sheet['sheet_name']) ? $get_feed_sheet['sheet_name'] : '';
                    $tab_id   = isset($get_feed_sheet['tab_id']) ? $get_feed_sheet['tab_id'] : '';
                    $tab_name   = isset($get_feed_sheet['tab_name']) ? $get_feed_sheet['tab_name'] : '';
                    $sheet_connected = trim((string) $sheet_id) !== '' && trim((string) $tab_id) !== '';


                    $get_feed_status = isset($fl['status']) ? (int) $fl['status'] : 1;

                    $formntr_is_disabled = ($get_feed_status === 0);

                    $created_raw = isset($fl['created_at']) ? $fl['created_at'] : '';

                    if ($created_raw !== '' && $created_raw !== '1970-01-01 00:00:00') {
                        $format = get_option('date_format') . ' ' . get_option('time_format');

                        // Format the raw value directly — no timezone conversion
                        $created_display = date($format, strtotime($created_raw)); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date

                        // Get the timezone name label only (does not affect the time shown above)
                        $tz_string = get_option('timezone_string');
                        if ($tz_string) {
                            $tz_label = $tz_string; // e.g. "Asia/Kolkata"
                        } else {
                            // Fallback: some sites use a UTC offset instead of a named timezone
                            $gmt_offset = get_option('gmt_offset');
                            $tz_label = 'UTC' . ($gmt_offset >= 0 ? '+' : '') . $gmt_offset;
                        }

                        $created_display .= ' (' . $tz_label . ')';
                    } else {
                        $created_display = '—';
                    }

                ?>

                    <tr id="feed-<?php echo esc_html($feed_id); ?>" class="<?php echo $formntr_is_disabled ? 'row-disabled' : ''; ?>">
                        <td class="pt-15 pb-15 pl-20 pr-20 text-left">
                            <?php echo esc_html($form_id); ?>
                        </td>
                        <td class="pt-15 pb-15 pl-20 pr-20 text-left">
                            <?php echo esc_html($form_name); ?>
                        </td>
                        <td class="pt-15 pb-15 pl-20 pr-20 text-left">
                            <div class="feed-info">
                                <div class="feed-name-wrapper" data-feed-id=" <?php echo esc_html($feed_id); ?>">
                                    <span class="feed-title feed-name-text"> <?php echo esc_html($feed_name); ?></span>

                                    <a href="#" class="rename-feed-link" data-feed-id="<?php echo esc_html($feed_id); ?>">
                                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                                    </a>

                                    <span class="feed-name-edit-row d-none">
                                        <input
                                            type="text"
                                            class="feed-name-input"
                                            value="<?php echo esc_html($feed_name); ?>"
                                            aria-label="Feed name" data-feed-id=" <?php echo esc_html($feed_id); ?>" />
                                        <button
                                            type="button"
                                            class="feed-name-save-btn"
                                            aria-label="Save feed name" data-feed-id=" <?php echo esc_html($feed_id); ?>">
                                            <span class="dashicons dashicons-yes-alt" aria-hidden="true" data-feed-id=" <?php echo esc_html($feed_id); ?>"></span>
                                        </button>
                                        <button
                                            type="button"
                                            class="feed-name-cancel-btn"
                                            aria-label="Cancel renaming feed" data-feed-id=" <?php echo esc_html($feed_id); ?>">
                                            <span class="dashicons dashicons-no-alt" aria-hidden="true" data-feed-id=" <?php echo esc_html($feed_id); ?>"></span>
                                        </button>
                                        <span class="feed-name-spinner" data-feed-id=" <?php echo esc_html($feed_id); ?>"></span>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td class="pt-15 pb-15 pl-20 pr-20 text-left">
                            <?php echo esc_html($created_display); ?>
                        </td>

                        <!-- ACTIONS -->
                        <td class="pt-15 pb-15 pl-20 pr-20 text-left d-flex align-center actions-col">
                            <a href="<?php echo esc_url($form_url); ?>" target="_blank">
                                <i class="fa-regular fa-eye"></i>
                            </a>

                            <a href="<?php echo esc_html($feed_url); ?>">
                                <i class="fa-regular fa-pen-to-square"></i>
                            </a>
                            <a class="icon export-feed" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=gsfrmn_export_feed&feed_id=' . (int) $feed_id), 'gsfrmn_export_feed')); ?>"
                                hover-tooltip="<?php echo esc_attr__('Export Feed', 'gsheetconnector-forminator'); ?>"
                                aria-label="<?php echo esc_attr__('Export Feed', 'gsheetconnector-forminator'); ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" version="1.1" viewBox="0 0 1024 1024">
                                    <path fill="currentcolor" d="M854.4 661.312a32 32 0 0 1 31.68 27.648l0.32 4.352v128c0 39.168-30.208 71.296-68.544 74.432l-6.144 0.256h-598.4a74.688 74.688 0 0 1-74.368-68.544l-0.256-6.144v-128a32 32 0 0 1 63.68-4.352l0.32 4.352v128c0 5.12 3.456 9.28 8.192 10.432l2.432 0.256h598.4a10.688 10.688 0 0 0 10.368-8.192l0.32-2.496v-128a32 32 0 0 1 32-32z m-322.688-528.64l3.264 2.88 238.08 238.08a32 32 0 0 1-42.048 48.064l-3.2-2.88L544 235.136v441.728c0 20.608-14.336 37.376-32 37.376s-32-16.768-32-37.376V235.776l-183.04 183.04a32 32 0 0 1-41.92 2.88l-3.264-2.88a32 32 0 0 1-2.88-41.984l2.88-3.2 237.952-238.08a32 32 0 0 1 41.984-2.816z" />
                                </svg>
                            </a>

                            <a href="#" data-feed-id="<?php echo esc_html($feed_id); ?>" class="delete formntr-gs-btn formntr-pro-delete-feed-btn">
                                <i class="fa-regular fa-trash-can"></i><span class="loading-sign-delete-feed-<?php echo esc_html($feed_id); ?>" data-feed-id="<?php echo esc_html($feed_id); ?>"></span>
                            </a>

                        </td>

                        <!-- SPREADSHEET CONNECTED -->
                        <td class="pt-15 pb-15 pl-20 pr-20 text-left">
                            <?php
                            if ($sheet_connected) {
                                $connected_sheet = $sheet_name . ' - ' . $tab_name;
                                $connected_sheet_url = 'https://docs.google.com/spreadsheets/d/' . $sheet_id . '/edit?gid=' . $tab_id . '#gid=' . $tab_id;
                            ?>
                                <a href="<?php echo esc_url($connected_sheet_url); ?>"
                                    class="formntr-spreadsheet-link text-decoration-none"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    title="Open Google Spreadsheet"
                                    aria-label="Open Google Spreadsheet">
                                    <?php echo esc_html($connected_sheet); ?>
                                </a>
                            <?php
                            } else {
                                echo esc_html__('Not Connected', 'gsheetconnector-forminator');
                            } ?>
                            <!-- OR, if not connected: -->
                            <!-- <span class="formntr-spreadsheet-not-connected">Not Connected</span> -->
                        </td>

                        <td class="pt-15 pb-15 pl-20 pr-20 text-left status-col">
                            <div class="custom-check">
                                <input
                                    type="checkbox"
                                    class="check-toggle feed-status-toggle"
                                    id="formntr_feed_status_<?php echo esc_attr($feed_id); ?>"
                                    data-feed-id="<?php echo esc_attr($feed_id); ?>"
                                    data-sheet-connected="<?php echo $sheet_connected ? '1' : '0'; ?>"
                                    data-feed-url="<?php echo esc_url($feed_url); ?>"
                                    value="1"
                                    aria-label="<?php esc_attr_e('Enable or disable Google Sheet sync for this feed', 'gsheetconnector-forminator'); ?>"
                                    <?php checked($sheet_connected && (int) $get_feed_status === 1, true); ?>>
                                <label for="formntr_feed_status_<?php echo esc_attr($feed_id); ?>" class="button-toggle"></label>
                                <span class="feed-status-spinner"></span>
                            </div>
                        </td>
                    </tr>

                    <div id="formntr-confirm-delete-popup-<?php echo esc_html($feed_id); ?>" class="frmntr-popup-overlay formntr-pro-delete-feed d-none">
                        <div class="frmntr-popup text-center">
                            <div class="gsc-modal-icon">
                                <svg width="30px" height="30px" viewBox="-0.5 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M18.2202 21.25H5.78015C5.14217 21.2775 4.50834 21.1347 3.94373 20.8364C3.37911 20.5381 2.90402 20.095 2.56714 19.5526C2.23026 19.0101 2.04372 18.3877 2.02667 17.7494C2.00963 17.111 2.1627 16.4797 2.47015 15.92L8.69013 5.10999C9.03495 4.54078 9.52077 4.07013 10.1006 3.74347C10.6804 3.41681 11.3346 3.24518 12.0001 3.24518C12.6656 3.24518 13.3199 3.41681 13.8997 3.74347C14.4795 4.07013 14.9654 4.54078 15.3102 5.10999L21.5302 15.92C21.8376 16.4797 21.9907 17.111 21.9736 17.7494C21.9566 18.3877 21.7701 19.0101 21.4332 19.5526C21.0963 20.095 20.6211 20.5381 20.0565 20.8364C19.4919 21.1347 18.8581 21.2775 18.2202 21.25V21.25Z" stroke="#d97706" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                    <path d="M10.8809 17.15C10.8809 17.0021 10.9102 16.8556 10.9671 16.7191C11.024 16.5825 11.1074 16.4586 11.2125 16.3545C11.3175 16.2504 11.4422 16.1681 11.5792 16.1124C11.7163 16.0567 11.8629 16.0287 12.0109 16.03C12.2291 16.034 12.4413 16.1021 12.621 16.226C12.8006 16.3499 12.9398 16.5241 13.0211 16.7266C13.1023 16.9292 13.122 17.1512 13.0778 17.3649C13.0335 17.5786 12.9272 17.7745 12.7722 17.9282C12.6172 18.0818 12.4203 18.1863 12.2062 18.2287C11.9921 18.2711 11.7703 18.2494 11.5685 18.1663C11.3666 18.0833 11.1938 17.9426 11.0715 17.7618C10.9492 17.5811 10.8829 17.3683 10.8809 17.15ZM11.2409 14.42L11.1009 9.20001C11.0876 9.07453 11.1008 8.94766 11.1398 8.82764C11.1787 8.70761 11.2424 8.5971 11.3268 8.5033C11.4112 8.40949 11.5144 8.33449 11.6296 8.28314C11.7449 8.2318 11.8697 8.20526 11.9959 8.20526C12.1221 8.20526 12.2469 8.2318 12.3621 8.28314C12.4774 8.33449 12.5805 8.40949 12.6649 8.5033C12.7493 8.5971 12.8131 8.70761 12.852 8.82764C12.8909 8.94766 12.9042 9.07453 12.8909 9.20001L12.7609 14.42C12.7609 14.6215 12.6808 14.8149 12.5383 14.9574C12.3957 15.0999 12.2024 15.18 12.0009 15.18C11.7993 15.18 11.606 15.0999 11.4635 14.9574C11.321 14.8149 11.2409 14.6215 11.2409 14.42Z" fill="#d97706"></path>
                                </svg>
                            </div>
                            <div class="gsc-modal-title">
                                <?php echo esc_html__('Delete Feed', 'gsheetconnector-forminator'); ?>
                            </div>
                            <p class="gsc-modal-text">
                                <?php echo esc_html__('Are you sure you want to delete this feed', 'gsheetconnector-forminator'); ?>
                            </p>

                            <div class="popup-actions d-flex justify-center gap-10">
                                <button type="button" class="btn deactivate-btn formntr-delete-popup-cancel" data-feed-id="<?php echo  esc_html($feed_id); ?>" id="formntr-delete-popup-cancel-<?php echo esc_html($feed_id); ?>">
                                    <?php echo esc_html__('Cancel', 'gsheetconnector-forminator'); ?>
                                </button>
                                <button type="button" class="btn btn-primary formntr-delete-popup-confirm" data-feed-id="<?php echo esc_html($feed_id); ?>" id="formntr-delete-popup-confirm-<?php echo esc_html($feed_id); ?>">
                                    <?php echo esc_html__('Delete', 'gsheetconnector-forminator'); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </table>
            <?php if ($total_pages > 1) : ?>
                <nav class="gsfrmn-feed-pagination pt-20" aria-label="<?php esc_attr_e('Feed list pages', 'gsheetconnector-forminator'); ?>">
                    <?php
                    echo wp_kses_post(paginate_links(array(
                        'base'      => str_replace(
                            '999999999',
                            '%#%',
                            add_query_arg(
                                array(
                                    'page'      => 'formntr-gsheet-config',
                                    'tab'       => 'google-sheet',
                                    'feed_page' => 999999999,
                                ),
                                admin_url('admin.php')
                            )
                        ),
                        'format'    => '',
                        'current'   => $current_page,
                        'total'     => $total_pages,
                        'prev_text' => __('&laquo; Previous', 'gsheetconnector-forminator'),
                        'next_text' => __('Next &raquo;', 'gsheetconnector-forminator'),
                        'type'      => 'list',
                    )));
                    ?>
                </nav>
            <?php endif; ?>
        </div>
        <div id="formntr-feed-not-connected-popup" class="frmntr-popup-overlay d-none">
            <div class="frmntr-popup text-center">
                <div class="gsc-modal-title"><?php esc_html_e('Google Sheet Connection Required', 'gsheetconnector-forminator'); ?></div>
                <p class="gsc-modal-text"><?php esc_html_e('Connect this feed to a Google Sheet before changing its status to enabled.', 'gsheetconnector-forminator'); ?></p>
                <div class="popup-actions d-flex justify-center gap-10">
                    <button type="button" class="btn deactivate-btn formntr-feed-not-connected-close"><?php esc_html_e('Close', 'gsheetconnector-forminator'); ?></button>
                    <a id="formntr-connect-feed-link" class="btn btn-primary link-hover-white" href="#"><?php esc_html_e('Connect Feed', 'gsheetconnector-forminator'); ?></a>
                </div>
            </div>
        </div>
    <?php } ?>
<?php
}
?>
<script>
    (function() {
        var openBtn = document.getElementById('gsfrmn-open-import');
        var popup = document.getElementById('gsfrmn-import-popup');
        if (!openBtn || !popup) {
            return;
        }

        var popupMsg = document.getElementById('gsfrmn-import-msg');
        var popupMsgTimer;

        function clearPopupMessage() {
            window.clearTimeout(popupMsgTimer);
            if (!popupMsg) {
                return;
            }
            popupMsg.classList.add('d-none');
            popupMsg.classList.remove('gsc-error', 'gsc-success');
            popupMsg.textContent = '';
        }

        // Show the import result inside the popup; hide it again after 2 seconds.
        function showPopupMessage(text, isSuccess) {
            if (!popupMsg) {
                return;
            }
            clearPopupMessage();
            popupMsg.textContent = text;
            popupMsg.classList.add(isSuccess ? 'gsc-success' : 'gsc-error');
            popupMsg.classList.remove('d-none');
            popupMsgTimer = window.setTimeout(clearPopupMessage, 2000);
        }

        function close() {
            clearPopupMessage();
            popup.classList.add('d-none');
            var f = popup.querySelector('form');
            if (f) {
                f.reset();
            }
        }

        openBtn.addEventListener('click', function() {
            popup.classList.remove('d-none');
        });
        var importFailureMessage = <?php echo wp_json_encode(__('Unable to import feed. Please try again.', 'gsheetconnector-forminator')); ?>;
        var exportFailureMessage = <?php echo wp_json_encode(__('Unable to export feed. Please try again.', 'gsheetconnector-forminator')); ?>;
        var importForm = popup.querySelector('form');
        var importButton = document.getElementById('gsfrmn-import-submit');
        var importLoader = document.getElementById('gsfrmn-import-loader');
        var importMessageTimer;
        var $initialImportMessage = jQuery('.feed-error-message:visible, .feed-success-message:visible').filter(function() {
            return jQuery(this).text().trim() !== '';
        }).first();
        if ($initialImportMessage.length) {
            importMessageTimer = window.setTimeout(function() {
                $initialImportMessage.fadeOut(300, function() {
                    jQuery(this).addClass('d-none').empty();
                });
            }, 6000);
        }

        function showImportMessage($message, text) {
            window.clearTimeout(importMessageTimer);
            jQuery('.feed-error-message, .feed-success-message').stop(true, true).hide().empty();
            $message.text(text).removeClass('d-none').fadeIn(200);
            importMessageTimer = window.setTimeout(function() {
                $message.fadeOut(300, function() {
                    jQuery(this).addClass('d-none').empty();
                });
            }, 6000);
        }

        var importFileInput = importForm ? importForm.querySelector('input[type="file"]') : null;
        var importFileLabel = importForm ? importForm.querySelector('label[for="gsfrmn_import_file"]') : null;
        if (importFileInput && importFileLabel) {
            importFileLabel.addEventListener('click', function(e) {
                e.preventDefault();
                importFileInput.click();
            });
            importFileInput.addEventListener('change', function() {
                var filename = importFileLabel.querySelector('.gsc-upload-text span');
                if (importFileInput.files.length && filename) {
                    filename.textContent = importFileInput.files[0].name;
                }
            });
        }
        if (importForm && importButton) {
            importForm.addEventListener('submit', function(e) {
                e.preventDefault();

                clearPopupMessage();

                importButton.disabled = true;
                if (importLoader) {
                    importLoader.classList.add('loading');
                }

                jQuery.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: new FormData(importForm),
                    processData: false,
                    contentType: false,
                    dataType: 'json'
                }).done(function(response) {
                    if (response && response.success) {
                        showPopupMessage(response.data, true);
                        setTimeout(function() {
                            window.location.reload();
                        }, 2000);
                        return;
                    }

                    var message = response && typeof response.data === 'string' ?
                        response.data :
                        importFailureMessage;
                    showPopupMessage(message, false);
                }).fail(function(xhr) {
                    var response = xhr.responseJSON;
                    var message = response && typeof response.data === 'string' ?
                        response.data :
                        importFailureMessage;
                    showPopupMessage(message, false);
                }).always(function() {
                    importButton.disabled = false;
                    if (importLoader) {
                        importLoader.classList.remove('loading');
                    }
                });
            });
        }
        popup.querySelectorAll('.gsfrmn-popup-close').forEach(function(b) {
            b.addEventListener('click', close);
        });
        popup.addEventListener('click', function(e) {
            if (e.target === popup) {
                close();
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !popup.classList.contains('d-none')) {
                close();
            }
        });

        // remove the import parameters so a refresh doesn't show the message again
        var url = new URL(window.location.href);
        var importParams = ['gsfrmn_imported', 'gsfrmn_skipped', 'gsfrmn_mismatch', 'gsfrmn_type_mismatch', 'gsfrmn_type_info_missing', 'gsfrmn_form_mismatch', 'gsfrmn_source_form_info_missing'];
        var hasImportResult = importParams.some(function(p) {
            return url.searchParams.has(p);
        });
        if (hasImportResult) {
            importParams.forEach(function(p) {
                url.searchParams.delete(p);
            });
            window.history.replaceState({}, '', url.toString());
        }

        document.querySelectorAll('.export-feed').forEach(function(exportLink) {
            exportLink.addEventListener('click', function(e) {
                e.preventDefault();

                var $success = jQuery('.feed-success-message');
                var $error = jQuery('.feed-error-message');
                $success.stop(true, true).hide().text('');
                $error.stop(true, true).hide().text('');

                fetch(exportLink.href, {
                    credentials: 'same-origin'
                }).then(function(response) {
                    if (!response.ok) {
                        throw new Error(exportFailureMessage);
                    }

                    var contentType = response.headers.get('Content-Type') || '';
                    if (!/application\/json/i.test(contentType)) {
                        throw new Error(exportFailureMessage);
                    }

                    var disposition = response.headers.get('Content-Disposition') || '';
                    var filenameMatch = disposition.match(/filename="?([^";]+)"?/i);
                    var filename = filenameMatch ? filenameMatch[1] : 'feed-export.json';
                    return response.blob().then(function(file) {
                        return {
                            file: file,
                            filename: filename
                        };
                    });
                }).then(function(result) {
                    var downloadUrl = window.URL.createObjectURL(result.file);
                    var downloadLink = document.createElement('a');
                    downloadLink.href = downloadUrl;
                    downloadLink.download = result.filename;
                    document.body.appendChild(downloadLink);
                    downloadLink.click();
                    downloadLink.remove();
                    window.setTimeout(function() {
                        window.URL.revokeObjectURL(downloadUrl);
                    }, 1000);
                }).catch(function() {
                    $error.text(exportFailureMessage).fadeIn(200);
                });
            });
        });
    })();
</script>