<?php
/**
 * Elementor compatibility: Theme Builder locations, theme colours and fonts as Elementor defaults,
 * and full-width pages.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register all Elementor Pro Theme Builder locations (header, footer, single, archive).
 *
 * @param \ElementorPro\Modules\ThemeBuilder\Classes\Locations_Manager $manager Manager.
 */
function thaven_elementor_locations( $manager ) {
	$manager->register_all_core_location();
}
add_action( 'elementor/theme/register_locations', 'thaven_elementor_locations' );

/**
 * Render an Elementor location if one is assigned.
 *
 * @param string $location header|footer|single|archive.
 * @return bool True when Elementor rendered it.
 */
function thaven_elementor_location( $location ) {
	return function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( $location );
}

/**
 * Let THAVEN colours and fonts drive Elementor (instead of Elementor's defaults) on theme activation.
 */
function thaven_elementor_defaults() {
	if ( false === get_option( 'elementor_disable_color_schemes', false ) ) {
		update_option( 'elementor_disable_color_schemes', 'yes' );
	}
	if ( false === get_option( 'elementor_disable_typography_schemes', false ) ) {
		update_option( 'elementor_disable_typography_schemes', 'yes' );
	}
	if ( false === get_option( 'elementor_cpt_support', false ) ) {
		update_option( 'elementor_cpt_support', array( 'page', 'post', 'product' ) );
	}
}
add_action( 'after_switch_theme', 'thaven_elementor_defaults' );

/**
 * Elementor's content width follows the THAVEN container.
 */
function thaven_elementor_container_width() {
	if ( ! did_action( 'elementor/loaded' ) ) {
		return;
	}
	$w = max( 960, min( 1920, (int) get_theme_mod( 'thaven_container', 1600 ) ) );
	// "body" outranks the Elementor Site Settings rule (.e-con{--container-max-width:1140px}), which loads later.
	// Each container still shrinks to the screen because Elementor uses min(100%, width).
	// Minus the theme gutters, so Elementor content lines up with the header and footer.
	$css = 'body .elementor-section.elementor-section-boxed>.elementor-container{max-width:calc(' . $w . 'px - 2 * var(--th-gutter, 28px))}body .e-con{--container-max-width:calc(' . $w . 'px - 2 * var(--th-gutter, 28px))}';
	wp_register_style( 'thaven-elementor-width', false, array(), THAVEN_THEME_VERSION );
	wp_enqueue_style( 'thaven-elementor-width' );
	wp_add_inline_style( 'thaven-elementor-width', $css );
}
add_action( 'wp_enqueue_scripts', 'thaven_elementor_container_width', 20 );
