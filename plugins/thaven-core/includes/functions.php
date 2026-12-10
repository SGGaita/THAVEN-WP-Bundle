<?php
/**
 * Helper functions used across THAVEN Core and by the THAVEN theme.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is WooCommerce active?
 *
 * @return bool
 */
function thaven_wc_active() {
	return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
}

/**
 * One THAVEN setting, with its default.
 *
 * @param string $key Setting key.
 * @return mixed
 */
function thaven_setting( $key ) {
	$all = Thaven_Settings::all();
	return isset( $all[ $key ] ) ? $all[ $key ] : null;
}

/**
 * Condition grades. Filter `thaven_conditions` to add your own (e.g. "Refurbished Grade C").
 *
 * @return array[] slug => label, badge, description.
 */
function thaven_conditions() {
	$list = array(
		'new'         => array(
			'label'       => __( 'New', 'thaven-core' ),
			'badge'       => __( 'New', 'thaven-core' ),
			'class'       => 'new',
			'description' => __( 'Brand new, sealed in the box with the full manufacturer warranty.', 'thaven-core' ),
		),
		'ex-uk-a'     => array(
			'label'       => __( 'Ex-UK Grade A', 'thaven-core' ),
			'badge'       => __( 'Ex-UK Grade A', 'thaven-core' ),
			'class'       => 'grade-a',
			'description' => __( 'Imported from the UK with minimal signs of use and battery health of 80% or more. Fully tested by our technicians.', 'thaven-core' ),
		),
		'ex-uk-b'     => array(
			'label'       => __( 'Ex-UK Grade B', 'thaven-core' ),
			'badge'       => __( 'Ex-UK Grade B', 'thaven-core' ),
			'class'       => 'grade-b',
			'description' => __( 'Visible cosmetic marks such as scratches or scuffs that do not affect performance. Fully tested.', 'thaven-core' ),
		),
		'refurbished' => array(
			'label'       => __( 'Refurbished', 'thaven-core' ),
			'badge'       => __( 'Refurbished', 'thaven-core' ),
			'class'       => 'refurb',
			'description' => __( 'Restored by our technicians with replaced parts where needed, then tested and graded.', 'thaven-core' ),
		),
	);
	return (array) apply_filters( 'thaven_conditions', $list );
}

/**
 * The condition slug of a product, or '' when none is set.
 *
 * @param WC_Product|int $product Product.
 * @return string
 */
function thaven_product_condition( $product ) {
	$id = $product instanceof WC_Product ? $product->get_id() : (int) $product;
	if ( $product instanceof WC_Product && $product->get_parent_id() ) {
		$id = $product->get_parent_id();
	}
	$slug = (string) get_post_meta( $id, '_th_condition', true );
	return isset( thaven_conditions()[ $slug ] ) ? $slug : '';
}

/**
 * Parse "Label: value" lines into an ordered array.
 *
 * @param string $text Text.
 * @return array label => value
 */
function thaven_parse_specs( $text ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || false === strpos( $line, ':' ) ) {
			continue;
		}
		list( $label, $value ) = array_map( 'trim', explode( ':', $line, 2 ) );
		if ( '' !== $label && '' !== $value ) {
			$out[ sanitize_text_field( $label ) ] = sanitize_text_field( $value );
		}
	}
	return $out;
}

/**
 * Turn a specs array back into "Label: value" lines.
 *
 * @param array $specs Specs.
 * @return string
 */
function thaven_specs_to_text( $specs ) {
	$lines = array();
	foreach ( (array) $specs as $k => $v ) {
		$lines[] = $k . ': ' . $v;
	}
	return implode( "\n", $lines );
}

/**
 * Split text into trimmed, non-empty lines (commas also separate).
 *
 * @param string $text Text.
 * @return string[]
 */
function thaven_parse_lines( $text ) {
	$parts = preg_split( '/\r\n|\r|\n|,/', (string) $text );
	$parts = array_filter( array_map( 'trim', array_map( 'sanitize_text_field', $parts ) ), 'strlen' );
	return array_values( array_unique( $parts ) );
}

/**
 * Specifications of a product.
 *
 * @param WC_Product|int $product Product.
 * @return array label => value
 */
function thaven_product_specs( $product ) {
	$id    = $product instanceof WC_Product ? ( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) : (int) $product;
	$specs = get_post_meta( $id, '_th_specs', true );
	return (array) apply_filters( 'thaven_product_specs', is_array( $specs ) ? $specs : array(), $id );
}

/**
 * Models a part or accessory fits.
 *
 * @param WC_Product|int $product Product.
 * @return string[]
 */
function thaven_product_fits( $product ) {
	$id   = $product instanceof WC_Product ? ( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) : (int) $product;
	$fits = get_post_meta( $id, '_th_fits', true );
	return is_array( $fits ) ? $fits : array();
}

/**
 * The store WhatsApp number as digits only (international format, no +).
 *
 * @return string
 */
function thaven_wa_number() {
	$n = preg_replace( '/\D+/', '', (string) thaven_setting( 'whatsapp_number' ) );
	if ( 0 === strpos( $n, '0' ) && 10 === strlen( $n ) ) {
		$n = '254' . substr( $n, 1 ); // Kenyan local format to international.
	}
	return $n;
}

/**
 * A wa.me link with a pre-filled message.
 *
 * @param string $message Message.
 * @return string
 */
function thaven_wa_url( $message = '' ) {
	$n = thaven_wa_number();
	if ( ! $n ) {
		return '';
	}
	$url = 'https://wa.me/' . $n;
	return $message ? $url . '?text=' . rawurlencode( $message ) : $url;
}

/**
 * Plain-text price (for messages).
 *
 * @param float $amount Amount.
 * @return string
 */
function thaven_price_text( $amount ) {
	return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Is a Kenyan mobile number? Accepts 07XX/01XX, 2547XX and +2547XX with spaces or dashes.
 *
 * @param string $phone Phone.
 * @return bool
 */
function thaven_is_ke_mobile( $phone ) {
	return (bool) preg_match( '/^(?:\+?254|0)(7|1)\d{8}$/', preg_replace( '/[\s-]/', '', (string) $phone ) );
}

/**
 * Load a template. Themes can override it by copying it to `thaven-core/<name>.php` in the theme.
 *
 * @param string $name Template name without .php.
 * @param array  $args Variables for the template.
 * @return string HTML.
 */
function thaven_template( $name, $args = array() ) {
	$file = locate_template( 'thaven-core/' . $name . '.php' );
	if ( ! $file ) {
		$file = THAVEN_CORE_DIR . 'templates/' . $name . '.php';
	}
	if ( ! file_exists( $file ) ) {
		return '';
	}
	ob_start();
	$thaven = $args; // Available to templates as $thaven.
	include $file;
	return (string) ob_get_clean();
}

/**
 * Inline SVG icons (stroke icons, 24px grid).
 *
 * @param string $name Icon.
 * @param int    $size Size.
 * @return string
 */
function thaven_icon( $name, $size = 20 ) {
	$paths = array(
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
		'cart'     => '<path d="M3 4h2l2.4 11h11l2-8H7"/><circle cx="9" cy="19.5" r="1.5"/><circle cx="17" cy="19.5" r="1.5"/>',
		'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
		'heart'    => '<path d="M12 20s-7-4.4-9-9a4.8 4.8 0 0 1 9-3 4.8 4.8 0 0 1 9 3c-2 4.6-9 9-9 9z"/>',
		'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'x'        => '<path d="M6 6l12 12M18 6L6 18"/>',
		'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'truck'    => '<path d="M2 6h11v10H2zM13 10h4l3 3v3h-7"/><circle cx="6" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
		'shield'   => '<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
		'phone'    => '<rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18.5h2"/>',
		'card'     => '<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19"/>',
		'laptop'   => '<rect x="5" y="5" width="14" height="10" rx="1"/><path d="M2.5 18.5h19l-1.5-3.5h-16z"/>',
		'battery'  => '<rect x="6" y="4" width="12" height="17" rx="2"/><path d="M10 2.5h4M13 8l-3 5h4l-3 5"/>',
		'screen'   => '<rect x="3" y="4" width="18" height="12" rx="1"/><path d="M9 20h6M12 16v4"/>',
		'keyboard' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6 10h.01M9 10h.01M12 10h.01M15 10h.01M18 10h.01M7 14h10"/>',
		'chip'     => '<rect x="6" y="6" width="12" height="12" rx="1"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>',
		'plug'     => '<path d="M9 2v6M15 2v6M6 8h12v4a6 6 0 0 1-12 0zM12 18v4"/>',
		'wrench'   => '<path d="M14.5 6.5a4 4 0 0 0-5.3 5.3L3.5 17.5l3 3 5.7-5.7a4 4 0 0 0 5.3-5.3l-2.5 2.5-2.5-.5-.5-2.5z"/>',
		'compare'  => '<path d="M8 3v18M16 3v18M3 8h5M16 16h5M3 16h5M16 8h5"/>',
		'help'     => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17.5h.01"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pin'      => '<path d="M12 21s7-6.3 7-12a7 7 0 0 0-14 0c0 5.7 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
		'tag'      => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
		'doc'      => '<path d="M6 2.5h8l4 4V21.5H6z"/><path d="M14 2.5v4h4M9 12h6M9 16h6"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
	);
	if ( 'whatsapp' === $name ) {
		return '<svg class="th-icon th-icon--whatsapp" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2.2a9.7 9.7 0 0 0-8.4 14.6L2.3 21.8l5.1-1.3A9.7 9.7 0 1 0 12 2.2zm0 17.7a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 19.9zm4.4-6c-.2-.1-1.4-.7-1.7-.8-.2-.1-.4-.1-.5.1l-.8.9c-.1.2-.3.2-.5.1a6.6 6.6 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.1 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.5-.4h-.5a.9.9 0 0 0-.7.3 2.8 2.8 0 0 0-.9 2.1 4.9 4.9 0 0 0 1 2.6 11.2 11.2 0 0 0 4.3 3.8c1.6.7 2.2.7 3 .6.5-.1 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1l-.5-.3z"/></svg>';
	}
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="th-icon th-icon--' . esc_attr( $name ) . '" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Allowed SVG tags for wp_kses when echoing icons.
 *
 * @return array
 */
function thaven_kses_svg() {
	$common = array(
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'd'               => true,
		'cx'              => true,
		'cy'              => true,
		'r'               => true,
		'x'               => true,
		'y'               => true,
		'rx'              => true,
		'width'           => true,
		'height'          => true,
	);
	return array(
		'svg'    => array_merge(
			$common,
			array(
				'class'       => true,
				'viewbox'     => true,
				'aria-hidden' => true,
				'focusable'   => true,
				'role'        => true,
			)
		),
		'path'   => $common,
		'circle' => $common,
		'rect'   => $common,
	);
}

/**
 * Product IDs of the products the demo importer created.
 *
 * @return int[]
 */
function thaven_demo_product_ids() {
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_th_demo', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		)
	);
}
