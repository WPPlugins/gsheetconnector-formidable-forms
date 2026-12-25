<?php

/**
 * GDPR notice, Privacy Policy notice and "Powered by" credit for Formidable Forms.
 *
 * - Front end: the GDPR notice and credit are printed below every Formidable
 *   form that is connected to Google Sheets; the Privacy Policy notice is
 *   printed on the site's designated Privacy Policy page.
 * - Admin: AJAX endpoints used by the "GDPR & Privacy Policy" tab to save the
 *   settings and to render a live form preview.
 *
 * @since 2.1.1
 */

if (!defined('ABSPATH')) {
	exit();
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals
class GSFRMD_Privacy
{
	const OPTION = 'gsfrmd_privacy_settings';

	/**
	 * Notice types already printed during this request.
	 *
	 * @var array<string,bool>
	 */
	private static $rendered_notices = array();

	/**
	 * True while the settings tab renders its form preview.
	 *
	 * @var bool
	 */
	private static $previewing = false;

	/**
	 * Default option value (all three toggles off, default texts).
	 *
	 * @return array
	 */
	public static function gsfrmd_defaults()
	{
		return array(
			'privacy'  => array('enabled' => 0, 'text' => '', 'page_id' => 0),
			'gdpr'     => array('enabled' => 0, 'text' => '', 'page_id' => 0),
			'branding' => array('enabled' => 0, 'display' => 'visible', 'nofollow' => 1),
		);
	}

	public function __construct()
	{
		// Admin: save settings / live preview.
		add_action('wp_ajax_gsfrmd_save_privacy_setting', array($this, 'gsfrmd_save_privacy_setting'));
		add_action('wp_ajax_gsfrmd_preview_form', array($this, 'gsfrmd_preview_form'));

		// Front end: notices below connected forms + privacy page fallback.
		add_filter('frm_filter_final_form', array($this, 'append_frontend_notices'), 20);
		add_filter('the_content', array($this, 'append_page_notice_fallback'), 20);
	}

	/**
	 * Saved settings merged with defaults.
	 *
	 * @return array{privacy:array,gdpr:array,branding:array}
	 */
	public static function gsfrmd_get_settings()
	{
		$defaults = self::gsfrmd_defaults();
		$saved    = get_option(self::OPTION, array());
		$saved    = is_array($saved) ? $saved : array();

		return array(
			'privacy'  => wp_parse_args(isset($saved['privacy']) && is_array($saved['privacy']) ? $saved['privacy'] : array(), $defaults['privacy']),
			'gdpr'     => wp_parse_args(isset($saved['gdpr']) && is_array($saved['gdpr']) ? $saved['gdpr'] : array(), $defaults['gdpr']),
			'branding' => wp_parse_args(isset($saved['branding']) && is_array($saved['branding']) ? $saved['branding'] : array(), $defaults['branding']),
		);
	}

	/**
	 * Default Privacy Policy notice text.
	 *
	 * @return string
	 */
	public static function default_privacy_text()
	{
		$google_link = '<a href="' . esc_url('https://policies.google.com/privacy') . '" target="_blank" rel="noopener noreferrer">'
			. esc_html__('Privacy Policy', 'gsheetconnector-formidable-forms') . '</a>';

		$gsc_link = '<a href="' . esc_url('https://www.gsheetconnector.com/privacy-policy') . '" target="_blank" rel="noopener noreferrer">'
			. esc_html__('GSheetConnector Privacy Policy', 'gsheetconnector-formidable-forms') . '</a>';

		$html  = '<p><strong>' . esc_html__('Formidable Form Submissions and Google Sheets Integration', 'gsheetconnector-formidable-forms') . '</strong></p>';
		$html .= '<p>' . esc_html__('When you submit an inquiry through our website\'s Formidable forms, we collect the personal information you provide, such as your name, email address, phone number, and message details, for the purpose of processing your submission, responding to your inquiry, and providing relevant support.', 'gsheetconnector-formidable-forms') . '</p>';

		$html .= '<p><strong>' . esc_html__('Use of Third-Party Services', 'gsheetconnector-formidable-forms') . '</strong></p>';
		$html .= '<p>' . esc_html__('To manage and process form submissions, we may use the following third-party services:', 'gsheetconnector-formidable-forms') . '</p>';
		$html .= '<ul>';
		$html .= '<li><strong>' . esc_html__('Google Sheets (Google LLC):', 'gsheetconnector-formidable-forms') . '</strong> '
			. esc_html__('When a form is connected to Google Sheets, the submitted information may be transmitted to and stored in the connected Google spreadsheet. This allows us to organize submissions, manage inquiries, and follow up on requests. Google\'s handling of personal information is described in its', 'gsheetconnector-formidable-forms')
			. ' ' . $google_link . '.</li>';
		$html .= '<li><strong>' . esc_html__('GSheetConnector:', 'gsheetconnector-formidable-forms') . '</strong> '
			. esc_html__('We use GSheetConnector to integrate supported website forms with Google Sheets. The integration facilitates the transfer of form submission data between the website and the connected Google services. For more information about GSheetConnector\'s data handling practices, please review the', 'gsheetconnector-formidable-forms')
			. ' ' . $gsc_link . '.</li>';
		$html .= '</ul>';

		$html .= '<p><strong>' . esc_html__('Data Sharing and Retention', 'gsheetconnector-formidable-forms') . '</strong></p>';
		$html .= '<p>' . esc_html__('We do not sell personal information collected through our Formidable forms. Access to submitted information is limited to authorized personnel and service providers as necessary for the purposes described in this policy.', 'gsheetconnector-formidable-forms') . '</p>';
		$html .= '<p>' . esc_html__('We retain personal information only for as long as reasonably necessary to fulfill the purpose for which it was collected, provide support, maintain relevant records, or comply with applicable legal obligations. When the information is no longer required, we take appropriate steps to delete it, subject to applicable retention requirements.', 'gsheetconnector-formidable-forms') . '</p>';

		$html .= '<p><strong>' . esc_html__('Your Privacy Rights', 'gsheetconnector-formidable-forms') . '</strong></p>';
		$html .= '<p>' . esc_html__('Depending on your location and applicable data protection laws, you may have the right to request access to, correction of, or deletion of your personal information, or to object to or restrict certain processing activities. To exercise applicable rights or ask questions about how your information is handled, please contact us using the contact details provided on this website.', 'gsheetconnector-formidable-forms') . '</p>';

		return $html;
	}

	/**
	 * Default GDPR notice text.
	 *
	 * @return string
	 */
	public static function default_gdpr_text()
	{
		return esc_html__('Your form submission will be securely sent to and stored in Google Sheets to help us process your request and respond to your inquiry.', 'gsheetconnector-formidable-forms');
	}

	/**
	 * Whether a front-end form is connected to Google Sheets through an active feed.
	 *
	 * @param int $form_id Formidable form id.
	 * @return bool
	 */
	private function is_form_connected($form_id)
	{
		if ($form_id < 1 || !class_exists('GSFRMD_Feed_DB')) {
			return false;
		}

		$feed_db = GSFRMD_Feed_DB::gsfrm_instance();
		foreach ($feed_db->get_feeds_by_form($form_id) as $feed) {
			if ($feed_db->gsfrm_is_feed_active((int) $feed->id)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Append the privacy notice, GDPR notice and credit below a rendered form.
	 *
	 * Hooked to `frm_filter_final_form`, which receives the finished form HTML.
	 * Nothing is added unless the form is connected to Google Sheets (the admin
	 * live preview is the one exception so the notices can be previewed).
	 *
	 * @param mixed $form_html Rendered form markup.
	 * @return mixed
	 */
	public function append_frontend_notices($form_html)
	{
		if (!is_string($form_html) || '' === $form_html) {
			return $form_html;
		}

		// Formidable also runs this filter for its own admin screens; only the
		// plugin's own preview render is allowed to carry notices in admin.
		if (is_admin() && !self::$previewing) {
			return $form_html;
		}

		$form_id = 0;
		if (preg_match('/name=["\']form_id["\']\s+value=["\'](\d+)["\']/', $form_html, $matches)) {
			$form_id = (int) $matches[1];
		}

		if (!self::$previewing && !$this->is_form_connected($form_id)) {
			return $form_html;
		}

		if (!is_admin()) {
			wp_enqueue_style(
				'gsfrmd-frontend',
				GSCFRMDFORM_VERSION_URL . 'assets/css/gsfrmd-frontend.css',
				array(),
				GSCFRMDFORM_VERSION_VERSION
			);
		}

		$settings = self::gsfrmd_get_settings();

		$privacy_notice = $this->gsfrmd_build_notice_markup($settings['privacy'], self::default_privacy_text(), 'gsfrmd-frontend-privacy-notice', 'privacy');
		$gdpr_notice    = $this->gsfrmd_build_notice_markup($settings['gdpr'], '<span>' . self::default_gdpr_text() . '</span>', 'gsfrmd-frontend-gdpr-notice', 'gdpr');

		// Order: privacy notice, GDPR notice, branding credit. The builders escape their own output.
		return $form_html . $privacy_notice . $gdpr_notice . $this->gsfrmd_get_branding_html();
	}

	/**
	 * Branding credit markup ("Powered by GSheetConnector").
	 *
	 * @return string
	 */
	public function gsfrmd_get_branding_html()
	{
		$settings = self::gsfrmd_get_settings();
		$branding = $settings['branding'];

		if (empty($branding['enabled']) || 'visible' !== $branding['display']) {
			return '';
		}

		$rel = !empty($branding['nofollow']) ? 'noopener nofollow' : 'noopener';

		return '<p class="gsfrmd-branding">'
			. esc_html__('Powered by', 'gsheetconnector-formidable-forms') . ' '
			. '<a href="' . esc_url('https://www.gsheetconnector.com/') . '" target="_blank" rel="' . esc_attr($rel) . '">GSheetConnector</a>'
			. '</p>';
	}

	/**
	 * Build the markup for one notice block (privacy or gdpr).
	 *
	 * @param array  $settings     Saved settings for this notice ('enabled', 'text').
	 * @param string $default_text Fallback text if none has been saved.
	 * @param string $css_class    CSS class used for this notice on the front end.
	 * @param string $type         'privacy' or 'gdpr'.
	 * @return string Empty string when the notice is disabled or not applicable.
	 */
	private function gsfrmd_build_notice_markup($settings, $default_text, $css_class, $type)
	{
		if (empty($settings['enabled']) || 1 !== (int) $settings['enabled']) {
			return '';
		}

		// The Privacy Policy notice belongs only on the site's designated
		// Privacy Policy page (Settings > Privacy), never elsewhere and never
		// in the admin form preview.
		if ('privacy' === $type) {
			if (is_admin() || !function_exists('is_privacy_policy') || !is_privacy_policy()) {
				return '';
			}
		}

		// Until the text is customised, the default notice text is shown.
		$text = (string) (isset($settings['text']) ? $settings['text'] : '');
		if ('' === trim(wp_strip_all_tags($text))) {
			$text = (string) $default_text;
		}
		if ('' === trim(wp_strip_all_tags($text))) {
			return '';
		}

		self::$rendered_notices[$type] = true;

		return sprintf(
			'<div class="%s">%s</div>',
			esc_attr($css_class),
			wp_kses_post($text)
		);
	}

	/**
	 * Append the Privacy Policy notice to the end of the Privacy Policy page's
	 * own content when no connected form already printed it.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function append_page_notice_fallback($content)
	{
		if (!is_page() || !in_the_loop() || !is_main_query()) {
			return $content;
		}
		// Already printed below a connected form on this page.
		if (!empty(self::$rendered_notices['privacy'])) {
			return $content;
		}

		$settings       = self::gsfrmd_get_settings();
		$privacy_notice = $this->gsfrmd_build_notice_markup($settings['privacy'], self::default_privacy_text(), 'gsfrmd-frontend-privacy-notice', 'privacy');

		if ('' === $privacy_notice) {
			return $content;
		}

		if (!is_admin()) {
			wp_enqueue_style(
				'gsfrmd-frontend',
				GSCFRMDFORM_VERSION_URL . 'assets/css/gsfrmd-frontend.css',
				array(),
				GSCFRMDFORM_VERSION_VERSION
			);
		}

		return $content . $privacy_notice;
	}

	/**
	 * AJAX: save the Privacy Policy, GDPR and branding settings in one request.
	 *
	 * @return void
	 */
	public function gsfrmd_save_privacy_setting()
	{
		check_ajax_referer('gsfrmd-privacy-setting-ajax-nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-formidable-forms')));
		}

		$branding_display = isset($_POST['gsfrmd_branding_display'])
			? sanitize_key(wp_unslash($_POST['gsfrmd_branding_display']))
			: 'visible';

		$settings = array(
			'privacy'  => array(
				'enabled' => isset($_POST['gsfrmd_privacy_enable']) && 1 === (int) $_POST['gsfrmd_privacy_enable'] ? 1 : 0,
				'text'    => isset($_POST['gsfrmd_privacy_text']) ? wp_kses_post(wp_unslash($_POST['gsfrmd_privacy_text'])) : '',
				'page_id' => 0,
			),
			'gdpr'     => array(
				'enabled' => isset($_POST['gsfrmd_gdpr_enable']) && 1 === (int) $_POST['gsfrmd_gdpr_enable'] ? 1 : 0,
				'text'    => isset($_POST['gsfrmd_gdpr_text']) ? wp_kses_post(wp_unslash($_POST['gsfrmd_gdpr_text'])) : '',
				'page_id' => 0,
			),
			'branding' => array(
				'enabled'  => isset($_POST['gsfrmd_branding_enable']) && 1 === (int) $_POST['gsfrmd_branding_enable'] ? 1 : 0,
				'display'  => ('hidden' === $branding_display) ? 'hidden' : 'visible',
				'nofollow' => isset($_POST['gsfrmd_branding_nofollow']) && 1 === (int) $_POST['gsfrmd_branding_nofollow'] ? 1 : 0,
			),
		);

		update_option(self::OPTION, $settings);
		wp_send_json_success(array('message' => __('Privacy, GDPR & Branding settings saved successfully.', 'gsheetconnector-formidable-forms')));
	}

	/**
	 * AJAX: render a live preview of a Formidable form for the settings tab.
	 *
	 * @return void
	 */
	public function gsfrmd_preview_form()
	{
		check_ajax_referer('gsfrmd-privacy-setting-ajax-nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-formidable-forms')));
		}

		$form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
		if (!$form_id) {
			wp_send_json_error(array('message' => __('Invalid form ID.', 'gsheetconnector-formidable-forms')));
		}

		wp_send_json_success(array('html' => self::gsfrmd_render_form_preview($form_id)));
	}

	/**
	 * Rendered Formidable form HTML (with the notices appended by the filter),
	 * or an empty string if the form does not exist.
	 *
	 * @param int $form_id Formidable form id.
	 * @return string
	 */
	public static function gsfrmd_render_form_preview($form_id)
	{
		global $wpdb;

		$exists = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare("SELECT id FROM {$wpdb->prefix}frm_forms WHERE id = %d", $form_id) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		if (!$exists) {
			return '';
		}

		// Markup is generated and escaped by Formidable Forms; kses would strip form controls.
		// The preview is never submitted, so omit the honeypot field from its markup.
		self::$previewing = true;
		add_filter('frm_run_honeypot', '__return_false');
		try {
			$html = do_shortcode('[formidable id="' . (int) $form_id . '"]');
		} finally {
			remove_filter('frm_run_honeypot', '__return_false');
			self::$previewing = false;
		}

		// Remove stray "Basic Fields" headings from the preview.
		return (string) preg_replace('/<h[1-6][^>]*>\s*Basic Fields\s*<\/h[1-6]>/i', '', $html);
	}
}
$GLOBALS['gsfrmd_privacy'] = new GSFRMD_Privacy();
