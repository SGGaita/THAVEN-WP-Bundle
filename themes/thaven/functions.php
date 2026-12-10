<?php
/**
 * THAVEN theme by Ascension Dynamics.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

define( 'THAVEN_THEME_VERSION', '1.0.0' );
define( 'THAVEN_THEME_DIR', get_template_directory() . '/' );
define( 'THAVEN_THEME_URL', get_template_directory_uri() . '/' );

require THAVEN_THEME_DIR . 'inc/setup.php';
require THAVEN_THEME_DIR . 'inc/customizer.php';
require THAVEN_THEME_DIR . 'inc/template-tags.php';
require THAVEN_THEME_DIR . 'inc/elementor.php';
if ( class_exists( 'WooCommerce' ) ) {
	require THAVEN_THEME_DIR . 'inc/woocommerce.php';
}
