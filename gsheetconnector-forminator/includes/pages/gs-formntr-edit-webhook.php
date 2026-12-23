<?php
/* Webhook feed editor. Saving and test requests are handled by AJAX in GS_FORMNTR_Webhook. */
defined('ABSPATH') || exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only ID used to display a webhook; no state change.
$webhook_id = isset($_GET['webhook_id']) ? absint(wp_unslash($_GET['webhook_id'])) : 0;
$feed       = $webhook_id ? GS_FORMNTR_Webhook::get($webhook_id) : null;

if (!$feed) {
    echo '<div class="notice notice-error"><p>' . esc_html__('The requested webhook could not be found.', 'gsheetconnector-forminator') . '</p></div>';
    return;
}

$form_id = absint($feed['form_id']);
if (!GS_FORMNTR_Webhook::get_form_field_choices($form_id)) {
    echo '<div class="notice notice-error"><p>' . esc_html__('The form for this webhook could not be loaded.', 'gsheetconnector-forminator') . '</p></div>';
    return;
}

$format     = isset($feed['format']) && 'wordwrap' === $feed['format'] ? 'wordwrap' : 'json';
$is_enabled = GS_FORMNTR_Webhook::is_enabled($feed);

/* Forms for the dropdown. The webhook's own form is listed even if it is a draft. */
$form_titles = array();
$forms_data  = array();
foreach ((new GS_FORMNTR_Service())->get_form_list() as $form_item) {
    $form_titles[$form_item->ID] = $form_item->post_title;
    $forms_data[$form_item->ID]  = GS_FORMNTR_Webhook::get_mapping_data($form_item->ID);
}
if (!isset($form_titles[$form_id])) {
    $form_titles[$form_id] = get_the_title($form_id);
}
$forms_data[$form_id] = GS_FORMNTR_Webhook::get_mapping_data($form_id);

/* The webhook's own form shows its saved mapping. */
if (!empty($feed['field_mapping']) && is_array($feed['field_mapping'])) {
    $offered_ids = array_column($forms_data[$form_id]['fields'], 'id');
    $forms_data[$form_id]['mapping'] = array_values(
        array_filter(
            $feed['field_mapping'],
            static function ($row) use ($offered_ids) {
                return isset($row['field_id']) && in_array((string) $row['field_id'], $offered_ids, true);
            }
        )
    );
}

$available_fields = $forms_data[$form_id]['fields'];
$mapping_rows     = $forms_data[$form_id]['mapping'];

$back_url = add_query_arg(array('page' => 'formntr-gsheet-config', 'tab' => 'general-settings', 'sub_tab' => 'webhook'), admin_url('admin.php'));

/* Prints one field mapping row; also used for the "Add Field" template. */
$render_mapping_row = static function ($index, $selected_field_id, $selected_key) use ($available_fields) {
    $name = 'field_mapping[' . $index . ']';
?>
    <tr class="gsc-webhook-editor__mapping-row">
        <td>
            <select class="gsc-webhook-editor__field-select" disabled="disabled" aria-label="<?php esc_attr_e('Form Field', 'gsheetconnector-forminator'); ?>">
                <option value=""><?php echo esc_html__('Select a field', 'gsheetconnector-forminator'); ?></option>
                <?php foreach ($available_fields as $field) : ?>
                    <option value="<?php echo esc_attr($field['id']); ?>" <?php selected($field['id'], $selected_field_id); ?>>
                        <?php echo esc_html($field['label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="<?php echo esc_attr($name); ?>[field_id]" value="<?php echo esc_attr($selected_field_id); ?>">
        </td>
        <td class="gsc-webhook-editor__arrow" aria-hidden="true">→</td>
        <td>
            <input type="text" name="<?php echo esc_attr($name); ?>[key]" value="<?php echo esc_attr($selected_key); ?>" class="gsc-webhook-editor__key" readonly="readonly"
                aria-label="<?php esc_attr_e('Webhook Key', 'gsheetconnector-forminator'); ?>">
        </td>
    </tr>
<?php
};
?>
<div class="gsc-webhook-editor">
    <form method="post" class="gsc-webhook-editor__card"
        data-error="<?php esc_attr_e('Something went wrong. Please try again.', 'gsheetconnector-forminator'); ?>">
        <input type="hidden" name="gsc_webhook_nonce" value="<?php echo esc_attr(wp_create_nonce('gsfrm_edit_webhook_' . $webhook_id)); ?>">
        <input type="hidden" name="webhook_id" value="<?php echo esc_attr($webhook_id); ?>">

        <div class="gsc-webhook-editor__heading">
            <a class="gsc-webhook-editor__back" href="<?php echo esc_url($back_url); ?>"><svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true" focusable="false">
                    <path d="M8 1.5 3.5 6 8 10.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg><?php echo esc_html__('Back to List', 'gsheetconnector-forminator'); ?></a>
            <div class="mb-10 d-flex flex-wrap justify-between align-center w-100">
                <div>
                    <div class="heading mt-0 mb-0"><?php echo esc_html__('Edit Webhook Feed', 'gsheetconnector-forminator'); ?></div>
                    <p><?php echo esc_html__('Choose a form and set where its entries are sent.', 'gsheetconnector-forminator'); ?></p>
                </div>
                <div>
                    <a href="https://www.gsheetconnector.com/docs/general/gsheetconnector-webhooks" target="_blank" rel="noopener" class="btn import-form-feed-table d-flex align-center gap-5"><svg viewBox="0 0 24 24" fill="none" width="18" height="18"
                            stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <path d="M14 2v6h6M8 13h8M8 17h8" />
                        </svg><?php echo esc_html__('Documentation', 'gsheetconnector-forminator'); ?></a>
                </div>
            </div>
        </div>

        <div class="gsc-webhook-editor__columns">
            <div class="gsc-webhook-editor__main">

                <label class="gsc-webhook-editor__enable" data-locked-title="<?php echo esc_attr__('Enter the webhook name and URL to enable this webhook.', 'gsheetconnector-forminator'); ?>">
                    <span class="gsc-webhook-editor__enable-text">
                        <span class="systemifo fw-600 text-dark"><?php echo esc_html__('Enable Webhook Feed', 'gsheetconnector-forminator'); ?></span>
                        <small><?php echo esc_html__('Turn on to send form data to the webhook URL.', 'gsheetconnector-forminator'); ?></small>
                    </span>
                    <input type="checkbox" name="enabled" value="1" <?php checked($is_enabled); ?>>
                    <span class="gsc-webhook-editor__switch" aria-hidden="true"></span>
                </label>

                <div class="gsc-webhook-editor__field">
                    <label for="gsc-webhook-name"><?php echo esc_html__('Webhook Name', 'gsheetconnector-forminator'); ?></label>
                    <input type="text" id="gsc-webhook-name" name="feed_name" placeholder="<?php esc_attr_e('Enter webhook name', 'gsheetconnector-forminator'); ?>" value="<?php echo esc_attr($feed['name']); ?>" required>
                    <div class="input-msg d-none"><?php echo esc_html__('Please fill out this field', 'gsheetconnector-forminator'); ?></div>
                </div>

                <div class="gsc-webhook-editor__field">
                    <div class="gsc-url-label">
                        <label for="gsc-webhook-url"><?php echo esc_html__('Webhook URL', 'gsheetconnector-forminator'); ?></label>
                    </div>
                    <input type="url" id="gsc-webhook-url" name="webhook_url" placeholder="https://example.com/webhook" value="<?php echo esc_attr($feed['url']); ?>">
                    <div class="input-msg d-none"><?php echo esc_html__('Please fill out this field', 'gsheetconnector-forminator'); ?></div>
                </div>

                <div class="gsc-webhook-editor__method">
                    <span class="gsc-webhook-editor__method-label"><?php echo esc_html__('Method', 'gsheetconnector-forminator'); ?></span>
                    <span class="gsc-webhook-editor__method-value">POST</span>
                </div>

                <div class="gsc-webhook-editor__field">
                    <label for="gsc-webhook-form"><?php echo esc_html__('Select Forminator Form', 'gsheetconnector-forminator'); ?></label>
                    <select id="gsc-webhook-form" name="form_id" data-forms="<?php echo esc_attr(wp_json_encode($forms_data)); ?>">
                        <?php foreach ($form_titles as $option_id => $option_title) : ?>
                            <option value="<?php echo esc_attr($option_id); ?>" <?php selected((int) $option_id, $form_id); ?>>
                                <?php echo esc_html($option_title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="gsc-webhook-editor__mapping">
                    <h3><?php echo esc_html__('Form Field Mapping', 'gsheetconnector-forminator'); ?><span class="pro-ver">PRO</span></h3>
                    <p><?php echo esc_html__('Match each form field with the key your webhook expects.', 'gsheetconnector-forminator'); ?></p>
                    <div class="gsc-webhook-editor__table-box">
                        <table>
                            <thead>
                                <tr>
                                    <th><?php echo esc_html__('Form Field', 'gsheetconnector-forminator'); ?></th>
                                    <th aria-label="<?php esc_attr_e('Maps to', 'gsheetconnector-forminator'); ?>"></th>
                                    <th><?php echo esc_html__('Webhook Key', 'gsheetconnector-forminator'); ?></th>
                                </tr>
                            </thead>
                            <tbody class="gsc-webhook-editor__mapping-rows" data-next-index="<?php echo esc_attr(count($mapping_rows)); ?>">
                                <?php
                                foreach ($mapping_rows as $index => $row) {
                                    $render_mapping_row(
                                        $index,
                                        isset($row['field_id']) ? (string) $row['field_id'] : '',
                                        isset($row['key']) ? (string) $row['key'] : ''
                                    );
                                }
                                ?>
                            </tbody>
                        </table>
                        <div class="gsc-webhook-editor__table-footer">
                            <button type="button" class="gsc-webhook-editor__add">+ Add Field</button><span class="pro-ver">PRO</span>
                        </div>
                    </div>
                    <template id="gsc-webhook-editor__row-template">
                        <?php $render_mapping_row('__index__', '', ''); ?>
                    </template>
                </div>

                <fieldset class="gsc-webhook-editor__format">
                    <legend><?php echo esc_html__('Format', 'gsheetconnector-forminator'); ?></legend>
                    <label><input type="radio" name="format" value="json" <?php checked($format, 'json'); ?>> <?php echo esc_html__('JSON', 'gsheetconnector-forminator'); ?></label>
                    <label><input type="radio" name="format" value="wordwrap" <?php checked($format, 'wordwrap'); ?>> <?php echo esc_html__('WordWrap', 'gsheetconnector-forminator'); ?></label>
                </fieldset>

            </div>

            <aside class="gsc-webhook-editor__notes">
                <h3><?php echo esc_html__('Webhook Notes', 'gsheetconnector-forminator'); ?></h3>
                <ul>
                    <li><?php echo esc_html__('Send Forminator form data to external services with webhooks.', 'gsheetconnector-forminator'); ?></li>
                    <li><?php echo esc_html__('Keep your webhook URL private.', 'gsheetconnector-forminator'); ?></li>
                    <li><?php esc_html_e('The webhook URL must start with https://', 'gsheetconnector-forminator'); ?></li>
                    <li><?php echo esc_html__('Select a form before mapping its fields.', 'gsheetconnector-forminator'); ?></li>
                    <li><?php echo esc_html__('Each webhook key should be unique.', 'gsheetconnector-forminator'); ?></li>
                    <li><?php esc_html_e('Turn on Enable Webhook, or entries will not be sent. Make sure the Webhook URL is not blank, otherwise you can not turn it on.', 'gsheetconnector-forminator'); ?></li>
                    <li>
                        <strong><?php esc_html_e('JSON:', 'gsheetconnector-forminator'); ?></strong>
                        <?php esc_html_e('Sends the entry as structured data in JSON format. Use it for automation tools and CRM platforms. Do not use WordWrap with these, because the data will be sent blank.', 'gsheetconnector-forminator'); ?>
                    </li>
                    <li>
                        <strong><?php esc_html_e('WordWrap:', 'gsheetconnector-forminator'); ?></strong>
                        <?php esc_html_e('Breaks long text into shorter lines, so it is easier to read. Use it for text messages in messaging platforms.', 'gsheetconnector-forminator'); ?>
                    </li>
                    <li>
                        <strong><?php esc_html_e('To Test:', 'gsheetconnector-forminator'); ?></strong>
                        <?php
                        printf(
                            /* translators: %s: link to webhook.site */
                            esc_html__('Paste a URL from %s, then submit the form.', 'gsheetconnector-forminator'),
                            '<a href="' . esc_url('https://webhook.site/') . '" target="_blank" rel="noopener noreferrer">webhook.site</a>'
                        );
                        ?>
                    </li>
                </ul>
            </aside>
        </div>

        <div class="gsc-webhook-editor__actions">
            <div class="gsfrm-webhook-editor-load mt-10"></div>
            <button type="button" class="gsc-webhook-editor__button gsc-webhook-editor__test"
                data-busy-label="<?php esc_attr_e('Sending...', 'gsheetconnector-forminator'); ?>">
                <?php echo esc_html__('Send Test Data', 'gsheetconnector-forminator'); ?>
            </button>
            <button type="button" class="gsc-webhook-editor__button gs-edit-webhook"
                data-busy-label="<?php esc_attr_e('Saving...', 'gsheetconnector-forminator'); ?>">
                <?php echo esc_html__('Save Settings', 'gsheetconnector-forminator'); ?>
            </button>
        </div>
        <div class="gsc-webhook-editor__ajax-message gsc-msg fw-400 text-dark text-center pt-10 pb-10 manual-margin" role="status" aria-live="polite"></div>

    </form>
</div>