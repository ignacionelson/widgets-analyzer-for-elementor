<?php
/**
 * Main plugin class: admin menu, assets and AJAX endpoints.
 *
 * @package Widgetoscope
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires the plugin into WordPress.
 */
class WAFE_Plugin {

	/**
	 * Capability needed to use the plugin.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Admin page slug.
	 */
	const PAGE_SLUG = 'widgetoscope-widget-usage-audit-for-elementor';

	/**
	 * Nonce action shared by all AJAX requests.
	 */
	const NONCE_ACTION = 'wafe_nonce';

	/**
	 * Version of the bundled Chart.js (assets/js/chart.js).
	 */
	const CHARTJS_VERSION = '4.6.3';

	/**
	 * Hook suffix of the admin page.
	 *
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );

		add_action( 'wp_ajax_wafe_analyze', array( $this, 'ajax_analyze' ) );
		add_action( 'wp_ajax_wafe_clear_data', array( $this, 'ajax_clear_data' ) );
		add_action( 'wp_ajax_wafe_get_content_details', array( $this, 'ajax_get_content_details' ) );
		add_action( 'wp_ajax_wafe_get_content_type_widgets', array( $this, 'ajax_get_content_type_widgets' ) );
		add_action( 'wp_ajax_wafe_get_chart_data', array( $this, 'ajax_get_chart_data' ) );
		add_action( 'wp_ajax_wafe_export_data', array( $this, 'ajax_export_data' ) );
	}

	/**
	 * Register the admin page.
	 */
	public function add_admin_menu() {
		$this->page_hook = (string) add_menu_page(
			__( 'Widgetoscope – Widget Usage Audit for Elementor', 'widgetoscope-widget-usage-audit-for-elementor' ),
			__( 'Widgetoscope', 'widgetoscope-widget-usage-audit-for-elementor' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render_admin_page' ),
			'dashicons-chart-area',
			30
		);
	}

	/**
	 * Load assets on our admin page only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( '' === $this->page_hook || $hook !== $this->page_hook ) {
			return;
		}

		wp_enqueue_script(
			'wafe-chartjs',
			WAFE_PLUGIN_URL . 'assets/js/chart.js',
			array(),
			self::CHARTJS_VERSION,
			true
		);

		wp_enqueue_script(
			'wafe-admin',
			WAFE_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'wafe-chartjs' ),
			WAFE_PLUGIN_VERSION,
			true
		);

		wp_enqueue_style(
			'wafe-admin',
			WAFE_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			WAFE_PLUGIN_VERSION
		);

		wp_localize_script(
			'wafe-admin',
			'wafeAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
				'strings' => array(
					'analyzing'       => __( 'Analyzing...', 'widgetoscope-widget-usage-audit-for-elementor' ),
					/* translators: 1: posts processed so far, 2: total posts. */
					'progress'        => __( 'Analyzed %1$s of %2$s items...', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'runAnalysis'     => __( 'Run Analysis', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'error'           => __( 'An error occurred. Please try again.', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'confirmClear'    => __( 'Are you sure you want to clear all analysis data?', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'clearing'        => __( 'Clearing...', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'clearData'       => __( 'Clear Data', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'selectExport'    => __( 'Please select both an export format and an export type.', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'loading'         => __( 'Loading...', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'loadFailed'      => __( 'Failed to load the details.', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'errorTitle'      => __( 'Error', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'noResults'       => __( 'No results found.', 'widgetoscope-widget-usage-audit-for-elementor' ),
					/* translators: %s: widget name. */
					'contentUsing'    => __( 'Content using "%s"', 'widgetoscope-widget-usage-audit-for-elementor' ),
					/* translators: %s: content type name. */
					'widgetsIn'       => __( 'Widgets used in "%s"', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'colTitle'        => __( 'Content Title', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'colType'         => __( 'Content Type', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'colWidgetCount'  => __( 'Widget Count', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'colDate'         => __( 'Analysis Date', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'colWidget'       => __( 'Widget', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'colContentCount' => __( 'Content Count', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'colTotalUsage'   => __( 'Total Usage', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'refreshing'      => __( 'Refreshing...', 'widgetoscope-widget-usage-audit-for-elementor' ),
					'refreshCharts'   => __( 'Refresh Charts', 'widgetoscope-widget-usage-audit-for-elementor' ),
				),
			)
		);
	}

	/**
	 * Render the admin page.
	 */
	public function render_admin_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$admin = new WAFE_Admin();
		$admin->render_page();
	}

	/**
	 * Check the nonce and the user's capability for an AJAX request. Ends the request on failure.
	 */
	private function verify_ajax_request() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You do not have permission to do this.', 'widgetoscope-widget-usage-audit-for-elementor' ) ),
				403
			);
		}
	}

	/**
	 * Read a text field from POST. Call only after verify_ajax_request().
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private function post_text( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in verify_ajax_request().
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * Run one analysis batch. The browser calls this repeatedly until done is true.
	 */
	public function ajax_analyze() {
		$this->verify_ajax_request();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in verify_ajax_request().
		$offset = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0;

		$analyzer = new WAFE_Analyzer();
		wp_send_json_success( $analyzer->analyze_batch( $offset ) );
	}

	/**
	 * Delete all analysis data.
	 */
	public function ajax_clear_data() {
		$this->verify_ajax_request();

		$database = new WAFE_Database();
		$database->clear_analysis_data();

		wp_send_json_success();
	}

	/**
	 * List the content that uses a widget.
	 */
	public function ajax_get_content_details() {
		$this->verify_ajax_request();

		$widget_name = $this->post_text( 'widget_name' );
		if ( '' === $widget_name ) {
			wp_send_json_error( array( 'message' => __( 'Missing widget name.', 'widgetoscope-widget-usage-audit-for-elementor' ) ), 400 );
		}

		$database = new WAFE_Database();
		$analyzer = new WAFE_Analyzer( $database );
		$items    = array();

		foreach ( $database->get_content_by_widget( $widget_name ) as $row ) {
			$edit_url = get_edit_post_link( (int) $row->post_id, 'raw' );

			$items[] = array(
				'title'        => '' !== $row->post_title ? $row->post_title : __( '(no title)', 'widgetoscope-widget-usage-audit-for-elementor' ),
				'url'          => $edit_url ? $edit_url : '',
				'type'         => $analyzer->get_content_type_display_name( $row->post_type ),
				'widget_count' => (int) $row->widget_count,
				'date'         => WAFE_Admin::format_date( $row->analysis_date ),
			);
		}

		wp_send_json_success(
			array(
				'title' => $analyzer->get_widget_display_name( $widget_name ),
				'items' => $items,
			)
		);
	}

	/**
	 * List the widgets used in a post type.
	 */
	public function ajax_get_content_type_widgets() {
		$this->verify_ajax_request();

		$post_type = sanitize_key( $this->post_text( 'post_type' ) );
		if ( '' === $post_type ) {
			wp_send_json_error( array( 'message' => __( 'Missing content type.', 'widgetoscope-widget-usage-audit-for-elementor' ) ), 400 );
		}

		$database = new WAFE_Database();
		$analyzer = new WAFE_Analyzer( $database );
		$items    = array();

		foreach ( $database->get_widgets_by_content_type( $post_type ) as $row ) {
			$items[] = array(
				'name'          => $row->widget_name,
				'display_name'  => $analyzer->get_widget_display_name( $row->widget_name ),
				'content_count' => (int) $row->content_count,
				'total_usage'   => (int) $row->total_usage,
			);
		}

		wp_send_json_success(
			array(
				'title' => $analyzer->get_content_type_display_name( $post_type ),
				'items' => $items,
			)
		);
	}

	/**
	 * Data for one chart.
	 */
	public function ajax_get_chart_data() {
		$this->verify_ajax_request();

		$database = new WAFE_Database();
		$analyzer = new WAFE_Analyzer( $database );

		switch ( $this->post_text( 'chart_type' ) ) {
			case 'widget_usage':
				$rows   = $database->get_widget_statistics();
				$labels = array();
				$values = array();
				foreach ( $rows as $row ) {
					$labels[] = $analyzer->get_widget_display_name( $row->widget_name );
					$values[] = (int) $row->total_usage;
				}
				$data = $this->build_chart_data( $labels, $values, __( 'Widget Usage', 'widgetoscope-widget-usage-audit-for-elementor' ) );
				break;

			case 'content_types':
				$labels = array();
				$values = array();
				foreach ( $database->get_content_types_stats() as $row ) {
					$labels[] = $analyzer->get_content_type_display_name( $row->post_type );
					$values[] = (int) $row->content_count;
				}
				$data = $this->build_chart_data( $labels, $values, __( 'Content Count', 'widgetoscope-widget-usage-audit-for-elementor' ) );
				break;

			case 'widget_distribution':
				$rows   = $database->get_widget_statistics();
				$labels = array();
				$values = array();
				foreach ( array_slice( $rows, 0, 10 ) as $row ) {
					$labels[] = $analyzer->get_widget_display_name( $row->widget_name );
					$values[] = (int) $row->total_usage;
				}
				$other = 0;
				foreach ( array_slice( $rows, 10 ) as $row ) {
					$other += (int) $row->total_usage;
				}
				if ( $other > 0 ) {
					$labels[] = __( 'Others', 'widgetoscope-widget-usage-audit-for-elementor' );
					$values[] = $other;
				}
				$data = $this->build_chart_data( $labels, $values, __( 'Widget Distribution', 'widgetoscope-widget-usage-audit-for-elementor' ) );
				if ( $other > 0 ) {
					// Neutral grey for "Others", so it never shares a color with a real widget.
					$last = count( $values ) - 1;
					$data['datasets'][0]['backgroundColor'][ $last ] = '#a7aaad';
					$data['datasets'][0]['borderColor'][ $last ]     = '#a7aaad';
				}
				break;

			case 'top_widgets':
				$labels = array();
				$values = array();
				foreach ( array_slice( $database->get_widget_statistics(), 0, 15 ) as $row ) {
					$labels[] = $analyzer->get_widget_display_name( $row->widget_name );
					$values[] = (int) $row->total_usage;
				}
				$data = $this->build_chart_data( $labels, $values, __( 'Top Widgets', 'widgetoscope-widget-usage-audit-for-elementor' ) );
				break;

			default:
				wp_send_json_error( array( 'message' => __( 'Invalid chart type.', 'widgetoscope-widget-usage-audit-for-elementor' ) ), 400 );
		}

		wp_send_json_success( $data );
	}

	/**
	 * Build a Chart.js data object with one dataset.
	 *
	 * @param string[] $labels Labels.
	 * @param int[]    $values Values.
	 * @param string   $label  Dataset label.
	 * @return array
	 */
	private function build_chart_data( array $labels, array $values, $label ) {
		$palette = array( '#2271b1', '#d63638', '#00a32a', '#dba617', '#8c5fc4', '#e26f56', '#3fa6a0', '#c74a8b', '#6b7a8f', '#9ec23d' );
		$colors  = array();

		foreach ( array_keys( $values ) as $i ) {
			$colors[] = $palette[ $i % count( $palette ) ];
		}

		return array(
			'labels'   => $labels,
			'datasets' => array(
				array(
					'label'           => $label,
					'data'            => $values,
					'backgroundColor' => $colors,
					'borderColor'     => $colors,
					'borderWidth'     => 1,
				),
			),
		);
	}

	/**
	 * Download the analysis data as CSV or JSON.
	 *
	 * This request is a normal form submit (opens in a new tab), so errors use wp_die() rather than JSON.
	 */
	public function ajax_export_data() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'widgetoscope-widget-usage-audit-for-elementor' ), 403 );
		}

		$format = $this->post_text( 'format' );
		$type   = $this->post_text( 'type' );

		if ( ! in_array( $format, array( 'csv', 'json' ), true ) || ! in_array( $type, array( 'all', 'widgets', 'content_types' ), true ) ) {
			wp_die( esc_html__( 'Invalid export options.', 'widgetoscope-widget-usage-audit-for-elementor' ), 400 );
		}

		$database = new WAFE_Database();
		$analyzer = new WAFE_Analyzer( $database );
		$rows     = $this->get_export_rows( $type, $database, $analyzer );

		if ( empty( $rows ) ) {
			wp_die( esc_html__( 'No data available for export. Please run the analysis first.', 'widgetoscope-widget-usage-audit-for-elementor' ) );
		}

		$filename = sprintf( 'widgetoscope-%s-%s', str_replace( '_', '-', $type ), gmdate( 'Y-m-d-His' ) );

		if ( 'csv' === $format ) {
			$this->send_csv( $rows, $filename );
		}

		$this->send_json( $rows, $filename );
	}

	/**
	 * Rows to export, as arrays.
	 *
	 * @param string        $type     all|widgets|content_types.
	 * @param WAFE_Database $database Database layer.
	 * @param WAFE_Analyzer $analyzer Analyzer (for display names).
	 * @return array[]
	 */
	private function get_export_rows( $type, $database, $analyzer ) {
		$rows = array();

		switch ( $type ) {
			case 'all':
				foreach ( $database->get_all_analysis_data() as $row ) {
					$rows[] = array(
						'post_id'             => (int) $row->post_id,
						'post_type'           => $row->post_type,
						'post_title'          => $row->post_title,
						'widget_name'         => $row->widget_name,
						'widget_display_name' => $analyzer->get_widget_display_name( $row->widget_name ),
						'widget_count'        => (int) $row->widget_count,
						'analysis_date_gmt'   => $row->analysis_date,
					);
				}
				break;

			case 'widgets':
				foreach ( $database->get_widget_statistics() as $row ) {
					$rows[] = array(
						'widget_name'         => $row->widget_name,
						'widget_display_name' => $analyzer->get_widget_display_name( $row->widget_name ),
						'content_count'       => (int) $row->content_count,
						'total_usage'         => (int) $row->total_usage,
						'post_types'          => $row->post_types,
					);
				}
				break;

			case 'content_types':
				foreach ( $database->get_content_types_stats() as $row ) {
					$rows[] = array(
						'post_type'                 => $row->post_type,
						'content_type_display_name' => $analyzer->get_content_type_display_name( $row->post_type ),
						'content_count'             => (int) $row->content_count,
						'unique_widgets'            => (int) $row->unique_widgets,
						'total_widgets'             => (int) $row->total_widgets,
					);
				}
				break;
		}

		return $rows;
	}

	/**
	 * Send rows as a CSV download and end the request.
	 *
	 * @param array[] $rows     Rows.
	 * @param string  $filename File name without extension.
	 */
	private function send_csv( array $rows, $filename ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '.csv"' );

		// Writing to the PHP output stream, not to the file system.
		$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen

		// UTF-8 BOM so Excel detects the encoding.
		fwrite( $output, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		fputcsv( $output, array_keys( $rows[0] ), ',', '"', '\\' );
		foreach ( $rows as $row ) {
			fputcsv( $output, array_map( array( $this, 'csv_safe' ), $row ), ',', '"', '\\' );
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Stop spreadsheet apps from running cell values as formulas (CSV injection).
	 *
	 * @param mixed $value Cell value.
	 * @return mixed
	 */
	private function csv_safe( $value ) {
		if ( is_string( $value ) && '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * Send rows as a JSON download and end the request.
	 *
	 * @param array[] $rows     Rows.
	 * @param string  $filename File name without extension.
	 */
	private function send_json( array $rows, $filename ) {
		nocache_headers();
		header( 'Content-Disposition: attachment; filename="' . $filename . '.json"' );

		wp_send_json(
			array(
				'export_info' => array(
					'plugin'         => 'widgetoscope-widget-usage-audit-for-elementor',
					'plugin_version' => WAFE_PLUGIN_VERSION,
					'export_date'    => gmdate( 'c' ),
					'total_records'  => count( $rows ),
				),
				'data'        => $rows,
			),
			null,
			JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);
	}
}
