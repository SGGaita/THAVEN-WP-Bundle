<?php
/**
 * Order tracking: "Packed" and "Out for delivery" statuses, a rider field, customer notes on
 * status changes, and the tracking timeline on the order page in My account and on Thank you.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Orders.
 */
class Thaven_Orders {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_statuses' ) );
		add_filter( 'wc_order_statuses', array( __CLASS__, 'order_statuses' ) );
		add_filter( 'woocommerce_order_is_paid_statuses', array( __CLASS__, 'paid_statuses' ) );
		add_filter( 'woocommerce_reports_order_statuses', array( __CLASS__, 'paid_statuses' ) );
		add_filter( 'woocommerce_valid_order_statuses_for_order_again', array( __CLASS__, 'paid_statuses' ) );
		add_filter( 'bulk_actions-edit-shop_order', array( __CLASS__, 'bulk_actions' ), 20 );
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( __CLASS__, 'bulk_actions' ), 20 );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'notify' ), 10, 4 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'save_rider' ) );
		add_action( 'woocommerce_view_order', array( __CLASS__, 'timeline_view' ), 5 );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'timeline_view' ), 5 );
	}

	/**
	 * Our statuses.
	 *
	 * @return array slug (without wc-) => label.
	 */
	public static function statuses() {
		return array(
			'packed'           => _x( 'Packed', 'Order status', 'thaven-core' ),
			'out-for-delivery' => _x( 'Out for delivery', 'Order status', 'thaven-core' ),
		);
	}

	/**
	 * Register them.
	 */
	public static function register_statuses() {
		$counts = array(
			/* translators: %s: number of orders */
			'packed'           => _n_noop( 'Packed <span class="count">(%s)</span>', 'Packed <span class="count">(%s)</span>', 'thaven-core' ),
			/* translators: %s: number of orders */
			'out-for-delivery' => _n_noop( 'Out for delivery <span class="count">(%s)</span>', 'Out for delivery <span class="count">(%s)</span>', 'thaven-core' ),
		);
		foreach ( self::statuses() as $slug => $label ) {
			register_post_status(
				'wc-' . $slug,
				array(
					'label'                     => $label,
					'public'                    => false,
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					'label_count'               => $counts[ $slug ],
				)
			);
		}
	}

	/**
	 * Insert after Processing.
	 *
	 * @param array $list Statuses.
	 * @return array
	 */
	public static function order_statuses( $list ) {
		$out = array();
		foreach ( $list as $k => $v ) {
			$out[ $k ] = $v;
			if ( 'wc-processing' === $k ) {
				foreach ( self::statuses() as $slug => $label ) {
					$out[ 'wc-' . $slug ] = $label;
				}
			}
		}
		return $out;
	}

	/**
	 * Treat them as paid.
	 *
	 * @param array $list Statuses (without wc-).
	 * @return array
	 */
	public static function paid_statuses( $list ) {
		return array_values( array_unique( array_merge( (array) $list, array_keys( self::statuses() ) ) ) );
	}

	/**
	 * Bulk "Change status to …" actions.
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public static function bulk_actions( $actions ) {
		foreach ( self::statuses() as $slug => $label ) {
			/* translators: %s: status */
			$actions[ 'mark_' . $slug ] = sprintf( __( 'Change status to %s', 'thaven-core' ), strtolower( $label ) );
		}
		return $actions;
	}

	/**
	 * Tell the customer (as a customer note, which WooCommerce emails).
	 *
	 * @param int      $order_id Order ID.
	 * @param string   $from     From.
	 * @param string   $to       To.
	 * @param WC_Order $order    Order.
	 */
	public static function notify( $order_id, $from, $to, $order ) {
		unset( $order_id, $from );
		$rider = $order->get_meta( '_th_rider' );
		if ( 'packed' === $to ) {
			$msg = 'pickup' === self::delivery_type( $order )
				? __( 'Good news: your order is packed and ready for pickup at our store.', 'thaven-core' )
				: __( 'Your order is packed and will be handed to our delivery partner shortly.', 'thaven-core' );
		} elseif ( 'out-for-delivery' === $to ) {
			/* translators: %s: rider name and phone */
			$msg = $rider ? sprintf( __( 'Your order is out for delivery with %s.', 'thaven-core' ), $rider ) : __( 'Your order is out for delivery.', 'thaven-core' );
		} else {
			return;
		}
		$order->add_order_note( $msg, 1 );
	}

	/**
	 * Delivery type from the chosen shipping method.
	 *
	 * @param WC_Order $order Order.
	 * @return string pickup|delivery
	 */
	public static function delivery_type( $order ) {
		foreach ( $order->get_shipping_methods() as $m ) {
			if ( 'local_pickup' === $m->get_method_id() || 'pickup_location' === $m->get_method_id() ) {
				return 'pickup';
			}
		}
		return 'delivery';
	}

	/**
	 * Rider meta box on the order screen.
	 */
	public static function meta_box() {
		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		add_meta_box( 'thaven-rider', __( 'Delivery rider', 'thaven-core' ), array( __CLASS__, 'meta_box_html' ), $screen, 'side', 'default' );
	}

	/**
	 * Meta box.
	 *
	 * @param WP_Post|WC_Order $obj Post or order.
	 */
	public static function meta_box_html( $obj ) {
		$order = $obj instanceof WC_Order ? $obj : wc_get_order( $obj->ID );
		$rider = $order ? $order->get_meta( '_th_rider' ) : '';
		wp_nonce_field( 'thaven_rider', 'thaven_rider_nonce' );
		echo '<p><label for="th-rider">' . esc_html__( 'Rider name and phone', 'thaven-core' ) . '</label><input type="text" class="widefat" id="th-rider" name="th_rider" value="' . esc_attr( $rider ) . '" placeholder="Kevin · 0722 000 111"></p>';
		echo '<p class="description">' . esc_html__( 'Shown to the customer when you set the order to "Out for delivery".', 'thaven-core' ) . '</p>';
	}

	/**
	 * Save the rider.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function save_rider( $order_id ) {
		if ( ! isset( $_POST['thaven_rider_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['thaven_rider_nonce'] ), 'thaven_rider' ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( $order && isset( $_POST['th_rider'] ) ) {
			$order->update_meta_data( '_th_rider', sanitize_text_field( wp_unslash( $_POST['th_rider'] ) ) );
			$order->save_meta_data();
		}
	}

	/**
	 * Timeline steps.
	 *
	 * @return string[]
	 */
	public static function steps() {
		return array(
			__( 'Placed', 'thaven-core' ),
			__( 'Paid', 'thaven-core' ),
			__( 'Packed', 'thaven-core' ),
			__( 'Out for delivery', 'thaven-core' ),
			__( 'Delivered', 'thaven-core' ),
		);
	}

	/**
	 * Which step an order is at (-1 for cancelled, refunded or failed).
	 *
	 * @param WC_Order $order Order.
	 * @return int
	 */
	public static function step( $order ) {
		$map = array(
			'pending'          => 0,
			'on-hold'          => 0,
			'processing'       => 1,
			'packed'           => 2,
			'out-for-delivery' => 3,
			'completed'        => 4,
		);
		$s   = $order->get_status();
		return isset( $map[ $s ] ) ? $map[ $s ] : -1;
	}

	/**
	 * Timeline HTML.
	 *
	 * @param string[] $steps Step labels.
	 * @param int      $at    Current step.
	 * @return string
	 */
	public static function timeline( $steps, $at ) {
		$n   = count( $steps );
		$pct = $n > 1 ? max( 0, min( 100, $at / ( $n - 1 ) * 100 ) ) : 0;
		$h   = '<ol class="th-timeline" style="--th-progress:' . esc_attr( (string) round( $pct, 2 ) ) . '%">';
		foreach ( $steps as $i => $label ) {
			$state = $i < $at ? 'done' : ( $i === $at ? 'current' : 'todo' );
			$h    .= '<li class="th-timeline__step is-' . $state . '"' . ( $i === $at ? ' aria-current="step"' : '' ) . '><span class="th-timeline__dot">' . ( $i <= $at ? thaven_icon( 'check', 14 ) : '' ) . '</span><span class="th-timeline__label">' . esc_html( $label ) . '</span></li>';
		}
		return $h . '</ol>';
	}

	/**
	 * Show the timeline on order pages.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function timeline_view( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		echo thaven_template( 'order-tracking', array( 'order' => $order ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
