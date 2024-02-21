<?php

/**
 * File Description: This file handles the processing of a specific form submission.
 *
 * @package GSheetConnector for Formidable Forms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$gscfrmdform_client_id      = get_option( 'gscfrmdform_client_id' );
$gscfrmdform_secret_id      = get_option( 'gscfrmdform_secret_id' );
$gscfrmdform_manual_code_db = get_option( 'gscfrmdform_access_manual_code' );

$gscfrmdform_code = '';
$header           = '';
if ( isset( $_GET['code'] ) ) {
	if ( is_string( $_GET['code'] ) ) {
		$gscfrmdform_code = sanitize_text_field( wp_unslash( $_GET['code'] ) );
	}
	update_option( 'is_new_client_secret_gscfrmdform', 1 );
	$header = esc_url_raw( admin_url( 'admin.php?page=formidable-form-google-sheet-config' ) );
}

?>  
<div class="side">  
	<div class="card-wp">
		<span class="gscfrmdform-setting-field log-setting">
			<input type="hidden" name="redirect_auth_gscfrmdform" id="redirect_auth_gscfrmdform"
					value="<?php echo esc_attr( isset( $header ) ? $header : '' ); ?>">
			<!-- set nonce -->
			<input type="hidden" name="gs-ajax-nonce" id="gs-ajax-nonce" value="<?php echo esc_attr( wp_create_nonce( 'gs-ajax-nonce' ) ); ?>" />
			<h2 class="titles">
				<span class="title1"><?php esc_html_e( 'Formidable Forms - ', 'gsheetconnector-for-formidable-forms' ); ?></span>
				<span class="title"><?php esc_html_e( 'Google Sheet Integration', 'gsheetconnector-for-formidable-forms' ); ?></span>
			</h2>
			<hr>
			<!-- manual api start -->
			<div class="inside">
			<p class="gs-alert">
				<?php echo esc_html( __( 'Create new google APIs with Client ID and Client Secret keys to get an access for the google drive and google sheets. ', 'gsheetconnector-for-formidable-forms' ) ); ?>
			</p>
			<p id="gscfrmdform-validation-message" style="color: #2bb723;"></p>
			<span class="error_msg" id="error_spread" style="color: #d63638;"></span>
			<div class="wg_api_option_gscfrmdform">
				<div class="wg_api_label_gscfrmdform">
					<label><?php echo esc_html( __( 'Client Id', 'gsheetconnector-for-formidable-forms' ) ); ?></label>
				</div>
				<div class="wg_api_input_gscfrmdform">
					<input type="text" name="gscfrmdform-client-id" id="gscfrmdform-client-id"
						value="<?php echo esc_attr( $gscfrmdform_client_id ); ?>"
						placeholder="<?php echo esc_html( __( 'Client ID', 'gsheetconnector-for-formidable-forms' ) ); ?>" />
				</div>
			</div>

			<div class="wg_api_option_gscfrmdform">
				<div class="wg_api_label_gscfrmdform">
					<label><?php echo esc_html( __( 'Client Secret', 'gsheetconnector-for-formidable-forms' ) ); ?></label>
				</div>
				<div class="wg_api_input_gscfrmdform">
					<input type="text" name="gscfrmdform-secret-id" id="gscfrmdform-secret-id"
						value="<?php echo esc_attr( $gscfrmdform_secret_id ); ?>"
						placeholder="<?php echo esc_html( __( 'Client Secret', 'gsheetconnector-for-formidable-forms' ) ); ?>" />
				</div>
			</div>

			<?php
			if ( ! empty( get_option( 'gscfrmdform_token_manual' ) ) && get_option( 'gscfrmdform_token_manual' ) !== '' ) {
				// resolved - google sheet permission issues - START
				if ( ! empty( get_option( 'gscfrmdform_verify' ) ) && ( get_option( 'gscfrmdform_verify' ) == 'invalid-auth' ) ) {
					?>
			<p style="color:#c80d0d; font-size: 14px; border: 1px solid;padding: 8px;">
					<?php
					echo esc_html( __( 'Something went wrong! It looks you have not given the permission of Google Drive and Google Sheets from your google account.Please Deactivate Auth and Re-Authenticate again with the permissions.', 'gsheetconnector-for-formidable-forms' ) );
					?>
			</p>
			<p style="color:#c80d0d;border: 1px solid;padding: 8px;">
				<img width="350px" src="<?php echo esc_url( GSCFRMDFORM_VERSION_URL ); ?>assets/img/permission_screen.png">
			</p>
			<p style="color:#c80d0d; font-size: 14px; border: 1px solid;padding: 8px;">
					<?php echo esc_html( __( 'Also,', 'gsheetconnector-for-formidable-forms' ) ); ?><a href="https://myaccount.google.com/permissions"
					target="_blank"> <?php echo esc_html( __( 'Click Here ', 'gsheetconnector-for-formidable-forms' ) ); ?></a>
					<?php echo esc_html( __( 'and if it displays "GSheetConnector for WP Contact Forms" under Third-party apps with account access then remove it.', 'gsheetconnector-for-formidable-forms' ) ); ?>
			</p>
					<?php
				}
				// resolved - google sheet permission issues - END
				// connected email account.
				else {

					$google_sheet  = new GSCFRMDFORM_Lib();
					$email_account = $google_sheet->gsheet_print_google_account_email_manual();

					if ( ! empty( $email_account ) ) {
						?>
			<div class="wg_api_option_gscfrmdform">
				<div class="wg_api_label_gscfrmdform">
					<label><?php echo esc_html( __( 'Connected Email Account', 'gsheetconnector-for-formidable-forms' ) ); ?></label>
				</div>
				<div class="wg_api_input_gscfrmdform">
					<p class="connected-account-manual-gscfrmdform">
									<?php
									printf( esc_html__( '%s', 'gsheetconnector-for-formidable-forms' ), esc_html( $email_account ) );
									?>
					<p>
				</div>
			</div>
						<?php } else { ?>
			<p style="color:red">
						<?php echo esc_html( __( 'Something wrong ! Your Auth code may be wrong or expired Please Deactivate and Do Re-Auth Code ', 'gsheetconnector-for-formidable-forms' ) ); ?>
			</p>
						<?php
						}
				}
			}

					$gscfrmdform_code = '';
			if ( isset( $_GET['code'] ) ) { // phpcs:ignore
				// phpcs:ignore
                $gscfrmdform_code = sanitize_text_field( $_GET['code'] );
			}

			?>
			<?php
			if ( $gscfrmdform_client_id !== '' || $gscfrmdform_secret_id !== '' ) {
				if ( ! ( empty( $gscfrmdform_manual_code_db ) ) ) {
					$auth_butt_display  = 'none';
					$auth_input_display = 'block';
				} elseif ( ! empty( $gscfrmdform_code ) ) {
					$auth_butt_display  = 'none';
					$auth_input_display = 'block';
				} else {
					$auth_butt_display  = 'block';
					$auth_input_display = 'none';
				}
				?>

			<div class="wg_api_option_gscfrmdform">
				<div class="wg_api_label_gscfrmdform">
					<label><?php echo esc_html( __( 'Client Token', 'gsheetconnector-for-formidable-forms' ) ); ?></label>
				</div>
				<div class="wg_api_input_gscfrmdform">
				<input type="text"
					value="<?php echo ( ! isset( $gscfrmdform_code ) || $gscfrmdform_code === '' ) && ( isset( $gscfrmdform_manual_code_db ) || $gscfrmdform_manual_code_db !== '' ) ? esc_attr( $gscfrmdform_manual_code_db ) : esc_attr( $gscfrmdform_code ); ?>"
					name="gscfrmdform-client-token" id="gscfrmdform-client-token" placeholder=""
					style="display: <?php echo esc_attr( $auth_input_display ); ?>" disabled />
					
					<?php
					if ( get_option( 'gscfrmdform_token_manual' ) !== '' ) {
						$gscfrmdform_auth_url = GSCFRMDFORM_Lib::getClient_auth( 0, $gscfrmdform_client_id, $gscfrmdform_secret_id );
						?>
					<div class="wg_api_option_auth_url_gscfrmdform" style="display: <?php echo esc_attr( $auth_butt_display ); ?>">
						<a href="<?php echo esc_url( $gscfrmdform_auth_url ); ?>" id="authlink_gscfrmdform" target="_blank">
							<div class="gscfrmdform-button-auth gscfrmdform-button-secondary">
								<!-- <?php echo esc_html__( 'Click here to generate an Authentication Token', 'gsheetconnector-for-formidable-forms' ); ?> -->
								<img src="<?php echo esc_url( GSCFRMDFORM_VERSION_URL . '/assets/img/btn_google_signin_dark_pressed_web.png' ); ?>" class="button_frmdform">
							</div>
						</a>
					</div>

					<?php } ?>
				</div>
			</div>

			<input type="button" class="gscfrmdform-deactivate-auth" name="gscfrmdform-deactivate-auth"
				id="gscfrmdform-deactivate-auth" value="Deactivate"
				style="display:<?php echo ( $gscfrmdform_manual_code_db !== '' ) ? 'block' : 'none'; ?>">
				<?php } ?>

				<div class="wg_api_option_gscfrmdform">
				<input type="button" class="gscfrmdform-save" name="save-gscfrmdform-manual" id="save-gscfrmdform-manual" value="Save">
				<?php if ( empty( $gscfrmdform_manual_code_db ) ) { ?>
				<input type="reset" class="gscfrmdform-reset" name="save-gscfrmdform-reset" id="save-gscfrmdform-reset" value="Reset">
			<?php } ?>
			</div>
			<span class="loading-sign-gscfrmdform">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
		</div>	
			<!-- manual api end -->   
		</span>
		</span>
	</div>
</div>
