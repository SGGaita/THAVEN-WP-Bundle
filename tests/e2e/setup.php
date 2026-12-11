<?php
/**
 * One-time E2E setup: import the demo, set the WhatsApp number, launch the store.
 * Run with: wp eval-file wp-content/thaven-tests/e2e/setup.php
 *
 * @package THAVEN
 */

if ( ! function_exists( 'thaven_wc_active' ) || ! class_exists( 'WooCommerce' ) ) {
	echo "Activate WooCommerce and THAVEN Core first.\n";
	exit( 1 );
}
if ( class_exists( 'WC_Install' ) ) {
	WC_Install::install(); // Make sure WooCommerce tables and pages exist on a fresh site.
}
require_once WP_PLUGIN_DIR . '/thaven-core/admin/class-demo.php';
require_once WP_PLUGIN_DIR . '/thaven-core/admin/class-setup.php';
Thaven_Demo::import();
Thaven_Settings::update( array( 'whatsapp_number' => '+254 712 000 000' ) );
update_option( 'woocommerce_coming_soon', 'no' );
update_option(
	'woocommerce_thaven_mpesa_settings',
	array(
		'enabled'     => 'yes',
		'environment' => 'demo',
	)
);
update_option( 'woocommerce_default_country', 'KE:KE30' );
Thaven_Setup::ensure_zones(
	array(
		'area'    => 'Nairobi',
		'state'   => '',
		'same'    => 300,
		'courier' => 500,
		'pickup'  => true,
	)
);
$cod            = (array) get_option( 'woocommerce_cod_settings', array() );
$cod['enabled'] = 'yes';
update_option( 'woocommerce_cod_settings', $cod );
$thaven_theme = wp_get_theme( 'thaven' );
if ( ! $thaven_theme->exists() || $thaven_theme->errors() ) {
	echo 'THAVEN theme problem: ' . ( $thaven_theme->errors() ? esc_html( $thaven_theme->errors()->get_error_message() ) : 'not found' ) . "\n";
	exit( 1 );
}
if ( 'thaven' !== get_stylesheet() ) {
	switch_theme( 'thaven' );
}
echo 'Active theme: ' . esc_html( get_stylesheet() ) . "\n";
flush_rewrite_rules();
echo "THAVEN E2E setup done\n";
