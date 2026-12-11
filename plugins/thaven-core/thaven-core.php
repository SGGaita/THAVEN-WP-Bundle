<?php
/**
 * Plugin Name:       THAVEN Core
 * Plugin URI:        https://ascensiondynamics.co/
 * Description:       Store features for the THAVEN WooCommerce template: product specs and condition grades, part compatibility, model and part-number search, WhatsApp ordering, compare, wishlist, extended warranty, delivery estimates, order tracking, repair bookings, Elementor widgets, a store dashboard, setup wizard, demo content and a Help Center.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Ascension Dynamics
 * Author URI:        https://ascensiondynamics.co/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       thaven-core
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 * Elementor tested up to: 4.4
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

define( 'THAVEN_CORE_VERSION', '1.0.0' );
define( 'THAVEN_CORE_FILE', __FILE__ );
define( 'THAVEN_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'THAVEN_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once THAVEN_CORE_DIR . 'includes/functions.php';
require_once THAVEN_CORE_DIR . 'includes/class-settings.php';
require_once THAVEN_CORE_DIR . 'includes/class-assets.php';
require_once THAVEN_CORE_DIR . 'includes/class-product-data.php';
require_once THAVEN_CORE_DIR . 'includes/class-catalog.php';
require_once THAVEN_CORE_DIR . 'includes/class-search.php';
require_once THAVEN_CORE_DIR . 'includes/class-whatsapp.php';
require_once THAVEN_CORE_DIR . 'includes/class-shortlist.php';
require_once THAVEN_CORE_DIR . 'includes/class-warranty.php';
require_once THAVEN_CORE_DIR . 'includes/class-delivery.php';
require_once THAVEN_CORE_DIR . 'includes/class-orders.php';
require_once THAVEN_CORE_DIR . 'includes/class-repairs.php';
require_once THAVEN_CORE_DIR . 'includes/class-account.php';
require_once THAVEN_CORE_DIR . 'includes/class-hero.php';
require_once THAVEN_CORE_DIR . 'includes/class-checkout.php';
require_once THAVEN_CORE_DIR . 'includes/payments/class-mpesa-api.php';
require_once THAVEN_CORE_DIR . 'includes/payments/class-mpesa.php';
require_once THAVEN_CORE_DIR . 'includes/class-shortcodes.php';
require_once THAVEN_CORE_DIR . 'includes/class-rest.php';
require_once THAVEN_CORE_DIR . 'includes/class-help.php';
require_once THAVEN_CORE_DIR . 'includes/elementor/class-elementor.php';

if ( is_admin() ) {
	require_once THAVEN_CORE_DIR . 'admin/class-admin.php';
	require_once THAVEN_CORE_DIR . 'admin/class-dashboard.php';
	require_once THAVEN_CORE_DIR . 'admin/class-repair-board.php';
	require_once THAVEN_CORE_DIR . 'admin/class-setup.php';
	require_once THAVEN_CORE_DIR . 'admin/class-demo.php';
	require_once THAVEN_CORE_DIR . 'admin/class-hero-admin.php';
}

/**
 * Start the plugin early on init: WooCommerce is loaded and translations may be used.
 */
function thaven_core_boot() {
	load_plugin_textdomain( 'thaven-core', false, dirname( plugin_basename( THAVEN_CORE_FILE ) ) . '/languages' );

	Thaven_Settings::init();
	Thaven_Repairs::init();
	Thaven_Help::init();
	Thaven_Elementor::init();
	Thaven_Rest::init();

	if ( is_admin() ) {
		Thaven_Admin::init();
		Thaven_Dashboard::init();
		Thaven_Repair_Board::init();
		Thaven_Setup::init();
		Thaven_Demo::init();
		Thaven_Hero_Admin::init();
	}

	if ( ! thaven_wc_active() ) {
		add_action( 'admin_notices', 'thaven_core_wc_notice' );
		return;
	}

	Thaven_Assets::init();
	Thaven_Product_Data::init();
	Thaven_Catalog::init();
	Thaven_Search::init();
	Thaven_WhatsApp::init();
	Thaven_Shortlist::init();
	Thaven_Warranty::init();
	Thaven_Delivery::init();
	Thaven_Checkout::init();
	Thaven_Mpesa::init();
	Thaven_Orders::init();
	Thaven_Account::init();
	Thaven_Shortcodes::init();
}
add_action( 'init', 'thaven_core_boot', 1 );

/**
 * Register the M-Pesa gateway (loaded only when WooCommerce asks for gateways).
 *
 * @param array $gateways Gateway classes.
 * @return array
 */
function thaven_core_gateways( $gateways ) {
	if ( class_exists( 'WC_Payment_Gateway' ) ) {
		require_once THAVEN_CORE_DIR . 'includes/payments/class-gateway-mpesa.php';
		$gateways[] = 'Thaven_Gateway_Mpesa';
	}
	return $gateways;
}
add_filter( 'woocommerce_payment_gateways', 'thaven_core_gateways' );

/**
 * M-Pesa in the block checkout.
 *
 * @param object $registry Payment method registry.
 */
function thaven_core_blocks_payments( $registry ) {
	if ( class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		require_once THAVEN_CORE_DIR . 'includes/payments/class-mpesa-blocks.php';
		$registry->register( new Thaven_Mpesa_Blocks() );
	}
}
add_action( 'woocommerce_blocks_payment_method_type_registration', 'thaven_core_blocks_payments' );

/**
 * WooCommerce is required.
 */
function thaven_core_wc_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p>' . esc_html__( 'THAVEN Core needs WooCommerce. Install and activate WooCommerce to use the THAVEN store features.', 'thaven-core' ) . '</p></div>';
}

/**
 * Declare compatibility with WooCommerce features (custom order tables, cart/checkout blocks).
 */
function thaven_core_wc_features() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', THAVEN_CORE_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', THAVEN_CORE_FILE, true );
	}
}
add_action( 'before_woocommerce_init', 'thaven_core_wc_features' );

/**
 * Activation: register endpoints and the repair post type, then flush rewrites once.
 */
function thaven_core_activate() {
	Thaven_Repairs::register();
	Thaven_Account::add_endpoints();
	if ( false === get_option( 'thaven_settings', false ) ) {
		add_option( 'thaven_settings', Thaven_Settings::defaults() );
	}
	update_option( 'thaven_core_version', THAVEN_CORE_VERSION );
	set_transient( 'thaven_core_activated', 1, 60 );
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'thaven_core_activate' );

/**
 * Deactivation: tidy rewrite rules.
 */
function thaven_core_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'thaven_core_deactivate' );
