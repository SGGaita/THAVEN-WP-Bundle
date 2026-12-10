<?php
/**
 * PHPUnit bootstrap: the WordPress test library, WooCommerce, then THAVEN Core and the theme.
 *
 * WP_TESTS_DIR  WordPress test library (tests/bin/install-wp-tests.sh prepares one).
 * THAVEN_WC_DIR WooCommerce plugin folder (default: plugins/woocommerce next to thaven-core).
 *
 * @package THAVEN
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}
if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find {$_tests_dir}/includes/functions.php. Run tests/bin/install-wp-tests.sh first.\n"; // phpcs:ignore
	exit( 1 );
}
$_polyfills = getenv( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' );
if ( ! $_polyfills && file_exists( dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills' ) ) {
	$_polyfills = dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills';
}
if ( $_polyfills && ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $_polyfills );
}

require_once $_tests_dir . '/includes/functions.php';

define( 'THAVEN_TESTS_ROOT', dirname( __DIR__, 2 ) );
$_wc_dir = getenv( 'THAVEN_WC_DIR' ) ? getenv( 'THAVEN_WC_DIR' ) : THAVEN_TESTS_ROOT . '/plugins/woocommerce';
if ( ! file_exists( $_wc_dir . '/woocommerce.php' ) ) {
	echo "WooCommerce not found in {$_wc_dir}. Set THAVEN_WC_DIR.\n"; // phpcs:ignore
	exit( 1 );
}
define( 'THAVEN_TESTS_WC', $_wc_dir );

tests_add_filter(
	'muplugins_loaded',
	function () {
		require THAVEN_TESTS_WC . '/woocommerce.php';
		require THAVEN_TESTS_ROOT . '/plugins/thaven-core/thaven-core.php';
		require_once THAVEN_TESTS_ROOT . '/plugins/thaven-core/admin/class-admin.php';
		require_once THAVEN_TESTS_ROOT . '/plugins/thaven-core/admin/class-dashboard.php';
		require_once THAVEN_TESTS_ROOT . '/plugins/thaven-core/admin/class-repair-board.php';
		require_once THAVEN_TESTS_ROOT . '/plugins/thaven-core/admin/class-setup.php';
		require_once THAVEN_TESTS_ROOT . '/plugins/thaven-core/admin/class-demo.php';
		require_once THAVEN_TESTS_ROOT . '/plugins/thaven-core/admin/class-hero-admin.php';
	}
);
tests_add_filter(
	'setup_theme',
	function () {
		register_theme_directory( THAVEN_TESTS_ROOT . '/themes' );
	}
);
tests_add_filter(
	'init',
	function () {
		if ( class_exists( 'WC_Install' ) && ! get_option( 'thaven_tests_wc_installed' ) ) {
			WC_Install::install();
			update_option( 'thaven_tests_wc_installed', 1 );
		}
	},
	0
);

require $_tests_dir . '/includes/bootstrap.php';
require __DIR__ . '/class-thaven-testcase.php';
