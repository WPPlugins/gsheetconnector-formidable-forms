<?php

/**
 * System Information page template — GSheetConnector for Formidable Forms (free).
 *
 * Displays plugin auth status, WordPress/server/database details, theme info,
 * active plugins, WordPress constants, filesystem permissions, and the debug
 * error log. Rendered by the "System Status" tab.
 *
 * @package GSheetConnector_For_Formidable
 * @since   1.1.8
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit();
}

if (!function_exists('gscfrmdform_format_debug_log_date')) {
	/**
	 * Format a debug.log timestamp (always written in UTC by WordPress) in the
	 * site's configured timezone, matching the plugin error log's date style.
	 *
	 * @param string $gscfrmdform_raw_date Timestamp captured from the log line, e.g. "28-Jul-2026 12:17:05 UTC".
	 * @return string
	 */
	function gscfrmdform_format_debug_log_date($gscfrmdform_raw_date)
	{
		$gscfrmdform_raw_date = trim(str_replace(' UTC', '', (string) $gscfrmdform_raw_date));

		if ('' === $gscfrmdform_raw_date) {
			return '';
		}

		if (class_exists('gscfrmdform_error_logs')) {
			return gscfrmdform_error_logs::gscfrmdform_format_log_date($gscfrmdform_raw_date);
		}

		$gscfrmdform_timestamp = strtotime($gscfrmdform_raw_date . ' UTC');

		if (false === $gscfrmdform_timestamp) {
			return $gscfrmdform_raw_date;
		}

		return wp_date(get_option('date_format') . ' ' . get_option('time_format'), $gscfrmdform_timestamp)
			. ' (' . wp_timezone_string() . ')';
	}
}

// =========================
// ROLE / ACCESS CHECK
// =========================
if (!current_user_can('manage_options')) {
	wp_die(esc_html__('You do not have permission to access this page.', 'gsheetconnector-formidable-forms'));
}

if (!function_exists('get_plugin_data')) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

// =========================
// AUTH METHOD & EMAIL
// =========================
// The free plugin supports only the "Existing Client / Secret Key (Auto Setup)" method.
$gscfrmdform_plugin_version    = defined('GSCFRMDFORM_VERSION_VERSION') ? GSCFRMDFORM_VERSION_VERSION : 'N/A';
$gscfrmdform_subscription      = 'FREE';
$gscfrmdform_auth_method       = '0';
$gscfrmdform_verify_status     = get_option('gscfrmdform_verify');
$gscfrmdform_token             = get_option('frmgsc_gs_token');
$gscfrmdform_selected_method   = esc_html__('Existing Client / Secret Key (Auto Setup)', 'gsheetconnector-formidable-forms');
$gscfrmdform_connected_email   = esc_html__('Not Connected', 'gsheetconnector-formidable-forms');
$gscfrmdform_search_permission = 'Denied';
$gscfrmdform_gscpclass         = 'permission-not-given';
$gscfrmdform_plugin_name       = esc_html__('GSheetConnector for Formidable Forms', 'gsheetconnector-formidable-forms');

include_once GSCFRMDFORM_VERSION_ROOT . '/lib/google-sheets.php';

if (!empty($gscfrmdform_token) && 'valid' === $gscfrmdform_verify_status && class_exists('GSCFRMDFORM_Lib')) {
	try {
		$gscfrmdform_google_sheet = new GSCFRMDFORM_Lib();
		$gscfrmdform_email_account = $gscfrmdform_google_sheet->gsheet_print_google_account_email();
	} catch (Exception $gscfrmdform_e) {
		$gscfrmdform_email_account = '';
	}

	if (!empty($gscfrmdform_email_account)) {
		$gscfrmdform_connected_email   = esc_html($gscfrmdform_email_account);
		$gscfrmdform_search_permission = 'Granted';
		$gscfrmdform_gscpclass         = 'permission-given';
	}
}
?>
<div class="gsc-settings-card">
	<div class="wrap w-100 m-0">
		<div class="gscff-info-container inner-wrap w-100 bg-white p-40">
			<div class="gscff-info-container">
				<div class="heading mt-0"><?php esc_html_e('System Information', 'gsheetconnector-formidable-forms'); ?></div>
				<p><?php esc_html_e('View detailed information about your plugin, server, and WordPress setup for troubleshooting and support.', 'gsheetconnector-formidable-forms'); ?></p>
				<div class="text-right d-flex justify-end">
					<button class="btn btn-primary d-flex align-center gap-10 gscf7-copy-icon" id="copy-system-info-pro">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<rect x="9" y="9" width="13" height="13" rx="2" stroke="currentColor" stroke-width="2"></rect>
							<rect x="2" y="2" width="13" height="13" rx="2" stroke="currentColor" stroke-width="2"></rect>
						</svg>
						<?php esc_html_e('Copy System Info', 'gsheetconnector-formidable-forms'); ?>
					</button>
				</div>

				<div class="system-statuswc">

					<!-- ===== GSheetConnector ===== -->
					<div class="mb-20 mt-20">
						<button id="gsfrmd-show-info-button" class="info-button">
							<?php esc_html_e('GSheetConnector', 'gsheetconnector-formidable-forms'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<table>
							<tr>
								<td><?php esc_html_e('Plugin name', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table"><?php echo esc_html($gscfrmdform_plugin_name); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Plugin Version', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table"><?php echo esc_html($gscfrmdform_plugin_version); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Plugin Subscription Plan', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table free-green"><?php echo esc_html($gscfrmdform_subscription); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Integration Method', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html($gscfrmdform_selected_method); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Connected Email Account', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html($gscfrmdform_connected_email); ?></td>
							</tr>
							<?php if ($gscfrmdform_auth_method !== '2') : ?>
								<tr>
									<td><?php esc_html_e('Google Drive Permission', 'gsheetconnector-formidable-forms'); ?></td>
									<td class="<?php echo esc_attr($gscfrmdform_gscpclass); ?>"><?php echo esc_html($gscfrmdform_search_permission); ?></td>
								</tr>
								<tr>
									<td><?php esc_html_e('Google Sheet Permission', 'gsheetconnector-formidable-forms'); ?></td>
									<td class="<?php echo esc_attr($gscfrmdform_gscpclass); ?>"><?php echo esc_html($gscfrmdform_search_permission); ?></td>
								</tr>
							<?php endif; ?>
						</table>
					</div>

					<!-- ===== WordPress Info ===== -->
					<div class="mb-20 mt-20">
						<button id="gsfrmd-show-wordpress-info-button" class="info-button">
							<?php esc_html_e('WordPress Info', 'gsheetconnector-formidable-forms'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="wordpress-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<table>
							<tr>
								<td><?php esc_html_e('Version', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table"><?php echo esc_html(get_bloginfo('version')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Site Language', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(get_bloginfo('language')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Debug Mode', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table info-name-yellow"><?php echo WP_DEBUG ? esc_html__('Enabled', 'gsheetconnector-formidable-forms') : esc_html__('Disabled', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Home URL', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table"><?php echo esc_url(get_home_url()); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Site URL', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table"><?php echo esc_url(get_site_url()); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Permalink Structure', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(get_option('permalink_structure')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Is this site using HTTPS?', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo is_ssl() ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Is this a multisite?', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo is_multisite() ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Can anyone register on this site?', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo get_option('users_can_register') ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Is this site discouraging search engines?', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo get_option('blog_public') ? esc_html__('No', 'gsheetconnector-formidable-forms') : esc_html__('Yes', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Default Comment Status', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(get_option('default_comment_status')); ?></td>
							</tr>
							<?php
							// Determine environment type from the visiting server IP.
							$gscfrmdform_server_ip = '';
							if (isset($_SERVER['REMOTE_ADDR'])) {
								$gscfrmdform_server_ip = filter_var(wp_unslash($_SERVER['REMOTE_ADDR']), FILTER_VALIDATE_IP) ?: '';
							}
							$gscfrmdform_environment_type = ('127.0.0.1' === $gscfrmdform_server_ip || '::1' === $gscfrmdform_server_ip) ? 'localhost' : 'production';
							$gscfrmdform_user_count       = count_users();
							?>
							<tr>
								<td><?php esc_html_e('Environment Type', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table info-name-yellow"><?php echo esc_html($gscfrmdform_environment_type); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('User Count', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html((string) $gscfrmdform_user_count['total_users']); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Communication with WordPress.org', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo get_option('blog_publicize') ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
						</table>
					</div>

					<!-- ===== Active Theme ===== -->
					<?php $gscfrmdform_active_theme = wp_get_theme(); ?>
					<div class="mb-20 mt-20">
						<button id="gsfrmd-show-active-info-button" class="info-button">
							<?php esc_html_e('Active Theme', 'gsheetconnector-formidable-forms'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="active-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<table>
							<tr>
								<td><?php esc_html_e('Name', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html($gscfrmdform_active_theme->get('Name')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Version', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html($gscfrmdform_active_theme->get('Version')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Author', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo wp_kses_post($gscfrmdform_active_theme->get('Author')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Author Website', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_url($gscfrmdform_active_theme->get('AuthorURI')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Theme Directory Location', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html($gscfrmdform_active_theme->get_template_directory()); ?></td>
							</tr>
						</table>
					</div>

					<!-- ===== Network Active Plugins (Multisite only) ===== -->
					<?php
					if (is_multisite()) :
						$gscfrmdform_network_active_plugins = get_site_option('active_sitewide_plugins', array());
						if (!empty($gscfrmdform_network_active_plugins)) :
					?>
							<div class="mb-20 mt-20">
								<button id="show-netplug-info-button" class="info-button">
									<?php esc_html_e('Network Active Plugins', 'gsheetconnector-formidable-forms'); ?>
									<span class="dashicons dashicons-arrow-down"></span>
								</button>
							</div>
							<div id="netplug-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
								<table>
									<?php
									foreach ($gscfrmdform_network_active_plugins as $gscfrmdform_plugin => $gscfrmdform_np_plugin_data) :
										$gscfrmdform_np_plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $gscfrmdform_plugin);
									?>
										<tr>
											<td><?php echo esc_html($gscfrmdform_np_plugin_data['Name']); ?></td>
											<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html($gscfrmdform_np_plugin_data['Version']); ?></td>
										</tr>
									<?php endforeach; ?>
								</table>
							</div>
					<?php
						endif;
					endif;
					?>

					<!-- ===== Active Plugins ===== -->
					<div class="mb-20 mt-20">
						<button id="gsfrmd-show-acplug-info-button" class="info-button">
							<?php
							$gscfrmdform_active_plugins_count = count(get_option('active_plugins', array()));
							/* translators: %d: number of active plugins. */
							printf(esc_html__('Active Plugins (%d)', 'gsheetconnector-formidable-forms'), (int) $gscfrmdform_active_plugins_count);
							?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="acplug-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<?php
						$gscfrmdform_server_software = '';
						if (isset($_SERVER['SERVER_SOFTWARE'])) {
							$gscfrmdform_server_software = sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE']));
						}

						if (!function_exists('get_plugins')) {
							require_once ABSPATH . 'wp-admin/includes/plugin.php';
						}

						$gscfrmdform_active_plugins_data = array();
						$gscfrmdform_active_plugins      = get_option('active_plugins', array());

						foreach ($gscfrmdform_active_plugins as $gscfrmdform_plugin) {
							$gscfrmdform_plugin_info                             = get_plugin_data(WP_PLUGIN_DIR . '/' . $gscfrmdform_plugin);
							$gscfrmdform_active_plugins_data[$gscfrmdform_plugin] = array(
								'name'    => $gscfrmdform_plugin_info['Name'],
								'version' => $gscfrmdform_plugin_info['Version'],
								'count'   => 0,
							);
						}

						$gscfrmdform_all_plugins = get_plugins();
						foreach ($gscfrmdform_all_plugins as $gscfrmdform_plugin_file => $gscfrmdform_plugin_info) {
							if (array_key_exists($gscfrmdform_plugin_file, $gscfrmdform_active_plugins_data)) {
								++$gscfrmdform_active_plugins_data[$gscfrmdform_plugin_file]['count'];
							}
						}

						uasort(
							$gscfrmdform_active_plugins_data,
							function ($a, $b) {
								return $b['count'] - $a['count'];
							}
						);
						?>
						<table>
							<?php foreach ($gscfrmdform_active_plugins_data as $gscfrmdform_plugin_info) : ?>
								<tr>
									<td><?php echo esc_html($gscfrmdform_plugin_info['name']); ?></td>
									<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html($gscfrmdform_plugin_info['version']); ?></td>
								</tr>
							<?php endforeach; ?>
							<?php if ($gscfrmdform_active_plugins_count == 0) {
								echo esc_html__('No one plugins Activated', 'gsheetconnector-formidable-forms');
							} ?>
						</table>
					</div>
					<!-- ===== Inactive Plugins ===== -->
					<?php
					if (! function_exists('get_plugins')) {
						require_once ABSPATH . 'wp-admin/includes/plugin.php';
					}

					$gscfrmdform_inactive_plugins = array();
					$gscfrmdform_active_list      = (array) get_option('active_plugins', array());
					$gscfrmdform_network_list     = is_multisite() ? array_keys((array) get_site_option('active_sitewide_plugins', array())) : array();

					foreach (get_plugins() as $gscfrmdform_plugin_file => $gscfrmdform_plugin_info) {
						if (in_array($gscfrmdform_plugin_file, $gscfrmdform_active_list, true) || in_array($gscfrmdform_plugin_file, $gscfrmdform_network_list, true)) {
							continue;
						}
						$gscfrmdform_inactive_plugins[$gscfrmdform_plugin_file] = array(
							'name'    => $gscfrmdform_plugin_info['Name'],
							'version' => $gscfrmdform_plugin_info['Version'],
						);
					}

					uasort(
						$gscfrmdform_inactive_plugins,
						function ($a, $b) {
							return strcasecmp($a['name'], $b['name']);
						}
					);
					$gscfrmdform_inactive_plugins_count = count($gscfrmdform_inactive_plugins);
					?>
					<div class="mb-20 mt-20">
						<button id="show-inplug-info-button" class="info-button">
							<?php esc_html_e('Inactive Plugins', 'gsheetconnector-formidable-forms'); ?>
							(<?php echo esc_html($gscfrmdform_inactive_plugins_count); ?>)
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="inplug-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<?php if (0 === $gscfrmdform_inactive_plugins_count) : ?>
							<p><?php esc_html_e('No inactive plugins.', 'gsheetconnector-formidable-forms'); ?></p>
						<?php else : ?>
							<table>
								<?php foreach ($gscfrmdform_inactive_plugins as $gscfrmdform_plugin_data) : ?>
									<tr>
										<td><?php echo esc_html($gscfrmdform_plugin_data['name']); ?></td>
										<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html($gscfrmdform_plugin_data['version']); ?></td>
									</tr>
								<?php endforeach; ?>
							</table>
						<?php endif; ?>
					</div>
					<!-- ===== Server ===== -->
					<div class="mb-20 mt-20">
						<button id="gsfrmd-show-server-info-button" class="info-button">
							<?php esc_html_e('Server', 'gsheetconnector-formidable-forms'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="server-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<p><?php esc_html_e("The options shown below relate to your server setup. If changes are required, you may need your web host's assistance.", 'gsheetconnector-formidable-forms'); ?></p>
						<table>
							<tr>
								<td><?php esc_html_e('Server Architecture', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(php_uname('s')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Web Server', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html($gscfrmdform_server_software); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP Version', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html(phpversion()); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP SAPI', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(php_sapi_name()); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP Max Input Variables', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(ini_get('max_input_vars')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP Time Limit', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600">
									<?php
									/* translators: %d: number of seconds */
									echo esc_html(sprintf(__('%d seconds', 'gsheetconnector-formidable-forms'), (int) ini_get('max_execution_time')));
									?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP Memory Limit', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(ini_get('memory_limit')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Max Input Time', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600">
									<?php
									/* translators: %d: number of seconds */
									echo esc_html(sprintf(__('%d seconds', 'gsheetconnector-formidable-forms'), (int) ini_get('max_input_time')));
									?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Upload Max Filesize', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(ini_get('upload_max_filesize')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP Post Max Size', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(ini_get('post_max_size')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('cURL Version', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600">
									<?php
									$gscfrmdform_curl_version = function_exists('curl_version') ? curl_version() : array();
									echo esc_html(isset($gscfrmdform_curl_version['version']) ? $gscfrmdform_curl_version['version'] : __('Not Installed', 'gsheetconnector-formidable-forms'));
									?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Is SUHOSIN Installed?', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo extension_loaded('suhosin') ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Is the Imagick Library Available?', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo extension_loaded('imagick') ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Are Pretty Permalinks Supported?', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo get_option('permalink_structure') ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<?php
							global $gscfrmdform_wp_filesystem;
							if (!function_exists('WP_Filesystem')) {
								require_once ABSPATH . 'wp-admin/includes/file.php';
							}
							WP_Filesystem();
							$gscfrmdform_htaccess_writable = false;
							if ($gscfrmdform_wp_filesystem) {
								$gscfrmdform_htaccess_writable = $gscfrmdform_wp_filesystem->is_writable(ABSPATH . '.htaccess');
							}
							?>
							<tr>
								<td><?php esc_html_e('.htaccess Rules', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo $gscfrmdform_htaccess_writable ? esc_html__('Writable', 'gsheetconnector-formidable-forms') : esc_html__('Non Writable', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Current Time', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(current_time('mysql')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Current UTC Time', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(current_time('mysql', true)); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Current Server Time', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600">
									<?php
									echo esc_html(
										date_i18n(
											get_option('date_format') . ' ' . get_option('time_format'),
											current_time('timestamp')
										)
									);
									?>
								</td>
							</tr>
						</table>
					</div>

					<!-- ===== Database ===== -->
					<div class="mb-20 mt-20">
						<button id="gsfrmd-show-database-info-button" class="info-button">
							<?php esc_html_e('Database', 'gsheetconnector-formidable-forms'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="database-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<?php
						global $wpdb;
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$gscfrmdform_db_server_version = $wpdb->get_var('SELECT VERSION()');
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$gscfrmdform_max_allowed_packet = $wpdb->get_var($wpdb->prepare('SHOW VARIABLES LIKE %s', 'max_allowed_packet'));
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$gscfrmdform_max_connections = $wpdb->get_var($wpdb->prepare('SHOW VARIABLES LIKE %s', 'max_connections'));
						?>
						<table>
							<tr>
								<td><?php esc_html_e('Extension', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600">mysqli</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Server Version', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html($gscfrmdform_db_server_version); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Client Version', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html($wpdb->db_version()); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Database Username', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html(DB_USER); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Database Host', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table info-name-yellow"><?php echo esc_html(DB_HOST); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Database Name', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html(DB_NAME); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Table Prefix', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html($wpdb->prefix); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Database Charset', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html($wpdb->charset); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Database Collation', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html($wpdb->collate); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Max Allowed Packet Size', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html($gscfrmdform_max_allowed_packet); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Max Connections Number', 'gsheetconnector-formidable-forms'); ?></td>
								<td class="fw-600"><?php echo esc_html($gscfrmdform_max_connections); ?></td>
							</tr>
						</table>
					</div>

					<!-- ===== WordPress Constants ===== -->
					<div class="mb-20 mt-20">
						<button id="gsfrmd-show-wrcons-info-button" class="info-button">
							<?php esc_html_e('WordPress Constants', 'gsheetconnector-formidable-forms'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="wrcons-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<table>
							<tr>
								<td>ABSPATH</td>
								<td class="fw-600"><?php echo esc_html(ABSPATH); ?></td>
							</tr>
							<tr>
								<td>WP_HOME</td>
								<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_url(home_url()); ?></td>
							</tr>
							<tr>
								<td>WP_SITEURL</td>
								<td class="fw-600"><?php echo esc_url(site_url()); ?></td>
							</tr>
							<tr>
								<td>WP_CONTENT_DIR</td>
								<td class="fw-600"><?php echo esc_html(WP_CONTENT_DIR); ?></td>
							</tr>
							<tr>
								<td>WP_PLUGIN_DIR</td>
								<td class="fw-600"><?php echo esc_html(WP_PLUGIN_DIR); ?></td>
							</tr>
							<tr>
								<td>WP_MEMORY_LIMIT</td>
								<td class="fw-600"><?php echo esc_html(WP_MEMORY_LIMIT); ?></td>
							</tr>
							<tr>
								<td>WP_MAX_MEMORY_LIMIT</td>
								<td class="fw-600"><?php echo esc_html(WP_MAX_MEMORY_LIMIT); ?></td>
							</tr>
							<tr>
								<td>WP_DEBUG</td>
								<td class="fw-600"><?php echo (defined('WP_DEBUG') && WP_DEBUG) ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td>WP_DEBUG_DISPLAY</td>
								<td class="fw-600"><?php echo (defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY) ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td>SCRIPT_DEBUG</td>
								<td class="fw-600"><?php echo (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td>WP_CACHE</td>
								<td class="fw-600"><?php echo (defined('WP_CACHE') && WP_CACHE) ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td>CONCATENATE_SCRIPTS</td>
								<td class="fw-600"><?php echo (defined('CONCATENATE_SCRIPTS') && CONCATENATE_SCRIPTS) ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td>COMPRESS_SCRIPTS</td>
								<td class="fw-600"><?php echo (defined('COMPRESS_SCRIPTS') && COMPRESS_SCRIPTS) ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td>COMPRESS_CSS</td>
								<td class="fw-600"><?php echo (defined('COMPRESS_CSS') && COMPRESS_CSS) ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td>WP_ENVIRONMENT_TYPE</td>
								<td class="fw-600"><?php echo esc_html(function_exists('wp_get_environment_type') ? wp_get_environment_type() : 'production'); ?></td>
							</tr>
							<tr>
								<td>WP_DEVELOPMENT_MODE</td>
								<td class="fw-600"><?php echo (defined('WP_DEVELOPMENT_MODE') && WP_DEVELOPMENT_MODE) ? esc_html__('Yes', 'gsheetconnector-formidable-forms') : esc_html__('No', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
							<tr>
								<td>DB_CHARSET</td>
								<td class="fw-600"><?php echo esc_html(DB_CHARSET); ?></td>
							</tr>
							<tr>
								<td>DB_COLLATE</td>
								<td class="fw-600"><?php echo esc_html(DB_COLLATE); ?></td>
							</tr>
						</table>
					</div>

					<!-- ===== Filesystem Permission ===== -->
					<div class="mb-20 mt-20">
						<button id="gsfrmd-show-ftps-info-button" class="info-button">
							<?php esc_html_e('Filesystem Permission', 'gsheetconnector-formidable-forms'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="ftps-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<p><?php esc_html_e('Shows whether WordPress is able to write to the directories it needs access to.', 'gsheetconnector-formidable-forms'); ?></p>
						<?php
						global $wp_filesystem;
						if (! function_exists('WP_Filesystem')) {
							require_once ABSPATH . 'wp-admin/includes/file.php';
						}
						WP_Filesystem();

						$gscfrmdform_upload_dir = wp_upload_dir();

						$gscfrmdform_paths = array(
							esc_html__('The main WordPress directory', 'gsheetconnector-formidable-forms') => ABSPATH,
							esc_html__('The wp-content directory', 'gsheetconnector-formidable-forms')     => WP_CONTENT_DIR,
							esc_html__('The uploads directory', 'gsheetconnector-formidable-forms')        => $gscfrmdform_upload_dir['basedir'],
							esc_html__('The plugins directory', 'gsheetconnector-formidable-forms')        => WP_PLUGIN_DIR,
							esc_html__('The themes directory', 'gsheetconnector-formidable-forms')         => get_theme_root(),
						);
						?>
						<table>
							<?php foreach ($gscfrmdform_paths as $gscfrmdform_label => $gscfrmdform_path) :
								$gscfrmdform_writable = $wp_filesystem
									? $wp_filesystem->is_writable($gscfrmdform_path)
									: wp_is_writable($gscfrmdform_path);
							?>
								<tr>
									<td><?php echo esc_html($gscfrmdform_label); ?></td>
									<td><?php echo esc_html($gscfrmdform_path); ?></td>
									<td class="fw-600">
										<?php echo $gscfrmdform_writable
											? esc_html__('Writable', 'gsheetconnector-formidable-forms')
											: esc_html__('Not Writable', 'gsheetconnector-formidable-forms'); ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</table>
					</div>

				</div><!-- .system-statuswc -->

				<div class="gsc-copy-msg d-none"><?php esc_html_e('Copied successfully.', 'gsheetconnector-formidable-forms'); ?></div>
			</div>
		</div>

		<!-- ===== Debug Log ===== -->
		<?php
		$gscfrmdform_debug_log_file = WP_CONTENT_DIR . '/debug.log';
		$gscfrmdform_log_lines      = file_exists($gscfrmdform_debug_log_file)
			? file($gscfrmdform_debug_log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)
			: array();
		$gscfrmdform_log_rows       = array();

		if (!empty($gscfrmdform_log_lines)) {
			foreach (array_reverse($gscfrmdform_log_lines) as $gscfrmdform_line) {
				if (count($gscfrmdform_log_rows) >= 100) {
					break;
				}

				if (!preg_match('/\[(.*?)\]\s(.*?):\s(.*)/', $gscfrmdform_line, $gscfrmdform_matches)) {
					continue;
				}

				$gscfrmdform_message = $gscfrmdform_matches[3];
				$gscfrmdform_file    = '-';

				if (preg_match('/in (.*?) on line/', $gscfrmdform_message, $gscfrmdform_file_match)) {
					$gscfrmdform_file = $gscfrmdform_file_match[1];
				}

				$gscfrmdform_log_rows[] = array(
					'date'    => gscfrmdform_format_debug_log_date($gscfrmdform_matches[1]),
					'type'    => str_replace('PHP ', '', $gscfrmdform_matches[2]),
					'message' => $gscfrmdform_message,
					'file'    => $gscfrmdform_file,
				);
			}
		}
		?>
		<div class="system-error shadow-box mt-40 p-30">
			<div class="error-container">
				<div class="error-log-head flex-wrap gap-20">
					<div class="heading mt-0 mb-0"><?php esc_html_e('Debug Log', 'gsheetconnector-formidable-forms'); ?></div>
					<?php if (!empty($gscfrmdform_log_rows)) : ?>
						<div class="errorlog-button-list">
							<span class="errorlog-loading"></span>
							<button type="button" class="button btn-logs clear-content-logs-frm">
								<?php esc_html_e('Clear Logs', 'gsheetconnector-formidable-forms'); ?>
							</button>
							<button type="button" class="button button-primary" id="gscfrmdform-csv-info">
								<?php esc_html_e('Download CSV', 'gsheetconnector-formidable-forms'); ?>
							</button>
							<button type="button" class="button btn-logs" id="gscfrmdform-copy-logs-info">
								<?php esc_html_e('Copy Logs', 'gsheetconnector-formidable-forms'); ?>
							</button>
							<div class="gsdf-gsc-copy-msg d-none"><?php esc_html_e('Copied successfully.', 'gsheetconnector-formidable-forms'); ?></div>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<!-- Nonce used by the "Clear Logs" AJAX action. -->
			<?php wp_nonce_field('gs-ajax-nonce', 'gs-ajax-nonce'); ?>

			<div style="max-height:500px; overflow:auto;">
				<table class="widefat striped mt-30">
					<thead>
						<tr>
							<th><?php esc_html_e('Date', 'gsheetconnector-formidable-forms'); ?></th>
							<th><?php esc_html_e('Type', 'gsheetconnector-formidable-forms'); ?></th>
							<th><?php esc_html_e('Message', 'gsheetconnector-formidable-forms'); ?></th>
							<th><?php esc_html_e('File', 'gsheetconnector-formidable-forms'); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if (!empty($gscfrmdform_log_rows)) : ?>
							<?php foreach ($gscfrmdform_log_rows as $gscfrmdform_log_row) : ?>
								<tr>
									<td><?php echo esc_html($gscfrmdform_log_row['date']); ?></td>
									<td><?php echo esc_html($gscfrmdform_log_row['type']); ?></td>
									<td><?php echo esc_html($gscfrmdform_log_row['message']); ?></td>
									<td><?php echo esc_html($gscfrmdform_log_row['file']); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php else : ?>
							<tr>
								<td colspan="4" class="text-center"><?php esc_html_e('No error logs found.', 'gsheetconnector-formidable-forms'); ?></td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>