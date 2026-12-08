<?php

/**
 * GDPR & Privacy Policy tab (Pro) - Formidable Forms.
 *
 * Lets the admin edit the GDPR notice and Privacy Policy notice shown on forms
 * connected to Google Sheets, toggle the "Powered by GSheetConnector" credit and
 * preview the result on a live form.
 *
 * @since 2.1.1
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.NamingConventions.PrefixAllGlobals

global $wpdb;
$gsfrmd_settings = GSFRMD_Privacy::gsfrmd_get_settings();
$gsfrmd_privacy  = $gsfrmd_settings['privacy'];
$gsfrmd_gdpr     = $gsfrmd_settings['gdpr'];
$gsfrmd_branding = $gsfrmd_settings['branding'];

// Until the text is customised the editor shows the default notice text.
$gsfrmd_privacy_text = '' !== trim(wp_strip_all_tags((string) $gsfrmd_privacy['text'])) ? $gsfrmd_privacy['text'] : GSFRMD_Privacy::default_privacy_text();
$gsfrmd_gdpr_text    = '' !== trim(wp_strip_all_tags((string) $gsfrmd_gdpr['text'])) ? $gsfrmd_gdpr['text'] : GSFRMD_Privacy::default_gdpr_text();

$gsfrmd_forms = $wpdb->get_results(
	"SELECT id, name FROM {$wpdb->prefix}frm_forms WHERE status = 'published' AND is_template = 0 AND parent_form_id = 0 ORDER BY id ASC"
);

$gsfrmd_privacy_page_id  = (int) get_option('wp_page_for_privacy_policy');
$gsfrmd_privacy_page_url = $gsfrmd_privacy_page_id ? get_permalink($gsfrmd_privacy_page_id) : '';
?>
<div class="wrap w-100 m-0">
	<div class="system-general_setting inner-wrap w-100 bg-white p-40" id="googlesheet">
		<div class="gs-form">
			<div class="gsc-access-wrapper">
				<div>
					<div class="heading mt-0">
						<?php esc_html_e('GDPR & Privacy Policy', 'gsheetconnector-formidable-forms'); ?>
					</div>
					<p><?php esc_html_e('Manage the notices displayed on your connected forms and your website’s Privacy Policy page. Customize the messages to explain how submitted information may be used and stored.', 'gsheetconnector-formidable-forms'); ?></p>

					<!-- GDPR notice -->
					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php esc_html_e('Enable GDPR Notice', 'gsheetconnector-formidable-forms'); ?>
								</div>
								<label for="gsfrmd_gdpr_enable" class="fw-400">
									<?php esc_html_e('Display a notice below Formidable forms connected to Google Sheets through GSheetConnector.', 'gsheetconnector-formidable-forms'); ?>
								</label>
							</div>
							<div>
								<div class="custom-check">
									<input type="checkbox" class="check-toggle" id="gsfrmd_gdpr_enable" name="gsfrmd_gdpr_enable" value="1" <?php checked((int) $gsfrmd_gdpr['enabled'], 1); ?>>
									<label for="gsfrmd_gdpr_enable" class="button-toggle"></label>
								</div>
							</div>
						</div>
						<div class="gdpr-section">
							<div class="mb-30 mt-30">
								<?php
								wp_editor(
									$gsfrmd_gdpr_text,
									'gsfrmdgdprtext',
									array(
										'textarea_name' => 'gsfrmd_gdpr_text',
										'textarea_rows' => 6,
										'media_buttons' => false,
										'teeny'         => false,
										'quicktags'     => false,
										'tinymce'       => array(
											'toolbar1' => 'bold,italic,underline,link,unlink',
											'toolbar2' => '',
										),
									)
								);
								?>
								<p class="gsc-hint mt-10">
									<?php esc_html_e('You can customize this message using the text editor above. The notice is displayed only when this setting is enabled.', 'gsheetconnector-formidable-forms'); ?>
								</p>
							</div>
						</div>
					</div>

					<!-- Branding credit -->
					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php esc_html_e('Enable “Powered by GSheetConnector” credit', 'gsheetconnector-formidable-forms'); ?>
								</div>
								<label for="gsfrmd_branding_enable" class="fw-400">
									<?php esc_html_e('Show a small credit link below your Formidable forms.', 'gsheetconnector-formidable-forms'); ?>
								</label>
							</div>
							<div>
								<div class="custom-check">
									<input type="checkbox" class="check-toggle" id="gsfrmd_branding_enable" name="gsfrmd_branding_enable" value="1" <?php checked((int) $gsfrmd_branding['enabled'], 1); ?>>
									<label for="gsfrmd_branding_enable" class="button-toggle"></label>
								</div>
							</div>
						</div>

						<div class="gsc-branding-section <?php echo empty($gsfrmd_branding['enabled']) ? 'd-none' : ''; ?>">
							<div class="mb-30 mt-30 msg-inner gs-info-box-blue text-dark fw-600 mt-10 mb-10">
								<div class="gsc-branding-preview">
									<?php esc_html_e('Powered by', 'gsheetconnector-formidable-forms'); ?>
									<a href="https://www.gsheetconnector.com/" target="_blank" rel="noopener noreferrer">GSheetConnector ↗</a>
								</div>
								<p class="gsc-hint mt-10 mb-0">
									<?php esc_html_e('Preview of the branding credit', 'gsheetconnector-formidable-forms'); ?>
								</p>
							</div>

							<div class="mb-30 mt-30">
								<div class="systemifo fw-600 text-dark mb-10">
									<?php esc_html_e('Display', 'gsheetconnector-formidable-forms'); ?>
								</div>
								<label class="d-block mb-10">
									<input type="radio" name="gsfrmd_branding_display" value="visible" <?php checked($gsfrmd_branding['display'], 'visible'); ?>>
									<?php esc_html_e('Visible beneath the form notice', 'gsheetconnector-formidable-forms'); ?>
								</label>
								<label class="d-block">
									<input type="radio" name="gsfrmd_branding_display" value="hidden" <?php checked($gsfrmd_branding['display'], 'hidden'); ?>>
									<?php esc_html_e('Hidden', 'gsheetconnector-formidable-forms'); ?>
								</label>
							</div>

							<div class="mb-30 mt-30">
								<label class="d-block">
									<input type="checkbox" name="gsfrmd_branding_nofollow" value="1" <?php checked((int) $gsfrmd_branding['nofollow'], 1); ?>>
									<?php esc_html_e('Add rel="nofollow" to the branding link', 'gsheetconnector-formidable-forms'); ?>
								</label>
							</div>
						</div>
					</div>

					<!-- Privacy Policy notice -->
					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php esc_html_e('Enable Privacy Policy Notice', 'gsheetconnector-formidable-forms'); ?>
								</div>
								<label for="gsfrmd_privacy_enable" class="fw-400">
									<?php esc_html_e('Choose where to display a privacy notice on your website’s designated Privacy Policy page.', 'gsheetconnector-formidable-forms'); ?>
								</label>
							</div>
							<div>
								<div class="custom-check">
									<input type="checkbox" class="check-toggle" id="gsfrmd_privacy_enable" name="gsfrmd_privacy_enable" value="1" <?php checked((int) $gsfrmd_privacy['enabled'], 1); ?>>
									<label for="gsfrmd_privacy_enable" class="button-toggle"></label>
								</div>
							</div>
						</div>
						<div class="gdpr-privacy-section">
							<div class="mb-30 mt-30">
								<div class="gsc-privacy-policy-display">
									<div class="systemifo fw-600 text-dark mb-10">
										<?php esc_html_e('Display On', 'gsheetconnector-formidable-forms'); ?>
									</div>
									<?php if ($gsfrmd_privacy_page_url) : ?>
										<div class="d-flex justify-between">
											<p class="gsc-description">
												<?php esc_html_e('Shown on your website’s designated Privacy Policy page.', 'gsheetconnector-formidable-forms'); ?>
											</p>
											<a href="<?php echo esc_url($gsfrmd_privacy_page_url); ?>" target="_blank" rel="noopener noreferrer" class="gsc-privacy-policy-link">
												<?php esc_html_e('View Privacy Policy Page', 'gsheetconnector-formidable-forms'); ?>
											</a>
										</div>
									<?php else : ?>
										<p class="gsc-description">
											<?php esc_html_e('No Privacy Policy page has been selected. Please configure one in Settings → Privacy.', 'gsheetconnector-formidable-forms'); ?>
										</p>
									<?php endif; ?>
								</div>
							</div>
							<div class="mb-30 mt-30">
								<?php
								wp_editor(
									$gsfrmd_privacy_text,
									'gsfrmdprivacytext',
									array(
										'textarea_name' => 'gsfrmd_privacy_text',
										'textarea_rows' => 6,
										'media_buttons' => false,
										'teeny'         => false,
										'quicktags'     => false,
										'tinymce'       => array(
											'toolbar1' => 'bold,italic,underline,link,unlink',
											'toolbar2' => '',
										),
									)
								);
								?>
								<p class="gsc-hint mt-10">
									<?php esc_html_e('Customize this message to match your website’s data practices. The notice is displayed according to the setting selected above.', 'gsheetconnector-formidable-forms'); ?>
								</p>
							</div>
						</div>
					</div>
				</div>

				<div class="gsc-access-info">
					<div class="para-heading fw-700 mb-20"><?php esc_html_e('GDPR Notices', 'gsheetconnector-formidable-forms'); ?></div>
					<div class="gsc-preview-wrap">
						<div class="mb-10">
							<label class="mb-10" for="gsfrmd_preview_form">
								<?php esc_html_e('Form Preview', 'gsheetconnector-formidable-forms'); ?>
							</label>
							<select id="gsfrmd_preview_form" class="gsc-select">
								<?php if (!empty($gsfrmd_forms)) : ?>
									<?php foreach ($gsfrmd_forms as $gsfrmd_index => $gsfrmd_form) : ?>
										<option value="<?php echo esc_attr($gsfrmd_form->id); ?>" <?php selected(0, $gsfrmd_index); ?>>
											<?php echo esc_html('' !== (string) $gsfrmd_form->name ? $gsfrmd_form->name : '#' . (int) $gsfrmd_form->id); ?>
										</option>
									<?php endforeach; ?>
								<?php else : ?>
									<option value=""><?php esc_html_e('No forms found', 'gsheetconnector-formidable-forms'); ?></option>
								<?php endif; ?>
							</select>
						</div>
						<div id="gsfrmd_form_preview">
							
							<?php
							if (!empty($gsfrmd_forms)) {
								// Form markup is generated and escaped by Formidable Forms; kses would strip form controls.
								echo GSFRMD_Privacy::gsfrmd_render_form_preview((int) $gsfrmd_forms[0]->id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							} else {
							?>
								<p><?php esc_html_e('No Formidable forms found.', 'gsheetconnector-formidable-forms'); ?></p>
							<?php
							}
							?>
						</div>
					</div>
				</div>
			</div>

			<div class="text-right mt-30">
				<span class="gsfrmd_privacy_loder"></span>
				<input type="button" class="btn btn-primary" name="gsfrmd_privacy_save" id="gsfrmd_privacy_save" value="<?php echo esc_attr__('Save Settings', 'gsheetconnector-formidable-forms'); ?>" />
				<div id="gsfrmd-privacy-popup" class="gsc-msg gsc-success d-none fw-400 text-dark text-center pt-10 pb-10 manual-margin">
					<?php esc_html_e('Settings saved successfully.', 'gsheetconnector-formidable-forms'); ?>
				</div>
			</div>
			<input type="hidden" name="gsfrmd-privacy-setting-ajax-nonce" id="gsfrmd-privacy-setting-ajax-nonce" value="<?php echo esc_attr(wp_create_nonce('gsfrmd-privacy-setting-ajax-nonce')); ?>" />
		</div>
	</div>
</div>