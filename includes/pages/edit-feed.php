<?php

/**
 * All field names,element ids and the native form-post save stay exactly as the existing
 * Formidable save handler expects, so only the markup and styling change here.
 *
 * @since 2.0.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit();
}
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$authenticated  = get_option('frmgsc_gs_token');
$formidable_per = get_option('gscfrmdform_verify');
$selected_method   = esc_html__('Use Existing Client/Secret Key (Auto Google API Configuration)', 'gsheetconnector-formidable-forms');
$integration_url   = admin_url('admin.php?page=formidable-form-google-sheet-config&tab=integration');
$show_setting   = (!empty($authenticated) && 'valid' === $formidable_per) ? 1 : 0;

?>

<?php if ($show_setting !== 1) : ?>
    <div class="gsc-setup-alert">
        <div class="gsc-alert-icon">
            <svg width="30px" height="30px" viewBox="-0.5 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M18.2202 21.25H5.78015C5.14217 21.2775 4.50834 21.1347 3.94373 20.8364C3.37911 20.5381 2.90402 20.095 2.56714 19.5526C2.23026 19.0101 2.04372 18.3877 2.02667 17.7494C2.00963 17.111 2.1627 16.4797 2.47015 15.92L8.69013 5.10999C9.03495 4.54078 9.52077 4.07013 10.1006 3.74347C10.6804 3.41681 11.3346 3.24518 12.0001 3.24518C12.6656 3.24518 13.3199 3.41681 13.8997 3.74347C14.4795 4.07013 14.9654 4.54078 15.3102 5.10999L21.5302 15.92C21.8376 16.4797 21.9907 17.111 21.9736 17.7494C21.9566 18.3877 21.7701 19.0101 21.4332 19.5526C21.0963 20.095 20.6211 20.5381 20.0565 20.8364C19.4919 21.1347 18.8581 21.2775 18.2202 21.25V21.25Z" stroke="#9a3412" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M10.8809 17.15C10.8809 17.0021 10.9102 16.8556 10.9671 16.7191C11.024 16.5825 11.1074 16.4586 11.2125 16.3545C11.3175 16.2504 11.4422 16.1681 11.5792 16.1124C11.7163 16.0567 11.8629 16.0287 12.0109 16.03C12.2291 16.034 12.4413 16.1021 12.621 16.226C12.8006 16.3499 12.9398 16.5241 13.0211 16.7266C13.1023 16.9292 13.122 17.1512 13.0778 17.3649C13.0335 17.5786 12.9272 17.7745 12.7722 17.9282C12.6172 18.0818 12.4203 18.1863 12.2062 18.2287C11.9921 18.2711 11.7703 18.2494 11.5685 18.1663C11.3666 18.0833 11.1938 17.9426 11.0715 17.7618C10.9492 17.5811 10.8829 17.3683 10.8809 17.15ZM11.2409 14.42L11.1009 9.20001C11.0876 9.07453 11.1008 8.94766 11.1398 8.82764C11.1787 8.70761 11.2424 8.5971 11.3268 8.5033C11.4112 8.40949 11.5144 8.33449 11.6296 8.28314C11.7449 8.2318 11.8697 8.20526 11.9959 8.20526C12.1221 8.20526 12.2469 8.2318 12.3621 8.28314C12.4774 8.33449 12.5805 8.40949 12.6649 8.5033C12.7493 8.5971 12.8131 8.70761 12.852 8.82764C12.8909 8.94766 12.9042 9.07453 12.8909 9.20001L12.7609 14.42C12.7609 14.6215 12.6808 14.8149 12.5383 14.9574C12.3957 15.0999 12.2024 15.18 12.0009 15.18C11.7993 15.18 11.606 15.0999 11.4635 14.9574C11.321 14.8149 11.2409 14.6215 11.2409 14.42Z" fill="#9a3412" />
            </svg>
        </div>
        <div class="gsc-alert-content">
            <div class="feed-alert-header"><?php esc_html_e('Google Sheets Setup Required', 'gsheetconnector-formidable-forms'); ?></div>
            <p><?php esc_html_e('Your selected method is:', 'gsheetconnector-formidable-forms'); ?> <strong><?php echo esc_html($selected_method); ?></strong></p>
            <p><?php esc_html_e('To start sending form entries to Google Sheets, connect your Google account first.', 'gsheetconnector-formidable-forms'); ?></p>
            <ul>
                <li><?php echo esc_html('✔ ' . __('Click the Sign in with Google button', 'gsheetconnector-formidable-forms')); ?></li>
                <li><?php echo esc_html('✔ ' . __('Log in using your Google account', 'gsheetconnector-formidable-forms')); ?></li>
                <li><?php echo esc_html('✔ ' . __('Select the Google account where your Sheets are stored', 'gsheetconnector-formidable-forms')); ?></li>
                <li><?php echo esc_html('✔ ' . __('Grant access to Google Drive & Google Sheets', 'gsheetconnector-formidable-forms')); ?></li>
                <li><?php echo esc_html('✔ ' . __('Save the authentication code if prompted', 'gsheetconnector-formidable-forms')); ?></li>
            </ul>
            <a href="<?php echo esc_url($integration_url); ?>" class="gsc-alert-btn link-hover-white">
                <?php esc_html_e('Go to Integration Setup', 'gsheetconnector-formidable-forms'); ?>
            </a>
        </div>
    </div>
<?php endif; ?>

<?php if ($show_setting === 1) : ?>
    <?php
    $gsc_frmd_integration = new GSCFRMDFORM_Main();

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen dispatch.
    $feed_id = isset($_GET['feed_id']) ? absint(wp_unslash($_GET['feed_id'])) : 0;
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $form_id = isset($_GET['form_id']) ? absint(wp_unslash($_GET['form_id'])) : 0;

    global $wpdb;

    // Saved feed + manual sheet settings - custom tables ({prefix}gscfrmd_form_feeds / _gs_settings).
    $gsfrm_feed_db = class_exists('GSFRMD_Feed_DB') ? GSFRMD_Feed_DB::gsfrm_instance() : null;
    $feed_data     = $gsfrm_feed_db ? $gsfrm_feed_db->get_config($feed_id) : array();
    $feed_row      = $gsfrm_feed_db ? $gsfrm_feed_db->get_feed($feed_id) : null;
    $feed_name     = $feed_row ? $feed_row->feed_name : '';
    if (!$form_id && $feed_row) {
        $form_id = (int) $feed_row->form_id;
    }

    $sheet_name = isset($feed_data['sheet-name']) ? esc_attr($feed_data['sheet-name']) : '';
    $sheet_id   = isset($feed_data['sheet-id']) ? esc_attr($feed_data['sheet-id']) : '';
    $tab_name   = isset($feed_data['sheet-tab-name']) ? esc_attr($feed_data['sheet-tab-name']) : '';
    $tab_id     = isset($feed_data['tab-id']) ? esc_attr($feed_data['tab-id']) : '';

    $form_name = $wpdb->get_var($wpdb->prepare("SELECT name FROM {$wpdb->prefix}frm_forms WHERE id = %d", $form_id));

    // Feed creation timestamp (stored in UTC), shown in the site's timezone with the zone label.
    $feed_timestamp = '';
    if ($feed_row && !empty($feed_row->created_at) && '0000-00-00 00:00:00' !== $feed_row->created_at) {
        if (class_exists('gscfrmdform_error_logs')) {
            $feed_timestamp = gscfrmdform_error_logs::gscfrmdform_format_log_date($feed_row->created_at, true);
        } else {
            $feed_timestamp = get_date_from_gmt($feed_row->created_at, get_option('date_format') . ' ' . get_option('time_format'));
        }
    }

    $gscfrmdform_verify   = get_option('gscfrmdform_verify');
    $gscfrmdform_token    = get_option('frmgsc_gs_token');
    $connected_email      = esc_html__('Not Connected', 'gsheetconnector-formidable-forms');
    if (!empty($gscfrmdform_token) && 'valid' === $gscfrmdform_verify && class_exists('GSCFRMDFORM_Lib')) {
        try {
            $gscfrmdform_lib_frm = new GSCFRMDFORM_Lib();
            $gscfrmdform_email   = $gscfrmdform_lib_frm->gsheet_print_google_account_email();
            if (!empty($gscfrmdform_email)) {
                $connected_email = esc_html($gscfrmdform_email);
            }
        } catch (Exception $gscfrmdform_e) {
            $connected_email = esc_html__('Not Connected', 'gsheetconnector-formidable-forms');
        }
    }

    // Formidable fields + special mail tags for the field list.
    $formidable_fields = $wpdb->get_results($wpdb->prepare("SELECT id, name FROM {$wpdb->prefix}frm_fields WHERE form_id = %d", $form_id), OBJECT);
    $field_labels = array('Entry ID' => 'Entry ID');
    if (!empty($formidable_fields)) {
        foreach ($formidable_fields as $field) {
            $field_labels[$field->name] = $field->name;
        }
    }
    $default_mail_tags = array(
        'Entry Date' => 'Entry Date',
        'Post ID'    => 'Post ID',
        'User Name'  => 'User Name',
        'User IP'    => 'User IP',
        'User Agent' => 'User Agent',
        'User ID'    => 'User ID',
        'Referrer'   => 'Referrer',
    );
    $merged_fields   = array_merge($field_labels, $default_mail_tags);
    $special_tags    = array('Entry ID', 'Entry Date', 'Post ID', 'User Name', 'User IP', 'User Agent', 'User ID', 'Referrer');
    $feeds_list_url  = admin_url('admin.php?page=formidable-form-google-sheet-config&tab=form_feed_settings');
    $pro_url         = 'https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro';
    ?>
    <div class="gsfrm-edit-feed">

        <div class="gscfrmd-bread-crumb">
            <a href="<?php echo esc_url($feeds_list_url); ?>" class="back-btn btn btn-primary text-decoration-none d-inline-flex align-center gap-10">
                <svg class="back-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M15 18L9 12L15 6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span><?php esc_html_e('Back to Feeds List', 'gsheetconnector-formidable-forms'); ?></span>
            </a>
        </div>

        <?php if (!empty($gscfrmdform_verify) && 'valid' === $gscfrmdform_verify) : ?>
            <div class="gsc-google-auth-card mt-30 mb-30">
                <div class="heading mt-0 mb-30">
                    <?php esc_html_e('Google Account Connection', 'gsheetconnector-formidable-forms'); ?>
                    <span class="badge"><?php esc_html_e('Existing Client / Secret Key (Auto Setup)', 'gsheetconnector-formidable-forms'); ?></span>
                </div>
                <div class="d-flex flex-wrap gap-20 justify-between align-center">
                    <div class="gsc-google-auth-left d-flex flex-wrap align-center gap-15">
                        <div class="gsc-google-icon">G</div>
                        <div class="connected-account">
                            <div class="gsc-connected-left d-flex">
                                <span class="gsc-connected-label"><?php esc_html_e('Connected Email Account', 'gsheetconnector-formidable-forms'); ?></span>
                                <span class="gsc-connected-email"><?php echo esc_html($connected_email); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="gsc-google-auth-right">
                        <div class="gsc-connected-pill"><span class="dot"></span><?php esc_html_e('Connected', 'gsheetconnector-formidable-forms'); ?></div>
                    </div>
                </div>
            </div>

            <div class="feed-informtion-inner shadow-box mt-40 p-30">
                <div class="heading mt-0"><?php esc_html_e('Feed Details', 'gsheetconnector-formidable-forms'); ?></div>
                <p><?php esc_html_e('Displays the form and feed information used for Google Sheets synchronization.', 'gsheetconnector-formidable-forms'); ?></p>

                <div class="gsc-info-grid mt-20">
                    <div>
                        <div class="feed-info-heading mt-20"><?php esc_html_e('Form ID', 'gsheetconnector-formidable-forms'); ?></div>
                        <div class="feed-info-sub-head fw-700"><?php echo esc_html($form_id); ?></div>
                    </div>
                    <div>
                        <div class="feed-info-heading mt-20"><?php esc_html_e('Feed Name', 'gsheetconnector-formidable-forms'); ?></div>
                        <div class="feed-info-sub-head fw-700"><?php echo esc_html($feed_name); ?></div>
                    </div>
                    <div>
                        <div class="feed-info-heading mt-20"><?php esc_html_e('Form Name', 'gsheetconnector-formidable-forms'); ?></div>
                        <div class="feed-info-sub-head fw-700"><?php echo esc_html($form_name); ?></div>
                    </div>
                    <div>
                        <div class="feed-info-heading mt-20"><?php esc_html_e('Timestamp', 'gsheetconnector-formidable-forms'); ?></div>
                        <div class="feed-info-sub-head fw-700"><?php echo $feed_timestamp ? esc_html($feed_timestamp) : '&mdash;'; ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <form id="edit-feed-form" method="post" action="">
            <input type="hidden" id="feed-id" name="feed_id" value="<?php echo esc_attr($feed_id); ?>">
            <input type="hidden" id="form-id" name="form_id" value="<?php echo esc_attr($form_id); ?>">
            <input type="hidden" name="gs-ajax-nonce" id="gs-ajax-nonce" value="<?php echo esc_attr(wp_create_nonce('gs-ajax-nonce')); ?>" />

            <!-- ===== Manual Google Sheets Configuration ===== -->
            <div class="feed-informtion-inner manual-section shadow-box mt-40 p-30">
                <div class="heading mt-0"><?php esc_html_e('Manual Google Sheets Configuration', 'gsheetconnector-formidable-forms'); ?></div>
                <p><?php esc_html_e('Connect your Google Sheet by entering the required sheet information.', 'gsheetconnector-formidable-forms'); ?> </p>
                <div class="row mt-20">
                    <div class="col-6">
                        <div class="form-group field-row mr-10">
                            <label for="edit-sheet-name"><?php esc_html_e('Google Spreadsheet Name', 'gsheetconnector-formidable-forms'); ?>
                                <span class="tooltip"
                                    data-tooltip="<?php echo esc_html(__("Enter the exact name of your Google Spreadsheet (as shown in Google Sheets).", 'gsheetconnector-formidable-forms')); ?>"
                                    data-tooltip-pos="right" data-tooltip-length="medium">
                                    <i class="fa-solid fa-circle-question help-icon"></i>
                                </span>
                            </label>
                            <input type="text" class="form-control mt-5" id="edit-sheet-name" name="formidable-gs[sheet-name-custom]" value="<?php echo esc_attr($sheet_name); ?>">
                            <div class="input-msg d-none"><?php esc_html_e('Please fill out this field', 'gsheetconnector-formidable-forms'); ?></div>
                        </div>
                    </div>
                    <div class="col-6 res-top-20">
                        <div class="form-group field-row mr-10">
                            <label for="edit-sheet-id"><?php esc_html_e('Google Spreadsheet ID', 'gsheetconnector-formidable-forms'); ?>
                                <span class="tooltip" data-tooltip="<?php echo esc_attr__('Paste the Spreadsheet ID from your Google Sheet URL: ', 'gsheetconnector-formidable-forms'); ?><?php echo "https://docs.google.com/spreadsheets/d/SPREADSHEET_ID/edit"; ?>" data-tooltip-pos="right" data-tooltip-length="medium">
                                    <i class="fa-solid fa-circle-question help-icon"></i>
                                </span>
                            </label>
                            <input type="text" class="form-control mt-5" id="edit-sheet-id" name="formidable-gs[sheet-id-custom]" value="<?php echo esc_attr($sheet_id); ?>">
                            <div class="input-msg d-none"><?php esc_html_e('Please fill out this field', 'gsheetconnector-formidable-forms'); ?></div>
                        </div>
                    </div>
                    <div class="col-6 mt-20">
                        <div class="form-group field-row mr-10">
                            <label for="edit-tab-name"><?php esc_html_e('Google Spreadsheet Tab Name', 'gsheetconnector-formidable-forms'); ?>
                                <span class="tooltip" data-tooltip="<?php echo esc_attr__('Enter the exact sheet tab name (e.g., Sheet1) from the bottom of your Google Spreadsheet.', 'gsheetconnector-formidable-forms'); ?>" data-tooltip-pos="right" data-tooltip-length="medium">
                                    <i class="fa-solid fa-circle-question help-icon"></i>
                                </span>
                            </label>
                            <input type="text" class="form-control mt-5" id="edit-tab-name" name="formidable-gs[sheet-tab-name-custom]" value="<?php echo esc_attr($tab_name); ?>">
                            <div class="input-msg d-none"><?php esc_html_e('Please fill out this field', 'gsheetconnector-formidable-forms'); ?></div>
                        </div>
                    </div>
                    <div class="col-6 mt-20">
                        <div class="form-group field-row mr-10">
                            <label for="edit-tab-id"><?php esc_html_e('Google Spreadsheet Tab ID', 'gsheetconnector-formidable-forms'); ?>
                                <span class="tooltip" data-tooltip="<?php echo esc_attr__('Get the Tab ID from your sheet URL after gid=.', 'gsheetconnector-formidable-forms'); ?>" data-tooltip-pos="right" data-tooltip-length="medium">
                                    <i class="fa-solid fa-circle-question help-icon"></i>
                                </span>
                            </label>
                            <input type="text" class="form-control mt-5" id="edit-tab-id" name="formidable-gs[tab-id-custom]" value="<?php echo esc_attr($tab_id); ?>">
                            <div class="input-msg d-none"><?php esc_html_e('Please fill out this field', 'gsheetconnector-formidable-forms'); ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 d-flex">

                    <?php if ('' !== $sheet_id && '' !== $tab_id) : ?>
                        <div class="sheet-url field-row mt-20" id="sheet-url">
                            <div class="d-flex align-center gap-10">
                                <a class="sheet-url-formidable common-sheet-url text-decoration-none ml-ten-btn mr-10" href="<?php echo esc_url('https://docs.google.com/spreadsheets/d/' . rawurlencode($sheet_id) . '/edit#gid=' . rawurlencode($tab_id)); ?>" target="_blank" hover-tooltip="<?php esc_attr_e('View Spreadsheet', 'gsheetconnector-formidable-forms'); ?>">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M12 5C6.5 5 2 12 2 12C2 12 6.5 19 12 19C17.5 19 22 12 22 12C22 12 17.5 5 12 5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                        <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"></circle>
                                    </svg>
                                </a>
                            </div>
                        </div>
                        <span class="sheet-url-formidable common-download-url text-dark fw-700 download-spreadsheet mr-10 mt-20" hover-tooltip="<?php esc_attr_e('Spreadsheet Download (PRO)', 'gsheetconnector-formidable-forms'); ?>">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 4V15" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                                <path d="M7 10L12 15L17 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                <path d="M5 20H19" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                            </svg>
                        </span>
                    <?php endif; ?>

                    <div class="field-row mt-20">
                        <input type="submit" name="execute-edit-feed-formidable" id="execute-save" class="btn btn-primary" value="<?php echo esc_attr__('Save Settings', 'gsheetconnector-formidable-forms'); ?>">
                    </div>
                </div>
            </div>

            <div class="gsc-pro-promo">

                <div class="gsc-pro-header">
                    <div class="gsc-pro-icon">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#28a745" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 19c-1 1-2 1-3 1 0-1 0-2 1-3l4-4"></path>
                            <path d="M14 3l7 7"></path>
                            <path d="M9 18l-4 4"></path>
                            <path d="M15 3c2 0 6 4 6 6-2 2-6 6-8 8l-6-6c2-2 6-8 8-8z"></path>
                            <circle cx="15" cy="9" r="1.5"></circle>
                        </svg>

                    </div>

                    <div>
                        <div class="unlock-header"><?php echo esc_html(__('Unlock Advanced Features with Form Feeds', 'gsheetconnector-formidable-forms')); ?></div>
                        <span class="gsc-pro-badge"><?php echo esc_html(__('FREE users get special upgrade pricing', 'gsheetconnector-formidable-forms')); ?></span>
                    </div>
                </div>

                <!-- Feature Tabs -->
                <div class="gsc-pro-tabs gsc-formidable-free-tabs pt-20 pb-20 pl-20 pr-20 ">
                    <div>
                        <div class="mb-20"><a href="#auto-googlesheet-configuration"><?php echo esc_html(__('Automatic Google Sheet Configuration', 'gsheetconnector-formidable-forms')); ?></a></div>
                        <div class="gsc-pro-grid">
                            <ul>
                                <li><?php esc_html_e('Auto fetch Google Sheets list', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Auto detect sheet tabs', 'gsheetconnector-formidable-forms'); ?> </li>
                                <li><?php esc_html_e('One-click configuration', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Real-time entry sync', 'gsheetconnector-formidable-forms'); ?></li>
                            </ul>
                        </div>
                    </div>

                    <div>
                        <div class="mb-20"><a href="#field-mapping"><?php echo esc_html(__('Select Fields to Sync & Conditional Logic', 'gsheetconnector-formidable-forms')); ?> </a>
                        </div>
                        <div class="gsc-pro-grid">
                            <ul>
                                <li><?php esc_html_e('Drag & drop field reordering', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Rename column headers', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Select specific fields to sync', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Apply rules based on form values', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Sync data only when conditions match', 'gsheetconnector-formidable-forms'); ?></li>
                            </ul>
                        </div>
                    </div>

                    <div>
                        <div class="mb-20"><a href="#header-settings-sheet-sorting"><?php echo esc_html(__('Header Settings & Sheet Sorting', 'gsheetconnector-formidable-forms')); ?></a></div>
                        <div class="gsc-pro-grid">
                            <ul>
                                <li><?php esc_html_e('Freeze header row', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Custom font styling', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Header & row color control', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Sort by any column', 'gsheetconnector-formidable-forms'); ?></li>
                            </ul>
                        </div>
                    </div>

                    <div>
                        <div class="mb-20"><a href="#google-sheet-data-sync-div"><?php echo esc_html(__('Google Sheets Data Sync & Cron Schedule', 'gsheetconnector-formidable-forms')); ?></a></div>
                        <div class="gsc-pro-grid">
                            <ul>
                                <li><?php esc_html_e('Bulk sync past entries', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Date range sync', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Automatic scheduled re-sync', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Recurring, weekly or one-time runs', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Set-and-forget background sync', 'gsheetconnector-formidable-forms'); ?></li>
                                <li><?php esc_html_e('Real-time entry updates', 'gsheetconnector-formidable-forms'); ?></li>
                            </ul>
                        </div>
                    </div>


                </div>

                <!-- CTA -->
                <div class="gsc-pro-footer text-center">
                    <a href="https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro"
                        target="_blank"
                        class="btn btn-primary text-decoration-none link-hover-white">
                        <?php echo esc_html(__('Upgrade to Unlock', 'gsheetconnector-formidable-forms')); ?>
                    </a>
                </div>

            </div>


            <div class="system-debug-logs" id="opener">
                <a href="https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro" class="pro-link"
                    target="_blank" style="text-decoration: none;"></a>

                <div class="auto-section shadow-box mt-40 p-30" id="auto-googlesheet-configuration" name="auto-googlesheet-configuration" style="display:block;">
                    <div class="gsc-fields">
                        <div class="sheet-details">
                            <div class="heading mt-0"> <?php echo esc_html(__('Automatic Google Sheets Configuration', 'gsheetconnector-formidable-forms')); ?>
                                <span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-formidable-forms'); ?></span>
                            </div>
                            <p><?php echo esc_html(__("Automatic configure your Google Sheets and start syncing form submissions in real time.", 'gsheetconnector-formidable-forms')); ?></P>
                            <div class="row">
                                <div class="col-4">
                                    <div class="mr-10">
                                        <label><?php echo esc_html(__('Google Spreadsheet Name', 'gsheetconnector-formidable-forms')); ?></label>
                                        <select name="gscf-ff[gsc-fluentform-sheet-id]" class="auto-select-display w-100 mt-5" id="gsc-fluentform-sheet-id">
                                            <option value="" disabled>
                                                <?php echo esc_html(__('Select', 'gsheetconnector-formidable-forms')); ?>
                                            </option>
                                            <option value="create_new" disabled>
                                                <?php echo esc_html(__('Create New', 'gsheetconnector-formidable-forms')); ?>
                                            </option>
                                        </select>
                                    </div>
                                </div>
                                <span class="error_msg" id="error_spread"></span>
                                <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                <i class="errorSelect errorSelectsheet"></i>
                                <div class="col-4">
                                    <label><?php echo esc_html(__('Google Spreadsheet Tab Name', 'gsheetconnector-formidable-forms')); ?></label>
                                    <select name="gscf-ff[gs-sheet-tab-name]" class="auto-select-display w-100 mt-5" id="gscfrmd-sheet-tab-name">
                                        <option value="" disabled>
                                            <?php echo esc_html(__('Select', 'gsheetconnector-formidable-forms')); ?>
                                        </option>

                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="gsc-sheet-actions flex-wrap gap-12 gsc-sheet-card-status">
                        <div>
                            <div class="heading mt-0 mb-0">
                                <?php echo esc_html__('Fetch Sheets', 'gsheetconnector-formidable-forms'); ?>
                            </div>

                            <p class="gscelementorform-sync-row mt-20">
                                <?php esc_html_e('Spreadsheet Name and URL not showing?', 'gsheetconnector-formidable-forms'); ?>
                                <a id="gscelementorform-sync" data-init="yes" class="sync-button">
                                    <?php esc_html_e('Click Here', 'gsheetconnector-formidable-forms'); ?>
                                </a>
                                <?php esc_html_e('to fetch sheets.', 'gsheetconnector-formidable-forms'); ?>
                                <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                            </p>
                        </div>
                    </div>
                </div>


                <!-- SELECT FIELDS TO SYNC -->
                <div class="form-fields-list gsfrmnp-list-set shadow-box mt-40 p-30" id="field-mapping">
                    <div class="heading mt-0"> <?php echo esc_html(__('Select Fields to Sync', 'gsheetconnector-formidable-forms')); ?>
                        <span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-formidable-forms'); ?></span>
                    </div>
                    <p><?php esc_html_e('Enable the fields you want to send to Google Sheets and rename columns if needed.', 'gsheetconnector-formidable-forms'); ?></p>

                    <?php
                    // Actual Formidable form fields for this form (from {prefix}frm_fields).
                    $sync_field_data = array();
                    if (!empty($formidable_fields)) {
                        foreach ($formidable_fields as $sync_field) {


                            if (!empty($sync_field->name)) {
                                $sync_field_data[$sync_field->name] = $sync_field->name;
                            }

                            // ADD START
                            // The objects in $formidable_fields are partial, so load the full field first
                            $full_field = (!empty($sync_field->id) && class_exists('FrmField')) ? FrmField::getOne($sync_field->id) : null;
                            if (!$full_field) {
                                continue;
                            }

                            $opts = maybe_unserialize($full_field->field_options ?? array());
                            $is_repeater = in_array($full_field->type, array('form', 'repeater'), true)
                                || ('divider' === $full_field->type && !empty($opts['repeat']));

                            if ($is_repeater) {
                                $child_form_id = is_array($opts) ? absint($opts['form_select'] ?? 0) : 0;

                                foreach (FrmField::getAll() as $child) {
                                    if ($child_form_id && (int) $child->form_id === $child_form_id && trim((string) $child->name) !== '') {
                                        $child_opts  = maybe_unserialize($child->field_options ?? array());
                                        $child_label = is_array($child_opts) ? trim($child_opts['label'] ?? '') : '';
                                        $header      = ($child_label !== '') ? $child_label : $child->name;

                                        $sync_field_data[$header] = $header;
                                    }
                                }
                            }
                            // ADD END
                        }
                    }

                    // Submission info / system tags. "Entry ID" is rendered separately below
                    // as a pinned, always-selected field.
                    $sync_default_mail_tags = $default_mail_tags;
                    ?>
                    <div class="gsfrmnp-color-code d-flex align-center flex-wrap gap-20 pt-10">
                        <div class="color-ffgs field-type-form">
                            <span class="field-list-pill align-center fw-700"><?php esc_html_e('Field List', 'gsheetconnector-formidable-forms'); ?></span>
                        </div>
                        <div class="color-ffgs field-type-system">
                            <span class="field-list-pill align-center fw-700"><?php esc_html_e('Submission Info', 'gsheetconnector-formidable-forms'); ?></span>
                        </div>
                    </div>

                    <div class="toggle-button select-all-toggle">
                        <div class="mt-30 mb-20 select-all-field">
                            <label class="switch">
                                <input type="checkbox" id="select-all-checkbox" checked disabled>
                                <span class="slider round button-toggle"></span>
                            </label>
                            <span class="label-text fw-600"><?php esc_html_e('Select All Fields', 'gsheetconnector-formidable-forms'); ?></span></span>
                        </div>

                        <div id="forminator-gsc-sortable" class="ui-sortable">

                            <!-- Entry ID (special/system tag, non-sortable, always selected) -->
                            <div class="card form-field-toggle active non-sortable" data-field="sheet_header[Entry ID]" data-field-key="Entry ID">
                                <div class="card-content">
                                    <div class="toggle-button special_mail_tags_bg justify-between">
                                        <div class="field-label-wrap">
                                            <span class="drag-icon">
                                                <svg width="14" height="14" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <circle cx="6" cy="5" r="1.5" fill="currentColor"></circle>
                                                    <circle cx="14" cy="5" r="1.5" fill="currentColor"></circle>
                                                    <circle cx="6" cy="10" r="1.5" fill="currentColor"></circle>
                                                    <circle cx="14" cy="10" r="1.5" fill="currentColor"></circle>
                                                    <circle cx="6" cy="15" r="1.5" fill="currentColor"></circle>
                                                    <circle cx="14" cy="15" r="1.5" fill="currentColor"></circle>
                                                </svg>
                                            </span>
                                            <div class="field-view-mode d-flex flex-column">
                                                <span class="label-text card-label"><?php esc_html_e('Entry ID', 'gsheetconnector-formidable-forms'); ?></span>
                                                <span class="card-sublabel">entry_id</span>
                                            </div>

                                            <div class="field-edit-mode d-none">
                                                <input type="text" class="field-input disable-cursor" name="sheet_header_names[Entry ID]" value="Entry ID" readonly>
                                            </div>
                                        </div>

                                        <label class="switch field-list-new">
                                            <input type="checkbox" class="toggle-input" name="sheet_header[Entry ID]" value="1" checked disabled>
                                            <span class="slider round button-toggle"></span>
                                        </label>

                                        <div class="info-row">
                                            <input type="text" class="field-input" value="Entry ID" readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <?php
                            // Other special/system tags (Date Submitted, Post ID, IP Address, etc.).
                            foreach ($sync_default_mail_tags as $sync_tag_key => $sync_tag_label) :
                                $sync_tag_slug = str_replace('-', '_', sanitize_title($sync_tag_label));
                            ?>
                                <div class="card form-field-toggle" data-field="sheet_header[<?php echo esc_attr($sync_tag_key); ?>]" data-field-key="<?php echo esc_attr($sync_tag_key); ?>">
                                    <div class="card-content">
                                        <div class="toggle-button special_mail_tags_bg justify-between">
                                            <div class="field-label-wrap">
                                                <span class="drag-icon">
                                                    <svg width="14" height="14" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <circle cx="6" cy="5" r="1.5" fill="currentColor"></circle>
                                                        <circle cx="14" cy="5" r="1.5" fill="currentColor"></circle>
                                                        <circle cx="6" cy="10" r="1.5" fill="currentColor"></circle>
                                                        <circle cx="14" cy="10" r="1.5" fill="currentColor"></circle>
                                                        <circle cx="6" cy="15" r="1.5" fill="currentColor"></circle>
                                                        <circle cx="14" cy="15" r="1.5" fill="currentColor"></circle>
                                                    </svg>
                                                </span>
                                                <div class="field-view-mode d-flex flex-column">
                                                    <span class="label-text card-label"><?php echo esc_html($sync_tag_label); ?></span>
                                                    <span class="card-sublabel"><?php echo esc_html($sync_tag_slug); ?></span>
                                                    <i class="dashicons dashicons-edit field-edit-icon" role="button" tabindex="0" aria-label="Edit label"></i>
                                                </div>

                                                <div class="field-edit-mode d-none">
                                                    <input type="text" class="field-input" name="sheet_header_names[<?php echo esc_attr($sync_tag_key); ?>]" value="<?php echo esc_attr($sync_tag_label); ?>">
                                                    <i class="dashicons dashicons-yes field-save-icon" role="button" tabindex="0"></i>
                                                </div>
                                            </div>

                                            <label class="switch field-list-new">
                                                <input type="checkbox" class="toggle-input" name="sheet_header[<?php echo esc_attr($sync_tag_key); ?>]" value="1" disabled>
                                                <span class="slider round button-toggle"></span>
                                            </label>

                                            <div class="info-row">
                                                <input type="text" class="field-input" value="<?php echo esc_attr($sync_tag_label); ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <?php


                            foreach ($sync_field_data as $sync_field_key => $sync_field_label) :

                                $sync_field_slug = str_replace('-', '_', sanitize_title($sync_field_label));
                            ?>
                                <div class="card form-field-toggle" data-field="sheet_header[<?php echo esc_attr($sync_field_key); ?>]" data-field-key="<?php echo esc_attr($sync_field_key); ?>">
                                    <div class="card-content">
                                        <div class="toggle-button field_list_bg justify-between">
                                            <div class="field-label-wrap">
                                                <span class="drag-icon">
                                                    <svg width="14" height="14" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <circle cx="6" cy="5" r="1.5" fill="currentColor"></circle>
                                                        <circle cx="14" cy="5" r="1.5" fill="currentColor"></circle>
                                                        <circle cx="6" cy="10" r="1.5" fill="currentColor"></circle>
                                                        <circle cx="14" cy="10" r="1.5" fill="currentColor"></circle>
                                                        <circle cx="6" cy="15" r="1.5" fill="currentColor"></circle>
                                                        <circle cx="14" cy="15" r="1.5" fill="currentColor"></circle>
                                                    </svg>
                                                </span>
                                                <div class="field-view-mode d-flex flex-column">
                                                    <span class="label-text card-label"><?php echo esc_html($sync_field_label); ?></span>
                                                    <span class="card-sublabel"><?php echo esc_html($sync_field_slug); ?></span>
                                                    <i class="dashicons dashicons-edit field-edit-icon" role="button" tabindex="0" aria-label="Edit label"></i>
                                                </div>

                                                <div class="field-edit-mode d-none">
                                                    <input type="text" class="field-input" name="sheet_header_names[<?php echo esc_attr($sync_field_key); ?>]" value="<?php echo esc_attr($sync_field_label); ?>">
                                                    <i class="dashicons dashicons-yes field-save-icon" role="button" tabindex="0"></i>
                                                </div>
                                            </div>
                                            <label class="switch field-list-new">
                                                <input type="checkbox" class="toggle-input" name="sheet_header[<?php echo esc_attr($sync_field_key); ?>]" value="1" checked disabled>
                                                <span class="slider round button-toggle"></span>
                                            </label>
                                            <div class="info-row">
                                                <input type="text" class="field-input" value="<?php echo esc_attr($sync_field_label); ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- conditional local start  -->
                <div class="card-gs misc-card shadow-box mt-40 p-30">
                    <div class="cd-faq-items">
                        <ul id="basics" class="cd-faq-group">
                            <li class="">
                                <div class="cd-faq-content" style="display: block">
                                    <div class="gs-demo-fields gs-third-block">
                                        <div class="misc-conditional-row">
                                            <div class="misc-options-wrapper">

                                                <div class="d-flex align-items-center justify-between">


                                                    <div class="heading mt-0 mb-0"> <?php echo esc_html(__('Conditional Logic', 'gsheetconnector-formidable-forms')); ?>
                                                        <span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-formidable-forms'); ?></span>
                                                    </div>
                                                    <label for="enable-conditional-logic" class="switch">
                                                        <input type="checkbox" class="gscfrmd-conditional-toggle" name="gscf-frmn[enable_conditional_logic]" id="enable-conditional-logic" value="1" checked disabled>
                                                        <span class="slider round button-toggle"></span>
                                                    </label>
                                                </div>
                                                <div class="gscfrmd-misc-conditional-inner" style="">
                                                    <p class="mb-30 mt-20"> <?php esc_html_e('The Enable Conditional Logic option in the field settings allows you to create rules to dynamically display or hide the submission to google sheet based on values.', 'gsheetconnector-formidable-forms'); ?></p>
                                                    <div> <?php esc_html_e('Process this feed if', 'gsheetconnector-formidable-forms'); ?>
                                                        <select name="gscf-frmn[enable_conditional_logic_type]" class="enableConditionalLogic conditional-logic" disabled>
                                                            <option value="all" selected="selected">
                                                                All</option>
                                                            <option value="any">
                                                                Any </option>
                                                        </select> of the following match:
                                                    </div>
                                                    <div class="conditional-logic-container mt-30">
                                                        <div class="conditional-logic-row d-flex flex-wrap gap-10 mb-10">
                                                            <select name="gscf-frmn[conditional][0][enable_conditional_logic_field_name]" class="enableConditionalLogic conditional-field" disabled>
                                                                <?php foreach ($merged_fields as $gsfrm_cond_key => $gsfrm_cond_label) : ?>
                                                                    <option value="<?php echo esc_attr($gsfrm_cond_key); ?>"><?php echo esc_html($gsfrm_cond_label); ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <select name="gscf-frmn[conditional][0][enable_conditional_logic_rule_select]" class="enableConditionalLogic conditional-operator" disabled>
                                                                <option value="is" selected="selected">
                                                                    is </option>
                                                                <option value="isnot">
                                                                    is not </option>
                                                                <option value="greaterthan">
                                                                    greater than </option>
                                                                <option value="lessthan">
                                                                    less than </option>
                                                                <option value="contains">
                                                                    contains </option>
                                                                <option value="starts_with">
                                                                    starts with </option>
                                                                <option value="ends_with">
                                                                    ends with </option>
                                                            </select>

                                                            <input type="text" name="gscf-frmn[conditional][0][enable_conditional_logic_rule_value]" value="" placeholder="Enter a value" class="enableConditionalLogic conditional-value" readonly disabled>

                                                            <button type="button" class="add_field_choice circle-plus" title="Add rule" disabled>+</button>
                                                            <button type="button" class="remove_field_choice circle-minus" title="Remove rule" style="display: none;">−</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- conditional local end -->

                <!-- HEADER SETTINGS  Start -->
                <div class="freez_order_sort form-fields-list gscfrmd-list-set shadow-box mt-40 p-30" id="header-settings-sheet-sorting">
                    <div class="heading mt-0"> <?php echo esc_html(__('Header Settings', 'gsheetconnector-formidable-forms')); ?>
                        <span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-formidable-forms'); ?></span>
                    </div>
                    <p><?php echo esc_html(__('Customize the appearance and behavior of your sheet headers and rows for better readability and organization.', 'gsheetconnector-formidable-forms')); ?></p>
                    <div class="header-styling-sheet d-flex gap-20">

                        <!-- Card 1: Header Behavior -->
                        <div class="settings-card mb-20 w-100 bg-white">
                            <div class="mt-0 header-settings-ineer-size fw-600 mb-15"><?php esc_html_e('Header Behavior', 'gsheetconnector-formidable-forms'); ?></div>

                            <div class="gscfrmnt-cards gscfrmnt-card setting-row">
                                <div class="toggle-button freeze-header-toggle d-flex align-items-center justify-between mb-15">
                                    <span class="label-text fw-400"><?php esc_html_e('Freeze Header', 'gsheetconnector-formidable-forms'); ?></span>
                                    <label class="switch">
                                        <input type="checkbox" id="freeze-header-checkbox" name="forminatorform-gs[freeze_header]" value="true" disabled checked>
                                        <span class="slider round button-toggle"></span>
                                    </label>
                                </div>
                                <div class="toggle-button freeze-col-toggle d-flex align-items-center justify-between mb-15">
                                    <span class="label-text fw-400"><?php esc_html_e('Freeze Column', 'gsheetconnector-formidable-forms'); ?></span>
                                    <label class="switch">
                                        <input type="checkbox" id="freeze-col-checkbox" name="forminatorform-gs[freeze_header]" value="true" disabled checked>
                                        <span class="slider round button-toggle"></span>
                                    </label>
                                </div>
                            </div>

                            <div class="sheet_sorting sheet_formatting mb-15">
                                <div class="gscfrmnt-cards">
                                    <div class="toggle-button sheet-sorting-toggle d-flex align-items-center justify-between">
                                        <span class="label-text fw-400"><?php esc_html_e('Sheet Sorting', 'gsheetconnector-formidable-forms'); ?></span>
                                        <label class="switch" for="sheet-sorting-checkbox">
                                            <input type="checkbox" id="sheet-sorting-checkbox" name="forminatorform-gs[sheet_sorting]" value="1" checked disabled>
                                            <span class="slider round button-toggle"></span>
                                        </label>
                                    </div>
                                </div>

                                <!-- Locked: pro-locked-section disables every field inside -->
                                <div class="sheet-sorting-settings pro-locked-section" id="sheet-sorting-settings">
                                    <div class="settings-grid">
                                        <div class="gscfrmnt-row form-group">
                                            <label for="sort-column-name"><?php esc_html_e('Sort Column', 'gsheetconnector-formidable-forms'); ?></label>
                                            <select id="sort-column-name" name="forminatorform-gs[sort_column]" disabled>
                                                <option value=""><?php esc_html_e('Select Column', 'gsheetconnector-formidable-forms'); ?></option>
                                                <?php foreach ($merged_fields as $gsfrm_sort_key => $gsfrm_sort_label) : ?>
                                                    <option value="<?php echo esc_attr($gsfrm_sort_key); ?>"><?php echo esc_html($gsfrm_sort_label); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="gscfrmnt-row form-group">
                                            <label for="sort-order">Sort Order</label>
                                            <select id="sort-order" name="forminatorform-gs[sort_order]" disabled>
                                                <option value="ASCENDING">Ascending</option>
                                                <option value="DESCENDING">Descending</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-0 header-settings-ineer-size fw-600 mb-15"><?php esc_html_e('Header Style', 'gsheetconnector-formidable-forms'); ?></div>

                            <!-- Header Appearance -->
                            <div class="sheet_formatting setting-row">
                                <div class="gscfrmnt-sheet_formatting gscfrmnt-sheet_formatting">
                                    <div class="toggle-button sheet_formatting-header-toggle d-flex align-items-center justify-between mb-15">
                                        <span class="label-texts fw-400"><?php esc_html_e('Header Appearance', 'gsheetconnector-formidable-forms'); ?></span>
                                        <label class="switch" for="sheet_formatting-header-checkbox">
                                            <input type="checkbox" id="sheet_formatting-header-checkbox" name="forminatorform-gs[sheet_formatting_header]" value="1" checked disabled>
                                            <span class="slider round button-toggle"></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="font-styling-settings pro-locked-section" id="font-styling-settings">
                                    <div class="settings-grid">
                                        <div class="font-style row-format form-group">
                                            <label>Font Style</label>
                                            <div class="d-flex gap-5">
                                                <label class="style-btn"><input type="checkbox" name="font_styles[]" value="normal" disabled> Normal</label>
                                                <label class="style-btn"><input type="checkbox" name="font_styles[]" value="italic" disabled> Italic</label>
                                                <label class="style-btn"><input type="checkbox" name="font_styles[]" value="bold" disabled> Bold</label>
                                            </div>
                                        </div>
                                        <div class="font-size row-format form-group">
                                            <label for="font-size">Font Size</label>
                                            <select id="font-size" name="forminatorform-gs[font_size]" disabled>
                                                <option value="10">10</option>
                                                <option value="12">12</option>
                                                <option value="14">14</option>
                                                <option value="16">16</option>
                                            </select>
                                        </div>
                                        <div class="font-color row-format form-group">
                                            <label for="font-color"><?php echo esc_html__('Font Color', 'gsheetconnector-formidable-forms'); ?></label>
                                            <input type="color" id="font-color" name="forminatorform-gs[font_color]" class="bg-color-set-input" value="#000000" disabled>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: Header Style -->
                        <div class="settings-card mb-20 w-100 bg-white">
                            <div class="mt-0 header-settings-ineer-size fw-600 mb-15"><?php esc_html_e('Row Style', 'gsheetconnector-formidable-forms'); ?></div>

                            <!-- Row Appearance -->
                            <div class="sheet_formatting">
                                <div class="gscfrmnt-sheet_formatting_row  mb-20">
                                    <div class="toggle-button sheet_color_formatting-row-toggle d-flex align-items-center justify-between">
                                        <span class="label-texts fw-400">Color Appearance</span>
                                        <label class="switch" for="sheet-bg-toggle-checkbox">
                                            <input type="checkbox" id="sheet-bg-toggle-checkbox" name="forminatorform-gs[sheet_bg]" value="1" checked disabled>
                                            <span class="slider round button-toggle"></span>
                                        </label>
                                    </div>
                                </div>

                                <div id="sheet-bg-settings-row" class="sheet-bg-settings-row pro-locked-section">
                                    <div class="settings-grid">
                                        <div class="gscfrmnt-cards-sbg form-group">
                                            <label for="header-color"><?php esc_html_e('Header Background', 'gsheetconnector-formidable-forms'); ?></label>
                                            <input type="color" id="header-color" name="forminatorform-gs[header-color]" class="bg-color-set-input" value="#ffffff" disabled>
                                        </div>
                                        <div class="gscfrmnt-cards-sbg form-group">
                                            <label for="odd-color"><?php esc_html_e('Odd Row Color', 'gsheetconnector-formidable-forms'); ?></label>
                                            <input type="color" id="odd-color" name="forminatorform-gs[odd-color]" class="bg-color-set-input" value="#ffffff" disabled>
                                        </div>
                                        <div class="gscfrmnt-cards-sbg form-group">
                                            <label for="even-color"><?php esc_html_e('Even Row Color', 'gsheetconnector-formidable-forms'); ?></label>
                                            <input type="color" id="even-color" name="forminatorform-gs[even-color]" class="bg-color-set-input" value="#ffffff" disabled>
                                        </div>
                                    </div>
                                </div>

                                <div class="gscfrmnt-sheet_formatting_row">
                                    <div class="toggle-button sheet_formatting-row-toggle d-flex align-items-center justify-between">
                                        <span class="label-texts fw-400"><?php esc_html_e('Row Appearance', 'gsheetconnector-formidable-forms'); ?></span>
                                        <label class="switch" for="sheet_formatting-row-checkbox">
                                            <input type="checkbox" id="sheet_formatting-row-checkbox" name="forminatorform-gs[sheet_formatting_row]" value="1" checked disabled>
                                            <span class="slider round button-toggle"></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="font-styling-settings-row pro-locked-section" id="font-styling-settings-row">
                                    <div class="settings-grid">
                                        <div class="font-style row-format form-group">
                                            <label>Font Style</label>
                                            <div class="d-flex gap-5">
                                                <label class="style-btn"><input type="checkbox" name="font_styles_row[]" value="normal" disabled> Normal</label>
                                                <label class="style-btn"><input type="checkbox" name="font_styles_row[]" value="italic" disabled> Italic</label>
                                                <label class="style-btn"><input type="checkbox" name="font_styles_row[]" value="bold" disabled> Bold</label>
                                            </div>
                                        </div>
                                        <div class="font-size row-format form-group">
                                            <label for="font-size-row"><?php esc_html_e('Font Size', 'gsheetconnector-formidable-forms'); ?></label>
                                            <select id="font-size-row" name="forminatorform-gs[font_size_row]" disabled>
                                                <option value="10">10</option>
                                                <option value="12">12</option>
                                                <option value="14">14</option>
                                                <option value="16">16</option>
                                            </select>
                                        </div>
                                        <div class="font-color row-format form-group">
                                            <label for="font-color-row"><?php esc_html_e('Font Color', 'gsheetconnector-formidable-forms'); ?></label>
                                            <input type="color" id="font-color-row" name="forminatorform-gs[font_color_row]" class="bg-color-set-input" value="#000000" disabled>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- HEADER SETTINGS  end -->

                <div class="google-sheet-sync shadow-box mt-40 p-30" id="google-sheet-data-sync-div">
                    <div class="current-toggle-wrapper d-flex justify-between align-center mb-10">
                        <div class="heading mt-0 mb-0"> <?php echo esc_html(__('Google Sheets Data Sync', 'gsheetconnector-formidable-forms')); ?>
                            <span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-formidable-forms'); ?></span>
                        </div>
                        <div class="custom-check d-flex align-center gap-10">
                            <input type="checkbox" id="gsfrmnp-enable-sync-options" data-feed-id="" checked disabled>
                            <label for="gsfrmnp-enable-sync-options" class="button-toggle"></label>
                        </div>
                    </div>

                    <p class="mb-30"><?php esc_html_e('Easily sync past form submissions to your connected Google Sheet. Choose a date range and ensure your spreadsheet stays complete and up to date.', 'gsheetconnector-formidable-forms'); ?></p>

                    <div class="gs-formidable-sync-entries">

                        <div id="gsfrmnp-sync-radio-options" class=" mt-20 mb-20">
                            <div class="radio-group d-flex gap-20 mb-20">
                                <label>
                                    <input type="radio" name="sync_type" value="all" disabled>
                                    <?php esc_html_e(' Sync All Submissions', 'gsheetconnector-formidable-forms'); ?>
                                </label>
                                <label>
                                    <input type="radio" name="sync_type" value="date_range" checked disabled>
                                    <?php esc_html_e(' Sync by Date Range', 'gsheetconnector-formidable-forms'); ?>
                                </label>
                            </div>

                            <div id="gsfrmnp-date-range-fields" class="">
                                <div class="d-flex align-center gap-10 date-range-sync-data">
                                    <div class="form-group w-100">
                                        <label for="sync-from-date"><?php esc_html_e('From Date', 'gsheetconnector-formidable-forms'); ?></label>
                                        <input type="date" id="sync-from-date" name="sync_from_date" class="wpgs-date-picker form-control mt-5" value="" min="" max="" disabled>
                                    </div>
                                    <div class="form-group w-100">
                                        <label for="sync-to-date"><?php esc_html_e('To Date', 'gsheetconnector-formidable-forms'); ?></label>
                                        <input type="date" id="sync-to-date" name="sync_to_date" class="wpgs-date-picker form-control mt-5" value="" min="" max="" disabled>
                                    </div>
                                </div>
                            </div>

                            <a id="gs-formidable-sync-entries" data-init="yes" class="sync-button-entries back-btn btn btn-primary text-decoration-none mt-20" disabled>
                                <?php esc_html_e('Sync Entries', 'gsheetconnector-formidable-forms'); ?>
                            </a>

                            <input type="hidden" name="sync_form_id" id="sync-form-id" value="">
                            <input type="hidden" name="sync_feed_id" id="sync-feed-id" value="">
                            <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                            <input type="hidden" name="formidable-sync-gs-ajax-nonce" id="formidable-sync-gs-ajax-nonce" value="">
                        </div>


                    </div>
                </div>

                <!-- ===== Cron Schedule (PRO) ===== -->
                <div class="google-sheet-sync shadow-box mt-40 p-30" id="google-sheet-cron-div">
                    <div class="current-toggle-wrapper d-flex justify-between align-center mb-10">
                        <div class="heading mt-0 mb-0">
                            <?php esc_html_e('Cron Schedule', 'gsheetconnector-formidable-forms'); ?>
                            <span class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-formidable-forms'); ?></span>
                        </div>
                        <label class="switch" for="sheet_cron_formatting-row-checkbox">
                            <input type="checkbox" id="sheet_cron_formatting-row-checkbox" name="formidable-gs[sheet_cron_formatting_row]" value="1" disabled checked>
                            <span class="slider round button-toggle"></span>
                        </label>
                    </div>

                    <p class="mb-30"><?php esc_html_e('Automatically re-sync this feed to Google Sheets on a schedule - every few minutes, weekly, or once at a chosen date and time.', 'gsheetconnector-formidable-forms'); ?></p>

                    <div class="cron-settings-row" id="cron-settings-row">
                        <div class="radio-group d-flex gap-20 mb-20 mt-20">
                            <label><input type="radio" name="formidable-gs[schedule_type]" value="auto" checked disabled> <?php esc_html_e('Automatic Scheduling', 'gsheetconnector-formidable-forms'); ?></label>
                            <label><input type="radio" name="formidable-gs[schedule_type]" value="none" disabled> <?php esc_html_e('Not Scheduled', 'gsheetconnector-formidable-forms'); ?></label>
                        </div>

                        <div id="automatic-options" class="sub-section">
                            <div class="sub-radio-group d-flex gap-20 mb-20 flex-wrap">
                                <label><input type="radio" name="formidable-gs[auto_option]" value="recurrence" checked disabled> <?php esc_html_e('Schedule Recurrence', 'gsheetconnector-formidable-forms'); ?></label>
                                <label><input type="radio" name="formidable-gs[auto_option]" value="weekly" disabled> <?php esc_html_e('Every week on…', 'gsheetconnector-formidable-forms'); ?></label>
                                <label><input type="radio" name="formidable-gs[auto_option]" value="once" disabled> <?php esc_html_e('One time run at…', 'gsheetconnector-formidable-forms'); ?></label>
                            </div>

                            <div id="recurrence-options" class="form-group">
                                <select name="formidable-gs[recurrence_frequency]" class="form-control mt-5" disabled>
                                    <option value="10min"><?php esc_html_e('Every Ten Minutes', 'gsheetconnector-formidable-forms'); ?></option>
                                    <option value="30min"><?php esc_html_e('Every Thirty Minutes', 'gsheetconnector-formidable-forms'); ?></option>
                                    <option value="daily"><?php esc_html_e('Once Daily', 'gsheetconnector-formidable-forms'); ?></option>
                                    <option value="twicedaily"><?php esc_html_e('Twice Daily', 'gsheetconnector-formidable-forms'); ?></option>
                                    <option value="15days"><?php esc_html_e('Every Fifteen Days', 'gsheetconnector-formidable-forms'); ?></option>
                                    <option value="monthly"><?php esc_html_e('Monthly', 'gsheetconnector-formidable-forms'); ?></option>
                                </select>
                            </div>

                            <div id="weekly-options" class="form-group" style="display:none;">
                                <select name="formidable-gs[weekly_day]" class="form-control mt-5" disabled>
                                    <?php
                                    $gsfrm_cron_days = array(
                                        'sun' => __('Sunday', 'gsheetconnector-formidable-forms'),
                                        'mon' => __('Monday', 'gsheetconnector-formidable-forms'),
                                        'tue' => __('Tuesday', 'gsheetconnector-formidable-forms'),
                                        'wed' => __('Wednesday', 'gsheetconnector-formidable-forms'),
                                        'thu' => __('Thursday', 'gsheetconnector-formidable-forms'),
                                        'fri' => __('Friday', 'gsheetconnector-formidable-forms'),
                                        'sat' => __('Saturday', 'gsheetconnector-formidable-forms'),
                                    );
                                    foreach ($gsfrm_cron_days as $gsfrm_cron_dk => $gsfrm_cron_dv) {
                                        echo '<option value="' . esc_attr($gsfrm_cron_dk) . '">' . esc_html($gsfrm_cron_dv) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>

                            <div id="once-options" class="form-group d-flex gap-10 flex-wrap" style="display:none;">
                                <div class="d-flex align-center gap-10">
                                    <div class="form-group w-100">
                                        <label><?php esc_html_e('Pick Date', 'gsheetconnector-formidable-forms'); ?></label>
                                        <input type="date" id="one_time_date" name="formidable-gs[one_time_date]" class="form-control mt-5" value="" disabled>
                                    </div>
                                    <div class="form-group w-100">
                                        <label><?php esc_html_e('Pick Time', 'gsheetconnector-formidable-forms'); ?></label>
                                        <input type="time" name="formidable-gs[one_time_time]" class="form-control mt-5" value="" disabled>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


        </form>


    </div>
<?php endif; ?>