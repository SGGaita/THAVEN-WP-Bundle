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
		add_action( 'woocommerce_before_account_navigation', array( __CLASS__, 'profile_card' ) );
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
	 * Profile card above the account menu.
	 */
	public static function profile_card() {
		if ( ! is_user_logged_in() ) {
			return;
		}
		$user  = wp_get_current_user();
		$name  = $user->first_name ? trim( $user->first_name . ' ' . $user->last_name ) : $user->display_name;
		$parts = preg_split( '/\s+/', trim( $name ) );
		$init  = strtoupper( substr( $parts[0], 0, 1 ) . ( isset( $parts[1] ) ? substr( $parts[1], 0, 1 ) : '' ) );
		$since = $user->user_registered ? date_i18n( 'M Y', strtotime( $user->user_registered ) ) : '';
		echo '<div class="th-acc-profile">';
		echo '<span class="th-acc-profile__avatar" aria-hidden="true">' . esc_html( $init ) . '</span>';
		echo '<div class="th-acc-profile__text"><b>' . esc_html( $name ) . '</b><small>' . esc_html( $user->user_email ) . '</small>';
		if ( $since ) {
			/* translators: %s: month and year */
			echo '<small>' . esc_html( sprintf( __( 'Customer since %s', 'thaven-core' ), $since ) ) . '</small>';
		}
		echo '</div></div>';
	}

	/**
	 * Data for the dashboard.
	 *
	 * @param int $uid User ID.
	 * @return array
	 */
	public static function summary( $uid ) {
		$orders  = function_exists( 'wc_get_orders' ) ? wc_get_orders(
			array(
				'customer_id' => $uid,
				'limit'       => 3,
				'orderby'     => 'date',
				'order'       => 'DESC',
				'paginate'    => true,
			)
		) : null;
		$repairs = array_values(
			array_filter(
				Thaven_Repairs::for_user( $uid ),
				function ( $r ) {
					return ! in_array( $r['status'], array( 'collected', 'cancelled' ), true );
				}
			)
		);
		return array(
			'orders'       => $orders ? $orders->orders : array(),
			'order_count'  => $orders ? (int) $orders->total : 0,
			'repairs'      => $repairs,
			'wishlist'     => count( Thaven_Shortlist::get( 'wishlist' ) ),
			'spent'        => function_exists( 'wc_get_customer_total_spent' ) ? (float) wc_get_customer_total_spent( $uid ) : 0,
		);
	}

	/**
	 * Status pill.
	 *
	 * @param string $label Label.
	 * @param string $tone  ok|info|warn|bad|muted.
	 * @return string
	 */
	public static function pill( $label, $tone ) {
		return '<span class="th-pill th-pill--' . esc_attr( $tone ) . '">' . esc_html( $label ) . '</span>';
	}

	/**
	 * Tone for an order status.
	 *
	 * @param string $status Status without wc-.
	 * @return string
	 */
	public static function order_tone( $status ) {
		$map = array(
			'completed'        => 'ok',
			'processing'       => 'info',
			'packed'           => 'info',
			'out-for-delivery' => 'info',
			'pending'          => 'warn',
			'on-hold'          => 'warn',
			'cancelled'        => 'bad',
			'failed'           => 'bad',
			'refunded'         => 'muted',
		);
		return isset( $map[ $status ] ) ? $map[ $status ] : 'muted';
	}

	/**
	 * The account dashboard: welcome, numbers, latest order, repairs, recent orders, help.
	 */
	public static function dashboard_cards() {
		$uid  = get_current_user_id();
		$user = wp_get_current_user();
		$d    = self::summary( $uid );
		$name = $user->first_name ? $user->first_name : $user->display_name;
		$shop = Thaven_Shortcodes::cat_url( 'laptops' );
		$rep  = thaven_setting( 'repairs_page' ) ? get_permalink( (int) thaven_setting( 'repairs_page' ) ) : '';
		$help = thaven_setting( 'help_page' ) ? get_permalink( (int) thaven_setting( 'help_page' ) ) : '';

		echo '<div class="th-acc-dash">';

		// Welcome.
		echo '<section class="th-acc-hero">';
		/* translators: %s: first name */
		echo '<div><h2>' . esc_html( sprintf( __( 'Hi, %s', 'thaven-core' ), $name ) ) . '</h2>';
		echo '<p>' . esc_html__( 'Track your orders, follow your repairs and pick up where you left off.', 'thaven-core' ) . '</p></div>';
		echo '<div class="th-acc-hero__actions">';
		echo '<a class="th-btn th-btn--white" href="' . esc_url( $shop ) . '">' . thaven_icon( 'laptop', 18 ) . esc_html__( 'Shop laptops', 'thaven-core' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $rep ) {
			echo '<a class="th-btn th-btn--ghost" href="' . esc_url( $rep ) . '">' . thaven_icon( 'wrench', 18 ) . esc_html__( 'Book a repair', 'thaven-core' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div></section>';

		// Numbers.
		$stats = array(
			array( 'cart', __( 'Orders', 'thaven-core' ), number_format_i18n( $d['order_count'] ), wc_get_account_endpoint_url( 'orders' ) ),
			array( 'wrench', __( 'Active repairs', 'thaven-core' ), number_format_i18n( count( $d['repairs'] ) ), self::repairs_url() ),
			array( 'heart', __( 'Wishlist', 'thaven-core' ), number_format_i18n( $d['wishlist'] ), wc_get_account_endpoint_url( 'wishlist' ) ),
			array( 'tag', __( 'Total spent', 'thaven-core' ), html_entity_decode( wp_strip_all_tags( wc_price( $d['spent'], array( 'decimals' => 0 ) ) ), ENT_QUOTES, 'UTF-8' ), wc_get_account_endpoint_url( 'orders' ) ),
		);
		echo '<div class="th-acc-stats">';
		foreach ( $stats as $s ) {
			echo '<a class="th-acc-stat" href="' . esc_url( $s[3] ) . '"><span class="th-acc-stat__icon">' . thaven_icon( $s[0], 20 ) . '</span><span><small>' . esc_html( $s[1] ) . '</small><b>' . esc_html( $s[2] ) . '</b></span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';

		echo '<div class="th-acc-grid">';

		// Latest order.
		echo '<section class="th-acc-card"><header><h3>' . esc_html__( 'Latest order', 'thaven-core' ) . '</h3>';
		if ( $d['orders'] ) {
			echo '<a href="' . esc_url( wc_get_account_endpoint_url( 'orders' ) ) . '">' . esc_html__( 'All orders', 'thaven-core' ) . '</a>';
		}
		echo '</header>';
		if ( $d['orders'] ) {
			$o    = $d['orders'][0];
			$step = Thaven_Orders::step( $o );
			echo '<div class="th-acc-order"><div><b>';
			/* translators: %s: order number */
			echo esc_html( sprintf( __( 'Order #%s', 'thaven-core' ), $o->get_order_number() ) ) . '</b>';
			echo '<small>' . esc_html( wc_format_datetime( $o->get_date_created() ) ) . ' · ';
			/* translators: %d: item count */
			echo esc_html( sprintf( _n( '%d item', '%d items', $o->get_item_count(), 'thaven-core' ), $o->get_item_count() ) ) . ' · ' . wp_kses_post( $o->get_formatted_order_total() ) . '</small></div>';
			echo self::pill( wc_get_order_status_name( $o->get_status() ), self::order_tone( $o->get_status() ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( $step >= 0 ) {
				echo Thaven_Orders::timeline( Thaven_Orders::steps(), $step ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '<a class="th-btn th-btn--line th-btn--sm" href="' . esc_url( $o->get_view_order_url() ) . '">' . esc_html__( 'View order', 'thaven-core' ) . '</a>';
		} else {
			echo '<div class="th-acc-empty">' . thaven_icon( 'cart', 28 ) . '<p>' . esc_html__( 'No orders yet. Your orders and their delivery progress will show here.', 'thaven-core' ) . '</p><a class="th-btn th-btn--primary th-btn--sm" href="' . esc_url( $shop ) . '">' . esc_html__( 'Start shopping', 'thaven-core' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</section>';

		// Repairs.
		echo '<section class="th-acc-card"><header><h3>' . esc_html__( 'Repairs', 'thaven-core' ) . '</h3><a href="' . esc_url( self::repairs_url() ) . '">' . esc_html__( 'All repairs', 'thaven-core' ) . '</a></header>';
		if ( $d['repairs'] ) {
			$statuses = Thaven_Repairs::statuses();
			$flow     = array( 'received', 'diagnosing', 'repairing', 'ready' );
			echo '<ul class="th-acc-list">';
			foreach ( array_slice( $d['repairs'], 0, 3 ) as $r ) {
				$device = trim( $r['brand'] . ' ' . $r['model'] );
				$tone   = 'ready' === $r['status'] ? 'ok' : 'info';
				$at     = array_search( $r['status'], $flow, true );
				echo '<li><span class="th-acc-list__icon">' . thaven_icon( 'wrench', 18 ) . '</span><div><b>' . esc_html( $device ? $device : $r['device'] ) . '</b><small>' . esc_html( $r['ref'] . ( $r['fault'] ? ' · ' . $r['fault'] : '' ) ) . '</small>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<span class="th-acc-meter" style="--th-meter:' . esc_attr( (string) ( false === $at ? 0 : ( $at + 1 ) * 25 ) ) . '%"></span></div>';
				echo self::pill( $statuses[ $r['status'] ], $tone ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</ul>';
		} else {
			echo '<div class="th-acc-empty">' . thaven_icon( 'wrench', 28 ) . '<p>' . esc_html__( 'No repairs in progress. Book one online and follow it here, step by step.', 'thaven-core' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( $rep ) {
				echo '<a class="th-btn th-btn--line th-btn--sm" href="' . esc_url( $rep ) . '">' . esc_html__( 'Book a repair', 'thaven-core' ) . '</a>';
			}
			echo '</div>';
		}
		echo '</section>';
		echo '</div>';

		// Recent orders.
		if ( count( $d['orders'] ) > 1 ) {
			echo '<section class="th-acc-card"><header><h3>' . esc_html__( 'Recent orders', 'thaven-core' ) . '</h3></header><ul class="th-acc-list">';
			foreach ( $d['orders'] as $o ) {
				/* translators: %s: order number */
				echo '<li><span class="th-acc-list__icon">' . thaven_icon( 'doc', 18 ) . '</span><div><a href="' . esc_url( $o->get_view_order_url() ) . '"><b>' . esc_html( sprintf( __( 'Order #%s', 'thaven-core' ), $o->get_order_number() ) ) . '</b></a><small>' . esc_html( wc_format_datetime( $o->get_date_created() ) ) . '</small></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<span class="th-acc-list__total">' . wp_kses_post( $o->get_formatted_order_total() ) . '</span>' . self::pill( wc_get_order_status_name( $o->get_status() ), self::order_tone( $o->get_status() ) ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</ul></section>';
		}

		// Help.
		$wa = thaven_wa_url( __( 'Hi, I need help with my account.', 'thaven-core' ) );
		echo '<section class="th-acc-help"><span class="th-acc-help__icon">' . thaven_icon( 'help', 22 ) . '</span><div><b>' . esc_html__( 'Need a hand?', 'thaven-core' ) . '</b><small>' . esc_html__( 'Questions about an order, warranty or repair? We usually reply within minutes.', 'thaven-core' ) . '</small></div><div class="th-acc-help__actions">'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $wa ) {
			echo '<a class="th-btn th-btn--wa th-btn--sm" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">' . thaven_icon( 'whatsapp', 16 ) . esc_html__( 'WhatsApp us', 'thaven-core' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( $help ) {
			echo '<a class="th-btn th-btn--line th-btn--sm" href="' . esc_url( $help ) . '">' . esc_html__( 'Help & FAQ', 'thaven-core' ) . '</a>';
		}
		echo '</div></section>';

		echo '</div>';
	}
}
