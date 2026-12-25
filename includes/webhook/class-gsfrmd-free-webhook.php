<?php
/**
 * Webhook feeds: storage, AJAX handlers (create, edit, test, enable / disable, delete)
 * and sending the Formidable entry to the webhook URL.
 *
 * Webhook feeds are kept in one option. The free version allows one webhook feed.
 *
 * @since 2.1.1
 */

defined('ABSPATH') || exit;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonces are verified in the request guard methods below.

class GSFRMD_Free_Webhook
{
    /* The free version allows this many webhook feeds; more need the Pro version. */
    const FREE_FEED_LIMIT = 1;

    /* Same option names as the Pro plugin, so webhook feeds carry over when upgrading. */
    const OPTION         = 'gsfrmd_webhooks';
    const NEXT_ID_OPTION = 'gsfrmd_webhook_next_id';

    private static $instance = null;

    /* Entry IDs already sent during this request. */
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
        add_action('wp_ajax_gsfrmd_free_save_webhook', array($this, 'save_webhook'));
        add_action('wp_ajax_gsfrmd_free_update_webhook', array($this, 'update_webhook'));
        add_action('wp_ajax_gsfrmd_free_test_webhook', array($this, 'test_webhook'));
        add_action('wp_ajax_gsfrmd_free_toggle_webhook', array($this, 'toggle_webhook'));
        add_action('wp_ajax_gsfrmd_free_delete_webhook', array($this, 'delete_webhook'));

        /* After the Google Sheets sender (priority 30). */
        add_action('frm_after_create_entry', array($this, 'send_submission'), 40, 2);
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
    /*  Forms and fields                                                      */
    /* --------------------------------------------------------------------- */

    /** @return string[] Form ID => name, ordered by name (published parent forms only). */
    public static function get_forms()
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Only the core table prefix is interpolated.
        $rows  = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}frm_forms WHERE parent_form_id = 0 AND status = 'published' AND is_template = 0 ORDER BY name ASC");
        $forms = array();

        foreach ((array) $rows as $row) {
            $forms[(int) $row->id] = self::clean_title($row->name, $row->id);
        }

        return $forms;
    }

    private static function clean_title($name, $form_id)
    {
        $title = html_entity_decode(wp_strip_all_tags((string) $name), ENT_QUOTES, 'UTF-8');

        /* translators: %d: form ID. */
        return '' !== trim($title) ? $title : sprintf(__('(No Title: %d)', 'gsheetconnector-formidable-forms'), (int) $form_id);
    }

    private static function get_form($form_id)
    {
        if (!class_exists('FrmForm') || !class_exists('FrmField') || !$form_id) {
            return null;
        }
        $form = FrmForm::getOne((int) $form_id);
        return (!$form || is_wp_error($form) || !empty($form->parent_form_id)) ? null : $form;
    }

    public static function get_form_title($form_id)
    {
        $form = self::get_form($form_id);
        return $form ? self::clean_title($form->name, $form_id) : '';
    }

    private static function field_options($field)
    {
        $options = maybe_unserialize(isset($field->field_options) ? $field->field_options : array());
        return is_array($options) ? $options : array();
    }

    private static function is_repeater($field)
    {
        $options = self::field_options($field);

        return in_array($field->type, array('form', 'repeater'), true)
            || ('divider' === $field->type && !empty($options['repeat']));
    }

    /** True for layout, captcha, password and similar fields, which are never sent. */
    private static function is_skipped($type)
    {
        return in_array($type, array('html', 'divider', 'end_divider', 'break', 'submit', 'captcha', 'password', 'summary', 'credit_card', 'form', 'repeater', 'gdpr'), true);
    }

    /** Inputs of a composite field as key => label; empty for every other field. */
    private static function get_parts($field)
    {
        if ('name' === $field->type) {
            $options = self::field_options($field);
            $layout  = isset($options['name_layout']) ? (string) $options['name_layout'] : 'first_last';
            $parts   = array('first' => __('First', 'gsheetconnector-formidable-forms'));
            if (false !== strpos($layout, 'middle')) {
                $parts['middle'] = __('Middle', 'gsheetconnector-formidable-forms');
            }
            $parts['last'] = __('Last', 'gsheetconnector-formidable-forms');
            return $parts;
        }

        if ('address' === $field->type) {
            return array(
                'line1'   => __('Line 1', 'gsheetconnector-formidable-forms'),
                'line2'   => __('Line 2', 'gsheetconnector-formidable-forms'),
                'city'    => __('City', 'gsheetconnector-formidable-forms'),
                'state'   => __('State', 'gsheetconnector-formidable-forms'),
                'zip'     => __('ZIP', 'gsheetconnector-formidable-forms'),
                'country' => __('Country', 'gsheetconnector-formidable-forms'),
            );
        }

        return array();
    }

    /**
     * Every mappable input of a form: id => label. Composite fields (name, address) are
     * offered one input at a time, with the id "<field id>.<input>".
     */
    public static function get_form_field_choices($form_id)
    {
        $out = array();
        if (!self::get_form($form_id)) {
            return $out;
        }

        foreach (FrmField::get_all_for_form((int) $form_id) as $field) {
            // Inputs inside a repeater belong to its child form; they are sent inside the repeater's own value.
            if ((int) $field->form_id !== (int) $form_id) {
                continue;
            }
            if (!self::is_repeater($field) && self::is_skipped($field->type)) {
                continue;
            }

            $label = trim(wp_strip_all_tags((string) $field->name));
            if ('' === $label) {
                // Fields without a label (e.g. GDPR consent) are named after their type, so they are recognisable.
                $type_label = 'gdpr' === $field->type ? 'GDPR' : ucwords(str_replace('_', ' ', (string) $field->type));
                $label      = $type_label . ' #' . $field->id;
            }
            $parts = self::get_parts($field);

            if ($parts) {
                foreach ($parts as $key => $part_label) {
                    $out[$field->id . '.' . $key] = $label . ' (' . $part_label . ')';
                }
            } else {
                $out[(string) $field->id] = $label;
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
            $id  = (string) $id;
            $key = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $label), '_'));
            if ('' === $key) {
                $key = 'field_' . str_replace('.', '_', $id);
            }
            $base = $key;
            $n    = 1;
            while (isset($keys[$key])) {
                $key = $base . '_' . str_replace('.', '_', $id) . ($n > 1 ? '_' . $n : '');
                $n++;
            }
            $keys[$key] = true;
            $mapping[]  = array('field_id' => $id, 'key' => $key);
        }

        return $mapping;
    }

    /**
     * A feed's saved mapping brought up to date with its form: rows for fields that
     * were deleted are dropped, and fields added to the form after the feed was
     * created are appended with a unique default key. Saved rows keep their order and keys.
     */
    public static function get_synced_mapping($feed, $form_id)
    {
        $defaults = self::get_default_mapping($form_id);
        $saved    = !empty($feed['field_mapping']) && is_array($feed['field_mapping']) ? $feed['field_mapping'] : array();
        if (!$saved) {
            return $defaults;
        }

        $offered = array();
        foreach ($defaults as $row) {
            $offered[(string) $row['field_id']] = true;
        }

        $mapping = array();
        $mapped  = array();
        $keys    = array();
        foreach ($saved as $row) {
            if (!isset($row['field_id'], $row['key']) || !isset($offered[(string) $row['field_id']])) {
                continue;
            }
            $mapping[]                         = $row;
            $mapped[(string) $row['field_id']] = true;
            $keys[strtolower((string) $row['key'])] = true;
        }

        foreach ($defaults as $row) {
            $id = (string) $row['field_id'];
            if (isset($mapped[$id])) {
                continue;
            }
            $key  = $row['key'];
            $base = $key;
            $n    = 1;
            while (isset($keys[strtolower($key)])) {
                $key = $base . '_' . str_replace('.', '_', $id) . ($n > 1 ? '_' . $n : '');
                $n++;
            }
            $keys[strtolower($key)] = true;
            $mapping[]              = array('field_id' => $id, 'key' => $key);
        }

        return $mapping;
    }

    /**
     * Adds a 'children' list (label + webhook key) to every repeater row of a mapping, so the
     * editor can show the separate keys that are sent for the repeater's inner fields.
     */
    public static function with_repeater_children($mapping)
    {
        $used = array();
        foreach ($mapping as $row) {
            $used[$row['key']] = true;
        }

        foreach ($mapping as $i => $row) {
            if (false !== strpos((string) $row['field_id'], '.') || !class_exists('FrmField')) {
                continue;
            }
            $field = FrmField::getOne((int) $row['field_id']);
            if (!$field || !self::is_repeater($field)) {
                continue;
            }
            $children = array();
            foreach (self::repeater_children($field) as $child_id => $child) {
                $label = trim(wp_strip_all_tags((string) $child->name));
                $key   = self::repeater_key($row['key'], $label, $child_id, $used);
                $used[$key] = true;
                $children[] = array('label' => $label, 'key' => $key);
            }
            $mapping[$i]['children'] = $children;
        }

        return $mapping;
    }

    /** Field list and default mapping of a form, as the editor needs them. */
    public static function get_mapping_data($form_id)
    {
        $fields = array();
        foreach (self::get_form_field_choices($form_id) as $id => $label) {
            $fields[] = array('id' => (string) $id, 'label' => $label, 'group' => '');
        }
        return array('fields' => $fields, 'mapping' => self::with_repeater_children(self::get_default_mapping($form_id)));
    }

    /* --------------------------------------------------------------------- */
    /*  Request guards                                                        */
    /* --------------------------------------------------------------------- */

    private function check_permission()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to manage webhooks.', 'gsheetconnector-formidable-forms')));
        }
    }

    private function post_text($key)
    {
        return isset($_POST[$key]) && is_scalar($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    }

    /** Verifies a list request and returns the webhook feed it targets. */
    private function get_listed_webhook()
    {
        check_ajax_referer('gsfrmd_free_webhook_list', 'security');
        $this->check_permission();

        $feed = self::get(absint($this->post_text('webhook_id')));
        if (!$feed) {
            wp_send_json_error(array('message' => __('Webhook feed not found.', 'gsheetconnector-formidable-forms')));
        }
        return $feed;
    }

    /** Verifies an editor request and validates the submitted settings. */
    private function get_editor_data()
    {
        $webhook_id = absint($this->post_text('webhook_id'));
        if (!$webhook_id) {
            wp_send_json_error(array('message' => __('Invalid webhook ID.', 'gsheetconnector-formidable-forms')));
        }

        check_ajax_referer('gsfrmd_free_edit_webhook_' . $webhook_id, 'security');
        $this->check_permission();

        $feed = self::get($webhook_id);
        if (!$feed) {
            wp_send_json_error(array('message' => __('Webhook feed not found.', 'gsheetconnector-formidable-forms')));
        }

        $form_id = absint($this->post_text('form_id'));
        $form_id = $form_id ? $form_id : (int) $feed['form_id'];
        if (!self::get_form($form_id)) {
            wp_send_json_error(array('message' => __('The selected form could not be loaded.', 'gsheetconnector-formidable-forms')));
        }

        $available = self::get_form_field_choices($form_id);

        $name    = $this->post_text('feed_name');
        $url     = isset($_POST['webhook_url']) && is_scalar($_POST['webhook_url']) ? esc_url_raw(wp_unslash($_POST['webhook_url'])) : '';
        $format  = sanitize_key($this->post_text('format'));
        $enabled = '1' === $this->post_text('enabled');
        $raw_mapping = isset($_POST['field_mapping']) && is_array($_POST['field_mapping'])
            ? wp_unslash($_POST['field_mapping']) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is sanitized below.
            : array();

        if ('' === $name || '' === $url) {
            wp_send_json_error(array('message' => __('Webhook Feed name and URL are required.', 'gsheetconnector-formidable-forms')));
        }
        if ('https' !== wp_parse_url($url, PHP_URL_SCHEME) || !wp_http_validate_url($url)) {
            wp_send_json_error(array('message' => __('Enter a valid public HTTPS URL.', 'gsheetconnector-formidable-forms')));
        }
        if (!in_array($format, array('json', 'wordwrap'), true)) {
            wp_send_json_error(array('message' => __('Choose a supported webhook format.', 'gsheetconnector-formidable-forms')));
        }

        $mapping = array();
        $keys    = array();
        $fields  = array();
        foreach ($raw_mapping as $row) {
            if (!is_array($row)) {
                wp_send_json_error(array('message' => __('Invalid field mapping data.', 'gsheetconnector-formidable-forms')));
            }
            $field_id = isset($row['field_id']) && is_scalar($row['field_id']) ? sanitize_text_field((string) $row['field_id']) : '';
            $key      = isset($row['key']) && is_scalar($row['key']) ? sanitize_text_field((string) $row['key']) : '';

            if ('' === $field_id && '' === $key) {
                continue;
            }
            if (!isset($available[$field_id]) || '' === $key) {
                wp_send_json_error(array('message' => __('Choose a form field and enter a webhook key for each mapping.', 'gsheetconnector-formidable-forms')));
            }
            if (isset($keys[strtolower($key)])) {
                wp_send_json_error(array('message' => __('Each webhook key must be unique.', 'gsheetconnector-formidable-forms')));
            }
            if (isset($fields[$field_id])) {
                wp_send_json_error(array('message' => __('Each form field can only be mapped once.', 'gsheetconnector-formidable-forms')));
            }
            $keys[strtolower($key)] = true;
            $fields[$field_id]      = true;
            $mapping[]              = array('field_id' => $field_id, 'key' => $key);
        }
        if (empty($mapping)) {
            wp_send_json_error(array('message' => __('Add at least one form field mapping.', 'gsheetconnector-formidable-forms')));
        }

        $feed = array_merge($feed, array(
            'name'          => $name,
            'url'           => $url,
            'format'        => $format,
            'enabled'       => $enabled ? 1 : 0,
            'form_id'       => $form_id,
            'field_mapping' => $mapping,
        ));

        return array('feed' => $feed, 'fields' => $available);
    }

    /* --------------------------------------------------------------------- */
    /*  AJAX handlers                                                         */
    /* --------------------------------------------------------------------- */

    public function save_webhook()
    {
        check_ajax_referer('gsfrmd_free_webhook_create', 'security');
        $this->check_permission();

        $name    = $this->post_text('webhook_name');
        $form_id = absint($this->post_text('form_id'));

        if ('' === $name || !$form_id) {
            wp_send_json_error(__('Please enter a Webhook name and select a Formidable form.', 'gsheetconnector-formidable-forms'));
        }
        if (!self::get_form($form_id)) {
            wp_send_json_error(__('The selected form does not exist.', 'gsheetconnector-formidable-forms'));
        }

        /* Enforced here too, so the limit cannot be bypassed by calling the AJAX action directly. */
        $feeds = self::get_all();
        if (count($feeds) >= self::FREE_FEED_LIMIT) {
            wp_send_json_error(__('The free version supports only one webhook feed. Upgrade to the Pro version to create multiple webhook feeds.', 'gsheetconnector-formidable-forms'));
        }

        $id = max(1, absint(get_option(self::NEXT_ID_OPTION, 1)), $feeds ? max(array_map('intval', array_keys($feeds))) + 1 : 1);

        self::save(array(
            'id'            => $id,
            'name'          => $name,
            'form_id'       => $form_id,
            'url'           => '',
            'format'        => 'json',
            'enabled'       => 0,
            'field_mapping' => self::get_default_mapping($form_id),
            'created'       => time(),
        ));
        update_option(self::NEXT_ID_OPTION, $id + 1, false);

        wp_send_json_success(array(
            'webhook_id' => $id,
            'message'    => __('Webhook feed saved successfully.', 'gsheetconnector-formidable-forms'),
        ));
    }

    public function update_webhook()
    {
        $data = $this->get_editor_data();
        self::save($data['feed']);
        wp_send_json_success(array('message' => __('Webhook Feed updated successfully.', 'gsheetconnector-formidable-forms')));
    }

    public function test_webhook()
    {
        $data = $this->get_editor_data();
        $feed = $data['feed'];

        if (empty($feed['enabled'])) {
            wp_send_json_error(array('message' => __('Turn on Enable Webhook Feed to send test data.', 'gsheetconnector-formidable-forms')));
        }

        $payload = array();
        foreach ($feed['field_mapping'] as $row) {
            $key = array_key_exists($row['key'], $payload) ? $row['key'] . '_' . $row['field_id'] : $row['key'];
            /* translators: %s: form field label. */
            $payload[$key] = sprintf(__('Sample value for %s', 'gsheetconnector-formidable-forms'), $data['fields'][$row['field_id']]);

            $field = class_exists('FrmField') ? FrmField::getOne((int) $row['field_id']) : null;
            if ($field && self::is_repeater($field)) {
                foreach (self::repeater_children($field) as $child_id => $child) {
                    $label = trim(wp_strip_all_tags((string) $child->name));
                    /* translators: %s: repeater inner field label. */
                    $payload[self::repeater_key($key, $label, $child_id, $payload)] = sprintf(__('Sample value for %s', 'gsheetconnector-formidable-forms'), $label);
                }
            }
        }

        $result = $this->send_webhook($feed['url'], $feed['format'], $payload, self::get_form_title($feed['form_id']));
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Test data sent successfully.', 'gsheetconnector-formidable-forms')));
    }

    public function toggle_webhook()
    {
        $feed = $this->get_listed_webhook();

        $feed['enabled'] = '1' === $this->post_text('enabled') ? 1 : 0;
        if ($feed['enabled'] && '' === trim((string) $feed['url'])) {
            wp_send_json_error(array('message' => __('Set the webhook URL before enabling this webhook.', 'gsheetconnector-formidable-forms')));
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

    /** Sends a new entry to every enabled webhook of its form. */
    public function send_submission($entry_id, $form_id)
    {
        try {
            $entry_id = absint($entry_id);
            $form_id  = absint($form_id);

            $feeds = array();
            foreach (self::get_all() as $feed) {
                if ((int) $feed['form_id'] === $form_id && self::is_enabled($feed)) {
                    $feeds[] = $feed;
                }
            }

            if (!$entry_id || !$feeds || isset($this->sent[$entry_id]) || !class_exists('FrmEntry')) {
                return;
            }

            $entry = FrmEntry::getOne($entry_id);
            // Drafts are not sent.
            if (!$entry || !empty($entry->is_draft) || !self::get_form($form_id)) {
                return;
            }
            $this->sent[$entry_id] = true;

            foreach ($feeds as $feed) {
                $mapping = self::get_synced_mapping($feed, $form_id);
                $payload = $this->build_payload($mapping, $entry_id, $form_id);

                $result = $this->send_webhook($feed['url'], $feed['format'], $payload, self::get_form_title($form_id));
                if (is_wp_error($result)) {
                    Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Webhook failed for entry ' . $entry_id . ': ' . $result->get_error_message());
                }
            }
        } catch (Throwable $e) {
            // A webhook problem must never break the form submission.
            Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Webhook error: ' . $e->getMessage());
        }
    }

    private function build_payload($mapping, $entry_id, $form_id)
    {
        $fields = array();
        foreach (FrmField::get_all_for_form($form_id) as $field) {
            $fields[(string) $field->id] = $field;
        }

        $payload = array();
        foreach ($mapping as $row) {
            $parts = explode('.', (string) $row['field_id'], 2);
            if (!isset($fields[$parts[0]])) {
                continue;
            }

            /* A key that is already used gets the field ID added. */
            $key = array_key_exists($row['key'], $payload) ? $row['key'] . '_' . $row['field_id'] : $row['key'];
            $payload[$key] = $this->resolve_value($fields[$parts[0]], $entry_id, isset($parts[1]) ? $parts[1] : '');

            /* A repeater is also sent as one key per inner field (values of all rows joined). */
            if (self::is_repeater($fields[$parts[0]])) {
                foreach ($this->repeater_columns($fields[$parts[0]], $entry_id) as $child_id => $column) {
                    $payload[self::repeater_key($key, $column['label'], $child_id, $payload)] = $column['value'];
                }
            }
        }

        return $payload;
    }

    /** Readable value of a submitted field: choice labels instead of values, composite inputs one by one. */
    private function resolve_value($field, $entry_id, $sub = '')
    {
        if (self::is_repeater($field)) {
            return $this->resolve_repeater($field, $entry_id);
        }

        $value = FrmEntryMeta::get_entry_meta_by_field($entry_id, (int) $field->id);

        if ('' !== $sub) {
            return is_array($value) && isset($value[$sub]) && is_scalar($value[$sub]) ? (string) $value[$sub] : '';
        }
        if (null === $value || false === $value || '' === $value) {
            return '';
        }

        if ('file' === $field->type) {
            $urls = array();
            foreach ((array) $value as $attachment_id) {
                $url = is_numeric($attachment_id) ? wp_get_attachment_url((int) $attachment_id) : '';
                if ($url) {
                    $urls[] = $url;
                }
            }
            return implode(', ', $urls);
        }

        if (in_array($field->type, array('select', 'radio', 'checkbox'), true)) {
            $labels  = array();
            $options = maybe_unserialize(isset($field->options) ? $field->options : array());
            foreach (is_array($options) ? $options : array() as $option) {
                if (is_array($option) && isset($option['value'], $option['label'])) {
                    $labels[(string) $option['value']] = $option['label'];
                }
            }
            $value = array_map(
                static function ($v) use ($labels) {
                    return is_scalar($v) && isset($labels[(string) $v]) ? $labels[(string) $v] : $v;
                },
                (array) $value
            );
        }

        if (!is_array($value)) {
            return (string) $value;
        }

        $flat = array();
        array_walk_recursive($value, static function ($v) use (&$flat) {
            if (is_scalar($v) && '' !== (string) $v) {
                $flat[] = (string) $v;
            }
        });

        return implode('name' === $field->type ? ' ' : ', ', $flat);
    }

    /** Repeater rows as readable text, one row per line: "1) Name: John | Hobby: Chess". */
    /** Inner fields of a repeater that can be sent: child field id => field object. */
    private static function repeater_children($field)
    {
        $options       = self::field_options($field);
        $child_form_id = isset($options['form_select']) ? absint($options['form_select']) : 0;
        $children      = array();
        if (!$child_form_id) {
            return $children;
        }
        foreach (FrmField::get_all_for_form($child_form_id) as $child) {
            if (!self::is_skipped($child->type)) {
                $children[(int) $child->id] = $child;
            }
        }
        return $children;
    }

    /** Webhook key for one inner field of a repeater, e.g. "repeater_date"; unique within the payload. */
    private static function repeater_key($repeater_key, $label, $child_id, $payload)
    {
        $suffix = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', (string) $label), '_'));
        $suffix = '' !== $suffix ? $suffix : 'field_' . $child_id;
        $key    = $repeater_key . '_' . $suffix;
        if (array_key_exists($key, $payload)) {
            $key .= '_' . $child_id;
        }
        return $key;
    }

    /** Values of each inner field across all repeater rows: child id => array(label, value joined with ", "). */
    private function repeater_columns($field, $entry_id)
    {
        $children        = self::repeater_children($field);
        $child_entry_ids = FrmEntryMeta::get_entry_meta_by_field($entry_id, (int) $field->id);
        $child_entry_ids = is_array($child_entry_ids) ? $child_entry_ids : preg_split('/[,\s]+/', (string) $child_entry_ids, -1, PREG_SPLIT_NO_EMPTY);

        $columns = array();
        foreach ($children as $child_id => $child) {
            $values = array();
            foreach ((array) $child_entry_ids as $child_entry_id) {
                if (!is_numeric($child_entry_id)) {
                    continue;
                }
                $value = $this->resolve_value($child, (int) $child_entry_id);
                if ('' !== $value) {
                    $values[] = $value;
                }
            }
            $columns[$child_id] = array(
                'label' => trim(wp_strip_all_tags((string) $child->name)),
                'value' => implode(', ', $values),
            );
        }
        return $columns;
    }

    private function resolve_repeater($field, $entry_id)
    {
        $options       = self::field_options($field);
        $child_form_id = isset($options['form_select']) ? absint($options['form_select']) : 0;
        if (!$child_form_id) {
            return '';
        }

        $child_entry_ids = FrmEntryMeta::get_entry_meta_by_field($entry_id, (int) $field->id);
        $child_entry_ids = is_array($child_entry_ids) ? $child_entry_ids : preg_split('/[,\s]+/', (string) $child_entry_ids, -1, PREG_SPLIT_NO_EMPTY);
        $children        = FrmField::get_all_for_form($child_form_id);
        $lines           = array();

        foreach ((array) $child_entry_ids as $child_entry_id) {
            if (!is_numeric($child_entry_id)) {
                continue;
            }

            $cells = array();
            foreach ($children as $child) {
                if (self::is_skipped($child->type)) {
                    continue;
                }
                $value = $this->resolve_value($child, (int) $child_entry_id);
                if ('' !== $value) {
                    $cells[] = trim(wp_strip_all_tags((string) $child->name)) . ': ' . $value;
                }
            }
            if ($cells) {
                $lines[] = (count($lines) + 1) . ') ' . implode(' | ', $cells);
            }
        }

        return implode("\n", $lines);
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
            return new WP_Error('webhook_http_error', sprintf(__('The webhook URL returned HTTP status %d.', 'gsheetconnector-formidable-forms'), $code));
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
