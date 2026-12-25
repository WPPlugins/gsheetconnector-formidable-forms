<?php
/*
 * Google Sheet configuration and settings page
 * @since 1.0
 */
if (!defined('ABSPATH')) {
    exit();
}
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only settings screen, no state-changing actions.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$active_tab = isset($_GET['tab']) ? sanitize_text_field(wp_unslash($_GET['tab'])) : 'integration';
$sub_tab    = isset($_GET['sub_tab']) ? sanitize_text_field(wp_unslash($_GET['sub_tab'])) : 'general_settings';

switch ($active_tab) {
    case 'settings':
        echo '</div><div class="gsc-settings-tabs d-flex gap-15 pl-15 pr-15">';
        $sub_tabs = array(
            'general_settings' => esc_html__('General Settings', 'gsheetconnector-formidable-forms'),
            'role_settings'    => esc_html__('Role Permissions', 'gsheetconnector-formidable-forms'),
            'beta_version'     => esc_html__('Version Control', 'gsheetconnector-formidable-forms'),
            'webhook'          => esc_html__('Webhooks', 'gsheetconnector-formidable-forms'),
        );
        foreach ($sub_tabs as $sub => $label) {
            $class = ($sub === $sub_tab) ? 'gsc-tab active' : 'gsc-tab';
            echo '<a class="' . esc_attr($class) . '" href="' . esc_url(
                admin_url('admin.php?page=formidable-form-google-sheet-config&tab=settings&sub_tab=' . urlencode($sub))
            ) . '">' . esc_html($label) . '</a>';
        }
        echo '</div><div class="wrap-gsc">';
        switch ($sub_tab) {
            case 'role_settings':
                include GSCFRMDFORM_VERSION_PATH . 'includes/pages/formidable-role-settings.php';
                break;
            case 'beta_version':
                include GSCFRMDFORM_VERSION_PATH . 'includes/pages/formidable-beta-version.php';
                break;
            case 'webhook':
                echo '<div class="wrap w-100 m-0"><div class="inner-wrap w-100 bg-white p-40">';
                include GSCFRMDFORM_VERSION_PATH . (absint(isset($_GET['webhook_id']) ? wp_unslash($_GET['webhook_id']) : 0)
                    ? 'includes/pages/gsfrmd-edit-webhook.php'
                    : 'includes/pages/gsfrmd-webhook.php');
                echo '</div></div>';
                break;
            case 'general_settings':
            default:
                include GSCFRMDFORM_VERSION_PATH . 'includes/pages/formidable-general-settings.php';
                break;
        }
        break;
}
?>
<!--Start Support ticket-->
<div class="gsc-support-card mt-30 welcome-wrapper ml-15">
    <div class="gsc-support-left">
        <div class="gsc-support-icon d-flex justify-center align-center">
            <svg width="28" height="28" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M19.8335 14V3.50004C19.8335 3.19062 19.7106 2.89388 19.4918 2.67508C19.273 2.45629 18.9762 2.33337 18.6668 2.33337H3.50016C3.19074 2.33337 2.894 2.45629 2.6752 2.67508C2.45641 2.89388 2.3335 3.19062 2.3335 3.50004V19.8334L7.00016 15.1667H18.6668C18.9762 15.1667 19.273 15.0438 19.4918 14.825C19.7106 14.6062 19.8335 14.3095 19.8335 14ZM24.5002 7.00004H22.1668V17.5H7.00016V19.8334C7.00016 20.1428 7.12308 20.4395 7.34187 20.6583C7.56066 20.8771 7.85741 21 8.16683 21H21.0002L25.6668 25.6667V8.16671C25.6668 7.85729 25.5439 7.56054 25.3251 7.34175C25.1063 7.12296 24.8096 7.00004 24.5002 7.00004Z" fill="#141B38"></path>
            </svg>
        </div>
        <div class="gsc-content">
            <div class="support-headings"><?php echo esc_html__('Need more support? We\'re here to help.', 'gsheetconnector-formidable-forms'); ?></div>
            <a href="https://wordpress.org/support/plugin/gsheetconnector-formidable-forms/" target="_blank" class="btn btn-primary mt-10 link-hover-white">
                <?php echo esc_html__('Submit a Support Ticket', 'gsheetconnector-formidable-forms'); ?>
                <svg width="10" height="10" viewBox="0 0 6 8" fill="#fff" xmlns="http://www.w3.org/2000/svg">
                    <path d="M1.66681 0L0.726807 0.94L3.78014 4L0.726807 7.06L1.66681 8L5.66681 4L1.66681 0Z"></path>
                </svg>
            </a>
        </div>
    </div>
    <div class="gsc-support-right">
        <div class="gsc-avatars justify-center">
            <img src="<?php echo esc_url(GSCFRMDFORM_VERSION_URL . 'assets/img/avatar-2.jfif'); ?>" alt="">
            <img src="<?php echo esc_url(GSCFRMDFORM_VERSION_URL . 'assets/img/avatar-3.png'); ?>" alt="">
            <img src="<?php echo esc_url(GSCFRMDFORM_VERSION_URL . 'assets/img/avatar-5.jfif'); ?>" alt="">
            <img src="<?php echo esc_url(GSCFRMDFORM_VERSION_URL . 'assets/img/avatar-4.png'); ?>" alt="">
            <img src="<?php echo esc_url(GSCFRMDFORM_VERSION_URL . 'assets/img/avatar.jpeg'); ?>" alt="">
        </div>
        <p class="text-center"><?php echo esc_html__('Our fast and friendly support team is always happy to help!', 'gsheetconnector-formidable-forms'); ?></p>
    </div>
</div>
<!--End Support ticket-->
<?php
// phpcs:enable WordPress.Security.NonceVerification.Recommended
