<?php
/**
 * Plugin Name: MoreConvert Compare for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/moreconvert-compare-for-woocommerce
 * Description: Instant WooCommerce product comparison. The list lives in the browser; only shared comparisons are stored on the server.
 * Version: 2.0.0
 * Author: MoreConvert
 * Author URI: https://moreconvert.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: moreconvert-compare-for-woocommerce
 * Domain Path: /languages/
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 6.3
 * WC tested up to: 10.8.1
 *
 * @author MoreConvert
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MORECONVERT_COMPARE_URL' ) ) {
	define( 'MORECONVERT_COMPARE_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'MORECONVERT_COMPARE_MAIN_FILE' ) ) {
	define( 'MORECONVERT_COMPARE_MAIN_FILE', __FILE__ );
}
if ( ! defined( 'MORECONVERT_COMPARE_DIR' ) ) {
	define( 'MORECONVERT_COMPARE_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'MORECONVERT_COMPARE_INC' ) ) {
	define( 'MORECONVERT_COMPARE_INC', MORECONVERT_COMPARE_DIR . 'includes/' );
}
if ( ! defined( 'MORECONVERT_COMPARE_VERSION' ) ) {
	define( 'MORECONVERT_COMPARE_VERSION', '2.0.0' );
}
if ( ! defined( 'MORECONVERT_COMPARE_DB_VERSION' ) ) {
	define( 'MORECONVERT_COMPARE_DB_VERSION', '2.0.0' );
}

/**
 * Autoloader for the plugin namespace (MCTOptions has its own).
 *
 * @param string $class_name Fully qualified class name.
 * @return void
 */
function autoload( $class_name ) {
	$prefix = 'MoreConvert\\McCompare\\';
	if ( 0 !== strpos( $class_name, $prefix ) ) {
		return;
	}
	if ( 0 === strpos( $class_name, $prefix . 'MCTOptions\\' ) ) {
		return;
	}
	$relative = substr( $class_name, strlen( $prefix ) );
	$parts    = explode( '\\', $relative );
	$file     = 'class-' . str_replace( '_', '-', strtolower( array_pop( $parts ) ) ) . '.php';
	$path     = MORECONVERT_COMPARE_INC . ( $parts ? strtolower( implode( '/', $parts ) ) . '/' : '' ) . $file;
	if ( file_exists( $path ) ) {
		require_once $path;
	}
}
spl_autoload_register( __NAMESPACE__ . '\\autoload' );
spl_autoload_register(
	function ( $class_name ) {
		if ( 'MoreConvert\\McCompare\\Provider\\Field_Provider' === $class_name ) {
			require_once MORECONVERT_COMPARE_INC . 'provider/interface-field-provider.php';
		}
	}
);

register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate' );
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\\deactivate' );

/**
 * Activation.
 *
 * @return void
 */
function activate() {
	require_once MORECONVERT_COMPARE_INC . 'class-install.php';
	Install::activate();
}

/**
 * Deactivation.
 *
 * @return void
 */
function deactivate() {
	require_once MORECONVERT_COMPARE_INC . 'class-install.php';
	Install::deactivate();
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\\install', 12 );
add_action( 'moreconvert_compare_for_woocommerce_init', __NAMESPACE__ . '\\load', 0 );

/**
 * Boot only when WooCommerce is available.
 *
 * @return void
 */
function install() {
	if ( ! function_exists( 'WC' ) ) {
		add_action( 'admin_notices', __NAMESPACE__ . '\\missing_wc_notice' );
		return;
	}
	require_once MORECONVERT_COMPARE_INC . 'functions.php';
	do_action( 'moreconvert_compare_for_woocommerce_init' );
}

/**
 * Admin notice when WooCommerce is missing.
 *
 * @return void
 */
function missing_wc_notice() {
	echo '<div class="notice notice-error"><p>';
	echo esc_html__( 'MoreConvert Compare for WooCommerce requires WooCommerce to be installed and active.', 'moreconvert-compare-for-woocommerce' );
	echo '</p></div>';
}

/**
 * Load components. No schema work and no database reads happen on the frontend.
 *
 * @return void
 */
function load() {
	require_once MORECONVERT_COMPARE_DIR . 'options/init.php';
	MCTOptions\init(
		array(
			'plugin_id'          => 'moreconvert_compare_for_woocommerce',
			'assets_url'         => MORECONVERT_COMPARE_URL . 'options/assets',
			'template_path'      => MORECONVERT_COMPARE_DIR . 'options',
			'allowed_option_ids' => array( 'moreconvert_compare_options' ),
		)
	);
	require_once MORECONVERT_COMPARE_INC . 'class-install.php';
	if ( is_admin() ) {
		Install::maybe_upgrade();
		if ( get_option( 'moreconvert_compare_migration_error' ) ) {
			add_action( 'admin_notices', __NAMESPACE__ . '\\migration_error_notice' );
		}
	}
	Load_Compare::get_instance()->boot();
}

/**
 * Surface a schema migration failure.
 *
 * @return void
 */
function migration_error_notice() {
	echo '<div class="notice notice-error"><p>';
	echo esc_html( get_option( 'moreconvert_compare_migration_error' ) );
	echo '</p></div>';
}

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( FeaturesUtil::class ) ) {
			FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__ );
		}
	}
);

/**
 * Initialize the Appsero tracker.
 *
 * @return void
 */
function appsero_init_tracker() {
	if ( ! class_exists( 'MoreConvert\McCompare\Appsero\Client' ) ) {
		$client_file = MORECONVERT_COMPARE_DIR . 'lib/appsero/class-client.php';
		if ( ! file_exists( $client_file ) ) {
			return;
		}
		require_once $client_file;
	}
	$client = new Appsero\Client( 'be99d912-888a-4c54-ab5b-0ad67d80765a', 'MoreConvert Compare for WooCommerce Plugin', __FILE__ );
	$client->insights()->add_plugin_data()->init();
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\appsero_init_tracker', 20 );
