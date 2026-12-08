<?php

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Encrypts the stored Google credentials used by the Existing Method
 * ("Existing Client/Secret - Auto Google API Configuration").
 *
 * Same scheme as the CF7 Pro connector (Gs_Connector_Credential_Crypto):
 * AES-256-GCM, key = sha256(wp_salt('auth')), stored value =
 * PREFIX . base64( iv(12) . tag(16) . ciphertext ).
 *
 * @since 2.1.2
 */
class Gscfrmdform_Credential_Crypto // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound
{
    const PREFIX = 'gsfrmdenc:v1:';

    /**
     * Encrypts a value. Empty / non-string values, already-encrypted values and
     * servers without OpenSSL are returned unchanged (never double-encrypts).
     *
     * @param string $value Raw credential.
     * @return string
     */
    public static function encrypt($value)
    {
        if (! is_string($value) || '' === $value || self::is_encrypted($value)) {
            return $value;
        }

        if (! self::is_available()) {
            return $value;
        }

        $key = hash('sha256', wp_salt('auth'), true);
        $iv  = openssl_random_pseudo_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt($value, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

        if (false === $ciphertext || 16 !== strlen($tag)) {
            return $value;
        }

        return self::PREFIX . base64_encode($iv . $tag . $ciphertext);
    }

    /**
     * Decrypts a value produced by encrypt(). Plaintext saved by older versions
     * is returned unchanged; a malformed / undecryptable value returns '' (it is
     * never treated as a usable credential, and callers never write it back).
     *
     * @param mixed $value Stored option value.
     * @return mixed
     */
    public static function decrypt($value)
    {
        if (! is_string($value) || '' === $value) {
            return $value;
        }

        if (0 !== strpos($value, self::PREFIX)) {
            return $value;
        }

        if (! function_exists('openssl_decrypt')) {
            return '';
        }

        $decoded = base64_decode(substr($value, strlen(self::PREFIX)), true);

        if (false === $decoded || strlen($decoded) < 28) {
            return '';
        }

        $key        = hash('sha256', wp_salt('auth'), true);
        $iv         = substr($decoded, 0, 12);
        $tag        = substr($decoded, 12, 16);
        $ciphertext = substr($decoded, 28);

        $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

        return false === $plain ? '' : $plain;
    }

    /**
     * @param mixed $value Stored option value.
     * @return bool True when the value uses the encrypted wrapper.
     */
    public static function is_encrypted($value)
    {
        return is_string($value) && 0 === strpos($value, self::PREFIX);
    }

    /**
     * @return bool True when OpenSSL can encrypt on this server.
     */
    public static function is_available()
    {
        return function_exists('openssl_encrypt')
            && function_exists('openssl_decrypt')
            && function_exists('openssl_random_pseudo_bytes')
            && function_exists('openssl_get_cipher_methods')
            && in_array('aes-256-gcm', openssl_get_cipher_methods(), true);
    }

    /**
     * Encrypts every non-empty string value of a credential set (api creds).
     *
     * @param mixed $creds Credential array.
     * @return mixed
     */
    public static function encrypt_array($creds)
    {
        if (! is_array($creds)) {
            return $creds;
        }
        foreach ($creds as $k => $v) {
            if (is_string($v) && '' !== $v) {
                $creds[$k] = self::encrypt($v);
            }
        }
        return $creds;
    }

    /**
     * Decrypts every string value of a credential set (plaintext passes through).
     *
     * @param mixed $creds Credential array.
     * @return mixed
     */
    public static function decrypt_array($creds)
    {
        if (! is_array($creds)) {
            return $creds;
        }
        foreach ($creds as $k => $v) {
            if (is_string($v) && '' !== $v) {
                $creds[$k] = self::decrypt($v);
            }
        }
        return $creds;
    }

    /**
     * One-time upgrade: encrypt the Existing Method token, authorization code and
     * shared API credentials saved as plaintext by older versions.
     *
     * Idempotent and non-destructive: empty / already-encrypted values are
     * skipped, a value is only overwritten when the ciphertext round-trips to the
     * exact original, and nothing is deleted or blanked. Verify state, token
     * contents and the connected email are untouched, so users stay connected.
     * Reads stay safe before/after because decrypt() passes plaintext through.
     *
     * @return void
     */
    public static function maybe_migrate_credentials_encryption()
    {
        if (get_option('gscfrmd_credentials_encrypted_v1')) {
            return;
        }

        // Without OpenSSL encrypt() is a no-op; retry on a later load.
        if (! self::is_available()) {
            return;
        }

        $complete = true;

        foreach (array('frmgsc_gs_token', 'frmgsc_gs_access_code') as $option_name) {
            $value = get_option($option_name);

            if (empty($value) || ! is_string($value) || self::is_encrypted($value)) {
                continue;
            }

            $encrypted = self::encrypt($value);

            if ($encrypted !== $value && self::decrypt($encrypted) === $value) {
                update_option($option_name, $encrypted);
            } else {
                $complete = false;
            }
        }

        $creds = is_multisite() ? get_site_option('formidablegsc_api_creds') : get_option('formidablegsc_api_creds');

        if (is_array($creds)) {
            $changed = false;

            foreach ($creds as $k => $v) {
                if (! is_string($v) || '' === $v || self::is_encrypted($v)) {
                    continue;
                }
                $encrypted = self::encrypt($v);
                if ($encrypted !== $v && self::decrypt($encrypted) === $v) {
                    $creds[$k] = $encrypted;
                    $changed   = true;
                } else {
                    $complete = false;
                }
            }

            if ($changed) {
                if (is_multisite()) {
                    update_site_option('formidablegsc_api_creds', $creds);
                } else {
                    update_option('formidablegsc_api_creds', $creds);
                }
            }
        }

        if ($complete) {
            update_option('gscfrmd_credentials_encrypted_v1', 1);
        }
    }

    /**
     * Whether the stored (encrypted or legacy plaintext) token holds a usable
     * Google token (access_token or refresh_token).
     *
     * @return bool
     */
    public static function has_live_token()
    {
        $value = self::decrypt(get_option('frmgsc_gs_token'));

        if (empty($value) || ! is_string($value)) {
            return false;
        }

        $data = json_decode($value, true);

        return is_array($data) && (! empty($data['access_token']) || ! empty($data['refresh_token']));
    }

    /**
     * Admin notice on the plugin page when OpenSSL is missing (plugin keeps working).
     *
     * @return void
     */
    public static function maybe_show_admin_notice()
    {
        if (self::is_available()) {
            return;
        }
        if (! is_admin() || ! current_user_can('manage_options')) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only page check.
        if (! isset($_GET['page']) || 'formidable-form-google-sheet-config' !== sanitize_text_field(wp_unslash($_GET['page']))) {
            return;
        }

        echo '<div class="notice notice-error"><p>' . esc_html__(
            'GSheetConnector for Formidable Forms: your saved Google credentials are currently stored without encryption because the PHP OpenSSL extension (AES-256-GCM) is not available on this server. The plugin keeps working, but please ask your host to enable OpenSSL.',
            'gsheetconnector-formidable-forms'
        ) . '</p></div>';
    }
}
add_action('admin_notices', array('Gscfrmdform_Credential_Crypto', 'maybe_show_admin_notice'));
