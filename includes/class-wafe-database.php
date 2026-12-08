<?php
/**
 * Database access for the analysis table.
 *
 * @package Widgets_Analyzer_For_Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes the {prefix}wafe_widget_analysis table.
 *
 * The table holds one row per (post, widget type) with the number of times
 * that widget appears in the post. It is rebuilt on every analysis run.
 */
class WAFE_Database {

	/**
	 * Table name without the WordPress prefix.
	 */
	const TABLE = 'wafe_widget_analysis';

	/**
	 * Full table name, with the site prefix.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Create or update the table, then store the schema version.
	 */
	public static function install() {
		global $wpdb;

		$table           = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		// dbDelta needs this exact format (two spaces after PRIMARY KEY, one field per line).
		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			post_id bigint(20) unsigned NOT NULL,
			post_type varchar(50) NOT NULL,
			post_title varchar(255) NOT NULL DEFAULT '',
			widget_name varchar(100) NOT NULL,
			widget_count int(11) unsigned NOT NULL DEFAULT 1,
			analysis_date datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY post_id (post_id),
			KEY post_type (post_type),
			KEY widget_name (widget_name)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( 'wafe_db_version', WAFE_DB_VERSION, false );
	}

	/**
	 * Drop the table. Used on uninstall.
	 */
	public static function drop_table() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::table_name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
	}

	/**
	 * Delete all analysis rows.
	 *
	 * @return int|bool Rows deleted, or false on error.
	 */
	public function clear_analysis_data() {
		global $wpdb;
		return $wpdb->query( $wpdb->prepare( 'DELETE FROM %i', self::table_name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Store how many times a widget is used in a post.
	 *
	 * @param int    $post_id      Post ID.
	 * @param string $post_type    Post type.
	 * @param string $post_title   Post title.
	 * @param string $widget_name  Elementor widget type.
	 * @param int    $widget_count Number of instances.
	 * @return int|false
	 */
	public function insert_widget_data( $post_id, $post_type, $post_title, $widget_name, $widget_count = 1 ) {
		global $wpdb;

		return $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table_name(),
			array(
				'post_id'       => (int) $post_id,
				'post_type'     => substr( $post_type, 0, 50 ),
				'post_title'    => mb_substr( $post_title, 0, 255 ),
				'widget_name'   => substr( $widget_name, 0, 100 ),
				'widget_count'  => (int) $widget_count,
				'analysis_date' => current_time( 'mysql', true ),
			),
			array( '%d', '%s', '%s', '%s', '%d', '%s' )
		);
	}

	/**
	 * Usage per widget type, most used first.
	 *
	 * @return object[] Rows with widget_name, content_count, total_usage, post_types.
	 */
	public function get_widget_statistics() {
		global $wpdb;

		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT widget_name,
					COUNT(DISTINCT post_id) AS content_count,
					SUM(widget_count) AS total_usage,
					GROUP_CONCAT(DISTINCT post_type ORDER BY post_type SEPARATOR \', \') AS post_types
				FROM %i
				GROUP BY widget_name
				ORDER BY total_usage DESC, widget_name ASC',
				self::table_name()
			)
		);
	}

	/**
	 * Posts that use a given widget.
	 *
	 * @param string $widget_name Elementor widget type.
	 * @return object[]
	 */
	public function get_content_by_widget( $widget_name ) {
		global $wpdb;

		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT post_id, post_type, post_title, widget_count, analysis_date
				FROM %i
				WHERE widget_name = %s
				ORDER BY widget_count DESC, post_title ASC',
				self::table_name(),
				$widget_name
			)
		);
	}

	/**
	 * Widgets used in a given post type.
	 *
	 * @param string $post_type Post type.
	 * @return object[]
	 */
	public function get_widgets_by_content_type( $post_type ) {
		global $wpdb;

		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT widget_name,
					COUNT(DISTINCT post_id) AS content_count,
					SUM(widget_count) AS total_usage
				FROM %i
				WHERE post_type = %s
				GROUP BY widget_name
				ORDER BY total_usage DESC, widget_name ASC',
				self::table_name(),
				$post_type
			)
		);
	}

	/**
	 * Usage per post type.
	 *
	 * @return object[]
	 */
	public function get_content_types_stats() {
		global $wpdb;

		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT post_type,
					COUNT(DISTINCT post_id) AS content_count,
					COUNT(DISTINCT widget_name) AS unique_widgets,
					SUM(widget_count) AS total_widgets
				FROM %i
				GROUP BY post_type
				ORDER BY content_count DESC',
				self::table_name()
			)
		);
	}

	/**
	 * Totals for the dashboard cards.
	 *
	 * @return array{total_content:int,total_widgets:int,total_instances:int,content_types:int,last_analysis:?string}
	 */
	public function get_analysis_summary() {
		global $wpdb;

		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT COUNT(DISTINCT post_id) AS total_content,
					COUNT(DISTINCT widget_name) AS total_widgets,
					COALESCE(SUM(widget_count), 0) AS total_instances,
					COUNT(DISTINCT post_type) AS content_types,
					MAX(analysis_date) AS last_analysis
				FROM %i',
				self::table_name()
			)
		);

		return array(
			'total_content'   => $row ? (int) $row->total_content : 0,
			'total_widgets'   => $row ? (int) $row->total_widgets : 0,
			'total_instances' => $row ? (int) $row->total_instances : 0,
			'content_types'   => $row ? (int) $row->content_types : 0,
			'last_analysis'   => $row ? $row->last_analysis : null,
		);
	}

	/**
	 * Whether any analysis data exists.
	 *
	 * @return bool
	 */
	public function has_analysis_data() {
		global $wpdb;

		return (bool) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( 'SELECT 1 FROM %i LIMIT 1', self::table_name() )
		);
	}

	/**
	 * Every stored row, for export.
	 *
	 * @return object[]
	 */
	public function get_all_analysis_data() {
		global $wpdb;

		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT post_id, post_type, post_title, widget_name, widget_count, analysis_date
				FROM %i
				ORDER BY post_id ASC, widget_name ASC',
				self::table_name()
			)
		);
	}
}
