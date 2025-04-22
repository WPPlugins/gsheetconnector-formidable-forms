<?php

/**
 * Utilities class for Formidable Forms Google Sheet Connector
 *
 * @since 1.0
 */
if ( ! defined( 'ABSPATH' ) ) {
  exit; // Exit if accessed directly.
}

/**
 * Utilities class - singleton class
 *
 * @since 1.0
 */
class Gscfrmdform_Connector_Free_Utility {

  /**
   * Add Sub Menu in Formidable Forms
   *
   * @return singleton instance of Gscfrmdform_Connector_Free_Utility
   */
  public function frm_admin_page() {
    $current_role = $this->get_current_user_role();
    add_submenu_page( 'formidable', __( 'Google Sheets', 'gsheetconnector-formidable-forms' ), __( 'Google Sheets', 'gsheetconnector-formidable-forms' ), $current_role, 'formidable-form-google-sheet-config', array( $this, 'formidableforms_google_sheet_config' ) );
  }

  /**
   * Setting Page
   */
  public function formidableforms_google_sheet_config() {
    include GSCFRMDFORM_VERSION_PATH . 'includes/pages/formidable-gs-setting-info.php';
  }

  /**
   * Get the singleton instance of the Gscfrmdform_Connector_Free_Utility class
   *
   * @return singleton instance of Gscfrmdform_Connector_Free_Utility
   */
  public static function instance() {
    static $instance = null;
    if ( is_null( $instance ) ) {
      $instance = new Gscfrmdform_Connector_Free_Utility();
    }
    return $instance;
  }

  /**
   * Prints message (string or array) in the debug.log file
   *
   * @param mixed $message
   */
  public function logger( $message ) {
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
      if ( is_array( $message ) || is_object( $message ) ) {
        error_log( wp_json_encode( $message ) );
      } else {
        error_log( $message );
      }
    }
  }


  /**
   * Display error or success message in the admin section
   *
   * @param array $data containing type and message.
   * @return string with HTML containing the error message
   *
   * @since 1.0
   */
  public function admin_notice( $data = array() ) {
  // extract message and type from the $data array
  $message   = isset( $data[ 'message' ] ) ? $data[ 'message' ] : "";
  $message_type  = isset( $data[ 'type' ] ) ? $data[ 'type' ] : "";
  switch ( $message_type ) {
      case 'error':
    $admin_notice  = '<div id="message" class="error notice is-dismissible">';
    break;
      case 'update':
    $admin_notice  = '<div id="message" class="updated notice is-dismissible">';
    break;
      case 'update-nag':
    $admin_notice  = '<div id="message" class="update-nag">';
    break;
      case 'upgrade':
    $admin_notice  = '<div id="message" class="error notice edds-gs-upgrade is-dismissible">';
    break;
    case 'auth-expired-notice' :
            $admin_notice = '<div id="message" class="error notice formidable_form-gs-auth-expired-adds is-dismissible">';
            break;
    default:
    $message   = __( 'There\'s something wrong with your code...', 'gsheetconnector-formidable-forms' );
    $admin_notice  = "<div id=\"message\" class=\"error\">\n";
    break;
  }
  $admin_notice  .= "    <p>" . __( $message, 'gsheetconnector-formidable-forms' ) . "</p>\n";
  $admin_notice  .= "</div>\n";
  return $admin_notice;
    }

  /**
   * Utility function to get the current user's role
   */
  public function get_current_user_role() {
    global $wp_roles;
    foreach ( $wp_roles->role_names as $role => $name ) {
      if ( current_user_can( $role ) ) {
        return $role;
      }
    }
  }
     	/**
		 * Fetch and save Auto Integration API credentials
		 *
		 * @since 1.0.9
		 */
	public function save_api_credentials() {
		// Create a nonce
		$nonce = wp_create_nonce('formidablegsc_api_creds');

		// Prepare parameters for the API call
		$params = array(
			'action' => 'get_data',
			'nonce'  => $nonce,
			'plugin' => 'FORMIDABLEGSC',
			'method' => 'get',
		);

		// Add nonce and any other security parameters to the API request
		$api_url = add_query_arg( $params, GSCFRMDFORM_VERSION_API_URL );

		// Make the API call using wp_remote_get
		$response = wp_remote_get( $api_url );

		// Check for errors
		if ( is_wp_error( $response ) ) {
			// Handle error
			self::frmgsc_debug_log_file( __METHOD__ . ' Error: ' . $response->get_error_message() );
		} else {
			// API call was successful, process the data
			$response = wp_remote_retrieve_body( $response );

			$decoded_response = json_decode( $response );

			if ( isset( $decoded_response->api_creds ) && ( ! empty( $decoded_response->api_creds ) ) ) {
				$api_creds = wp_parse_args( $decoded_response->api_creds );
				if (is_multisite()) {
					// If it's a multisite, update the site option (network-wide)
					update_site_option('formidablegsc_api_creds', $api_creds);
				} else {
					// If it's not a multisite, update the regular option
					update_option('formidablegsc_api_creds', $api_creds);
				}
			}
		}
	}

  /**
   * Connected Forms function
   */
  public function get_forms_connected_to_formidable_forms() {
    global $wpdb;

    // Check if cache exists.
    $cached_forms = wp_cache_get( 'frm_connected_forms' );

    if ( $cached_forms === false ) {
      // Cache not found, fetch from database.
      // phpcs:ignore
            $query = $wpdb->get_results( 'SELECT * FROM ' . $wpdb->prefix . 'postmeta AS pm WHERE pm.meta_key = "frm_entry_meta"' );
      $cached_forms = $query;

      // Store in cache for future use.
      wp_cache_set( 'frm_connected_forms', $cached_forms );
    }

    return $cached_forms;
  }
  /**
    * Utility function to get the current user's role
    *
    * @since 1.0
    */
   public static function frmgsc_debug_log_file($error){
      try{  
         if( ! is_dir( GSCFRMDFORM_VERSION_PATH.'logs' ) ){
            mkdir( GSCFRMDFORM_VERSION_PATH . 'logs', 0755, true );
         }
      } catch (Exception $e) {

      }
      try{
         // check if debug log file exists or not
        $logFilePathToDelete = GSCFRMDFORM_VERSION_PATH . "logs/log.txt";
        // Check if the log file exists before attempting to delete
        if (file_exists($logFilePathToDelete)) {
            unlink($logFilePathToDelete);
        }
         // check if debug unique log file exists or not
         $existDebugFile = get_option('frmgsc_debug_log_file');
         if (!empty($existDebugFile) && file_exists($existDebugFile)) {
         $log = fopen( $existDebugFile , 'a');
         if ( is_array( $error ) ) {
            fwrite($log, print_r(date_i18n( 'j F Y H:i:s', current_time( 'timestamp' ) )." \t PHP ".phpversion(), TRUE));
            fwrite( $log, print_r($error, TRUE));   
         } else {
         $result = fwrite($log, print_r(date_i18n( 'j F Y H:i:s', current_time( 'timestamp' ) )." \t PHP ".phpversion()." \t $error \r\n", TRUE));
         }
         fclose( $log );
            }
        else{
        // if unique log file not exists then create new file code
        // Your log content (you can customize this)
        $unique_log_content = "Log created at " . date('Y-m-d H:i:s');
        // Create the log file
          $logfileName = 'log-' . uniqid() . '.txt';
        // Define the file path
          $logUniqueFile = GSCFRMDFORM_VERSION_PATH . "logs/".$logfileName;
       if (file_put_contents($logUniqueFile, $unique_log_content)) {
         // save debug unique file in table
         update_option('frmgsc_debug_log_file', $logUniqueFile);
        // Success message
        // echo "Log file created successfully: " . $logUniqueFile;
        $log = fopen( $logUniqueFile , 'a');
         if ( is_array( $error ) ) {
            fwrite($log, print_r(date_i18n( 'j F Y H:i:s', current_time( 'timestamp' ) )." \t PHP ".phpversion(), TRUE));
            fwrite( $log, print_r($error, TRUE));   
         } else {
         $result = fwrite($log, print_r(date_i18n( 'j F Y H:i:s', current_time( 'timestamp' ) )." \t PHP ".phpversion()." \t $error \r\n", TRUE));
         }
         fclose( $log );

       } else {
        // Error message
        echo "Error - Not able to create Log File.";
          }
        }
        
      } catch (Exception $e) {
         
      }
    } 
}
