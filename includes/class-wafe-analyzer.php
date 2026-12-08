<?php
/**
 * Elementor content analyzer.
 *
 * @package Widgets_Analyzer_For_Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scans Elementor data of published content and stores widget usage.
 *
 * The scan runs in batches (see analyze_batch()) so large sites don't hit
 * PHP time or memory limits in a single request.
 */
class WAFE_Analyzer {

	/**
	 * Posts handled per batch.
	 */
	const BATCH_SIZE = 50;

	/**
	 * Database layer.
	 *
	 * @var WAFE_Database
	 */
	private $database;

	/**
	 * Registered Elementor widgets, keyed by name. Loaded on first use.
	 *
	 * @var array|null
	 */
	private $registered_widgets = null;

	/**
	 * Constructor.
	 *
	 * @param WAFE_Database|null $database Database layer.
	 */
	public function __construct( $database = null ) {
		$this->database = $database ? $database : new WAFE_Database();
	}

	/**
	 * Analyze one batch of content. Offset 0 starts a new analysis and clears old data.
	 *
	 * @param int $offset Number of posts already processed.
	 * @return array{processed:int,total:int,done:bool}
	 */
	public function analyze_batch( $offset ) {
		$offset = max( 0, (int) $offset );

		if ( 0 === $offset ) {
			$this->database->clear_analysis_data();
		}

		$query = new WP_Query(
			array(
				'post_type'              => $this->get_post_types(),
				'post_status'            => 'publish',
				'fields'                 => 'ids',
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'posts_per_page'         => self::BATCH_SIZE,
				'offset'                 => $offset,
				'update_post_term_cache' => false,
				'ignore_sticky_posts'    => true,
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_elementor_edit_mode',
						'value' => 'builder',
					),
				),
			)
		);

		foreach ( $query->posts as $post_id ) {
			$this->analyze_post( (int) $post_id );
		}

		$processed = $offset + count( $query->posts );
		$total     = (int) $query->found_posts;

		return array(
			'processed' => $processed,
			'total'     => $total,
			'done'      => empty( $query->posts ) || $processed >= $total,
		);
	}

	/**
	 * Post types to scan: all public types plus Elementor's own template types.
	 *
	 * @return string[]
	 */
	public function get_post_types() {
		$post_types = array_values( get_post_types( array( 'public' => true ), 'names' ) );

		foreach ( array( 'elementor_library', 'elementor-hf' ) as $type ) {
			if ( post_type_exists( $type ) ) {
				$post_types[] = $type;
			}
		}

		/**
		 * Filters the post types scanned for Elementor widgets.
		 *
		 * @param string[] $post_types Post type names.
		 */
		$post_types = apply_filters( 'wafe_post_types', $post_types );

		return array_values( array_unique( array_filter( (array) $post_types, 'is_string' ) ) );
	}

	/**
	 * Count and store the widgets of a single post.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string,int> Widget type => count.
	 */
	public function analyze_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return array();
		}

		$data = get_post_meta( $post_id, '_elementor_data', true );
		if ( is_string( $data ) && '' !== $data ) {
			$data = json_decode( $data, true );
		}
		if ( ! is_array( $data ) ) {
			return array();
		}

		$widgets = $this->extract_widgets( $data );
		$title   = get_the_title( $post );

		foreach ( $widgets as $widget_name => $count ) {
			$this->database->insert_widget_data( $post_id, $post->post_type, $title, $widget_name, $count );
		}

		return $widgets;
	}

	/**
	 * Walk the Elementor element tree and count widget types.
	 *
	 * @param array $elements Elementor elements.
	 * @param array $widgets  Counts so far.
	 * @return array<string,int>
	 */
	private function extract_widgets( array $elements, array $widgets = array() ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( isset( $element['widgetType'] ) && is_string( $element['widgetType'] ) && '' !== $element['widgetType'] ) {
				$type             = $element['widgetType'];
				$widgets[ $type ] = isset( $widgets[ $type ] ) ? $widgets[ $type ] + 1 : 1;
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$widgets = $this->extract_widgets( $element['elements'], $widgets );
			}
		}

		return $widgets;
	}

	/**
	 * All widgets registered in Elementor, keyed by name.
	 *
	 * @return \Elementor\Widget_Base[]
	 */
	public function get_all_registered_widgets() {
		if ( null === $this->registered_widgets ) {
			$this->registered_widgets = array();

			if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->widgets_manager ) ) {
				$widgets = \Elementor\Plugin::$instance->widgets_manager->get_widget_types();
				if ( is_array( $widgets ) ) {
					$this->registered_widgets = $widgets;
				}
			}
		}

		return $this->registered_widgets;
	}

	/**
	 * Human-readable widget name.
	 *
	 * @param string $widget_type Elementor widget type.
	 * @return string
	 */
	public function get_widget_display_name( $widget_type ) {
		$widgets = $this->get_all_registered_widgets();

		if ( isset( $widgets[ $widget_type ] ) ) {
			return $widgets[ $widget_type ]->get_title();
		}

		// Widget no longer registered (e.g. its plugin was removed): build a name from the slug.
		$name = str_replace( array( 'widget-', 'elementor-' ), '', $widget_type );
		return ucwords( str_replace( array( '-', '_' ), ' ', $name ) );
	}

	/**
	 * Human-readable post type name.
	 *
	 * @param string $post_type Post type.
	 * @return string
	 */
	public function get_content_type_display_name( $post_type ) {
		$post_type_obj = get_post_type_object( $post_type );

		if ( $post_type_obj ) {
			return $post_type_obj->labels->name;
		}

		return ucwords( str_replace( array( '-', '_' ), ' ', $post_type ) );
	}
}
