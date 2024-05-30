<?php

/**
 * File Description: This file handles the processing of a specific form submission.
 *
 * @package GSheetConnector Formidable Forms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$gscfrmdform_client_id      = get_option( 'gscfrmdform_client_id' );
$gscfrmdform_secret_id      = get_option( 'gscfrmdform_secret_id' );
$gscfrmdform_manual_code_db = get_option( 'gscfrmdform_access_manual_code' );
$gscfrmdform_code_db      = get_option('frmgsc_gs_access_code');
$gscfrmdform_manual_setting = get_option('gscfrmdform_manual_setting');
$token = get_option('frmgsc_gs_token');
$token_manual = get_option('gscfrmdform_token_manual');


$gscfrmdform_code = '';
$header           = ''; 
if ( isset( $_GET['code'] ) ) {
	if ( is_string( $_GET['code'] ) ) {
		$gscfrmdform_code = sanitize_text_field( wp_unslash( $_GET['code'] ) );
	}
	update_option( 'is_new_client_secret_frmgsc', 1 );
	$header = esc_url_raw( admin_url( 'admin.php?page=formidable-form-google-sheet-config' ) );
}

?>
<!-- Save Google API Setting Option-->
<hr>
<div class="card-wp dropdownoption">
    <label for="gscfrmdform_dro_option">Choose Google API Setting :</label>
    <select id="gscfrmdform_dro_option" name="gscfrmdform_dro_option">
        <option value="gscfrmdform_existing" selected>Use Existing Client/Secret Key (Auto Google API Configuration) </option>
        <option value="gscfrmdform_manual">Use Manual Client/Secret Key (Use Your Google API Configuration)</option>
    </select>
    <p class="int-meth-btn-gscfrmdform"><input type="button" name="save-method-api-gscfrmdform" id="save-method-api-gscfrmdform"
            value="<?php _e('Save', 'wc-gsheetconnector-pro'); ?>" class="button button-primary" />
            &nbsp;
        <span class="loading-sign-gscfrmdform-method-api">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
    </p>
</div>
<input type="hidden" name="get_code" id="get_code" value="<?php echo (isset($_GET['code']) && $_GET['code']!="") ?'1':'0'; ?>">
<input type="hidden" name="gscfrmdform_manual_setting" id="gscfrmdform_manual_setting" value="<?php echo $gscfrmdform_manual_setting ?>">

<input type="hidden" name="redirect_auth_gscfrmdform" id="redirect_auth_gscfrmdform" value="<?php echo (isset($header)) ?$header:''; ?>">

<input type="hidden" name="gs-ajax-nonce" id="gs-ajax-nonce" value="<?php echo wp_create_nonce( 'gs-ajax-nonce' ); ?>" />

<!-- Auto Settings START -->
<?php if($gscfrmdform_manual_setting == 0){ ?>
	<div class="card-wp api_existing_setting_gscfrmdfrm">
	    <h2 class="titles">
	        <span class="title1"><?php esc_html_e( 'Formidable Forms - ', 'gsheetconnector-formidable-forms' ); ?></span>
	        <span class="title"><?php esc_html_e( 'Google Sheet Integration', 'gsheetconnector-formidable-forms' ); ?></span>    
	    </h2>
	    <hr>
	    <?php if ( empty( get_option( 'frmgsc_gs_token' ) ) ) { ?>
	    <div class="wpform-gs-alert-kk" id="google-drive-msg">
	        <p class="wpform-gs-alert-heading">
	            <?php esc_html_e( 'Authenticate with your Google account, follow these steps:', 'gsheetconnector-formidable-forms' ); ?>
	        </p>
	        <ol class="wpform-gs-alert-steps">
	            <li><?php esc_html_e( 'Click on the "Sign In With Google" button.', 'gsheetconnector-formidable-forms' ); ?></li>
	            <li><?php esc_html_e( 'Grant permissions for the following:', 'gsheetconnector-formidable-forms' ); ?>
	                <ul class="wpform-gs-alert-permissions">
	                    <li><?php esc_html_e( 'Google Drive', 'gsheetconnector-for-formidableforms' ); ?></li>
	                    <li><?php esc_html_e( 'Google Sheets', 'gsheetconnector-for-formidableforms' ); ?></li>
	                </ul>
	                <p class="wpform-gs-alert-note">
	                    <?php esc_html_e( 'Ensure that you enable the checkbox for each of these services.', 'gsheetconnector-formidable-forms' ); ?>
	                </p>
	            </li>
	            <li><?php esc_html_e( 'This will allow the integration to access your Google Drive and Google Sheets.', 'gsheetconnector-formidable-forms' ); ?></li>
	        </ol>
	    </div>
	    <?php } ?>
	    <p>
	        <label><?php esc_html_e( 'Google Access Code', 'gsheetconnector-formidable-forms' ); ?></label>
	        <?php if ( ! empty( get_option( 'frmgsc_gs_token' ) ) && get_option( 'frmgsc_gs_token' ) !== '' ) { ?>
	            <input type="text" name="google-access-code" id="ffforms-setting-google-access-code" value="" disabled
	                placeholder="<?php esc_attr_e( 'Currently Active', 'gsheetconnector-for-formidableforms' ); ?>" />
	            <input type="button" name="wp-deactivate-log" id="wp-deactivate-log" value="<?php esc_attr_e( 'Deactivate', 'gsheetconnector-for-formidableforms' ); ?>"
	                class="button button-primary" />
	            <span class="tooltip">
	                <img src="<?php echo esc_url( GSCFRMDFORM_VERSION_URL ); ?>assets/img/help.png" class="help-icon">
	                <span class="tooltiptext tooltip-right"><?php esc_html_e( 'On deactivation, all your data saved with authentication will be removed, and you need to reauthenticate with your Google account and configure sheet name and tab.', 'gsheetconnector-formidable-forms' ); ?></span>
	            </span>
	            <span class="loading-sign-gscfrmdform-deactive">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
	        <?php
	        } else {
	            $redirect_uri = esc_url( admin_url( 'admin.php?page=formidable-form-google-sheet-config' ) );
	            ?>
	            <input type="text" name="google-access-code" id="ffforms-setting-google-access-code" disabled
	                value="<?php echo esc_attr( $gscfrmdform_code ); ?>"
	                placeholder="<?php esc_attr_e( 'Click on Sign in with Google button', 'gsheetconnector-formidable-forms' ); ?>" />
	            <?php if ( empty( $gscfrmdform_code ) ) { ?>
	                <a href="https://oauth.gsheetconnector.com/index.php?clien_admin_url=<?php echo esc_url( $redirect_uri ); ?>&plugin=FFformsgsheetconnector"
	                    class="button_fffgsc">
	                    <img src="<?php echo esc_url( GSCFRMDFORM_VERSION_URL ); ?>/assets/img/btn_google_signin_dark_pressed_web.png">
	                </a>
	            <?php } ?>
	        <?php } ?>
	        <!-- Set nonce -->
	        <input type="hidden" name="gs-ajax-nonce" id="gs-ajax-nonce"
	            value="<?php echo wp_create_nonce( 'gs-ajax-nonce' ); ?>" />
	        <?php if ( empty( get_option( 'frmgsc_gs_token' ) ) ) { ?>
	            <?php if ( ! empty( $_GET['code'] ) ) { ?>
	                <input type="submit" name="save-gs" class="ffforms-btn njforms-btn-md njforms-btn-orange"
	                    id="save-frmdform-gs-code" value="<?php esc_attr_e( 'Save & Authenticate', 'gsheetconnector-formidable-forms' ); ?>">
	            <?php } ?>
	        <?php } ?>
	        <span class="loading-sign-gscfrmdform">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
	    </p>
	    <?php
	    // Resolved - Google Sheet permission issues - START
	    if ( ! empty( get_option( 'gscfrmdform_verify' ) ) && ( get_option( 'gscfrmdform_verify' ) == 'invalid-auth' ) ) {
	        ?>
	        <p style="color:#c80d0d; font-size: 14px; border: 1px solid;padding: 8px;">
	            <?php esc_html_e( 'Something went wrong! It looks like you have not given the permission for Google Drive and Google Sheets from your Google account. Please Deactivate Auth and Re-Authenticate with the required permissions.', 'gsheetconnector-formidable-forms' ); ?></p>
	        <p style="color: #c80d0d; border: 1px solid #ccc; padding: 8px;">
	            <img width="350px" src="<?php echo esc_url( GSCFRMDFORM_VERSION_URL ); ?>assets/img/permission_screen.png">
	        </p>
	        <p style="color: #c80d0d; font-size: 14px; border: 1px solid #ccc; padding: 8px;">
	            <?php esc_html_e( 'Also,', 'gsheetconnector-formidable-forms' ); ?><a href="https://myaccount.google.com/permissions" target="_blank"> <?php esc_html_e( 'Click Here', 'gsheetconnector-formidable-forms' ); ?></a>
	            <?php esc_html_e( 'and check if "GSheetConnector for WP Contact Forms" is listed under Third-party apps with account access; if it is, remove it.', 'gsheetconnector-formidable-forms' ); ?>
	        </p>
	        <?php
	    } else {
	        // Resolved - Google Sheet permission issues - END
	        if ( ! empty( get_option( 'frmgsc_gs_token' ) ) && get_option( 'frmgsc_gs_token' ) !== '' ) {
	            $google_sheet  = new GSCFRMDFORM_Lib();
	            $email_account = $google_sheet->gsheet_print_google_account_email();


	            if ( $email_account ) {
	                ?>
	                <span class="connected-account"><?php printf( __( 'Connected email account: <p class="email">%s</p>', 'gsheetconnector-formidable-forms' ), esc_html( $email_account ) ); ?></span><br><br>
	            <?php } else { ?>
	                <p style="color: red;">
	                    <?php esc_html_e( 'Something is wrong! Your Auth code may be incorrect or expired. Please Deactivate and Re-Authenticate with the code.', 'gsheetconnector-formidable-forms' ); ?>
	                </p>
	            <?php
	            }
	        }
	    }
	    ?>

	   <div id="woogsc-gsc-cta" class="woogsc-gsc-privacy-box">
           <div class="woogsc-gsc-table">
	            <div class="woogsc-gsc-less-free">
	                <p><i class="dashicons dashicons-lock"></i> We do not store any of the data from your Google account on our servers, everything is processed & stored on your server. We take your privacy extremely seriously and ensure it is never misused.</p> <a href="https://gsheetconnector.com/usage-tracking/" target="_blank" rel="noopener noreferrer">Learn more.</a>
	            </div>
            </div>
        </div>

	    <span class="ffforms-setting-fields">
	        <label><?php esc_html_e( 'Debug Log ->', 'gsheetconnector-formidable-forms' ); ?></label>
	        <button class="fmdgsc-logs"><?php esc_html_e( 'View', 'gsheetconnector-formidable-forms' ); ?></button>
	        <label><a class="debug-clear-kk"><?php esc_html_e( 'Clear', 'gsheetconnector-formidable-forms' ); ?></a></label>
	        <span class="clear-loading-sign-gscfrmdform">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
	        <p id="njgs-validation-message"></p>
	        <span id="deactivate-message"></span>
	    </span>
	</div>

	<div class="frm-system-Error-logs">
	    <div class="frmdisplayLogs">
	        <?php
	        $frmexistdebugfile = get_option('frmgsc_debug_log_file');
	        // check if debug unique log file exist or not
	        if (!empty($frmexistdebugfile) && file_exists($frmexistdebugfile)) {
	            $display_frm_free_logs =  nl2br(file_get_contents($frmexistdebugfile));
	            if(!empty($display_frm_free_logs)){
	                echo $display_frm_free_logs;
	            }
	            else{
	                echo "No errors found.";
	            }
	        }
	        else{
	            // check if debug unique log file not exist
	            echo "No log file exists as no errors are generated";
	        }
	        ?>
	    </div>
	</div>
	<!-- 2nd div -->
    <div class="two-col gscfrmd-form-box-help12">
		    <div class="col gscfrmd-form-box12">
		        <header>
		            <h3>Next steps…</h3>
		        </header>
		        <div class="gscfrmd-form-box-content12">
		            <ul class="gscfrmd-form-list-icon12">
		                <li>
		                    <a href="https://support.gsheetconnector.com/kb/" target="_blank">
		                        <div>
		                            <button class="icon-button">
		                                <span class="dashicons dashicons-download"></span>
		                            </button>
		                            <strong style="color: black; font-weight: bold;">Compatibility</strong>
		                            <p>Compatibility with Formidable-Forms Third-Party Plugins</p>
		                        </div>
		                    </a>
		                </li>
		                <li>
		                    <a href="https://support.gsheetconnector.com/kb/" target="_blank">
		                        <div>
		                            <button class="icon-button">
		                                <span class="dashicons dashicons-chart-bar"></span>
		                            </button>
		                            <strong style="color: black; font-weight: bold;">Multi Languages</strong>
		                            <p>This plugin supports multi-languages as well!</p>
		                        </div>
		                    </a>
		                </li>
		                <li>
		                    <a href="https://support.gsheetconnector.com/kb/" target="_blank">
		                        <div>
		                            <button class="icon-button">
		                                <span class="dashicons dashicons-download"></span>
		                            </button>
		                            <strong style="color: black; font-weight: bold;">Support Wordpress multisites</strong>
		                            <p>With the use of a Multisite, you’ll also have a new level of user-available: the Super Admin.</p>
		                        </div>
		                    </a>
		                </li>
		            </ul>
		        </div>
		    </div>

		    <!-- 2nd div -->
		    <div class="col gscfrmd-form-box13">
		        <header>
		            <h3>Product Support</h3>
		        </header>
		        <div class="gscfrmd-form-box-content13">
		            <ul class="gscfrmd-form-list-icon13">
		                <li>
		                    <a href="https://support.gsheetconnector.com/kb/" target="_blank">
		                        <span class="dashicons dashicons-book"></span>
		                        <div>
		                            <strong>Online Documentation</strong>
		                            <p>Understand all the capabilities of Formidable-Forms GsheetConnector</p>
		                        </div>
		                    </a>
		                </li>
		                <li>
		                    <a href="https://www.gsheetconnector.com/support" target="_blank">
		                        <span class="dashicons dashicons-sos"></span>
		                        <div>
		                            <strong>Ticket Support</strong>
		                            <p>Direct help from our qualified support team</p>
		                        </div>
		                    </a>
		                </li>
		                <li>
		                    <a href="https://www.gsheetconnector.com/affiliate-area" target="_blank">
		                        <span class="dashicons dashicons-admin-links"></span>
		                        <div>
		                            <strong>Affiliate Program</strong>
		                            <p>Earn flat 30% on every sale!</p>
		                        </div>
		                    </a>
		                </li>
		            </ul>
		        </div>
		    </div>
		</div>
	<?php } ?>
	<!-- Auto Settings END -->

	<!-- Manual Settings START -->
	<?php if($gscfrmdform_manual_setting == 1){ ?> 
		<div class="card-wp api_manual_setting_gscfrmdfrm">
				<h2 class="titles">
					<span class="title1"><?php esc_html_e( 'Formidable Forms - ', 'gsheetconnector-formidable-forms' ); ?></span>
					<span class="title"><?php esc_html_e( 'Google Sheet Integration (MANUAL)', 'gsheetconnector-formidable-forms' ); ?></span>
				</h2>
				<hr>
				<!-- manual api start -->
				<?php if ( empty( get_option( 'gscfrmdform_token_manual' ) ) ) { ?>
				<div class="wpform-gs-alert-kk">
		            <h2 class="wpform-gs-alert-heading">Setup Instructions:</h2>
		            
		            <ol class="wpform-gs-alert-steps">
		                <li>Step 1: Create a new project in the <a href="https://console.cloud.google.com/" target="_blank">Google Cloud Console</a>.</li>
		                <li>Step 2: Enable Google Drive API and Google Sheets API in the <a href="https://console.cloud.google.com/apis/dashboard" target="_blank">APIs & Services Dashboard</a>.</li>
		                <li>Step 3: Create OAuth 2.0 Credentials by navigating to <a href="https://console.cloud.google.com/apis/credentials" target="_blank">APIs & Services > Credentials</a>.</li>
		                <li>Step 4: Retrieve your Client ID and Client Secret, then input them in the particular textbox.</li>
		            </ol>

		            <ul class="wpform-gs-alert-permissions">
		                <li>Make sure to grant the necessary permissions as instructed.</li>
		            </ul>

		            <p class="wpform-gs-alert-note">
		                Note: Follow the steps carefully to ensure a successful setup. If you need more help, check our
		                <a href="https://www.gsheetconnector.com/docs/create-api-credentails/how-to-create-new-client-id-and-client-secret-keys" target="_blank">
		                    detailed guideline
		                </a>
		            </p>
		        </div> 
		        <?php } ?>
				<p id="gscfrmdform-validation-message" style="color: #2bb723;"></p>
				<span class="error_msg" id="error_spread" style="color: #d63638;"></span>
				<div class="wg_api_option_gscfrmdform">
					<div class="wg_api_label_gscfrmdform">
						<label><?php echo esc_html( __( 'Client Id', 'gsheetconnector-formidable-forms' ) ); ?></label>
					</div>
					<div class="wg_api_input_gscfrmdform">
						<input type="text" name="gscfrmdform-client-id" id="gscfrmdform-client-id"
							value="<?php echo esc_attr( $gscfrmdform_client_id ); ?>"
							placeholder="<?php echo esc_html( __( 'Client ID', 'gsheetconnector-formidable-forms' ) ); ?>"
							style="opacity: 0.6;" /> <!-- Set opacity directly -->
					</div>
				</div>

				<div class="wg_api_option_gscfrmdform">
				    <div class="wg_api_label_gscfrmdform">
				        <label><?php echo esc_html( __( 'Client Secret', 'gsheetconnector-formidable-forms' ) ); ?></label>
				    </div>
				    <div class="wg_api_input_gscfrmdform">
				        <input type="text" name="gscfrmdform-secret-id" id="gscfrmdform-secret-id"
				            value="<?php echo esc_attr( $gscfrmdform_secret_id ); ?>"
				            placeholder="<?php echo esc_html( __( 'Client Secret', 'gsheetconnector-formidable-forms' ) ); ?>"
				            style="opacity: 0.6;" /> <!-- Set opacity directly -->
				    </div>
				</div>

				<?php
				if ( ! empty( get_option( 'gscfrmdform_token_manual' ) ) && get_option( 'gscfrmdform_token_manual' ) !== '' ) {
					// resolved - google sheet permission issues - START
					if ( ! empty( get_option( 'gscfrmdform_verify' ) ) && ( get_option( 'gscfrmdform_verify' ) == 'invalid-auth' ) ) {
						?>
				<p style="color:#c80d0d; font-size: 14px; border: 1px solid;padding: 8px;">
						<?php
						echo esc_html( __( 'Something went wrong! It looks you have not given the permission of Google Drive and Google Sheets from your google account.Please Deactivate Auth and Re-Authenticate again with the permissions.', 'gsheetconnector-formidable-forms' ) );
						?>
				</p>
				<p style="color:#c80d0d;border: 1px solid;padding: 8px;">
					<img width="350px" src="<?php echo esc_url( GSCFRMDFORM_VERSION_URL ); ?>assets/img/permission_screen.png">
				</p>
				<p style="color:#c80d0d; font-size: 14px; border: 1px solid;padding: 8px;">
						<?php echo esc_html( __( 'Also,', 'gsheetconnector-formidable-forms' ) ); ?><a href="https://myaccount.google.com/permissions"
						target="_blank"> <?php echo esc_html( __( 'Click Here ', 'gsheetconnector-formidable-forms' ) ); ?></a>
						<?php echo esc_html( __( 'and if it displays "GSheetConnector for WP Contact Forms" under Third-party apps with account access then remove it.', 'gsheetconnector-formidable-forms' ) ); ?>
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
				<span class="connected-account-manual"><?php printf( __( 'Connected email account: <p class="email">%s</p>', 'gsheetconnector-formidable-forms' ), esc_html( $email_account ) ); ?></span><br><br>
							<?php } else { ?>
				<p style="color:red">
							<?php echo esc_html( __( 'Something wrong ! Your Auth code may be wrong or expired Please Deactivate and Do Re-Auth Code ', 'gsheetconnector-formidable-forms' ) ); ?>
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
						<label><?php echo esc_html( __( 'Client Token', 'gsheetconnector-formidable-forms' ) ); ?></label>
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
										<!-- <?php echo esc_html__( 'Click here to generate an Authentication Token', 'gsheetconnector-formidable-forms' ); ?> -->
										<img src="<?php echo esc_url( GSCFRMDFORM_VERSION_URL . '/assets/img/btn_google_signin_dark_pressed_web.png' ); ?>" class="button_frmdform">
									</div>
								</a>
							</div>

						<?php } ?>
					</div>
				</div>
				<div class="button-container">
					<input type="button" class="gscfrmdform-deactivate-auth" name="gscfrmdform-deactivate-auth"
						id="gscfrmdform-deactivate-auth" value="Deactivate"
						style="display:<?php echo ( $gscfrmdform_manual_code_db !== '' ) ? 'block' : 'none'; ?>">
						<?php } ?>
							<div class="wg_api_option_gscfrmdform">
							<?php if ( empty( $gscfrmdform_manual_code_db ) ) { ?>
							<input type="button" class="gscfrmdform-save" name="save-gscfrmdform-manual" id="save-gscfrmdform-manual" value="Save">
							<?php if ( empty( $gscfrmdform_manual_code_db ) ) { ?>
							<input type="reset" class="gscfrmdform-reset" name="save-gscfrmdform-reset" id="save-gscfrmdform-reset" value="Reset">
						<?php } ?>
						<?php } ?>
				</div>
				<span class="loading-sign-gscfrmdform-gscfrmdform">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
			</div>	
				<!-- manual api end -->   
			</span>
			</span>
		</div>
		<?php
		if ( isset( $_SERVER['SERVER_NAME'] ) ) {
		    $site_url = sanitize_text_field( wp_unslash( $_SERVER['SERVER_NAME'] ) );
		    $site_url = str_replace( 'www.', '', $site_url );
		}
		if ( ! empty( get_option( 'gscfrmdform_token_manual' ) ) && get_option( 'gscfrmdform_token_manual' ) !== '' ) {
		    // Check if user has connected email account
		    if ( ! empty( $email_account ) ) {
		?>
		        <table class="copy-url-table" cellpadding="0" cellspacing="0" width="100%" border="0px">
		            <tr>
		                <td class="copy-header">
		                    <?php echo esc_html__( 'Authorized Domain : ', GSCFRMDFORM_LOAD_TEXTDOMAIN ); ?></td>
		                <td><span id="authorized_domain"><?php echo esc_html( $site_url ); ?></span>
		                    <i class="fa fa-copy copy-icon-ele" onclick="copyToClipboard('authorized_domain');"></i>
		                </td>
		            </tr>
		            <tr>
		                <td class="copy-header">
		                    <?php echo esc_html__( 'Authorised redirect URIs : ', GSCFRMDFORM_LOAD_TEXTDOMAIN ); ?></td>
		                <td><span
		                        id="authorized_uri"><?php echo esc_html( admin_url( 'admin.php?page=formidable-form-google-sheet-config' ) ); ?></span>
		                    <i class="fa fa-copy copy-icon-ele" onclick="copyToClipboard('authorized_uri');"></i>
		                </td>
		            </tr>
		        </table>
		<?php 
		    }
		}
		?>

		<script>
		    function copyToClipboard(elementId) {
		        var copyText = document.getElementById(elementId);
		        var textArea = document.createElement("textarea");
		        textArea.value = copyText.textContent;
		        document.body.appendChild(textArea);
		        textArea.select();
		        document.execCommand("Copy");
		        textArea.remove();
		        alert("Copied to clipboard");
		    }
		</script>

		<!-- 2nd div -->
	    <div class="two-col gscfrmd-form-box-help12">
		    <div class="col gscfrmd-form-box12">
		        <header>
		            <h3>Next steps…</h3>
		        </header>
		        <div class="gscfrmd-form-box-content12">
		            <ul class="gscfrmd-form-list-icon12">
		                <li>
		                    <a href="https://support.gsheetconnector.com/kb/" target="_blank">
		                        <div>
		                            <button class="icon-button">
		                                <span class="dashicons dashicons-download"></span>
		                            </button>
		                            <strong style="color: black; font-weight: bold;">Compatibility</strong>
		                            <p>Compatibility with Formidable-Forms Third-Party Plugins</p>
		                        </div>
		                    </a>
		                </li>
		                <li>
		                    <a href="https://support.gsheetconnector.com/kb/" target="_blank">
		                        <div>
		                            <button class="icon-button">
		                                <span class="dashicons dashicons-chart-bar"></span>
		                            </button>
		                            <strong style="color: black; font-weight: bold;">Multi Languages</strong>
		                            <p>This plugin supports multi-languages as well!</p>
		                        </div>
		                    </a>
		                </li>
		                <li>
		                    <a href="https://support.gsheetconnector.com/kb/" target="_blank">
		                        <div>
		                            <button class="icon-button">
		                                <span class="dashicons dashicons-download"></span>
		                            </button>
		                            <strong style="color: black; font-weight: bold;">Support Wordpress multisites</strong>
		                            <p>With the use of a Multisite, you’ll also have a new level of user-available: the Super Admin.</p>
		                        </div>
		                    </a>
		                </li>
		            </ul>
		        </div>
		    </div>

		    <!-- 2nd div -->
		    <div class="col gscfrmd-form-box13">
		        <header>
		            <h3>Product Support</h3>
		        </header>
		        <div class="gscfrmd-form-box-content13">
		            <ul class="gscfrmd-form-list-icon13">
		                <li>
		                    <a href="https://support.gsheetconnector.com/kb/" target="_blank">
		                        <span class="dashicons dashicons-book"></span>
		                        <div>
		                            <strong>Online Documentation</strong>
		                            <p>Understand all the capabilities of Formidable-Forms GsheetConnector</p>
		                        </div>
		                    </a>
		                </li>
		                <li>
		                    <a href="https://www.gsheetconnector.com/support" target="_blank">
		                        <span class="dashicons dashicons-sos"></span>
		                        <div>
		                            <strong>Ticket Support</strong>
		                            <p>Direct help from our qualified support team</p>
		                        </div>
		                    </a>
		                </li>
		                <li>
		                    <a href="https://www.gsheetconnector.com/affiliate-area" target="_blank">
		                        <span class="dashicons dashicons-admin-links"></span>
		                        <div>
		                            <strong>Affiliate Program</strong>
		                            <p>Earn flat 30% on every sale!</p>
		                        </div>
		                    </a>
		                </li>
		            </ul>
		        </div>
		    </div>
		</div>
	<?php } ?>
    <!-- Manual Settings END -->
