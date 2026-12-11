<?php
/**
 * Checkout phone and address rules (#26).
 *
 * @package ThavenCore
 */

/**
 * Checkout tests.
 */
class Test_Thaven_Checkout extends Thaven_TestCase {

	public function test_mpesa_gateways_are_recognised() {
		$this->assertTrue( Thaven_Checkout::is_mpesa( 'mpesa' ) );
		$this->assertTrue( Thaven_Checkout::is_mpesa( 'woo-mpesa' ) );
		$this->assertTrue( Thaven_Checkout::is_mpesa( 'lipa_na_MPESA' ) );
		$this->assertTrue( Thaven_Checkout::is_mpesa( 'm-pesa' ) );
		$this->assertFalse( Thaven_Checkout::is_mpesa( 'cod' ) );
		$this->assertFalse( Thaven_Checkout::is_mpesa( '' ) );

		$extra = function () {
			return array( 'kopokopo' );
		};
		add_filter( 'thaven_mpesa_gateways', $extra );
		$this->assertTrue( Thaven_Checkout::is_mpesa( 'kopokopo' ) );
		remove_filter( 'thaven_mpesa_gateways', $extra );
	}

	/**
	 * @dataProvider phones
	 *
	 * @param string $typed    As typed.
	 * @param string $expected M-Pesa form, or '' when invalid.
	 */
	public function test_mpesa_msisdn( $typed, $expected ) {
		$this->assertSame( $expected, Thaven_Checkout::mpesa_msisdn( $typed ) );
	}

	public function phones() {
		return array(
			array( '0712345678', '254712345678' ),
			array( '0712 345 678', '254712345678' ),
			array( '0110-345-678', '254110345678' ),
			array( '+254 712 345 678', '254712345678' ),
			array( '254712345678', '254712345678' ),
			array( '(0712) 345678', '254712345678' ),
			array( '0212345678', '' ),
			array( '071234567', '' ),
			array( '+44 7700 900123', '' ),
			array( '', '' ),
		);
	}

	public function test_phone_error_only_for_mpesa() {
		$this->assertSame( '', Thaven_Checkout::phone_error( 'cod', '+44 7700 900123' ) );
		$this->assertSame( '', Thaven_Checkout::phone_error( 'mpesa', '0712 345 678' ) );
		$this->assertStringContainsString( 'Kenyan mobile', Thaven_Checkout::phone_error( 'mpesa', '0212345678' ) );
	}

	public function test_classic_checkout_validation() {
		$errors = new WP_Error();
		Thaven_Checkout::validate_classic(
			array(
				'payment_method' => 'mpesa',
				'billing_phone'  => '12345',
			),
			$errors
		);
		$this->assertSame( array( 'billing_phone_validation' ), $errors->get_error_codes() );

		$ok = new WP_Error();
		Thaven_Checkout::validate_classic(
			array(
				'payment_method' => 'mpesa',
				'billing_phone'  => '0712345678',
			),
			$ok
		);
		$this->assertFalse( $ok->has_errors() );
	}

	public function test_block_checkout_validation_and_stored_number() {
		$order = wc_create_order();
		$req   = new WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
		$req->set_param( 'payment_method', 'mpesa' );
		$req->set_param( 'billing_address', array( 'phone' => '+254 110 345 678' ) );
		Thaven_Checkout::validate_blocks( $order, $req );
		$this->assertSame( '254110345678', $order->get_meta( '_th_mpesa_phone' ) );

		$req->set_param( 'billing_address', array( 'phone' => '020 123 4567' ) );
		$this->expectException( \Automattic\WooCommerce\StoreApi\Exceptions\RouteException::class );
		Thaven_Checkout::validate_blocks( $order, $req );
	}

	public function test_kenya_address_labels() {
		$locale = Thaven_Checkout::ke_locale( array() );
		$this->assertSame( 'County', $locale['KE']['state']['label'] );
		$this->assertSame( 'Town', $locale['KE']['city']['label'] );
		$this->assertFalse( $locale['KE']['postcode']['required'] );
	}
}
