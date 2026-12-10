<?php
/**
 * My account: Wishlist and Repairs endpoints.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Account.
 */
class Thaven_Account {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_endpoints' ) );
		add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu' ) );
		add_filter( 'woocommerce_endpoint_wishlist_title', array( __CLASS__, 'title_wishlist' ) );
		add_filter( 'woocommerce_endpoint_repairs_title', array( __CLASS__, 'title_repairs' ) );
		add_action( 'woocommerce_account_wishlist_endpoint', array( __CLASS__, 'wishlist' ) );
		add_action( 'woocommerce_account_repairs_endpoint', array( __CLASS__, 'repairs' ) );
		add_action( 'woocommerce_account_dashboard', array( __CLASS__, 'dashboard_cards' ), 5 );
	}

	/**
	 * Register endpoints.
	 */
	public static function add_endpoints() {
		add_rewrite_endpoint( 'wishlist', EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( 'repairs', EP_ROOT | EP_PAGES );
	}

	/**
	 * Tell WooCommerce about them.
	 *
	 * @param array $vars Vars.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars['wishlist'] = 'wishlist';
		$vars['repairs']  = 'repairs';
		return $vars;
	}

	/**
	 * Menu items after Orders.
	 *
	 * @param array $items Items.
	 * @return array
	 */
	public static function menu( $items ) {
		$out = array();
		foreach ( $items as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'orders' === $k ) {
				$out['repairs']  = __( 'Repairs', 'thaven-core' );
				$out['wishlist'] = __( 'Wishlist', 'thaven-core' );
			}
		}
		if ( ! isset( $out['repairs'] ) ) {
			$out['repairs']  = __( 'Repairs', 'thaven-core' );
			$out['wishlist'] = __( 'Wishlist', 'thaven-core' );
		}
		return $out;
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public static function title_wishlist() {
		return __( 'Wishlist', 'thaven-core' );
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public static function title_repairs() {
		return __( 'My repairs', 'thaven-core' );
	}

	/**
	 * Repairs URL.
	 *
	 * @return string
	 */
	public static function repairs_url() {
		return function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'repairs' ) : home_url( '/' );
	}

	/**
	 * Wishlist content.
	 */
	public static function wishlist() {
		echo Thaven_Shortcodes::wishlist(); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * Repairs content.
	 */
	public static function repairs() {
		echo thaven_template( 'account-repairs', array( 'repairs' => Thaven_Repairs::for_user( get_current_user_id() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * Summary cards on the account dashboard.
	 */
	public static function dashboard_cards() {
		$uid     = get_current_user_id();
		$orders  = function_exists( 'wc_get_orders' ) ? wc_get_orders(
			array(
				'customer_id' => $uid,
				'limit'       => -1,
				'return'      => 'ids',
			)
		) : array();
		$repairs = array_filter(
			Thaven_Repairs::for_user( $uid ),
			function ( $r ) {
				return ! in_array( $r['status'], array( 'collected', 'cancelled' ), true );
			}
		);
		$cards   = array(
			array( __( 'Orders', 'thaven-core' ), count( $orders ), wc_get_account_endpoint_url( 'orders' ) ),
			array( __( 'Active repairs', 'thaven-core' ), count( $repairs ), self::repairs_url() ),
			array( __( 'Wishlist', 'thaven-core' ), count( Thaven_Shortlist::get( 'wishlist' ) ), wc_get_account_endpoint_url( 'wishlist' ) ),
		);
		echo '<div class="th-kpis">';
		foreach ( $cards as $c ) {
			echo '<a class="th-kpi" href="' . esc_url( $c[2] ) . '"><small>' . esc_html( $c[0] ) . '</small><b>' . (int) $c[1] . '</b></a>';
		}
		echo '</div>';
	}
}
