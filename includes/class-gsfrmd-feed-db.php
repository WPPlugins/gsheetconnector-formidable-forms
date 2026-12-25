<?php

/**
 * Custom feed storage for GSheetConnector for Formidable Forms.
 *
 * Two-table model - the ONLY store for feeds (wp_postmeta is no longer used):
 *   {prefix}gscfrmd_form_feeds   - one row per feed (name, status, timestamps).
 *                                  Its `id` is the feed identity used by every
 *                                  edit URL / AJAX handler / JS data attribute.
 *   {prefix}gscfrmd_gs_settings  - the Google Sheet configuration for that feed.
 *                                  `feed_config` holds the full settings array
 *                                  (JSON); the typed columns mirror the parts
 *                                  the feed list, cron and sort need without a
 *                                  JSON decode.
 *
 * Feeds created before this version lived in wp_postmeta (meta_value sentinel
 * 'gscfrm_form_feeds'). gsfrm_migrate_from_postmeta() copies them into the
 * tables once and deletes the postmeta.
 *
 * A form can also carry a native Formidable "GSheetConnector" Action
 * (frm_form_actions post, post_excerpt 'gsheetconnector') from the Actions &
 * Notifications screen. That card has no execution logic of its own -
 * gsfrm_migrate_from_form_actions() is what makes filling it in actually
 * connect a feed, by copying its sheet_name/sheet_id/tab_name/tab_id into a
 * feed row here (tracked via source_action_id so later edits keep syncing).
 * The link is two-way: save_config() calls sync_config_to_source_action()
 * so editing that same feed from the Form Feeds screen pushes the new
 * values back into the Action card too.
 *
 * @since 2.0.0
 */

if (!defined('ABSPATH')) {
	exit;
}

class GSFRMD_Feed_DB
{
	const SCHEMA_VERSION = '3.0.2';
	const OPT_SCHEMA_VERSION = 'gscfrmd_feed_db_schema_version';
	const OPT_PM_MIGRATED = 'gscfrmd_feed_pm_migrated';
	/** @var self|null */
	private static $instance = null;
	/**
	 * @return self
	 */
	public static function gsfrm_instance()
	{
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * @return string
	 */
	public function gsfrm_feeds_table()
	{
		global $wpdb;
		return $wpdb->prefix . 'gscfrmd_form_feeds';
	}

	/**
	 * @return string
	 */
	public function gsfrm_settings_table()
	{
		global $wpdb;
		return $wpdb->prefix . 'gscfrmd_gs_settings';
	}

	/**
	 * @param string $table
	 * @return bool
	 */
	private function table_exists($table)
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
	}

	/**
	 * Ensure the feed tables exist before allowing any save / migration reads.
	 * If the schema option is stale or the custom tables are missing, reinstall
	 * the schema; otherwise run the postmeta and form-action migration passes.
	 *
	 * @return void
	 */
	public static function gsfrm_maybe_run()
	{
		$feed_db = self::gsfrm_instance();
		if (get_option(self::OPT_SCHEMA_VERSION) !== self::SCHEMA_VERSION || !$feed_db->gsfrm_tables_ready()) {
			$feed_db->gsfrm_install();
		} else {
			$feed_db->gsfrm_migrate_from_postmeta();
			$feed_db->gsfrm_migrate_from_form_actions();
		}
	}

	/**
	 * Public readiness probe for the custom feed tables.
	 *
	 * @return bool
	 */
	public function gsfrm_tables_ready()
	{
		return $this->table_exists($this->gsfrm_feeds_table()) && $this->table_exists($this->gsfrm_settings_table());
	}

	/**
	 * Create / upgrade the custom tables via dbDelta.
	 *
	 * dbDelta is additive - it adds new columns to an existing table without
	 * touching the rows, so no data is lost on upgrade.
	 *
	 * @return bool True when both tables exist afterwards.
	 */
	public function gsfrm_install()
	{
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$feeds_table     = $this->gsfrm_feeds_table();
		$settings_table  = $this->gsfrm_settings_table();

		$feeds_sql = "CREATE TABLE `{$feeds_table}` (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			form_id bigint(20) unsigned NOT NULL,
			feed_name varchar(255) NOT NULL,
			feed_meta_id bigint(20) unsigned DEFAULT 0,
			source_action_id bigint(20) unsigned DEFAULT 0,
			status tinyint(1) DEFAULT 1,
			is_default tinyint(1) DEFAULT 0,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY form_id (form_id),
			KEY feed_name (feed_name),
			KEY feed_meta_id (feed_meta_id),
			KEY source_action_id (source_action_id)
		) {$charset_collate};";

		$settings_sql = "CREATE TABLE `{$settings_table}` (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			form_id bigint(20) unsigned NOT NULL,
			feed_id bigint(20) unsigned NOT NULL,
			feed_config longtext NULL,
			sheet_name varchar(255) DEFAULT '',
			sheet_tab_name varchar(255) DEFAULT '',
			sheet_id longtext NULL,
			tab_id longtext NULL,
			is_manual tinyint(1) DEFAULT 1,
			enable_colors tinyint(1) DEFAULT 0,
			header_color varchar(20) DEFAULT '',
			odd_color varchar(20) DEFAULT '',
			even_color varchar(20) DEFAULT '',
			freeze_header tinyint(1) DEFAULT 0,
			enable_sorting tinyint(1) DEFAULT 0,
			sorting_column varchar(255) DEFAULT '',
			sorting_order varchar(50) DEFAULT '',
			sheet_formatting_header tinyint(1) DEFAULT 0,
			font_styles longtext NULL,
			font_size varchar(10) DEFAULT '',
			font_color varchar(20) DEFAULT '',
			sheet_formatting_row tinyint(1) DEFAULT 0,
			font_styles_row longtext NULL,
			font_size_row varchar(10) DEFAULT '',
			font_color_row varchar(20) DEFAULT '',
			enable_cron tinyint(1) DEFAULT 0,
			schedule_type varchar(50) DEFAULT '',
			auto_option varchar(50) DEFAULT '',
			recurrence_frequency varchar(50) DEFAULT '',
			weekly_day varchar(20) DEFAULT '',
			one_time_date varchar(20) DEFAULT '',
			one_time_time varchar(20) DEFAULT '',
			sheet_headers longtext NULL,
			sheet_header_names longtext NULL,
			created_at datetime DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY form_id (form_id),
			KEY feed_id (feed_id)
		) {$charset_collate};";

		dbDelta($feeds_sql);
		dbDelta($settings_sql);
		$gsfrm_settings_tbl = esc_sql($settings_table);
		if ($this->table_exists($settings_table)) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->query("ALTER TABLE `{$gsfrm_settings_tbl}` MODIFY `is_manual` tinyint(1) DEFAULT 1");
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->query("UPDATE `{$gsfrm_settings_tbl}` SET `is_manual` = 1 WHERE `is_manual` = 0");
		}

		$ok = ($this->table_exists($feeds_table) && $this->table_exists($settings_table) && empty($wpdb->last_error));

		if ($ok) {
			update_option(self::OPT_SCHEMA_VERSION, self::SCHEMA_VERSION, false);
			$this->gsfrm_migrate_from_postmeta();
			$this->gsfrm_migrate_from_form_actions();
		}

		return $ok;
	}
	/**
	 * A single feed row.
	 *
	 * @param int $feed_id gscfrmd_form_feeds.id
	 * @return object|null
	 */
	public function get_feed($feed_id)
	{
		global $wpdb;
		if (!$this->table_exists($this->gsfrm_feeds_table())) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM %i WHERE id = %d", $this->gsfrm_feeds_table(), (int) $feed_id)
		);
	}

	/**
	 * All feed rows for a form (replaces the postmeta meta_value sentinel query).
	 *
	 * @param int $form_id
	 * @return array Row objects from gscfrmd_form_feeds (each has ->id).
	 */
	public function get_feeds_by_form($form_id)
	{
		global $wpdb;

		if (!$this->table_exists($this->gsfrm_feeds_table())) {
			return array();
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (array) $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM %i WHERE form_id = %d ORDER BY id ASC", $this->gsfrm_feeds_table(), (int) $form_id)
		);
	}

	/**
	 * The form id a feed belongs to.
	 *
	 * @param int $feed_id
	 * @return int
	 */
	public function get_form_id($feed_id)
	{
		$feed = $this->get_feed($feed_id);
		return $feed ? (int) $feed->form_id : 0;
	}

	/**
	 * The settings row for a feed.
	 *
	 * @param int $feed_id
	 * @return object|null
	 */
	private function settings_row($feed_id)
	{
		global $wpdb;
		if (!$this->table_exists($this->gsfrm_settings_table())) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM %i WHERE feed_id = %d", $this->gsfrm_settings_table(), (int) $feed_id)
		);
	}

	/**
	 * Decode a JSON column to an array.
	 *
	 * @param mixed $value
	 * @return array
	 */
	private function decode_array($value)
	{
		if (empty($value)) {
			return array();
		}
		$decoded = json_decode($value, true);
		return is_array($decoded) ? $decoded : array();
	}

	/**
	 * The full feed settings array (replaces get_post_meta('gscfrm_form_feeds')).
	 *
	 * @param int $feed_id
	 * @return array
	 */
	public function get_config($feed_id)
	{
		$row = $this->settings_row($feed_id);
		return $row ? $this->decode_array($row->feed_config) : array();
	}

	/**
	 * The "field => 1" enabled-columns map (replaces get_post_meta('gscfrmd_sheet_header')).
	 *
	 * @param int $feed_id
	 * @return array
	 */
	public function get_headers($feed_id)
	{
		$row = $this->settings_row($feed_id);
		return $row ? $this->decode_array($row->sheet_headers) : array();
	}

	/**
	 * The "field => column label" map (replaces get_post_meta('gscfrmd_sheet_header_names')).
	 *
	 * @param int $feed_id
	 * @return array
	 */

	public function get_header_names($feed_id)
	{
		$row = $this->settings_row($feed_id);
		return $row ? $this->decode_array($row->sheet_header_names) : array();
	}

	/**
	 * Header font styles (replaces get_post_meta('gscfrmd_header_font_styles')).
	 *
	 * @param int $feed_id
	 * @return array
	 */
	public function get_header_font_styles($feed_id)
	{
		$row = $this->settings_row($feed_id);
		return $row ? $this->decode_array($row->font_styles) : array();
	}

	/**
	 * Row font styles (replaces get_post_meta('gscfrmd_row_font_styles')).
	 *
	 * @param int $feed_id
	 * @return array
	 */
	public function get_row_font_styles($feed_id)
	{
		$row = $this->settings_row($feed_id);
		return $row ? $this->decode_array($row->font_styles_row) : array();
	}

	/**
	 * All feeds for the dashboard / feed list, newest first, with their sheet.
	 *
	 * @return array Row objects: id, form_id, feed_name, status, created_at,
	 *               sheet_id, tab_id.
	 */
	public function gsfrm_get_feeds()
	{
		global $wpdb;

		$feeds_table    = $this->gsfrm_feeds_table();
		$settings_table = $this->gsfrm_settings_table();

		if (!$this->table_exists($feeds_table)) {
			return array();
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT f.id, f.form_id, f.feed_name, f.status, f.created_at, f.source_action_id,
				        s.sheet_id, s.tab_id, s.sheet_name, s.sheet_tab_name
				 FROM %i f
				 LEFT JOIN %i s ON s.feed_id = f.id
				 ORDER BY f.created_at DESC, f.id DESC",
				$feeds_table,
				$settings_table
			)
		);
	}

	/**
	 * Whether a feed is active. A feed with no row counts as active so a feed
	 * that has never been saved still syncs.
	 *
	 * @param int $feed_id
	 * @return bool
	 */
	public function gsfrm_is_feed_active($feed_id)
	{
		global $wpdb;

		if (!$this->table_exists($this->gsfrm_feeds_table())) {
			return true;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$status = $wpdb->get_var(
			$wpdb->prepare("SELECT status FROM %i WHERE id = %d", $this->gsfrm_feeds_table(), (int) $feed_id)
		);

		return (null === $status) ? true : ((int) $status === 1);
	}

	/**
	 * Compact "connected feeds" table (Form Name | Feed Name | Sheet URL).
	 *
	 * Shared markup for the plugin Dashboard tab and the WordPress dashboard
	 * widget so the two stay in sync GSheetConnector connector.
	 *
	 * @param int $limit Max rows to show (0 = all).
	 * @return string Table HTML.
	 */
	public function render_connected_feeds_table($limit = 0)
	{
		global $wpdb;

		$feeds = $this->gsfrm_get_feeds();
		if ($limit > 0) {
			$feeds = array_slice($feeds, 0, (int) $limit);
		}

		$not_connected = '<span class="gsfrm-feed-not-connected">' . esc_html__('Not connected', 'gsheetconnector-formidable-forms') . '</span>';

		ob_start();
?>
		<table class="widefat striped gsfrm-connected-feeds-table">
			<thead>
				<tr>
					<th><?php esc_html_e('Form Name', 'gsheetconnector-formidable-forms'); ?></th>
					<th><?php esc_html_e('Feed Name', 'gsheetconnector-formidable-forms'); ?></th>
					<th><?php esc_html_e('Sheet URL', 'gsheetconnector-formidable-forms'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if (empty($feeds)) : ?>
					<tr>
						<td colspan="3" class="gsfrm-connected-feeds-empty">
							<?php esc_html_e('No Formidable Forms are connected with Google Sheets.', 'gsheetconnector-formidable-forms'); ?>
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ($feeds as $gsfrm_row) :
						$gsfrm_config    = $this->get_config($gsfrm_row->id);
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
						$gsfrm_form_name = $wpdb->get_var($wpdb->prepare(
							"SELECT name FROM {$wpdb->prefix}frm_forms WHERE id = %d",
							(int) $gsfrm_row->form_id
						));
						$gsfrm_sheet_id   = isset($gsfrm_config['sheet-id']) ? (string) $gsfrm_config['sheet-id'] : '';
						$gsfrm_tab_id     = isset($gsfrm_config['tab-id']) ? (string) $gsfrm_config['tab-id'] : '';
						// "Spreadsheet Name - Tab Name"; the sheet ID stands in for a missing name, and an unknown tab name is left out.
						$gsfrm_sheet_label = implode(' - ', array_filter(array(
							isset($gsfrm_config['sheet-name']) && '' !== trim((string) $gsfrm_config['sheet-name'])
								? trim((string) $gsfrm_config['sheet-name'])
								: $gsfrm_sheet_id,
							isset($gsfrm_config['sheet-tab-name']) ? trim((string) $gsfrm_config['sheet-tab-name']) : '',
						), 'strlen'));
						$gsfrm_edit_url = add_query_arg(array(
							'page'    => 'formidable-form-google-sheet-config',
							'tab'     => 'form_feed_settings',
							'form_id' => (int) $gsfrm_row->form_id,
							'feed_id' => (int) $gsfrm_row->id,
						), admin_url('admin.php'));
					?>
						<tr>
							<td>
								<?php echo $gsfrm_form_name
									? esc_html($gsfrm_form_name)
									: '<span class="gsfrm-feed-not-connected">#' . (int) $gsfrm_row->form_id . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
								?>
							</td>
							<td>
								<a href="<?php echo esc_url($gsfrm_edit_url); ?>"><?php echo esc_html($gsfrm_row->feed_name); ?></a>
							</td>
							<td>
								<?php if ('' !== $gsfrm_sheet_id) : ?>
									<a target="_blank" rel="noopener noreferrer"
										href="<?php echo esc_url('https://docs.google.com/spreadsheets/d/' . rawurlencode($gsfrm_sheet_id) . '/edit#gid=' . rawurlencode($gsfrm_tab_id)); ?>">
										<?php echo esc_html($gsfrm_sheet_label); ?>
									</a>
								<?php else : ?>
									<?php echo $not_connected; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
									?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
<?php
		return ob_get_clean();
	}

	/**
	 * Create a feed (feeds row + empty settings row).
	 *
	 * @param int    $form_id
	 * @param string $feed_name
	 * @return int|WP_Error New feed id, or WP_Error on validation failure.
	 */
	public function create_feed($form_id, $feed_name)
	{
		global $wpdb;

		$form_id   = (int) $form_id;
		$feed_name = trim(sanitize_text_field($feed_name));

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$dupe = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM %i WHERE form_id = %d AND feed_name = %s",
				$this->gsfrm_feeds_table(),
				$form_id,
				$feed_name
			)
		);
		if ($dupe) {
			return new WP_Error('exists', __('Feed name already exists in the list, Please enter unique name of feed.', 'gsheetconnector-formidable-forms'));
		}

		$now = current_time('mysql', true);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->insert(
			$this->gsfrm_feeds_table(),
			array(
				'form_id'    => $form_id,
				'feed_name'  => $feed_name,
				'status'     => 1,
				'is_default' => 0,
				'created_at' => $now,
				'updated_at' => $now,
			),
			array('%d', '%s', '%d', '%d', '%s', '%s')
		);

		$feed_id = (int) $wpdb->insert_id;
		if (!$feed_id) {
			return new WP_Error('db', __('Could not create the feed.', 'gsheetconnector-formidable-forms'));
		}

		$this->ensure_settings_row($feed_id, $form_id);

		return $feed_id;
	}

	/**
	 * Guarantee a settings row exists for a feed; return its id.
	 *
	 * @param int $feed_id
	 * @param int $form_id
	 * @return int settings row id
	 */
	private function ensure_settings_row($feed_id, $form_id = 0)
	{
		global $wpdb;

		if (!$this->table_exists($this->gsfrm_settings_table())) {
			return 0;
		}

		$row = $this->settings_row($feed_id);
		if ($row) {
			return (int) $row->id;
		}

		if (!$form_id) {
			$form_id = $this->get_form_id($feed_id);
		}
		$now = current_time('mysql', true);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->insert(
			$this->gsfrm_settings_table(),
			array(
				'form_id'    => (int) $form_id,
				'feed_id'    => (int) $feed_id,
				// The free connector only supports manual sheet name / id entry.
				'is_manual'  => 1,
				'created_at' => $now,
				'updated_at' => $now,
			),
			array('%d', '%d', '%d', '%s', '%s')
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Persist the full feed settings array (replaces
	 * update_post_meta('gscfrm_form_feeds')). Also refreshes the typed columns.
	 *
	 * @param int   $feed_id
	 * @param array $config
	 * @return bool
	 */
	public function save_config($feed_id, $config)
	{
		global $wpdb;

		$feed_id = (int) $feed_id;
		if (!$feed_id || !$this->table_exists($this->gsfrm_settings_table())) {
			return false;
		}
		$config = is_array($config) ? $config : array();

		$this->ensure_settings_row($feed_id);

		$get = function ($key, $default = '') use ($config) {
			return isset($config[$key]) ? $config[$key] : $default;
		};

		$data = array(
			'feed_config'             => wp_json_encode($config),
			'sheet_name'              => (string) $get('sheet-name'),
			'sheet_tab_name'          => (string) $get('sheet-tab-name'),
			'sheet_id'                => (string) $get('sheet-id'),
			'tab_id'                  => (string) $get('tab-id'),
			'is_manual'               => ($get('manual-field', 'on') === 'on') ? 1 : 0,
			'enable_colors'           => (int) $get('enable_sheet_background_color', 0),
			'header_color'            => (string) $get('header_color'),
			'odd_color'               => (string) $get('odd_color'),
			'even_color'              => (string) $get('even_color'),
			'freeze_header'           => (int) (bool) $get('freeze_header', 0),
			'enable_sorting'          => (int) $get('enable_sheet_sort_formatting_row', 0),
			'sorting_column'          => (string) $get('col_order'),
			'sorting_order'           => (string) $get('order_row'),
			'sheet_formatting_header' => (int) $get('enable_sheet_formatting_header', 0),
			'font_size'               => (string) $get('sheet_formatting_header_font_size', '12'),
			'font_color'              => (string) $get('sheet_formatting_header_font_color', '#000000'),
			'sheet_formatting_row'    => (int) $get('enable_sheet_formatting_row', 0),
			'font_size_row'           => (string) $get('sheet_formatting_row_font_size', '12'),
			'font_color_row'          => (string) $get('sheet_formatting_row_font_color', '#000000'),
			'enable_cron'             => (int) $get('enable_sheet_cron_formatting_row', 0),
			'schedule_type'           => (string) $get('schedule_type'),
			'auto_option'             => (string) $get('auto_option'),
			'recurrence_frequency'    => (string) $get('recurrence_frequency'),
			'weekly_day'              => (string) $get('weekly_day'),
			'one_time_date'           => (string) $get('one_time_date'),
			'one_time_time'           => (string) $get('one_time_time'),
			'updated_at'              => current_time('mysql', true),
		);

		$format = array(
			'%s',
			'%s',
			'%s',
			'%s',
			'%s',
			'%d',
			'%d',
			'%s',
			'%s',
			'%s',
			'%d',
			'%d',
			'%s',
			'%s',
			'%d',
			'%s',
			'%s',
			'%d',
			'%s',
			'%s',
			'%d',
			'%s',
			'%s',
			'%s',
			'%s',
			'%s',
			'%s',
			'%s',
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$this->gsfrm_settings_table(),
			$data,
			array('feed_id' => $feed_id),
			$format,
			array('%d')
		);
		$this->touch_feed($feed_id);

		if (false !== $updated) {
			$this->sync_config_to_source_action($feed_id, $config);
		}

		return $updated !== false;
	}

	/**
	 * The other half of the two-way link with a native Formidable
	 * "GSheetConnector" Action: gsfrm_migrate_from_form_actions() copies an
	 * action's values into the feed it created (source_action_id); this does
	 * the reverse, so editing that same feed here (Form Feeds screen) also
	 * updates what the Action card shows. A feed with no source_action_id
	 * (created independently, not via an action) is untouched.
	 *
	 * @param int   $feed_id
	 * @param array $config Same shape save_config() receives (sheet-name, sheet-id, sheet-tab-name, tab-id, ...).
	 * @return void
	 */
	private function sync_config_to_source_action($feed_id, $config)
	{
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$action_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT source_action_id FROM %i WHERE id = %d",
				$this->gsfrm_feeds_table(),
				(int) $feed_id
			)
		);

		if (!$action_id) {
			return;
		}

		$action_post = get_post($action_id);
		if (
			!$action_post
			|| 'frm_form_actions' !== $action_post->post_type
			|| 'gsheetconnector' !== $action_post->post_excerpt
		) {
			return;
		}

		$content = json_decode((string) $action_post->post_content, true);
		if (!is_array($content)) {
			$content = array();
		}

		$content['sheet_name'] = isset($config['sheet-name']) ? (string) $config['sheet-name'] : '';
		$content['sheet_id']   = isset($config['sheet-id']) ? (string) $config['sheet-id'] : '';
		$content['tab_name']   = isset($config['sheet-tab-name']) ? (string) $config['sheet-tab-name'] : '';
		$content['tab_id']     = isset($config['tab-id']) ? (string) $config['tab-id'] : '';

		wp_update_post(array(
			'ID'           => $action_id,
			'post_content' => wp_slash(wp_json_encode($content)),
		));

		if (class_exists('FrmFormAction')) {
			FrmFormAction::clear_cache();
		}
	}

	/**
	 * Persist the enabled-columns map + column labels (replaces
	 * update_post_meta('gscfrmd_sheet_header' / '..._names')).
	 *
	 * @param int   $feed_id
	 * @param array $headers
	 * @param array $header_names
	 * @return void
	 */
	public function save_headers($feed_id, $headers, $header_names)
	{
		global $wpdb;

		$feed_id = (int) $feed_id;
		if (!$feed_id || !$this->table_exists($this->gsfrm_settings_table())) {
			return;
		}

		$this->ensure_settings_row($feed_id);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$this->gsfrm_settings_table(),
			array(
				'sheet_headers'      => wp_json_encode(is_array($headers) ? $headers : array()),
				'sheet_header_names' => wp_json_encode(is_array($header_names) ? $header_names : array()),
				'updated_at'         => current_time('mysql', true),
			),
			array('feed_id' => $feed_id),
			array('%s', '%s', '%s'),
			array('%d')
		);
		$this->touch_feed($feed_id);
	}

	/**
	 * Persist header / row font styles (replaces
	 * update_post_meta('gscfrmd_header_font_styles' / 'gscfrmd_row_font_styles')).
	 *
	 * @param int   $feed_id
	 * @param array $header_styles
	 * @param array $row_styles
	 * @return void
	 */
	public function save_font_styles($feed_id, $header_styles, $row_styles)
	{
		global $wpdb;

		$feed_id = (int) $feed_id;
		if (!$feed_id || !$this->table_exists($this->gsfrm_settings_table())) {
			return;
		}

		$this->ensure_settings_row($feed_id);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$this->gsfrm_settings_table(),
			array(
				'font_styles'     => wp_json_encode(is_array($header_styles) ? $header_styles : array()),
				'font_styles_row' => wp_json_encode(is_array($row_styles) ? $row_styles : array()),
				'updated_at'      => current_time('mysql', true),
			),
			array('feed_id' => $feed_id),
			array('%s', '%s', '%s'),
			array('%d')
		);
		$this->touch_feed($feed_id);
	}

	/**
	 * Bump the feed row's updated_at.
	 *
	 * @param int $feed_id
	 * @return void
	 */
	private function touch_feed($feed_id)
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$this->gsfrm_feeds_table(),
			array('updated_at' => current_time('mysql', true)),
			array('id' => (int) $feed_id),
			array('%s'),
			array('%d')
		);
	}

	/**
	 * Remove a feed + its settings.
	 *
	 * If the feed was synced in from a native Formidable "GSheetConnector"
	 * Action (source_action_id set - see gsfrm_migrate_from_form_actions()),
	 * that Action card is deleted too. Otherwise gsfrm_migrate_from_form_actions()
	 * would simply recreate this feed row the next time it runs, making the
	 * delete look like it did nothing.
	 *
	 * @param int $feed_id gscfrmd_form_feeds.id
	 * @return void
	 */
	public function delete_feed($feed_id)
	{
		global $wpdb;

		$feed_id = (int) $feed_id;
		if (!$feed_id || !$this->table_exists($this->gsfrm_feeds_table())) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$action_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT source_action_id FROM %i WHERE id = %d",
				$this->gsfrm_feeds_table(),
				$feed_id
			)
		);

		if ($action_id) {
			$action_post = get_post($action_id);
			if (
				$action_post
				&& 'frm_form_actions' === $action_post->post_type
				&& 'gsheetconnector' === $action_post->post_excerpt
			) {
				// Delete the linked Action card on the form's Actions & Notifications
				// screen too, not just our copy of it, so it can't resync back.
				wp_delete_post($action_id, true);
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete($this->gsfrm_settings_table(), array('feed_id' => $feed_id), array('%d'));
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete($this->gsfrm_feeds_table(), array('id' => $feed_id), array('%d'));
	}

	/**
	 * Rename a feed.
	 *
	 * @param int    $feed_row_id
	 * @param string $new_name
	 * @return true|WP_Error
	 */
	public function gsfrm_rename($feed_row_id, $new_name)
	{
		global $wpdb;

		$feeds_table = $this->gsfrm_feeds_table();
		$new_name    = trim(sanitize_text_field($new_name));

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare("SELECT id, form_id FROM %i WHERE id = %d", $feeds_table, (int) $feed_row_id)
		);
		if (!$row) {
			return new WP_Error('not_found', __('Feed not found.', 'gsheetconnector-formidable-forms'));
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$dupe = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM %i WHERE form_id = %d AND feed_name = %s AND id != %d",
				$feeds_table,
				(int) $row->form_id,
				$new_name,
				(int) $row->id
			)
		);
		if ($dupe) {
			return new WP_Error('exists', __('A feed with this name already exists. Please choose another name.', 'gsheetconnector-formidable-forms'));
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$feeds_table,
			array('feed_name' => $new_name, 'updated_at' => current_time('mysql', true)),
			array('id' => (int) $row->id),
			array('%s', '%s'),
			array('%d')
		);

		return true;
	}

	/**
	 * Set a feed's active/inactive status.
	 *
	 * @param int $feed_row_id
	 * @param int $status 0 or 1
	 * @return bool
	 */
	public function gsfrm_set_status($feed_row_id, $status)
	{
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$this->gsfrm_feeds_table(),
			array('status' => ($status ? 1 : 0), 'updated_at' => current_time('mysql', true)),
			array('id' => (int) $feed_row_id),
			array('%d', '%s'),
			array('%d')
		);

		return false !== $updated;
	}

	/**
	 * Copy every 'gscfrm_form_feeds' postmeta feed into the tables, reschedule
	 * its cron, then delete the postmeta. Idempotent, and finishes the job even
	 * if the flag was set but postmeta rows remain.
	 *
	 * @return void
	 */

	public function gsfrm_migrate_from_postmeta()
	{
		global $wpdb;

		if (!$this->table_exists($this->gsfrm_feeds_table()) || !$this->table_exists($this->gsfrm_settings_table())) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		$pm_feeds = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_id, post_id, meta_key FROM {$wpdb->postmeta} WHERE meta_value = %s ORDER BY meta_id ASC",
				'gscfrm_form_feeds'
			)
		);

		if (empty($pm_feeds)) {
			update_option(self::OPT_PM_MIGRATED, 1, false);
			return;
		}

		$id_map = array();

		foreach ($pm_feeds as $pm) {
			$old_meta_id = (int) $pm->meta_id;
			$form_id     = (int) $pm->post_id;
			$feed_name   = sanitize_text_field($pm->meta_key);

			// Idempotency: reuse the row if this feed was already migrated.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$new_feed_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM %i WHERE feed_meta_id = %d",
					$this->gsfrm_feeds_table(),
					$old_meta_id
				)
			);

			// Settings + headers live on a "post" whose id == the registration meta_id.
			// The free connector stores the sheet-settings array under
			// 'gscfrm_form_feeds_sheet_settings' (Pro used 'gscfrm_form_feeds').
			$config = get_post_meta($old_meta_id, 'gscfrm_form_feeds_sheet_settings', true);
			if (empty($config)) {
				$config = get_post_meta($old_meta_id, 'gscfrm_form_feeds', true);
			}
			$config       = is_array($config) ? $config : array();
			$headers      = get_post_meta($old_meta_id, 'gscfrmd_sheet_header', true);
			$header_names = get_post_meta($old_meta_id, 'gscfrmd_sheet_header_names', true);

			$header_styles = get_post_meta($old_meta_id, 'gscele_header_font_styles', true);
			if (empty($header_styles)) {
				$header_styles = get_post_meta($old_meta_id, 'gscfrmd_header_font_styles', true);
			}
			$row_styles = get_post_meta($old_meta_id, 'gscele_row_font_styles', true);
			if (empty($row_styles)) {
				$row_styles = get_post_meta($old_meta_id, 'gscfrmd_row_font_styles', true);
			}

			if (!$new_feed_id) {
				$now = current_time('mysql', true);
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->insert(
					$this->gsfrm_feeds_table(),
					array(
						'form_id'      => $form_id,
						'feed_name'    => $feed_name,
						'feed_meta_id' => $old_meta_id,
						'status'       => 1,
						'is_default'   => 0,
						'created_at'   => $now,
						'updated_at'   => $now,
					),
					array('%d', '%s', '%d', '%d', '%d', '%s', '%s')
				);
				$new_feed_id = (int) $wpdb->insert_id;

				// Seed the settings + headers only when the feed row is first
				// created, so repeat passes are pure SELECTs (no writes).
				if ($new_feed_id) {
					$this->ensure_settings_row($new_feed_id, $form_id);
					$this->save_config($new_feed_id, $config);
					$this->save_headers($new_feed_id, is_array($headers) ? $headers : array(), is_array($header_names) ? $header_names : array());
					$this->save_font_styles($new_feed_id, is_array($header_styles) ? $header_styles : array(), is_array($row_styles) ? $row_styles : array());
				}
			}
			if (!$new_feed_id) {
				continue;
			}

			$id_map[$old_meta_id] = $new_feed_id;
		}

		// Let the main class re-key scheduled crons (old arg = meta_id -> new id).
		if (!empty($id_map)) {
			do_action('gscfrmd_feeds_migrated', $id_map);
		}

		// NOTE: the postmeta feed rows are intentionally NOT deleted here. The
		// free connector's feed list / editor / sync still read from postmeta,
		// so both stores are kept in sync until the UI is switched over. The
		// `feed_meta_id` column links each table row back to its postmeta id,
		// and this pass is idempotent.

		update_option(self::OPT_PM_MIGRATED, 1, false);
	}

	/**
	 * Sync every native Formidable "GSheetConnector" Action (Actions &
	 * Notifications screen, frm_form_actions post with post_excerpt
	 * 'gsheetconnector') into a feed row here. That Action card has no
	 * execution logic of its own, so without this pass filling in its Sheet
	 * Name/ID/Tab Name/ID fields and clicking Update would save the values but
	 * never actually connect anything.
	 *
	 * One feed is created per action post (tracked via source_action_id for
	 * idempotency) the first time it has all four fields filled in; on every
	 * later run its config is refreshed from the action's current values, so
	 * edits made on the Actions screen keep propagating. Feeds created
	 * independently via the Form Feeds / edit-feed screen are never touched -
	 * only feeds this method itself created are kept in sync.
	 *
	 * @return void
	 */
	public function gsfrm_migrate_from_form_actions()
	{
		global $wpdb;

		if (!$this->table_exists($this->gsfrm_feeds_table()) || !$this->table_exists($this->gsfrm_settings_table())) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$action_posts = $wpdb->get_results(
			"SELECT ID, post_title, menu_order, post_content FROM {$wpdb->posts}
			 WHERE post_type = 'frm_form_actions' AND post_excerpt = 'gsheetconnector' AND post_status = 'publish'"
		);

		if (empty($action_posts)) {
			return;
		}

		foreach ($action_posts as $action_post) {
			$content = json_decode((string) $action_post->post_content, true);
			if (!is_array($content)) {
				continue;
			}

			$sheet_name = isset($content['sheet_name']) ? trim((string) $content['sheet_name']) : '';
			$sheet_id   = isset($content['sheet_id']) ? trim((string) $content['sheet_id']) : '';
			$tab_name   = isset($content['tab_name']) ? trim((string) $content['tab_name']) : '';
			$tab_id     = isset($content['tab_id']) ? trim((string) $content['tab_id']) : '';

			if ('' === $sheet_name || '' === $sheet_id || '' === $tab_name || '' === $tab_id) {
				continue; // Action exists but isn't fully configured yet.
			}

			$form_id   = (int) $action_post->menu_order;
			$action_id = (int) $action_post->ID;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$feed_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM %i WHERE source_action_id = %d",
					$this->gsfrm_feeds_table(),
					$action_id
				)
			);

			if (!$feed_id) {
				$feed_label = $action_post->post_title ? $action_post->post_title : 'GSheetConnector';
				$created    = $this->create_feed($form_id, $feed_label . ' (Action #' . $action_id . ')');
				if (is_wp_error($created)) {
					continue;
				}
				$feed_id = (int) $created;

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$this->gsfrm_feeds_table(),
					array('source_action_id' => $action_id),
					array('id' => $feed_id),
					array('%d'),
					array('%d')
				);
			}

			$this->save_config($feed_id, array(
				'sheet-name'     => $sheet_name,
				'sheet-id'       => $sheet_id,
				'sheet-tab-name' => $tab_name,
				'tab-id'         => $tab_id,
				'manual-field'   => 'on',
			));
		}
	}
}
