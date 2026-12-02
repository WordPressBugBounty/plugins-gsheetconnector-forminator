<?php

/**
 * Entries Dashboard analytics (stat cards + charts) for Forminator entries.
 *
 * "Entries Over Time" line chart and "Entries by Form" doughnut, with a form
 * filter. Everything is limited to the last 30 days.
 *
 * @since 2.0.2
 */

if (!defined('ABSPATH')) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.NamingConventions.PrefixAllGlobals
class GS_FORMNTR_Entries_Analytics
{
	/**
	 * Number of days (including today) every figure on the dashboard covers.
	 */
	const DAYS = 30;

	const NONCE_ACTION = 'gsfrmn-dashboard-stats';

	/**
	 * Hook the AJAX endpoint (called once, at the bottom of this file).
	 */
	public static function init()
	{
		add_action('wp_ajax_gsfrmn_dashboard_stats_query', array(__CLASS__, 'dashboard_stats_query'));
	}

	/**
	 * Forminator entries table name.
	 */
	private static function table()
	{
		global $wpdb;
		return $wpdb->prefix . 'frmt_form_entry';
	}

	/**
	 * Whether the Forminator entries table exists.
	 */
	private static function table_exists()
	{
		global $wpdb;
		$table = self::table();
		return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table;
	}

	/**
	 * First day (site timezone, Y-m-d) of the window.
	 */
	private static function start_day()
	{
		return gmdate('Y-m-d', strtotime('-' . (self::DAYS - 1) . ' days', strtotime(current_time('Y-m-d'))));
	}

	/**
	 * Shared WHERE clause: top-level, non-spam form entries, optionally for one form.
	 *
	 * @param int $form_id 0 = every form.
	 * @return string Prepared SQL fragment (no leading WHERE).
	 */
	private static function where($form_id)
	{
		global $wpdb;
		$sql = "entry_type = 'custom-forms' AND is_spam = 0";
		if ((int) $form_id > 0) {
			$sql .= $wpdb->prepare(' AND form_id = %d', (int) $form_id);
		}
		return $sql;
	}

	/**
	 * Entries in the last 30 days.
	 *
	 * @param int $form_id 0 = every form.
	 * @return int
	 */
	public static function get_total_count($form_id = 0)
	{
		global $wpdb;

		if (!self::table_exists()) {
			return 0;
		}

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . self::table() . ' WHERE ' . self::where($form_id) . ' AND date_created >= %s',
				self::start_day() . ' 00:00:00'
			)
		);
	}

	/**
	 * @param int $form_id 0 = every form.
	 * @return int
	 */
	public static function get_new_today_count($form_id = 0)
	{
		global $wpdb;

		if (!self::table_exists()) {
			return 0;
		}

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . self::table() . ' WHERE ' . self::where($form_id) . ' AND date_created >= %s',
				current_time('Y-m-d') . ' 00:00:00'
			)
		);
	}

	/**
	 * Forms for the "Form" filter, each with its entry count in the window.
	 *
	 * @return array<int, array{id:int,title:string,count:int}>
	 */
	public static function get_forms_with_entries()
	{
		global $wpdb;

		if (!self::table_exists()) {
			return array();
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT f.ID AS id, f.post_title AS name, COUNT(s.entry_id) AS total
				FROM {$wpdb->posts} f
				LEFT JOIN " . self::table() . " s ON s.form_id = f.ID AND s.entry_type = 'custom-forms' AND s.is_spam = 0 AND s.date_created >= %s
				WHERE f.post_type = 'forminator_forms' AND f.post_status = 'publish'
				GROUP BY f.ID, f.post_title
				ORDER BY f.post_title ASC",
				self::start_day() . ' 00:00:00'
			),
			OBJECT
		);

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
	 * Entries per day for the last 30 days (days without entries are 0).
	 *
	 * @param int $form_id 0 = every form.
	 * @return array{labels:array,values:array}
	 */
	public static function get_daily_counts($form_id = 0)
	{
		global $wpdb;

		$counts = array();
		if (self::table_exists()) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT DATE(date_created) AS d, COUNT(*) AS c FROM ' . self::table() . ' WHERE ' . self::where($form_id) . ' AND date_created >= %s GROUP BY d',
					self::start_day() . ' 00:00:00'
				),
				OBJECT
			);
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
	 * Entries per form name (30-day window) for the doughnut chart. A selected
	 * form shows only that form; forms without entries are skipped.
	 *
	 * @param int $form_id 0 = every form.
	 * @return array{labels:array,values:array}
	 */
	private static function get_form_pie($form_id)
	{
		$labels = array();
		$values = array();
		foreach (self::get_forms_with_entries() as $form) {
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
	private static function get_dashboard_data($form_id)
	{
		$series = self::get_daily_counts($form_id);

		return array(
			'total'     => self::get_total_count($form_id),
			'new_today' => self::get_new_today_count($form_id),
			'pie'       => self::get_form_pie($form_id),
			'labels'    => $series['labels'],
			'values'    => $series['values'],
		);
	}

	/**
	 * AJAX: stat counts + chart data for the Form filter.
	 */
	public static function dashboard_stats_query()
	{
		check_ajax_referer(self::NONCE_ACTION, 'security');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-forminator')));
		}

		$form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;

		wp_send_json_success(self::get_dashboard_data($form_id));
	}

	/**
	 * Render the full "Entries Dashboard" block (header, form filter, stat cards, charts).
	 */
	public static function render_entries_dashboard()
	{
		$data     = self::get_dashboard_data(0);
		$forms    = self::get_forms_with_entries();
		$base_url = admin_url('admin.php?page=forminator-entries');

		$payload = wp_json_encode(array_merge($data, array(
			'i18n' => array(
				'entries'   => __('Entries', 'gsheetconnector-forminator'),
				'total'     => __('Total', 'gsheetconnector-forminator'),
				'noEntries' => __('No entries', 'gsheetconnector-forminator'),
			),
		)));

		$cards = array(
			array('total', 'gsfrmn-stat-icon-total', 'dashicons-list-view', __('Total Entries', 'gsheetconnector-forminator'), $data['total']),
			array('new-today', 'gsfrmn-stat-icon-new', 'dashicons-plus-alt2', __('New Today', 'gsheetconnector-forminator'), $data['new_today']),
		);
?>
		<div class="welcome-wrapper w-100 mb-30 mt-30">
			<div class="gsfrmn-entries-dashboard">
				<div class="welcome-heading mb-20">
					<span><?php esc_html_e('Submissions Dashboard', 'gsheetconnector-forminator'); ?></span>
				</div>
				<div class="gsfrmn-filter-form mb-20">
					<label for="gsfrmn-entries-filter-form"><?php esc_html_e('Form', 'gsheetconnector-forminator'); ?></label>
					<select id="gsfrmn-entries-filter-form" class="gsc-select">
						<option value="0">
							<?php
							/* translators: %s: total entry count across every form. */
							echo esc_html(sprintf(__('All Forms (%s)', 'gsheetconnector-forminator'), number_format_i18n($data['total'])));
							?>
						</option>
						<?php foreach ($forms as $form) : ?>
							<option value="<?php echo esc_attr($form['id']); ?>">
								<?php
								/* translators: 1: form title, 2: entry count. */
								echo esc_html(sprintf(__('%1$s (%2$s)', 'gsheetconnector-forminator'), $form['title'], number_format_i18n($form['count'])));
								?>
							</option>
						<?php endforeach; ?>
					</select>
					<span id="gsfrmn-entries-loader" class="loading d-none" aria-hidden="true"></span>
				</div>

				<input type="hidden" id="gsfrmn-dashboard-stats-nonce" value="<?php echo esc_attr(wp_create_nonce(self::NONCE_ACTION)); ?>">

				<div class="gsfrmn-stat-grid mb-30">
					<?php foreach ($cards as $card) : ?>
						<div class="gsfrmn-stat-card">
							<div class="gsfrmn-stat-icon <?php echo esc_attr($card[1]); ?>">
								<span class="dashicons <?php echo esc_attr($card[2]); ?>"></span>
							</div>
							<div class="gsfrmn-stat-body">
								<div class="gsfrmn-stat-label"><?php echo esc_html($card[3]); ?></div>
								<div class="gsfrmn-stat-number" id="gsfrmn-stat-<?php echo esc_attr($card[0]); ?>"><?php echo esc_html(number_format_i18n($card[4])); ?></div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="gsfrmn-chart-grid mb-30">
					<div class="gsfrmn-chart-card inner-wrap p-20">
						<div class="d-flex justify-between align-center flex-wrap gap-10 mb-20">
							<div class="para-heading fw-600">
								<?php
								/* translators: %d: number of days the chart covers. */
								echo esc_html(sprintf(__('Submissions Over Time (Last %d Days)', 'gsheetconnector-forminator'), self::DAYS));
								?>
							</div>
						</div>
						<div class="gsfrmn-chart-canvas-wrap">
							<canvas id="gsfrmn-entries-line-chart" height="110"></canvas>
							<div class="gsfrmn-chart-loading" id="gsfrmn-line-chart-loading" aria-hidden="true"><span class="gsfrmn-chart-spinner"></span></div>
						</div>
					</div>
					<div class="gsfrmn-chart-card gsfrmn-chart-card-pie inner-wrap p-20">
						<div class="d-flex justify-between align-center flex-wrap gap-10 mb-20">
							<div class="para-heading fw-600"><?php esc_html_e('Submissions by Form', 'gsheetconnector-forminator'); ?></div>
						</div>
						<div class="gsfrmn-chart-canvas-wrap">
							<canvas id="gsfrmn-entries-status-chart" height="180"></canvas>
							<div class="gsfrmn-chart-loading" id="gsfrmn-pie-chart-loading" aria-hidden="true"><span class="gsfrmn-chart-spinner"></span></div>
						</div>
					</div>
				</div>

				<script type="application/json" id="gsfrmn-status-chart-data">
					<?php echo $payload; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode() output.
					?>
				</script>

				<div class="text-right">
					<a href="<?php echo esc_url($base_url); ?>" target="_blank" class="button gsfrmn-view-all-entries"><?php esc_html_e('View All Entries', 'gsheetconnector-forminator'); ?></a>
				</div>
			</div>
		</div>
<?php
	}
}
GS_FORMNTR_Entries_Analytics::init();
