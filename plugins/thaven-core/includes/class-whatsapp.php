<?php
/**
 * WhatsApp ordering: buttons with a pre-filled message on product cards and pages, a floating
 * chat button, and click counts for the store dashboard.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * WhatsApp.
 */
class Thaven_WhatsApp {

	/**
	 * Hook in.
	 */
	public static function init() {
		if ( thaven_setting( 'whatsapp_buttons' ) ) {
			add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'loop_button' ), 15 );
			add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'single_button' ), 5 );
		}
		if ( thaven_setting( 'whatsapp_floating' ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'floating' ) );
		}
	}

	/**
	 * Greeting with the store name.
	 *
	 * @return string
	 */
	public static function greeting() {
		return str_replace( '{store}', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), (string) thaven_setting( 'whatsapp_greeting' ) );
	}

	/**
	 * Message about a product.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function product_message( $product ) {
		$msg = self::greeting() . sprintf(
			/* translators: 1: product name, 2: price */
			__( "I'm interested in the %1\$s – %2\$s.\nIs it available?", 'thaven-core' ),
			wp_strip_all_tags( $product->get_name() ),
			thaven_price_text( (float) $product->get_price() )
		) . "\n" . get_permalink( $product->get_id() );
		/**
		 * Filter the pre-filled WhatsApp message for a product.
		 *
		 * @param string     $msg     Message.
		 * @param WC_Product $product Product.
		 */
		return (string) apply_filters( 'thaven_whatsapp_product_message', $msg, $product );
	}

	/**
	 * A WhatsApp button.
	 *
	 * @param string $message Message.
	 * @param string $label   Label.
	 * @param string $class   Extra classes.
	 * @param int    $product Product ID for click counts.
	 * @return string
	 */
	public static function button( $message, $label = '', $class = '', $product = 0 ) {
		$url = thaven_wa_url( $message );
		if ( ! $url ) {
			return '';
		}
		$label = $label ? $label : __( 'WhatsApp', 'thaven-core' );
		return '<a class="th-btn th-btn--wa ' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" data-th-wa="' . (int) $product . '">' . thaven_icon( 'whatsapp', 16 ) . '<span>' . esc_html( $label ) . '</span></a>';
	}

	/**
	 * Button on product cards.
	 */
	public static function loop_button() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		echo self::button( self::product_message( $product ), __( 'WhatsApp', 'thaven-core' ), 'th-btn--sm th-loop-wa', $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * Button on product pages.
	 */
	public static function single_button() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		echo '<div class="th-single-actions">';
		echo self::button( self::product_message( $product ), __( 'Ask on WhatsApp', 'thaven-core' ), 'th-single-wa', $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo Thaven_Shortlist::wishlist_button( $product->get_id(), true ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo Thaven_Shortlist::compare_button( $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</div>';
	}

	/**
	 * Floating chat button.
	 */
	public static function floating() {
		$url = thaven_wa_url( self::greeting() . __( 'I have a question.', 'thaven-core' ) );
		if ( ! $url ) {
			return;
		}
		echo '<a class="th-wa-float" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" data-th-wa="0" aria-label="' . esc_attr__( 'Chat with us on WhatsApp', 'thaven-core' ) . '">' . thaven_icon( 'whatsapp', 30 ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * Count a click.
	 *
	 * @param int $product_id Product ID (0 for general chats).
	 */
	public static function record( $product_id ) {
		$product_id = absint( $product_id );
		if ( $product_id && 'product' === get_post_type( $product_id ) ) {
			update_post_meta( $product_id, '_th_wa_clicks', (int) get_post_meta( $product_id, '_th_wa_clicks', true ) + 1 );
		}
		$stats = get_option( 'thaven_wa_stats', array() );
		$stats = is_array( $stats ) ? $stats : array();
		$day   = wp_date( 'Y-m-d' );
		$stats['total']        = ( isset( $stats['total'] ) ? (int) $stats['total'] : 0 ) + 1;
		$stats['days']         = isset( $stats['days'] ) && is_array( $stats['days'] ) ? $stats['days'] : array();
		$stats['days'][ $day ] = ( isset( $stats['days'][ $day ] ) ? (int) $stats['days'][ $day ] : 0 ) + 1;
		$stats['days']         = array_slice( $stats['days'], -30, 30, true );
		update_option( 'thaven_wa_stats', $stats, false );
	}

	/**
	 * Clicks in the last N days.
	 *
	 * @param int $days Days.
	 * @return int
	 */
	public static function clicks( $days = 30 ) {
		$stats = get_option( 'thaven_wa_stats', array() );
		$from  = wp_date( 'Y-m-d', time() - ( $days - 1 ) * DAY_IN_SECONDS );
		$n     = 0;
		foreach ( isset( $stats['days'] ) ? (array) $stats['days'] : array() as $d => $c ) {
			if ( $d >= $from ) {
				$n += (int) $c;
			}
		}
		return $n;
	}
}
