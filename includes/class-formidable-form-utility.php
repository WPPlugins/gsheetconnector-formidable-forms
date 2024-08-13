<?php

/*
 * Utilities class for formidableform google sheet connector
 * @since       1.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
   exit;
}
/**
 * Utilities class - singleton class
 * @since 1.0
 */
class frm_gsc_connector_utility {


  /**
    * Add Sub Menu in FF Form
    *
    * @return singleton instance of frm_gsc_connector_utility
    */
  public function frm_admin_page() {
    try{
      $current_role = $this->get_current_user_role();
      add_submenu_page('formidable', __('Google Sheets', 'gsheetconnector-formidable-forms'), __('Google Sheets', 'gsheetconnector-formidable-forms'), $current_role, 'formidable-form-google-sheet-config', array($this, 'Formidableforms_google_sheet_config'));

    } catch (Exception $e) {
         $this->gs_debug_log("Something Wrong : - " . $e->getMessage());
      } 
   }

   /**
    * Setting Page 
    *
    * @return singleton instance of frm_gsc_connector_utility
    */
   public function Formidableforms_google_sheet_config() {
       include( FRMDFORM_GOOGLESHEET_VERSION_PATH . "includes/pages/formidable-gs-setting-info.php" );
   }
   
   /**
    * Get the singleton instance of the frm_gsc_connector_utility class
    *
    * @return singleton instance of frm_gsc_connector_utility
    */
   public static function instance() {

      static $instance = NULL;
      if (is_null($instance)) {
         $instance = new frm_gsc_connector_utility();
      }
      return $instance;
   }

   /**
    * Prints message (string or array) in the debug.log file
    *
    * @param mixed $message
    */
   public function logger($message) {
      if (WP_DEBUG === true) {
         if (is_array($message) || is_object($message)) {
            error_log(print_r($message, true));
         } else {
            error_log($message);
         }
      }
   }

   /**
    * Display error or success message in the admin section
    *
    * @param array $data containing type and message
    * @return string with html containing the error message
    * 
    * @since 1.0 initial version
    */
   public function admin_notice($data = array()) {
      // extract message and type from the $data array
      $message = isset($data['message']) ? $data['message'] : "";
      $message_type = isset($data['type']) ? $data['type'] : "";
      switch ($message_type) {
         case 'error':
            $admin_notice = '<div id="message" class="error notice is-dismissible">';
            break;
         case 'update':
            $admin_notice = '<div id="message" class="updated notice is-dismissible">';
            break;
         case 'update-nag':
            $admin_notice = '<div id="message" class="update-nag">';
            break;
         case 'upgrade':
            $admin_notice = '<div id="message" class="error notice frmdforms-gs-upgrade is-dismissible">';
            break;
         default:
            $message = __('There\'s something wrong with your code...', 'gsheetconnector-formidable-forms');
            $admin_notice = "<div id=\"message\" class=\"error\">\n";
            break;
      }

      $admin_notice .= "    <p>" . __($message, 'gsheetconnector-formidable-forms') . "</p>\n";
      $admin_notice .= "</div>\n";
      return $admin_notice;
   }

   /**
    * Utility function to get the current user's role
    *
    * @since 1.0
    */
   public function get_current_user_role() {
      global $wp_roles;
      foreach ($wp_roles->role_names as $role => $name) :
         if (current_user_can($role))
            return $role;
      endforeach;
   }

   public function get_forms_connected_to_formidable_forms(){
        global $wpdb;
        $query = $wpdb->get_results('SELECT * FROM '.$wpdb->prefix.'postmeta AS pm WHERE pm.meta_key = "frm_entry_meta"');
        return $query;
   }

   /**
    * Utility function to get the current user's role
    *
    * @since 1.0
    */
   public static function gs_debug_log($error) {
      try{  
         if( ! is_dir( FRMDFORM_GOOGLESHEET_VERSION_PATH.'logs' ) ){
            mkdir( FRMDFORM_GOOGLESHEET_VERSION_PATH . 'logs', 0755, true );
         }
      } catch (Exception $e) {

      }
      try{
         // check if debug log file exists or not
        $frmlogFilePathToDelete = FRMDFORM_GOOGLESHEET_VERSION_PATH . "logs/log.txt";
        // Check if the log file exists before attempting to delete
        if (file_exists($frmlogFilePathToDelete)) {
            unlink($frmlogFilePathToDelete);
        }
         // check if debug unique log file exists or not
         $frmexistDebugFile = get_option('frmgsc_debug_log_file');
         if (!empty($frmexistDebugFile) && file_exists($frmexistDebugFile)) {
         $frmlog = fopen( $frmexistDebugFile , 'a');
         if ( is_array( $error ) ) {
            fwrite($frmlog, print_r(date_i18n( 'j F Y H:i:s', current_time( 'timestamp' ) )." \t PHP ".phpversion(), TRUE));
            fwrite( $frmlog, print_r($error, TRUE));   
         } else {
         $result = fwrite($frmlog, print_r(date_i18n( 'j F Y H:i:s', current_time( 'timestamp' ) )." \t PHP ".phpversion()." \t $error \r\n", TRUE));
         }
         fclose( $frmlog );
            }
        else{
        // if unique log file not exists then create new file code
        // Your log content (you can customize this)
        $frm_unique_log_content = "Log created at " . gmdate('Y-m-d H:i:s');
        // Create the log file
          $frmlogfileName = 'log-' . uniqid() . '.txt';
        // Define the file path
          $frmlogUniqueFile = FRMDFORM_GOOGLESHEET_VERSION_PATH . "logs/".$frmlogfileName;
       if (file_put_contents($frmlogUniqueFile, $frm_unique_log_content)) {
         // save debug unique file in table
         update_option('frmgsc_debug_log_file', $frmlogUniqueFile);
        // Success message
        // echo "Log file created successfully: " . $logUniqueFile;
        $frmlog = fopen( $frmlogUniqueFile , 'a');
         if ( is_array( $error ) ) {
            fwrite($frmlog, print_r(date_i18n( 'j F Y H:i:s', current_time( 'timestamp' ) )." \t PHP ".phpversion(), TRUE));
            fwrite( $frmlog, print_r($error, TRUE));   
         } else {
         $result = fwrite($frmlog, print_r(date_i18n( 'j F Y H:i:s', current_time( 'timestamp' ) )." \t PHP ".phpversion()." \t $error \r\n", TRUE));
         }
         fclose( $frmlog );

       } else {
        // Error message
        echo "Error - Not able to create Log File.";
          }
        }
        
      } catch (Exception $e) {
         
      }
    }

}
