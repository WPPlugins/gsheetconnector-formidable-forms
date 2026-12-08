<?php

/**
 * Entries Dashboard analytics (stat cards + charts) for Formidable Forms entries.
 *
 * "Entries Over Time" line chart, with a form filter. Everything is limited
 * to the last 30 days.
 *
 * @since 2.1.1
 */

if (!defined('ABSPATH')) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

class GSFRMD_Entries_Analytics
{
	/**
	 * Number of days (including today) every figure on the dashboard covers.
	 */
	const DAYS = 30;

	const NONCE_ACTION = 'gsfrmd-dashboard-stats';

	/**
	 * Hook the AJAX endpoint (called once, at the bottom of this file).
	 */
	public static function gsfrm_init()
	{
		add_action('wp_ajax_gsfrmd_dashboard_stats_query', array(__CLASS__, 'gsfrm_dashboard_stats_query'));
	}

	/**
	 * Formidable entries table name.
	 */
	private static function table()
	{
		global $wpdb;
		return $wpdb->prefix . 'frm_items';
	}

	/**
	 * Whether the Formidable entries table exists.
	 */
	private static function table_exists()
	{
		global $wpdb;
		$table = self::table();
		return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table;
	}

	/**
	 * First day (site timezone, Y-m-d) of the 31-day window.
	 */
	private static function start_day()
	{
		return gmdate('Y-m-d', strtotime('-' . (self::DAYS - 1) . ' days', strtotime(current_time('Y-m-d'))));
	}

	/**
	 * @param int $form_id 0 = every form.
	 * @return array{all:int,submitted:int,draft:int}
	 */
	public static function gsfrm_get_status_counts($form_id = 0)
	{
		global $wpdb;

		$counts = array('all' => 0, 'submitted' => 0, 'draft' => 0);
		if (!self::table_exists()) {
			return $counts;
		}

		$table = self::table();
		$start_date = get_gmt_from_date(self::start_day() . ' 00:00:00');
		if ((int) $form_id > 0) {
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the trusted WordPress prefix.
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter 
				$wpdb->prepare(
					"SELECT is_draft, COUNT(*) AS c FROM {$table} WHERE created_at >= %s AND form_id = %d GROUP BY is_draft",
					$start_date,
					(int) $form_id
				),
				OBJECT
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the trusted WordPress prefix.
			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
				$wpdb->prepare(
					"SELECT is_draft, COUNT(*) AS c FROM {$table} WHERE created_at >= %s GROUP BY is_draft",
					$start_date
				),
				OBJECT
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		foreach ((array) $rows as $row) {
			$counts['all'] += (int) $row->c;
			if (1 === (int) $row->is_draft) {
				$counts['draft'] += (int) $row->c;
			}
		}
		$counts['submitted'] = max(0, $counts['all'] - $counts['draft']);

		return $counts;
	}

	/**
	 * @param int $form_id 0 = every form.
	 * @return int
	 */
	public static function gsfrm_get_new_today_count($form_id = 0)
	{
		global $wpdb;

		if (!self::table_exists()) {
			return 0;
		}

		$table = self::table();
		$start_date = get_gmt_from_date(current_time('Y-m-d') . ' 00:00:00');
		if ((int) $form_id > 0) {
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the trusted WordPress prefix.
			return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$table} WHERE created_at >= %s AND form_id = %d",
					$start_date,
					(int) $form_id
				)
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the trusted WordPress prefix.
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE created_at >= %s",
				$start_date
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Forms for the "Form" filter, each with its entry count in the window.
	 *
	 * @return array<int, array{id:int,title:string,count:int}>
	 */
	public static function gsfrm_get_forms_with_entries()
	{
		global $wpdb;

		if (!self::table_exists()) {
			return array();
		}

		$table = self::table();
		// Table names are derived from trusted WordPress prefixes and cannot use SQL placeholders.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->prepare(
				"SELECT f.id, f.name, COUNT(i.id) AS total
				FROM {$wpdb->prefix}frm_forms f
				LEFT JOIN {$table} i ON i.form_id = f.id AND i.created_at >= %s
				WHERE f.status = 'published' AND f.is_template = 0 AND f.parent_form_id = 0
				GROUP BY f.id, f.name
				ORDER BY f.name ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				get_gmt_from_date(self::start_day() . ' 00:00:00')
			),
			OBJECT
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$forms = array();
		foreach ((array) $rows as $row) {
			$forms[] = array(
				'id'    => (int) $row->id,
				'title' => '' !== (string) $row->name ? $row->name : '#' . (int) $row->id,
				'count' => (int) $row->total,
			);
		}
		return $forms;
	}

	/**
	 * Entries per day for the last 31 days (days without entries are 0).
	 *
	 * @param int $form_id 0 = every form.
	 * @return array{labels:array,values:array}
	 */
	public static function gsfrm_get_daily_counts($form_id = 0)
	{
		global $wpdb;

		$counts = array();
		if (self::table_exists()) {
			$table  = self::table();
			$offset = (int) wp_timezone()->getOffset(new DateTimeImmutable('now'));
			$start_date = get_gmt_from_date(self::start_day() . ' 00:00:00');
			if ((int) $form_id > 0) {
				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the trusted WordPress prefix.
				$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
					$wpdb->prepare(
						"SELECT DATE(DATE_ADD(created_at, INTERVAL %d SECOND)) AS d, COUNT(*) AS c FROM {$table} WHERE created_at >= %s AND form_id = %d GROUP BY d",
						$offset,
						$start_date,
						(int) $form_id
					),
					OBJECT
				);
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			} else {
				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the trusted WordPress prefix.
				$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
					$wpdb->prepare(
						"SELECT DATE(DATE_ADD(created_at, INTERVAL %d SECOND)) AS d, COUNT(*) AS c FROM {$table} WHERE created_at >= %s GROUP BY d",
						$offset,
						$start_date
					),
					OBJECT
				);
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			foreach ((array) $rows as $row) {
				$counts[$row->d] = (int) $row->c;
			}
		}

		$labels = array();
		$values = array();
		$start  = self::start_day();
		for ($i = 0; $i < self::DAYS; $i++) {
			$day      = gmdate('Y-m-d', strtotime("+{$i} days", strtotime($start)));
			$labels[] = mysql2date('M j', $day);
			$values[] = isset($counts[$day]) ? $counts[$day] : 0;
		}

		return array('labels' => $labels, 'values' => $values);
	}

	/**
	 * Entries per form name (30-day window) for the pie chart. A selected form
	 * shows only that form; forms without entries are skipped.
	 *
	 * @param int $form_id 0 = every form.
	 * @return array{labels:array,values:array}
	 */
	private static function gsfrm_get_form_pie($form_id)
	{
		$labels = array();
		$values = array();
		foreach (self::gsfrm_get_forms_with_entries() as $form) {
			if ($form['count'] < 1 || ((int) $form_id > 0 && $form['id'] !== (int) $form_id)) {
				continue;
			}
			$labels[] = $form['title'];
			$values[] = $form['count'];
		}
		return array('labels' => $labels, 'values' => $values);
	}

	/**
	 * Stat counts + chart data for one form (0 = all forms).
	 *
	 * @param int $form_id Form id.
	 * @return array
	 */
	private static function gsfrm_get_dashboard_data($form_id)
	{
		$status = self::gsfrm_get_status_counts($form_id);
		$series = self::gsfrm_get_daily_counts($form_id);

		return array(
			'total'     => $status['all'],
			'new_today' => self::gsfrm_get_new_today_count($form_id),
			'pie'       => self::gsfrm_get_form_pie($form_id),
			'labels'    => $series['labels'],
			'values'    => $series['values'],
		);
	}

	/**
	 * AJAX: stat counts + chart data for the Form filter.
	 */
	public static function gsfrm_dashboard_stats_query()
	{
		check_ajax_referer(self::NONCE_ACTION, 'security');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-formidable-forms')));
		}

		$form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;

		wp_send_json_success(self::gsfrm_get_dashboard_data($form_id));
	}

	/**
	 * Render the full "Entries Dashboard" block (header, form filter, stat cards, charts).
	 */
	public static function gsfrm_render_entries_dashboard()
	{
		$data     = self::gsfrm_get_dashboard_data(0);
		$forms    = self::gsfrm_get_forms_with_entries();
		$base_url  = admin_url('admin.php?page=formidable-entries');

		$payload = wp_json_encode(array_merge($data, array(
			'i18n' => array(
				'entries'   => __('Entries', 'gsheetconnector-formidable-forms'),
				'total'     => __('Total', 'gsheetconnector-formidable-forms'),
				'noEntries' => __('No entries', 'gsheetconnector-formidable-forms'),
			),
		)));

		$cards = array(
			array('total', 'gsfrm-stat-icon-total', 'dashicons-list-view', __('Total Entries', 'gsheetconnector-formidable-forms'), $data['total']),
			array('new-today', 'gsfrm-stat-icon-new', 'dashicons-plus-alt2', __('New Today', 'gsheetconnector-formidable-forms'), $data['new_today']),
		);
?>
		<div class="welcome-wrapper w-100 mb-30 mt-30">
			<div class="gsfrm-entries-dashboard">
				<div class="welcome-heading mb-20">
					<span><?php esc_html_e('Entries Dashboard', 'gsheetconnector-formidable-forms'); ?></span>
				</div>
				<div class="gsfrm-filter-form mb-20">
					<label for="gsfrm-entries-filter-form"><?php esc_html_e('Form', 'gsheetconnector-formidable-forms'); ?></label>
					<select id="gsfrm-entries-filter-form" class="gsc-select">
						<option value="0">
							<?php
							/* translators: %s: total entry count across every form. */
							echo esc_html(sprintf(__('All Forms (%s)', 'gsheetconnector-formidable-forms'), number_format_i18n($data['total'])));
							?>
						</option>
						<?php foreach ($forms as $form) : ?>
							<option value="<?php echo esc_attr($form['id']); ?>">
								<?php
								/* translators: 1: form title, 2: entry count. */
								echo esc_html(sprintf(__('%1$s (%2$s)', 'gsheetconnector-formidable-forms'), $form['title'], number_format_i18n($form['count'])));
								?>
							</option>
						<?php endforeach; ?>
					</select>
					<span id="gsfrm-entries-loader" class="loading d-none" aria-hidden="true"></span>
				</div>

				<input type="hidden" id="gsfrm-dashboard-stats-nonce" value="<?php echo esc_attr(wp_create_nonce(self::NONCE_ACTION)); ?>">

				<div class="gsfrm-stat-grid mb-30">
					<?php foreach ($cards as $card) : ?>
						<div class="gsfrm-stat-card">
							<div class="gsfrm-stat-icon <?php echo esc_attr($card[1]); ?>">
								<span class="dashicons <?php echo esc_attr($card[2]); ?>"></span>
							</div>
							<div class="gsfrm-stat-body">
								<div class="gsfrm-stat-label"><?php echo esc_html($card[3]); ?></div>
								<div class="gsfrm-stat-number" id="gsfrm-stat-<?php echo esc_attr($card[0]); ?>"><?php echo esc_html(number_format_i18n($card[4])); ?></div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="gsfrm-chart-grid mb-30">
					<div class="gsfrm-chart-card inner-wrap p-20">
						<div class="d-flex justify-between align-center flex-wrap gap-10 mb-20">
							<div class="para-heading fw-600">
								<?php
								/* translators: %d: number of days the chart covers. */
								echo esc_html(sprintf(__('Entries Over Time (Last %d Days)', 'gsheetconnector-formidable-forms'), self::DAYS));
								?>
							</div>
						</div>
						<div class="gsfrm-chart-canvas-wrap">
							<canvas id="gsfrm-entries-line-chart" height="110"></canvas>
							<div class="gsfrm-chart-loading" id="gsfrm-line-chart-loading" aria-hidden="true"><span class="gsfrm-chart-spinner"></span></div>
						</div>
					</div>
					<div class="gsfrm-chart-card gsfrm-chart-card-pie inner-wrap p-20">
						<div class="d-flex justify-between align-center flex-wrap gap-10 mb-20">
							<div class="para-heading fw-600"><?php esc_html_e('Entries by Form', 'gsheetconnector-formidable-forms'); ?></div>
						</div>
						<div class="gsfrm-chart-canvas-wrap">
							<canvas id="gsfrm-entries-status-chart" height="180"></canvas>
							<div class="gsfrm-chart-loading" id="gsfrm-pie-chart-loading" aria-hidden="true"><span class="gsfrm-chart-spinner"></span></div>
						</div>
					</div>
				</div>

				<script type="application/json" id="gsfrm-status-chart-data">
					<?php echo $payload; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode() output. 
					?>
				</script>

				<div class="text-right">
					<a href="<?php echo esc_url($base_url); ?>" target="_blank" class="button gsfrm-view-all-entries"><?php esc_html_e('View All Entries', 'gsheetconnector-formidable-forms'); ?></a>
				</div>
			</div>
		</div>
<?php
	}
}

GSFRMD_Entries_Analytics::gsfrm_init();
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared