<?php
/**
 * Admin page rendering.
 *
 * @package Widgetoscope
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the tabs of the admin page.
 */
class WAFE_Admin {

	/**
	 * Database layer.
	 *
	 * @var WAFE_Database
	 */
	private $database;

	/**
	 * Analyzer (used for display names and registered widgets).
	 *
	 * @var WAFE_Analyzer
	 */
	private $analyzer;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->database = new WAFE_Database();
		$this->analyzer = new WAFE_Analyzer( $this->database );
	}

	/**
	 * Tabs: slug => label.
	 *
	 * @return array<string,string>
	 */
	private function get_tabs() {
		return array(
			'dashboard'     => __( 'Dashboard', 'widgetoscope-widget-usage-audit-for-elementor' ),
			'widgets'       => __( 'Widget Statistics', 'widgetoscope-widget-usage-audit-for-elementor' ),
			'content-types' => __( 'Content Types', 'widgetoscope-widget-usage-audit-for-elementor' ),
			'charts'        => __( 'Charts & Graphs', 'widgetoscope-widget-usage-audit-for-elementor' ),
			'export'        => __( 'Export Data', 'widgetoscope-widget-usage-audit-for-elementor' ),
		);
	}

	/**
	 * URL of a tab.
	 *
	 * @param string $tab Tab slug.
	 * @return string
	 */
	private function tab_url( $tab ) {
		return add_query_arg(
			array(
				'page' => WAFE_Plugin::PAGE_SLUG,
				'tab'  => $tab,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Format a GMT MySQL date in the site's timezone and date format.
	 *
	 * @param string|null $gmt_date Date in GMT (Y-m-d H:i:s).
	 * @return string
	 */
	public static function format_date( $gmt_date ) {
		if ( empty( $gmt_date ) ) {
			return '';
		}

		$timestamp = strtotime( $gmt_date . ' UTC' );
		if ( false === $timestamp ) {
			return '';
		}

		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	/**
	 * Render the page.
	 */
	public function render_page() {
		$tabs = $this->get_tabs();

		// Read-only navigation parameter: no nonce needed. Only known tab slugs are accepted.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard';
		if ( ! isset( $tabs[ $current_tab ] ) ) {
			$current_tab = 'dashboard';
		}

		$has_data = $this->database->has_analysis_data();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Widgetoscope – Widget Usage Audit for Elementor', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></h1>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a href="<?php echo esc_url( $this->tab_url( $slug ) ); ?>"
						class="nav-tab<?php echo $slug === $current_tab ? ' nav-tab-active' : ''; ?>"
						<?php echo $slug === $current_tab ? 'aria-current="page"' : ''; ?>>
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="wafe-content" data-tab="<?php echo esc_attr( $current_tab ); ?>">
				<?php
				switch ( $current_tab ) {
					case 'widgets':
						$this->render_widgets_tab();
						break;
					case 'content-types':
						$this->render_content_types_tab();
						break;
					case 'charts':
						$this->render_charts_tab( $has_data );
						break;
					case 'export':
						$this->render_export_tab( $has_data );
						break;
					default:
						$this->render_dashboard_tab( $has_data );
						break;
				}
				?>
			</div>
		</div>

		<div id="wafe-modal" class="wafe-modal" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="wafe-modal-title">
			<div class="wafe-modal-content">
				<button type="button" class="wafe-modal-close" aria-label="<?php esc_attr_e( 'Close', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>">&times;</button>
				<h3 id="wafe-modal-title"></h3>
				<div id="wafe-modal-body"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Dashboard tab.
	 *
	 * @param bool $has_data Whether analysis data exists.
	 */
	private function render_dashboard_tab( $has_data ) {
		$summary = $this->database->get_analysis_summary();
		$cards   = array(
			'total_content'   => __( 'Total Content Analyzed', 'widgetoscope-widget-usage-audit-for-elementor' ),
			'total_widgets'   => __( 'Unique Widgets Found', 'widgetoscope-widget-usage-audit-for-elementor' ),
			'total_instances' => __( 'Total Widget Instances', 'widgetoscope-widget-usage-audit-for-elementor' ),
			'content_types'   => __( 'Content Types', 'widgetoscope-widget-usage-audit-for-elementor' ),
		);
		?>
		<div class="wafe-dashboard">
			<div class="wafe-summary-cards">
				<?php foreach ( $cards as $key => $label ) : ?>
					<div class="wafe-card">
						<h3><?php echo esc_html( $label ); ?></h3>
						<div class="wafe-number"><?php echo esc_html( number_format_i18n( $summary[ $key ] ) ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="wafe-actions">
				<button type="button" id="wafe-analyze-btn" class="button button-primary button-large">
					<?php esc_html_e( 'Run Analysis', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
				</button>
				<?php if ( $has_data ) : ?>
					<button type="button" id="wafe-clear-btn" class="button button-secondary button-large">
						<?php esc_html_e( 'Clear Data', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
					</button>
					<a href="<?php echo esc_url( $this->tab_url( 'export' ) ); ?>" class="button button-secondary button-large">
						<?php esc_html_e( 'Export Data', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
					</a>
				<?php endif; ?>
			</div>

			<div id="wafe-progress" class="wafe-progress" style="display: none;">
				<div class="wafe-progress-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
					<div class="wafe-progress-fill"></div>
				</div>
				<div class="wafe-progress-text" aria-live="polite"><?php esc_html_e( 'Analyzing content...', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></div>
			</div>

			<?php if ( $has_data && $summary['last_analysis'] ) : ?>
				<div class="wafe-last-analysis">
					<p>
						<?php
						printf(
							/* translators: %s: date and time of the last analysis. */
							esc_html__( 'Last analysis: %s', 'widgetoscope-widget-usage-audit-for-elementor' ),
							'<strong>' . esc_html( self::format_date( $summary['last_analysis'] ) ) . '</strong>'
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<?php if ( $has_data ) : ?>
				<div class="wafe-dashboard-chart">
					<h3><?php esc_html_e( 'Quick Overview Chart', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></h3>
					<div class="wafe-chart-wrapper" style="height: 250px;">
						<canvas id="wafe-dashboard-overview-chart" data-chart="top_widgets" data-chart-type="bar"></canvas>
					</div>
				</div>
			<?php else : ?>
				<p class="wafe-empty"><?php esc_html_e( 'No analysis data yet. Click "Run Analysis" to scan your Elementor content.', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Widget statistics tab: used widgets from the analysis, plus registered widgets that are not used.
	 */
	private function render_widgets_tab() {
		$used_stats = $this->database->get_widget_statistics();
		$has_data   = ! empty( $used_stats );
		$widgets    = array();

		foreach ( $used_stats as $row ) {
			$widgets[ $row->widget_name ] = array(
				'display_name'  => $this->analyzer->get_widget_display_name( $row->widget_name ),
				'name'          => $row->widget_name,
				'content_count' => (int) $row->content_count,
				'total_usage'   => (int) $row->total_usage,
				'post_types'    => implode( ', ', array_map( array( $this->analyzer, 'get_content_type_display_name' ), explode( ', ', $row->post_types ) ) ),
				'status'        => 'used',
			);
		}

		foreach ( $this->analyzer->get_all_registered_widgets() as $name => $widget ) {
			// Skip Elementor internals (such as "common"), which have no title and are not real widgets.
			// Everything else is listed, including Pro widgets, so past or possible usage is visible.
			if ( isset( $widgets[ $name ] ) || '' === trim( (string) $widget->get_title() ) ) {
				continue;
			}
			$widgets[ $name ] = array(
				'display_name'  => $widget->get_title(),
				'name'          => $name,
				'content_count' => 0,
				'total_usage'   => 0,
				'post_types'    => '—',
				'status'        => 'unused',
			);
		}
		?>
		<div class="wafe-widgets-tab">
			<h2><?php esc_html_e( 'Widget Usage Statistics', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></h2>

			<?php if ( empty( $widgets ) ) : ?>
				<p><?php esc_html_e( 'No Elementor widgets found. Please run the analysis first.', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></p>
			<?php else : ?>
				<?php if ( ! $has_data ) : ?>
					<div class="wafe-notice wafe-notice-error">
						<p><?php esc_html_e( 'No analysis data yet, so every widget is listed as unused. Run the analysis from the Dashboard tab.', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></p>
					</div>
				<?php endif; ?>

				<div class="wafe-filters">
					<div class="wafe-filter-group">
						<label for="wafe-widget-search"><?php esc_html_e( 'Search Widgets:', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></label>
						<input type="search" id="wafe-widget-search" placeholder="<?php esc_attr_e( 'Search by widget name...', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>" />
					</div>
					<div class="wafe-filter-group">
						<label for="wafe-widget-status-filter"><?php esc_html_e( 'Show:', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></label>
						<select id="wafe-widget-status-filter" data-default="<?php echo $has_data ? 'used' : 'all'; ?>">
							<option value="used" <?php selected( $has_data ); ?>><?php esc_html_e( 'Used Widgets', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></option>
							<option value="unused"><?php esc_html_e( 'Unused Widgets', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></option>
							<option value="all" <?php selected( ! $has_data ); ?>><?php esc_html_e( 'All Widgets', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></option>
						</select>
					</div>
					<?php
					$this->render_sort_controls(
						'wafe-widget',
						array(
							'name'          => __( 'Widget Name', 'widgetoscope-widget-usage-audit-for-elementor' ),
							'content_count' => __( 'Content Count', 'widgetoscope-widget-usage-audit-for-elementor' ),
							'total_usage'   => __( 'Total Usage', 'widgetoscope-widget-usage-audit-for-elementor' ),
						)
					);
					?>
				</div>

				<div class="wafe-table-container">
					<table id="wafe-widgets-table" class="wp-list-table widefat fixed striped wafe-filter-table"
						data-search="#wafe-widget-search" data-status="#wafe-widget-status-filter"
						data-sort="#wafe-widget-sort" data-order="#wafe-widget-order" data-reset="#wafe-widget-reset-filters">
						<thead>
							<tr>
								<th class="wafe-sortable" data-sort="name"><?php esc_html_e( 'Widget', 'widgetoscope-widget-usage-audit-for-elementor' ); ?> <span class="wafe-sort-indicator"></span></th>
								<th class="wafe-sortable" data-sort="content_count"><?php esc_html_e( 'Content Count', 'widgetoscope-widget-usage-audit-for-elementor' ); ?> <span class="wafe-sort-indicator"></span></th>
								<th class="wafe-sortable" data-sort="total_usage"><?php esc_html_e( 'Total Usage', 'widgetoscope-widget-usage-audit-for-elementor' ); ?> <span class="wafe-sort-indicator"></span></th>
								<th><?php esc_html_e( 'Content Types', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $widgets as $widget ) : ?>
								<tr data-status="<?php echo esc_attr( $widget['status'] ); ?>"
									data-name="<?php echo esc_attr( $widget['display_name'] ); ?>"
									data-search-text="<?php echo esc_attr( strtolower( $widget['display_name'] . ' ' . $widget['name'] ) ); ?>"
									data-content_count="<?php echo esc_attr( $widget['content_count'] ); ?>"
									data-total_usage="<?php echo esc_attr( $widget['total_usage'] ); ?>">
									<td>
										<strong><?php echo esc_html( $widget['display_name'] ); ?></strong>
										<br><small><?php echo esc_html( $widget['name'] ); ?></small>
									</td>
									<td><?php echo esc_html( number_format_i18n( $widget['content_count'] ) ); ?></td>
									<td><?php echo esc_html( number_format_i18n( $widget['total_usage'] ) ); ?></td>
									<td><?php echo esc_html( $widget['post_types'] ); ?></td>
									<td>
										<?php if ( 'used' === $widget['status'] ) : ?>
											<button type="button" class="button button-small wafe-view-details" data-widget="<?php echo esc_attr( $widget['name'] ); ?>">
												<?php esc_html_e( 'View Details', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
											</button>
										<?php else : ?>
											<span class="wafe-unused-tag"><?php esc_html_e( 'Unused', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Content types tab.
	 */
	private function render_content_types_tab() {
		$stats = $this->database->get_content_types_stats();
		?>
		<div class="wafe-content-types-tab">
			<h2><?php esc_html_e( 'Content Types Analysis', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></h2>

			<?php if ( empty( $stats ) ) : ?>
				<p><?php esc_html_e( 'No analysis data available. Please run the analysis first.', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></p>
			<?php else : ?>
				<div class="wafe-filters">
					<div class="wafe-filter-group">
						<label for="wafe-content-type-search"><?php esc_html_e( 'Search Content Types:', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></label>
						<input type="search" id="wafe-content-type-search" placeholder="<?php esc_attr_e( 'Search by content type...', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>" />
					</div>
					<?php
					$this->render_sort_controls(
						'wafe-content-type',
						array(
							'name'           => __( 'Content Type', 'widgetoscope-widget-usage-audit-for-elementor' ),
							'content_count'  => __( 'Content Count', 'widgetoscope-widget-usage-audit-for-elementor' ),
							'unique_widgets' => __( 'Unique Widgets', 'widgetoscope-widget-usage-audit-for-elementor' ),
							'total_widgets'  => __( 'Total Widgets', 'widgetoscope-widget-usage-audit-for-elementor' ),
						)
					);
					?>
				</div>

				<div class="wafe-table-container">
					<table id="wafe-content-types-table" class="wp-list-table widefat fixed striped wafe-filter-table"
						data-search="#wafe-content-type-search"
						data-sort="#wafe-content-type-sort" data-order="#wafe-content-type-order" data-reset="#wafe-content-type-reset-filters">
						<thead>
							<tr>
								<th class="wafe-sortable" data-sort="name"><?php esc_html_e( 'Content Type', 'widgetoscope-widget-usage-audit-for-elementor' ); ?> <span class="wafe-sort-indicator"></span></th>
								<th class="wafe-sortable" data-sort="content_count"><?php esc_html_e( 'Content Count', 'widgetoscope-widget-usage-audit-for-elementor' ); ?> <span class="wafe-sort-indicator"></span></th>
								<th class="wafe-sortable" data-sort="unique_widgets"><?php esc_html_e( 'Unique Widgets', 'widgetoscope-widget-usage-audit-for-elementor' ); ?> <span class="wafe-sort-indicator"></span></th>
								<th class="wafe-sortable" data-sort="total_widgets"><?php esc_html_e( 'Total Widgets', 'widgetoscope-widget-usage-audit-for-elementor' ); ?> <span class="wafe-sort-indicator"></span></th>
								<th><?php esc_html_e( 'Actions', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $stats as $row ) : ?>
								<?php $label = $this->analyzer->get_content_type_display_name( $row->post_type ); ?>
								<tr data-name="<?php echo esc_attr( $label ); ?>"
									data-search-text="<?php echo esc_attr( strtolower( $label . ' ' . $row->post_type ) ); ?>"
									data-content_count="<?php echo esc_attr( (int) $row->content_count ); ?>"
									data-unique_widgets="<?php echo esc_attr( (int) $row->unique_widgets ); ?>"
									data-total_widgets="<?php echo esc_attr( (int) $row->total_widgets ); ?>">
									<td>
										<strong><?php echo esc_html( $label ); ?></strong>
										<br><small><?php echo esc_html( $row->post_type ); ?></small>
									</td>
									<td><?php echo esc_html( number_format_i18n( (int) $row->content_count ) ); ?></td>
									<td><?php echo esc_html( number_format_i18n( (int) $row->unique_widgets ) ); ?></td>
									<td><?php echo esc_html( number_format_i18n( (int) $row->total_widgets ) ); ?></td>
									<td>
										<button type="button" class="button button-small wafe-view-content-type" data-post-type="<?php echo esc_attr( $row->post_type ); ?>">
											<?php esc_html_e( 'View Widgets', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Sort field, sort order and reset button for a filter bar.
	 *
	 * @param string               $id_prefix Element ID prefix.
	 * @param array<string,string> $fields    Sort field => label.
	 */
	private function render_sort_controls( $id_prefix, array $fields ) {
		?>
		<div class="wafe-filter-group">
			<label for="<?php echo esc_attr( $id_prefix . '-sort' ); ?>"><?php esc_html_e( 'Sort by:', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></label>
			<select id="<?php echo esc_attr( $id_prefix . '-sort' ); ?>">
				<?php foreach ( $fields as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="wafe-filter-group">
			<label for="<?php echo esc_attr( $id_prefix . '-order' ); ?>"><?php esc_html_e( 'Order:', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></label>
			<select id="<?php echo esc_attr( $id_prefix . '-order' ); ?>">
				<option value="asc"><?php esc_html_e( 'Ascending', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></option>
				<option value="desc"><?php esc_html_e( 'Descending', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></option>
			</select>
		</div>
		<div class="wafe-filter-group">
			<button type="button" id="<?php echo esc_attr( $id_prefix . '-reset-filters' ); ?>" class="button"><?php esc_html_e( 'Reset Filters', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Export tab.
	 *
	 * @param bool $has_data Whether analysis data exists.
	 */
	private function render_export_tab( $has_data ) {
		?>
		<div class="wafe-export-tab">
			<h2><?php esc_html_e( 'Export Analysis Data', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></h2>

			<?php if ( ! $has_data ) : ?>
				<div class="wafe-notice wafe-notice-error">
					<p><?php esc_html_e( 'No analysis data available. Please run the analysis first.', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></p>
				</div>
			<?php else : ?>
				<div class="wafe-export-options">
					<h3><?php esc_html_e( 'Export Options', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></h3>

					<fieldset class="wafe-export-section">
						<legend><h4><?php esc_html_e( 'Export Format', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></h4></legend>
						<div class="wafe-export-format">
							<label>
								<input type="radio" name="wafe_export_format" value="csv" checked>
								<?php esc_html_e( 'CSV (Comma Separated Values)', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
							</label>
							<label>
								<input type="radio" name="wafe_export_format" value="json">
								<?php esc_html_e( 'JSON (JavaScript Object Notation)', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
							</label>
						</div>
					</fieldset>

					<fieldset class="wafe-export-section">
						<legend><h4><?php esc_html_e( 'Export Type', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></h4></legend>
						<div class="wafe-export-type">
							<label>
								<input type="radio" name="wafe_export_type" value="all" checked>
								<?php esc_html_e( 'All Data (Complete analysis results)', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
							</label>
							<label>
								<input type="radio" name="wafe_export_type" value="widgets">
								<?php esc_html_e( 'Widget Statistics Only', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
							</label>
							<label>
								<input type="radio" name="wafe_export_type" value="content_types">
								<?php esc_html_e( 'Content Types Analysis Only', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
							</label>
						</div>
					</fieldset>

					<div class="wafe-export-actions">
						<button type="button" id="wafe-export-download-btn" class="button button-primary button-large">
							<?php esc_html_e( 'Download Export', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
						</button>
						<div id="wafe-export-status" class="wafe-export-status" style="display: none;">
							<span class="wafe-export-spinner"></span>
							<span class="wafe-export-text"><?php esc_html_e( 'Preparing export...', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></span>
						</div>
					</div>
				</div>

				<div class="wafe-export-info">
					<h4><?php esc_html_e( 'Export Information', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></h4>
					<ul>
						<li><strong><?php esc_html_e( 'CSV Format:', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></strong> <?php esc_html_e( 'Compatible with Excel, Google Sheets, and other spreadsheet applications.', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></li>
						<li><strong><?php esc_html_e( 'JSON Format:', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></strong> <?php esc_html_e( 'Suitable for data processing, APIs, and custom applications.', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></li>
						<li><strong><?php esc_html_e( 'All Data:', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></strong> <?php esc_html_e( 'Complete analysis results including all content and widget details.', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></li>
						<li><strong><?php esc_html_e( 'Widget Statistics:', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></strong> <?php esc_html_e( 'Summary of widget usage across all content types.', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></li>
						<li><strong><?php esc_html_e( 'Content Types:', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></strong> <?php esc_html_e( 'Analysis breakdown by post type (posts, pages, custom post types).', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></li>
					</ul>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Charts tab.
	 *
	 * @param bool $has_data Whether analysis data exists.
	 */
	private function render_charts_tab( $has_data ) {
		$charts = array(
			array( 'widget_usage', 'bar', __( 'Widget Usage Overview', 'widgetoscope-widget-usage-audit-for-elementor' ) ),
			array( 'content_types', 'doughnut', __( 'Content Types Distribution', 'widgetoscope-widget-usage-audit-for-elementor' ) ),
			array( 'widget_distribution', 'pie', __( 'Widget Distribution (Top 10)', 'widgetoscope-widget-usage-audit-for-elementor' ) ),
			array( 'top_widgets', 'bar', __( 'Top 15 Widgets', 'widgetoscope-widget-usage-audit-for-elementor' ) ),
		);
		?>
		<div class="wafe-charts-tab">
			<h2><?php esc_html_e( 'Charts & Graphs', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></h2>

			<?php if ( ! $has_data ) : ?>
				<div class="wafe-notice wafe-notice-error">
					<p><?php esc_html_e( 'No analysis data available. Please run the analysis first.', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></p>
				</div>
			<?php else : ?>
				<div class="wafe-charts-container">
					<?php foreach ( $charts as $chart ) : ?>
						<div class="wafe-chart-section">
							<h3><?php echo esc_html( $chart[2] ); ?></h3>
							<div class="wafe-chart-wrapper">
								<canvas data-chart="<?php echo esc_attr( $chart[0] ); ?>" data-chart-type="<?php echo esc_attr( $chart[1] ); ?>"></canvas>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="wafe-charts-controls">
					<button type="button" id="wafe-refresh-charts" class="button button-secondary">
						<?php esc_html_e( 'Refresh Charts', 'widgetoscope-widget-usage-audit-for-elementor' ); ?>
					</button>
					<div id="wafe-charts-loading" class="wafe-charts-loading" style="display: none;">
						<span class="wafe-spinner"></span>
						<span><?php esc_html_e( 'Loading charts...', 'widgetoscope-widget-usage-audit-for-elementor' ); ?></span>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
