<?php
/**
 * Formidable Forms Google Sheet Connector - WordPress Dashboard widget.
 *
 * Lists every Formidable form feed connected to a Google Sheet. Guard here as
 * well so it cannot be rendered through another include path.
 *
 * @since 1.0
 */

// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit();
}

if (! current_user_can('manage_options')) {
	return;
}

$gscfrmdform_widget_feed_db = class_exists('GSFRMD_Feed_DB') ? GSFRMD_Feed_DB::gsfrm_instance() : null;
?>
<div class="dashboard-content gsfrm-dashboard-widget">
	<p class="gsfrm-widget-intro"><?php esc_html_e('Formidable Forms feeds connected with Google Sheets.', 'gsheetconnector-formidable-forms'); ?></p>

	<div class="gsfrm-widget-table-scroll">
		<?php
		// Same table the plugin's Dashboard tab renders (Form Name | Feed Name | Sheet URL).
		echo $gscfrmdform_widget_feed_db ? $gscfrmdform_widget_feed_db->render_connected_feeds_table() : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render_connected_feeds_table() escapes every value it prints.
		?>
	</div>
</div>
<style type="text/css">
	#gscfrmdform_dashboard .postbox-header .hndle,
	.postbox-header .hndle {
		justify-content: flex-start !important;
	}

	.gsfrm-dashboard-widget .gsfrm-widget-intro {
		margin: 0 0 12px;
	}

	.gsfrm-dashboard-widget .gsfrm-widget-table-scroll {
		/* ~4 feed rows + sticky header, then scroll. */
		max-height: 200px;
		overflow-y: auto;
		border: 1px solid #e5e7eb;
	}

	.gsfrm-dashboard-widget .gsfrm-feed-not-connected {
		color: #9ca3af;
		font-style: italic;
	}

	.gsfrm-dashboard-widget .gsfrm-connected-feeds-table {
		margin: 0;
		border: 0;
		box-shadow: none;
	}

	.gsfrm-dashboard-widget .gsfrm-connected-feeds-table thead th {
		position: sticky;
		top: 0;
		z-index: 1;
		background: #fff;
	}

	.gsfrm-dashboard-widget .gsfrm-connected-feeds-empty {
		padding: 16px 10px;
		text-align: center;
		color: #6b7280;
	}
</style>
