<?php
/**
 * Wishlist and Compare.
 *
 * Wishlist: user meta _th_wishlist for signed-in customers, the thaven_wishlist cookie for guests
 * (merged into the account when they sign in). Compare: the thaven_compare cookie.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wishlist and compare lists.
 */
class Thaven_Shortlist {

	/**
	 * Lists changed during this request (so later reads see them before the cookie round-trip).
	 *
	 * @var array
	 */
	private static $pending = array();

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'woocommerce_before_shop_loop_item', array( __CLASS__, 'loop_heart' ), 5 );
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'loop_compare' ), 6 );
		add_action( 'wp_footer', array( __CLASS__, 'compare_bar_holder' ), 5 );
		add_action( 'wp_login', array( __CLASS__, 'merge_on_login' ), 10, 2 );
	}

	/**
	 * Cookie name.
	 *
	 * @param string $type wishlist|compare.
	 * @return string
	 */
	private static function cookie( $type ) {
		return 'compare' === $type ? 'thaven_compare' : 'thaven_wishlist';
	}

	/**
	 * Clean a list of IDs: published products only, unique, in order.
	 *
	 * @param array $ids IDs.
	 * @return int[]
	 */
	public static function clean( $ids ) {
		$out = array();
		foreach ( (array) $ids as $id ) {
			$id = absint( $id );
			if ( $id && ! in_array( $id, $out, true ) && 'product' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	/**
	 * Read a list.
	 *
	 * @param string $type wishlist|compare.
	 * @return int[]
	 */
	public static function get( $type ) {
		if ( isset( self::$pending[ $type ] ) ) {
			return self::$pending[ $type ];
		}
		if ( 'wishlist' === $type && is_user_logged_in() ) {
			return self::clean( get_user_meta( get_current_user_id(), '_th_wishlist', true ) );
		}
		$name = self::cookie( $type );
		$raw  = isset( $_COOKIE[ $name ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) : '';
		return self::clean( explode( ',', $raw ) );
	}

	/**
	 * Save a list.
	 *
	 * @param string $type wishlist|compare.
	 * @param int[]  $ids  IDs.
	 * @return int[]
	 */
	public static function set( $type, $ids ) {
		$ids = self::clean( $ids );
		if ( 'compare' === $type ) {
			$ids = array_slice( $ids, 0, (int) thaven_setting( 'compare_max' ) );
		}
		self::$pending[ $type ] = $ids;
		if ( 'wishlist' === $type && is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), '_th_wishlist', $ids );
			return $ids;
		}
		if ( ! headers_sent() ) {
			setcookie( self::cookie( $type ), implode( ',', $ids ), time() + 60 * DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), false );
		}
		return $ids;
	}

	/**
	 * Add or remove a product.
	 *
	 * @param string $type wishlist|compare.
	 * @param int    $id   Product ID.
	 * @return array ids, added (bool), full (bool).
	 */
	public static function toggle( $type, $id ) {
		$id   = absint( $id );
		$ids  = self::get( $type );
		$full = false;
		if ( in_array( $id, $ids, true ) ) {
			$ids   = array_values( array_diff( $ids, array( $id ) ) );
			$added = false;
		} elseif ( 'compare' === $type && count( $ids ) >= (int) thaven_setting( 'compare_max' ) ) {
			$added = false;
			$full  = true;
		} else {
			$ids[] = $id;
			$added = true;
		}
		$ids = self::set( $type, $ids );
		return array(
			'ids'   => $ids,
			'added' => $added && in_array( $id, $ids, true ),
			'full'  => $full,
		);
	}

	/**
	 * Merge a guest wishlist into the account on sign-in.
	 *
	 * @param string  $login Login.
	 * @param WP_User $user  User.
	 */
	public static function merge_on_login( $login, $user ) {
		unset( $login );
		$raw = isset( $_COOKIE['thaven_wishlist'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['thaven_wishlist'] ) ) : '';
		if ( '' === $raw ) {
			return;
		}
		$mine = (array) get_user_meta( $user->ID, '_th_wishlist', true );
		update_user_meta( $user->ID, '_th_wishlist', self::clean( array_merge( $mine, explode( ',', $raw ) ) ) );
		if ( ! headers_sent() ) {
			setcookie( 'thaven_wishlist', '', time() - HOUR_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN );
		}
	}

	/**
	 * Wishlist heart / button.
	 *
	 * @param int  $id    Product ID.
	 * @param bool $label Show a text label.
	 * @return string
	 */
	public static function wishlist_button( $id, $label = false ) {
		$on   = in_array( (int) $id, self::get( 'wishlist' ), true );
		$text = $on ? __( 'Saved', 'thaven-core' ) : __( 'Save', 'thaven-core' );
		return '<button type="button" class="th-wish' . ( $label ? ' th-btn th-btn--line' : '' ) . '" data-th-wish="' . (int) $id . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $on ? __( 'Remove from wishlist', 'thaven-core' ) : __( 'Add to wishlist', 'thaven-core' ) ) . '">' . thaven_icon( 'heart', 18 ) . ( $label ? '<span data-th-wish-label>' . esc_html( $text ) . '</span>' : '' ) . '</button>';
	}

	/**
	 * Compare toggle.
	 *
	 * @param int  $id       Product ID.
	 * @param bool $checkbox Checkbox style (cards) or button style (product page).
	 * @return string
	 */
	public static function compare_button( $id, $checkbox = false ) {
		$on = in_array( (int) $id, self::get( 'compare' ), true );
		if ( $checkbox ) {
			return '<label class="th-compare-check"><input type="checkbox" data-th-compare="' . (int) $id . '"' . checked( $on, true, false ) . '> ' . esc_html__( 'Compare', 'thaven-core' ) . '</label>';
		}
		return '<button type="button" class="th-btn th-btn--line" data-th-compare="' . (int) $id . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '">' . thaven_icon( 'compare', 18 ) . '<span>' . esc_html__( 'Compare', 'thaven-core' ) . '</span></button>';
	}

	/**
	 * Heart on product cards.
	 */
	public static function loop_heart() {
		global $product;
		if ( $product instanceof WC_Product ) {
			echo self::wishlist_button( $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	/**
	 * Compare checkbox on cards for products with specifications.
	 */
	public static function loop_compare() {
		global $product;
		if ( $product instanceof WC_Product && self::comparable( $product ) ) {
			echo self::compare_button( $product->get_id(), true ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	/**
	 * Show the Compare tick box for this product? Devices with a model and specs by default.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function comparable( $product ) {
		$ok = '' !== (string) get_post_meta( $product->get_id(), '_th_model', true ) && count( thaven_product_specs( $product ) ) >= 3;
		/**
		 * Filter whether a product card shows the Compare tick box.
		 *
		 * @param bool       $ok      Show it.
		 * @param WC_Product $product Product.
		 */
		return (bool) apply_filters( 'thaven_show_compare', $ok, $product );
	}

	/**
	 * Compare page URL.
	 *
	 * @return string
	 */
	public static function compare_url() {
		$page = (int) thaven_setting( 'compare_page' );
		return $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : '';
	}

	/**
	 * The sticky compare bar.
	 *
	 * @param int[] $ids IDs (defaults to the current list).
	 * @return string
	 */
	public static function compare_bar( $ids = null ) {
		$ids = null === $ids ? self::get( 'compare' ) : $ids;
		if ( ! $ids || is_page( (int) thaven_setting( 'compare_page' ) ) || ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() ) ) ) {
			return '';
		}
		$names = array();
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				$names[] = '<span>' . esc_html( $p->get_name() ) . '</span>';
			}
		}
		$url = self::compare_url();
		$max = (int) thaven_setting( 'compare_max' );
		$h   = '<div class="th-compare-bar__in"><strong>' . esc_html( sprintf( /* translators: 1: count, 2: max */ __( 'Compare (%1$d/%2$d)', 'thaven-core' ), count( $ids ), $max ) ) . '</strong>';
		$h  .= '<span class="th-compare-bar__names">' . implode( ' · ', $names ) . '</span>';
		$h  .= '<button type="button" class="th-btn th-btn--ghost th-btn--sm" data-th-compare-clear>' . esc_html__( 'Clear', 'thaven-core' ) . '</button>';
		if ( $url ) {
			$h .= '<a class="th-btn th-btn--primary th-btn--sm' . ( count( $ids ) < 2 ? ' is-disabled' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html__( 'Compare now', 'thaven-core' ) . '</a>';
		}
		return $h . '</div>';
	}

	/**
	 * Footer holder for the compare bar (JS refreshes it).
	 */
	public static function compare_bar_holder() {
		echo '<div class="th-compare-bar" data-th-compare-bar aria-live="polite">' . self::compare_bar() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * The comparison table.
	 *
	 * @param int[] $ids IDs.
	 * @return string
	 */
	public static function compare_table( $ids ) {
		$products = array_filter( array_map( 'wc_get_product', $ids ) );
		if ( count( $products ) < 2 ) {
			$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
			return '<div class="th-empty"><h2>' . esc_html__( 'Pick at least two products to compare', 'thaven-core' ) . '</h2><p>' . esc_html__( 'Tick "Compare" on product cards, or press Compare on a product page.', 'thaven-core' ) . '</p><a class="th-btn th-btn--primary" href="' . esc_url( $shop ) . '">' . esc_html__( 'Browse products', 'thaven-core' ) . '</a></div>';
		}
		$keys = array( __( 'Price', 'thaven-core' ), __( 'Condition', 'thaven-core' ) );
		foreach ( $products as $p ) {
			$keys = array_merge( $keys, array_keys( thaven_product_specs( $p ) ) );
		}
		$keys[] = __( 'Availability', 'thaven-core' );
		$keys   = array_values( array_unique( $keys ) );
		$h      = '<div class="th-compare-wrap"><table class="th-compare"><thead><tr><th scope="col"><span class="screen-reader-text">' . esc_html__( 'Specification', 'thaven-core' ) . '</span></th>';
		foreach ( $products as $p ) {
			$h .= '<th scope="col"><a class="th-compare__img" href="' . esc_url( get_permalink( $p->get_id() ) ) . '">' . $p->get_image( 'woocommerce_thumbnail' ) . '</a><a class="th-compare__name" href="' . esc_url( get_permalink( $p->get_id() ) ) . '">' . esc_html( $p->get_name() ) . '</a><button type="button" class="th-chip" data-th-compare="' . (int) $p->get_id() . '" data-th-compare-remove>' . esc_html__( 'Remove', 'thaven-core' ) . thaven_icon( 'x', 12 ) . '</button></th>';
		}
		$h .= '</tr></thead><tbody>';
		foreach ( $keys as $k ) {
			$vals = array();
			foreach ( $products as $p ) {
				$specs = thaven_product_specs( $p );
				$cond  = thaven_product_condition( $p );
				if ( __( 'Price', 'thaven-core' ) === $k ) {
					$vals[] = array( wp_strip_all_tags( $p->get_price_html() ), $p->get_price_html() );
				} elseif ( __( 'Condition', 'thaven-core' ) === $k ) {
					$v      = $cond ? thaven_conditions()[ $cond ]['label'] : '—';
					$vals[] = array( $v, esc_html( $v ) );
				} elseif ( __( 'Availability', 'thaven-core' ) === $k ) {
					$v      = $p->is_in_stock() ? ( $p->managing_stock() ? sprintf( /* translators: %d: stock */ __( '%d in stock', 'thaven-core' ), (int) $p->get_stock_quantity() ) : __( 'In stock', 'thaven-core' ) ) : __( 'Out of stock', 'thaven-core' );
					$vals[] = array( $v, esc_html( $v ) );
				} else {
					$v      = isset( $specs[ $k ] ) ? $specs[ $k ] : '—';
					$vals[] = array( $v, esc_html( $v ) );
				}
			}
			$diff = count( array_unique( wp_list_pluck( $vals, 0 ) ) ) > 1;
			$h   .= '<tr' . ( $diff ? ' class="is-diff"' : '' ) . '><th scope="row">' . esc_html( $k ) . '</th>';
			foreach ( $vals as $v ) {
				$h .= '<td>' . wp_kses_post( $v[1] ) . '</td>';
			}
			$h .= '</tr>';
		}
		$h .= '<tr><th scope="row"></th>';
		foreach ( $products as $p ) {
			$h .= '<td>' . ( $p->is_in_stock() && $p->is_purchasable() ? '<a class="th-btn th-btn--primary th-btn--sm" href="' . esc_url( $p->add_to_cart_url() ) . '">' . esc_html__( 'Add to Cart', 'thaven-core' ) . '</a>' : '' ) . '</td>';
		}
		$h .= '</tr></tbody></table></div><p class="th-muted">' . esc_html__( 'Highlighted rows are where the products differ.', 'thaven-core' ) . '</p>';
		return $h;
	}
}
