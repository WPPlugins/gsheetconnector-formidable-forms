<?php

/**
 * Class GSCFRMDFORM_Lib
 *
 * Google Sheets / Drive integration for GSheetConnector for Formidable Forms.
 *
 * Direct REST implementation (wp_remote_*) - no bundled Google API PHP client /
 * Composer autoloader. The free connector authenticates only with the built-in
 * "Existing Client / Secret (Auto Setup)" OAuth flow; manual client credentials
 * and Service Account auth are PRO-only. Option names:
 *
 * @package GSheetConnector Formidable Forms
 * @since   1.0
 */

if (!defined('ABSPATH')) {
	exit;
}

class GSCFRMDFORM_Lib
{
	/** @var string Spreadsheet id set for the current operation. */
	private $spreadsheet;

	/** @var string|int Tab (sheet) id set for the current operation. */
	private $worksheet;

	public function __construct() {}

	/**
	 * Shared "auto" app credentials.
	 *
	 * @return array|null
	 */
	private static function creds()
	{
		$creds = is_multisite()
			? get_site_option('formidablegsc_api_creds')
			: get_option('formidablegsc_api_creds');

		if (empty($creds) && class_exists('Gscfrmdform_Connector_Free_Utility')) {
			Gscfrmdform_Connector_Free_Utility::instance()->save_api_credentials();
			$creds = is_multisite()
				? get_site_option('formidablegsc_api_creds')
				: get_option('formidablegsc_api_creds');
		}

		// Stored encrypted; consumers get the plain client id/secret pairs.
		return is_array($creds) ? Gscfrmdform_Credential_Crypto::decrypt_array($creds) : null;
	}

	/**
	 * Candidate (client_id, client_secret) pairs to try against Google's token
	 * endpoint, most-likely-correct first.
	 *
	 * The shared "auto" app has rotated credentials at least once
	 * (`is_new_client_secret_frmgsc`). A refresh_token is only valid against
	 * the exact client_id/secret that issued it, so a site that authorized
	 * under the older "_desk" pair before the rotation - and has not signed in
	 * again since (that flag is only set on a fresh sign-in) - must keep
	 * refreshing with "_desk", not "_web", or every refresh fails with
	 * invalid_grant even though nothing is actually wrong with the connection.
	 *
	 * @param array $creds
	 * @return array List of array($client_id, $client_secret) pairs.
	 */
	private static function credential_pairs($creds)
	{
		$web = (!empty($creds['client_id_web']) && !empty($creds['client_secret_web']))
			? array($creds['client_id_web'], $creds['client_secret_web'])
			: null;
		$desk = (!empty($creds['client_id_desk']) && !empty($creds['client_secret_desk']))
			? array($creds['client_id_desk'], $creds['client_secret_desk'])
			: null;

		$prefer_web = (int) get_option('is_new_client_secret_frmgsc') === 1;
		$ordered    = $prefer_web ? array($web, $desk) : array($desk, $web);

		return array_values(array_filter($ordered));
	}

	/**
	 * Exchange an "auto" authorization code for tokens.
	 *
	 * @param string $code
	 * @return bool
	 */
	public static function preauth($code)
	{
		try {
			$creds = self::creds();
			if (!$creds) {
				return false;
			}

			$pairs = self::credential_pairs($creds);
			if (empty($pairs)) {
				return false;
			}

			$body = array();
			foreach ($pairs as $pair) {
				list($client_id, $client_secret) = $pair;

				$response = wp_remote_post('https://oauth2.googleapis.com/token', array(
					'body' => array(
						'code'          => $code,
						'client_id'     => $client_id,
						'client_secret' => $client_secret,
						'redirect_uri'  => 'https://oauth.gsheetconnector.com',
						'grant_type'    => 'authorization_code',
					),
				));
				if (is_wp_error($response)) {
					continue;
				}

				$body = json_decode(wp_remote_retrieve_body($response), true);
				if (!is_array($body)) {
					$body = array();
				}

				if (!empty($body['access_token'])) {
					self::updateToken($body);
					return true;
				}
			}

			self::updateToken($body);
			return false;
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('[Auth Exception]. ' . $e->getMessage());
			return false;
		}
	}

	/**
	 * Authenticated Google user's email for a given access token.
	 *
	 * @param string $token
	 * @return string
	 */
	private function get_google_user_email($token)
	{
		try {
			if (!$token) {
				return '';
			}

			$response = wp_remote_get('https://www.googleapis.com/oauth2/v2/userinfo', array(
				'headers' => array('Authorization' => 'Bearer ' . $token),
			));
			if (is_wp_error($response)) {
				return '';
			}

			$body = json_decode(wp_remote_retrieve_body($response), true);
			return !empty($body['email']) ? $body['email'] : '';
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ' Error in fetching user info: ' . $e->getMessage());
			return '';
		}
	}

	/**
	 * Fetch + store the Connected Email Account email (auto method).
	 *
	 * @return string|bool
	 */
	public function gsheet_print_google_account_email()
	{
		try {
			$token = $this->token();
			if (!$token) {
				update_option('gscfrmd_email_account', '');
				return false;
			}

			$email = $this->get_google_user_email($token);
			if (empty($email)) {
				update_option('gscfrmd_email_account', '');
				return false;
			}

			update_option('gscfrmd_email_account', $email);
			return $email;
		} catch (Exception $e) {
			update_option('gscfrmd_email_account', '');
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ' Error fetching email: ' . $e->getMessage());
			return false;
		}
	}

	/** Refresh an auto token this many seconds before it is due to expire. */
	const TOKEN_REFRESH_MARGIN = 300;

	/**
	 * Auto access token, refreshing when expired.
	 *
	 * @return string|false
	 */
	private function token()
	{
		try {
			$tokenData = json_decode((string) Gscfrmdform_Credential_Crypto::decrypt(get_option('frmgsc_gs_token')), true);

			if (empty($tokenData)) {
				return false;
			}
			if (!isset($tokenData['expire'])) {
				update_option('gscfrmd_email_account', '');
				return false;
			}
			if (time() > (intval($tokenData['expire']) - self::TOKEN_REFRESH_MARGIN)) {
				return $this->force_refresh_auto_token();
			}

			return $tokenData['access_token'];
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Error in getting auto token ' . $e->getMessage());
			return false;
		}
	}

	/**
	 * Force an auto-mode token refresh and persist the result.
	 *
	 * Used both by token() when the stored token is (near) expiry and by the
	 * Sheets calls when Google rejects a token with 401/403 even though it looked
	 * valid locally. When the refresh itself fails the connection is flagged
	 * invalid so the admin UI stops showing it as "Connected".
	 *
	 * @return string|false New access token, or false on failure.
	 */
	private function force_refresh_auto_token()
	{
		$tokenData = json_decode((string) Gscfrmdform_Credential_Crypto::decrypt(get_option('frmgsc_gs_token')), true);

		if (empty($tokenData) || empty($tokenData['refresh_token'])) {
			$auth_code = Gscfrmdform_Credential_Crypto::decrypt(get_option('frmgsc_gs_access_code', ''));
			if (!empty($auth_code) && self::preauth($auth_code)) {
				$fresh_token = json_decode((string) Gscfrmdform_Credential_Crypto::decrypt(get_option('frmgsc_gs_token')), true);
				if (!empty($fresh_token['access_token'])) {
					return $fresh_token['access_token'];
				}
			}

			self::flag_auto_auth_invalid('missing_refresh_token');
			return false;
		}

		$newToken = $this->refresh($tokenData);
		if (!empty($newToken['access_token'])) {
			self::updateToken($newToken);
			return $newToken['access_token'];
		}

		$auth_code = Gscfrmdform_Credential_Crypto::decrypt(get_option('frmgsc_gs_access_code', ''));
		if (!empty($auth_code) && self::preauth($auth_code)) {
			$fresh_token = json_decode((string) Gscfrmdform_Credential_Crypto::decrypt(get_option('frmgsc_gs_token')), true);
			if (!empty($fresh_token['access_token'])) {
				return $fresh_token['access_token'];
			}
		}

		self::flag_auto_auth_invalid(isset($newToken['error']) ? $newToken['error'] : 'refresh_failed');
		return false;
	}

	/**
	 * Mark the auto (Existing Client/Secret) connection as needing re-authentication.
	 *
	 * @param string $reason Short machine reason for the log.
	 * @return void
	 */
	private static function flag_auto_auth_invalid($reason = '')
	{
		update_option('gscfrmdform_verify', 'invalid');
		update_option('gscfrmd_email_account', '');
		update_option('formidable_form_gs_auth_expired_free', 'true');

		Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(
			'Google auth refresh failed (' . $reason . '). Reconnect the Google account on the Integration tab.'
		);

		if (class_exists('gscfrmdform_error_logs')) {
			gscfrmdform_error_logs::log_to_db(
				'Google_Access_Token_Refresh_Failed',
				401,
				'Google authentication expired - reconnect required',
				array(
					'error_type'            => 'invalid_token',
					'authentication_method' => 'Existing',
					'oauth_error'           => (string) $reason,
					'message'               => 'The stored Google refresh token is no longer valid, so form entries are not reaching Google Sheets. Open the Integration tab, click Deactivate, then Sign in with Google again to resume syncing.',
				)
			);
		}
	}

	/**
	 * All spreadsheets the Connected Email Account can see.
	 *
	 * @return array|null Null on failure so callers do not wipe a cached list.
	 */
	public function get_spreadsheets()
	{
		try {
			$token = $this->get_active_token();
			if (!$token) {
				return null;
			}

			$response = wp_remote_get(
				'https://www.googleapis.com/drive/v3/files?q=mimeType="application/vnd.google-apps.spreadsheet"&fields=files(id,name)&pageSize=1000',
				array(
					'headers' => array('Authorization' => 'Bearer ' . $token),
					'timeout' => 20,
				)
			);
			if (is_wp_error($response)) {
				return null;
			}
			if ((int) wp_remote_retrieve_response_code($response) !== 200) {
				return null;
			}

			$body   = json_decode(wp_remote_retrieve_body($response), true);
			$sheets = array();
			if (!empty($body['files'])) {
				foreach ($body['files'] as $file) {
					$sheets[] = array(
						'id'    => $file['id'],
						'title' => $file['name'],
					);
				}
			}
			return $sheets;
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('[Fail To get Spreadsheet]. ' . $e->getMessage());
			return null;
		}
	}


	/**
	 * All tabs of a spreadsheet.
	 *
	 * @param string $spreadsheet_id
	 * @return array|null Null on failure.
	 */
	public function get_worktabs($spreadsheet_id)
	{
		try {
			$token = $this->get_active_token();
			if (!$token) {
				return null;
			}

			$response = wp_remote_get(
				"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}",
				array(
					'headers' => array('Authorization' => 'Bearer ' . $token),
					'timeout' => 20,
				)
			);
			if (is_wp_error($response)) {
				return null;
			}
			if ((int) wp_remote_retrieve_response_code($response) !== 200) {
				return null;
			}

			$body = json_decode(wp_remote_retrieve_body($response), true);
			$tabs = array();
			if (!empty($body['sheets'])) {
				foreach ($body['sheets'] as $sheet) {
					$props  = $sheet['properties'];
					$tabs[] = array(
						'id'    => $props['sheetId'],
						'title' => $props['title'],
					);
				}
			}
			return $tabs;
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('[Fail To get Worktab]. ' . $e->getMessage());
			return null;
		}
	}

	/**
	 * Write the header row (row 1). Only acts when $is_header is true.
	 *
	 * @param string $spreadsheetId
	 * @param string $tab_name
	 * @param array  $row_data
	 * @param bool   $is_header
	 * @return bool
	 */
	public function add_header($spreadsheetId, $tab_name, $row_data, $is_header = false)
	{
		try {
			if (!$is_header) {
				return false;
			}

			$token = $this->get_active_token();
			if (!$token) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('add_header: Token not found');
				return false;
			}

			if (empty($row_data) || !is_array($row_data)) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('add_header: Header data is empty');
				return false;
			}

			ksort($row_data);
			$row_data = str_replace('&#039;', "'", $row_data);

			$response = wp_remote_request(
				"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/" .
					rawurlencode($tab_name . '!1:1') . '?valueInputOption=RAW',
				array(
					'method'  => 'PUT',
					'headers' => array(
						'Authorization' => 'Bearer ' . $token,
						'Content-Type'  => 'application/json',
					),
					'body' => wp_json_encode(array('values' => array(array_values($row_data)))),
				)
			);

			if (is_wp_error($response)) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Header update failed: ' . $response->get_error_message());
				return false;
			}

			if (!in_array(wp_remote_retrieve_response_code($response), array(200, 201), true)) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Google API Error: ' . wp_remote_retrieve_body($response));
				return false;
			}

			return true;
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Header Update Error: ' . $e->getMessage());
			return false;
		}
	}
	/**
	 * Persist an auto-mode token and flag scope validity.
	 *
	 * @param array $tokenData
	 * @return void
	 */
	public static function updateToken($tokenData)
	{
		if (empty($tokenData['access_token'])) {
			update_option('gscfrmd_email_account', '');
			update_option('frmgsc_gs_token', Gscfrmdform_Credential_Crypto::encrypt(wp_json_encode($tokenData)));

			if (class_exists('gscfrmdform_error_logs')) {
				gscfrmdform_error_logs::log_to_db(
					'Google_Access_Token_Invalid_Existing',
					403,
					'Google access token is invalid or expired (Existing Method)',
					array(
						'error_type'            => 'invalid_token',
						'authentication_method' => 'Existing',
						'oauth_error'           => !empty($tokenData['error']) ? (string) $tokenData['error'] : 'unknown',
						'message'               => 'Authentication failed. The stored Google access token is invalid, expired, or the refresh token is no longer valid. Please re-authenticate your Google account.',
					)
				);
			}
			return;
		}

		if (isset($tokenData['expires_in'])) {
			$tokenData['expire'] = time() + intval($tokenData['expires_in']);
		}

		try {
			if (isset($tokenData['scope'])) {
				$permission = explode(' ', $tokenData['scope']);
				$has_drive  = in_array('https://www.googleapis.com/auth/drive.metadata.readonly', $permission, true)
					|| in_array('https://www.googleapis.com/auth/drive.file', $permission, true);
				$has_sheets = in_array('https://www.googleapis.com/auth/spreadsheets', $permission, true);

				if ($has_drive && $has_sheets) {
					update_option('gscfrmdform_verify', 'valid');
				} else {
					update_option('gscfrmdform_verify', 'invalid-auth');

					if (class_exists('gscfrmdform_error_logs')) {
						gscfrmdform_error_logs::log_to_db(
							'Google_Auth_Permission_Error',
							403,
							'Google Drive and Google Sheets permissions not granted',
							array(
								'error_type'            => 'Missing Permissions',
								'authentication_method' => 'Existing',
								'message'               => 'User did not grant Google Drive and/or Google Sheets permissions during OAuth authentication',

							)
						);
					}
				}
			}
			update_option('frmgsc_gs_token', Gscfrmdform_Credential_Crypto::encrypt(wp_json_encode($tokenData)));
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file($e->getMessage());
		}
	}

	/**
	 * Refresh an expired auto token.
	 *
	 * @param array $token
	 * @return array|false
	 */
	private function refresh($token)
	{
		try {
			if (empty($token['refresh_token'])) {
				return false;
			}
			$creds = self::creds();
			if (!$creds) {
				return false;
			}

			$pairs = self::credential_pairs($creds);
			if (empty($pairs)) {
				return false;
			}

			$body = array();
			foreach ($pairs as $pair) {
				list($client_id, $client_secret) = $pair;

				$response = wp_remote_post('https://oauth2.googleapis.com/token', array(
					'body' => array(
						'client_id'     => $client_id,
						'client_secret' => $client_secret,
						'refresh_token' => $token['refresh_token'],
						'grant_type'    => 'refresh_token',
					),
				));
				if (is_wp_error($response)) {
					continue;
				}

				$body = json_decode(wp_remote_retrieve_body($response), true);
				if (!empty($body['access_token'])) {
					$body['refresh_token'] = $token['refresh_token'];
					return $body;
				}
			}

			return $body;
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('Refresh Auto Token fail! - ' . $e->getMessage());
			return false;
		}
	}

	/**
	 * Revoke the stored auto OAuth token.
	 *
	 * @param string $access_code Optional token JSON; falls back to the stored option.
	 * @return void
	 */
	public static function revokeToken_auto($access_code = '')
	{
		try {
			$tokenJson = Gscfrmdform_Credential_Crypto::decrypt($access_code !== '' ? $access_code : get_option('frmgsc_gs_token'));
			$tokenData = json_decode((string) $tokenJson, true);

			if (!empty($tokenData['access_token'])) {
				wp_remote_post('https://oauth2.googleapis.com/revoke', array(
					'body' => array('token' => $tokenData['access_token']),
				));
			}
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ' Error while revoking auto token: ' . $e->getMessage());
		}
	}

	/**
	 * @return string|false A usable access token, or false.
	 */
	public function auth()
	{
		try {
			$token = $this->get_active_token();
			return $token ? $token : false;
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ' Error in Auth: ' . $e->getMessage());
			return false;
		}
	}

	/**
	 * Access token for the connected Google account.
	 *
	 * The free connector only supports the built-in "Existing Client / Secret
	 * (Auto Setup)" OAuth method; manual client credentials and Service Account
	 * auth are PRO-only.
	 *
	 * @return string|false
	 */
	public function get_active_token()
	{
		try {
			return $this->token();
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ' Error in Getting token: ' . $e->getMessage());
			return false;
		}
	}

	/**
	 * Discard the cached access token and fetch a fresh one. Call this when
	 * Google rejects an apparently-valid token with 401/403.
	 *
	 * @return string|false
	 */
	public function force_refresh_active_token()
	{
		try {
			return $this->force_refresh_auto_token();
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': ' . $e->getMessage());
			return false;
		}
	}

	public function setSpreadsheetId($id)
	{
		$this->spreadsheet = $id;
	}

	public function getSpreadsheetId()
	{
		return $this->spreadsheet;
	}

	public function setWorkTabId($id)
	{
		$this->worksheet = $id;
	}

	public function getWorkTabId()
	{
		return $this->worksheet;
	}

	/**
	 * First row (header) values for a tab addressed by its numeric id.
	 *
	 * @param string     $spreadsheet_id
	 * @param string|int $tab_id
	 * @return array
	 */
	public function get_header_row($spreadsheet_id, $tab_id)
	{
		try {
			$token = $this->get_active_token();
			if (empty($token)) {
				return array();
			}

			// Resolve the tab id to its title.
			$response = wp_remote_get(
				"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}",
				array('headers' => array('Authorization' => 'Bearer ' . $token))
			);
			if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
				return array();
			}

			$meta      = json_decode(wp_remote_retrieve_body($response), true);
			$tab_title = '';
			if (!empty($meta['sheets'])) {
				foreach ($meta['sheets'] as $sheet) {
					if (isset($sheet['properties']['sheetId']) && (string) $sheet['properties']['sheetId'] === (string) $tab_id) {
						$tab_title = $sheet['properties']['title'];
						break;
					}
				}
			}
			if ($tab_title === '') {
				return array();
			}

			$response = wp_remote_get(
				"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode($tab_title . '!1:1'),
				array('headers' => array('Authorization' => 'Bearer ' . $token), 'timeout' => 30)
			);
			if (is_wp_error($response)) {
				return array();
			}

			$body = json_decode(wp_remote_retrieve_body($response), true);
			return !empty($body['values'][0]) ? $body['values'][0] : array();
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': ' . $e->getMessage());
			return array();
		}
	}

	/**
	 * Write a form entry to a tab, mapping data keys to the sheet's header labels.
	 *
	 * When the sheet has an "Entry ID" column and the incoming data carries an
	 * Entry ID that already exists, the matching row is updated in place;
	 * otherwise the row is appended. A sheet without an "Entry ID" column simply
	 * appends every submission.
	 *
	 * @param string $spreadsheet_id
	 * @param string $sheet_title
	 * @param array  $data   Associative field-name => value pairs.
	 * @param bool   $append Unused; kept for signature compatibility.
	 * @return bool
	 */
	public function add_row_feed($spreadsheet_id, $sheet_title, $data, $append = true)
	{
		try {
			$token = $this->get_active_token();
			if (empty($token)) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': Google access token missing. Sync aborted.');
				return false;
			}

			if (empty($data) || !is_array($data)) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': Input data empty. Nothing to sync.');
				return false;
			}

			// FIXED: lowercase FIRST, then strip. Before, the strip ran first and removed
			// every capital letter ("Number" => "umber", "HTML" => "").
			$normalize = function ($str) {
				return preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $str)));
			};

			// Pull the whole tab so we can both read the header row and look for an
			// existing Entry ID row in a single request.
			$read_tab = function ($bearer) use ($spreadsheet_id, $sheet_title) {
				return wp_remote_get(
					"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode($sheet_title . '!A1:ZZZ'),
					array('headers' => array('Authorization' => 'Bearer ' . $bearer), 'timeout' => 30)
				);
			};
			$sheet_response = $read_tab($token);

			// A token that looked valid locally can still be rejected by Google
			// (stale/optimistic expiry, revoked-then-reissued). Refresh once and retry.
			if (
				!is_wp_error($sheet_response)
				&& in_array((int) wp_remote_retrieve_response_code($sheet_response), array(401, 403), true)
			) {
				$refreshed = $this->force_refresh_active_token();
				if (!empty($refreshed)) {
					$token          = $refreshed;
					$sheet_response = $read_tab($token);
				}
			}

			if (is_wp_error($sheet_response)) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': ' . $sheet_response->get_error_message());
				return false;
			}
			if ((int) wp_remote_retrieve_response_code($sheet_response) !== 200) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': Failed to read sheet values. ' . wp_remote_retrieve_body($sheet_response));
				return false;
			}

			$sheet_body = json_decode(wp_remote_retrieve_body($sheet_response), true);
			$all_values = isset($sheet_body['values']) ? $sheet_body['values'] : array();
			if (empty($all_values[0])) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': Header row is empty for "' . $sheet_title . '".');
				return false;
			}

			$headers    = $all_values[0];
			$normalized = array();
			foreach ($data as $key => $value) {
				$normalized[$normalize($key)] = is_array($value) ? implode(', ', $value) : $value;
			}

			$insert         = array();
			$raw_text_cells = array();
			foreach ($headers as $header) {
				$key = $normalize($header);

				// Blank header column: write nothing
				if ('' === $key) {
					$insert[] = '';
					continue;
				}

				$value = isset($normalized[$key]) ? $normalized[$key] : '';
				$insert[] = $value;
				// Lists like "11, 22" look like a date to Sheets, so these cells are rewritten as plain text
				if (is_scalar($value) && preg_match('/^[\d\/.\-]+(, [\d\/.\-]+)+$/', trim((string) $value))) {
					$plain_text_cells[] = array(
						'column_index' => count($insert) - 1,
						'value'        => (string) $value,
					);
				}
				if (preg_match('/date|time/i', (string) $header) && is_scalar($value) && '' !== (string) $value) {
					$raw_text_cells[] = array(
						'column_index' => count($insert) - 1,
						'value'        => (string) $value,
					);
				}
			}

			// Upsert on the "Entry ID" column when the sheet has one.
			$entry_id_col = array_search('Entry ID', $headers, true);
			$found_row    = 0;
			if (false === $entry_id_col) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': Entry ID column not found. Appending without Entry ID processing.');
			} elseif (isset($data['Entry ID']) && '' !== (string) $data['Entry ID']) {
				foreach ($all_values as $row_index => $row) {
					if (0 === $row_index) {
						continue; // header
					}
					if (isset($row[$entry_id_col]) && (string) $row[$entry_id_col] === (string) $data['Entry ID']) {
						$found_row = $row_index + 1; // Sheets rows are 1-indexed
						break;
					}
				}
			}

			// Row to write: existing Entry ID row, or the next empty row after the data.
			$target_row = $found_row ? $found_row : count($all_values) + 1;
			$quoted_title = "'" . str_replace("'", "''", $sheet_title) . "'";

			$write_row = function ($bearer) use ($target_row, $spreadsheet_id, $quoted_title, $insert) {
				return wp_remote_request(
					"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" .
						rawurlencode($quoted_title . '!A' . $target_row) . '?valueInputOption=USER_ENTERED',
					array(
						'method'  => 'PUT',
						'headers' => array(
							'Authorization' => 'Bearer ' . $bearer,
							'Content-Type'  => 'application/json',
						),
						'body'    => wp_json_encode(array('values' => array($insert))),
						'timeout' => 30,
					)
				);
			};

			$response = $write_row($token);

			if (
				!is_wp_error($response)
				&& in_array((int) wp_remote_retrieve_response_code($response), array(401, 403), true)
			) {
				$refreshed = $this->force_refresh_active_token();
				if (!empty($refreshed)) {
					$token = $refreshed;
					$response = $write_row($refreshed);
				}
			}

			if (is_wp_error($response)) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': ' . $response->get_error_message());
				return false;
			}

			$ok = in_array((int) wp_remote_retrieve_response_code($response), array(200, 201), true);
			if (!$ok) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': write failed HTTP ' . wp_remote_retrieve_response_code($response) . ' - ' . wp_remote_retrieve_body($response));
				return false;
			}

			if ($raw_text_cells) {
				$target_row = $found_row ? $found_row : count($all_values) + 1;
				$quoted_sheet_title = "'" . str_replace("'", "''", $sheet_title) . "'";
				$raw_updates = array();
				foreach ($raw_text_cells as $raw_text_cell) {
					$column_number = $raw_text_cell['column_index'] + 1;
					$column_letter = '';
					while ($column_number > 0) {
						$remainder = ($column_number - 1) % 26;
						$column_letter = chr(65 + $remainder) . $column_letter;
						$column_number = (int) (($column_number - 1) / 26);
					}
					$raw_updates[] = array(
						'range'  => $quoted_sheet_title . '!' . $column_letter . $target_row,
						'values' => array(array($raw_text_cell['value'])),
					);
				}

				$write_raw_text_cells = function ($bearer) use ($spreadsheet_id, $raw_updates) {
					return wp_remote_post(
						"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values:batchUpdate",
						array(
							'headers' => array(
								'Authorization' => 'Bearer ' . $bearer,
								'Content-Type'  => 'application/json',
							),
							'body'    => wp_json_encode(array('valueInputOption' => 'USER_ENTERED', 'data' => $raw_updates)),
							'timeout' => 30,
						)
					);
				};

				$raw_response = $write_raw_text_cells($token);
				if (
					!is_wp_error($raw_response)
					&& in_array((int) wp_remote_retrieve_response_code($raw_response), array(401, 403), true)
				) {
					$refreshed = $this->force_refresh_active_token();
					if (!empty($refreshed)) {
						$raw_response = $write_raw_text_cells($refreshed);
					}
				}

				if (is_wp_error($raw_response) || (int) wp_remote_retrieve_response_code($raw_response) !== 200) {
					$error = is_wp_error($raw_response) ? $raw_response->get_error_message() : wp_remote_retrieve_body($raw_response);
					Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': raw date/time write failed. ' . $error);
					return false;
				}
			}
			return true;
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('[GSheet] Error writing feed data: ' . $e->getMessage());
			return false;
		}
	}


	/** Legacy shape: object with an ->email property, or null. */
	public function gsheet_get_google_account()
	{
		$email = $this->get_google_user_email($this->get_active_token());
		return $email ? (object) array('email' => $email) : null;
	}

	public function gsheet_get_google_account_email()
	{
		$account = $this->gsheet_get_google_account();
		return $account ? $account->email : '';
	}

	/** Tabs as [ id => title ]. */
	public function get_sheet_tabs($spreadsheet_id, $tabs = false)
	{
		if (!$tabs) {
			$tabs = $this->get_worktabs($spreadsheet_id);
		}
		return is_array($tabs) ? wp_list_pluck($tabs, 'title', 'id') : array();
	}

	/** Option-backed lookup (no API call). */
	public function get_sheet_name($spreadsheet_id, $tab_id)
	{
		$all_sheet_data = get_option('gs_woo_sheetId');
		$tab_name       = '';
		if (is_array($all_sheet_data)) {
			foreach ($all_sheet_data as $spreadsheet) {
				if (isset($spreadsheet['id']) && $spreadsheet['id'] == $spreadsheet_id && !empty($spreadsheet['tabId'])) {
					foreach ($spreadsheet['tabId'] as $name => $id) {
						if ($id == $tab_id) {
							$tab_name = $name;
						}
					}
				}
			}
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- legacy hook name, kept for backward compatibility
		return apply_filters('gcfrm_filter_tab_name', $tab_name, $spreadsheet_id, $tab_id);
	}

	/** Option-backed lookup (no API call). */
	public function get_spreadsheet_name($spreadsheet_id)
	{
		$all_sheet_data = get_option('gs_woo_sheetId');
		$name           = '';
		if (is_array($all_sheet_data)) {
			foreach ($all_sheet_data as $spreadsheet_name => $spreadsheet) {
				if (isset($spreadsheet['id']) && $spreadsheet['id'] == $spreadsheet_id) {
					$name = $spreadsheet_name;
				}
			}
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public hook retained for backward compatibility.
		return apply_filters('gcfrm_filter_spreasheet_name', $name, $spreadsheet_id);
	}
	private static function getColumnLetter($column_number)
	{
		$temp   = $column_number;
		$letter = '';
		while ($temp > 0) {
			$modulo = ($temp - 1) % 26;
			$letter = chr(65 + $modulo) . $letter;
			$temp   = floor(($temp - $modulo) / 26);
		}
		return $letter;
	}
	/**
	 * Append a row from an associative data map keyed by header label.
	 *
	 * @param array $data
	 * @return bool
	 */
	public function add_row($data)
	{
		try {
			$token          = $this->get_active_token();
			$spreadsheet_id = $this->getSpreadsheetId();
			$tab_id         = $this->getWorkTabId();
			if (!$token || !$spreadsheet_id || empty($data)) {
				return false;
			}

			// Resolve the tab id to its title.
			$meta_response = wp_remote_get(
				"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}",
				array('headers' => array('Authorization' => 'Bearer ' . $token))
			);
			$tab_title = is_string($tab_id) ? $tab_id : 'Sheet1';
			if (!is_wp_error($meta_response) && (int) wp_remote_retrieve_response_code($meta_response) === 200) {
				$meta = json_decode(wp_remote_retrieve_body($meta_response), true);
				if (!empty($meta['sheets'])) {
					foreach ($meta['sheets'] as $sheet) {
						if (isset($sheet['properties']['sheetId']) && (string) $sheet['properties']['sheetId'] === (string) $tab_id) {
							$tab_title = $sheet['properties']['title'];
							break;
						}
					}
				}
			}

			$header_response = wp_remote_get(
				"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode($tab_title . '!1:1'),
				array('headers' => array('Authorization' => 'Bearer ' . $token), 'timeout' => 30)
			);
			if (is_wp_error($header_response)) {
				return false;
			}
			$header_body = json_decode(wp_remote_retrieve_body($header_response), true);
			if (empty($header_body['values'][0])) {
				return false;
			}

			$insert = array();
			foreach ($header_body['values'][0] as $name) {
				$insert[] = (isset($data[$name]) && $data[$name] !== '') ? $data[$name] : '';
			}

			$append_response = wp_remote_post(
				"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode($tab_title) .
					':append?valueInputOption=USER_ENTERED&insertDataOption=INSERT_ROWS',
				array(
					'headers' => array(
						'Authorization' => 'Bearer ' . $token,
						'Content-Type'  => 'application/json',
					),
					'body'    => wp_json_encode(array('values' => array($insert))),
					'timeout' => 30,
				)
			);

			return !is_wp_error($append_response) && in_array(wp_remote_retrieve_response_code($append_response), array(200, 201), true);
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('add_row(): ' . $e->getMessage());
			return false;
		}
	}

	/**
	 * Header write, or upsert of a data row keyed on the Entry ID in column A.
	 *
	 * @param string $spreadsheet_id
	 * @param string $tab_name
	 * @param array  $data
	 * @param bool   $is_header
	 * @return bool
	 */
	public function add_row_to_sheet($spreadsheet_id, $tab_name, $data, $is_header = false)
	{
		if (!$data) {
			return false;
		}
		try {
			$token = $this->get_active_token();
			if (!$token) {
				return false;
			}

			foreach ($data as &$item) {
				$item = html_entity_decode((string) $item, ENT_QUOTES, 'UTF-8');
			}
			unset($item);

			if ($is_header) {
				$response = wp_remote_request(
					"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" .
						rawurlencode($tab_name . '!1:1') . '?valueInputOption=RAW',
					array(
						'method'  => 'PUT',
						'headers' => array(
							'Authorization' => 'Bearer ' . $token,
							'Content-Type'  => 'application/json',
						),
						'body' => wp_json_encode(array('values' => array(array_values($data)))),
					)
				);
				return !is_wp_error($response) && in_array(wp_remote_retrieve_response_code($response), array(200, 201), true);
			}

			$entry_id = isset($data[0]) ? $data[0] : null;
			if ($entry_id === null || $entry_id === '') {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file('add_row_to_sheet(): Entry ID missing in data.');
				return false;
			}

			// Find the existing row with this Entry ID in column A.
			$range_response = wp_remote_get(
				"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode($tab_name . '!A1:Z'),
				array('headers' => array('Authorization' => 'Bearer ' . $token), 'timeout' => 30)
			);
			$get_values = array();
			if (!is_wp_error($range_response) && (int) wp_remote_retrieve_response_code($range_response) === 200) {
				$body       = json_decode(wp_remote_retrieve_body($range_response), true);
				$get_values = isset($body['values']) ? $body['values'] : array();
			}

			$update_row = null;
			foreach ($get_values as $index => $row_values) {
				if (isset($row_values[0]) && (string) $row_values[0] === (string) $entry_id) {
					$update_row = $index + 1;
					break;
				}
			}

			if ($update_row) {
				$response = wp_remote_request(
					"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" .
						rawurlencode($tab_name . '!A' . $update_row) . '?valueInputOption=USER_ENTERED',
					array(
						'method'  => 'PUT',
						'headers' => array(
							'Authorization' => 'Bearer ' . $token,
							'Content-Type'  => 'application/json',
						),
						'body' => wp_json_encode(array('values' => array(array_values($data)))),
					)
				);
			} else {
				$response = wp_remote_post(
					"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" .
						rawurlencode($tab_name . '!A1:Z') . ':append?valueInputOption=USER_ENTERED&insertDataOption=INSERT_ROWS',
					array(
						'headers' => array(
							'Authorization' => 'Bearer ' . $token,
							'Content-Type'  => 'application/json',
						),
						'body' => wp_json_encode(array('values' => array(array_values($data)))),
					)
				);
			}

			return !is_wp_error($response) && in_array(wp_remote_retrieve_response_code($response), array(200, 201), true);
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ' Error: ' . $e->getMessage());
			return false;
		}
	}

	/**
	 * Read a tab's cell values as a 2D array (row 1 = headers). Returns an empty
	 * array on any failure or an empty sheet.
	 *
	 * @param string $spreadsheet_id
	 * @param string $tab_name
	 * @param string $range A1 notation range within the tab (default 'A1:Z').
	 * @return array
	 */
	public function get_sheet_values($spreadsheet_id, $tab_name, $range = 'A1:Z')
	{
		try {
			$token = $this->get_active_token();
			if (!$token) {
				return array();
			}

			$response = wp_remote_get(
				"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" .
					rawurlencode($tab_name . '!' . $range),
				array(
					'headers' => array('Authorization' => 'Bearer ' . $token),
					'timeout' => 30,
				)
			);

			if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
				return array();
			}

			$body = json_decode(wp_remote_retrieve_body($response), true);
			return (isset($body['values']) && is_array($body['values'])) ? $body['values'] : array();
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': ' . $e->getMessage());
			return array();
		}
	}

	/**
	 * Append several rows to a tab in a single request.
	 *
	 * @param string $spreadsheet_id
	 * @param string $tab_name
	 * @param array  $rows Array of rows; each row an array of cell values.
	 * @return bool True on success (or when there is nothing to append).
	 */
	public function append_rows($spreadsheet_id, $tab_name, array $rows)
	{
		if (empty($rows)) {
			return true;
		}

		try {
			$token = $this->get_active_token();
			if (!$token) {
				return false;
			}

			$values = array();
			foreach ($rows as $row) {
				$decoded = array();
				foreach ((array) $row as $cell) {
					$decoded[] = html_entity_decode((string) $cell, ENT_QUOTES, 'UTF-8');
				}
				$values[] = $decoded;
			}

			$response = wp_remote_post(
				"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" .
					rawurlencode($tab_name) . ':append?valueInputOption=USER_ENTERED&insertDataOption=INSERT_ROWS',
				array(
					'headers' => array(
						'Authorization' => 'Bearer ' . $token,
						'Content-Type'  => 'application/json',
					),
					'body'    => wp_json_encode(array('values' => $values)),
					'timeout' => 30,
				)
			);

			if (is_wp_error($response)) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': ' . $response->get_error_message());
				return false;
			}
			if (!in_array(wp_remote_retrieve_response_code($response), array(200, 201), true)) {
				Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': Google API HTTP ' . wp_remote_retrieve_response_code($response) . ' - ' . wp_remote_retrieve_body($response));
				return false;
			}
			return true;
		} catch (Exception $e) {
			Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file(__METHOD__ . ': ' . $e->getMessage());
			return false;
		}
	}

	/**
	 * Replace the row whose column A matches $row_data[0].
	 *
	 * @param string $spreadsheet_id
	 * @param string $tab_name
	 * @param array  $row_data
	 * @throws Exception When the entry id is not found.
	 * @return void
	 */
	public function update_row_by_entry_id($spreadsheet_id, $tab_name, $row_data)
	{
		$token = $this->get_active_token();
		if (!$token) {
			throw new Exception('Google Sheets authentication failed.');
		}

		$entry_id = isset($row_data[0]) ? $row_data[0] : null;

		$range_response = wp_remote_get(
			"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" . rawurlencode($tab_name . '!A:Z'),
			array('headers' => array('Authorization' => 'Bearer ' . $token), 'timeout' => 30)
		);
		$values = array();
		if (!is_wp_error($range_response) && (int) wp_remote_retrieve_response_code($range_response) === 200) {
			$body   = json_decode(wp_remote_retrieve_body($range_response), true);
			$values = isset($body['values']) ? $body['values'] : array();
		}

		$row_index = null;
		foreach ($values as $index => $row) {
			if (isset($row[0]) && (string) $row[0] === (string) $entry_id) {
				$row_index = $index + 1;
				break;
			}
		}

		if ($row_index === null) {
			throw new Exception(esc_html(sprintf('Entry ID %s not found in the sheet.', (string) $entry_id)));
		}

		wp_remote_request(
			"https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheet_id}/values/" .
				rawurlencode($tab_name . '!A' . $row_index) . '?valueInputOption=RAW',
			array(
				'method'  => 'PUT',
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body' => wp_json_encode(array('values' => array(array_values($row_data)))),
			)
		);

		Gscfrmdform_Connector_Free_Utility::frmgsc_debug_log_file("Entry ID {$entry_id} updated in Google Sheet {$tab_name}.");
	}
}
