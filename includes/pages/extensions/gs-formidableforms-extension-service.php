<?php
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only settings/info page, no state-changing actions
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Extension class for GSheetConnector for Formidable Forms - install / activate /
 * deactivate the sibling GSheetConnector add-ons from the Extensions tab.
 *
 * @since 1.1.2
 */
class FormidableForms_Extensions
{
    /**
     *  Set things up.
     *
     *  @since 1.1.2
     */
    public function __construct()
    {
        add_action('wp_ajax_formidable_form_install_plugin', array($this, 'formidable_form_install_plugin'));
        add_action('wp_ajax_formidable_form_activate_plugin', array($this, 'formidable_form_activate_plugin'));
        add_action('wp_ajax_formidable_form_deactivate_plugin', array($this, 'formidable_form_deactivate_plugin'));
    }

    /**
     * Shared guard for the plugin install / activate / deactivate AJAX
     * endpoints: verify the page nonce and the required capability, or bail.
     *
     * @param string $capability Capability the current user must hold.
     * @return void
     */
    private function gsfrm_verify_request($capability)
    {
        if (!check_ajax_referer('gsfrm_extensions_nonce', 'security', false)) {
            wp_send_json_error(array('message' => 'Security check failed. Please reload the page and try again.'), 403);
        }

        if (!current_user_can($capability)) {
            wp_send_json_error(array('message' => 'You do not have permission to perform this action.'), 403);
        }
    }

    public function formidable_form_deactivate_plugin()
    {
        $this->gsfrm_verify_request('activate_plugins');

        include_once ABSPATH . 'wp-admin/includes/plugin.php';

        if (!isset($_POST['plugin_slug'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            wp_send_json_error('Plugin slug is missing.');
        }

        $plugin_slug = sanitize_text_field(wp_unslash($_POST['plugin_slug'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing

        // Must be a real "<dir>/<file>.php" plugin basename - never a traversal path.
        if (empty($plugin_slug) || false !== strpos($plugin_slug, '..') || !array_key_exists($plugin_slug, get_plugins())) {
            wp_send_json_error('Invalid plugin.');
        }

        deactivate_plugins($plugin_slug);

        if (is_plugin_active($plugin_slug)) {
            wp_send_json_error('Failed to deactivate plugin.');
        }

        wp_send_json_success('Plugin deactivated successfully.');
    }

    public function formidable_form_install_plugin()
    {
        $this->gsfrm_verify_request('install_plugins');

        if (!isset($_POST['plugin_slug'], $_POST['download_url'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
            wp_send_json_error(['message' => 'Missing required parameters.']);
        }

        $plugin_slug  = sanitize_text_field(wp_unslash($_POST['plugin_slug'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $download_url = esc_url_raw(wp_unslash($_POST['download_url'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing

        if (empty($plugin_slug) || empty($download_url)) {
            wp_send_json_error(['message' => 'Invalid plugin data.']);
        }
        $download_host = wp_parse_url($download_url, PHP_URL_HOST);
        if (!in_array(strtolower((string) $download_host), array('downloads.wordpress.org', 'wordpress.org'), true)) {
            wp_send_json_error(['message' => 'Downloads are only permitted from wordpress.org.']);
        }

        include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        include_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        include_once ABSPATH . 'wp-admin/includes/file.php';
        include_once ABSPATH . 'wp-admin/includes/update.php';

        $upgrader = new Plugin_Upgrader(new WP_Ajax_Upgrader_Skin());

        // Get the list of installed plugins
        $installed_plugins = get_plugins();
        $plugin_path = '';

        // Find the correct plugin file path
        foreach ($installed_plugins as $path => $details) {
            if (strpos($path, $plugin_slug . '/') === 0) {
                $plugin_path = $path;
                break;
            }
        }
        // Check if the plugin is already installed
        if ($plugin_path) {
            // Plugin is installed, check for updates
            $update_plugins = get_site_transient('update_plugins');

            if (isset($update_plugins->response[$plugin_path])) {
                // Upgrade the plugin
                $result = $upgrader->upgrade($plugin_path);

                if (is_wp_error($result)) {
                    wp_send_json_error(['message' => 'Upgrade failed: ' . $result->get_error_message()]);
                }

                wp_send_json_success(['message' => 'Plugin upgraded successfully.']);
            } else {
                wp_send_json_error(['message' => 'No updates available for this plugin.']);
            }
        } else {
            // Plugin is NOT installed, install it
            $result = $upgrader->install($download_url);

            if (is_wp_error($result)) {
                wp_send_json_error(['message' => 'Installation failed: ' . $result->get_error_message()]);
            }

            wp_send_json_success();
        }
    }

    public function formidable_form_activate_plugin()
    {
        $this->gsfrm_verify_request('activate_plugins');

        if (!isset($_POST['plugin_slug'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
            wp_send_json_error(['message' => 'Missing plugin slug.']);
        }

        $plugin_slug = sanitize_text_field(wp_unslash($_POST['plugin_slug'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing

        include_once ABSPATH . 'wp-admin/includes/plugin.php';

        $activated = activate_plugin($plugin_slug);

        if (is_wp_error($activated)) {
            wp_send_json_error(['message' => $activated->get_error_message()]);
        }

        wp_send_json_success();
    }
}
new FormidableForms_Extensions();
// phpcs:enable WordPress.Security.NonceVerification.Recommended
