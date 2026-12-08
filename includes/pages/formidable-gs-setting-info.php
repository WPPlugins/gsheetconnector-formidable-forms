<?php
/*
 * frmdforms configuration and Intigration page
 * @since 1.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit();
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only admin screen; query args (tab, code, form_id, feed_id) only pick which view to render.

// Hide Formidable's own settings footer links on our screen.
add_filter('frm_show_footer_links', '__return_false');

$active_tab = isset($_GET['tab']) && sanitize_text_field(wp_unslash($_GET['tab'])) ? sanitize_text_field(wp_unslash($_GET['tab'])) : 'dashboard';

// Google OAuth redirects back with ?code=... - that handshake is processed on the Integration tab.
if (isset($_GET['code']) && is_string($_GET['code'])) {
	$active_tab = 'integration';
}

$allowed_tags = array(
	'a' => array(
		'href' => array(),
		'title' => array(),
	),
	'br' => array(),
	'em' => array(),
	'strong' => array(),
);

$active_tab_name = '';
if ($active_tab == 'dashboard') {
	$active_tab_name = esc_html__('Dashboard', 'gsheetconnector-formidable-forms');
} elseif ($active_tab == 'integration') {
	$active_tab_name = esc_html__('Integration', 'gsheetconnector-formidable-forms');
} elseif ($active_tab == 'form_feed_settings') {
	$active_tab_name = esc_html__('Form Feeds', 'gsheetconnector-formidable-forms');
} elseif ($active_tab == 'settings') {
	$active_tab_name = esc_html__('Settings', 'gsheetconnector-formidable-forms');
} elseif ($active_tab == 'system_status') {
	$active_tab_name = esc_html__('System Status', 'gsheetconnector-formidable-forms');
} elseif ($active_tab == 'gdpr_privacy') {
	$active_tab_name = esc_html__('GDPR & Privacy Policy', 'gsheetconnector-formidable-forms');
} elseif ($active_tab == 'extensions') {
	$active_tab_name = esc_html__('Extensions', 'gsheetconnector-formidable-forms');
}
$plugin_version = defined('GSCFRMDFORM_VERSION_VERSION') ? GSCFRMDFORM_VERSION_VERSION : 'N/A';
$gsfrm_base_url = admin_url('admin.php?page=formidable-form-google-sheet-config');
$gsfrm_notice_token         = get_option('frmgsc_gs_token');
$gsfrm_notice_verify        = get_option('gscfrmdform_verify');
$gsfrm_notice_authenticated = (!empty($gsfrm_notice_token) && 'valid' === $gsfrm_notice_verify);
$gsfrm_integration_url      = admin_url('admin.php?page=formidable-form-google-sheet-config&tab=integration');
$gsfrm_notice_nonce         = wp_create_nonce('gs-ajax-nonce');
if (!get_option('gscfrmd_plugin_activated_at')) {
	update_option('gscfrmd_plugin_activated_at', time());
}
$gsfrm_pro_bar_dismissed = ('yes' === get_option('gscfrmd_pro_notice_dismissed')) || isset($_COOKIE['gsheet_frmd_pro_notice_dismissed']);
$gsfrm_notice_dismissed = static function ($key) {
	return get_option('gscfrmd_notice_' . $key) === 'dismissed';
};
$gsfrm_notice_snoozed = static function ($key) {
	$gsfrm_t = get_option('gscfrmd_notice_' . $key . '_time');
	return $gsfrm_t && (time() - (int) $gsfrm_t < 15 * DAY_IN_SECONDS);
};
$gsfrm_activated_at    = (int) get_option('gscfrmd_plugin_activated_at');
$gsfrm_review_time_ok  = $gsfrm_activated_at && (time() - $gsfrm_activated_at >= 2 * DAY_IN_SECONDS);

$gsfrm_show_auth_slide    = !$gsfrm_notice_authenticated;
$gsfrm_show_upgrade_slide = $gsfrm_notice_authenticated && !$gsfrm_notice_dismissed('upgrade') && !$gsfrm_notice_snoozed('upgrade');
$gsfrm_show_review_slide  = $gsfrm_notice_authenticated && $gsfrm_review_time_ok && !$gsfrm_notice_dismissed('review') && !$gsfrm_notice_snoozed('review');
$gsfrm_show_addons_slide  = $gsfrm_notice_authenticated && !$gsfrm_notice_dismissed('addons') && !$gsfrm_notice_snoozed('addons');
$gsfrm_has_notice_slide   = $gsfrm_show_auth_slide || $gsfrm_show_upgrade_slide || $gsfrm_show_review_slide || $gsfrm_show_addons_slide;
$gsfrm_slide_index        = 0;
$gsfrm_auth = "";
if (!empty($gsfrm_notice_token) && 'valid' === $gsfrm_notice_verify && class_exists('GSCFRMDFORM_Lib')) {

	$gscfrmdform_lib_frm = new GSCFRMDFORM_Lib();
	$gscfrmdform_email   = $gscfrmdform_lib_frm->gsheet_print_google_account_email();
	if (!empty($gscfrmdform_email)) {
		$gsfrm_auth = esc_html__('Existing', 'gsheetconnector-formidable-forms');
	}
} else {

	$gsfrm_auth = "Auth Required";
}
?>
<div class="d-none">
	<div class="gsfrmd-selected-method" data-value="<?php echo esc_attr($gsfrm_auth); ?>">
	</div>
</div>
<div class="gsfrmd-free">
	<?php if (!$gsfrm_pro_bar_dismissed) : ?>
		<div id="gsfrm-pro-notice-bar" class="pro-header-notice">
			<span class="pro-notice-bar-message">
				<?php esc_html_e("You're using GSheetConnector for Formidable Forms. To unlock more features consider ", 'gsheetconnector-formidable-forms'); ?>
				<a href="https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro" target="_blank" rel="noopener noreferrer"><?php esc_html_e('upgrading to Pro', 'gsheetconnector-formidable-forms'); ?></a>
			</span>
			<button type="button" id="gsfrm-pro-dismiss-notice" title="<?php esc_attr_e('Dismiss this message', 'gsheetconnector-formidable-forms'); ?>" class="pro-dismiss">
				<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path d="M15.8327 5.34175L14.6577 4.16675L9.99935 8.82508L5.34102 4.16675L4.16602 5.34175L8.82435 10.0001L4.16602 14.6584L5.34102 15.8334L9.99935 11.1751L14.6577 15.8334L15.8327 14.6584L11.1744 10.0001L15.8327 5.34175Z" fill="#fff"></path>
				</svg>
			</button>
			<input type="hidden" id="gsfrm-notice-nonce" value="<?php echo esc_attr(wp_create_nonce('gs-ajax-nonce')); ?>" />
		</div>
	<?php endif; ?>
	<?php if ($gsfrm_has_notice_slide) : ?>
		<div class="notification-gsc-notice-slider">
			<input type="hidden" id="gsfrm-notice-slider-nonce" value="<?php echo esc_attr($gsfrm_notice_nonce); ?>" />
			<div class="notification-gsc-slider-track">
				<?php if ($gsfrm_show_auth_slide) : ?>
					<div class="notification-gsc-slide<?php echo (0 === $gsfrm_slide_index++) ? ' active' : ''; ?>">
						<div class="gsc-activate-banner">
							<div class="gsc-activate-content">
								<div class="gsc-activate-content-header"><?php esc_html_e('Authenticate with Your Google Account', 'gsheetconnector-formidable-forms'); ?></div>
								<p><?php esc_html_e('Your connection has expired or has not been set up yet.', 'gsheetconnector-formidable-forms'); ?></p>
								<p><?php esc_html_e('Please reauthenticate with your Google account to continue syncing data without interruptions.', 'gsheetconnector-formidable-forms'); ?></p>
								<div class="gsc-activate-actions">
									<a href="<?php echo esc_url($gsfrm_integration_url); ?>" class="gsc-btn-activate link-hover-white text-decoration-none"><?php esc_html_e('Authenticate Now', 'gsheetconnector-formidable-forms'); ?></a>
									<a href="https://www.gsheetconnector.com/docs/formidable-forms-gsheetconnector" target="_blank" rel="noopener noreferrer" class="gsc-btn-skip text-decoration-none"><?php esc_html_e('Learn How', 'gsheetconnector-formidable-forms'); ?></a>
								</div>
							</div>
						</div>
					</div>
				<?php endif; ?>
				<?php if ($gsfrm_show_review_slide) :
				?>
					<div class="notification-gsc-slide<?php echo (0 === $gsfrm_slide_index++) ? ' active' : ''; ?>">
						<div class="gsc-review-banner">

							<div class="gsc-ad-content">
								<div class="gsc-review-heading"><?php esc_html_e('Enjoying the Plugin?', 'gsheetconnector-formidable-forms'); ?></div>
								<p><?php esc_html_e('If you are enjoying the plugin, please consider leaving a 5-star review. Your support helps us improve and grow.', 'gsheetconnector-formidable-forms'); ?></p>
								<div class="gsc-review-actions gsc-ad-actions">
									<a href="https://wordpress.org/plugins/gsheetconnector-formidable-forms/#reviews" target="_blank" rel="noopener noreferrer" class="gsc-btn-upgrade link-hover-white text-decoration-none"><?php esc_html_e('Ok, you deserve it!', 'gsheetconnector-formidable-forms'); ?></a>
									<button type="button" class="gsc-dismiss-btn gsfrm-notice-dismiss" data-key="review"><?php esc_html_e('I already did', 'gsheetconnector-formidable-forms'); ?></button>
									<a href="https://www.gsheetconnector.com/docs/formidable-forms-gsheetconnector" target="_blank" rel="noopener noreferrer" class="gsfrm-notice-later"><?php esc_html_e('I need help', 'gsheetconnector-formidable-forms'); ?></a>
									<button type="button" class="gsc-dismiss-btn text-decoration-none" data-key="review"><?php esc_html_e('Maybe Later', 'gsheetconnector-formidable-forms'); ?></button>
								</div>
							</div>
							<button type="button" class="gsc-ad-close gsfrm-notice-dismiss" data-key="review">&times;</button>
						</div>
					</div>
				<?php endif;
				?>
				<?php if ($gsfrm_show_upgrade_slide) : ?>
					<div class="notification-gsc-slide<?php echo (0 === $gsfrm_slide_index++) ? ' active' : ''; ?>">
						<div class="gsc-upgrade-banner">

							<div class="gsc-upgrade-content">
								<div class="gsc-upgrade-heading"><?php esc_html_e('Unlock Advance Features of Formidable Forms Pro version 🚀', 'gsheetconnector-formidable-forms'); ?></div>
								<p><?php esc_html_e('Use advanced features like Manual Authentication and automatic field mapping, no need to create columns in Google Sheets manually.', 'gsheetconnector-formidable-forms'); ?></p>
								<p><?php esc_html_e('Choose only the fields you need with simple toggles, use advanced tags, sync past form entries, and get priority support.', 'gsheetconnector-formidable-forms'); ?></p>
								<div class="gsc-upgrade-actions">
									<a href="https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro" target="_blank" rel="noopener noreferrer" class="gsc-btn-upgrade link-hover-white text-decoration-none"><?php esc_html_e('View License Types', 'gsheetconnector-formidable-forms'); ?></a>
									<a href="https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro#features" target="_blank" rel="noopener noreferrer" class="gsfrm-notice-later"><?php esc_html_e('Compare Features', 'gsheetconnector-formidable-forms'); ?></a>
									<button type="button" class="gsc-dismiss-btn text-decoration-none" data-key="upgrade"><?php esc_html_e('Maybe Later', 'gsheetconnector-formidable-forms'); ?></button>
								</div>
							</div>
							<button type="button" class="gsc-upgrade-close gsfrm-notice-dismiss" data-key="upgrade">&times;</button>
						</div>
					</div>
				<?php endif; ?>
				<?php if ($gsfrm_show_addons_slide) : ?>
					<div class="notification-gsc-slide<?php echo (0 === $gsfrm_slide_index++) ? ' active' : ''; ?>">
						<div class="gsc-ad-banner">
							<div class="gsc-ad-content">
								<div class="gsc-ad-content-header"><?php esc_html_e('Enhance Your Setup', 'gsheetconnector-formidable-forms'); ?></div>
								<p><?php esc_html_e('Extend your workflow with our add-ons.', 'gsheetconnector-formidable-forms'); ?></p>
								<p><?php esc_html_e('Discover tools that integrate seamlessly and help you get more done.', 'gsheetconnector-formidable-forms'); ?></p>
								<div class="gsc-ad-actions">
									<a href="https://www.gsheetconnector.com/plugins" target="_blank" rel="noopener noreferrer" class="gsc-btn-ad link-hover-white text-decoration-none"><?php esc_html_e('Explore Add-ons', 'gsheetconnector-formidable-forms'); ?></a>
									<a href="https://www.gsheetconnector.com/docs" target="_blank" rel="noopener noreferrer" class="gsc-dismiss-btn gsc-btn-ad text-decoration-none"><?php esc_html_e('View Details', 'gsheetconnector-formidable-forms'); ?></a>
									<button type="button" class="gsc-btn-later  gsfrm-notice-later" data-key="addons"><?php esc_html_e('Maybe Later', 'gsheetconnector-formidable-forms'); ?></button>
								</div>
							</div>
							<button type="button" class="gsc-ad-close gsfrm-notice-dismiss" data-key="addons">&times;</button>
						</div>
					</div>
				<?php endif; ?>
			</div>
			<div class="notification-gsc-slider-arrows">
				<button type="button" class="notification-gsc-slider-btn prev">&#10094;</button>
				<button type="button" class="notification-gsc-slider-btn next">&#10095;</button>
			</div>
		</div>
	<?php endif; ?>
	<div class="gsheet-header-wrapper pt-10 pb-10 justify-between bg-white">
		<div class="container">
			<div class="row justify-between align-center">
				<div class="left-gsheet-header d-flex align-center">
					<div class="gsheet-header-logo">
						<a href="https://www.gsheetconnector.com/docs/formidable-forms-gsheetconnector" target="_blank" rel="noopener noreferrer"><i class="d-block"></i></a>
					</div>
					<div class="gsheet-header-logo-text">
						<a href="https://www.gsheetconnector.com/docs/formidable-forms-gsheetconnector" class="text-decoration-none" target="_blank" rel="noopener noreferrer">
							<div class="line-height-zero m-0">
								<span class="title fw-600"><?php echo esc_html__('GSheetConnector for Formidable Forms', 'gsheetconnector-formidable-forms'); ?></span>
							</div>
						</a>
						<small class="p-0">v<?php echo esc_html($plugin_version); ?></small>
					</div>
				</div>
				<div class="right-gsheet-header">
					<ul class="d-flex gap-10">
						<li><a href="https://www.gsheetconnector.com/docs/formidable-forms-gsheetconnector" class="d-flex justify-center align-center bg-white text-decoration-none" title="<?php esc_attr_e('Documentation', 'gsheetconnector-formidable-forms'); ?>" target="_blank" rel="noopener noreferrer"><svg width="20px" height="20px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M18 6.00002V6.75002H18.75V6.00002H18ZM15.7172 2.32614L15.6111 1.58368L15.7172 2.32614ZM4.91959 3.86865L4.81353 3.12619H4.81353L4.91959 3.86865ZM5.07107 6.75002H18V5.25002H5.07107V6.75002ZM18.75 6.00002V4.30604H17.25V6.00002H18.75ZM15.6111 1.58368L4.81353 3.12619L5.02566 4.61111L15.8232 3.0686L15.6111 1.58368ZM4.81353 3.12619C3.91638 3.25435 3.25 4.0227 3.25 4.92895H4.75C4.75 4.76917 4.86749 4.63371 5.02566 4.61111L4.81353 3.12619ZM18.75 4.30604C18.75 2.63253 17.2678 1.34701 15.6111 1.58368L15.8232 3.0686C16.5763 2.96103 17.25 3.54535 17.25 4.30604H18.75ZM5.07107 5.25002C4.89375 5.25002 4.75 5.10627 4.75 4.92895H3.25C3.25 5.9347 4.06532 6.75002 5.07107 6.75002V5.25002Z" fill="#666"></path>
									<path d="M8 12H16" stroke="#666" stroke-width="1.5" stroke-linecap="round"></path>
									<path d="M8 15.5H13.5" stroke="#666" stroke-width="1.5" stroke-linecap="round"></path>
									<path d="M4 6V19C4 20.6569 5.34315 22 7 22H17C18.6569 22 20 20.6569 20 19V14M4 6V5M4 6H17C18.6569 6 20 7.34315 20 9V10" stroke="#666" stroke-width="1.5" stroke-linecap="round"></path>
								</svg></a></li>
						<li><a href="https://wordpress.org/support/plugin/gsheetconnector-formidable-forms/" class="d-flex justify-center align-center bg-white text-decoration-none" title="<?php esc_attr_e('Support', 'gsheetconnector-formidable-forms'); ?>" target="_blank" rel="noopener noreferrer"><svg width="20px" height="20px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path d="M18 6L14.8284 9.17157M14.8284 9.17157C14.1046 8.44772 13.1046 8 12 8C10.8954 8 9.89543 8.44772 9.17157 9.17157M14.8284 9.17157C15.5523 9.89543 16 10.8954 16 12C16 13.1046 15.5523 14.1046 14.8284 14.8284M18 18L14.8284 14.8284M14.8284 14.8284C14.1046 15.5523 13.1046 16 12 16C10.8954 16 9.89543 15.5523 9.17157 14.8284M6 18L9.17157 14.8284M9.17157 14.8284C8.44772 14.1046 8 13.1046 8 12C8 10.8954 8.44772 9.89543 9.17157 9.17157M6 6L9.17157 9.17157M21 12C21 16.9706 16.9706 21 12 21C7.02944 21 3 16.9706 3 12C3 7.02944 7.02944 3 12 3C16.9706 3 21 7.02944 21 12Z" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
								</svg></a></li>
						<li><a href="https://wordpress.org/plugins/gsheetconnector-formidable-forms/#developers" class="d-flex justify-center align-center bg-white text-decoration-none" title="<?php esc_attr_e('Changelog', 'gsheetconnector-formidable-forms'); ?>" target="_blank" rel="noopener noreferrer"><svg width="20px" height="20px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
									<path fill-rule="evenodd" clip-rule="evenodd" d="M19.4423 2.60315C19.7838 2.77155 20 3.11926 20 3.50001V7.46482L20.8906 8.05856C22.2084 8.93711 23 10.4162 23 12C23 13.5838 22.2084 15.0629 20.8906 15.9415L20 16.5352V19.5C20 19.8774 19.7876 20.2226 19.4507 20.3927C19.1139 20.5627 18.7101 20.5287 18.4064 20.3048C18.4064 20.3048 18.4064 20.3048 18.4064 20.3048C18.4064 20.3048 18.4064 20.3047 18.4063 20.3047L18.4063 20.3047L18.4054 20.3041L18.4012 20.301L18.3831 20.2876L18.3098 20.2344C18.2453 20.1876 18.1506 20.1194 18.0313 20.0349C17.7926 19.8657 17.4571 19.6319 17.0712 19.3747C16.2873 18.8523 15.3391 18.2625 14.5765 17.9059C13.1878 17.2566 11.7408 16.7733 10.6322 16.4513C10.1547 16.3125 9.74373 16.2048 9.43209 16.1275C8.63487 17.4199 8.92926 19.1226 10.1451 20.0682C11.3765 21.026 10.6993 23 9.13919 23H6C5.59997 23 5.23843 22.7616 5.08085 22.3939L4.69925 21.5035C3.87957 19.5909 3.83735 17.4342 4.58156 15.491L4.62696 15.3725C2.51738 14.8594 1 12.9633 1 10.7539C1 8.12839 3.12838 6.00001 5.75387 6.00001H9C9.02628 6.00001 9.05256 6.00104 9.07876 6.00311C9.07893 6.00313 9.0791 6.00314 9.07927 6.00315C9.07943 6.00317 9.07959 6.00318 9.07974 6.00319C9.07975 6.00319 9.07975 6.00319 9.07976 6.00319L9.08164 6.00333L9.10038 6.00461C9.1185 6.00579 9.14773 6.00754 9.18726 6.00945C9.26636 6.01329 9.38647 6.01774 9.54125 6.01952C9.85127 6.02309 10.2977 6.01586 10.8305 5.97193C11.9038 5.8834 13.2878 5.64894 14.6043 5.08164C15.3591 4.75639 16.2945 4.1762 17.0738 3.64858C17.456 3.38981 17.7874 3.15279 18.023 2.98068C18.1406 2.89473 18.2339 2.82527 18.2972 2.77773L18.369 2.72362L18.3866 2.71022L18.3906 2.70716L18.3913 2.70662L18.3913 2.70658L18.3914 2.70655C18.6934 2.47485 19.1009 2.43476 19.4423 2.60315ZM8 8.00001H5.75387C4.23295 8.00001 3 9.23295 3 10.7539C3 12.1213 4.00336 13.2816 5.35646 13.4789L6.14107 13.5933L8 13.8515V8.00001ZM10 14.2079C10.3214 14.2886 10.7267 14.396 11.1901 14.5306C12.3557 14.8692 13.9087 15.3859 15.4235 16.0941C16.2629 16.4866 17.2274 17.082 18 17.5909V16V8.00001V5.43572C17.2289 5.9496 16.2582 6.54673 15.3957 6.91837C13.8127 7.6005 12.1967 7.86604 10.9949 7.96516C10.6233 7.9958 10.2876 8.01083 10 8.0169V14.2079ZM7.36806 15.7829L6.64962 15.6832L6.44927 16.2063C5.89112 17.6637 5.92278 19.2812 6.53754 20.7157L6.6594 21H8.22938C6.9697 19.5684 6.63958 17.5343 7.36806 15.7829ZM20 14.1152C20.6294 13.5985 21 12.8238 21 12C21 11.1762 20.6294 10.4015 20 9.88478V14.1152Z" fill="#666" />
								</svg></a></li>
					</ul>
				</div>
			</div>
		</div>
	</div>
	<div class="breadcrumb-wrapper pt-13 pb-13 text-uppercase fw-500 text-gray">
		<div class="container">
			<a href="<?php echo esc_url($gsfrm_base_url); ?>" class="text-primary text-decoration-none"><?php echo esc_html__('Google Sheet', 'gsheetconnector-formidable-forms'); ?></a>
			<span>/</span>
			<span><?php echo esc_html($active_tab_name); ?></span>
		</div>
	</div>
	<?php
	$tabs = array(
		'dashboard' => esc_html__('Dashboard', 'gsheetconnector-formidable-forms'),
		'integration' => esc_html__('Integration', 'gsheetconnector-formidable-forms'),
		'form_feed_settings' => esc_html__('Form Feeds', 'gsheetconnector-formidable-forms'),
		'settings' => esc_html__('Settings', 'gsheetconnector-formidable-forms'),
		'system_status' => esc_html__('System Status', 'gsheetconnector-formidable-forms'),
		'gdpr_privacy' => esc_html__('GDPR & Privacy Policy', 'gsheetconnector-formidable-forms'),
		'extensions' => esc_html__('Extensions', 'gsheetconnector-formidable-forms')

	);
	echo '<div class="nav-tab-wrapper d-flex justify-flex-start w-100 m-0">';
	foreach ($tabs as $tab => $name) {
		$class = ($tab == $active_tab) ? ' nav-tab-active' : '';
		echo '<a class="nav-tab text-decoration-none fw-500 text-center' . esc_attr($class) . '" href="' . esc_url(
			add_query_arg(
				array(
					'page' => 'formidable-form-google-sheet-config',
					'tab' => $tab,
				),
				admin_url('admin.php')
			)
		) . '">' . wp_kses($name, $allowed_tags) . '</a>';
	}
	echo '</div><div class="wrap-gsc">';
	switch ($active_tab) {
		case 'dashboard':
			include GSCFRMDFORM_VERSION_PATH . 'includes/pages/dashboard.php';
			break;
		case 'integration':
			echo '<div class="wrap w-100 m-0"><div class="inner-wrap w-100 bg-white p-40">';
			include GSCFRMDFORM_VERSION_PATH . 'includes/class-formidable-forms-integration.php';
			echo '</div></div>';
			break;
		case 'form_feed_settings':
			if (isset($_GET['form_id']) && isset($_GET['feed_id'])) {
				echo '<div class="wrap w-100 m-0"><div class="inner-wrap w-100 bg-white p-40">';
				$form_id = intval($_GET['form_id']);
				$feed_id = intval($_GET['feed_id']);
				include(GSCFRMDFORM_VERSION_PATH . "includes/pages/edit-feed.php");
				echo '</div></div>';
			} else {
				include(GSCFRMDFORM_VERSION_PATH . "includes/pages/gsc-feed-google-sheet.php");
			}
			break;
		case 'settings':
			include GSCFRMDFORM_VERSION_PATH . "includes/pages/google-sheet-settings.php";
			break;
		case 'system_status':
			include GSCFRMDFORM_VERSION_PATH . 'includes/pages/formidable-forms-integrate-system-info.php';
			break;
		case 'gdpr_privacy':
			include GSCFRMDFORM_VERSION_PATH . 'includes/pages/gdpr-privacy-policy.php';
			break;
		case 'extensions':
			include GSCFRMDFORM_VERSION_PATH . 'includes/pages/extensions/extensions.php';
			break;
	}
	?>
</div><!-- .wrap-gsc -->
<div class="gsfrmd-free">
	<?php if ($active_tab != 'dashboard') { ?>
		<div class="common-section-gsc-promo-wrapper">
			<!-- Left Image Area -->
			<div class="d-flex flex-wrap gap-50 align-center">
				<div class="gsfrmd-to-gsheet">
					<img src="<?php echo esc_url(GSCFRMDFORM_VERSION_URL); ?>/assets/img/formidable-addon.webp">
				</div>
				<!-- Right Content -->
				<div class="common-section-gsc-promo-content">
					<div class="common-section-heading"><?php echo esc_html(__('Advanced Tools for Easy Spreadsheet Control', 'gsheetconnector-formidable-forms')); ?></div>
					<p class="mb-0"><?php echo esc_html(__('Improve your sheet management with smart automation and flexible customization features.', 'gsheetconnector-formidable-forms')); ?></p>
					<div class="d-flex gap-40">
						<ul>
							<li><?php echo esc_html__('Google Sheets API v4', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('One-Click Authentication', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Authenticated Email Display', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Click & Fetch Automation', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Create New Spreadsheet', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Manually Adding Sheet Name & Tab Name', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Freeze & Color Headers', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Automated Sheet Name & Tab Name', 'gsheetconnector-formidable-forms'); ?></li>

						</ul>
						<ul>
							<li><?php echo esc_html__('Multiple Feeds to Sheets', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Send Missed Entries to GSheet', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Custom Ordering', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Drag-and-Drop Column Order', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Enable/Disable Sheet Headers', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Headers On / Off + Rename', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Image / PDF Attachment Link', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Dynamic Fields & Advanced Fields', 'gsheetconnector-formidable-forms'); ?></li>
						</ul>
						<ul>
							<li><?php echo esc_html__('Cron Schedule', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Role Management', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Quick Configuration', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Multi-Language Support', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Multi-Site Support', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Latest WP & PHP Support', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Excellent Priority Customer Support', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Comprehensive Documentation', 'gsheetconnector-formidable-forms'); ?></li>
						</ul>
					</div>
					<div class="mt-30 d-flex align-center gap-20">
						<a href="https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro" target="_blank" class="btn btn-primary link-hover-white text-decoration-none"><?php echo esc_html__('Upgrad Now', 'gsheetconnector-formidable-forms'); ?></a>
						<a class="text-decoration-none free-pro-btn" href="https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro#compare" target="_blank"><?php echo esc_html__('Free vs Pro', 'gsheetconnector-formidable-forms'); ?></a>
					</div>
				</div>
			</div>
		</div>
	<?php } ?>
	<!--End Common Pro Feature-->
</div>
</div><!-- .gsfrmd-free -->
<?php include(GSCFRMDFORM_VERSION_PATH . "/includes/pages/admin-footer.php"); ?>