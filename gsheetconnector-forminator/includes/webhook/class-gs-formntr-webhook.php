<?php
/**
 * Webhook feeds: storage, AJAX handlers (create, edit, test, enable / disable, delete)
 * and sending the Forminator submission to the webhook URL.
 *
 * Webhook feeds are kept in one option. The free version allows one webhook feed.
 *
 * @since 2.0.3
 */

defined('ABSPATH') || exit;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonces are verified in the request guard methods below.

class GS_FORMNTR_Webhook
{
    /* The free version allows this many webhook feeds; more need the Pro version. */
    const FREE_FEED_LIMIT = 1;

    /* Same option names as the Pro plugin, so webhook feeds carry over when upgrading. */
    const OPTION         = 'gsfrmnp_webhooks';
    const NEXT_ID_OPTION = 'gsfrmnp_webhook_next_id';

    private static $instance = null;

    /* Form submissions already sent during this request (the submit filter can run twice). */
    private $sent = array();

    public static function instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        add_action('wp_ajax_gsfrm_save_webhook', array($this, 'save_webhook'));
        add_action('wp_ajax_gsfrm_update_webhook', array($this, 'update_webhook'));
        add_action('wp_ajax_gsfrm_test_webhook', array($this, 'test_webhook'));
        add_action('wp_ajax_gsfrm_toggle_webhook', array($this, 'toggle_webhook'));
        add_action('wp_ajax_gsfrm_delete_webhook', array($this, 'delete_webhook'));

        /* After the Google Sheets sender (priority 100); the data is returned unchanged. */
        add_filter('forminator_custom_form_submit_field_data', array($this, 'send_submission'), 110, 2);
    }

    /* --------------------------------------------------------------------- */
    /*  Storage                                                               */
    /* --------------------------------------------------------------------- */

    public static function get_all()
    {
        $feeds = get_option(self::OPTION, array());
        return is_array($feeds) ? $feeds : array();
    }

    public static function get($id)
    {
        $feeds = self::get_all();
        return isset($feeds[$id]) && is_array($feeds[$id]) ? $feeds[$id] : null;
    }

    private static function save($feed)
    {
        $feeds = self::get_all();
        $feeds[$feed['id']] = $feed;
        update_option(self::OPTION, $feeds, false);
    }

    public static function is_enabled($feed)
    {
        return '' !== trim((string) $feed['url']) && !empty($feed['enabled']);
    }

    /* --------------------------------------------------------------------- */
    /*  Form fields                                                           */
    /* --------------------------------------------------------------------- */

    private static function get_form($form_id)
    {
        if (!class_exists('Forminator_API') || !$form_id) {
            return null;
        }
        $form = Forminator_API::get_form($form_id);
        return (empty($form) || is_wp_error($form) || empty($form->fields)) ? null : $form;
    }

    /**
     * Every mappable input of a form: id => label. Composite fields (name, address, time)
     * are offered one input at a time, with the id "field-slug.input".
     */
    public static function get_form_field_choices($form_id)
    {
        $form = self::get_form($form_id);
        $out  = array();
        if (!$form) {
            return $out;
        }

        $skip = array('html', 'section', 'page-break', 'captcha', 'password', 'stripe', 'paypal', 'submit', 'gdprcheckbox');
        $subs = array(
            'address' => array(
                'street_address' => __('Street Address', 'gsheetconnector-forminator'),
                'address_line'   => __('Address Line', 'gsheetconnector-forminator'),
                'city'           => __('City', 'gsheetconnector-forminator'),
                'state'          => __('State', 'gsheetconnector-forminator'),
                'zip'            => __('ZIP / Postal Code', 'gsheetconnector-forminator'),
                'country'        => __('Country', 'gsheetconnector-forminator'),
            ),
            'name'    => array(
                'prefix'      => __('Prefix', 'gsheetconnector-forminator'),
                'first-name'  => __('First Name', 'gsheetconnector-forminator'),
                'middle-name' => __('Middle Name', 'gsheetconnector-forminator'),
                'last-name'   => __('Last Name', 'gsheetconnector-forminator'),
            ),
        );

        foreach ($form->fields as $field) {
            $raw  = isset($field->raw) ? $field->raw : array();
            $type = isset($raw['type']) ? $raw['type'] : '';
            $slug = isset($field->slug) ? (string) $field->slug : '';

            if ('' === $slug || in_array($type, $skip, true)) {
                continue;
            }

            $label = !empty($raw['field_label']) ? $raw['field_label'] : $slug;
            $multi = 'address' === $type || ('name' === $type && !empty($raw['multiple_name']));

            if ($multi) {
                foreach ($subs[$type] as $sub => $sub_label) {
                    $out[$slug . '.' . $sub] = $label . ' (' . $sub_label . ')';
                }
            } else {
                $out[$slug] = $label;
            }
        }

        return $out;
    }

    /** Default mapping: every field keyed by its label as snake_case. */
    public static function get_default_mapping($form_id)
    {
        $mapping = array();
        $keys    = array();

        foreach (self::get_form_field_choices($form_id) as $id => $label) {
            $key = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $label), '_'));
            if ('' === $key) {
                continue;
            }
            $base = $key;
            $n    = 1;
            while (isset($keys[$key])) {
                $key = $base . '_' . str_replace(array('.', '-'), '_', $id) . ($n > 1 ? '_' . $n : '');
                $n++;
            }
            $keys[$key] = true;
            $mapping[]  = array('field_id' => $id, 'key' => $key);
        }

        return $mapping;
    }

    /** Field list and default mapping of a form, as the editor needs them. */
    public static function get_mapping_data($form_id)
    {
        $fields = array();
        foreach (self::get_form_field_choices($form_id) as $id => $label) {
            $fields[] = array('id' => $id, 'label' => $label, 'group' => '');
        }
        return array('fields' => $fields, 'mapping' => self::get_default_mapping($form_id));
    }

    /* --------------------------------------------------------------------- */
    /*  Request guards                                                        */
    /* --------------------------------------------------------------------- */

    private function check_permission()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to manage webhooks.', 'gsheetconnector-forminator')));
        }
    }

    private function post_text($key)
    {
        return isset($_POST[$key]) && is_scalar($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    }

    /** Verifies a list request and returns the webhook feed it targets. */
    private function get_listed_webhook()
    {
        check_ajax_referer('gsfrm_webhook_list', 'security');
        $this->check_permission();

        $feed = self::get(absint($this->post_text('webhook_id')));
        if (!$feed) {
            wp_send_json_error(array('message' => __('Webhook feed not found.', 'gsheetconnector-forminator')));
        }
        return $feed;
    }

    /** Verifies an editor request and validates the submitted settings. */
    private function get_editor_data()
    {
        $webhook_id = absint($this->post_text('webhook_id'));
        if (!$webhook_id) {
            wp_send_json_error(array('message' => __('Invalid webhook ID.', 'gsheetconnector-forminator')));
        }

        check_ajax_referer('gsfrm_edit_webhook_' . $webhook_id, 'security');
        $this->check_permission();

        $feed = self::get($webhook_id);
        if (!$feed) {
            wp_send_json_error(array('message' => __('Webhook feed not found.', 'gsheetconnector-forminator')));
        }

        $form_id = absint($this->post_text('form_id'));
        $form_id = $form_id ? $form_id : (int) $feed['form_id'];
        if (!self::get_form($form_id)) {
            wp_send_json_error(array('message' => __('The selected form could not be loaded.', 'gsheetconnector-forminator')));
        }

        $available = self::get_form_field_choices($form_id);

        $name   = $this->post_text('feed_name');
        $url    = isset($_POST['webhook_url']) && is_scalar($_POST['webhook_url']) ? esc_url_raw(wp_unslash($_POST['webhook_url'])) : '';
        $format = sanitize_key($this->post_text('format'));
        $enabled = '1' === $this->post_text('enabled');
        $raw_mapping = isset($_POST['field_mapping']) && is_array($_POST['field_mapping'])
            ? wp_unslash($_POST['field_mapping']) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is sanitized below.
            : array();

        if ('' === $name || '' === $url) {
            wp_send_json_error(array('message' => __('Webhook Feed name and URL are required.', 'gsheetconnector-forminator')));
        }
        if ('https' !== wp_parse_url($url, PHP_URL_SCHEME) || !wp_http_validate_url($url)) {
            wp_send_json_error(array('message' => __('Enter a valid public HTTPS URL.', 'gsheetconnector-forminator')));
        }
        if (!in_array($format, array('json', 'wordwrap'), true)) {
            wp_send_json_error(array('message' => __('Choose a supported webhook format.', 'gsheetconnector-forminator')));
        }

        $mapping = array();
        $keys    = array();
        $fields  = array();
        foreach ($raw_mapping as $row) {
            if (!is_array($row)) {
                wp_send_json_error(array('message' => __('Invalid field mapping data.', 'gsheetconnector-forminator')));
            }
            $field_id = isset($row['field_id']) && is_scalar($row['field_id']) ? sanitize_text_field((string) $row['field_id']) : '';
            $key      = isset($row['key']) && is_scalar($row['key']) ? sanitize_text_field((string) $row['key']) : '';

            if ('' === $field_id && '' === $key) {
                continue;
            }
            if (!isset($available[$field_id]) || '' === $key) {
                wp_send_json_error(array('message' => __('Choose a form field and enter a webhook key for each mapping.', 'gsheetconnector-forminator')));
            }
            if (isset($keys[strtolower($key)])) {
                wp_send_json_error(array('message' => __('Each webhook key must be unique.', 'gsheetconnector-forminator')));
            }
            if (isset($fields[$field_id])) {
                wp_send_json_error(array('message' => __('Each form field can only be mapped once.', 'gsheetconnector-forminator')));
            }
            $keys[strtolower($key)] = true;
            $fields[$field_id]      = true;
            $mapping[]              = array('field_id' => $field_id, 'key' => $key);
        }
        if (empty($mapping)) {
            wp_send_json_error(array('message' => __('Add at least one form field mapping.', 'gsheetconnector-forminator')));
        }

        $feed = array_merge($feed, array(
            'name'    => $name,
            'url'     => $url,
            'format'  => $format,
            'enabled' => $enabled ? 1 : 0,
            'form_id' => $form_id,
            'field_mapping' => $mapping,
        ));

        return array('feed' => $feed, 'fields' => $available);
    }

    /* --------------------------------------------------------------------- */
    /*  AJAX handlers                                                         */
    /* --------------------------------------------------------------------- */

    public function save_webhook()
    {
        check_ajax_referer('gsfrm_webhook_create', 'security');
        $this->check_permission();

        $name    = $this->post_text('webhook_name');
        $form_id = absint($this->post_text('form_id'));

        if ('' === $name || !$form_id) {
            wp_send_json_error(__('Please enter a Webhook name and select a Forminator form.', 'gsheetconnector-forminator'));
        }
        if (!self::get_form($form_id)) {
            wp_send_json_error(__('The selected form does not exist.', 'gsheetconnector-forminator'));
        }

        /* Enforced here too, so the limit cannot be bypassed by calling the AJAX action directly. */
        $feeds = self::get_all();
        if (count($feeds) >= self::FREE_FEED_LIMIT) {
            wp_send_json_error(__('The free version supports only one webhook feed. Upgrade to the Pro version to create multiple webhook feeds.', 'gsheetconnector-forminator'));
        }

        $id = max(1, absint(get_option(self::NEXT_ID_OPTION, 1)), $feeds ? max(array_map('intval', array_keys($feeds))) + 1 : 1);

        self::save(array(
            'id'      => $id,
            'name'    => $name,
            'form_id' => $form_id,
            'url'     => '',
            'format'  => 'json',
            'enabled' => 0,
            'field_mapping' => self::get_default_mapping($form_id),
            'created' => time(),
        ));
        update_option(self::NEXT_ID_OPTION, $id + 1, false);

        wp_send_json_success(array(
            'webhook_id' => $id,
            'message'    => __('Webhook feed saved successfully.', 'gsheetconnector-forminator'),
        ));
    }

    public function update_webhook()
    {
        $data = $this->get_editor_data();
        self::save($data['feed']);
        wp_send_json_success(array('message' => __('Webhook Feed updated successfully.', 'gsheetconnector-forminator')));
    }

    public function test_webhook()
    {
        $data = $this->get_editor_data();
        $feed = $data['feed'];

        if (empty($feed['enabled'])) {
            wp_send_json_error(array('message' => __('Turn on Enable Webhook Feed to send test data.', 'gsheetconnector-forminator')));
        }

        $payload = array();
        foreach ($feed['field_mapping'] as $row) {
            $key = array_key_exists($row['key'], $payload) ? $row['key'] . '_' . $row['field_id'] : $row['key'];
            /* translators: %s: form field label. */
            $payload[$key] = sprintf(__('Sample value for %s', 'gsheetconnector-forminator'), $data['fields'][$row['field_id']]);
        }

        $result = $this->send_webhook($feed['url'], $feed['format'], $payload, get_the_title($feed['form_id']));
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Test data sent successfully.', 'gsheetconnector-forminator')));
    }

    public function toggle_webhook()
    {
        $feed = $this->get_listed_webhook();

        $feed['enabled'] = '1' === $this->post_text('enabled') ? 1 : 0;
        if ($feed['enabled'] && '' === trim((string) $feed['url'])) {
            wp_send_json_error(array('message' => __('Set the webhook URL before enabling this webhook.', 'gsheetconnector-forminator')));
        }

        self::save($feed);
        wp_send_json_success();
    }

    public function delete_webhook()
    {
        $feed  = $this->get_listed_webhook();
        $feeds = self::get_all();
        unset($feeds[$feed['id']]);
        update_option(self::OPTION, $feeds, false);
        wp_send_json_success();
    }

    /* --------------------------------------------------------------------- */
    /*  Sending                                                               */
    /* --------------------------------------------------------------------- */

    /**
     * Forminator submit filter: sends the submission to every enabled webhook of the form.
     * The field data is returned unchanged.
     */
    public function send_submission($field_data_array, $form_id)
    {
        // The Pro plugin sends the same webhook feeds itself; stay idle so a submission is never sent twice.
        if (class_exists('GSFRMNP_Webhook', false)) {
            return $field_data_array;
        }

        try {
            $form_id = (int) $form_id;
            $guard   = $form_id . ':' . md5(wp_json_encode($field_data_array));
            if (isset($this->sent[$guard])) {
                return $field_data_array;
            }

            foreach (self::get_all() as $feed) {
                if ((int) $feed['form_id'] !== $form_id || !self::is_enabled($feed)) {
                    continue;
                }

                $this->sent[$guard] = true;
                $mapping = !empty($feed['field_mapping']) ? $feed['field_mapping'] : self::get_default_mapping($form_id);
                $payload = $this->build_payload($mapping, (array) $field_data_array);

                $result = $this->send_webhook($feed['url'], $feed['format'], $payload, get_the_title($form_id));
                if (is_wp_error($result) && class_exists('GS_FORMNTR_Free_Utility')) {
                    GS_FORMNTR_Free_Utility::frmgs_debug_log('Webhook failed: ' . $result->get_error_message());
                }
            }
        } catch (Exception $e) {
            if (class_exists('GS_FORMNTR_Free_Utility')) {
                GS_FORMNTR_Free_Utility::frmgs_debug_log($e->getMessage());
            }
        }

        return $field_data_array;
    }

    private function build_payload($mapping, $field_data_array)
    {
        $by_slug = array();
        foreach ($field_data_array as $item) {
            if (isset($item['name'])) {
                $by_slug[$item['name']] = $item;
            }
        }

        $payload = array();
        foreach ($mapping as $row) {
            $parts = explode('.', $row['field_id'], 2);
            $slug  = $parts[0];
            $sub   = isset($parts[1]) ? $parts[1] : '';

            if (!isset($by_slug[$slug])) {
                continue;
            }

            /* A key that is already used gets the field ID added. */
            $key = array_key_exists($row['key'], $payload) ? $row['key'] . '_' . $row['field_id'] : $row['key'];
            $payload[$key] = $this->resolve_value($by_slug[$slug], $sub);
        }

        return $payload;
    }

    /** Readable value of a submitted field: choice labels instead of values, composite inputs one by one. */
    private function resolve_value($item, $sub = '')
    {
        $value = isset($item['value']) ? $item['value'] : '';
        $type  = isset($item['field_type']) ? $item['field_type'] : '';
        $opts  = isset($item['field_array']['options']) && is_array($item['field_array']['options']) ? $item['field_array']['options'] : array();

        if ('' !== $sub) {
            return is_array($value) && isset($value[$sub]) && is_scalar($value[$sub]) ? (string) $value[$sub] : '';
        }

        $label_of = static function ($v) use ($opts) {
            foreach ($opts as $option) {
                if (isset($option['value'], $option['label']) && (string) $option['value'] === (string) $v) {
                    return $option['label'];
                }
            }
            return $v;
        };

        if (in_array($type, array('select', 'radio', 'checkbox'), true)) {
            return implode(', ', array_map($label_of, (array) $value));
        }

        if (!is_array($value)) {
            return $value;
        }

        if ('upload' === $type) {
            $file = isset($value['file']) ? $value['file'] : array();
            $urls = isset($file['file_url']) ? $file['file_url'] : (isset($file['name']) ? $file['name'] : '');
            return is_array($urls) ? implode(', ', $urls) : $urls;
        }
        if ('time' === $type) {
            $time = (isset($value['hours']) ? $value['hours'] : '') . ':' . (isset($value['minutes']) ? $value['minutes'] : '');
            return isset($value['ampm']) ? $time . ' ' . $value['ampm'] : $time;
        }
        if (isset($value['formatting_result'])) {
            return $value['formatting_result'];
        }

        $flat = array();
        array_walk_recursive($value, static function ($v) use (&$flat) {
            if (is_scalar($v) && '' !== (string) $v) {
                $flat[] = (string) $v;
            }
        });
        return implode(', ', $flat);
    }

    /**
     * Sends the data to a webhook. Used for submissions and for "Send Test Data".
     *
     * @return true|WP_Error
     */
    public function send_webhook($url, $format, $body, $form_title = '')
    {
        // Slack incoming webhooks only accept a "text" message, whichever format is selected.
        if (0 === strpos($url, 'https://hooks.slack.com/services/')) {
            $text   = 'New submission: ' . $form_title . "\n" . $this->build_wordwrap_body($body);
            $body   = array('text' => str_replace(array('&', '<', '>'), array('&amp;', '&lt;', '&gt;'), $text));
            $format = 'json';
        }

        $is_wordwrap = 'wordwrap' === $format;

        $response = wp_safe_remote_post(
            $url,
            array(
                'headers' => array('Content-Type' => $is_wordwrap ? 'text/plain; charset=utf-8' : 'application/json; charset=utf-8'),
                'body'    => $is_wordwrap ? $this->build_wordwrap_body($body) : wp_json_encode($body),
                'timeout' => 15,
            )
        );

        if (is_wp_error($response)) {
            return $response;
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        if ($code < 200 || $code >= 300) {
            /* translators: %d: HTTP status code. */
            return new WP_Error('webhook_http_error', sprintf(__('The webhook URL returned HTTP status %d.', 'gsheetconnector-forminator'), $code));
        }

        return true;
    }

    private function build_wordwrap_body($body)
    {
        $lines = array();
        foreach ($body as $key => $value) {
            if (is_array($value) || is_object($value)) {
                $value = wp_json_encode($value);
            }
            $lines[] = $key . ': ' . (string) $value;
        }
        return implode("\n", $lines);
    }
}
