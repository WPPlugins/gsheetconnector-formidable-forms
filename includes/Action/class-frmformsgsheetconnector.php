<?php

/**
 * File: class-GSCFrmdFromFields.php
 * Description: This file contains the GSCFrmdFromFields class for sending form data to Google Sheets.
 */
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'FrmFormAction' ) ) {
	return;
}

/**
 * Class for the GSCFrmdFromFields.
 */
class GSCFrmdFromFields extends FrmFormAction {
	/**
	 * Constructor for the GSCFrmdFromFields class.
	 */
	public function __construct() {
		
		$id                    = 'GSheetConnector';
		$name                  = 'GSheetConnector'; // Set the action name to 'GsheetConnector'
		$group                 = 'GSheetConnector';
		$icon                  = 'frm_icon_font frm_credit_card_alt_icon'; // Set the icon to 'google sheet'
		$post_type             = 'frm_form_action';
		$has_custom_style      = true;
		$has_conditional_logic = true; 
		$has_limit_option      = true;
		$has_custom_html       = true;
		$has_fieldmap          = true;
		$description           = __( 'Send Your Forms Data To Google Sheet', 'gsheetconnector-formidable-forms' );

		// Pass the $id and $name arguments directly to the parent __construct() method.
		parent::__construct( $id, $name );
	}

	/**
	 * Default values for this action's own settings (post_content). The base
	 * FrmFormAction class merges these in, so $instance->post_content always
	 * has these keys - matching how every other Formidable action works.
	 *
	 * @return array
	 */
	public function get_defaults() {
		return array(
			'sheet_name' => '',
			'sheet_id'   => '',
			'tab_name'   => '',
			'tab_id'     => '',
		);
	}

	/**
	 * Render this action's settings form.
	 *
	 * $instance is THIS action's own saved settings (post_content, already
	 * merged with get_defaults() by the base class) - not the form's own
	 * options. Field names must come from $this->get_field_name() so
	 * Formidable's generic action-save code recognizes and persists them;
	 * a plain name="options[...]" is never read back by that save code, so
	 * anything entered under it is silently discarded on Update.
	 *
	 * @param WP_Post $instance Current settings.
	 * @param array    $args    Contains `form`, `action_key`, `values`.
	 *
	 * @return string The generated HTML form.
	 */
	public function form( $instance, $args = array() ) {
		// Output the form settings fields.
		$this->display_form_settings( $instance );
	}

	// Display form settings.
	private function display_form_settings($instance) {
	    $authenticatedManual = get_option('gscfrmdform_token_manual');

	    $authenticated = get_option('frmgsc_gs_token');

	    $gsc_per = get_option('gscfrmdform_verify');

	    
	    $show_setting = 0;
	    $selected_method = '';

	    // Correctly derive $gscfrmdform_manual_setting from $options
	    $gscfrmdform_manual_setting = get_option('gscfrmdform_manual_setting');
	    
	    if ( $gscfrmdform_manual_setting == 0 ) {
        $selected_method = esc_html__( 'Use Existing Client/Secret Key (Auto Google API Configuration) ', 'gsheetconnector-formidable-forms' );
      } elseif ( $gscfrmdform_manual_setting == 1 ) {
        $selected_method = esc_html__( 'Use Manual Client/Secret Key (Use Your Google API Configuration)', 'gsheetconnector-formidable-forms' );
      }


	    if (!empty($authenticated) && $gsc_per == 'valid' && $gscfrmdform_manual_setting == 0) {
	        $show_setting = 1;
	    } elseif (!empty($authenticatedManual) && $gsc_per == 'valid' && $gscfrmdform_manual_setting == 1) {
	        $show_setting = 1;
	    } else {
	        $this->display_authentication_required_message();
	        // return; // Add return statement here
	    }

	    if ($show_setting == 1) {
	        $this->display_settings_table($instance->post_content);
	    }
	}

	// Display the authentication required message.
	private function display_authentication_required_message() {
	    ?>
	    <div class="authentication-required" style="background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 10px; margin: 10px 0; border-radius: 4px;">
	        <div class="message" style="margin: 0; padding: 0;">
	            <strong><?php echo esc_html__('Authentication Required:', 'gsheetconnector-formidable-forms'); ?></strong>
	            <?php echo esc_html__('You must have to', 'gsheetconnector-formidable-forms'); ?> <a href="admin.php?page=formidable-form-google-sheet-config" target="_blank" style="color: #721c24; text-decoration: underline;"><?php echo esc_html__('Authenticate using your Google Account', 'gsheetconnector-formidable-forms'); ?></a> <?php echo esc_html__('along with Google Drive and Google Sheets Permissions in order to enable the settings for configuration.', 'gsheetconnector-formidable-forms'); ?>
	        </div>
	    </div>
	    <?php
	}

	// Display the form settings table.
	private function display_settings_table($options) {
		?>
		<table class="form-table frm-no-margin">
			<tr>
				<th>
					<?php echo esc_html( wp_kses( __( 'Sheet Name', 'gsheetconnector-formidable-forms' ), array() ) ); ?>
				</th>
				<td>
					<input type="text" name="<?php echo esc_attr( $this->get_field_name( 'sheet_name' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'sheet_name' ) ); ?>" value="<?php echo esc_attr( isset( $options['sheet_name'] ) ? $options['sheet_name'] : '' ); ?>">
				</td>
			</tr>
			<tr>
				<th>
					<?php echo esc_html( wp_kses( __( 'Sheet ID', 'gsheetconnector-formidable-forms' ), array() ) ); ?>
				</th>
				<td>
					<input type="text" name="<?php echo esc_attr( $this->get_field_name( 'sheet_id' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'sheet_id' ) ); ?>" value="<?php echo esc_attr( isset( $options['sheet_id'] ) ? $options['sheet_id'] : '' ); ?>">
				</td>
			</tr>
			<tr>
				<th>
					<?php echo esc_html( wp_kses( __( 'Tab Name', 'gsheetconnector-formidable-forms' ), array() ) ); ?>
				</th>
				<td>
					<input type="text" name="<?php echo esc_attr( $this->get_field_name( 'tab_name' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'tab_name' ) ); ?>" value="<?php echo esc_attr( isset( $options['tab_name'] ) ? $options['tab_name'] : '' ); ?>">
				</td>
			</tr>
			<tr>
				<th>
					<?php echo esc_html( wp_kses( __( 'Tab ID', 'gsheetconnector-formidable-forms' ), array() ) ); ?>
				</th>
				<td>
					<input type="text" name="<?php echo esc_attr( $this->get_field_name( 'tab_id' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'tab_id' ) ); ?>" value="<?php echo esc_attr( isset( $options['tab_id'] ) ? $options['tab_id'] : '' ); ?>">
				</td>
			</tr>
			<!-- Add the Google Sheets link button here -->
			<?php
				// Assuming $options['sheet_id'] and $options['tab_id'] hold the required values.
				$sheet_id = isset( $options['sheet_id'] ) ? $options['sheet_id'] : '';
				$tab_id   = isset( $options['tab_id'] ) ? $options['tab_id'] : '';

			if ( ! empty( $sheet_id ) ) {
				?>
			<tr>
				<th>
				<?php echo esc_html( wp_kses( __( 'Google Sheets Link', 'gsheetconnector-formidable-forms' ), array() ) ); ?>
				</th>
				<td>
				<?php
				// Trim any extra spaces from $sheet_id.
				$sheet_id = trim( $sheet_id );
				$tab_id   = trim( $tab_id );

				$link = 'https://docs.google.com/spreadsheets/d/' . rawurlencode( $sheet_id ) . '/edit#gid=' . rawurlencode( $tab_id );

           printf(
              '<a href="%1$s" target="_blank" class="google-sheets-button" style="background-color: #4CAF50; color: white; padding: 10px 20px; text-align: center; text-decoration: none; display: inline-block; border-radius: 5px;">%2$s</a>',
            esc_url( $link ),
               esc_html__( 'View Google Sheet', 'gsheetconnector-formidable-forms' )
                );

				?>
				</td>
			</tr>
		<?php } ?>
		<!-- End of Google Sheets link button -->
		</table>
		<?php
	}
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
// The action class is registered with Formidable through the
// 'frm_registered_form_actions' filter in the main plugin file
// (GSCFRMDFORM_Main::gscfrmdform_register_actions()), so nothing else is needed here.
