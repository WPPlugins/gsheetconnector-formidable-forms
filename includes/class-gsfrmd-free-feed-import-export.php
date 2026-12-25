<?php
/**
 * Import and export Formidable feed configurations.
 *
 * The free version allows one active feed per form, so a feed imported into a
 * form that already has one is added inactive and listed as a locked PRO row.
 *
 * @since 2.1.1
 */

if (!defined('ABSPATH')) {
	exit;
}

class GSFRMD_Free_Feed_Import_Export
{
	const ACTION_EXPORT = 'gsfrmd_free_export_feed';
	const ACTION_IMPORT = 'gsfrmd_free_import_feed';

	/**
	 * Register the feed download and upload endpoints.
	 *
	 * @return void
	 */
	public static function register()
	{
		add_action('admin_post_' . self::ACTION_EXPORT, array(__CLASS__, 'export_feed'));
		add_action('admin_post_' . self::ACTION_IMPORT, array(__CLASS__, 'import_feed'));
		add_action('wp_ajax_' . self::ACTION_IMPORT, array(__CLASS__, 'import_feed'));
	}

	/**
	 * Download a feed configuration as JSON.
	 *
	 * @return void
	 */
	public static function export_feed()
	{
		$feed_id = isset($_GET['feed_id']) && is_scalar($_GET['feed_id'])
			? absint(wp_unslash($_GET['feed_id']))
			: 0;
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('Not allowed.', 'gsheetconnector-formidable-forms'), '', array('response' => 403));
		}
		check_admin_referer(self::ACTION_EXPORT . '_' . $feed_id);

		$feed_db = GSFRMD_Feed_DB::gsfrm_instance();
		$feed    = $feed_db->get_feed($feed_id);
		if (!$feed) {
			wp_die(esc_html__('Feed not found.', 'gsheetconnector-formidable-forms'), '', array('response' => 404));
		}

		$form = class_exists('FrmForm') ? FrmForm::getOne((int) $feed->form_id) : null;
		if (!$form || is_wp_error($form)) {
			wp_die(esc_html__('The form for this feed could not be found.', 'gsheetconnector-formidable-forms'), '', array('response' => 404));
		}

		$headers   = $feed_db->get_headers($feed_id);
		$config    = $feed_db->get_config($feed_id);
		$field_map = self::get_form_field_map((int) $feed->form_id);

		// Without a saved column selection the feed sends every field of the form.
		$used_fields = self::get_used_field_names($headers, $config);
		if (empty($used_fields)) {
			$used_fields = array_keys($field_map);
		}

		$form_fields = array();
		$not_sent    = array('system', 'html', 'divider', 'end_divider', 'break', 'submit', 'captcha');
		foreach ($used_fields as $field_name) {
			if (isset($field_map[$field_name]) && !in_array($field_map[$field_name], $not_sent, true)) {
				$form_fields[$field_name] = $field_map[$field_name];
			}
		}

		$export = array(
			'plugin' => 'gsheetconnector-formidable-forms',
			'feeds'  => array(
				array(
					'form_id'     => (int) $feed->form_id,
					'form_name'   => sanitize_text_field((string) $form->name),
					'feed_name'   => (string) $feed->feed_name,
					'status'      => (int) $feed->status,
					'form_fields' => $form_fields,
					'data'        => array(
						'config'          => $config,
						'headers'         => $headers,
						'header_names'    => $feed_db->get_header_names($feed_id),
						'font_styles'     => $feed_db->get_header_font_styles($feed_id),
						'font_styles_row' => $feed_db->get_row_font_styles($feed_id),
					),
				),
			),
		);

		while (ob_get_level()) {
			ob_end_clean();
		}
		nocache_headers();
		header('Content-Type: application/json; charset=utf-8');
		header('Content-Disposition: attachment; filename="gsheet-feed-' . sanitize_file_name($feed->feed_name) . '.json"');
		echo wp_json_encode($export, JSON_PRETTY_PRINT);
		exit;
	}

	/**
	 * Import feed configuration JSON into the selected Formidable form.
	 *
	 * @return void
	 */
	public static function import_feed()
	{
		$is_ajax = wp_doing_ajax();

		if (!current_user_can('manage_options')) {
			if ($is_ajax) {
				wp_send_json_error(__('Not allowed.', 'gsheetconnector-formidable-forms'), 403);
			}
			wp_die(esc_html__('Not allowed.', 'gsheetconnector-formidable-forms'), '', array('response' => 403));
		}
		if ($is_ajax) {
			if (!check_ajax_referer(self::ACTION_IMPORT, '_wpnonce', false)) {
				wp_send_json_error(__('Invalid security token.', 'gsheetconnector-formidable-forms'), 403);
			}
		} else {
			check_admin_referer(self::ACTION_IMPORT);
		}

		$form_id = isset($_POST['gsfrmd_target_form']) && is_scalar($_POST['gsfrmd_target_form'])
			? absint(wp_unslash($_POST['gsfrmd_target_form']))
			: 0;
		$form     = ($form_id && class_exists('FrmForm')) ? FrmForm::getOne($form_id) : null;
		$imported = 0;
		$skipped  = 0;
		$error    = '';
		$missing  = array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only tmp_name and error are read, and verified below.
		$upload   = isset($_FILES['gsfrmd_import_file']) && is_array($_FILES['gsfrmd_import_file']) ? $_FILES['gsfrmd_import_file'] : array();
		$tmp_name = isset($upload['tmp_name']) && is_string($upload['tmp_name']) ? $upload['tmp_name'] : '';

		if (
			!$form || is_wp_error($form)
			|| '' === $tmp_name
			|| !isset($upload['error'])
			|| UPLOAD_ERR_OK !== (int) $upload['error']
			|| !is_uploaded_file($tmp_name)
		) {
			$error = 'invalid_file';
		} else {
			$file_contents = file_get_contents($tmp_name);
			$payload       = false !== $file_contents ? json_decode($file_contents, true) : null;
			if (!is_array($payload) || empty($payload['feeds']) || !is_array($payload['feeds'])) {
				$error = 'invalid_file';
			} else {
				$field_map = self::get_form_field_map($form_id);
				$feed_db   = GSFRMD_Feed_DB::gsfrm_instance();

				foreach ($payload['feeds'] as $source_feed) {
					if (!is_array($source_feed)) {
						$skipped++;
						$error = $error ? $error : 'invalid_file';
						continue;
					}

					// Match by form name so a feed can move between sites.
					$source_form_name = isset($source_feed['form_name']) && is_string($source_feed['form_name'])
						? sanitize_text_field($source_feed['form_name'])
						: '';
					if ('' === $source_form_name) {
						$skipped++;
						$error = $error ? $error : 'invalid_file';
						continue;
					}
					if (0 !== strcasecmp($source_form_name, sanitize_text_field((string) $form->name))) {
						$skipped++;
						$error = $error ? $error : 'form_mismatch';
						continue;
					}

					// Every field the feed uses must exist on the selected form, matched by field name.
					$source_fields  = isset($source_feed['form_fields']) && is_array($source_feed['form_fields'])
						? self::sanitize_tree($source_feed['form_fields'])
						: array();
					$missing_fields = array();
					foreach (array_keys($source_fields) as $field_name) {
						if (!isset($field_map[$field_name])) {
							$missing_fields[] = (string) $field_name;
						}
					}
					if (!empty($missing_fields)) {
						$missing = array_unique(array_merge($missing, $missing_fields));
						$skipped++;
						$error = $error ? $error : 'field_mismatch';
						continue;
					}

					$name = isset($source_feed['feed_name']) && is_string($source_feed['feed_name'])
						? sanitize_text_field($source_feed['feed_name'])
						: '';
					$data = isset($source_feed['data']) && is_array($source_feed['data'])
						? self::sanitize_tree($source_feed['data'])
						: null;
					if (
						'' === $name
						|| !is_array($data)
						|| !isset($data['config']) || !is_array($data['config'])
						|| !isset($data['headers']) || !is_array($data['headers'])
						|| !isset($data['header_names']) || !is_array($data['header_names'])
						|| !isset($data['font_styles']) || !is_array($data['font_styles'])
						|| !isset($data['font_styles_row']) || !is_array($data['font_styles_row'])
					) {
						$skipped++;
						$error = $error ? $error : 'invalid_file';
						continue;
					}

					// Free plan: one active feed per form. Any extra feed is added but stays
					// inactive, so an import cannot get around the limit.
					$existing_feeds = $feed_db->get_feeds_by_form($form_id);
					$name           = self::get_unique_feed_name($name, $existing_feeds);

					$new_id = $feed_db->create_feed($form_id, $name);
					if (is_wp_error($new_id)) {
						$skipped++;
						$error = $error ? $error : 'save_failed';
						continue;
					}

					$feed_db->save_config($new_id, $data['config']);
					$feed_db->save_headers($new_id, $data['headers'], $data['header_names']);
					$feed_db->save_font_styles($new_id, $data['font_styles'], $data['font_styles_row']);
					// A feed without a connected spreadsheet cannot be enabled, nor can an extra one.
					$status_saved = $feed_db->gsfrm_set_status($new_id, empty($existing_feeds) && !empty($source_feed['status']) && !empty($data['config']['sheet-id']));

					if (
						!$status_saved
						|| $feed_db->get_config($new_id) != $data['config']
						|| $feed_db->get_headers($new_id) != $data['headers']
						|| $feed_db->get_header_names($new_id) != $data['header_names']
						|| $feed_db->get_header_font_styles($new_id) != $data['font_styles']
						|| $feed_db->get_row_font_styles($new_id) != $data['font_styles_row']
					) {
						$feed_db->delete_feed($new_id);
						$skipped++;
						$error = $error ? $error : 'save_failed';
						continue;
					}

					$imported++;
				}
			}
		}

		$message = '';
		if ($imported > 0) {
			$message = sprintf(
				/* translators: %d: number of imported feeds */
				_n('%d feed imported.', '%d feeds imported.', $imported, 'gsheetconnector-formidable-forms'),
				$imported
			);
			if ($skipped > 0) {
				$message .= ' ' . sprintf(
					/* translators: %d: number of skipped feeds */
					_n('%d feed skipped.', '%d feeds skipped.', $skipped, 'gsheetconnector-formidable-forms'),
					$skipped
				);
			}
		}

		if ($is_ajax) {
			if ($imported > 0) {
				wp_send_json_success($message);
			}
			wp_send_json_error(self::error_message($error, $missing));
		}

		// Without JavaScript the form posts here directly: show the result and a way back.
		wp_die(
			esc_html($imported > 0 ? $message : self::error_message($error, $missing)),
			'',
			array('back_link' => true, 'response' => 200)
		);
	}

	/**
	 * Translate an import error code into a message.
	 *
	 * @param string $code    Error code.
	 * @param array  $missing Field names missing from the selected form.
	 * @return string
	 */
	private static function error_message($code, $missing = array())
	{
		if ('field_mismatch' === $code && !empty($missing)) {
			return sprintf(
				/* translators: %s: list of missing field names */
				__('Your fields do not match this form. Missing on the selected form: %s', 'gsheetconnector-formidable-forms'),
				implode(', ', $missing)
			);
		}
		if ('save_failed' === $code) {
			return __('The feed could not be saved. Please try again.', 'gsheetconnector-formidable-forms');
		}
		return __('The import file is invalid or could not be uploaded.', 'gsheetconnector-formidable-forms');
	}

	/**
	 * Add a numeric suffix when the form already has a feed with this name.
	 *
	 * @param string $name  Feed name from the import file.
	 * @param array  $feeds Feed rows of the target form.
	 * @return string
	 */
	private static function get_unique_feed_name($name, $feeds)
	{
		$taken = array();
		foreach ($feeds as $feed) {
			$taken[] = strtolower((string) $feed->feed_name);
		}

		$unique = $name;
		for ($i = 2; in_array(strtolower($unique), $taken, true); $i++) {
			$unique = $name . ' (' . $i . ')';
		}

		return $unique;
	}

	/**
	 * Return field names and their Formidable field types, including repeater fields.
	 *
	 * @param int $form_id Form ID.
	 * @return array
	 */
	private static function get_form_field_map($form_id)
	{
		$field_map = array();
		if (class_exists('FrmField')) {
			foreach (FrmField::get_all_for_form((int) $form_id) as $field) {
				if (!empty($field->name)) {
					$field_map[(string) $field->name] = (string) $field->type;
				}
				if (
					isset($field->type, $field->field_options)
					&& 'divider' === $field->type
					&& !empty($field->field_options['repeat'])
					&& !empty($field->field_options['form_select'])
				) {
					foreach (FrmField::get_all_for_form((int) $field->field_options['form_select']) as $child_field) {
						if (
							!empty($child_field->name)
							&& !in_array($child_field->type, array('divider', 'end_divider', 'html', 'break', 'submit'), true)
						) {
							$field_map[(string) $child_field->name] = (string) $child_field->type;
						}
					}
				}
			}
		}

		foreach (array('Entry ID', 'Entry Date', 'Post ID', 'User Name', 'User IP', 'User Agent', 'User ID', 'Referrer') as $system_field) {
			$field_map[$system_field] = 'system';
		}

		return $field_map;
	}

	/**
	 * Return field names referenced by a feed's mapping or rules.
	 *
	 * @param array $headers Feed header map.
	 * @param array $config  Feed configuration.
	 * @return array
	 */
	private static function get_used_field_names($headers, $config)
	{
		$used_fields = array();
		foreach ($headers as $field_name => $enabled) {
			if (!empty($enabled)) {
				$used_fields[] = (string) $field_name;
			}
		}
		if (!empty($config['col_order']) && is_scalar($config['col_order'])) {
			$used_fields[] = (string) $config['col_order'];
		}

		if (!empty($config['conditional_logic']['rules']) && is_array($config['conditional_logic']['rules'])) {
			foreach ($config['conditional_logic']['rules'] as $rule) {
				if (is_array($rule) && !empty($rule['field']) && is_scalar($rule['field'])) {
					$used_fields[] = (string) $rule['field'];
				}
			}
		}

		return array_values(array_unique(array_filter($used_fields, 'strlen')));
	}

	/**
	 * Sanitize values from the uploaded JSON while retaining scalar types.
	 *
	 * @param mixed $value Value to sanitize.
	 * @return mixed
	 */
	private static function sanitize_tree($value)
	{
		if (is_array($value)) {
			$clean = array();
			foreach ($value as $key => $item) {
				$clean_key         = is_int($key) ? $key : sanitize_text_field((string) $key);
				$clean[$clean_key] = self::sanitize_tree($item);
			}
			return $clean;
		}
		if (is_string($value)) {
			return sanitize_text_field($value);
		}
		return (is_int($value) || is_float($value) || is_bool($value) || null === $value) ? $value : '';
	}
}
