<?php
// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit();
}

/**
 * General Settings page template — GSheetConnector for Formidable Forms.
 *
 * Card / toggle UX: a toggle switch, an info notice panel, and a single Save
 * button that stays disabled until the setting actually changes.
 *
 * @since 2.0.0
 */

$gscfrmdform_uninstall_saved_value = get_option('gs_frm_unistall_settings', 'No');
?>

<div class="wrap w-100 m-0">
	<div class="system-general_setting inner-wrap w-100 bg-white p-40">
		<div class="ffinfo-container">
			<form method="post" id="gscfrmdform-general-settings-form">
				<div class="gsc-access-wrapper">
					<div>
						<div class="heading mt-0">
							<?php echo esc_html__('Plugin Preferences', 'gsheetconnector-formidable-forms'); ?>
						</div>
						<p><?php echo esc_html__('Manage how plugin settings and data are handled when the plugin is uninstalled.', 'gsheetconnector-formidable-forms'); ?></p>

						<!-- ===== Delete Plugin Data on Uninstall ===== -->
						<div class="gsc-setting-text d-flex flex-wrap gap-20 justify-between align-center pt-15 pb-15 mt-30 bg-white">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php echo esc_html__('Delete Plugin Data on Uninstall', 'gsheetconnector-formidable-forms'); ?>
								</div>
								<label for="gs_frm_unistall_settings" class="fw-400">
									<?php echo esc_html__('Removes all plugin data (options, metadata) when the plugin is deleted.', 'gsheetconnector-formidable-forms'); ?>
								</label>
							</div>
							<div>
								<input type="hidden" name="gs_frm_unistall_settings" value="No">
								<div class="custom-check">
									<input type="checkbox"
										class="check-toggle gscfrmdform-setting-input"
										id="gs_frm_unistall_settings"
										name="gs_frm_unistall_settings"
										value="Yes"
										<?php echo ('Yes' === $gscfrmdform_uninstall_saved_value) ? 'checked' : ''; ?>>
									<label for="gs_frm_unistall_settings" class="button-toggle"></label>
								</div>
							</div>
						</div>
					</div>

					<div class="gsc-access-info">
						<div class="para-heading fw-600 mb-20"><?php esc_html_e('Uninstall Data Notice', 'gsheetconnector-formidable-forms'); ?></div>
						<ul class="mb-0">
							<li>
								<?php echo esc_html__('Enable this option only if you want a complete cleanup', 'gsheetconnector-formidable-forms'); ?>
							</li>
							<li>
								<?php echo esc_html__('All plugin settings and data will be permanently removed', 'gsheetconnector-formidable-forms'); ?>
							</li>
							<li class="mb-0">
								<?php echo esc_html__('Incorrect settings can delete all sensitive form and user data', 'gsheetconnector-formidable-forms'); ?>
							</li>
						</ul>
					</div>
				</div>

				<div class="text-right mt-30">
					<span class="loading-uninstall"></span>
					<!-- Button starts disabled until a setting changes. -->
					<input
						type="button"
						class="btn btn-primary uninstall-settings-save common-disable"
						name="gs_frm_save_unistall_settings"
						id="gs_frm_save_unistall_settings"
						value="<?php echo esc_attr__('Save Settings', 'gsheetconnector-formidable-forms'); ?>"
						disabled />

					<div id="gscfrmdform-uninstall-msg" class="gsc-msg gsc-success fw-400 text-dark text-center pt-10 pb-10 manual-margin d-none">
						<?php echo esc_html__('Plugin preferences updated successfully.', 'gsheetconnector-formidable-forms'); ?>
					</div>

					<input type="hidden" name="frm-gs-ajax-nonce" id="frm-gs-ajax-nonce"
						value="<?php echo esc_attr(wp_create_nonce('frm-gs-ajax-nonce')); ?>" />
				</div>
			</form>
		</div>
	</div>

	<div id="gscfrmdform-uninstall-free" class="gsfrm-popup-overlay d-none">
		<div class="gsfrm-popup text-center free-to-pro-data">
			<div class="gsc-modal-title gsc-uninstall-modal-title"><?php echo esc_html__('Confirm Data Deletion', 'gsheetconnector-formidable-forms'); ?></div>
			<p class="gsc-modal-text"><?php echo esc_html__('Enabling this option will permanently delete all plugin data, including settings and integrations, when the plugin is uninstalled.', 'gsheetconnector-formidable-forms'); ?></p>
			<p class="gsc-modal-text"><?php echo esc_html__('If you plan to upgrade from Free to Pro, you may lose your existing configuration data.', 'gsheetconnector-formidable-forms'); ?></p>
			<p class="gsc-modal-text"><?php echo esc_html__('Proceed only if you want a complete cleanup. This action cannot be undone.', 'gsheetconnector-formidable-forms'); ?></p>

			<div class="popup-actions d-flex justify-center gap-10">
				<button type="button" class="btn deactivate-btn uninstall-cancel">
					<?php esc_html_e('Cancel', 'gsheetconnector-formidable-forms'); ?>
				</button>
				<button type="button" class="btn btn-primary uninstall-confirm">
					<?php esc_html_e('Enable Deletion', 'gsheetconnector-formidable-forms'); ?>
				</button>
			</div>
		</div>
	</div>
</div>
<div class="wrap w-100 m-0">
	<div class="system-general_setting inner-wrap w-100 bg-white p-40 blur-pro-feature">
		<div class="ffinfo-container">
			<form method="post" id="gscfrmdform-general-settings-form">
				<div class="gsc-access-wrapper">
					<div>
						<div class="heading mt-0">
							<?php echo esc_html__('Rich Text Fields Format Settings', 'gsheetconnector-formidable-forms'); ?>
							<span class="pro-ver"><?php echo esc_html__('PRO', 'gsheetconnector-formidable-forms'); ?></span>
						</div>

						<p>
							<?php echo esc_html__('Choose whether to preserve HTML formatting when importing content from Rich Text Fields into Google Sheets.', 'gsheetconnector-formidable-forms'); ?>
						</p>

						<!-- ===== Enable HTML Formatting for Rich Text Fields ===== -->
						<div class="gsc-setting-text d-flex flex-wrap gap-20 justify-between align-center pt-15 pb-15 mt-30 bg-white">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php echo esc_html__('Enable HTML Formatting for Rich Text Fields', 'gsheetconnector-formidable-forms'); ?>
								</div>

								<label for="gs_frm_rich_text_html" class="fw-400">
									<?php echo esc_html__('Preserve HTML formatting in Rich Text Field content when importing data into Google Sheets.', 'gsheetconnector-formidable-forms'); ?>
								</label>
							</div>

							<div>
								<input type="hidden" name="gs_frm_rich_text_html" value="No">
								<div class="custom-check">
									<input
										type="checkbox"
										class="check-toggle gscfrmdform-setting-rich-input"
										id="gs_frm_rich_text_html"
										name="gs_frm_rich_text_html"
										value="Yes">

									<label
										for="gs_frm_rich_text_html"
										class="button-toggle">
									</label>
								</div>
							</div>
						</div>
					</div>

					<div class="gsc-access-info">
						<div class="para-heading fw-600 mb-20"><?php esc_html_e('HTML Formatting Guide', 'gsheetconnector-formidable-forms'); ?></div>
						<ul class="mb-0">
							<li>
								<?php echo esc_html__('Enable this option to allow HTML content in Product Description and Short Description fields.', 'gsheetconnector-formidable-forms'); ?>
							</li>
							<li>
								<?php echo esc_html__('When enabled, HTML tags from the sheet (e.g., &lt;p&gt;, &lt;br&gt;, &lt;strong&gt;) will be imported as is.', 'gsheetconnector-formidable-forms'); ?>
							</li>
							<li>
								<?php echo esc_html__('Disable this option to import plain text without HTML formatting.', 'gsheetconnector-formidable-forms'); ?>
							</li>
							<li class="mb-0">
								<?php echo esc_html__('Use this option only if your sheet contains valid HTML content.', 'gsheetconnector-formidable-forms'); ?>
							</li>
						</ul>
					</div>
				</div>
		</div>

		<div class="text-right mt-30">
			<span class="loading-	rich-text"></span>

			<!-- Button starts disabled until a setting changes. -->
			<input
				type="button"
				class="btn btn-primary rich-text-settings-save common-disable"
				name="gs_frm_save_rich_text_settings"
				id="gs_frm_save_rich_text_settings"
				value="<?php echo esc_attr__('Save Settings', 'gsheetconnector-formidable-forms'); ?>"
				disabled>


			<input type="hidden" name="frm-gs-ajax-nonce" id="frm-gs-ajax-nonce"
				value="<?php echo esc_attr(wp_create_nonce('frm-gs-ajax-nonce')); ?>" />
		</div>
		</form>
	</div>
</div>