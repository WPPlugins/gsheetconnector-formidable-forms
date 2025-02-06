<?php
/**
 * Class GSCFRMDFORM_Lib
 *
 * This class handles interactions with the Google Sheets API.
 *
 * @package GSheetConnector Formidable Forms
 * @since 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'vendor/autoload.php';

/**
 * GSCFRMDFORM_Lib Class
 *
 * @since 1.0
 */

class GSCFRMDFORM_Lib {

    /**
     * The authentication token for accessing the spreadsheet.
     *
     * @var string
     */
    private $token;

    /**
     * The spreadsheet object associated with this manager.
     *
     * @var Spreadsheet
     */
    private $spreadsheet;

    /**
     * The worksheet object associated with this manager.
     *
     * @var Worksheet
     */
    private $worksheet;

   // =========desktop app
	// const clientId_desk     = '1075324102277-drjc21uouvq2d0l7hlgv3bmm67er90mc.apps.googleusercontent.com';
	// const clientSecret_desk = 'RFM9hElCqJMsXyc8YNjhf9Zs';

	// =========web app
	// const clientId_web     = '1075324102277-mdac3ljkp964kie3usoc8qj28laen2tb.apps.googleusercontent.com';
	// const clientSecret_web = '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';

   //Add the below code
   /////=========desktop app
   const clientId_desk = '343006833383-c73msaal124n0psi2fqb5q30u8j2p495.apps.googleusercontent.com';
   const clientSecret_desk = 'k5ThyeLrjEZi0wOhqHhKoWdq';
   /////=========web app
   const clientId_web = '343006833383-ajjmvck7167u5omiu6kflkmpd7455mo3.apps.googleusercontent.com';
   const clientSecret_web = 'wjSapQopzEaql23EbFNF1Bjk';
   
    /**
	 * The single instance of the GIVEWPGSC_googlesheet class.
	 *
	 * @var GIVEWPGSC_googlesheet|null
	 * @since 1.0
	 */
	private static $instance;

	/**
	 * Constructor method for the GIVEWPGSC_googlesheet class.
	 *
	 * Initialize necessary properties and setup actions.
	 *
	 * @since 1.0
	 */
	public function __construct() {
	}

	/**
	 * Set the instance of the Google_Client for the GIVEWPGSC_googlesheet class.
	 *
	 * @param Google_Client|null $instance The Google_Client instance to set, or null to clear the instance.
	 *
	 * @since 1.0
	 */
	public static function setInstance( Google_Client $instance = null ) {
		self::$instance = $instance;
	}

	/**
	 * Get the instance of the Google_Client for the GIVEWPGSC_googlesheet class.
	 *
	 * @return Google_Client The Google_Client instance.
	 *
	 * @throws LogicException If the instance is null.
	 *
	 * @since 1.0
	 */
	public static function getInstance() {
		if ( is_null( self::$instance ) ) {
			throw new LogicException( 'Invalid Client' );
		}

		return self::$instance;
	}

    /**
	 * Perform authentication for the Google Sheets API.
	 *
	 * @return string|false The authentication URL on success, or false on failure.
	 */
	 public function auth() {
      
      $maunal_setting = get_option( 'gscfrmdform_manual_setting' )!= "" ? get_option( 'gscfrmdform_manual_setting' ) : '0';

      if($maunal_setting == '1')
         $tokenData = json_decode( get_option( 'gscfrmdform_token_manual' ), true );
      else
         $tokenData = json_decode( get_option( 'frmgsc_gs_token' ), true );
         

      if ( !isset( $tokenData['refresh_token'] ) || empty( $tokenData['refresh_token'] ) ) {
         throw new LogicException( "Auth, Invalid OAuth2 access token" );
         exit();
      }

      try {
         $client = new Google_Client();

         if($maunal_setting == '1'){
            $gscfrmdform_client_id = get_option('gscfrmdform_client_id');
            $gscfrmdform_secret_id = get_option('gscfrmdform_secret_id');
            $client->setClientId( $gscfrmdform_client_id );
            $client->setClientSecret( $gscfrmdform_secret_id );

         }else{
            $newClientSecret = get_option('is_new_client_secret_frmgsc');
            $clientId = ($newClientSecret == 1) ? GSCFRMDFORM_Lib::clientId_web : GSCFRMDFORM_Lib::clientId_desk;
            $clientSecret = ($newClientSecret == 1) ? GSCFRMDFORM_Lib::clientSecret_web : GSCFRMDFORM_Lib::clientSecret_desk;
            
               $client->setClientId($clientId);
               $client->setClientSecret($clientSecret);
         }
        
         $client->setScopes( Google_Service_Sheets::SPREADSHEETS );
         $client->setScopes( Google_Service_Drive::DRIVE_METADATA_READONLY );
         $client->refreshToken( $tokenData['refresh_token'] );
         $client->setAccessType( 'offline' );

         if($maunal_setting == '1')
            GSCFRMDFORM_Lib::updateToken_manual( $tokenData );
         else
            GSCFRMDFORM_Lib::updateToken( $tokenData );

         self::setInstance( $client );
      } catch ( Exception $e ) {
         throw new LogicException( "Auth, Error fetching OAuth2 access token, message: " . $e->getMessage() );
         exit();
      }
   }

    /**
	 * Update the Google Sheets API token manually.
	 *
	 * @param array $tokenData The token data to be updated.
	 *  Example structure:
	 *  array(
	 *      'access_token'  => 'your_access_token',
	 *      'refresh_token' => 'your_refresh_token',
	 *      'expires_in'    => 'token_expiration_time',
	 *  )
	 *
	 * @return bool True on success, false on failure.
	 */
	public static function updateToken_manual( $tokenData ) {
		$expires_in          = isset( $tokenData['expires_in'] ) ? intval( $tokenData['expires_in'] ) : 0;
		$tokenData['expire'] = time() + $expires_in;
		try {

			if ( isset( $tokenData['scope'] ) ) {
				$permission = explode( ' ', $tokenData['scope'] );
				if ( ( in_array( 'https://www.googleapis.com/auth/drive.metadata.readonly', $permission ) ) && ( in_array( 'https://www.googleapis.com/auth/spreadsheets', $permission ) ) ) {
					update_option( 'gscfrmdform_verify', 'valid' );
				} else {
					update_option( 'gscfrmdform_verify', 'invalid-auth' );
				}
			}
			$tokenJson = json_encode( $tokenData );
			update_option( 'gscfrmdform_token_manual', $tokenJson );
		} catch ( Exception $e ) {
	        throw new LogicException( "Auth, Error fetching OAuth2 access token, message: " . $e->getMessage() );
	        exit();
	    }
	}

    /**
	 * Perform pre-authorization manually for the Google Sheets API.
	 *
	 * @param string $access_code The access code obtained during the authorization process.
	 * @param string $client_id   The Client ID associated with your Google API project.
	 * @param string $secret_id   The Client Secret associated with your Google API project.
	 * @param string $redirect_url The redirect URL used during the authorization process.
	 *
	 * @return array|false An array containing the token data (access_token, refresh_token, expires_in)
	 *                    on success, or false on failure.
	 */
	public static function preauth_manual( $access_code, $client_id, $secret_id, $redirect_url ) {
			$client = new Google_Client();
			$client->setClientId( $client_id );
			$client->setClientSecret( $secret_id );
			$client->setRedirectUri( $redirect_url );
			$client->setScopes( Google_Service_Sheets::SPREADSHEETS );
			$client->setScopes( Google_Service_Drive::DRIVE_METADATA_READONLY );
			$client->setAccessType( 'offline' );
			$client->fetchAccessTokenWithAuthCode( $access_code );
			$tokenData = $client->getAccessToken();
			self::updateToken_manual( $tokenData );
	}

	/**
	 * Perform pre-authorization manually for the Google Sheets API.
	 *
	 * @param string $access_code The access code obtained during the authorization process.
	 * @param string $client_id   The Client ID associated with your Google API project.
	 * @param string $secret_id   The Client Secret associated with your Google API project.
	 * @param string $redirect_url The redirect URL used during the authorization process.
	 *
	 * @return array|false An array containing the token data (access_token, refresh_token, expires_in)
	 *                    on success, or false on failure.
	 */
	public static function preauth( $access_code ) {
		$newClientSecret = get_option( 'is_new_client_secret_frmgsc' );
		$clientId        = ( $newClientSecret == 1 ) ? self::clientId_web : self::clientId_desk;
		$clientSecret    = ( $newClientSecret == 1 ) ? self::clientSecret_web : self::clientSecret_desk;
		$client          = new Google_Client();

		$client->setClientId( $clientId );
		$client->setClientSecret( $clientSecret );

		// $client->setClientId(frmgsc_googlesheet::clientId);
		// $client->setClientSecret(frmgsc_googlesheet::clientSecret);
		// $client->setRedirectUri(frmgsc_googlesheet::redirect);
		$client->setRedirectUri( 'https://oauth.gsheetconnector.com' );
		$client->setScopes( Google_Service_Sheets::SPREADSHEETS );
		$client->setScopes( Google_Service_Drive::DRIVE_METADATA_READONLY );
		$client->setAccessType( 'offline' );
		$client->fetchAccessTokenWithAuthCode( $access_code );
		$tokenData = $client->getAccessToken();

		self::updateToken( $tokenData );
	}

	/**
	*  Updates the token data used for authentication.
	*  @param array $tokenData The token data to be updated.
	*  @return void
	*/
	public static function updateToken( $tokenData ) {
	 $expires_in = isset($tokenData['expires_in']) ? intval($tokenData['expires_in']) : 0;
        $tokenData['expire'] = time() + $expires_in;
		try {

			if (isset($tokenData['scope'])) {
                $permission = explode(" ", $tokenData['scope']);
                if ((in_array("https://www.googleapis.com/auth/drive.metadata.readonly", $permission)) && (in_array("https://www.googleapis.com/auth/spreadsheets", $permission))) {
                    update_option('gscfrmdform_verify', 'valid');
                } else {
                   
                    update_option('gscfrmdform_verify','invalid-auth');
                }
            }

            $tokenJson = json_encode($tokenData);
            update_option('frmgsc_gs_token', $tokenJson);
			 
			// ==============permission checking ==========
		} catch ( Exception $e ) {
	        throw new LogicException( "Auth, Error fetching OAuth2 access token, message: " . $e->getMessage() );
	        exit();
	    }
	}

	/**
	 * Generate token for the user and refresh the token if it's expired.
	 *
	 * @return array
	 */
	public static function getClient_auth( $flag = 0, $gscff_clientId = '', $gscff_clientSecert = '' ) {
		$gscff_client = new Google_Client();
		$gscff_client->setApplicationName( 'Manage Formidable Forms with Google Spreadsheet' );
		$gscff_client->setScopes( Google_Service_Sheets::SPREADSHEETS_READONLY );
		$gscff_client->setScopes( Google_Service_Drive::DRIVE_METADATA_READONLY );
		$gscff_client->addScope( Google_Service_Drive::DRIVE_FILE );// added for uploading file

		$gscff_client->addScope( Google_Service_Sheets::SPREADSHEETS );
		$gscff_client->addScope( 'https://www.googleapis.com/auth/userinfo.email' );

		$gscff_client->setClientId( $gscff_clientId );
		$gscff_client->setClientSecret( $gscff_clientSecert );
		$gscff_client->setRedirectUri( esc_html( admin_url( 'admin.php?page=formidable-form-google-sheet-config' ) ) );
		$gscff_client->setAccessType( 'offline' );
		$gscff_client->setApprovalPrompt( 'force' );
		try {
			if ( empty( $gscff_auth_token ) ) {
				$gscff_auth_url = $gscff_client->createAuthUrl();
				return $gscff_auth_url;
			}
			if ( ! empty( $gscff_gscff_accessToken ) ) {
				$gscff_accessToken = json_decode( $gscff_gscff_accessToken, true );
			} elseif ( empty( $gscff_auth_token ) ) {
					$gscff_auth_url = $gscff_client->createAuthUrl();
					return $gscff_auth_url;
			}

			$gscff_client->setAccessToken( $gscff_accessToken );
			// Refresh the token if it's expired.
			if ( $gscff_client->isAccessTokenExpired() ) {
				// save refresh token to some variable
				$gscff_refreshTokenSaved = $gscff_client->getRefreshToken();
				$gscff_client->fetchAccessTokenWithRefreshToken( $gscff_client->getRefreshToken() );
				// pass access token to some variable
				$gscff_accessTokenUpdated = $gscff_client->getAccessToken();
				// append refresh token
				$gscff_accessTokenUpdated['refresh_token'] = $gscff_refreshTokenSaved;
				// Set the new acces token
				$gscff_accessToken = $gscff_refreshTokenSaved;
				gscff::gscff_update_option( 'ffsheets_google_accessToken', json_encode( $gscff_accessTokenUpdated ) );
				$gscff_accessToken = json_decode( json_encode( $gscff_accessTokenUpdated ), true );
				$gscff_client->setAccessToken( $gscff_accessToken );
			}
		} catch ( Exception $e ) {
			if ( $flag ) {
				return $e->getMessage();
			} else {
				return false;
			}
		}
		return $gscff_client;
	}

	/**
	 * Set the ID of the Google Sheet for the instance.
	 *
	 * @since 1.0
	 *
	 * @param string $id The ID of the Google Sheet.
	 */
	public function setSpreadsheetId( $id ) {
		$this->spreadsheet = $id;
	}

    /**
	 * Get the ID of the Google Sheet associated with the instance.
	 *
	 * @since 1.0
	 *
	 * @return string The ID of the Google Sheet.
	 */
	public function getSpreadsheetId() {

		return $this->spreadsheet;
	}

	/**
	 * Set the ID of the worksheet (tab) for the instance.
	 *
	 * @since 1.0
	 *
	 * @param string $id The ID of the worksheet.
	 */
	public function setWorkTabId( $id ) {
		$this->worksheet = $id;
	}

    /**
	 * Get the ID of the worksheet (tab) associated with the instance.
	 *
	 * @since 1.0
	 *
	 * @return string The ID of the worksheet.
	 */
	public function getWorkTabId() {
		return $this->worksheet;
	}

	/**
	 * Add a row of data to the Google Sheet.
	 *
	 * @since 1.0
	 *
	 * @param array $data The data to be added as a row.
	 */
	public function add_row( $data ) {
		try {
			$client        = self::getInstance();
			$service       = new Google_Service_Sheets( $client );
			$spreadsheetId = $this->getSpreadsheetId();
			$work_sheets   = $service->spreadsheets->get( $spreadsheetId );

			if ( ! empty( $work_sheets ) && ! empty( $data ) ) {
				foreach ( $work_sheets as $sheet ) {
					$properties = $sheet->getProperties();

					$sheet_id     = $properties->getSheetId();
					$worksheet_id = $this->getWorkTabId();

					if ( $sheet_id == $worksheet_id ) {
							$worksheet_id  = $properties->getTitle();
							$worksheetCell = $service->spreadsheets_values->get( $spreadsheetId, $worksheet_id . '!1:1' );
							$insert_data   = array();
						if ( isset( $worksheetCell->values[0] ) ) {
							$insert_data_index = 0;
							foreach ( $worksheetCell->values[0] as $k => $name ) {
								if ( $insert_data_index == 0 ) {
									if ( isset( $data[ $name ] ) && $data[ $name ] != '' ) {
											$insert_data[] = $data[ $name ];
									} else {
										$insert_data[] = '';
									}
								} elseif ( isset( $data[ $name ] ) && $data[ $name ] != '' ) {
										$insert_data[] = $data[ $name ];
								} else {
									$insert_data[] = '';
								}
								++$insert_data_index;
							}
						}
						$range_new = $worksheet_id;

						// Create the value range Object
						$valueRange = new Google_Service_Sheets_ValueRange();

						// set values of inserted data
						$valueRange->setValues( array( 'values' => $insert_data ) );

						// Add two values
						// Then you need to add configuration
						$conf = array( 'valueInputOption' => 'USER_ENTERED' );

						// append the spreadsheet(add new row in the sheet)
						$result = $service->spreadsheets_values->append( $spreadsheetId, $range_new, $valueRange, $conf );
					}
				}
			}
		} catch ( Exception $e ) {
			return null;
			exit();
		}
	}

	public function add_row_feed($spreadsheet_id, $sheet_title, $data, $append = true) {
	    try {
	        $client = self::getInstance();
	        $service = new Google_Service_Sheets($client);
	        $work_sheets = $service->spreadsheets->get($spreadsheet_id)->getSheets();

	        if (!empty($work_sheets) && !empty($data)) {
	            foreach ($work_sheets as $sheet) {
	                $properties = $sheet->getProperties();
	                $sheet_id = $properties->getSheetId();
	                $worksheet_id = $this->getWorkTabId();

	                if ($sheet_id == $worksheet_id) {
	                    // Fetch headers
	                    $worksheetCell = $service->spreadsheets_values->get($spreadsheet_id, $sheet_title . '!1:1');
	                    $insert_data = [];

	                    // Debugging headers
	                    // error_log('Headers in Google Sheet: ' . print_r($worksheetCell->values[0], true));

	                    if (isset($worksheetCell->values[0])) {
	                        $headers = $worksheetCell->values[0];

	                        // Map the $data to the headers
	                        foreach ($headers as $header) {
	                            // Use the header as the key to find the corresponding value
	                            $insert_data[] = isset($data[$header]) ? $data[$header] : '';
	                        }
	                    } else {
	                        error_log('No headers found in the first row of the sheet.');
	                        return;
	                    }

	                    // Append data to the sheet
	                    $valueRange = new Google_Service_Sheets_ValueRange();
	                    $valueRange->setValues([$insert_data]);

	                    $conf = ['valueInputOption' => 'USER_ENTERED'];
	                    $response = $service->spreadsheets_values->append($spreadsheet_id, $sheet_title . '!A1', $valueRange, $conf);

	                    // Debug the response
	                    // error_log('Append response: ' . print_r($response, true));
	                }
	            }
	        }
	    } catch (Exception $e) {
	        error_log("Error appending data to Google Sheets: " . $e->getMessage());
	        return null;
	    }
	}


	/**
	 * Get a list of available Google Sheets.
	 *
	 * @since 1.0
	 *
	 * @return array An array of available Google Sheets.
	 */
	public function get_spreadsheets() {
		$all_sheets = array();
		try {
			$client = self::getInstance();

			$service = new Google_Service_Drive( $client );

			$optParams = array(
				'q' => "mimeType='application/vnd.google-apps.spreadsheet'",
			);
			$results   = $service->files->listFiles( $optParams );
			foreach ( $results->files as $spreadsheet ) {
				if ( isset( $spreadsheet['kind'] ) && $spreadsheet['kind'] == 'drive#file' ) {
					$all_sheets[] = array(
						'id'    => $spreadsheet['id'],
						'title' => $spreadsheet['name'],
					);
				}
			}
		} catch ( Exception $e ) {
			return null;
			exit();
		}
		return $all_sheets;
	}

	/**
	 * Get a list of available tabs in a Google Sheet.
	 *
	 * @since 1.0
	 *
	 * @param string $spreadsheet_id The ID of the Google Sheet.
	 * @return array An array of available tabs in the specified Google Sheet.
	 */
	public function get_worktabs( $spreadsheet_id ) {

		$work_tabs_list = array();
		try {
			$client      = self::getInstance();
			$service     = new Google_Service_Sheets( $client );
			$work_sheets = $service->spreadsheets->get( $spreadsheet_id );

			foreach ( $work_sheets as $sheet ) {
				$properties       = $sheet->getProperties();
				$work_tabs_list[] = array(
					'id'    => $properties->getSheetId(),
					'title' => $properties->getTitle(),
				);
			}
		} catch ( Exception $e ) {
			return null;
			exit();
		}

		return $work_tabs_list;
	}

	/**
	 * GFGSC_googlesheet::gsheet_get_google_account
	 * Get Google Account
	 *
	 * @since 3.1
	 * @retun $user
	 **/
	public function gsheet_get_google_account() {

		try {
			$client = $this->getInstance();

			if ( ! $client ) {
				return false;
			}

			$service = new Google_Service_Oauth2( $client );
			$user    = $service->userinfo->get();
		} catch ( Exception $e ) {
	        throw new LogicException( "Auth, Error fetching OAuth2 access token, message: " . $e->getMessage() );
	        exit();
	    }

		return $user;
	}

   /** 
   * GFGSC_googlesheet::gsheet_print_google_account_email
   * Get Google Account Email
   * @since 3.1 
   * @retun string $google_account
   **/
   public function gsheet_print_google_account_email() {
     try {

         // $google_account = get_option("gscfrmd_email_account");

         // if ($google_account) {
         //     return $google_account;
         // } else {
             
             $google_sheet = new GSCFRMDFORM_Lib();

             $google_sheet->auth();
             $email = $google_sheet->gsheet_get_google_account_email();
            
             update_option( 'gscfrmd_email_account', $email );
             return $email;
         // }
     } catch (Exception $e) {
         return false;
     }
   }

	/**
	 * GFGSC_googlesheet::gsheet_print_google_account_email
	 * Get Google Account Email
	 *
	 * @since 3.1
	 * @retun string $google_account
	 **/
	public function gsheet_print_google_account_email_manual() {
		try {
			// $google_account = get_option( 'frmgsc_email_account_manual' );
			
			// if ( false && $google_account ) {
			// 	return $google_account;
			// } else {

				$google_sheet = new GSCFRMDFORM_Lib();
				$google_sheet->auth();
				$email = $google_sheet->gsheet_get_google_account_email();
				update_option( 'frmgsc_email_account_manual', $email );
				return $email;
			// }
		} catch ( Exception $e ) {
			return false;
		}
	}

	public function gsheet_get_google_account_email() {	
	  $google_account = $this->gsheet_get_google_account();	
		
		if( $google_account ) {
			return $google_account->email;
		}
		else {
			return "";
		}
	}

	/**
	 * Revoke the Google Sheets API token (automatic/manual).
	 *
	 * @param string $access_code The access code to be revoked.
	 */
	public static function revokeToken_auto_manual( $access_code ) {

		$clientId     = get_option( 'gscfrmdform_client_id' );
		$clientSecret = get_option( 'gscfrmdform_secret_id' );
		if ( ! empty( $clientId ) && ! empty( $clientSecret ) ) {
			$client = new Google_Client();
			$client->setClientId( $clientId );
			$client->setClientSecret( $clientSecret );
			$tokendecode = json_decode($access_code);
         if(!empty($tokendecode)){
            $token = isset($tokendecode->access_token) ? $tokendecode->access_token : '';
            if($token!=''){
               $client->revokeToken( $token );
            }
         }
		}
	}

	public static function revokeToken_auto( $access_code ) {
	  $newClientSecret = get_option('is_new_client_secret_frmgsc');
      $clientId = ($newClientSecret == 1) ? GSCFRMDFORM_Lib::clientId_web : GSCFRMDFORM_Lib::clientId_desk;
      $clientSecret = ($newClientSecret == 1) ? GSCFRMDFORM_Lib::clientSecret_web : GSCFRMDFORM_Lib::clientSecret_desk;

      $client = new Google_Client();
      $client->setClientId( $clientId );
      $client->setClientSecret( $clientSecret );
      $tokendecode = json_decode($access_code);
      if(!empty($tokendecode)){
            $token = isset($tokendecode->access_token) ? $tokendecode->access_token : '';
            if($token!=''){
               $client->revokeToken( $token );
            }  
         }
    }

}
