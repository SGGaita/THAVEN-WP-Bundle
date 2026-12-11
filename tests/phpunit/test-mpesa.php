<?php
/**
 * M-Pesa STK Push (#28, #31).
 *
 * @package ThavenCore
 */

/**
 * M-Pesa tests. Daraja is mocked with pre_http_request.
 */
class Test_Thaven_Mpesa extends Thaven_TestCase {

	/**
	 * Requests seen by the mock.
	 *
	 * @var array
	 */
	private $calls = array();

	/**
	 * Next query answer.
	 *
	 * @var array
	 */
	private $query = array( 'errorCode' => '500.001.1001' );

	public function set_up() {
		parent::set_up();
		require_once THAVEN_TESTS_ROOT . '/plugins/thaven-core/includes/payments/class-gateway-mpesa.php';
		update_option( 'woocommerce_currency', 'KES' );
		$this->calls = array();
		add_filter( 'pre_http_request', array( $this, 'mock' ), 10, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'mock' ), 10 );
		delete_option( 'woocommerce_thaven_mpesa_settings' );
		delete_transient( 'thaven_mpesa_tok_' . md5( 'sandboxKEY' ) );
		parent::tear_down();
	}

	/**
	 * Fake Daraja.
	 *
	 * @param mixed  $pre  Short-circuit.
	 * @param array  $args Args.
	 * @param string $url  URL.
	 * @return array
	 */
	public function mock( $pre, $args, $url ) {
		$this->calls[] = array( $url, $args );
		if ( false !== strpos( $url, '/oauth/' ) ) {
			$body = array(
				'access_token' => 'TOKEN123',
				'expires_in' => '3599',
			);
		} elseif ( false !== strpos( $url, '/stkpush/v1/processrequest' ) ) {
			$sent = json_decode( $args['body'], true );
			$body = 254700000001 === (int) $sent['PhoneNumber']
				? array(
					'errorCode' => '400.002.02',
					'errorMessage' => 'Bad Request - Invalid PhoneNumber',
				)
				: array(
					'MerchantRequestID' => 'M1',
					'CheckoutRequestID' => 'ws_CO_' . count( $this->calls ),
					'ResponseCode'      => '0',
					'CustomerMessage'   => 'Success. Request accepted for processing',
				);
		} else {
			$body = $this->query;
		}
		return array(
			'headers'  => array(),
			'body'     => wp_json_encode( $body ),
			'response' => array(
				'code' => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
		);
	}

	private function sandbox() {
		update_option(
			'woocommerce_thaven_mpesa_settings',
			array(
				'enabled'         => 'yes',
				'environment'     => 'sandbox',
				'consumer_key'    => 'KEY',
				'consumer_secret' => 'SECRET',
				'shortcode'       => '174379',
				'passkey'         => 'PASS',
				'timeout'         => 60,
			)
		);
	}

	private function order( $phone = '0712 345 678', $total = 1999.4 ) {
		$o = wc_create_order();
		$o->add_product( $this->product(), 1 ); // An order with products goes to Processing, not Completed.
		$o->set_billing_phone( $phone );
		$o->set_payment_method( Thaven_Mpesa::ID );
		$o->set_total( $total );
		$o->save();
		return $o;
	}

	public function test_password_and_timestamp() {
		$api = new Thaven_Mpesa_Api(
			array(
				'shortcode' => '174379',
				'passkey'   => 'abc',
			)
		);
		$this->assertSame( base64_encode( '174379abc20261211120000' ), $api->password( '20261211120000' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		// 09:00 UTC is 12:00 in Nairobi.
		$this->assertSame( '20261211120000', Thaven_Mpesa_Api::timestamp( gmmktime( 9, 0, 0, 12, 11, 2026 ) ) );
		$this->assertSame( 'https://sandbox.safaricom.co.ke', $api->base() );
	}

	public function test_sandbox_push_sends_daraja_request_and_caches_token() {
		$this->sandbox();
		$o = $this->order();
		$this->assertTrue( Thaven_Mpesa::send( $o ) );
		$push = json_decode( $this->calls[1][1]['body'], true );
		$this->assertSame( 'Bearer TOKEN123', $this->calls[1][1]['headers']['Authorization'] );
		$this->assertSame( 'CustomerPayBillOnline', $push['TransactionType'] );
		$this->assertSame( 2000, $push['Amount'], 'Amount is rounded up to whole shillings.' );
		$this->assertSame( '254712345678', $push['PhoneNumber'] );
		$this->assertStringContainsString( '/thaven/v1/mpesa/callback/' . Thaven_Mpesa::callback_token(), $push['CallBackURL'] );
		$o = wc_get_order( $o->get_id() );
		$this->assertSame( 'ws_CO_2', $o->get_meta( '_th_mpesa_req' ) );
		$this->assertSame( 'waiting', $o->get_meta( '_th_mpesa_state' ) );

		// Second order: token from cache, no second OAuth call.
		Thaven_Mpesa::send( $this->order() );
		$this->assertCount( 3, $this->calls );
	}

	public function test_daraja_error_is_reported() {
		$this->sandbox();
		$o   = $this->order( '0700000001' );
		$res = Thaven_Mpesa::send( $o );
		$this->assertWPError( $res );
		$this->assertSame( 'Bad Request - Invalid PhoneNumber', $res->get_error_message() );
	}

	public function test_callback_marks_order_processing_with_receipt() {
		$this->sandbox();
		$o = $this->order();
		Thaven_Mpesa::send( $o );
		$req = new WP_REST_Request( 'POST', '/thaven/v1/mpesa/callback/' . Thaven_Mpesa::callback_token() );
		$req->set_url_params( array( 'token' => Thaven_Mpesa::callback_token() ) );
		$req->set_header( 'content-type', 'application/json' );
		$req->set_body(
			wp_json_encode(
				array(
					'Body' => array(
						'stkCallback' => array(
							'MerchantRequestID' => 'M1',
							'CheckoutRequestID' => 'ws_CO_2',
							'ResultCode'        => 0,
							'ResultDesc'        => 'The service request is processed successfully.',
							'CallbackMetadata'  => array(
								'Item' => array(
									array(
										'Name'  => 'Amount',
										'Value' => 2000,
									),
									array(
										'Name'  => 'MpesaReceiptNumber',
										'Value' => 'TLB2K3X9QZ',
									),
									array(
										'Name'  => 'PhoneNumber',
										'Value' => 254712345678,
									),
								),
							),
						),
					),
				)
			)
		);
		$res = Thaven_Mpesa::rest_callback( $req );
		$this->assertSame( 0, $res->get_data()['ResultCode'] );
		$o = wc_get_order( $o->get_id() );
		$this->assertSame( 'processing', $o->get_status() );
		$this->assertSame( 'TLB2K3X9QZ', $o->get_meta( '_th_mpesa_receipt' ) );
		$this->assertSame( 'TLB2K3X9QZ', $o->get_transaction_id() );
		$this->assertSame( 'paid', Thaven_Mpesa::status( $o )['state'] );

		// Wrong token is refused.
		$bad = new WP_REST_Request( 'POST', '/thaven/v1/mpesa/callback/x' );
		$bad->set_url_params( array( 'token' => str_repeat( 'a', 32 ) ) );
		$this->assertSame( 403, Thaven_Mpesa::rest_callback( $bad )->get_status() );
	}

	public function test_short_payment_goes_on_hold() {
		$o = $this->order();
		Thaven_Mpesa::complete( $o, 'ABC123', 500 );
		$this->assertSame( 'on-hold', wc_get_order( $o->get_id() )->get_status() );
	}

	public function test_query_fallback_cancelled_then_timeout_then_retry() {
		$this->sandbox();
		$o = $this->order();
		Thaven_Mpesa::send( $o );
		$o->update_meta_data( '_th_mpesa_sent', time() - 20 );
		$o->save();

		// Still processing.
		$this->assertSame( 'waiting', Thaven_Mpesa::status( $o )['state'] );

		// Cancelled on the phone.
		$o = wc_get_order( $o->get_id() );
		$o->update_meta_data( '_th_mpesa_queried', 0 );
		$o->save();
		$this->query = array(
			'ResultCode' => '1032',
			'ResultDesc' => 'Request cancelled by user',
		);
		$st          = Thaven_Mpesa::status( $o );
		$this->assertSame( 'cancelled', $st['state'] );
		$this->assertTrue( $st['can_retry'] );
		$this->assertSame( 'pending', wc_get_order( $o->get_id() )->get_status(), 'Order stays unpaid and can be retried.' );

		// Retry through REST sends a new prompt.
		$r = new WP_REST_Request( 'POST', '/thaven/v1/mpesa/retry' );
		$r->set_param( 'order', $o->get_id() );
		$r->set_param( 'key', $o->get_order_key() );
		$res = Thaven_Mpesa::rest_retry( $r );
		$this->assertSame( 'waiting', $res->get_data()['state'] );
		$this->assertSame( '2', (string) wc_get_order( $o->get_id() )->get_meta( '_th_mpesa_tries' ) );

		// No answer for longer than the waiting time: timeout, still retryable.
		$o = wc_get_order( $o->get_id() );
		$o->update_meta_data( '_th_mpesa_sent', time() - 90 );
		$o->update_meta_data( '_th_mpesa_queried', time() );
		$o->save();
		$this->assertSame( 'timeout', Thaven_Mpesa::status( $o )['state'] );

		// Query says paid: Processing without a receipt yet.
		$o->update_meta_data( '_th_mpesa_queried', 0 );
		$o->save();
		$this->query = array(
			'ResultCode' => '0',
			'ResultDesc' => 'The service request is processed successfully.',
		);
		$this->assertSame( 'paid', Thaven_Mpesa::status( $o )['state'] );
		$this->assertSame( 'processing', wc_get_order( $o->get_id() )->get_status() );
	}

	public function test_status_needs_the_order_key() {
		$o = $this->order();
		$r = new WP_REST_Request( 'GET', '/thaven/v1/mpesa/status' );
		$r->set_param( 'order', $o->get_id() );
		$r->set_param( 'key', 'wrong' );
		$this->assertWPError( Thaven_Mpesa::rest_status( $r ) );
	}

	public function test_demo_mode_and_availability() {
		update_option(
			'woocommerce_thaven_mpesa_settings',
			array(
				'enabled'     => 'yes',
				'environment' => 'demo',
			)
		);
		$gw = new Thaven_Gateway_Mpesa();
		wp_set_current_user( 0 );
		$this->assertFalse( $gw->is_available(), 'Demo mode is hidden from shoppers on a production site.' );
		$admin = self::factory()->user->create_and_get( array( 'role' => 'administrator' ) );
		$admin->add_cap( 'manage_woocommerce' );
		wp_set_current_user( $admin->ID );
		$this->assertTrue( $gw->is_available() );

		$o = $this->order();
		$this->assertTrue( Thaven_Mpesa::send( $o ) );
		$this->assertCount( 0, $this->calls, 'Demo mode never calls Safaricom.' );
		$o = wc_get_order( $o->get_id() );
		$o->update_meta_data( '_th_mpesa_sent', time() - 10 );
		$o->save();
		$st = Thaven_Mpesa::status( $o );
		$this->assertSame( 'paid', $st['state'] );
		$this->assertStringStartsWith( 'DEMO', $st['receipt'] );

		update_option( 'woocommerce_currency', 'USD' );
		$this->assertFalse( ( new Thaven_Gateway_Mpesa() )->is_available(), 'M-Pesa needs KES.' );
	}

	public function test_sandbox_needs_keys() {
		update_option(
			'woocommerce_thaven_mpesa_settings',
			array(
				'enabled'     => 'yes',
				'environment' => 'sandbox',
			)
		);
		$this->assertFalse( ( new Thaven_Gateway_Mpesa() )->is_available() );
		$this->sandbox();
		$this->assertTrue( ( new Thaven_Gateway_Mpesa() )->is_available() );
	}
}
