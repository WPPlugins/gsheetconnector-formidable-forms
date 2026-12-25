<?php
/*
 * Sheet Sync Feeds - feed list / create screen.
 *
 * @since 1.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
    exit();
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
global $wpdb;
$formidable_forms =  $wpdb->get_results(
    "SELECT id, name
     FROM {$wpdb->prefix}frm_forms
     WHERE parent_form_id = 0
     AND status = 'published'
     AND is_template = 0
     ORDER BY name ASC",
    OBJECT
);
$gsfrm_feed_db = class_exists('GSFRMD_Feed_DB') ? GSFRMD_Feed_DB::gsfrm_instance() : null;
$feedList      = $gsfrm_feed_db ? $gsfrm_feed_db->gsfrm_get_feeds() : array();

// Free plan: only the oldest feed per form stays active/editable from this
// list; every later feed for that same form is a PRO upsell row. Computed
// from the full list (before pagination) so it's correct across pages.
$gsfrm_primary_feed_by_form = array();
foreach ($feedList as $gsfrm_pf_row) {
    $gsfrm_pf_form = (int) $gsfrm_pf_row->form_id;
    $gsfrm_pf_time = !empty($gsfrm_pf_row->created_at) ? $gsfrm_pf_row->created_at : '9999-12-31 23:59:59';
    if (
        !isset($gsfrm_primary_feed_by_form[$gsfrm_pf_form])
        || $gsfrm_pf_time < $gsfrm_primary_feed_by_form[$gsfrm_pf_form]['created_at']
        || ($gsfrm_pf_time === $gsfrm_primary_feed_by_form[$gsfrm_pf_form]['created_at'] && (int) $gsfrm_pf_row->id < $gsfrm_primary_feed_by_form[$gsfrm_pf_form]['feed_id'])
    ) {
        $gsfrm_primary_feed_by_form[$gsfrm_pf_form] = array(
            'feed_id'    => (int) $gsfrm_pf_row->id,
            'created_at' => $gsfrm_pf_time,
        );
    }
}
$gsfrm_pro_upgrade_url = 'https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro';

$gsfrm_feeds_per_page = 10;
$gsfrm_total_feeds    = count($feedList);
$gsfrm_total_pages    = $gsfrm_total_feeds > 0 ? (int) ceil($gsfrm_total_feeds / $gsfrm_feeds_per_page) : 1;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination param
$gsfrm_current_page = isset($_GET['feed_paged']) ? absint($_GET['feed_paged']) : 1;
if ($gsfrm_current_page < 1) {
    $gsfrm_current_page = 1;
} elseif ($gsfrm_current_page > $gsfrm_total_pages) {
    $gsfrm_current_page = $gsfrm_total_pages;
}
$feedList = array_slice($feedList, ($gsfrm_current_page - 1) * $gsfrm_feeds_per_page, $gsfrm_feeds_per_page);
$authenticated  = get_option('frmgsc_gs_token');
$formidable_per = get_option('gscfrmdform_verify');
$show_setting   = (!empty($authenticated) && 'valid' === $formidable_per) ? 1 : 0;

$selected_method   = esc_html__('Use Existing Client/Secret Key (Auto Google API Configuration)', 'gsheetconnector-formidable-forms');
$integration_url   = admin_url('admin.php?page=formidable-form-google-sheet-config&tab=integration');
?>
<div class="wrap w-100 m-0">
    <div class="inner-wrap w-100 bg-white p-40">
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

            <div class="feed-error-message gsc-msg gsc-error fw-400 text-dark text-center pt-10 pb-10" style="display:none;"></div>
            <div class="feed-success-message gsc-msg gsc-success fw-400 text-dark text-center pt-10 pb-10" style="display:none;"></div>

            <div class="heading mt-0"><?php esc_html_e('Sheet Sync Feeds', 'gsheetconnector-formidable-forms'); ?></div>
            <p><?php esc_html_e('Create, connect, and manage how your form submissions are automatically synced to Google Sheets in real time.', 'gsheetconnector-formidable-forms'); ?></p>

            <div class="frmd-main">
                <div class="frmd-row">
                    <div>
                        <button class="btn btn-primary mt-20" id="add-new-feed">
                            <?php esc_html_e('+ Add Form Feed', 'gsheetconnector-formidable-forms'); ?>
                        </button>
                        <button class="btn btn-primary mt-20" id="close-feed" style="display:none;">
                            <?php esc_html_e('- Close Form Feed', 'gsheetconnector-formidable-forms'); ?>
                        </button>
                <button type="button" class="btn mt-20 import-form-feed-table" id="gsfrmd-open-import">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" aria-hidden="true">
                        <path fill="currentcolor" d="M854.4 661.312a32 32 0 0 1 31.68 27.648l0.32 4.352v128c0 39.168-30.208 71.296-68.544 74.432l-6.144 0.256h-598.4a74.688 74.688 0 0 1-74.368-68.544l-0.256-6.144v-128a32 32 0 0 1 63.68-4.352l0.32 4.352v128c0 5.12 3.456 9.28 8.192 10.432l2.432 0.256h598.4a10.688 10.688 0 0 0 10.368-8.192l0.32-2.496v-128a32 32 0 0 1 32-32zM512 128c17.664 0 32 16.768 32 37.376v434.56l183.744-183.68 3.264-2.88a32 32 0 0 1 41.984 48.128L535.04 699.52l-3.2 2.88a32 32 0 0 1-42.048-2.88L251.776 461.44l-2.88-3.264a32 32 0 0 1 2.88-41.984l3.2-2.88a32 32 0 0 1 42.048 2.88L480 599.296v-433.92C480 144.768 494.336 128 512 128z" />
                    </svg>
                    <?php esc_html_e('Import', 'gsheetconnector-formidable-forms'); ?>
                </button>
                    </div>

            <div id="gsfrmd-import-popup" class="gsfrm-popup-overlay d-none">
                <div class="gsfrm-popup text-center">
                    <div class="gsc-modal-title"><?php esc_html_e('Import Feed', 'gsheetconnector-formidable-forms'); ?></div>
                    <p class="gsc-modal-text mb-15"><?php esc_html_e('Upload a GSheetConnector for Formidable Forms feed file to import.', 'gsheetconnector-formidable-forms'); ?></p>
                    <form id="gsfrmd-import-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="<?php echo esc_attr(GSFRMD_Free_Feed_Import_Export::ACTION_IMPORT); ?>">
                        <?php wp_nonce_field(GSFRMD_Free_Feed_Import_Export::ACTION_IMPORT); ?>
                        <select name="gsfrmd_target_form" class="form-control w-100" required>
                            <option value=""><?php esc_html_e('Select Form', 'gsheetconnector-formidable-forms'); ?></option>
                            <?php if (!empty($formidable_forms)) : foreach ($formidable_forms as $gsfrm_import_form) : ?>
                                    <option value="<?php echo esc_attr($gsfrm_import_form->id); ?>"><?php echo esc_html(!empty($gsfrm_import_form->name) ? $gsfrm_import_form->name : '(No Title: ' . $gsfrm_import_form->id . ')'); ?></option>
                            <?php endforeach;
                            endif; ?>
                        </select>
                        <small class="gsc-upload-help text-left"><?php esc_html_e('Select the form to import this feed into.', 'gsheetconnector-formidable-forms'); ?></small>
                        <input type="file" id="gsfrmd_import_file" name="gsfrmd_import_file" accept=".json,application/json" class="d-none" required>
                        <label for="gsfrmd_import_file" class="gsc-upload-box justify-center mt-20">
                            <span class="gsc-upload-icon">
                                <svg viewBox="0 0 24 24" fill="none" width="22" height="22" aria-hidden="true">
                                    <path d="M12 16V4" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                                    <path d="M8 8L12 4L16 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                    <path d="M4 16V18C4 19.1046 4.89543 20 6 20H18C19.1046 20 20 19.1046 20 18V16" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                                </svg>
                            </span>
                            <div class="gsc-upload-text">
                                <strong><?php esc_html_e('Upload JSON File', 'gsheetconnector-formidable-forms'); ?></strong>
                                <span id="gsfrmd-import-file-name"><?php esc_html_e('Click to select your .json file', 'gsheetconnector-formidable-forms'); ?></span>
                            </div>
                        </label>
                        <div id="gsfrmd-import-msg" class="gsc-msg fw-400 text-dark text-center pt-10 pb-10 mt-15 d-none" role="alert" aria-live="polite"></div>
                        <div class="popup-actions d-flex justify-center gap-10 mt-20">
                            <button type="button" class="btn deactivate-btn gsfrmd-import-close"><?php esc_html_e('Cancel', 'gsheetconnector-formidable-forms'); ?></button>
                            <button type="submit" id="gsfrmd-import-submit" class="btn btn-primary"><?php esc_html_e('Import', 'gsheetconnector-formidable-forms'); ?></button>
                        </div>
                    </form>
                </div>
            </div>
                    <div class="add-feed-form shadow-box mt-50 p-30" style="display:none;">
                        <div class="heading mt-0"><?php esc_html_e('Create Sheet Sync Feed', 'gsheetconnector-formidable-forms'); ?></div>
                        <p><?php esc_html_e('Select a form and give your feed a name to start syncing form submissions with Google Sheets in real time.', 'gsheetconnector-formidable-forms'); ?></p>
                        <form method="post">
                            <div class="row">
                                <div class="col-4">
                                    <div class="mr-10">
                                        <label for="feed_name"><?php esc_html_e('Feed Name', 'gsheetconnector-formidable-forms'); ?></label><br>
                                        <input type="text" id="feed_name" class="feedName form-control mt-5" name="feed_name" />
                                        <div class="input-msg d-none"><?php echo esc_html__('Please fill out this field', 'gsheetconnector-formidable-forms'); ?></div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="mr-10">
                                        <label for="formidable_form_select"><?php esc_html_e('Select Form', 'gsheetconnector-formidable-forms'); ?></label><br>
                                        <select id="formidable_form_select" name="formidableforms" class="formidableForms form-control mt-5 w-100">
                                            <option value=""><?php esc_html_e('Select Form', 'gsheetconnector-formidable-forms'); ?></option>
                                            <?php if (!empty($formidable_forms)) : ?>
                                                <?php foreach ($formidable_forms as $formidable_form) : ?>
                                                    <option value="<?php echo esc_attr($formidable_form->id); ?>">
                                                        <?php
                                                        echo esc_html(
                                                            !empty($formidable_form->name)
                                                                ? $formidable_form->name
                                                                : '(No Title: ' . $formidable_form->id . ')'
                                                        );
                                                        ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                        <div class="input-msg d-none"><?php echo esc_html__('Please fill out this field', 'gsheetconnector-formidable-forms'); ?></div>
                                    </div>
                                </div>
                                <div class="col-4 mt-25">
                                    <div class="mr-10">
                                        <input type="hidden" name="gs-ajax-nonce" id="gs-ajax-nonce" value="<?php echo esc_attr(wp_create_nonce('gs-ajax-nonce')); ?>" />
                                        <input type="button" name="execute-submit-feed-formidable" class="formidable-gs-sub-btn btn btn-primary" value="<?php esc_attr_e('Submit', 'gsheetconnector-formidable-forms'); ?>">
                                        <span class="fld-fetch-load">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                    </div>
                                </div>
                            </div>

                        </form>
                    </div>
                </div>

                <div class="frmd-feeds-list form-feed-table-common mt-30">
                    <table border="0" id="formidableformtable" class="full-table">
                        <?php if (!empty($feedList)) : ?>
                            <tr>
                                <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php esc_html_e('Form ID', 'gsheetconnector-formidable-forms'); ?></th>
                                <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php esc_html_e('Feed Name', 'gsheetconnector-formidable-forms'); ?></th>
                                <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php esc_html_e('Form Name', 'gsheetconnector-formidable-forms'); ?></th>
                                <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php esc_html_e('Timestamp', 'gsheetconnector-formidable-forms'); ?></th>
                                <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600 form-feed-col-actions"><?php esc_html_e('Actions', 'gsheetconnector-formidable-forms'); ?></th>
                                <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php esc_html_e('Connected Sheet', 'gsheetconnector-formidable-forms'); ?></th>
                                <th class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php esc_html_e('Status', 'gsheetconnector-formidable-forms'); ?></th>
                            </tr>

                            <?php foreach ($feedList as $key => $value) :
                                $gsfrm_feed_id = (int) $value->id;
                                $gsfrm_form_id = (int) $value->form_id;
                                $gsfrm_active  = ((int) $value->status === 1);

                                $form_name = $wpdb->get_var($wpdb->prepare("SELECT name FROM {$wpdb->prefix}frm_forms WHERE id = %d", $gsfrm_form_id));
                                $form_key  = $wpdb->get_var($wpdb->prepare("SELECT form_key FROM {$wpdb->prefix}frm_forms WHERE id = %d", $gsfrm_form_id));
                                $preview_url = admin_url('admin-ajax.php?action=frm_forms_preview&form=' . $form_key);

                                $gsfrm_sheet_id = !empty($value->sheet_id) ? $value->sheet_id : '';
                                $gsfrm_tab_id   = isset($value->tab_id) ? $value->tab_id : '';
                                // A feed can only be enabled once it has a spreadsheet and tab.
                                $gsfrm_connected = ('' !== trim((string) $gsfrm_sheet_id) && '' !== trim((string) $gsfrm_tab_id));

                                $gsfrm_timestamp = '';
                                if (!empty($value->created_at) && '0000-00-00 00:00:00' !== $value->created_at) {
                                    // Stored in UTC; show in the site's timezone with the offset, e.g. "09.09.2026 5:25 pm (+05:30)".
                                    $gsfrm_timestamp = get_date_from_gmt($value->created_at, get_option('date_format') . ' ' . get_option('time_format') . ' (P)');
                                }

                                $edit_url = add_query_arg(array(
                                    'page'    => 'formidable-form-google-sheet-config',
                                    'tab'     => 'form_feed_settings',
                                    'form_id' => $gsfrm_form_id,
                                    'feed_id' => $gsfrm_feed_id,
                                ), admin_url('admin.php'));


                                $gsfrm_is_primary_feed = isset($gsfrm_primary_feed_by_form[$gsfrm_form_id])
                                    && $gsfrm_primary_feed_by_form[$gsfrm_form_id]['feed_id'] === $gsfrm_feed_id;
                                $gsfrm_is_locked = !$gsfrm_is_primary_feed;

                                // Feeds synced in from a native Formidable "GSheetConnector" Action
                                // (Actions & Notifications tab) also remove that Action card on delete -
                                // warn about it in the confirmation popup so it isn't a surprise.
                                $gsfrm_delete_message = !empty($value->source_action_id)
                                    ? esc_attr__('This feed is linked to a GSheetConnector Action on this form\'s Actions & Notifications tab. Deleting it will also remove that Action - this cannot be undone.', 'gsheetconnector-formidable-forms')
                                    : esc_attr__('Are you sure you want to delete this feed? This action cannot be undone.', 'gsheetconnector-formidable-forms');
                            ?>
                                <tr id="feed-<?php echo esc_attr($gsfrm_feed_id); ?>" class="<?php echo ($gsfrm_is_locked || ($gsfrm_connected && !$gsfrm_active)) ? 'row-disabled' : ''; ?>">
                                    <td class="pt-15 pb-15 pl-20 pr-20 text-left" data-label="<?php esc_attr_e('Form ID :', 'gsheetconnector-formidable-forms'); ?>"><?php echo esc_html($gsfrm_form_id); ?></td>
                                    <td class="pt-15 pb-15 pl-20 pr-20 text-left" data-label="<?php esc_attr_e('Feed Name :', 'gsheetconnector-formidable-forms'); ?>">
                                        <span class="feed-title"><?php echo esc_html($value->feed_name); ?></span>
                                    </td>
                                    <td class="pt-15 pb-15 pl-20 pr-20 text-left" data-label="<?php esc_attr_e('Form Name :', 'gsheetconnector-formidable-forms'); ?>"><?php echo esc_html($form_name ? $form_name : '#' . $gsfrm_form_id); ?></td>
                                    <td class="pt-15 pb-15 pl-20 pr-20 text-left" data-label="<?php esc_attr_e('Timestamp :', 'gsheetconnector-formidable-forms'); ?>"><?php echo $gsfrm_timestamp ? esc_html($gsfrm_timestamp) : '&mdash;'; ?></td>
                                    <td class="pt-15 pb-15 pl-20 pr-20 text-left actions-col" data-label="<?php esc_attr_e('Actions :', 'gsheetconnector-formidable-forms'); ?>">
                                        <a href="<?php echo esc_url($preview_url); ?>" target="_blank" title="<?php esc_attr_e('Preview form', 'gsheetconnector-formidable-forms'); ?>"><i class="fa-regular fa-eye"></i></a><a href="<?php echo esc_url($edit_url); ?>" title="<?php esc_attr_e('Edit', 'gsheetconnector-formidable-forms'); ?>"><i class="fa-regular fa-pen-to-square"></i></a><a class="export-feed text-primary" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=' . GSFRMD_Free_Feed_Import_Export::ACTION_EXPORT . '&feed_id=' . $gsfrm_feed_id), GSFRMD_Free_Feed_Import_Export::ACTION_EXPORT . '_' . $gsfrm_feed_id)); ?>" title="<?php esc_attr_e('Export Feed', 'gsheetconnector-formidable-forms'); ?>" aria-label="<?php esc_attr_e('Export Feed', 'gsheetconnector-formidable-forms'); ?>"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" aria-hidden="true">
                                        <path fill="currentcolor" d="M854.4 661.312a32 32 0 0 1 31.68 27.648l0.32 4.352v128c0 39.168-30.208 71.296-68.544 74.432l-6.144 0.256h-598.4a74.688 74.688 0 0 1-74.368-68.544l-0.256-6.144v-128a32 32 0 0 1 63.68-4.352l0.32 4.352v128c0 5.12 3.456 9.28 8.192 10.432l2.432 0.256h598.4a10.688 10.688 0 0 0 10.368-8.192l0.32-2.496v-128a32 32 0 0 1 32-32z m-322.688-528.64l3.264 2.88 238.08 238.08a32 32 0 0 1-42.048 48.064l-3.2-2.88L544 235.136v441.728c0 20.608-14.336 37.376-32 37.376s-32-16.768-32-37.376V235.776l-183.04 183.04a32 32 0 0 1-41.92 2.88l-3.264-2.88a32 32 0 0 1-2.88-41.984l2.88-3.2 237.952-238.08a32 32 0 0 1 41.984-2.816z" />
                                    </svg></a>
                                        <a href="#" class="delete delete-feed" data-feed-id="<?php echo esc_attr($gsfrm_feed_id); ?>" data-delete-message="<?php echo esc_attr($gsfrm_delete_message); ?>" title="<?php esc_attr_e('Delete', 'gsheetconnector-formidable-forms'); ?>"><i class="fa-regular fa-trash-can"></i></a>
                                        <span class="loading-sign-delete-feed loading-sign-delete-feed-elegs<?php echo esc_attr($gsfrm_feed_id); ?>"></span>
                                    </td>
                                    <td class="pt-15 pb-15 pl-20 pr-20 text-left" data-label="<?php esc_attr_e('Connected Sheet :', 'gsheetconnector-formidable-forms'); ?>">
                                        <?php if ('' !== $gsfrm_sheet_id) : ?>
                                            <?php
                                            // "Spreadsheet Name - Tab Name"; whichever part is unknown is left out.
                                            $gsfrm_sheet_label = implode(' - ', array_filter(array(
                                                trim((string) $value->sheet_name),
                                                trim((string) $value->sheet_tab_name),
                                            ), 'strlen'));
                                            if ('' === $gsfrm_sheet_label) {
                                                $gsfrm_sheet_label = __('View spreadsheet', 'gsheetconnector-formidable-forms');
                                            }
                                            ?>
                                            <a class="gsfrmd-sheet-link" href="<?php echo esc_url('https://docs.google.com/spreadsheets/d/' . rawurlencode($gsfrm_sheet_id) . '/edit#gid=' . rawurlencode($gsfrm_tab_id)); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($gsfrm_sheet_label); ?></a>
                                        <?php else : ?>
                                            <?php esc_html_e('No spreadsheet connected', 'gsheetconnector-formidable-forms'); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pt-15 pb-15 pl-20 pr-20 text-left status-col<?php echo $gsfrm_is_locked ? '' : ''; ?>" data-label="<?php esc_attr_e('Status :', 'gsheetconnector-formidable-forms'); ?>"
                                        <?php if ($gsfrm_is_locked) : ?>
                                        data-pro-redirect="<?php echo esc_url($gsfrm_pro_upgrade_url); ?>"
                                        data-tooltip="<?php echo esc_attr__('Only one active feed per form on the free plan - upgrade to PRO to enable more.', 'gsheetconnector-formidable-forms'); ?>"
                                        data-tooltip-pos="up"
                                        data-tooltip-length="medium"
                                        <?php endif; ?>>
                                        <label class="custom-check">
                                            <input type="checkbox"
                                                class="feed-status-toggle"
                                                data-feed-id="<?php echo esc_attr($gsfrm_feed_id); ?>"
                                                data-nonce="<?php echo esc_attr(wp_create_nonce('gscfrmd_toggle_status_' . $gsfrm_feed_id)); ?>"
                                                data-active-text="<?php echo esc_attr__('Active', 'gsheetconnector-formidable-forms'); ?>"
                                                data-inactive-text="<?php echo esc_attr__('Inactive', 'gsheetconnector-formidable-forms'); ?>"
                                                data-sheet-connected="<?php echo $gsfrm_connected ? '1' : '0'; ?>"
                                                data-feed-url="<?php echo esc_url($edit_url); ?>"
                                                <?php checked(!$gsfrm_is_locked && $gsfrm_connected && $gsfrm_active); ?>
                                                <?php disabled($gsfrm_is_locked); ?> />
                                            <span class="button-toggle"></span>
                                        </label>
                                        <span class="feed-status-loading"></span>
                                        <?php if ($gsfrm_is_locked) : ?>
                                            <span class="pro-ver ml-10"><?php esc_html_e('PRO', 'gsheetconnector-formidable-forms'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>

                        <?php endif; ?>
                    </table>

                    <?php if ($gsfrm_total_pages > 1) : ?>
                        <ul class="gsc-pagination-list mt-20">
                            <?php
                            // Preserve existing query args, swap out feed_paged.
                            $gsfrm_base_args = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                            unset($gsfrm_base_args['feed_paged']);

                            if ($gsfrm_current_page > 1) :
                                $gsfrm_prev_url = esc_url(add_query_arg(array_merge($gsfrm_base_args, array('feed_paged' => $gsfrm_current_page - 1))));
                            ?>
                                <li><a href="<?php echo esc_url($gsfrm_prev_url); ?>">&laquo; <?php esc_html_e('Prev', 'gsheetconnector-formidable-forms'); ?></a></li>
                            <?php endif; ?>

                            <?php for ($gsfrm_p = 1; $gsfrm_p <= $gsfrm_total_pages; $gsfrm_p++) :
                                $gsfrm_page_url = esc_url(add_query_arg(array_merge($gsfrm_base_args, array('feed_paged' => $gsfrm_p))));
                            ?>
                                <li>
                                    <?php if ($gsfrm_p === $gsfrm_current_page) : ?>
                                        <span class="current"><?php echo esc_html($gsfrm_p); ?></span>
                                    <?php else : ?>
                                        <a href="<?php echo esc_url($gsfrm_page_url); ?>"><?php echo esc_html($gsfrm_p); ?></a>
                                    <?php endif; ?>
                                </li>
                            <?php endfor; ?>

                            <?php if ($gsfrm_current_page < $gsfrm_total_pages) :
                                $gsfrm_next_url = esc_url(add_query_arg(array_merge($gsfrm_base_args, array('feed_paged' => $gsfrm_current_page + 1))));
                            ?>
                                <li><a href="<?php echo esc_url($gsfrm_next_url); ?>"><?php esc_html_e('Next', 'gsheetconnector-formidable-forms'); ?> &raquo;</a></li>
                            <?php endif; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ===== Delete feed confirmation popup ===== -->
            <div id="gsfrm-confirm-delete-popup" class="gsfrm-popup-overlay d-none">
                <div class="gsfrm-popup text-center">
                    <div class="gsc-modal-icon">
                        <svg width="30px" height="30px" viewBox="-0.5 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M18.2202 21.25H5.78015C5.14217 21.2775 4.50834 21.1347 3.94373 20.8364C3.37911 20.5381 2.90402 20.095 2.56714 19.5526C2.23026 19.0101 2.04372 18.3877 2.02667 17.7494C2.00963 17.111 2.1627 16.4797 2.47015 15.92L8.69013 5.10999C9.03495 4.54078 9.52077 4.07013 10.1006 3.74347C10.6804 3.41681 11.3346 3.24518 12.0001 3.24518C12.6656 3.24518 13.3199 3.41681 13.8997 3.74347C14.4795 4.07013 14.9654 4.54078 15.3102 5.10999L21.5302 15.92C21.8376 16.4797 21.9907 17.111 21.9736 17.7494C21.9566 18.3877 21.7701 19.0101 21.4332 19.5526C21.0963 20.095 20.6211 20.5381 20.0565 20.8364C19.4919 21.1347 18.8581 21.2775 18.2202 21.25V21.25Z" stroke="#d97706" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                            <path d="M10.8809 17.15C10.8809 17.0021 10.9102 16.8556 10.9671 16.7191C11.024 16.5825 11.1074 16.4586 11.2125 16.3545C11.3175 16.2504 11.4422 16.1681 11.5792 16.1124C11.7163 16.0567 11.8629 16.0287 12.0109 16.03C12.2291 16.034 12.4413 16.1021 12.621 16.226C12.8006 16.3499 12.9398 16.5241 13.0211 16.7266C13.1023 16.9292 13.122 17.1512 13.0778 17.3649C13.0335 17.5786 12.9272 17.7745 12.7722 17.9282C12.6172 18.0818 12.4203 18.1863 12.2062 18.2287C11.9921 18.2711 11.7703 18.2494 11.5685 18.1663C11.3666 18.0833 11.1938 17.9426 11.0715 17.7618C10.9492 17.5811 10.8829 17.3683 10.8809 17.15ZM11.2409 14.42L11.1009 9.20001C11.0876 9.07453 11.1008 8.94766 11.1398 8.82764C11.1787 8.70761 11.2424 8.5971 11.3268 8.5033C11.4112 8.40949 11.5144 8.33449 11.6296 8.28314C11.7449 8.2318 11.8697 8.20526 11.9959 8.20526C12.1221 8.20526 12.2469 8.2318 12.3621 8.28314C12.4774 8.33449 12.5805 8.40949 12.6649 8.5033C12.7493 8.5971 12.8131 8.70761 12.852 8.82764C12.8909 8.94766 12.9042 9.07453 12.8909 9.20001L12.7609 14.42C12.7609 14.6215 12.6808 14.8149 12.5383 14.9574C12.3957 15.0999 12.2024 15.18 12.0009 15.18C11.7993 15.18 11.606 15.0999 11.4635 14.9574C11.321 14.8149 11.2409 14.6215 11.2409 14.42Z" fill="#d97706"></path>
                        </svg>
                    </div>
                    <div class="gsc-modal-title"><?php echo esc_html__('Delete Feed', 'gsheetconnector-formidable-forms'); ?></div>
                    <p class="gsc-modal-text" id="gsfrm-delete-popup-text"><?php echo esc_html__('Are you sure you want to delete this feed?', 'gsheetconnector-formidable-forms'); ?></p>
                    <div class="popup-actions d-flex justify-center gap-10">
                        <button type="button" class="btn deactivate-btn" id="gsfrm-delete-popup-cancel">
                            <?php echo esc_html__('Cancel', 'gsheetconnector-formidable-forms'); ?>
                        </button>
                        <button type="button" class="btn btn-primary" id="gsfrm-delete-popup-confirm">
                            <?php echo esc_html__('Delete', 'gsheetconnector-formidable-forms'); ?>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ===== Feed not connected popup ===== -->
            <div id="gsfrmd-feed-not-connected-popup" class="gsfrm-popup-overlay d-none">
                <div class="gsfrm-popup text-center">
                    <div class="gsc-modal-title"><?php esc_html_e('Google Sheet Connection Required', 'gsheetconnector-formidable-forms'); ?></div>
                    <p class="gsc-modal-text"><?php esc_html_e('Connect this feed to a Google Sheet before changing its status to enabled.', 'gsheetconnector-formidable-forms'); ?></p>
                    <div class="popup-actions d-flex justify-center gap-10">
                        <button type="button" class="btn deactivate-btn gsfrmd-feed-not-connected-close"><?php esc_html_e('Close', 'gsheetconnector-formidable-forms'); ?></button>
                        <a id="gsfrmd-connect-feed-link" class="btn btn-primary text-decoration-none link-hover-white" href="#"><?php esc_html_e('Connect Feed', 'gsheetconnector-formidable-forms'); ?></a>
                    </div>
                </div>
            </div>

            <!-- ===== Upgrade to popup ===== -->
            <div id="gscfrmdform-popup-pro" class="gscfrmd-popup-overlay-pro d-none">
                <div class="position-relative-popup text-center">
                    <button type="button" class="gscfrmdform-popup-close-pro gsc-pro-close">&times;</button>
                    <div class="gsc-pro-section">
                        <div class="gsc-pro-card">
                            <div class="gsc-pro-headers">
                                <p class="text-center"><?php esc_html_e('This form already has a feed. To create an additional feed for the same form, please upgrade to the PRO version.', 'gsheetconnector-formidable-forms'); ?></p>
                                <p class="mb-0 text-center"><?php esc_html_e('With PRO, you can create multiple feeds for a form and connect them to different Google Sheets.', 'gsheetconnector-formidable-forms'); ?></p>
                            </div>
                            <div class="gsc-pro-actions mt-20">
                                <a href="https://www.gsheetconnector.com/formidable-forms-google-sheet-connector-pro" target="_blank" rel="noopener noreferrer" class="btn btn-primary text-decoration-none link-hover-white"><?php esc_html_e('Upgrade to Unlock', 'gsheetconnector-formidable-forms'); ?></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>

    </div>
</div>
<?php wp_enqueue_script('gsc-feed-google-sheet-js', GSCFRMDFORM_VERSION_URL . 'assets/js/gsc-feed-google-sheet.js', array('jquery'), GSCFRMDFORM_VERSION_VERSION, true); ?>