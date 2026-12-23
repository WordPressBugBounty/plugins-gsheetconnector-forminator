<?php
/* Webhook feed list. */
if (!defined('ABSPATH')) {
    exit();
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$webhooks = array();
foreach (GS_FORMNTR_Webhook::get_all() as $feed) {
    $webhooks[] = array(
        'webhook_id'   => absint($feed['id']),
        'webhook_name' => isset($feed['name']) ? $feed['name'] : '',
        'webhook_url'  => isset($feed['url']) ? trim((string) $feed['url']) : '',
        'form_id'      => absint($feed['form_id']),
        'form_title'   => get_the_title($feed['form_id']),
        'format'       => isset($feed['format']) && 'wordwrap' === $feed['format'] ? 'WordWrap' : 'JSON',
        // A webhook without a URL can never be enabled.
        'is_enabled'   => GS_FORMNTR_Webhook::is_enabled($feed),
    );
}

/* Webhook URLs contain secret tokens, so only the host and generic path words are shown. */
$mask_webhook_url = static function ($url) {
    $parts = wp_parse_url($url);
    if (empty($parts['scheme']) || empty($parts['host'])) {
        return '••••••';
    }

    $segments = array_values(array_filter(explode('/', isset($parts['path']) ? $parts['path'] : ''), 'strlen'));
    $visible  = $parts['scheme'] . '://' . $parts['host'] . '/';

    for ($i = 0; $i < count($segments) - 1; $i++) {
        if (!preg_match('/^[a-z\-]{1,12}$/', $segments[$i])) {
            break;
        }
        $visible .= $segments[$i] . '/';
    }

    return $visible . '••••••';
};

$webhook_count         = count($webhooks);
$webhook_limit_reached = $webhook_count >= GS_FORMNTR_Webhook::FREE_FEED_LIMIT;
$forms                 = (new GS_FORMNTR_Service())->get_form_list();
?>
<div class="gsc-webhooks">
    <div class="gsc-webhook-list" data-nonce="<?php echo esc_attr(wp_create_nonce('gsfrm_webhook_list')); ?>"
        data-deleted="<?php esc_attr_e('Webhook Feed deleted successfully.', 'gsheetconnector-forminator'); ?>"
        data-error="<?php esc_attr_e('Something went wrong. Please try again.', 'gsheetconnector-forminator'); ?>">

        <div class="gsc-webhook-list__header">
            <div>
                <div class="heading mt-0"><?php echo esc_html__('Webhooks Integrations', 'gsheetconnector-forminator'); ?></div>
                <p><?php echo esc_html__('Configure webhook feeds to send your Forminator submissions', 'gsheetconnector-forminator'); ?></p>
            </div>
            <div>
                <button type="button" class="btn btn-primary gsc-webhook-list__add" id="add-new-webhook"
                    data-limit-reached="<?php echo $webhook_limit_reached ? '1' : '0'; ?>">
                    <?php echo esc_html__('+ Add Webhook Feed', 'gsheetconnector-forminator'); ?>
                </button>
                <button type="button" class="btn btn-primary gsc-webhook-list__add" id="close-webhook-feed" style="display:none">
                    <?php echo esc_html__('- Close', 'gsheetconnector-forminator'); ?>
                </button>
            </div>
        </div>

        <div class="gsfrm-webhook-create shadow-box mb-30 p-30" style="display:none">
            <p><?php echo esc_html__('Create a webhook by entering a webhook name and selecting the Forminator form you want to connect.', 'gsheetconnector-forminator'); ?></p>
            <div class="add-feed-form">
                <div class="row">
                    <div class="col-4">
                        <div class="mr-10">
                            <label for="forminator_web_hook"><?php echo esc_html__('Webhook Name', 'gsheetconnector-forminator'); ?></label><br />
                            <input type="text" id="forminator_web_hook" class="webhookname form-control mt-5" name="web_hook" placeholder="<?php esc_attr_e('Enter Webhook Name', 'gsheetconnector-forminator'); ?>" />
                            <div class="input-msg d-none"><?php echo esc_html__('Please fill out this field', 'gsheetconnector-forminator'); ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="mr-10">
                            <label for="gsc_webhook_form_ids"><?php echo esc_html__('Select Form', 'gsheetconnector-forminator'); ?></label><br />
                            <div class="auto-select mt-5 w-100">
                                <select id="gsc_webhook_form_ids" name="gsc_webhook_form_ids" class="gsc_webhook_form_ids">
                                    <option value=""><?php echo esc_html__('Select Forminator Form', 'gsheetconnector-forminator'); ?></option>
                                    <?php foreach ((array) $forms as $form) : ?>
                                        <option value="<?php echo esc_attr($form->ID); ?>"><?php echo esc_html($form->post_title); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="input-msg d-none"><?php echo esc_html__('Please select this field', 'gsheetconnector-forminator'); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-4 mt-25">
                        <div class="mr-10">
                            <input type="button" name="execute-submit-webhook" class="gsc-forminator-webhook-btn btn btn-primary"
                                value="<?php echo esc_attr__('Submit', 'gsheetconnector-forminator'); ?>">
                            <input type="hidden" id="gsfrm-webhook-nonce" value="<?php echo esc_attr(wp_create_nonce('gsfrm_webhook_create')); ?>" />
                            <span class="gsfrm-webhook-create-load">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                        </div>
                    </div>
                </div>
                <div class="webhook-success-message gsc-msg gsc-success fw-400 text-dark text-center pt-10 pb-10 manual-margin" style="display:none"></div>
                <div class="webhook-error-message gsc-msg gsc-error fw-400 text-dark text-center pt-10 pb-10 manual-margin" style="display:none"></div>
            </div>
        </div>

        <div class="gsc-webhook-list__message" role="status" aria-live="polite"></div>

        <div class="gsc-webhook-list__table-wrap">
            <table class="gsc-webhook-list__table">
                <thead>
                    <tr>
                        <th class="gsc-webhook-list__col-name"><?php esc_html_e('Webhook Name', 'gsheetconnector-forminator'); ?></th>
                        <th class="gsc-webhook-list__col-url"><?php esc_html_e('Webhook URL', 'gsheetconnector-forminator'); ?></th>
                        <th class="gsc-webhook-list__col-form"><?php esc_html_e('Forminator Form', 'gsheetconnector-forminator'); ?></th>
                        <th class="gsc-webhook-list__col-format"><?php esc_html_e('Format', 'gsheetconnector-forminator'); ?></th>
                        <th class="gsc-webhook-list__col-status"><?php esc_html_e('Status', 'gsheetconnector-forminator'); ?></th>
                        <th><?php esc_html_e('Actions', 'gsheetconnector-forminator'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($webhooks)) : ?>
                        <tr>
                            <td colspan="6" class="gsc-webhook-list__empty"><?php esc_html_e('No webhooks found.', 'gsheetconnector-forminator'); ?></td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($webhooks as $webhook) :
                        $edit_url = add_query_arg(
                            array(
                                'page'       => 'formntr-gsheet-config',
                                'tab'        => 'general-settings',
                                'sub_tab'    => 'webhook',
                                'webhook_id' => $webhook['webhook_id'],
                            ),
                            admin_url('admin.php')
                        );
                    ?>
                        <tr>
                            <td class="gsc-webhook-list__name">
                                <?php if ('' !== $webhook['webhook_name']) : ?>
                                    <?php echo esc_html($webhook['webhook_name']); ?>
                                <?php else : ?>
                                    <span class="gsc-webhook-list__muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="gsc-webhook-list__url" <?php echo '' !== $webhook['webhook_url'] ? ' data-full-url="' . esc_attr($webhook['webhook_url']) . '"' : ''; ?>>
                                <?php if ('' !== $webhook['webhook_url']) : ?>
                                    <?php echo esc_html($mask_webhook_url($webhook['webhook_url'])); ?>
                                <?php else : ?>
                                    <span class="gsc-webhook-list__muted"><?php esc_html_e('URL not set', 'gsheetconnector-forminator'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($webhook['form_title']); ?></td>
                            <td><span class="gsc-webhook-list__badge"><?php echo esc_html($webhook['format']); ?></span></td>
                            <td>
                                <div class="gsc-webhook-list__status-wrap">
                                    <label class="gsc-webhook-list__switch<?php echo '' === $webhook['webhook_url'] ? ' is-locked' : ''; ?>"
                                        hover-tooltip="<?php echo esc_attr('' === $webhook['webhook_url'] ? __('Set the webhook URL to enable this webhook.', 'gsheetconnector-forminator') : __('Set the webhook URL to enable this webhook.', 'gsheetconnector-forminator')); ?>">
                                        <input type="checkbox" class="gsc-webhook-list__toggle"
                                            data-webhook-id="<?php echo esc_attr($webhook['webhook_id']); ?>"
                                            aria-label="<?php esc_attr_e('Set the webhook URL to enable this webhook.', 'gsheetconnector-forminator'); ?>"
                                            <?php checked($webhook['is_enabled']); ?>
                                            <?php disabled('' === $webhook['webhook_url']); ?>>
                                        <span class="gsc-webhook-list__slider" aria-hidden="true"></span>
                                    </label>
                                </div>
                            </td>
                            <td>
                                <div class="gsc-webhook-list__actions">
                                    <a class="gsc-webhook-list__button gsc-webhook-list__button--edit" href="<?php echo esc_url($edit_url); ?>"
                                        title="<?php esc_attr_e('Edit', 'gsheetconnector-forminator'); ?>"
                                        aria-label="<?php esc_attr_e('Edit', 'gsheetconnector-forminator'); ?>">
                                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                                    </a>
                                    <button type="button" class="gsc-webhook-list__button gsc-webhook-list__button--delete"
                                        data-webhook-id="<?php echo esc_attr($webhook['webhook_id']); ?>"
                                        title="<?php esc_attr_e('Delete', 'gsheetconnector-forminator'); ?>"
                                        aria-label="<?php esc_attr_e('Delete', 'gsheetconnector-forminator'); ?>">
                                        <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                    <span class="gsfrm-loading-webhook"></span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="gsc-webhook-list__count">
            <?php
            /* translators: %d: number of webhooks. */
            echo esc_html(sprintf(_n('%d webhook', '%d webhooks', $webhook_count, 'gsheetconnector-forminator'), $webhook_count));
            ?>
        </div>

        <!-- Free version limit popup: shown when "Add Webhook Feed" is clicked and a webhook already exists -->
        <div class="gsc-webhook-list__limit-popup frmntr-popup-overlay d-none">
            <div class="frmntr-popup text-center" role="dialog" aria-modal="true" aria-labelledby="gsc-webhook-limit-title">
                <div class="gsc-modal-icon">
                    <svg width="30px" height="30px" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="5" y="11" width="14" height="9" rx="2"></rect>
                        <path d="M8 11V8a4 4 0 0 1 8 0v3"></path>
                    </svg>
                </div>
                <div class="gsc-modal-title" id="gsc-webhook-limit-title">
                    <?php echo esc_html__('Unlock multiple webhook feeds', 'gsheetconnector-forminator'); ?>
                </div>
                <p class="gsc-modal-text">
                    <?php echo esc_html__('The free version includes one webhook feed. Upgrade to Pro to connect more forms and send entries to multiple integrations services.', 'gsheetconnector-forminator'); ?>
                </p>
                <div class="popup-actions d-flex justify-center gap-10">
                    <button type="button" class="btn deactivate-btn gsc-webhook-list__limit-close">
                        <?php echo esc_html__('Cancel', 'gsheetconnector-forminator'); ?>
                    </button>
                    <a href="https://www.gsheetconnector.com/forminator-forms-google-sheet-connector-pro" target="_blank" rel="noopener"
                        class="btn btn-primary text-decoration-none link-hover-white">
                        <?php echo esc_html__('Upgrade to Pro', 'gsheetconnector-forminator'); ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Delete confirmation popup -->
        <div class="gsc-webhook-list__popup frmntr-popup-overlay d-none">
            <div class="frmntr-popup text-center" role="dialog" aria-modal="true" aria-labelledby="gsc-webhook-popup-title">
                <div class="gsc-modal-icon">
                    <svg width="30px" height="30px" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v5M14 11v5"></path>
                    </svg>
                </div>
                <div class="gsc-modal-title" id="gsc-webhook-popup-title">
                    <?php echo esc_html__('Delete Webhook Feed', 'gsheetconnector-forminator'); ?>
                </div>
                <p class="gsc-modal-text">
                    <?php echo esc_html__('Are you sure you want to delete this webhook Feed?', 'gsheetconnector-forminator'); ?>
                </p>
                <div class="popup-actions d-flex justify-center gap-10">
                    <button type="button" class="btn deactivate-btn gsc-webhook-list__popup-cancel">
                        <?php echo esc_html__('Cancel', 'gsheetconnector-forminator'); ?>
                    </button>
                    <button type="button" class="btn btn-primary gsc-webhook-list__popup-confirm">
                        <?php echo esc_html__('Delete', 'gsheetconnector-forminator'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>