<?php

/**
 * Plugin Name:  GSheetConnector For Formidable Forms
 * Plugin URI: https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro
 * Description:  Send your Formidable Forms data to your Google Sheets spreadsheet.
 * Author:       GSheetConnector
 * Author URI:   https://www.gsheetconnector.com/
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Version:      2.1.2
 * Text Domain:  gsheetconnector-formidable-forms
 * Domain Path: /languages
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires Plugins: formidable
 */

add_filter('doing_it_wrong_trigger_error', '__return_false');
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit;
}
if (GSCFRMDFORM_Main::gscfrmdform_is_pugin_active('GSCFRMDFORM_Main_Pro')) {
	return;
}
if (function_exists('is_plugin_active') && is_plugin_active('gsheetconnector-formidable-forms/gsheetconnector-formidable-forms.php')) {
	if (!function_exists('gscfrmd_fs')) {
		/**
		 * Helper for easy access to the Freemius SDK instance.
		 *
		 * @return Freemius
		 */
		function gscfrmd_fs()
		{
			global $gscfrmd_fs;

			if (!isset($gscfrmd_fs)) {
				// Include Freemius SDK.
				require_once dirname(__FILE__) . '/lib/vendor/freemius/start.php';

				$gscfrmd_fs = fs_dynamic_init(array(
					'id'                  => '14964',
					'slug'                => 'gsheetconnector-formidable-forms',
					'premium_slug'        => 'gsheetconnector-for-formidable-forms-premium',
					'type'                => 'plugin',
					'public_key'          => 'pk_06ccb5af830e734f40245361e1abc',
					'is_premium'          => false,
					'has_addons'          => false,
					'has_paid_plans'      => false,
					'is_org_compliant'    => true,
					'menu'                => array(
						'slug'           => 'formidable-form-google-sheet-config',
						'first-path'     => 'admin.php?page=formidable-form-google-sheet-config',
						'account'        => false,
						'support'        => false,
					),
				));
			}
			return $gscfrmd_fs;
		}
		// Init Freemius.
		gscfrmd_fs();
		// Signal that SDK was initiated.
		do_action('gscfrmd_fs_loaded');
	}
}
define('GSCFRMDFORM_VERSION_VERSION', '2.1.2');
define('GSCFRMDFORM_VERSION_DB_VERSION', '2.1.2');
define('GSCFRMDFORM_VERSION_ROOT', __DIR__);
define('GSCFRMDFORM_VERSION_URL', plugins_url('/', __FILE__));
define('GSCFRMDFORM_VERSION_BASE_FILE', basename(__DIR__) . '/gsheetconnector-formidable-forms.php');
define('GSCFRMDFORM_VERSION_BASE_NAME', plugin_basename(__FILE__));
define('GSCFRMDFORM_VERSION_PATH', plugin_dir_path(__FILE__)); // use for include files to other files.
define('GSCFRMDFORM_VERSION_PRODUCT_NAME', 'GSheetConnector Formidable Forms');
define('GSCFRMDFORM_LOAD_TEXTDOMAIN', 'gsheetconnector-formidable-forms');
define('GSCFRMDFORM_VERSION_API_URL', 'https://oauth.gsheetconnector.com/api-cred.php');
define('GSCFRMDFORM_VERSION_CURRENT_THEME', get_stylesheet_directory());
/*
 * include utility classes
 */

if (is_plugin_active('gsheetconnector-formidable-forms-pro/gsheetconnector-formidable-forms-pro.php')) {
	return;
}
if (!class_exists('Gscfrmdform_Credential_Crypto')) {
	include GSCFRMDFORM_VERSION_ROOT . '/includes/class-gscfrmdform-credential-crypto.php';
}
// One-time encryption of Existing Method credentials saved as plaintext by older versions.
add_action('plugins_loaded', array('Gscfrmdform_Credential_Crypto', 'maybe_migrate_credentials_encryption'));
if (!class_exists('Gscfrmdform_Connector_Free_Utility')) {
	include GSCFRMDFORM_VERSION_ROOT . '/includes/class-formidable-form-utility.php';
	// $gscfrmdform_integration = new Gscfrmdform_Connector_Free_Utility();
	Gscfrmdform_Connector_Free_Utility::register_last_email_hooks();
}
if (!class_exists('FormidableForms_Extensions')) {
	include GSCFRMDFORM_VERSION_ROOT . '/includes/pages/extensions/gs-formidableforms-extension-service.php';
}
add_action('formidable_forms_loaded', 'gscfrmdform_integration_process');



/**
 * Include Integration Page
 */
function gscfrmdform_integration_process()
{
	require_once plugin_dir_path(__FILE__) . 'includes/class-formidable-forms-integration.php';
}
require_once GSCFRMDFORM_VERSION_ROOT . '/lib/google-sheets.php';
require_once GSCFRMDFORM_VERSION_ROOT . '/includes/class-gsfrmd-error-logs.php';
require_once GSCFRMDFORM_VERSION_ROOT . '/includes/class-gsfrmd-feed-db.php';
require_once GSCFRMDFORM_VERSION_ROOT . '/includes/class-gsfrmd-privacy.php';
require_once GSCFRMDFORM_VERSION_ROOT . '/includes/class-gsfrmd-entries-analytics.php';
// Webhook feeds (storage, AJAX handlers, sending on form submission).
require_once GSCFRMDFORM_VERSION_ROOT . '/includes/webhook/class-gsfrmd-free-webhook.php';
GSFRMD_Free_Webhook::instance();
// Feed import / export.
require_once GSCFRMDFORM_VERSION_ROOT . '/includes/class-gsfrmd-free-feed-import-export.php';
GSFRMD_Free_Feed_Import_Export::register();
if (is_admin()) {
	require_once GSCFRMDFORM_VERSION_ROOT . '/includes/pages/gsfrmd-free-global-notices.php';
}

/**
 * Main class GSC FORMS
 *
 * @since 1.0
 */
class GSCFRMDFORM_Main
{
	/**
	 * Register every admin hook, AJAX endpoint and activation/uninstall hook
	 * the plugin needs.
	 *
	 * @since 1.0
	 */
	public function __construct()
	{

		// verify the spreadsheet connection
		add_action('wp_ajax_verify_frmdforms_gs_integation', array($this, 'verify_frmdforms_gs_integation'));

		// activation n deactivation ajax call
		add_action('wp_ajax_deactivate_wp_integation', array($this, 'deactivate_wp_integation'));
		// run upgradation
		add_action('admin_init', array($this, 'run_on_upgrade'));

		add_action('admin_menu', array($this, 'frm_admin_page'), 20);

		//Save integration method using ajax
		add_action('wp_ajax_save_method_api_gscfrmdform', array($this, 'save_method_api_gscfrmdform'));

		// clear debug log data
		add_action('wp_ajax_gscfrmd_forms_clear_logs', array($this, 'gscfrmd_forms_clear_logs'));

		// run on activation of plugin.
		register_activation_hook(__FILE__, array($this, 'gscfrmdform_activate'));

		// one-time redirect to the Dashboard tab right after activation.
		add_action('admin_init', array($this, 'gscfrmd_activation_redirect'));

		// run on deactivation of plugin.
		register_deactivation_hook(__FILE__, array($this, 'gscfrmdform_deactivate'));

		// run on uninstall.
		register_uninstall_hook(__FILE__, array('GSCFRMDFORM_Main', 'gscfrmdform_uninstall'));

		// validate is Formidable forms plugin exist.
		add_action('admin_init', array($this, 'validate_parent_plugin_exists'));

		// Display widget to dashboard.
		add_action('wp_dashboard_setup', array($this, 'add_gscfrmdform_summary_widget'));

		// clear debug logs method using ajax for system status tab.
		add_action('wp_ajax_gscfrmdform_clear_debug_logs', array($this, 'gscfrmdform_clear_debug_logs'));

		// create / upgrade the database-backed error-log table on admin load.
		if (class_exists('gscfrmdform_error_logs')) {
			add_action('admin_init', array('gscfrmdform_error_logs', 'gscfrmd_maybe_create_table'));
		}

		// create / upgrade the custom feed tables + run the postmeta migration.
		if (class_exists('GSFRMD_Feed_DB')) {
			add_action('admin_init', array('GSFRMD_Feed_DB', 'gsfrm_maybe_run'));
		}

		// persist the "Delete Plugin Data on Uninstall" toggle (Settings -> General Settings).
		add_action('wp_ajax_gsfrm_save_uninstall_settings_ajax', array($this, 'gsfrm_save_uninstall_settings_ajax'));

		// load the js and css files.
		add_action('init', array($this, 'load_css_and_js_files'));

		// load the classes
		add_action('init', array($this, 'load_all_classes'));

		// Add custom link for our plugin.
		add_filter('plugin_action_links_' . GSCFRMDFORM_VERSION_BASE_NAME, array($this, 'gscfrmdform_plugin_action_links'));

		// For register action in FF form.
		add_filter('frm_registered_form_actions', array($this, 'gscfrmdform_register_actions'));

		// Add Feed
		add_action('wp_ajax_save_formidable_feed', array($this, 'save_formidable_feed'));

		// Delete Feed
		add_action('wp_ajax_delete_feed', array($this, 'delete_feed'));

		// Toggle a feed's active / inactive status (Form Feeds list).
		add_action('wp_ajax_gscfrmd_toggle_feed_status', array($this, 'gscfrmd_toggle_feed_status'));

		// Dismiss the "upgrade to Pro" header notice bar.
		add_action('wp_ajax_gscfrmd_dismiss_pro_notice', array($this, 'gscfrmd_dismiss_pro_notice'));

		// Notification slider: permanently dismiss / snooze an individual slide.
		add_action('wp_ajax_gscfrmd_dismiss_notice', array($this, 'gscfrmd_dismiss_notice'));
		add_action('wp_ajax_gscfrmd_snooze_notice', array($this, 'gscfrmd_snooze_notice'));

		// form feed settings sheet details save in table
		add_action('admin_init', array($this, 'execute_post_data'));
		add_action('admin_notices', array($this, 'formidable_success_notice'));

		add_filter('plugin_action_links_' . GSCFRMDFORM_VERSION_BASE_NAME, [$this, 'plugin_action_links']);

		add_action('admin_init', array($this, 'gsfrmd_ensure_site_setup'));
		add_action('wp_initialize_site', array($this, 'gsfrmd_setup_new_site'), 99, 1);
	}

	/**
	 * Add function to check plugins is Activate or not
	 * @param string $class of plugins main class .
	 * @return true/false    *
	 * @since 1.0.15
	 */
	public static function gscfrmdform_is_pugin_active($class)
	{
		if (class_exists($class)) {
			return true;
		}
		return false;
	}

	/**
	 * Public readiness check for the custom feed DB tables used by manual feed
	 * configuration saves.
	 *
	 * @return bool
	 */
	public function is_feed_db_ready()
	{
		if (!class_exists('GSFRMD_Feed_DB')) {
			return false;
		}

		return GSFRMD_Feed_DB::gsfrm_instance()->gsfrm_tables_ready();
	}

	/**
	 * Plugin action links.
	 *
	 * Adds action links to the plugin list table
	 *
	 * Fired by `plugin_action_links` filter.
	 *
	 * @since 1.0.0
	 * @access public
	 *
	 * @param array $links An array of plugin action links.
	 *
	 * @return array An array of plugin action links.
	 */
	public function plugin_action_links($links)
	{
		// Define the text for the "Get Pro" link
		$go_pro_text = esc_html__('Upgrade to Pro', 'gsheetconnector-formidable-forms');

		// Check if the Pro version of the plugin is installed and activated
		if (is_plugin_active('gsheetconnector-formidable-forms-pro/gsheetconnector-formidable-forms-pro.php')) {
			// If Pro version is active, return the links without adding the "Get Pro" link
			return $links;
		}

		// Add the action link to the plugin page with green color styling
		$links['go_pro'] = sprintf(
			'<a href="%s" target="_blank" class="gsheetconnector-pro-link" style="color: green; ">%s</a>',
			esc_url('https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro'),
			$go_pro_text
		);

		return $links;
	}
	/**
	 * Add Sub Menu in Formidable Forms
	 *
	 * @return singleton instance of Gscfrmdform_Connector_Free_Utility
	 */
	public function frm_admin_page()
	{
		$current_role = Gscfrmdform_Connector_Free_Utility::instance()->get_current_user_role();
		$gs_roles = get_option('gs_formidable_page_roles_setting');
		if ((is_array($gs_roles) && array_key_exists($current_role, $gs_roles)) || $current_role === 'administrator') {
			add_submenu_page('formidable', __('Google Sheets', 'gsheetconnector-formidable-forms'), __('Google Sheets', 'gsheetconnector-formidable-forms'), $current_role, 'formidable-form-google-sheet-config', array($this, 'formidableforms_google_sheet_config'));
		}
	}

	/**
	 * Setting Page
	 */
	public function formidableforms_google_sheet_config()
	{
		include GSCFRMDFORM_VERSION_PATH . 'includes/pages/formidable-gs-setting-info.php';
	}

	/**
	 * Save feed settings in the database.
	 *
	 * @since 1.0.0
	 */
	public function execute_post_data()
	{
		try {

			if (isset($_POST['execute-edit-feed-formidable'])) {
				$notice_key = 'gscfrmd_feed_saved_' . get_current_user_id();

				// Nonce check
				if (
					!isset($_POST['gs-ajax-nonce']) ||
					!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['gs-ajax-nonce'])), 'gs-ajax-nonce')
				) {
					wp_die('Invalid nonce');
				}
				if (!is_user_logged_in() || !current_user_can('edit_posts')) {
					echo 'You do not have permission to edit feeds.';
					exit;
				}

				// Get the feed ID and form ID from the form, ensuring unslash and sanitize.
				$feed_id = isset($_POST['feed_id']) ? sanitize_text_field(wp_unslash($_POST['feed_id'])) : '';
				$form_id = isset($_POST['form_id']) ? sanitize_text_field(wp_unslash($_POST['form_id'])) : '';

				// Get custom sheet and tab names, with unslash and sanitize
				$sheet_name_custom = isset($_POST['formidable-gs']['sheet-name-custom']) ? sanitize_text_field(wp_unslash($_POST['formidable-gs']['sheet-name-custom'])) : '';
				$tab_name_custom = isset($_POST['formidable-gs']['sheet-tab-name-custom']) ? sanitize_text_field(wp_unslash($_POST['formidable-gs']['sheet-tab-name-custom'])) : '';
				$sheet_id_custom = isset($_POST['formidable-gs']['sheet-id-custom']) ? sanitize_text_field(wp_unslash($_POST['formidable-gs']['sheet-id-custom'])) : '';
				$tab_id_custom = isset($_POST['formidable-gs']['tab-id-custom']) ? sanitize_text_field(wp_unslash($_POST['formidable-gs']['tab-id-custom'])) : '';

				if ($feed_id === '' || $sheet_name_custom === '' || $sheet_id_custom === '' || $tab_name_custom === '' || $tab_id_custom === '') {
					set_transient($notice_key, 'missing_fields', 30);
					return;
				}
				if (!class_exists('GSFRMD_Feed_DB')) {
					set_transient($notice_key, 'not_ready', 30);
					return;
				}

				$config = array(
					'sheet-name'     => $sheet_name_custom,
					'sheet-id'       => $sheet_id_custom,
					'sheet-tab-name' => $tab_name_custom,
					'tab-id'         => $tab_id_custom,
					'manual-field'   => 'on',
				);

				$saved = GSFRMD_Feed_DB::gsfrm_instance()->save_config((int) $feed_id, $config);
				set_transient($notice_key, $saved ? 'saved' : 'not_ready', 30);
			}
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file("Error saving feed: " . $e->getMessage());
		}
	}

	/**
	 * Show a one-time notice after an edit-feed save attempt - "Settings saved
	 * successfully" on success, or the specific reason it was NOT saved
	 * (execute_post_data() records which via a transient), so a failed save is
	 * never silent.
	 *
	 * @since 1.0
	 */
	public function formidable_success_notice()
	{
		$key    = 'gscfrmd_feed_saved_' . get_current_user_id();
		$status = get_transient($key);
		if (!$status) {
			return;
		}
		delete_transient($key);

		if ('saved' === $status) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html__('Settings saved successfully.', 'gsheetconnector-formidable-forms')
			);
			return;
		}

		$gscfrmd_error_messages = array(
			'missing_fields' => __('Settings were not saved: Sheet Name, Sheet ID, Tab Name and Tab ID are all required.', 'gsheetconnector-formidable-forms'),
			'not_ready'       => __('Settings were not saved: the feed storage was not ready. Please reload this page and try again.', 'gsheetconnector-formidable-forms'),
		);
		$gscfrmd_message = isset($gscfrmd_error_messages[$status])
			? $gscfrmd_error_messages[$status]
			: __('Settings were not saved. Please try again.', 'gsheetconnector-formidable-forms');

		printf(
			'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
			esc_html($gscfrmd_message)
		);
	}

	/**
	 * AJAX: create a new Google Sheets feed for the selected form.
	 *
	 * @since 1.0
	 */
	public function save_formidable_feed()
	{
		// Nonce check
		check_ajax_referer('gs-ajax-nonce', 'security');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms')));
		}

		// Validate required fields
		if (
			!isset($_POST['feed_name'], $_POST['formidableForms']) ||
			empty($_POST['feed_name']) || empty($_POST['formidableForms'])
		) {
			wp_send_json_error('Required fields are missing.');
		}

		// Sanitize input
		$feedName = sanitize_text_field(wp_unslash($_POST['feed_name']));
		$formidableForms = sanitize_text_field(wp_unslash($_POST['formidableForms']));

		if (!class_exists('GSFRMD_Feed_DB')) {
			wp_send_json_error('Feed storage is not ready. Please reload and try again.');
		}

		$created = GSFRMD_Feed_DB::gsfrm_instance()->create_feed($formidableForms, $feedName);

		if (is_wp_error($created)) {
			wp_send_json_error($created->get_error_message());
		}

		wp_send_json_success('Feed has been successfully created.');
	}

	/**
	 * Deleting Feed.
	 *
	 * @since 1.0.0
	 */
	public function delete_feed()
	{
		try {
			check_ajax_referer('gs-ajax-nonce', 'security');

			if (!current_user_can('manage_options')) {
				wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms')));
			}

			// Ensure feed_id exists in the POST data
			if (isset($_POST['feed_id'])) {
				$feedId = intval($_POST['feed_id']);

				if ($feedId && class_exists('GSFRMD_Feed_DB')) {
					GSFRMD_Feed_DB::gsfrm_instance()->delete_feed($feedId);
					echo 'success';
				} else {
					echo 'error';
				}
			} else {
				echo 'No feed_id provided';
			}

			wp_die();
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file($e->getMessage());
		}
	}

	/**
	 * AJAX - toggle a feed's active / inactive status.
	 *
	 * @since 1.1.8
	 */
	public function gscfrmd_toggle_feed_status()
	{
		$feed_id  = isset($_POST['feed_id']) ? absint(wp_unslash($_POST['feed_id'])) : 0;
		$status   = isset($_POST['status']) ? absint(wp_unslash($_POST['status'])) : 0;
		$security = isset($_POST['security']) ? sanitize_text_field(wp_unslash($_POST['security'])) : '';

		if (!wp_verify_nonce($security, 'gscfrmd_toggle_status_' . $feed_id)) {
			wp_send_json_error(__('Invalid nonce', 'gsheetconnector-formidable-forms'));
		}
		if (!current_user_can('manage_options') || !$feed_id || !class_exists('GSFRMD_Feed_DB')) {
			wp_send_json_error(__('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms'));
		}

		// A feed without a connected spreadsheet cannot be enabled.
		if ($status) {
			$settings = GSFRMD_Feed_DB::gsfrm_instance()->get_config($feed_id);
			if (empty($settings['sheet-id'])) {
				wp_send_json_error(__('Connect this feed to a Google Sheet before changing its status to enabled.', 'gsheetconnector-formidable-forms'));
			}
		}

		if (GSFRMD_Feed_DB::gsfrm_instance()->gsfrm_set_status($feed_id, $status)) {
			wp_send_json_success(array(
				'status'  => $status ? 1 : 0,
				'message' => $status ? __('Feed activated.', 'gsheetconnector-formidable-forms') : __('Feed deactivated.', 'gsheetconnector-formidable-forms'),
			));
		}

		$error_message = __('Failed to update status. Please try again.', 'gsheetconnector-formidable-forms');
		Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Error toggling feed status (feed_id ' . $feed_id . ', status ' . $status . '): gsfrm_set_status() failed.');
		if (class_exists('gscfrmdform_error_logs')) {
			gscfrmdform_error_logs::log_to_db('gscfrmd_feed_toggle_error', 500, $error_message, array('feed_id' => $feed_id, 'status' => $status));
		}
		wp_send_json_error($error_message);
	}

	/**
	 * AJAX function - clear log file
	 * @since 1.0
	 */
	public function gscfrmd_forms_clear_logs()
	{
		// nonce check
		check_ajax_referer('gs-ajax-nonce', 'security');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms')));
		}

		global $wp_filesystem;

		// Initialize WP_Filesystem
		if (empty($wp_filesystem)) {
			require_once ABSPATH . '/wp-admin/includes/file.php';
			WP_Filesystem();
		}

		$frmexistdebugfile = get_option('frmgsc_debug_log_file');
		$clear_file_msg = '';

		if (!empty($frmexistdebugfile) && file_exists($frmexistdebugfile)) {
			// Clear file content using WP_Filesystem
			if ($wp_filesystem->put_contents($frmexistdebugfile, '', FS_CHMOD_FILE)) {
				$clear_file_msg = 'Logs are cleared.';
			} else {
				$clear_file_msg = 'Failed to clear log file.';
			}
		} else {
			$clear_file_msg = 'No log file exists so nothing to clear.';
		}

		wp_send_json_success($clear_file_msg);
	}

	/**
	 * AJAX function - save activation
	 *
	 * @since 1.0
	 */
	public function save_method_api_gscfrmdform()
	{
		try {
			// Nonce check
			check_ajax_referer('gs-ajax-nonce', 'security');

			if (!current_user_can('manage_options')) {
				wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms')));
			}

			// Validate and sanitize input
			if (isset($_POST['method_api_gscfrmdform'])) {
				$method = sanitize_text_field(wp_unslash($_POST['method_api_gscfrmdform']));

				if ($method === 'gscfrmdform_manual') {
					update_option('gscfrmdform_manual_setting', '1');
				} else {
					update_option('gscfrmdform_manual_setting', '0');
				}

				wp_send_json_success();
			} else {
				wp_send_json_error('Missing required parameter.');
			}
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file("Auth, Error fetching OAuth2 access token, message: " . $e->getMessage());
			exit();
		}
	}

	/**
	 * AJAX function - deactivate activation
	 *
	 * @since 1.0
	 */
	public function deactivate_wp_integation()
	{
		// nonce check
		check_ajax_referer('gs-ajax-nonce', 'security');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms')));
		}

		if (get_option('frmgsc_gs_token') != '') {

			// Stored encrypted; revoke needs the plain token JSON.
			$accesstoken = Gscfrmdform_Credential_Crypto::decrypt(get_option('frmgsc_gs_token'));
			$client = new GSCFRMDFORM_Lib();
			$client->revokeToken_auto($accesstoken);

			delete_option('frmgsc_gs_token');
			delete_option('frmgsc_gs_access_code');
			delete_option('gscfrmdform_verify');
			wp_send_json_success();
		} else {
			wp_send_json_error();
		}
	}

	/**
	 * AJAX function - verifies the token
	 *
	 * @param string $Code The code to be verified.
	 *
	 * @since 1.0
	 */
	public function verify_frmdforms_gs_integation($Code = '')
	{
		try {
			// nonce checksave_gs_settings
			check_ajax_referer('gs-ajax-nonce', 'security');

			if (!current_user_can('manage_options')) {
				wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms')));
			}

			// Anti-CSRF: the shared OAuth broker's client id/secret/redirect_uri
			// are identical for every install of this plugin, so a `code` is not
			// bound to this site or to this admin by Google's own checks - only
			// accept one when this admin genuinely started the "Sign in with
			// Google" flow themselves in the last 15 minutes (flag set in
			// class-formidable-forms-integration.php, right before the sign-in
			// link is shown, and consumed here). Without this, a `code` an
			// attacker obtained through their own consent could be bound to this
			// site's Google Sheets sync via a crafted "Save Client Token" click.
			$gscfrmd_oauth_pending_key = 'gscfrmd_oauth_pending_' . get_current_user_id();
			if (!get_transient($gscfrmd_oauth_pending_key)) {
				wp_send_json_error(__('Your Google sign-in session has expired. Please click "Sign in with Google" again.', 'gsheetconnector-formidable-forms'));
			}
			delete_transient($gscfrmd_oauth_pending_key);

			/* sanitize incoming data */
			$Code = isset($_POST['code']) ? sanitize_text_field(wp_unslash($_POST['code'])) : '';

			if (!empty($Code)) {
				update_option('frmgsc_gs_access_code', Gscfrmdform_Credential_Crypto::encrypt($Code));
			} else {
				return;
			}

			if (get_option('frmgsc_gs_access_code') != '') {
				include_once GSCFRMDFORM_VERSION_ROOT . '/lib/google-sheets.php';
				GSCFRMDFORM_Lib::preauth(Gscfrmdform_Credential_Crypto::decrypt(get_option('frmgsc_gs_access_code')));
				// update_option(''gscfrmdform_verify'', 'valid');
				wp_send_json_success();
			} else {
				update_option('gscfrmdform_verify', 'invalid');
				wp_send_json_error();
			}
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file("Auth, Error fetching OAuth2 access token, message: " . $e->getMessage());
			exit();
		}
	}

	/**
	 * Do things on plugin activation
	 *
	 * @since 1.0
	 */
	public function gscfrmdform_activate($network_wide)
	{
		try {
			global $wpdb;
			$this->run_on_activation();
			if (function_exists('is_multisite') && is_multisite()) {
				// check if it is a network activation - if so, run the activation function for each blog id.
				if ($network_wide) {
					// Get all blog ids.
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off activation task over the network blog list; core has no API for this and caching a run-once query adds no value.
					$blogids = $wpdb->get_col("SELECT blog_id FROM {$wpdb->base_prefix}blogs");
					foreach ($blogids as $blog_id) {
						switch_to_blog($blog_id);
						$this->run_for_site();
						restore_current_blog();
					}
					return;
				}
			}
			// for non-network sites only.
			$this->run_for_site();
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Something Wrong : - ' . $e->getMessage());
		}
	}

	/**
	 * Redirect to the plugin Dashboard tab once, right after activation.
	 *
	 * Fires on admin_init; the transient set in run_on_activation() is consumed
	 * here so the redirect only happens on the first admin page load and is
	 * skipped during bulk / network plugin activation.
	 *
	 * @since 2.0.0
	 */
	public function gscfrmd_activation_redirect()
	{
		if (!get_transient('gscfrmd_activation_redirect')) {
			return;
		}

		delete_transient('gscfrmd_activation_redirect');

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading the core-set `activate-multi` flag only.
		if (isset($_GET['activate-multi']) || !current_user_can('manage_options') || wp_doing_ajax()) {
			return;
		}

		wp_safe_redirect(admin_url('admin.php?page=formidable-form-google-sheet-config&tab=dashboard'));
		exit;
	}

	/**
	 * AJAX function - clear log file for system status tab
	 *
	 * @since 2.1
	 */
	public function gscfrmdform_clear_debug_logs()
	{
		// nonce check.
		check_ajax_referer('gs-ajax-nonce', 'security');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms')));
		}

		// Initialize the WP_Filesystem
		if (!function_exists('WP_Filesystem')) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		global $wp_filesystem;
		WP_Filesystem();

		$file_path = WP_CONTENT_DIR . '/debug.log';

		if ($wp_filesystem->exists($file_path)) {
			$wp_filesystem->put_contents($file_path, '');
		}

		wp_send_json_success();
	}

	/**
	 * AJAX - persist the "Delete Plugin Data on Uninstall" toggle.
	 *
	 * Stores 'Yes' / 'No' in the gs_frm_unistall_settings option.
	 *
	 * @since 1.1.8
	 */
	public function gsfrm_save_uninstall_settings_ajax()
	{
		check_ajax_referer('frm-gs-ajax-nonce', 'security');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms')));
		}

		$value = (isset($_POST['uninstall_setting']) && 'Yes' === sanitize_text_field(wp_unslash($_POST['uninstall_setting'])))
			? 'Yes'
			: 'No';

		update_option('gs_frm_unistall_settings', $value);

		wp_send_json_success();
	}

	/**
	 * AJAX: dismiss the "upgrade to Pro" header notice bar for a week.
	 *
	 * @since 1.1.8
	 */
	public function gscfrmd_dismiss_pro_notice()
	{
		check_ajax_referer('gs-ajax-nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms')));
		}
		update_option('gscfrmd_pro_notice_dismissed', 'yes');


		wp_send_json_success();
	}

	/**
	 * Sanitised, restricted notice key shared by the dismiss / snooze handlers.
	 *
	 * @return string One of the known slide keys, or '' when invalid.
	 */
	public function gscfrmd_notice_key()
	{
		$key = isset($_POST['key']) ? sanitize_key(wp_unslash($_POST['key'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by the calling handler.
		return in_array($key, array('upgrade', 'addons', 'review'), true) ? $key : '';
	}

	/**
	 * AJAX: permanently dismiss one notification-slider slide.
	 *
	 * @since 1.1.8
	 */
	public function gscfrmd_dismiss_notice()
	{
		check_ajax_referer('gs-ajax-nonce', 'security');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms')));
		}

		$key = $this->gscfrmd_notice_key();
		if ('' === $key) {
			wp_send_json_error(array('message' => __('Missing key.', 'gsheetconnector-formidable-forms')));
		}

		update_option('gscfrmd_notice_' . $key, 'dismissed');
		wp_send_json_success();
	}

	/**
	 * AJAX: snooze one notification-slider slide (15 days).
	 *
	 * @since 1.1.8
	 */
	public function gscfrmd_snooze_notice()
	{
		check_ajax_referer('gs-ajax-nonce', 'security');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('You do not have permission to perform this action.', 'gsheetconnector-formidable-forms')));
		}

		$key = $this->gscfrmd_notice_key();
		if ('' === $key) {
			wp_send_json_error(array('message' => __('Missing key.', 'gsheetconnector-formidable-forms')));
		}

		update_option('gscfrmd_notice_' . $key . '_time', time());
		wp_send_json_success();
	}

	/**
	 * Deactivate the plugin
	 *
	 * @since 1.0
	 */
	public function gscfrmdform_deactivate() {}

	/**
	 *  Runs on plugin uninstall.
	 *  a static class method or function can be used in an uninstall hook
	 *
	 *  @since 1.0
	 */
	public static function gscfrmdform_uninstall()
	{

		global $wpdb;
		GSCFRMDFORM_Main::run_on_uninstall();
		if (function_exists('is_multisite') && is_multisite()) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off uninstall task over the network blog list; core has no API for this and caching a run-once query adds no value.
			$blog_ids = $wpdb->get_col("SELECT blog_id FROM {$wpdb->base_prefix}blogs");
			foreach ($blog_ids as $blog_id) {
				switch_to_blog($blog_id);
				GSCFRMDFORM_Main::delete_for_site();
				restore_current_blog();
			}
			return;
		}
		GSCFRMDFORM_Main::delete_for_site();
	}
	/**
	 * Called on uninstall - deletes site_options
	 * @since 1.0
	 */
	public static function run_on_uninstall()
	{
		if (!defined('ABSPATH') && !defined('WP_UNINSTALL_PLUGIN'))
			exit();

		delete_site_option('gscfrmdform_info');
	}

	/**
	 * Validate parent Plugin FF Form exist and activated
	 *
	 * @access public
	 * @since 1.0
	 */
	public function validate_parent_plugin_exists()
	{

		$plugin = plugin_basename(__FILE__);
		if ((!is_plugin_active('formidable/formidable.php'))) {
			add_action('admin_notices', array($this, 'gscfrmdform_missing_notice'));
			add_action('network_admin_notices', array($this, 'gscfrmdform_missing_notice'));
			deactivate_plugins($plugin);
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only checks for the core-set `activate` query arg to suppress the activation notice; no form data is read or processed.
			if (isset($_GET['activate'])) {
				// Do not sanitize it because we are destroying the variables from URL.
				unset($_GET['activate']);
				unset($GLOBALS['gs_FFfree']); // unset global variable after deactivate plugins.
			}
		}
	}

	/**
	 * If FF Form plugin is not installed or activated then throw the error
	 *
	 * @access public
	 * @return mixed error_message, an array containing the error message
	 *
	 * @since 1.0 initial version
	 */
	public function gscfrmdform_missing_notice()
	{
		$plugin_error = Gscfrmdform_Connector_Free_Utility::instance()->admin_notice(
			array(
				'type' => 'error',
				'message' => __('GSheetConnector Add-on requires Formidable Form plugin to be installed and activated.', 'gsheetconnector-formidable-forms'),
			)
		);
		// issues to after approve.
		echo esc_html($plugin_error);
	}

	/**
	 * Hook the admin CSS / JS enqueue callbacks.
	 *
	 * @since 1.0
	 */
	public function load_css_and_js_files()
	{
		add_action('admin_enqueue_scripts', array($this, 'add_css_files'));
		add_action('admin_enqueue_scripts', array($this, 'add_js_files'));
	}

	/**
	 * Function to load all required classes
	 * @since 2.8
	 */
	public function load_all_classes()
	{
		// if (!class_exists('formidable_form_gs_Connector_Adds')) {
		// 	include(GSCFRMDFORM_VERSION_PATH . 'includes/class-formidable-form-adds.php');
		// }
	}

	/**
	 * Enqueue CSS files
	 *
	 * @since 1.0
	 */
	public function add_css_files()
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading the `page` query arg only to decide whether to enqueue assets; no state change.
		if (is_admin() && (isset($_GET['page']) && ($_GET['page'] == 'formidable-form-google-sheet-config'))) {

			wp_enqueue_style('frmdform-gs-connector-css', GSCFRMDFORM_VERSION_URL . 'assets/css/formidable-form-gs-connector.css', array(), GSCFRMDFORM_VERSION_VERSION);
			wp_enqueue_style('frmdform-gs-connector-font', GSCFRMDFORM_VERSION_URL . 'assets/css/fontawesome.css', array(), GSCFRMDFORM_VERSION_VERSION);
			wp_enqueue_style('frmdform-gs-connector-header', GSCFRMDFORM_VERSION_URL . 'assets/css/header.css', array(), GSCFRMDFORM_VERSION_VERSION);
			wp_enqueue_style('frmdform-gs-connector-footer', GSCFRMDFORM_VERSION_URL . 'assets/css/footer.css', array(), GSCFRMDFORM_VERSION_VERSION);
			wp_enqueue_style('frmdform-gs-connector-extra', GSCFRMDFORM_VERSION_URL . 'assets/css/extra-style.css', array(), GSCFRMDFORM_VERSION_VERSION);
			wp_enqueue_style('frmdform-gs-connector-pro-feature', GSCFRMDFORM_VERSION_URL . 'assets/css/pro-feature.css', array(), GSCFRMDFORM_VERSION_VERSION);
			wp_enqueue_style('frmdform-gs-connector-global', GSCFRMDFORM_VERSION_URL . 'assets/css/global.css', array(), GSCFRMDFORM_VERSION_VERSION);
			wp_enqueue_style('frmdform-gs-connector-responsive', GSCFRMDFORM_VERSION_URL . 'assets/css/responsive.css', array(), GSCFRMDFORM_VERSION_VERSION);
			wp_enqueue_style('frmdform-gs-webhook', GSCFRMDFORM_VERSION_URL . 'assets/css/gsfrmd-webhook.css', array('frmdform-gs-connector-responsive'), GSCFRMDFORM_VERSION_VERSION . '.' . filemtime(GSCFRMDFORM_VERSION_PATH . 'assets/css/gsfrmd-webhook.css'));
		}
	}

	/**
	 * Enqueue JS files
	 *
	 * @since 1.0
	 */
	public function add_js_files()
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading the `page` query arg only to decide whether to enqueue assets; no state change.
		if (is_admin() && (isset($_GET['page']) && ($_GET['page'] == 'formidable-form-google-sheet-config'))) {
			wp_enqueue_script('frmdform-gs-connector-js', GSCFRMDFORM_VERSION_URL . 'assets/js/formidable-form-gs-connector.js', array(), GSCFRMDFORM_VERSION_VERSION, true);
			wp_enqueue_script('frmdform-gs-webhook', GSCFRMDFORM_VERSION_URL . 'assets/js/gsfrmd-webhook.js', array('jquery'), GSCFRMDFORM_VERSION_VERSION . '.' . filemtime(GSCFRMDFORM_VERSION_PATH . 'assets/js/gsfrmd-webhook.js'), true);
			// Chart.js + "Entries by Status" doughnut on the Dashboard tab.
			wp_enqueue_script('frmdform-gs-chart-js', GSCFRMDFORM_VERSION_URL . 'assets/js/chart.umd.min.js', array(), '4.4.0', true);
			wp_enqueue_script('frmdform-gs-charts', GSCFRMDFORM_VERSION_URL . 'assets/js/gsfrmd-charts.js', array('frmdform-gs-chart-js'), GSCFRMDFORM_VERSION_VERSION, true);

			// "GDPR & Privacy Policy" tab: live notice preview, save and form switcher.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading the `tab` query arg only to decide whether to enqueue assets.
			if (isset($_GET['tab']) && 'gdpr_privacy' === sanitize_key(wp_unslash($_GET['tab']))) {
				wp_enqueue_script('frmdform-gs-gdpr', GSCFRMDFORM_VERSION_URL . 'assets/js/gsfrmd-gdpr.js', array('jquery'), GSCFRMDFORM_VERSION_VERSION, true);
			}
		}
		if (is_admin()) {
			wp_enqueue_script(
				'frmdform-gs-connector-systeminfo',
				GSCFRMDFORM_VERSION_URL . 'assets/js/system-debug.js',
				array(),
				GSCFRMDFORM_VERSION_VERSION,
				true
			);

			wp_enqueue_script(
				'frmdform-gs-connector-extensions',
				GSCFRMDFORM_VERSION_URL . 'assets/js/gs-connector-extensions.js',
				array(),
				GSCFRMDFORM_VERSION_VERSION,
				true
			);
		}
	}

	/**
	 * Add custom link for the plugin beside activate/deactivate links
	 *
	 * @param array $links Array of links to display below our plugin listing.
	 * @return array Amended array of links.    *
	 * @since 1.0
	 */
	public function gscfrmdform_plugin_action_links($links)
	{
		// Check if Formidable plugin is active.
		if (is_plugin_active('formidable/formidable.php')) {
			// Remove the 'Edit' link.
			unset($links['edit']);

			// Add a 'Settings' link.
			$settings_link = '<a href="' . esc_url(admin_url('admin.php?page=formidable-form-google-sheet-config')) . '">' . esc_html__('Settings', 'gsheetconnector-formidable-forms') . '</a>';

			// Add the 'Settings' link to the returned array value.
			array_unshift($links, $settings_link);

			return $links;
		} else {
			return $links;
		}
	}

	/**
	 * Called on activation.
	 * Creates the site_options (required for all the sites in a multi-site setup)
	 * If the current version doesn't match the new version, runs the upgrade
	 *
	 * @since 1.0
	 */
	public function run_on_activation()
	{
		try {
			$plugin_options = get_site_option('gscfrmdform_info');
			if (false === $plugin_options) {
				$gscfrmdform_info = array(
					'version' => GSCFRMDFORM_VERSION_VERSION,
					'db_version' => GSCFRMDFORM_VERSION_DB_VERSION,
				);
				update_site_option('gscfrmdform_info', $gscfrmdform_info);
			} elseif (GSCFRMDFORM_VERSION_DB_VERSION != $plugin_options['version']) {
				$this->run_on_upgrade();
			}
			// Fetch and save the API credentails.
			Gscfrmdform_Connector_Free_Utility::instance()->save_api_credentials();
			// Flag a one-time redirect to the Dashboard tab on the next admin page load.
			set_transient('gscfrmd_activation_redirect', 1, 30);
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Something Wrong : - ' . $e->getMessage());
		}
	}

	/**
	 * Called on upgrade.
	 * checks the current version and applies the necessary upgrades from that version onwards
	 *
	 * @since 1.0
	 */
	public function run_on_upgrade()
	{
		$plugin_options = get_site_option('gscfrmdform_info');
		if ($plugin_options['version'] == '1.0.8') {
			$this->upgrade_database_18();
		}

		// update the version value.
		$google_sheet_info = array(
			'version' => GSCFRMDFORM_VERSION_VERSION,
			'db_version' => GSCFRMDFORM_VERSION_DB_VERSION,
		);
		update_site_option('gscfrmdform_info', $google_sheet_info);
	}

	/**
	 * Run the 1.8 database upgrade across every site on the network.
	 *
	 * @since 1.0.9
	 */
	public function upgrade_database_18()
	{
		global $wpdb;

		// look through each of the blogs and upgrade the DB
		if (function_exists('is_multisite') && is_multisite()) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off upgrade task over the network blog list; core has no API for this and caching a run-once query adds no value.
			$blog_ids = $wpdb->get_col("SELECT blog_id FROM {$wpdb->base_prefix}blogs");

			// Get all blog ids; foreach them and call the install procedure on each of them if the plugin table is found
			foreach ($blog_ids as $blog_id) {
				switch_to_blog($blog_id);
				$this->upgrade_helper_18();
				restore_current_blog();
			}
		}
		$this->upgrade_helper_18();
	}

	/**
	 * Per-site part of the 1.8 upgrade: refresh the saved API credentials.
	 *
	 * @since 1.0.9
	 */
	public function upgrade_helper_18()
	{
		// Fetch and save the API credentails.
		Gscfrmdform_Connector_Free_Utility::instance()->save_api_credentials();
	}
	/**
	 * Called on activation.
	 * Creates the options and DB (required by per site)
	 *
	 * @since 1.0
	 */
	public function run_for_site()
	{
		try {
			if (!get_option('gscfrmdform_access_manual_code')) {
				update_option('gscfrmdform_access_manual_code', '');
			}
			if (!get_option('frmgsc_gs_token')) {
				update_option('frmgsc_gs_token', '');
			}
			if (!get_option('gscfrmdform_verify')) {
				update_option('gscfrmdform_verify', '');
			}
			if (!get_option('frmgsc_gs_access_code')) {
				update_option('frmgsc_gs_access_code', '');
			}
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Something Wrong : - ' . $e->getMessage());
		}
	}

	/**
	 * Called on uninstall - deletes site specific options, this plugin's own
	 * custom tables and legacy postmeta feed data.
	 *
	 * Only runs when the user opted in via the "Delete Plugin Data on
	 * Uninstall" toggle (General Settings tab, option gs_frm_unistall_settings);
	 * that option defaults to 'No', so uninstalling never silently destroys
	 * connected-account / feed data unless the user asked for it.
	 *
	 * @since 1.0
	 */
	public static function delete_for_site()
	{
		try {
			if ('Yes' !== get_option('gs_frm_unistall_settings', 'No')) {
				return;
			}

			global $wpdb;
			$gscfrmd_options_to_delete = array(
				'formidable_form_gs_auth_expired_free',
				'formidablegsc_api_creds',
				'frmgsc_debug_log_file',
				'frmgsc_gs_access_code',
				'frmgsc_gs_token',
				'frmgsc_email_account_manual',
				'gs_formidable_page_roles_setting',
				'gs_frm_unistall_settings',
				'gs_woo_sheetId',
				'gscfrmd_email_account',
				'gscfrmd_last_connected_email',
				'gsfrmd_free_notice_auth_time',
				'gscfrmd_plugin_activated_at',
				'gscfrmd_pro_notice_dismissed',
				'gscfrmdform_access_manual_code',
				'gscfrmdform_client_id',
				'gscfrmdform_manual_setting',
				'gscfrmdform_secret_id',
				'gscfrmdform_token_manual',
				'gscfrmdform_verify',
				'gscfrmdform_verify_manual',
				'gscfrmdform_auth_method_service_account_json',
				'is_new_client_secret_frmgsc',
				'gsfrmd_webhooks',
				'gsfrmd_webhook_next_id',
			);
			if (class_exists('GSFRMD_Feed_DB')) {
				$gscfrmd_options_to_delete[] = GSFRMD_Feed_DB::OPT_SCHEMA_VERSION;
				$gscfrmd_options_to_delete[] = GSFRMD_Feed_DB::OPT_PM_MIGRATED;
			}
			if (class_exists('gscfrmdform_error_logs')) {
				$gscfrmd_options_to_delete[] = gscfrmdform_error_logs::OPT_SCHEMA_VERSION;
			}
			foreach ($gscfrmd_options_to_delete as $gscfrmd_option_name) {
				delete_option($gscfrmd_option_name);
			}

			// Per-notice dismiss/snooze flags: dynamic option names
			// (gscfrmd_notice_<key> / gscfrmd_notice_<key>_time).
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned option-name pattern, only reached when the user opted into full data removal.
			$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like('gscfrmd_notice_') . '%'));

			// This plugin's own custom tables (feeds, sheet settings, error log).
			if (class_exists('GSFRMD_Feed_DB')) {
				$gscfrmd_feed_db = GSFRMD_Feed_DB::gsfrm_instance();
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
				$wpdb->query('DROP TABLE IF EXISTS `' . esc_sql($gscfrmd_feed_db->gsfrm_settings_table()) . '`');
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
				$wpdb->query('DROP TABLE IF EXISTS `' . esc_sql($gscfrmd_feed_db->gsfrm_feeds_table()) . '`');
			}
			if (function_exists('gscfrmd_error_log_table_name')) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
				$wpdb->query('DROP TABLE IF EXISTS `' . esc_sql(gscfrmd_error_log_table_name()) . '`');
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy postmeta lookup for plugin-owned feed mappings during uninstall; no core API exists to read this metadata bucket safely.
			$gscfrmd_legacy_meta_ids = $wpdb->get_col(
				$wpdb->prepare("SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_value = %s", 'gscfrm_form_feeds')
			);
			if (!empty($gscfrmd_legacy_meta_ids)) {
				$gscfrmd_legacy_keys = array(
					'gscfrm_form_feeds_sheet_settings',
					'gscfrm_form_feeds',
					'gscfrmd_sheet_header',
					'gscfrmd_sheet_header_names',
					'gscele_header_font_styles',
					'gscfrmd_header_font_styles',
					'gscele_row_font_styles',
					'gscfrmd_row_font_styles',
				);
				foreach ($gscfrmd_legacy_meta_ids as $gscfrmd_legacy_meta_id) {
					foreach ($gscfrmd_legacy_keys as $gscfrmd_legacy_key) {
						delete_post_meta((int) $gscfrmd_legacy_meta_id, $gscfrmd_legacy_key);
					}
				}
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy postmeta cleanup for plugin-owned feed storage; no WP API exists for this uninstall-only deletion.
				$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->postmeta} WHERE meta_value = %s", 'gscfrm_form_feeds'));
			}

			// The plugin's own file-based debug log directory.
			if (!function_exists('WP_Filesystem')) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			global $wp_filesystem;
			WP_Filesystem();
			$gscfrmd_log_dir = trailingslashit(wp_upload_dir()['basedir']) . 'gsc-formidable-logs/';
			if ($wp_filesystem && $wp_filesystem->is_dir($gscfrmd_log_dir)) {
				$wp_filesystem->delete($gscfrmd_log_dir, true);
			}
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Something Wrong : - ' . $e->getMessage());
		}
	}

	/**
	 * Register action in frmdform Email & Action tab
	 */
	public function gscfrmdform_register_actions($actions)
	{

		require_once GSCFRMDFORM_VERSION_ROOT . '/includes/Action/class-frmformsgsheetconnector.php';
		$actions['frmgsc_forms_google_sheet'] = 'GSCFrmdFromFields';
		return $actions;
	}

	/**
	 * Register action in FF Email & Action tab
	 */
	public static function template($file_name = '', array $data = array())
	{

		if (!$file_name) {
			return;
		}
		extract($data);

		include GSCFRMDFORM_VERSION_PATH . 'includes/Templates/' . $file_name;
	}

	/**
	 * Add widget to the dashboard
	 *
	 * @since 1.0
	 */
	public function add_gscfrmdform_summary_widget()
	{
		$icon_url = esc_url(GSCFRMDFORM_VERSION_URL . 'assets/img/formidable-gsc.svg');
		$title_text = __('GSheetConnector for Formidable Forms', 'gsheetconnector-formidable-forms');
		$widget_title = "<img style='width:30px;margin-right: 10px;' src='{$icon_url}'><span>{$title_text}</span>";

		wp_add_dashboard_widget(
			'gscfrmdform_dashboard',
			$widget_title,
			array($this, 'gscfrmdform_summary_dashboard')
		);
	}

	/**
	 * Display widget conetents
	 *
	 * @since 1.0
	 */
	public function gscfrmdform_summary_dashboard()
	{
		include_once GSCFRMDFORM_VERSION_ROOT . '/includes/pages/formidable-form-dashboard-widget.php';
	}

	/**
	 * Output the last lines of the file-based debug log in a textarea.
	 *
	 * @since 1.0
	 */
	public function display_error_log()
	{
		// Define the path to your debug log file.
		$debug_log_file = WP_CONTENT_DIR . '/debug.log';

		// Check if the debug log file exists.
		if (file_exists($debug_log_file)) {
			// Read the contents of the debug log file.
			$debug_log_contents = file_get_contents($debug_log_file);

			// Split the log content into an array of lines.
			$log_lines = explode("\n", $debug_log_contents);

			// Get the last 100 lines in reversed order.
			$last_100_lines = array_slice(array_reverse($log_lines), 0, 100);

			// Join the lines back together with line breaks.
			$last_100_log = implode("\n", $last_100_lines);

			// Output the last 100 lines in reversed order in a textarea.
?>
			<textarea class="errorlog" rows="20" cols="80"><?php echo esc_textarea($last_100_log); ?></textarea>
<?php
		} else {
			echo 'Debug log file not found.';
		}
	}
	/**
	 * Called on activation.
	 * Creates the options and DB (required by per site)
	 */
	private function gsfrmd_setup_current_site()
	{
	
		if (class_exists('gscfrmdform_error_logs')) {
			gscfrmdform_error_logs::gscfrmd_create_error_log_table();
		}

		$this->run_for_site();
		update_option('gsfrmd_site_db_version', GSCFRMDFORM_VERSION_DB_VERSION, false);
	}
	/**
	 * Called on activation.
	 * Creates the options and DB (required by per site)
	 */

	public function gsfrmd_ensure_site_setup()
	{
		if (is_network_admin()) {
			return;
		}
		if (get_option('gsfrmd_site_db_version') === GSCFRMDFORM_VERSION_DB_VERSION) {
			return;
		}
		$this->gsfrmd_setup_current_site();
	}

	public function gsfrmd_setup_new_site($new_site)
	{
		if (!is_plugin_active_for_network(GSCFRMDFORM_VERSION_BASE_NAME)) {
			return;
		}
		switch_to_blog((int) $new_site->blog_id);
		$this->gsfrmd_setup_current_site();

		restore_current_blog();
	}
}

// Initialize the njform google sheet connector class.
new GSCFRMDFORM_Main();

/**
 * Class gscfrmdform_onsubmit_data
 *
 * Handles the submission of Formidable Forms entries and sends form fields to Google Sheets.
 */
class gscfrmdform_onsubmit_data
{
	/**
	 * @var int The ID of the form being processed.
	 */
	private $form_id;

	/**
	 * gscfrmdform_onsubmit_data constructor.
	 *
	 * Adds the necessary action hook for handling form submissions.
	 */
	public function __construct()
	{
		add_action('frm_after_create_entry', array($this, 'send_form_fields_to_google_sheets'), 30, 2);

		// for feed
		add_action('frm_after_create_entry', array($this, 'send_form_fields_to_google_sheets_feed'), 30, 2);
		add_action('frm_after_update_entry', array($this, 'formidable_after_update_entry'), 30, 2);
	}
	/**
	 * File upload fields store attachment IDs.
	 * This turns the IDs into URLs so the sheet shows a link, not a number.
	 * Any other field type is returned unchanged.
	 */
	private function gscfrmd_file_upload_urls($field_type, $meta_value)
	{
		if ('file' !== $field_type) {
			return $meta_value;
		}

		$file_values = is_array($meta_value) ? $meta_value : array($meta_value);
		$file_urls = array();

		foreach ($file_values as $file_value) {
			if (is_numeric($file_value)) {
				$file_url = wp_get_attachment_url((int) $file_value);
				$file_urls[] = $file_url ? esc_url_raw($file_url) : $file_value;
			} else {
				$file_urls[] = $file_value;
			}
		}

		return implode(',', $file_urls);
	}
	/**
	 * Converts the stored value of a Formidable field into the text shown in the sheet.
	 * Handles repeater, file, HTML, summary, time and date fields.
	 */
	private function gscfrmd_display_field_value($field, $meta_value)
	{
		$field_type = $field->type ?? '';
		$field_options = maybe_unserialize($field->field_options ?? array());
		$is_repeater = in_array($field_type, array('form', 'repeater'), true)
			|| ('divider' === $field_type && !empty($field_options['repeat']));

		if ($is_repeater) {
			$repeater_value = $this->gscfrmd_repeater_value($field, $meta_value);
			if ('' !== $repeater_value) {
				return $repeater_value;
			}
		}

		$meta_value = $this->gscfrmd_file_upload_urls($field_type, $meta_value);

		if ('html' === $field_type) {
			if (empty($meta_value)) {
				$field_options = maybe_unserialize($field->field_options ?? array());
				$field_html = $field->description ?? '';
				if (is_array($field_options)) {
					$field_html = $field_options['html'] ?? $field_options['content'] ?? $field_options['description'] ?? $field_html;
				}
				$meta_value = $field_html;
			}

			return html_entity_decode(wp_strip_all_tags((string) $meta_value), ENT_QUOTES, get_bloginfo('charset'));
		}

		if ('summary' === $field_type && !empty($meta_value)) {
			return wp_strip_all_tags(is_array($meta_value) ? implode(', ', $meta_value) : (string) $meta_value);
		}

		if ('time' === $field_type && !empty($meta_value) && class_exists('FrmFieldFactory')) {

			$field_object = FrmFieldFactory::get_field_object($field);
			if (is_object($field_object) && method_exists($field_object, 'get_display_value')) {
				return $field_object->get_display_value($meta_value);
			}
		}

		if ('date' === $field_type && !empty($meta_value) && class_exists('FrmFieldFactory') && class_exists('FrmProAppHelper')) {
			$field_object = FrmFieldFactory::get_field_object($field);
			$form_settings = FrmProAppHelper::get_settings();
			$date_format = !empty($form_settings->date_format) ? $form_settings->date_format : (get_option('date_format') ?: 'F j, Y');
			if (is_object($field_object) && method_exists($field_object, 'get_display_value')) {
				return $field_object->get_display_value($meta_value, array('format' => $date_format));
			}
		}

		return $meta_value;
	}

	// Wrapper: value of a field as it should appear in the sheet
	private function gscfrmd_sheet_field_value($field, $meta_value)
	{
		return $this->gscfrmd_display_field_value($field, $meta_value);
	}

	// Escapes HTML in a value before it is written to the sheet cell
	private function gscfrmd_sheet_cell_value($value)
	{
		return esc_html($value);
	}
	/**
	 * Returns all fields of the repeater's child form, in the order they appear in the form.
	 */
	private function gscfrmd_repeater_value($field, $meta_value)
	{
		$field_options = maybe_unserialize($field->field_options ?? array());
		$child_form_id = is_array($field_options) ? absint($field_options['form_select'] ?? 0) : 0;
		if (!$child_form_id || !class_exists('FrmEntry') || !class_exists('FrmField') || !class_exists('FrmEntryMeta')) {
			return '';
		}

		$child_fields = $this->gscfrmd_repeater_child_fields($child_form_id);
		$repeater_rows = $this->gscfrmd_repeater_rows($field, $meta_value, $child_fields);

		$rows = array();
		foreach ($repeater_rows as $repeater_row) {
			$row_values = array();
			foreach ($child_fields as $child_field) {
				$value = $this->gscfrmd_child_field_text($child_field, $repeater_row[(int) $child_field->id] ?? '');
				if ('' !== $value) {
					$row_values[] = $value;
				}
			}

			if ($row_values) {
				$rows[] = implode(',', $row_values);
			}
		}

		return implode(' | ', $rows);
	}

	/**
	 * Returns all fields of the repeater's child form, in the order they appear in the form.
	 */
	private function gscfrmd_repeater_child_fields($child_form_id)
	{
		$child_fields = array();
		foreach (FrmField::getAll() as $child_field) {
			if ((int) $child_field->form_id === (int) $child_form_id) {
				$child_fields[] = $child_field;
			}
		}
		usort($child_fields, function ($left, $right) {
			return (int) ($left->field_order ?? 0) <=> (int) ($right->field_order ?? 0);
		});

		return $child_fields;
	}

	/**
	 * Builds the single-cell text of a repeater field.
	 * Format: each row's values joined with "," and the rows joined with " | "
	 * Example: "44,55 | 66,77"
	 */
	private function gscfrmd_repeater_rows($field, $meta_value, $child_fields)
	{
		$rows = array();
		if (is_array($meta_value) && isset($meta_value['row_ids']) && is_array($meta_value['row_ids'])) {
			foreach ($meta_value['row_ids'] as $row_id) {
				$row_data = $meta_value[$row_id] ?? null;
				if (!is_array($row_data)) {
					continue;
				}

				$row = array();
				foreach ($child_fields as $child_field) {
					$field_id = (int) $child_field->id;
					foreach (array($field_id, (string) $field_id, $child_field->field_key ?? '', $child_field->name) as $key) {
						if ('' !== (string) $key && array_key_exists($key, $row_data)) {
							$row[$field_id] = $row_data[$key];
							break;
						}
					}
				}
				$rows[] = $row;
			}

			return $rows;
		}

		$child_form_id = absint($field->field_options['form_select'] ?? 0);
		$child_entry_ids = is_array($meta_value) ? $meta_value : preg_split('/[,\s]+/', (string) $meta_value, -1, PREG_SPLIT_NO_EMPTY);
		foreach ($child_entry_ids as $child_entry_id) {
			if (!is_numeric($child_entry_id)) {
				continue;
			}

			$child_entry_id = absint($child_entry_id);
			$child_entry = FrmEntry::getOne($child_entry_id);
			if (!$child_entry || (int) $child_entry->form_id !== $child_form_id) {
				continue;
			}

			$row = array();
			foreach ($child_fields as $child_field) {
				$row[(int) $child_field->id] = FrmEntryMeta::get_entry_meta_by_field($child_entry_id, $child_field->id);
			}
			$rows[] = $row;
		}

		return $rows;
	}
	/**
	 * Converts the value of one repeater child field into plain text.
	 */
	private function gscfrmd_child_field_text($field, $value)
	{
		$type = $field->type ?? '';

		// date, time and file all need the same display conversion as top-level fields
		if (in_array($type, array('date', 'time', 'file'), true)) {
			$value = $this->gscfrmd_display_field_value($field, $value);
		} elseif (is_array($value) && class_exists('FrmFieldFactory')) {
			$field_object = FrmFieldFactory::get_field_object($field);

			if (is_object($field_object) && method_exists($field_object, 'get_display_value')) {
				$value = $field_object->get_display_value($value);
			}
		}

		if (is_array($value)) {
			$parts = array();

			foreach ($value as $part) {
				if (is_scalar($part) && '' !== trim((string) $part)) {
					$parts[] = trim((string) $part);
				}
			}

			$value = implode(', ', $parts);
		}

		return is_scalar($value) ? trim((string) $value) : '';
	}

	/**
	 * Add entry-level referrer data and populate display-only Summary fields.
	 *
	 * @param array  $data       Values being sent to the sheet.
	 * @param int    $entry_id   Formidable entry ID.
	 * @param array  $field_types Field names mapped to their Formidable types.
	 * @return void
	 */
	private function gscfrmd_add_entry_display_values(&$data, $entry_id, $field_types, $field_details = array())
	{
		$entry = class_exists('FrmEntry') ? FrmEntry::getOne($entry_id) : null;
		$referrer = $entry && !empty($entry->referrer) ? esc_url_raw($entry->referrer) : '';
		if ('' !== $referrer) {
			$data['Referrer'] = $referrer;
			foreach ($data as $field_name => $value) {
				if (in_array(strtolower($field_name), array('referer', 'referrer'), true)) {
					$data[$field_name] = $referrer;
				}
			}
		}

		$summary_parts = array();
		foreach ($data as $field_name => $value) {
			if (in_array(strtolower($field_name), array('entry id', 'entry date', 'date', 'time', 'referrer', 'referer'), true) || !is_scalar($value) || '' === (string) $value) {
				continue;
			}
			$summary_parts[] = $field_name . ': ' . $value;
		}

		foreach ($field_types as $field_name => $field_type) {
			if ('summary' === $field_type && empty($data[$field_name])) {
				$data[$field_name] = implode("\n", $summary_parts);
			}
		}

		foreach ($field_details as $field_name => $field) {
			$field_options = maybe_unserialize($field->field_options ?? array());
			if ('divider' !== ($field->type ?? '') || empty($field_options['repeat']) || !isset($data[$field_name])) {
				continue;
			}

			$field_label = is_array($field_options) ? trim($field_options['label'] ?? '') : '';
			if ('' !== $field_label) {
				$data[$field_label] = $data[$field_name];
			}

			foreach ($this->gscfrmd_repeater_column_values($entry_id, $field) as $column_name => $column_value) {
				$data[$column_name] = $column_value;
			}
		}
	}
	/**
	 * Returns the repeater values grouped per child field: array( column name => "v1, v2, ..." )
	 * Used to fill one sheet column for each child field.
	 */

	private function gscfrmd_repeater_column_values($entry_id, $field)
	{
		$field_options = maybe_unserialize($field->field_options ?? array());
		$child_form_id = is_array($field_options) ? absint($field_options['form_select'] ?? 0) : 0;
		if (!$child_form_id || !class_exists('FrmEntry') || !class_exists('FrmField') || !class_exists('FrmEntryMeta')) {
			return array();
		}

		$meta_value = FrmEntryMeta::get_entry_meta_by_field($entry_id, $field->id);
		$child_fields = $this->gscfrmd_repeater_child_fields($child_form_id);
		$repeater_rows = $this->gscfrmd_repeater_rows($field, $meta_value, $child_fields);

		$column_values = array();
		$column_types = array();
		foreach ($repeater_rows as $row_values) {
			foreach ($child_fields as $child_field) {
				$field_id = (int) $child_field->id;

				// FIX 2: skip fields with no name (e.g. HTML fields), they would create an empty column key
				if ('' === trim((string) $child_field->name)) {
					continue;
				}

				$value = $this->gscfrmd_child_field_text($child_field, $row_values[$field_id] ?? '');
				if ('' === $value) {
					continue;
				}

				$column_values[$child_field->name][] = $value;
				$column_types[$child_field->name] = $child_field->type;
				$options = maybe_unserialize($child_field->field_options ?? array());
				$label = is_array($options) ? trim($options['label'] ?? '') : '';
				if ('' !== $label) {
					$column_values[$label][] = $value;
					$column_types[$label] = $child_field->type;
				}
			}
		}

		foreach ($column_values as $column_name => $values) {
			$combined_value = implode(', ', $values);

			$column_values[$column_name] = $combined_value;
		}

		return $column_values;
	}

	/**
	 * Entry date / time values for the sheet, formatted with the WordPress
	 * General Settings date & time format and shown in the site timezone.
	 *
	 * Provides three keys the user can map as sheet column headers:
	 *   "Entry Date" - the entry's creation date + time
	 *   "date"       - the entry's creation date only
	 *   "time"       - the entry's creation time only
	 *
	 * @param int $entry_id Formidable entry id.
	 * @return array<string,string>
	 */
	private function gscfrmd_entry_date_fields($entry_id)
	{
		$date_format = get_option('date_format');
		$time_format = get_option('time_format');
		$date_format = $date_format ? $date_format : 'F j, Y';
		$time_format = $time_format ? $time_format : 'g:i a';

		// Formidable stores entry created_at in GMT; convert to the site timezone.
		$created_gmt = '';
		if (class_exists('FrmEntry')) {
			$entry = FrmEntry::getOne($entry_id);
			if ($entry && !empty($entry->created_at) && '0000-00-00 00:00:00' !== $entry->created_at) {
				$created_gmt = $entry->created_at;
			}
		}
		if ('' === $created_gmt) {
			$created_gmt = current_time('mysql', true);
		}

		return array(
			'Entry Date' => get_date_from_gmt($created_gmt, trim($date_format . ' ' . $time_format)),
			'date'       => get_date_from_gmt($created_gmt, $date_format)

		);
	}

	/**
	 * Entry date / time values for the sheet, formatted with the WordPress
	 */

	private function gscfrmd_sheet_entry_date_fields($entry_id)
	{
		return $this->gscfrmd_entry_date_fields($entry_id);
	}

	/**
	 * Push an updated Formidable entry to its connected Google Sheet.
	 *
	 * @param int $entry_id The Formidable entry ID.
	 * @param int $form_id  The Formidable form ID.
	 * @return void
	 */
	public function formidable_after_update_entry($entry_id, $form_id)
	{
		global $wpdb;

		$gsfrm_feed_db   = class_exists('GSFRMD_Feed_DB') ? GSFRMD_Feed_DB::gsfrm_instance() : null;
		$gsfrm_feed_rows = $gsfrm_feed_db ? $gsfrm_feed_db->get_feeds_by_form($form_id) : array();

		if (empty($gsfrm_feed_rows)) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file("No feeds found for Form ID: $form_id");
			return;
		}
		$fields = FrmField::getAll();
		$field_ids = [];
		$field_types = [];
		$field_details = [];

		foreach ($fields as $field) {
			if ($field->form_id == $form_id) {
				$field_ids[$field->name] = $field->id;
				$field_types[$field->name] = $field->type;
				$field_details[$field->name] = $field;
			}
		}
		$gscfrmd_base_data = [];
		$gscfrmd_base_data['Entry ID'] = $entry_id;
		foreach ($field_ids as $field_name => $field_id) {
			$meta_value = FrmEntryMeta::get_entry_meta_by_field($entry_id, $field_id);
			$meta_value = $this->gscfrmd_sheet_field_value($field_details[$field_name], $meta_value);
			if (is_array($meta_value)) {
				$gscfrmd_base_data[$field_name] = $this->gscfrmd_sheet_cell_value(implode(',', $meta_value));
			} else {
				$gscfrmd_base_data[$field_name] = $this->gscfrmd_sheet_cell_value($meta_value);
			}
		}
		$this->gscfrmd_add_entry_display_values($gscfrmd_base_data, $entry_id, $field_types, $field_details);
		foreach ($this->gscfrmd_sheet_entry_date_fields($entry_id) as $gscfrmd_dt_key => $gscfrmd_dt_val) {
			$gscfrmd_base_data[$gscfrmd_dt_key] = $gscfrmd_dt_val;
		}
		foreach ($gsfrm_feed_rows as $gsfrm_feed_row) {
			$feeds = (int) $gsfrm_feed_row->id;

			if ($gsfrm_feed_db && !$gsfrm_feed_db->gsfrm_is_feed_active($feeds)) {
				continue;
			}
			$spreadsheetData = $gsfrm_feed_db ? $gsfrm_feed_db->get_config($feeds) : array();
			$spreadsheet_id = esc_attr($spreadsheetData['sheet-id'] ?? '');
			$tab_name = esc_attr($spreadsheetData['sheet-tab-name'] ?? '');
			$tab_id = esc_attr($spreadsheetData['tab-id'] ?? '');
			if ($spreadsheet_id != "" && $tab_name != "" && $tab_id != "") {
				try {
					include_once GSCFRMDFORM_VERSION_ROOT . '/lib/google-sheets.php';
					$doc = new GSCFRMDFORM_Lib();
					$doc->auth();
					$doc->setSpreadsheetId($spreadsheet_id);
					$doc->setWorkTabId($tab_id);

					$doc->add_row_feed($spreadsheet_id, $tab_name, $gscfrmd_base_data, false);
				} catch (Exception $e) {
					Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file("Error sending data to Google Sheets for feed ID: $feeds. " . $e->getMessage());
				}
			} else {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file("Missing spreadsheet configuration for feed ID: $feeds");
			}
		}
	}

	/**
	 * Send a newly created Formidable entry to its connected Google Sheet feed.
	 *
	 * @param int $entry_id The Formidable entry ID.
	 * @param int $form_id  The Formidable form ID.
	 * @return void
	 */
	public function send_form_fields_to_google_sheets_feed($entry_id, $form_id)
	{
		global $wpdb;

		$gsfrm_feed_db   = class_exists('GSFRMD_Feed_DB') ? GSFRMD_Feed_DB::gsfrm_instance() : null;
		$gsfrm_feed_rows = $gsfrm_feed_db ? $gsfrm_feed_db->get_feeds_by_form($form_id) : array();

		if (empty($gsfrm_feed_rows)) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file("No feeds found for Form ID: $form_id");
			return;
		}

		// Get all fields associated with the form
		$fields = FrmField::getAll();

		$field_ids = [];
		$field_types = [];
		$field_details = [];

		foreach ($fields as $field) {
			if ($field->form_id == $form_id) {
				$field_ids[$field->name] = $field->id;
				$field_types[$field->name] = $field->type;
				$field_details[$field->name] = $field;
			}
		}

		// Retrieve meta values for the submitted entry - shared across every feed
		// below, since the entry's field data doesn't depend on which sheet it's
		// headed to.
		$gscfrmd_base_data = [];
		// Add Entry ID first
		$gscfrmd_base_data['Entry ID'] = $entry_id;
		// Now loop through form fields
		foreach ($field_ids as $field_name => $field_id) {
			$meta_value = FrmEntryMeta::get_entry_meta_by_field($entry_id, $field_id);
			$meta_value = $this->gscfrmd_sheet_field_value($field_details[$field_name], $meta_value);
			$meta_value = $this->gsfrmd_apply_rich_text_setting(
				$field_types[$field_name],
				$field_details[$field_name]->field_options ?? array(),
				$meta_value
			);

			// Ensure data is associative and mapped correctly
			if (is_array($meta_value)) {
				$gscfrmd_base_data[$field_name] = $this->gscfrmd_sheet_cell_value(implode(',', $meta_value));
				// implode(',', array_map('esc_url', $meta_value)); // Handle file fields
			} else {
				$gscfrmd_base_data[$field_name] = $this->gscfrmd_sheet_cell_value($meta_value);
			}
		}
		$this->gscfrmd_add_entry_display_values($gscfrmd_base_data, $entry_id, $field_types, $field_details);

		// Entry date / time - formatted with the WordPress General Settings
		// date & time format and the site timezone.
		foreach ($this->gscfrmd_sheet_entry_date_fields($entry_id) as $gscfrmd_dt_key => $gscfrmd_dt_val) {
			$gscfrmd_base_data[$gscfrmd_dt_key] = $gscfrmd_dt_val;
		}

		// A form can have several feeds (e.g. syncing to more than one
		// spreadsheet) - every active one gets this entry independently, not
		// just the first feed created for the form.
		foreach ($gsfrm_feed_rows as $gsfrm_feed_row) {
			$feeds = (int) $gsfrm_feed_row->id;

			if ($gsfrm_feed_db && !$gsfrm_feed_db->gsfrm_is_feed_active($feeds)) {
				continue;
			}

			$spreadsheetData = $gsfrm_feed_db ? $gsfrm_feed_db->get_config($feeds) : array();

			// Extract Google Sheets configuration
			$spreadsheet_id = esc_attr($spreadsheetData['sheet-id'] ?? '');
			$tab_name = esc_attr($spreadsheetData['sheet-tab-name'] ?? '');
			$tab_id = esc_attr($spreadsheetData['tab-id'] ?? '');

			if ($spreadsheet_id != "" && $tab_name != "" && $tab_id != "") {
				try {
					include_once GSCFRMDFORM_VERSION_ROOT . '/lib/google-sheets.php';
					$doc = new GSCFRMDFORM_Lib();
					$doc->auth();
					$doc->setSpreadsheetId($spreadsheet_id);
					$doc->setWorkTabId($tab_id);
					$doc->add_row_feed($spreadsheet_id, $tab_name, $gscfrmd_base_data, false);
				} catch (Exception $e) {
					Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file("Error sending data to Google Sheets for feed ID: $feeds. " . $e->getMessage());
				}
			} else {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file("Missing spreadsheet configuration for feed ID: $feeds");
			}
		}
	}

	/**
	 * Sends form fields to Google Sheets after a Formidable Forms entry is created.
	 *
	 * @param int $entry_id The ID of the created entry.
	 * @param int $form_id  The ID of the form.
	 */
	public function send_form_fields_to_google_sheets($entry_id, $form_id)
	{
		// Retrieve the form fields for the submitted entry.
		$fields = FrmField::getAll();

		$entry_id = $entry_id;
		$field_ids = array();
		$field_types = array();
		$field_details = array();

		// Iterate through all fields to find form-specific ones.
		foreach ($fields as $field) {
			// Check if the field is a form field.
			if ($field->form_id == $form_id) {
				// Add the field ID to the list of fields to retrieve.
				$field_ids[$field->name] = $field->id;
				$field_types[$field->name] = $field->type;
				$field_details[$field->name] = $field;
			}
		}

		// Retrieve the form fields for the submitted entry.
		$meta_values = array();
		// Add Entry ID first, same convention as send_form_fields_to_google_sheets_feed(),
		// so upsert-by-Entry-ID and a header row that includes "Entry ID" both work here too.
		$meta_values['Entry ID'] = $entry_id;
		foreach ($field_ids as $field_name => $field_id) {
			$meta_value = FrmEntryMeta::get_entry_meta_by_field($entry_id, $field_id);
			$meta_value = $this->gscfrmd_sheet_field_value($field_details[$field_name], $meta_value);
			$meta_values[$field_name] = is_array($meta_value) ? implode(',', $meta_value) : $meta_value;
		}
		$this->gscfrmd_add_entry_display_values($meta_values, $entry_id, $field_types, $field_details);
		// Retrieve the sheet details from the database.
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reading Formidable's own form options row on submit; no core API exposes this and the value must be current.
		$options = $wpdb->get_var($wpdb->prepare("SELECT options FROM {$wpdb->prefix}frm_forms WHERE id=%d", $form_id));
		$options = maybe_unserialize($options);
		$sheet_name = isset($options['sheet_name']) ? sanitize_text_field($options['sheet_name']) : '';
		$sheet_id = isset($options['sheet_id']) ? sanitize_text_field($options['sheet_id']) : '';
		$tab_name = isset($options['tab_name']) ? sanitize_text_field($options['tab_name']) : '';
		$tab_id = isset($options['tab_id']) ? sanitize_text_field($options['tab_id']) : '';
		$range = isset($options['range']) ? sanitize_text_field($options['range']) : '';

		if ((!empty($sheet_id)) && (!empty($tab_name))) {
			try {
				include_once GSCFRMDFORM_VERSION_ROOT . '/lib/google-sheets.php';
				$doc = new GSCFRMDFORM_Lib();
				$doc->auth();
				$doc->setSpreadsheetId($sheet_id);
				$doc->setWorkTabId($tab_id);

				// Entry date / time - formatted with the WordPress General Settings
				// date & time format and the site timezone.
				foreach ($this->gscfrmd_sheet_entry_date_fields($entry_id) as $gscfrmd_dt_key => $gscfrmd_dt_val) {
					$meta_values[$gscfrmd_dt_key] = $gscfrmd_dt_val;
				}
				$doc->add_row_feed($sheet_id, $tab_name, $meta_values, false);
			} catch (Exception $e) {
				// Log any errors that occur during the Google Sheets update.
				$meta_values['ERROR_MSG'] = $e->getMessage();
				$meta_values['TRACE_STK'] = $e->getTraceAsString();
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file($meta_values);
			}
		}
	}

	/**
	 * Rich text fields store HTML. This converts it to plain text:
	 * line breaks and block tags become new lines, all other tags are removed.
	 * Other field types are returned unchanged.
	 */
	protected function gsfrmd_apply_rich_text_setting($field_type, $field_options, $value)
	{
		if (!in_array($field_type, array('rich_text', 'rte'), true)) {
			return $value;
		}
		if (is_array($value)) {
			$value = implode(', ', $this->gsfrmd_flatten_value($value));
		}
		if (!is_scalar($value)) {
			return $value;
		}
		$html = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, get_bloginfo('charset'));
		$html = preg_replace('#<br\s*/?>#i', "\n", $html);
		$html = preg_replace('#</(p|div|li|h[1-6])>#i', "\n", $html);
		$html = wp_strip_all_tags($html);
		return trim($html);
	}

	/**
	 * Turns a nested array / object into a flat list of values (no nulls).
	 */

	private function gsfrmd_flatten_value($value)
	{
		$flat = array();
		foreach ((array) $value as $item) {
			if (is_array($item)) {
				$flat = array_merge($flat, $this->gsfrmd_flatten_value($item));
			} elseif (is_object($item)) {
				$flat = array_merge($flat, $this->gsfrmd_flatten_value((array) $item));
			} elseif ($item !== null) {
				$flat[] = $item;
			}
		}
		return $flat;
	}
}

// Create an instance of the class to initiate the action hook.
new gscfrmdform_onsubmit_data();
