<?php

/**
 * Global admin notices for GSheetConnector Formidable Forms.
 *
 * Shows on every admin screen except the plugin's own page, until the Google
 * account is authenticated, plus a review request after the plugin has been
 * active for two days.
 *
 * @since 2.1.1
 */

if (!defined('ABSPATH')) {
	exit;
}

add_action('admin_notices', 'gsfrmd_free_global_notices');
add_action('admin_enqueue_scripts', 'gsfrmd_free_global_enqueue_assets');
add_action('wp_ajax_gsfrmd_free_global_notice_action', 'gsfrmd_free_global_notice_ajax');

/**
 * Clear the cached auth state whenever an auth-related option changes.
 */
function gsfrmd_free_global_clear_auth_cache()
{
	delete_transient('gsfrmd_free_global_auth_state');
}

foreach (array('frmgsc_gs_token', 'gscfrmdform_verify') as $gsfrmd_free_global_opt) {
	add_action('add_option_' . $gsfrmd_free_global_opt, 'gsfrmd_free_global_clear_auth_cache');
	add_action('update_option_' . $gsfrmd_free_global_opt, 'gsfrmd_free_global_clear_auth_cache');
	add_action('delete_option_' . $gsfrmd_free_global_opt, 'gsfrmd_free_global_clear_auth_cache');
}
unset($gsfrmd_free_global_opt);

/**
 * Same logic as the plugin's own Dashboard, cached so Google is not
 * called on every admin page load.
 */
function gsfrmd_free_global_is_authenticated()
{
	$cached = get_transient('gsfrmd_free_global_auth_state');
	if (false !== $cached) {
		return 'yes' === $cached;
	}

	$token            = get_option('frmgsc_gs_token');
	$verify           = get_option('gscfrmdform_verify');
	$is_authenticated = false;

	if (!empty($token) && 'valid' === $verify && class_exists('GSCFRMDFORM_Lib')) {
		try {
			$google_sheet     = new GSCFRMDFORM_Lib();
			$email            = $google_sheet->gsheet_print_google_account_email();
			$is_authenticated = !empty($email);
		} catch (Exception $e) {
			$is_authenticated = false;
		}
	}

	set_transient('gsfrmd_free_global_auth_state', $is_authenticated ? 'yes' : 'no', 10 * MINUTE_IN_SECONDS);

	return $is_authenticated;
}

function gsfrmd_free_global_is_snoozed($key, $days = 3)
{
	$time = get_option('gsfrmd_free_notice_' . $key . '_time');
	return $time && (time() - (int) $time < absint($days) * DAY_IN_SECONDS);
}

function gsfrmd_free_global_is_plugin_page()
{
	$page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return 'formidable-form-google-sheet-config' === $page;
}

/**
 * Whether the auth notice must show on this request.
 */
function gsfrmd_free_global_should_show()
{
	if (!current_user_can('manage_options') || gsfrmd_free_global_is_plugin_page()) {
		return false;
	}

	if (gsfrmd_free_global_is_authenticated()) {
		delete_option('gsfrmd_free_notice_auth_time');
		return false;
	}

	return !gsfrmd_free_global_is_snoozed('auth');
}

/**
 * Whether the global review notice must show on this request.
 */
function gsfrmd_free_global_review_should_show()
{
	if (
		!current_user_can('manage_options')
		|| gsfrmd_free_global_is_plugin_page()
		|| !gsfrmd_free_global_is_authenticated()
		|| 'dismissed' === get_option('gscfrmd_notice_review')
	) {
		return false;
	}

	$activated_at = (int) get_option('gscfrmd_plugin_activated_at');
	if (!$activated_at || time() - $activated_at < 2 * DAY_IN_SECONDS) {
		return false;
	}

	$snoozed_at = (int) get_option('gscfrmd_notice_review_time');
	return !$snoozed_at || time() - $snoozed_at >= 15 * DAY_IN_SECONDS;
}

/**
 * Load CSS and JS only when the notice is going to be printed.
 */
function gsfrmd_free_global_enqueue_assets()
{
	if (!gsfrmd_free_global_should_show() && !gsfrmd_free_global_review_should_show()) {
		return;
	}

	$css_path = GSCFRMDFORM_VERSION_PATH . 'assets/css/gsfrmd-free-notices.css';
	$js_path  = GSCFRMDFORM_VERSION_PATH . 'assets/js/gsfrmd-free-notices.js';

	wp_enqueue_style(
		'gsfrmd-free-global-notices',
		GSCFRMDFORM_VERSION_URL . 'assets/css/gsfrmd-free-notices.css',
		array(),
		GSCFRMDFORM_VERSION_VERSION . (file_exists($css_path) ? '.' . filemtime($css_path) : '')
	);

	wp_enqueue_script(
		'gsfrmd-free-global-notices',
		GSCFRMDFORM_VERSION_URL . 'assets/js/gsfrmd-free-notices.js',
		array(),
		GSCFRMDFORM_VERSION_VERSION . (file_exists($js_path) ? '.' . filemtime($js_path) : ''),
		true
	);

	wp_localize_script(
		'gsfrmd-free-global-notices',
		'gsfrmdFreeGlobal',
		array(
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce'    => wp_create_nonce('gsfrmd_free_global_notice'),
		)
	);
}

/**
 * Print the auth notice.
 */
function gsfrmd_free_global_notices()
{
	$show_auth   = gsfrmd_free_global_should_show();
	$show_review = gsfrmd_free_global_review_should_show();
	if (!$show_auth && !$show_review) {
		return;
	}
?>
	<div class="gsfrmd-free">
		<?php if ($show_auth) : ?>
			<div class="gsfrmd-activate-banner">
				<div class="gsfrmd-activate-logo">
					<img
						src="<?php echo esc_url(GSCFRMDFORM_VERSION_URL); ?>assets/img/formidable-addon.webp"
						alt="<?php esc_attr_e('GSheetConnector', 'gsheetconnector-formidable-forms'); ?>" />
				</div>
				<div class="gsfrmd-activate-content">
					<div class="gsfrmd-activate-content-header">
						<?php esc_html_e('Authenticate with Your Google Account', 'gsheetconnector-formidable-forms'); ?>
					</div>
					<p><?php esc_html_e('Your connection has expired or hasn’t been set up yet.', 'gsheetconnector-formidable-forms'); ?></p>
					<p>
						<?php
						echo wp_kses_post(
							__('Your Google connection for <strong>GSheetConnector for Formidable Forms</strong> is missing or expired. Please authenticate to continue syncing data without interruptions.', 'gsheetconnector-formidable-forms')
						);
						?>
					</p>
					
					<div class="gsfrmd-activate-actions">
						<a href="<?php echo esc_url(admin_url('admin.php?page=formidable-form-google-sheet-config&tab=integration')); ?>" class="gsfrmd-btn-activate">
							<?php esc_html_e('Authenticate Now', 'gsheetconnector-formidable-forms'); ?>
						</a>
						<a href="<?php echo esc_url('https://www.gsheetconnector.com/docs/formidable-forms-gsheetconnector/'); ?>" target="_blank" rel="noopener noreferrer" class="gsfrmd-btn-secondary">
							<?php esc_html_e('Learn How', 'gsheetconnector-formidable-forms'); ?>
						</a>
					</div>
				</div>
				<button type="button" class="gsfrmd-upgrade-close" data-do="snooze" data-notice="auth" aria-label="<?php esc_attr_e('Dismiss', 'gsheetconnector-formidable-forms'); ?>">✕</button>
			</div>
		<?php endif; ?>
		<?php if ($show_review) : ?>
			<div class="gsfrmd-review-banner">
				<div class="gsfrmd-activate-logo">
					<img
						src="<?php echo esc_url(GSCFRMDFORM_VERSION_URL); ?>assets/img/formidable-addon.webp"
						alt="<?php esc_attr_e('GSheetConnector', 'gsheetconnector-formidable-forms'); ?>" />
				</div>
				<div class="gsfrmd-review-content">
					<div class="gsfrmd-review-heading"><?php esc_html_e('Enjoying the Plugin?', 'gsheetconnector-formidable-forms'); ?></div>

					<p>
						<?php
						echo wp_kses_post(
							__('If you are enjoying <strong>GSheetConnector for Formidable Forms</strong> please consider leaving a 5-star review. Your support helps us improve and grow.', 'gsheetconnector-formidable-forms')
						);
						?>
					</p>
					<div class="gsfrmd-review-actions">
						<a href="https://wordpress.org/plugins/gsheetconnector-formidable-forms/#reviews" target="_blank" rel="noopener noreferrer" class="gsfrmd-review-button"><?php esc_html_e('Ok, you deserve it!', 'gsheetconnector-formidable-forms'); ?></a>
						<button type="button" data-do="dismiss" data-notice="review" class="gsfrmd-review-dismiss"><?php esc_html_e('I already did', 'gsheetconnector-formidable-forms'); ?></button>
						<a href="https://www.gsheetconnector.com/docs/formidable-forms-gsheetconnector" target="_blank" rel="noopener noreferrer" class="gsfrmd-review-help"><?php esc_html_e('I need help', 'gsheetconnector-formidable-forms'); ?></a>
						<button type="button" data-do="snooze" data-notice="review" class="gsfrmd-review-dismiss"><?php esc_html_e('Maybe Later', 'gsheetconnector-formidable-forms'); ?></button>
					</div>
				</div>
				<button type="button" class="gsfrmd-review-close" data-do="dismiss" data-notice="review" aria-label="<?php esc_attr_e('Dismiss review notice', 'gsheetconnector-formidable-forms'); ?>">&times;</button>
			</div>
		<?php endif; ?>
	</div>
<?php
}

/**
 * AJAX: snooze the auth notice or dismiss/snooze the review notice.
 */
function gsfrmd_free_global_notice_ajax()
{
	check_ajax_referer('gsfrmd_free_global_notice', 'nonce');

	if (!current_user_can('manage_options')) {
		wp_send_json_error();
	}

	$notice = isset($_POST['notice']) ? sanitize_key(wp_unslash($_POST['notice'])) : '';
	$action = isset($_POST['do']) ? sanitize_key(wp_unslash($_POST['do'])) : '';

	if ('auth' === $notice && 'snooze' === $action) {
		update_option('gsfrmd_free_notice_auth_time', time());
		wp_send_json_success();
	}

	if ('review' !== $notice || !in_array($action, array('dismiss', 'snooze'), true)) {
		wp_send_json_error();
	}

	if ('dismiss' === $action) {
		update_option('gscfrmd_notice_review', 'dismissed');
	} else {
		update_option('gscfrmd_notice_review_time', time());
	}

	wp_send_json_success();
}
