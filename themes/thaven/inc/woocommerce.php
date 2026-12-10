<?php
/**
 * WooCommerce integration: supports, layout wrappers, shop sidebar with THAVEN filters,
 * columns, cart count fragment.
 *
 * Templates are not overridden: the theme styles WooCommerce's own markup and adds to it
 * with hooks, so WooCommerce updates do not break the store.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Supports.
 */
function thaven_wc_setup() {
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width'         => 600,
			'gallery_thumbnail_image_width' => 160,
			'single_image_width'            => 900,
			'product_grid'                  => array(
				'default_columns' => 3,
				'min_columns'     => 2,
				'max_columns'     => 4,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'thaven_wc_setup' );

/**
 * Product pictures are shown whole (4:3 frame, contained), so do not crop thumbnails square.
 */
function thaven_wc_uncropped() {
	if ( '1:1' === get_option( 'woocommerce_thumbnail_cropping', '1:1' ) ) {
		update_option( 'woocommerce_thumbnail_cropping', 'uncropped' );
	}
}
add_action( 'after_switch_theme', 'thaven_wc_uncropped' );

/**
 * Replace WooCommerce's wrappers and sidebar with ours.
 */
function thaven_wc_hooks() {
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
	add_action( 'woocommerce_before_main_content', 'thaven_wc_open', 10 );
	add_action( 'woocommerce_after_main_content', 'thaven_wc_close', 10 );
	add_action( 'woocommerce_before_shop_loop', 'thaven_wc_chips', 5 );
}
add_action( 'wp', 'thaven_wc_hooks' );

/**
 * Is this a shop listing with the filters sidebar?
 *
 * @return bool
 */
function thaven_wc_has_sidebar() {
	return get_theme_mod( 'thaven_shop_sidebar', true ) && ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) );
}

/**
 * Open the layout.
 */
function thaven_wc_open() {
	echo '<div class="th-wrap th-wc' . ( thaven_wc_has_sidebar() ? ' th-wc--sidebar' : '' ) . '">';
	if ( thaven_wc_has_sidebar() ) {
		echo '<aside class="th-wc__side" id="th-filters" aria-label="' . esc_attr__( 'Filters', 'thaven' ) . '">';
		echo '<button type="button" class="th-btn th-btn--line th-btn--sm th-wc__close" data-th-filters-close>' . esc_html__( 'Close filters', 'thaven' ) . '</button>';
		if ( shortcode_exists( 'thaven_shop_filters' ) ) {
			echo do_shortcode( '[thaven_shop_filters]' );
		}
		if ( is_active_sidebar( 'shop' ) ) {
			dynamic_sidebar( 'shop' );
		}
		echo '</aside>';
	}
	echo '<main id="main" class="th-wc__main">';
}

/**
 * Close the layout.
 */
function thaven_wc_close() {
	echo '</main></div>';
}

/**
 * Filter chips and the mobile Filters button above the results.
 */
function thaven_wc_chips() {
	if ( thaven_wc_has_sidebar() ) {
		echo '<button type="button" class="th-btn th-btn--line th-btn--sm th-wc__open" data-th-filters-open aria-controls="th-filters">' . esc_html__( 'Filters', 'thaven' ) . '</button>';
	}
	if ( class_exists( 'Thaven_Catalog' ) ) {
		echo Thaven_Catalog::chips(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	}
}

/**
 * Products per row on shop pages.
 *
 * @return int
 */
function thaven_wc_columns() {
	return max( 2, min( 4, (int) get_theme_mod( 'thaven_shop_columns', 3 ) ) );
}
add_filter( 'loop_shop_columns', 'thaven_wc_columns' );

/**
 * Products per page.
 *
 * @return int
 */
function thaven_wc_per_page() {
	return thaven_wc_columns() * 4;
}
add_filter( 'loop_shop_per_page', 'thaven_wc_per_page' );

/**
 * Related products: 4 in a row.
 *
 * @param array $args Args.
 * @return array
 */
function thaven_wc_related( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'thaven_wc_related' );

/**
 * Keep the header cart count fresh after AJAX add to cart.
 *
 * @param array $fragments Fragments.
 * @return array
 */
function thaven_wc_fragments( $fragments ) {
	$fragments['span.th-cart-count'] = thaven_cart_count();
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'thaven_wc_fragments' );

/**
 * Breadcrumb markup.
 *
 * @param array $args Args.
 * @return array
 */
function thaven_wc_breadcrumb( $args ) {
	$args['delimiter']   = '<span class="th-crumb-sep" aria-hidden="true"> / </span>';
	$args['wrap_before'] = '<nav class="woocommerce-breadcrumb th-crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'thaven' ) . '">';
	return $args;
}
add_filter( 'woocommerce_breadcrumb_defaults', 'thaven_wc_breadcrumb' );
