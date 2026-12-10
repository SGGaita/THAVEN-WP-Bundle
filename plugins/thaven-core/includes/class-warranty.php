<?php
/**
 * Extended warranty: +6 or +12 months chosen on the product page, priced as a percentage of the
 * item, carried through cart, checkout and the order.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Warranty.
 */
class Thaven_Warranty {

	/**
	 * Hook in.
	 */
	public static function init() {
		if ( ! thaven_setting( 'warranty_enabled' ) ) {
			return;
		}
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'options' ), 5 );
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'add_cart_item_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'apply_prices' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'item_data' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_item_meta' ), 10, 3 );
	}

	/**
	 * Does this product offer extended warranty?
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function eligible( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return false;
		}
		$id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		return 'yes' === get_post_meta( $id, '_th_warranty', true ) && (float) $product->get_price() > 0;
	}

	/**
	 * Price of the extension.
	 *
	 * @param float $price  Item price.
	 * @param int   $months 6 or 12.
	 * @return float
	 */
	public static function fee( $price, $months ) {
		$pct = 12 === (int) $months ? (float) thaven_setting( 'warranty_12_pct' ) : ( 6 === (int) $months ? (float) thaven_setting( 'warranty_6_pct' ) : 0 );
		if ( $pct <= 0 ) {
			return 0.0;
		}
		$fee = (float) $price * $pct / 100;
		$fee = $fee >= 100 ? round( $fee / 100 ) * 100 : round( $fee );
		/**
		 * Filter the extended-warranty price.
		 *
		 * @param float $fee    Fee.
		 * @param float $price  Item price.
		 * @param int   $months Months.
		 */
		return (float) apply_filters( 'thaven_warranty_fee', max( 1, $fee ), (float) $price, (int) $months );
	}

	/**
	 * Radio buttons above Add to Cart.
	 */
	public static function options() {
		global $product;
		if ( ! self::eligible( $product ) ) {
			return;
		}
		$std   = (int) thaven_setting( 'warranty_months' );
		$price = (float) $product->get_price();
		$rows  = array(
			0  => array( sprintf( /* translators: %d: months */ __( 'Standard %d months', 'thaven-core' ), $std ), __( 'Included', 'thaven-core' ) ),
			6  => array( sprintf( /* translators: %d: total months */ __( '+6 months (%d total)', 'thaven-core' ), $std + 6 ), thaven_price_text( self::fee( $price, 6 ) ) ),
			12 => array( sprintf( /* translators: %d: total months */ __( '+12 months (%d total)', 'thaven-core' ), $std + 12 ), thaven_price_text( self::fee( $price, 12 ) ) ),
		);
		echo '<fieldset class="th-warranty"><legend>' . thaven_icon( 'shield', 18 ) . ' ' . esc_html__( 'Warranty', 'thaven-core' ) . '</legend>'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( $rows as $m => $r ) {
			echo '<label class="th-radio"><input type="radio" name="th_warranty" value="' . esc_attr( (string) $m ) . '"' . checked( 0, $m, false ) . '> <span>' . esc_html( $r[0] ) . '</span><b>' . esc_html( $r[1] ) . '</b></label>';
		}
		echo '</fieldset>';
	}

	/**
	 * Store the choice on the cart item.
	 *
	 * @param array $data       Cart item data.
	 * @param int   $product_id Product ID.
	 * @return array
	 */
	public static function add_cart_item_data( $data, $product_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce add-to-cart has no nonce.
		$m = isset( $_POST['th_warranty'] ) ? absint( $_POST['th_warranty'] ) : 0;
		if ( in_array( $m, array( 6, 12 ), true ) && self::eligible( wc_get_product( $product_id ) ) ) {
			$data['th_warranty'] = $m;
		}
		return $data;
	}

	/**
	 * Add the warranty price to the item price.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function apply_prices( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['th_warranty'] ) ) {
				continue;
			}
			$fresh = wc_get_product( ! empty( $item['variation_id'] ) ? $item['variation_id'] : $item['product_id'] );
			if ( ! $fresh ) {
				continue;
			}
			$base = (float) $fresh->get_price();
			$item['data']->set_price( $base + self::fee( $base, (int) $item['th_warranty'] ) );
		}
	}

	/**
	 * Show the warranty in cart and checkout.
	 *
	 * @param array $data Item data.
	 * @param array $item Cart item.
	 * @return array
	 */
	public static function item_data( $data, $item ) {
		if ( ! empty( $item['th_warranty'] ) ) {
			$fresh  = wc_get_product( ! empty( $item['variation_id'] ) ? $item['variation_id'] : $item['product_id'] );
			$data[] = array(
				'key'   => __( 'Extended warranty', 'thaven-core' ),
				'value' => sprintf( /* translators: 1: months, 2: price */ __( '+%1$d months (%2$s)', 'thaven-core' ), (int) $item['th_warranty'], $fresh ? thaven_price_text( self::fee( (float) $fresh->get_price(), (int) $item['th_warranty'] ) ) : '' ),
			);
		}
		return $data;
	}

	/**
	 * Save on the order item.
	 *
	 * @param WC_Order_Item_Product $order_item Order item.
	 * @param string                $key        Cart key.
	 * @param array                 $values     Cart item.
	 */
	public static function order_item_meta( $order_item, $key, $values ) {
		unset( $key );
		if ( ! empty( $values['th_warranty'] ) ) {
			$m = (int) $values['th_warranty'];
			$order_item->add_meta_data( '_th_warranty_months', $m, true );
			$order_item->add_meta_data( __( 'Extended warranty', 'thaven-core' ), sprintf( /* translators: 1: extra months, 2: total months */ __( '+%1$d months (%2$d months total)', 'thaven-core' ), $m, $m + (int) thaven_setting( 'warranty_months' ) ), true );
		}
	}
}
