<?php
/**
 * Plugin Name:       Widgets Analyzer for Elementor
 * Plugin URI:        https://github.com/ignacionelson/widgets-analyzer-for-elementor
 * Description:       Analyze and track Elementor widget usage across all content types in your WordPress site.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 * Author:            Ignacio Nelson
 * Author URI:        https://www.subwaydesign.com.ar
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       widgets-analyzer-for-elementor
 *
 * @package Widgets_Analyzer_For_Elementor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WAFE_PLUGIN_FILE', __FILE__ );
define( 'WAFE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WAFE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WAFE_PLUGIN_VERSION', '1.0.0' );
define( 'WAFE_DB_VERSION', '1.0.0' );

require_once WAFE_PLUGIN_DIR . 'includes/class-wafe-database.php';
require_once WAFE_PLUGIN_DIR . 'includes/class-wafe-analyzer.php';
require_once WAFE_PLUGIN_DIR . 'includes/class-wafe-admin.php';
require_once WAFE_PLUGIN_DIR . 'includes/class-widgets-analyzer-for-elementor.php';

/**
 * Boot the plugin once all plugins are loaded.
 */
function wafe_init() {
	if ( ! did_action( 'elementor/loaded' ) ) {
		add_action( 'admin_notices', 'wafe_missing_elementor_notice' );
		return;
	}

	new Widgets_Analyzer_For_Elementor();
}
add_action( 'plugins_loaded', 'wafe_init' );

/**
 * Notice shown when Elementor is not active.
 */
function wafe_missing_elementor_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
		esc_html__( 'Widgets Analyzer for Elementor requires Elementor. Please install and activate Elementor to use it.', 'widgets-analyzer-for-elementor' )
	);
}

/**
 * Create the database table on activation.
 */
function wafe_activate() {
	WAFE_Database::install();
}
register_activation_hook( __FILE__, 'wafe_activate' );

/**
 * Make sure the table exists and is current (covers updates and multisite sub-sites,
 * where the activation hook only ran on one site).
 */
function wafe_maybe_upgrade_db() {
	if ( get_option( 'wafe_db_version' ) !== WAFE_DB_VERSION ) {
		WAFE_Database::install();
	}
}
add_action( 'admin_init', 'wafe_maybe_upgrade_db' );
