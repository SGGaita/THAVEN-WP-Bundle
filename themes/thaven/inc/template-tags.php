<?php
/**
 * Template helpers.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * An icon: THAVEN Core's full set when the plugin is active, else a small built-in set.
 *
 * The theme never declares thaven_icon() itself, so activating THAVEN Core while the theme
 * is active cannot clash.
 *
 * @param string $name Icon.
 * @param int    $size Size.
 * @return string
 */
function thaven_theme_icon( $name, $size = 20 ) {
	if ( function_exists( 'thaven_icon' ) ) {
		return thaven_icon( $name, $size );
	}
	return thaven_theme_icon_fallback( $name, $size );
}

/**
 * Icons when THAVEN Core is not active.
 *
 * @param string $name Icon.
 * @param int    $size Size.
 * @return string
 */
function thaven_theme_icon_fallback( $name, $size = 20 ) {
	$paths = array(
		'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
		'cart'   => '<path d="M3 4h2l2.4 11h11l2-8H7"/><circle cx="9" cy="19.5" r="1.5"/><circle cx="17" cy="19.5" r="1.5"/>',
		'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
		'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'x'      => '<path d="M6 6l12 12M18 6L6 18"/>',
		'phone'  => '<rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18.5h2"/>',
		'truck'  => '<path d="M2 6h11v10H2zM13 10h4l3 3v3h-7"/><circle cx="6" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
		'shield' => '<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
		'pin'    => '<path d="M12 21s7-6.3 7-12a7 7 0 0 0-14 0c0 5.7 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
		'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="th-icon" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Allowed SVG markup for icons.
 *
 * @return array
 */
function thaven_theme_kses_svg() {
	if ( function_exists( 'thaven_kses_svg' ) ) {
		return thaven_kses_svg();
	}
	$a = array_fill_keys( array( 'class', 'width', 'height', 'viewbox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'aria-hidden', 'focusable', 'd', 'cx', 'cy', 'r', 'x', 'y', 'rx' ), true );
	return array(
		'svg'    => $a,
		'path'   => $a,
		'circle' => $a,
		'rect'   => $a,
	);
}

/**
 * Echo an icon.
 *
 * @param string $name Icon.
 * @param int    $size Size.
 */
function thaven_the_icon( $name, $size = 20 ) {
	echo wp_kses( thaven_theme_icon( $name, $size ), thaven_theme_kses_svg() );
}

/**
 * The logo: custom logo, or the THAVEN mark with the site name.
 */
function thaven_logo() {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}
	$c = thaven_theme_colors();
	echo '<a class="th-logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home">';
	echo '<svg class="th-logo__mark" width="32" height="32" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path d="M3 4h26v6H19v18h-6V10H3z" fill="' . esc_attr( $c['band'] ) . '"/><path d="M3 4h12v6H3z" fill="' . esc_attr( $c['accent'] ) . '"/><path d="M19 10h4v18h-4z" fill="' . esc_attr( $c['accent'] ) . '" opacity=".85"/></svg>';
	echo '<span class="th-logo__text">' . esc_html( get_bloginfo( 'name' ) ) . '</span></a>';
}

/**
 * Top bar message (used by the Customizer partial too).
 *
 * @return string
 */
function thaven_topbar_text() {
	return esc_html( (string) get_theme_mod( 'thaven_topbar_text', __( 'Same-day delivery in Nairobi · M-Pesa & card accepted · 6-month warranty', 'thaven' ) ) );
}

/**
 * Product search (THAVEN Core live search when available).
 */
function thaven_header_search() {
	if ( shortcode_exists( 'thaven_search' ) ) {
		echo do_shortcode( '[thaven_search]' );
		return;
	}
	?>
	<form class="th-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="th-header-s"><?php esc_html_e( 'Search', 'thaven' ); ?></label>
		<input type="search" id="th-header-s" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search by laptop model, part # or keyword...', 'thaven' ); ?>">
		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<input type="hidden" name="post_type" value="product">
		<?php endif; ?>
		<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'thaven' ); ?>"><?php thaven_the_icon( 'search', 20 ); ?></button>
	</form>
	<?php
}

/**
 * Cart count markup (refreshed by WooCommerce fragments).
 *
 * @return string
 */
function thaven_cart_count() {
	$n = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
	return '<span class="th-cart-count' . ( $n ? '' : ' is-empty' ) . '">' . (int) $n . '</span>';
}

/**
 * Header icons: account, cart, WhatsApp.
 */
function thaven_header_icons() {
	if ( class_exists( 'WooCommerce' ) && get_theme_mod( 'thaven_header_account', true ) ) {
		$label = is_user_logged_in() ? __( 'My account', 'thaven' ) : __( 'Sign in', 'thaven' );
		echo '<a class="th-icon-btn th-hide-sm" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '" aria-label="' . esc_attr( $label ) . '">';
		thaven_the_icon( 'user', 24 );
		echo '</a>';
	}
	if ( class_exists( 'WooCommerce' ) && get_theme_mod( 'thaven_header_cart', true ) ) {
		echo '<a class="th-icon-btn th-cart-link" href="' . esc_url( wc_get_cart_url() ) . '" aria-label="' . esc_attr__( 'Cart', 'thaven' ) . '">';
		thaven_the_icon( 'cart', 26 );
		echo wp_kses_post( thaven_cart_count() ) . '</a>';
	}
	if ( get_theme_mod( 'thaven_header_whatsapp', true ) && function_exists( 'thaven_wa_url' ) && thaven_wa_url() ) {
		$url = thaven_wa_url( class_exists( 'Thaven_WhatsApp' ) ? Thaven_WhatsApp::greeting() . __( 'I have a question.', 'thaven' ) : '' );
		echo '<a class="th-icon-btn th-icon-btn--wa" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" data-th-wa="0" aria-label="' . esc_attr__( 'Chat on WhatsApp', 'thaven' ) . '">';
		echo wp_kses( thaven_theme_icon( 'whatsapp', 24 ), thaven_theme_kses_svg() );
		echo '</a>';
	}
}

/**
 * Footer copyright line.
 *
 * @return string
 */
function thaven_copyright() {
	$text = (string) get_theme_mod( 'thaven_footer_copyright', __( '© {year} {site}. All rights reserved.', 'thaven' ) );
	return esc_html( str_replace( array( '{year}', '{site}' ), array( wp_date( 'Y' ), get_bloginfo( 'name' ) ), $text ) );
}

/**
 * Post date and author.
 */
function thaven_posted_on() {
	printf(
		'<p class="th-meta"><time datetime="%1$s">%2$s</time> · %3$s</p>',
		esc_attr( get_the_date( DATE_W3C ) ),
		esc_html( get_the_date() ),
		esc_html( get_the_author() )
	);
}
