<?php
// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit();
}

/**
 * Role Permissions - PRO feature (design-only preview in the free plugin).
 *
 * The controls are rendered disabled; saving is available only in the Pro plugin.
 *
 * @since 2.0.0
 */

$gscfrmdform_pro_url = 'https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro';
?>
<div class="card">
	<!--Start Pro Setting(Roll Permissions)-->
	<div class="gsc-pro-promo ml-15 mr-pro-15">

		<div class="gsc-pro-header">
			<div class="gsc-pro-icon">
				<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#28a745" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<path d="M5 19c-1 1-2 1-3 1 0-1 0-2 1-3l4-4"></path>
					<path d="M14 3l7 7"></path>
					<path d="M9 18l-4 4"></path>
					<path d="M15 3c2 0 6 4 6 6-2 2-6 6-8 8l-6-6c2-2 6-8 8-8z"></path>
					<circle cx="15" cy="9" r="1.5"></circle>
				</svg>
			</div>
			<div>
				<div class="unlock-header"><?php echo esc_html(__('Unlock Role-Based Access Control', 'gsheetconnector-formidable-forms')); ?></div>
				<span class="gsc-pro-badge"><?php echo esc_html(__('Advanced options are available in PRO', 'gsheetconnector-formidable-forms')); ?></span>
			</div>
		</div>
		<!-- Feature Tabs -->
		<div class="gsc-pro-tabs pt-20 pb-20 pl-20 pr-20">
			<div>
				<div class="mb-20 fw-600 text-dark pro-roll-sub-header"><?php echo esc_html(__('Role Permissions', 'gsheetconnector-formidable-forms')); ?></div>
				<div class="gsc-pro-grid">
					<ul>
						<li><?php esc_html_e('Allow specific WordPress roles', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Enable/disable integration access', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Control form feed visibility', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Restrict settings management', 'gsheetconnector-formidable-forms'); ?></li>
					</ul>
				</div>
			</div>
			<div>
				<div class="mb-20 fw-600 text-dark pro-roll-sub-header"><?php echo esc_html(__('Security Control', 'gsheetconnector-formidable-forms')); ?></div>
				<div class="gsc-pro-grid">
					<ul>
						<li><?php esc_html_e('Prevent unauthorized changes', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Secure Google Sheet credentials', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Role-based configuration control', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Protect integration settings', 'gsheetconnector-formidable-forms'); ?></li>
					</ul>
				</div>
			</div>
			<div>
				<div class="mb-20 fw-600 text-dark pro-roll-sub-header"><?php echo esc_html(__('Management Benefits', 'gsheetconnector-formidable-forms')); ?></div>
				<div class="gsc-pro-grid">
					<ul>
						<li><?php esc_html_e('Grant access to trusted editors', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Hide settings from subscribers', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Team-based permission structure', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Improved dashboard security', 'gsheetconnector-formidable-forms'); ?></li>
					</ul>
				</div>
			</div>
			<div>
				<div class="mb-20 fw-600 text-dark pro-roll-sub-header"><?php echo esc_html(__('Audit & Monitoring', 'gsheetconnector-formidable-forms')); ?></div>
				<div class="gsc-pro-grid">
					<ul>
						<li><?php esc_html_e('Track role-based changes', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Monitor integration access', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Review permission updates', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php esc_html_e('Maintain admin accountability', 'gsheetconnector-formidable-forms'); ?></li>
					</ul>
				</div>
			</div>
		</div>

		<!-- CTA -->
		<div class="gsc-pro-footer text-center">
			<a href="https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro"
				target="_blank"
				class="btn btn-primary text-decoration-none link-hover-white">
				<?php echo esc_html(__('Upgrade to Unlock', 'gsheetconnector-formidable-forms')); ?>
			</a>
		</div>

	</div>
	<!--End Pro Setting(Roll Permissions)-->

	<div class="wrap w-100 m-0">
		<div class="inner-wrap w-100 bg-white p-40 blur-pro-feature">
			<div class="heading mt-0">
				<?php echo esc_html__('Access Management', 'gsheetconnector-formidable-forms'); ?>
				<span class="pro-ver"><?php echo esc_html__('PRO', 'gsheetconnector-formidable-forms'); ?></span>
			</div>
			<p><?php echo esc_html__('Control which user roles are allowed to access and manage the Google Sheets integration for your forms.', 'gsheetconnector-formidable-forms'); ?></p>
			<div class="card">
				<div class="gsc-access-wrapper mt-30">
					<!-- ===== Plugin Access Control ===== -->
					<div class="gsc-access-box bg-white pt-15 pb-15 pl-15 pr-15">
						<div class="para-heading fw-600 mb-20">
							<?php echo esc_html__('Plugin Access Control', 'gsheetconnector-formidable-forms'); ?>
						</div>
						<p><?php echo esc_html__('Control who can configure Google Sheets integration inside Contact Formidables forms.', 'gsheetconnector-formidable-forms'); ?></p>

						<div class="gsc-role-card mb-10">
							<div class="custom-check d-flex justify-between alien-center">
								<label class="d-flex align-center gap-10"><?php echo esc_html__('Administrator', 'gsheetconnector-formidable-forms'); ?></label>
								<input type="checkbox" class="check-toggle" disabled checked>
								<label class="button-toggle"></label>
							</div>
						</div>
						<div class="gsc-role-card mb-10">
							<div class="custom-check d-flex justify-between alien-center">
								<label class="d-flex align-center gap-10"><?php echo esc_html__('Editor', 'gsheetconnector-formidable-forms'); ?></label>
								<input type="checkbox" class="check-toggle" disabled>
								<label class="button-toggle"></label>
							</div>
						</div>
						<div class="gsc-role-card mb-10">
							<div class="custom-check d-flex justify-between alien-center">
								<label class="d-flex align-center gap-10"><?php echo esc_html__('Author', 'gsheetconnector-formidable-forms'); ?></label>
								<input type="checkbox" class="check-toggle" disabled>
								<label class="button-toggle"></label>
							</div>
						</div>
						<div class="gsc-role-card mb-10">
							<div class="custom-check d-flex justify-between alien-center">
								<label class="d-flex align-center gap-10"><?php echo esc_html__('Contributor', 'gsheetconnector-formidable-forms'); ?></label>
								<input type="checkbox" class="check-toggle" disabled>
								<label class="button-toggle"></label>
							</div>
						</div>

					</div>
					<div class="gsc-access-info">
						<div class="para-heading fw-600 mb-20"><?php echo esc_html__('Permission Guidelines', 'gsheetconnector-formidable-forms'); ?></div>
						<ul>
							<li><?php echo esc_html__('Control which user roles can access the GSheetConnector plugin', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Allow selected users to manage Google Sheets integration settings', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Restrict access to sensitive features like feeds, logs, and configurations', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Only enabled roles will see the plugin menu or dashboard widget', 'gsheetconnector-formidable-forms'); ?></li>
							<li><?php echo esc_html__('Recommended: Allow only Administrators and trusted Editors', 'gsheetconnector-formidable-forms'); ?></li>
						</ul>
					</div>
				</div>
			</div>
			<div class="gsc-access-wrapper mt-30">
				<div class="gs-form">


					<!-- ===== Form Permission ===== -->
					<div class="gsc-access-box bg-white pt-15 pb-15 pl-15 pr-15">
						<div class="para-heading fw-600 mb-20">
							<?php echo esc_html__('Form Permission', 'gsheetconnector-formidable-forms'); ?>
							<p><?php echo esc_html__('Control who can configure Google Sheets integration inside Formidable forms.', 'gsheetconnector-formidable-forms'); ?></p>
						</div>

						<div class="gsc-role-card mb-10">
							<div class="custom-check d-flex justify-between alien-center">
								<label class="d-flex align-center gap-10"><?php echo esc_html__('Administrator', 'gsheetconnector-formidable-forms'); ?></label>
								<input type="checkbox" class="check-toggle" disabled checked>
								<label class="button-toggle"></label>
							</div>
						</div>
						<div class="gsc-role-card mb-10">
							<div class="custom-check d-flex justify-between alien-center">
								<label class="d-flex align-center gap-10"><?php echo esc_html__('Editor', 'gsheetconnector-formidable-forms'); ?></label>
								<input type="checkbox" class="check-toggle" disabled>
								<label class="button-toggle"></label>
							</div>
						</div>
						<div class="gsc-role-card mb-10">
							<div class="custom-check d-flex justify-between alien-center">
								<label class="d-flex align-center gap-10"><?php echo esc_html__('Author', 'gsheetconnector-formidable-forms'); ?></label>
								<input type="checkbox" class="check-toggle" disabled>
								<label class="button-toggle"></label>
							</div>
						</div>
						<div class="gsc-role-card mb-10">
							<div class="custom-check d-flex justify-between alien-center">
								<label class="d-flex align-center gap-10"><?php echo esc_html__('Contributor', 'gsheetconnector-formidable-forms'); ?></label>
								<input type="checkbox" class="check-toggle" disabled>
								<label class="button-toggle"></label>
							</div>
						</div>

					</div>
				</div>

				<div class="gsc-access-info">
					<div class="para-heading fw-600 mb-20"><?php echo esc_html__('Permission Guidelines', 'gsheetconnector-formidable-forms'); ?></div>
					<ul>
						<li><?php echo esc_html__('Control which user roles can access Google Sheet settings inside Formidable Forms', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php echo esc_html__('Allow users to configure sheet connections in individual forms', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php echo esc_html__('Manage access to "Google Sheet Pro" tab in Formidable Forms editor', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php echo esc_html__('Prevent unauthorized users from modifying form integrations', 'gsheetconnector-formidable-forms'); ?></li>
						<li><?php echo esc_html__('Recommended: Allow only Administrators and trusted Editor', 'gsheetconnector-formidable-forms'); ?></li>
					</ul>
				</div>
			</div>

			<div class="select-info text-right mt-30">
				<a href="<?php echo esc_url($gscfrmdform_pro_url); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary button-large link-hover-white text-decoration-none">
					<?php echo esc_html__('Save Settings', 'gsheetconnector-formidable-forms'); ?>
				</a>
			</div>
		</div>
	</div>
</div>