<?php
/**
 * M-Pesa STK Push flow: send the prompt, follow it, confirm the order.
 *
 * Order meta: _th_mpesa_req (CheckoutRequestID), _th_mpesa_sent, _th_mpesa_tries, _th_mpesa_state,
 * _th_mpesa_msg, _th_mpesa_receipt, _th_mpesa_phone (2547…), _th_mpesa_queried, _th_mpesa_demo.
 *
 * @package ThavenCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * M-Pesa payments.
 */
class Thaven_Mpesa {

	const ID        = 'thaven_mpesa';
	const MAX_TRIES = 5;

	/**
	 * Hooks (gateway registration lives in thaven-core.php so WooCommerce sees it early).
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'woocommerce_thankyou_' . self::ID, array( __CLASS__, 'thankyou_panel' ), 1 );
		add_filter( 'woocommerce_thankyou_order_received_text', array( __CLASS__, 'thankyou_text' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( __CLASS__, 'admin_receipt' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'demo_notice' ) );
	}

	/**
	 * Gateway settings with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( 'woocommerce_' . self::ID . '_settings', array() );
		return wp_parse_args(
			is_array( $s ) ? $s : array(),
			array(
				'enabled'         => 'no',
				'environment'     => 'demo',
				'type'            => 'paybill',
				'shortcode'       => '174379',
				'till'            => '',
				'consumer_key'    => '',
				'consumer_secret' => '',
				'passkey'         => 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919', // Safaricom's public sandbox passkey.
				'account_ref'     => '',
				'timeout'         => 60,
			)
		);
	}

	/**
	 * Daraja client for the saved settings.
	 *
	 * @return Thaven_Mpesa_Api
	 */
	public static function api() {
		$s = self::settings();
		return new Thaven_Mpesa_Api(
			array(
				'env'       => 'live' === $s['environment'] ? 'live' : 'sandbox',
				'key'       => trim( $s['consumer_key'] ),
				'secret'    => trim( $s['consumer_secret'] ),
				'shortcode' => trim( $s['shortcode'] ),
				'passkey'   => trim( $s['passkey'] ),
				'type'      => $s['type'],
				'till'      => trim( $s['till'] ),
			)
		);
	}

	/**
	 * Demo mode: no money moves; the payment is approved after a few seconds.
	 *
	 * @return bool
	 */
	public static function is_demo() {
		return 'demo' === self::settings()['environment'];
	}

	/**
	 * Demo mode is offered to everyone on local, development and staging sites, and only to store managers elsewhere.
	 *
	 * @return bool
	 */
	public static function demo_allowed() {
		return in_array( wp_get_environment_type(), array( 'local', 'development', 'staging' ), true ) || current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Secret part of the callback URL.
	 *
	 * @return string
	 */
	public static function callback_token() {
		$t = get_option( 'thaven_mpesa_cb_token' );
		if ( ! $t ) {
			$t = wp_generate_password( 32, false, false );
			update_option( 'thaven_mpesa_cb_token', $t, false );
		}
		return $t;
	}

	/**
	 * URL Safaricom calls with the result.
	 *
	 * @return string
	 */
	public static function callback_url() {
		return rest_url( 'thaven/v1/mpesa/callback/' . self::callback_token() );
	}

	/**
	 * Send (or re-send) the prompt to the shopper's phone.
	 *
	 * @param WC_Order $order Order.
	 * @return true|WP_Error
	 */
	public static function send( $order ) {
		$phone = (string) $order->get_meta( '_th_mpesa_phone' );
		if ( '' === $phone ) {
			$phone = Thaven_Checkout::mpesa_msisdn( $order->get_billing_phone() );
		}
		if ( '' === $phone ) {
			return new WP_Error( 'thaven_mpesa_phone', Thaven_Checkout::phone_error( self::ID, $order->get_billing_phone() ) );
		}
		$tries = (int) $order->get_meta( '_th_mpesa_tries' );
		if ( $tries >= self::MAX_TRIES ) {
			return new WP_Error( 'thaven_mpesa_tries', __( 'Too many attempts. Please choose another way to pay.', 'thaven-core' ) );
		}
		$last = (int) $order->get_meta( '_th_mpesa_sent' );
		if ( $last && time() - $last < 15 && 'waiting' === $order->get_meta( '_th_mpesa_state' ) ) {
			return new WP_Error( 'thaven_mpesa_wait', __( 'A prompt was sent a moment ago. Check your phone, or try again in a few seconds.', 'thaven-core' ) );
		}

		if ( self::is_demo() ) {
			$req = 'DEMO-' . strtoupper( wp_generate_password( 10, false, false ) );
			$order->update_meta_data( '_th_mpesa_demo', 1 );
		} else {
			$s   = self::settings();
			$ref = $s['account_ref'] ? $s['account_ref'] : $order->get_order_number();
			$res = self::api()->stk_push( $phone, (float) $order->get_total(), $ref, get_bloginfo( 'name' ), self::callback_url() );
			if ( is_wp_error( $res ) ) {
				/* translators: %s: error message */
				$order->add_order_note( sprintf( __( 'M-Pesa prompt failed: %s', 'thaven-core' ), $res->get_error_message() ) );
				return $res;
			}
			$req = (string) $res['CheckoutRequestID'];
		}
		$order->update_meta_data( '_th_mpesa_phone', $phone );
		$order->update_meta_data( '_th_mpesa_req', $req );
		$order->update_meta_data( '_th_mpesa_sent', time() );
		$order->update_meta_data( '_th_mpesa_queried', 0 );
		$order->update_meta_data( '_th_mpesa_tries', $tries + 1 );
		$order->update_meta_data( '_th_mpesa_state', 'waiting' );
		$order->delete_meta_data( '_th_mpesa_msg' );
		/* translators: 1: masked phone, 2: attempt number */
		$order->add_order_note( sprintf( __( 'M-Pesa prompt sent to %1$s (attempt %2$d).', 'thaven-core' ), self::mask( $phone ), $tries + 1 ) . ( self::is_demo() ? ' ' . __( 'Demo mode: no money is collected.', 'thaven-core' ) : '' ) );
		$order->save();
		return true;
	}

	/**
	 * 254712345678 → 0712 ••• 678.
	 *
	 * @param string $msisdn Number.
	 * @return string
	 */
	public static function mask( $msisdn ) {
		$local = '0' . substr( (string) $msisdn, -9 );
		return substr( $local, 0, 4 ) . ' ••• ' . substr( $local, -3 );
	}

	/**
	 * Mark the order paid.
	 *
	 * @param WC_Order $order   Order.
	 * @param string   $receipt M-Pesa receipt code ('' when only the status query confirmed it).
	 * @param float    $amount  Amount paid (0 = unknown).
	 */
	public static function complete( $order, $receipt, $amount = 0.0 ) {
		if ( $receipt && ! $order->get_meta( '_th_mpesa_receipt' ) ) {
			$order->update_meta_data( '_th_mpesa_receipt', $receipt );
		}
		$order->update_meta_data( '_th_mpesa_state', 'paid' );
		$order->save();
		if ( $order->is_paid() ) {
			if ( $receipt ) {
				/* translators: %s: receipt code */
				$order->add_order_note( sprintf( __( 'M-Pesa receipt %s received.', 'thaven-core' ), $receipt ) );
			}
			return;
		}
		$demo = (bool) $order->get_meta( '_th_mpesa_demo' );
		if ( $amount > 0 && $amount + 0.5 < (float) $order->get_total() ) {
			/* translators: 1: amount paid, 2: receipt */
			$order->update_status( 'on-hold', sprintf( __( 'M-Pesa paid %1$s (receipt %2$s), less than the order total. Please check before sending.', 'thaven-core' ), wc_price( $amount ), $receipt ) );
			return;
		}
		$order->payment_complete( $receipt );
		$note = $receipt
			/* translators: %s: receipt code */
			? sprintf( __( 'Paid with M-Pesa. Receipt %s.', 'thaven-core' ), $receipt )
			: __( 'Paid with M-Pesa (confirmed by status check; the receipt code is added when M-Pesa sends it).', 'thaven-core' );
		$order->add_order_note( $note . ( $demo ? ' ' . __( 'DEMO: no money was received.', 'thaven-core' ) : '' ) );
	}

	/**
	 * Record a failed or cancelled prompt (the order stays unpaid so the shopper can retry).
	 *
	 * @param WC_Order $order Order.
	 * @param string   $state failed|cancelled|timeout.
	 * @param string   $msg   Message for the shopper.
	 */
	public static function fail( $order, $state, $msg ) {
		if ( $order->is_paid() ) {
			return;
		}
		$order->update_meta_data( '_th_mpesa_state', $state );
		$order->update_meta_data( '_th_mpesa_msg', $msg );
		$order->save();
		/* translators: %s: reason */
		$order->add_order_note( sprintf( __( 'M-Pesa payment not completed: %s', 'thaven-core' ), $msg ) );
	}

	/**
	 * Apply a Daraja result code (callback or query).
	 *
	 * @param WC_Order $order   Order.
	 * @param int      $code    ResultCode.
	 * @param string   $desc    ResultDesc.
	 * @param string   $receipt Receipt.
	 * @param float    $amount  Amount.
	 */
	public static function apply_result( $order, $code, $desc, $receipt = '', $amount = 0.0 ) {
		$code = (int) $code;
		if ( 0 === $code ) {
			self::complete( $order, $receipt, $amount );
			return;
		}
		$map = array(
			1032 => array( 'cancelled', __( 'The payment was cancelled on the phone.', 'thaven-core' ) ),
			1037 => array( 'timeout', __( 'The phone did not respond in time.', 'thaven-core' ) ),
			1    => array( 'failed', __( 'There is not enough money in the M-Pesa account.', 'thaven-core' ) ),
			2001 => array( 'failed', __( 'The M-Pesa PIN was wrong.', 'thaven-core' ) ),
		);
		$hit = isset( $map[ $code ] ) ? $map[ $code ] : array( 'failed', $desc ? $desc : __( 'M-Pesa could not complete the payment.', 'thaven-core' ) );
		self::fail( $order, $hit[0], $hit[1] );
	}

	/**
	 * Where the payment stands, for the waiting screen.
	 *
	 * @param WC_Order $order Order.
	 * @return array
	 */
	public static function status( $order ) {
		$s       = self::settings();
		$timeout = max( 30, (int) $s['timeout'] );
		$state   = $order->is_paid() ? 'paid' : (string) $order->get_meta( '_th_mpesa_state' );
		$sent    = (int) $order->get_meta( '_th_mpesa_sent' );
		$age     = $sent ? time() - $sent : 0;

		if ( 'waiting' === $state ) {
			if ( $order->get_meta( '_th_mpesa_demo' ) ) {
				if ( $age >= (int) apply_filters( 'thaven_mpesa_demo_delay', 6 ) ) {
					self::complete( $order, 'DEMO' . strtoupper( wp_generate_password( 6, false, false ) ), (float) $order->get_total() );
				}
			} elseif ( $age >= 10 && time() - (int) $order->get_meta( '_th_mpesa_queried' ) >= 8 ) {
				// Callbacks cannot reach local or firewalled sites, so ask Daraja directly.
				$order->update_meta_data( '_th_mpesa_queried', time() );
				$order->save();
				$q = self::api()->stk_query( (string) $order->get_meta( '_th_mpesa_req' ) );
				if ( ! is_wp_error( $q ) && isset( $q['ResultCode'] ) && '' !== (string) $q['ResultCode'] ) {
					self::apply_result( $order, (int) $q['ResultCode'], isset( $q['ResultDesc'] ) ? $q['ResultDesc'] : '' );
				}
			}
			$order = wc_get_order( $order->get_id() );
			$state = $order->is_paid() ? 'paid' : (string) $order->get_meta( '_th_mpesa_state' );
			if ( 'waiting' === $state && $age > $timeout ) {
				$state = 'timeout';
			}
		}
		$tries = (int) $order->get_meta( '_th_mpesa_tries' );
		return array(
			'state'     => $state ? $state : 'new',
			'message'   => (string) $order->get_meta( '_th_mpesa_msg' ),
			'receipt'   => (string) $order->get_meta( '_th_mpesa_receipt' ),
			'left'      => max( 0, $timeout - $age ),
			'timeout'   => $timeout,
			'phone'     => self::mask( (string) $order->get_meta( '_th_mpesa_phone' ) ),
			'can_retry' => ! $order->is_paid() && $tries < self::MAX_TRIES,
			'demo'      => (bool) $order->get_meta( '_th_mpesa_demo' ),
		);
	}

	/**
	 * REST routes.
	 */
	public static function routes() {
		$order_args = array(
			'order' => array(
				'type'     => 'integer',
				'required' => true,
			),
			'key'   => array(
				'type'     => 'string',
				'required' => true,
			),
		);
		register_rest_route(
			'thaven/v1',
			'/mpesa/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_status' ),
				'permission_callback' => '__return_true',
				'args'                => $order_args,
			)
		);
		register_rest_route(
			'thaven/v1',
			'/mpesa/retry',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_retry' ),
				'permission_callback' => '__return_true',
				'args'                => $order_args,
			)
		);
		register_rest_route(
			'thaven/v1',
			'/mpesa/callback/(?P<token>[A-Za-z0-9]{32})',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_callback' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Order from REST params, checked against its order key.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WC_Order|WP_Error
	 */
	private static function order_from( $r ) {
		$order = wc_get_order( (int) $r['order'] );
		if ( ! $order || ! hash_equals( $order->get_order_key(), (string) $r['key'] ) || self::ID !== $order->get_payment_method() ) {
			return new WP_Error( 'thaven_mpesa_order', __( 'Order not found.', 'thaven-core' ), array( 'status' => 404 ) );
		}
		return $order;
	}

	/**
	 * GET status.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_status( $r ) {
		$order = self::order_from( $r );
		return is_wp_error( $order ) ? $order : rest_ensure_response( self::status( $order ) );
	}

	/**
	 * POST retry: send the prompt again.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_retry( $r ) {
		$order = self::order_from( $r );
		if ( is_wp_error( $order ) ) {
			return $order;
		}
		if ( $order->is_paid() ) {
			return rest_ensure_response( self::status( $order ) );
		}
		$sent = self::send( $order );
		if ( is_wp_error( $sent ) ) {
			return new WP_Error( $sent->get_error_code(), $sent->get_error_message(), array( 'status' => 400 ) );
		}
		return rest_ensure_response( self::status( wc_get_order( $order->get_id() ) ) );
	}

	/**
	 * POST callback from Safaricom.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response
	 */
	public static function rest_callback( $r ) {
		$ack = rest_ensure_response(
			array(
				'ResultCode' => 0,
				'ResultDesc' => 'Accepted',
			)
		);
		if ( ! hash_equals( self::callback_token(), (string) $r['token'] ) ) {
			return new WP_REST_Response( array( 'ResultCode' => 1 ), 403 );
		}
		$body = $r->get_json_params();
		$cb   = isset( $body['Body']['stkCallback'] ) ? $body['Body']['stkCallback'] : null;
		if ( ! is_array( $cb ) || empty( $cb['CheckoutRequestID'] ) ) {
			return $ack;
		}
		$orders = wc_get_orders(
			array(
				'limit'          => 1,
				'payment_method' => self::ID,
				// meta_key/meta_value work with both order storages (meta_query is HPOS-only).
				'meta_key'       => '_th_mpesa_req', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one lookup per callback.
				'meta_value'     => sanitize_text_field( $cb['CheckoutRequestID'] ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( ! $orders ) {
			return $ack;
		}
		$meta = array();
		if ( isset( $cb['CallbackMetadata']['Item'] ) && is_array( $cb['CallbackMetadata']['Item'] ) ) {
			foreach ( $cb['CallbackMetadata']['Item'] as $item ) {
				if ( isset( $item['Name'] ) ) {
					$meta[ $item['Name'] ] = isset( $item['Value'] ) ? $item['Value'] : '';
				}
			}
		}
		self::apply_result(
			$orders[0],
			isset( $cb['ResultCode'] ) ? (int) $cb['ResultCode'] : 1,
			isset( $cb['ResultDesc'] ) ? sanitize_text_field( $cb['ResultDesc'] ) : '',
			isset( $meta['MpesaReceiptNumber'] ) ? sanitize_text_field( $meta['MpesaReceiptNumber'] ) : '',
			isset( $meta['Amount'] ) ? (float) $meta['Amount'] : 0.0
		);
		return $ack;
	}

	/**
	 * Waiting screen script.
	 */
	public static function assets() {
		if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) {
			return;
		}
		wp_enqueue_script( 'thaven-mpesa', THAVEN_CORE_URL . 'assets/js/mpesa.js', array(), Thaven_Assets::ver( 'assets/js/mpesa.js' ), true );
		wp_localize_script(
			'thaven-mpesa',
			'thavenMpesa',
			array(
				'rest' => esc_url_raw( rest_url( 'thaven/v1/mpesa/' ) ),
				'i18n' => array(
					'paid'      => __( 'Payment received', 'thaven-core' ),
					'receipt'   => __( 'M-Pesa receipt', 'thaven-core' ),
					'timeout'   => __( 'We have not heard from M-Pesa yet', 'thaven-core' ),
					'timeoutTx' => __( 'If you did not get the prompt, send it again or choose another way to pay. Your order is saved.', 'thaven-core' ),
					'failed'    => __( 'Payment not completed', 'thaven-core' ),
					'sent'      => __( 'Prompt sent again. Check your phone.', 'thaven-core' ),
					'error'     => __( 'Something went wrong. Please try again.', 'thaven-core' ),
				),
			)
		);
	}

	/**
	 * "Check your phone" panel on the order received page.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function thankyou_panel( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$st = self::status( $order );
		echo thaven_template( // phpcs:ignore WordPress.Security.EscapeOutput -- template escapes.
			'mpesa-wait',
			array(
				'order'  => $order,
				'status' => $st,
				'amount' => $order->get_formatted_order_total(),
				'pay'    => $order->get_checkout_payment_url(),
			)
		);
	}

	/**
	 * Heading text while the payment is still open.
	 *
	 * @param string        $text  Text.
	 * @param WC_Order|null $order Order.
	 * @return string
	 */
	public static function thankyou_text( $text, $order ) {
		if ( $order instanceof WC_Order && self::ID === $order->get_payment_method() && ! $order->is_paid() ) {
			return __( 'Your order is saved. Approve the M-Pesa payment on your phone to complete it.', 'thaven-core' );
		}
		return $text;
	}

	/**
	 * Receipt in the order screen.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function admin_receipt( $order ) {
		if ( self::ID !== $order->get_payment_method() ) {
			return;
		}
		$receipt = (string) $order->get_meta( '_th_mpesa_receipt' );
		echo '<p><strong>' . esc_html__( 'M-Pesa', 'thaven-core' ) . ':</strong><br>';
		echo esc_html( self::mask( (string) $order->get_meta( '_th_mpesa_phone' ) ) );
		if ( $receipt ) {
			/* translators: %s: receipt code */
			echo '<br>' . esc_html( sprintf( __( 'Receipt %s', 'thaven-core' ), $receipt ) );
		}
		if ( $order->get_meta( '_th_mpesa_demo' ) ) {
			echo '<br><mark>' . esc_html__( 'Demo payment: no money received', 'thaven-core' ) . '</mark>';
		}
		echo '</p>';
	}

	/**
	 * Warn when demo mode is on for a live site.
	 */
	public static function demo_notice() {
		$s = self::settings();
		if ( 'yes' !== $s['enabled'] || 'demo' !== $s['environment'] || ! current_user_can( 'manage_woocommerce' ) || in_array( wp_get_environment_type(), array( 'local', 'development', 'staging' ), true ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . wp_kses_post(
			sprintf(
				/* translators: %s: settings URL */
				__( 'M-Pesa is in <strong>demo mode</strong>: payments are approved without any money moving. Only store managers can see it at checkout. <a href="%s">Switch to Sandbox or Live</a> before taking real orders.', 'thaven-core' ),
				esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . self::ID ) )
			)
		) . '</p></div>';
	}
}
