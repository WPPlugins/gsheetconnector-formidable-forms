<?php

/**
 * Database-backed error log for GSheetConnector for Formidable Forms.
 *the Formidable Forms connector's error-log design: a single custom table
 * ({prefix}gscfrmd_error_logs) that every Google Sheets error is written to,
 * plus an admin table (Date / Error ID / Code / Message / Details) with
 * Clear Logs, Download CSV and Copy Logs actions.
 *
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
	exit;
}
if (!function_exists('gscfrmd_error_log_table_name')) {
	function gscfrmd_error_log_table_name()
	{
		global $wpdb;
		return $wpdb->prefix . 'gscfrmd_error_logs';
	}
}
if (!function_exists('gscfrmd_create_error_log_table')) {

	function gscfrmd_create_error_log_table()
	{
		global $wpdb;
		$table   = gscfrmd_error_log_table_name();
		$charset = $wpdb->get_charset_collate();
		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			error_id VARCHAR(191) NOT NULL,
			code INT NOT NULL,
			message TEXT NOT NULL,
			details LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY error_id (error_id),
			KEY code (code)
		) {$charset};";
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);
	}
}
if (!class_exists('gscfrmdform_error_logs')) {
	class gscfrmdform_error_logs
	{
		const SCHEMA_VERSION = '1.0.1';
		const OPT_SCHEMA_VERSION = 'gscfrmd_error_log_schema_version';
		public function __construct()
		{
			add_action('admin_post_gscfrmd_download_error_logs', array($this, 'download_logs'));
			add_action('wp_ajax_gscfrmd_clear_error_logs', array($this, 'clear_logs'));
		}
		public static function gscfrmd_maybe_create_table()
		{
			if (get_option(self::OPT_SCHEMA_VERSION) !== self::SCHEMA_VERSION) {
				gscfrmd_create_error_log_table();
				update_option(self::OPT_SCHEMA_VERSION, self::SCHEMA_VERSION, false);
			}
		}
		/**
		 * Create the error-log table via dbDelta.
		 *
		 * @return void
		 */
		public static function gscfrmd_create_error_log_table()
		{
			global $wpdb;
			$table   = gscfrmd_error_log_table_name();
			$charset = $wpdb->get_charset_collate();
			$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			error_id VARCHAR(191) NOT NULL,
			code INT NOT NULL,
			message TEXT NOT NULL,
			details LONGTEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY error_id (error_id),
			KEY code (code)
		) {$charset};";
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta($sql);
		}
		/**
		 * Whether the current user may manage the logs.
		 *
		 * @return bool
		 */
		protected static function current_user_can_manage()
		{
			return current_user_can('manage_options');
		}
		/**
		 * @return bool Whether the table exists.
		 */
		protected static function table_exists()
		{
			global $wpdb;
			$table = gscfrmd_error_log_table_name();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema existence probe for a plugin-owned table.
			return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
		}
		/**
		 * Insert one error row.
		 *
		 * @param string       $error_id Short machine id, e.g. "gsheet_sync_error".
		 * @param int          $code     HTTP-ish status / error code.
		 * @param string       $message  Human-readable summary.
		 * @param array|string $details  Extra context (array preferred; JSON string accepted).
		 * @return bool
		 */
		public static function log_to_db($error_id, $code, $message, $details = array())
		{
			global $wpdb;

			if (!self::table_exists()) {
				return false;
			}

			if (is_string($details)) {
				$decoded = json_decode($details, true);
				$details = (json_last_error() === JSON_ERROR_NONE) ? $decoded : array('raw_error' => $details);
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned log table; nothing to cache on write.
			return (bool) $wpdb->insert(
				gscfrmd_error_log_table_name(),
				array(
					'error_id'   => (string) $error_id,
					'code'       => (int) $code,
					'message'    => (string) $message,
					'details'    => wp_json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
					// Stored in UTC, like the feed tables; converted on render.
					'created_at' => current_time('mysql', true),
				),
				array('%s', '%d', '%s', '%s', '%s')
			);
		}

		/**
		 * Request context for a log entry.
		 *
		 * @return array
		 */
		public static function get_request_context()
		{
			return array(
				'request_url'    => isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '',
				'request_method' => isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : '',
				'status_code'    => http_response_code(),
				'remote_ip'      => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '',
				'user_agent'     => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '',
				'referrer'       => isset($_SERVER['HTTP_REFERER']) ? esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER'])) : '',
				'timestamp'      => current_time('mysql', true),
			);
		}

		/**
		 * created_at is stored in UTC; render it in the site's timezone in the
		 * "date time (Timezone)" style used across the plugin.
		 *
		 * @param string $created_at UTC datetime string.
		 * @param bool   $with_zone  Append the timezone label.
		 * @return string
		 */

		public static function gscfrmdform_format_log_date($created_at, $with_zone = true)
		{
			if (empty($created_at)) {
				return '';
			}

			$timestamp = strtotime($created_at . ' UTC');
			if (false === $timestamp) {
				return (string) $created_at;
			}

			$date = wp_date(get_option('date_format') . ' ' . get_option('time_format'), $timestamp);

			return $with_zone ? $date . ' (' . wp_timezone_string() . ')' : $date;
		}

		/**
		 * Turn whatever the plugin passes to its debug logger into a DB row.
		 *
		 * @param mixed $error
		 * @return void
		 */

		public static function gscfrmd_log_from_debug($error)
		{
			if (is_string($error)) {
				$decoded = json_decode($error, true);
				if (json_last_error() === JSON_ERROR_NONE) {
					$error = $decoded;
				}
			}

			if (is_array($error) || is_object($error)) {
				self::log_to_db(
					'formidable_gsheet_error',
					500,
					__('Formidable Forms Google Sheets Error', 'gsheetconnector-formidable-forms'),
					(array) $error
				);
			} else {
				self::log_to_db(
					'formidable_gsheet_error',
					500,
					__('Formidable Forms Google Sheets Error', 'gsheetconnector-formidable-forms'),
					array(
						'type'      => 'error',
						'raw_error' => trim((string) $error),
					)
				);
			}
		}

		/**
		 * Entry point for templates.
		 *
		 * @return void
		 */

		public static function render_page()
		{
			(new self())->render_page_html();
		}

		/**
		 * @return array All log rows, newest first.
		 */

		protected static function get_logs()
		{
			global $wpdb;

			if (!self::table_exists()) {
				return array();
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned log table; the admin screen needs the live rows.
			return (array) $wpdb->get_results(
				"SELECT * FROM {$wpdb->prefix}gscfrmd_error_logs ORDER BY created_at DESC",
				ARRAY_A
			);
		}

		/**
		 * Render the Error Log card.
		 *
		 * @return void
		 */

		public function render_page_html()
		{
			if (!self::table_exists()) {
				echo '<div class="notice notice-error"><p>' . esc_html__('Error log table not found.', 'gsheetconnector-formidable-forms') . '</p></div>';
				return;
			}

			$logs = self::get_logs();
?>
			<div class="error-log-main shadow-box mt-40 p-30">
				<div class="error-log-head flex-wrap gap-20">
					<div>
						<div class="heading mt-0"><?php esc_html_e('Error Log', 'gsheetconnector-formidable-forms'); ?></div>
						<p><?php esc_html_e('Error logs are saved in the database. Please clear them regularly to avoid increasing the database size.', 'gsheetconnector-formidable-forms'); ?></p>
					</div>
					<?php if (!empty($logs)) : ?>
						<div class="errorlog-button-list">
							<span class="errorlog-loading"></span>
							<button type="button" id="gscfrmd-clear-error-logs-btn" class="button btn-logs">
								<?php esc_html_e('Clear Logs', 'gsheetconnector-formidable-forms'); ?>
							</button>
							<input type="hidden" id="gscfrmd-error-logs-nonce" value="<?php echo esc_attr(wp_create_nonce('gscfrmd_error_logs_nonce')); ?>" />
							<a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=gscfrmd_download_error_logs'), 'gscfrmd_download_error_logs_nonce')); ?>" class="button button-primary">
								<?php esc_html_e('Download CSV', 'gsheetconnector-formidable-forms'); ?>
							</a>
							<button type="button" id="gscfrmd-copy-error-logs" class="button btn-logs"><?php esc_html_e('Copy Logs', 'gsheetconnector-formidable-forms'); ?></button>
							<span class="gsc-copy-msg gscfrmd-copy-error-msg d-none"><?php esc_html_e('Copied successfully.', 'gsheetconnector-formidable-forms'); ?></span>
						</div>
					<?php endif; ?>
				</div>

				<div class="debug-log-div" style="max-height:500px; overflow:auto;">
					<table class="widefat striped error-log-table mt-30">
						<thead>
							<tr>
								<th><?php esc_html_e('Date', 'gsheetconnector-formidable-forms'); ?></th>
								<th><?php esc_html_e('Error ID', 'gsheetconnector-formidable-forms'); ?></th>
								<th><?php esc_html_e('Code', 'gsheetconnector-formidable-forms'); ?></th>
								<th><?php esc_html_e('Message', 'gsheetconnector-formidable-forms'); ?></th>
								<th><?php esc_html_e('Details', 'gsheetconnector-formidable-forms'); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if (!empty($logs)) : ?>
								<?php foreach ($logs as $log) : ?>
									<tr>
										<td><?php echo esc_html(self::gscfrmdform_format_log_date($log['created_at'])); ?></td>
										<td><?php echo esc_html($log['error_id']); ?></td>
										<td><span class="sb-error-code" data-code="<?php echo esc_attr($log['code']); ?>"><?php echo esc_html($log['code']); ?></span></td>
										<td><?php echo esc_html($log['message']); ?></td>
										<td>
											<?php
											$details = json_decode($log['details'], true);
											$display = '';
											if (json_last_error() === JSON_ERROR_NONE && is_array($details)) {
												if (!empty($details['raw_error']) && is_string($details['raw_error'])) {
													$raw = $details['raw_error'];
													if (false !== strpos($raw, 'message:')) {
														$raw_parts = explode('message:', $raw);
														$display   = trim((string) end($raw_parts));
													} else {
														$display = $raw;
													}
												} else {
													$display = (string) $log['details'];
												}
											} else {
												$display = (string) $log['details'];
											}
											?>
											<div class="gsc-error-details">
												<div class="more-error-display"><?php echo esc_html($display); ?></div>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php else : ?>
								<tr>
									<td colspan="5" class="text-center"><?php esc_html_e('No logs found.', 'gsheetconnector-formidable-forms'); ?></td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
<?php
			wp_enqueue_script(
				'gscfrmd-error-logs-js',
				GSCFRMDFORM_VERSION_URL . 'assets/js/gscfrmd-error-logs.js',
				array('jquery'),
				GSCFRMDFORM_VERSION_VERSION,
				true
			);
		}

		/**
		 * AJAX: log a client-side error.
		 *
		 * @return void
		 */

		public static function log_js_error()
		{
			if (!check_ajax_referer('gscfrmd_js_error_nonce', 'nonce', false)) {
				wp_send_json_error(esc_html__('Invalid security token.', 'gsheetconnector-formidable-forms'), 403);
			}
			if (!self::current_user_can_manage()) {
				wp_send_json_error(esc_html__('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms'), 403);
			}

			$raw_log = isset($_POST['log']) ? sanitize_text_field(wp_unslash($_POST['log'])) : '';
			$log     = array();
			if ('' !== $raw_log) {
				$decoded = json_decode($raw_log, true);
				if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
					$log = $decoded;
				}
			}

			self::log_to_db(
				'js_error',
				isset($log['status']) ? (int) $log['status'] : 400,
				isset($log['message']) ? sanitize_text_field($log['message']) : __('JavaScript Error', 'gsheetconnector-formidable-forms'),
				array(
					'type'    => isset($log['type']) ? sanitize_text_field($log['type']) : 'js',
					'request' => self::get_request_context(),
					'payload' => $log,
				)
			);

			wp_send_json_success();
		}

		/**
		 * AJAX: empty the table.
		 *
		 * @return void
		 */

		public function clear_logs()
		{
			check_ajax_referer('gscfrmd_error_logs_nonce', 'security');
			if (!self::current_user_can_manage()) {
				wp_send_json_error(esc_html__('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms'), 403);
			}
			if (!self::table_exists()) {
				wp_send_json_error(esc_html__('Error log table not found.', 'gsheetconnector-formidable-forms'), 404);
			}

			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Emptying a plugin-owned log table on explicit admin request.
			$wpdb->query("TRUNCATE TABLE {$wpdb->prefix}gscfrmd_error_logs");

			wp_send_json_success(array('message' => esc_html__('Logs are cleared.', 'gsheetconnector-formidable-forms')));
		}

		/**
		 * admin-post: stream the logs as a CSV download.
		 *
		 * @return void
		 */

		public function download_logs()
		{
			if (!self::current_user_can_manage()) {
				wp_die(esc_html__('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms'), 403);
			}
			check_admin_referer('gscfrmd_download_error_logs_nonce');

			$logs = self::get_logs();

			nocache_headers();
			header('Content-Type: text/csv; charset=utf-8');
			header('Content-Disposition: attachment; filename=gscfrmd-error-logs.csv');

			$output = fopen('php://output', 'w');
			if (false === $output) {
				exit;
			}

			fputcsv($output, array('Date', 'Error ID', 'Code', 'Message', 'Details'));
			foreach ($logs as $log) {
				fputcsv($output, array(
					self::gscfrmdform_format_log_date($log['created_at']),
					$log['error_id'],
					$log['code'],
					$log['message'],
					$log['details'],
				));
			}
			// No fclose() for the php://output stream - PHP closes it on exit,
			// and WP_Filesystem has no API for a write-only output stream.
			exit;
		}
	}
	new gscfrmdform_error_logs();
	add_action('wp_ajax_gscfrmd_log_js_error', array('gscfrmdform_error_logs', 'log_js_error'));
}
