<?php
/**
 * Repairs.
 *
 * @package THAVEN
 */

/**
 * Repair tests.
 */
class Test_Thaven_Repairs extends Thaven_TestCase {

	/**
	 * A repair.
	 *
	 * @param array $over Overrides.
	 * @return int
	 */
	private function repair( $over = array() ) {
		return Thaven_Repairs::create(
			array_merge(
				array(
					'customer' => 'Jane',
					'phone'    => '0712345678',
					'email'    => 'jane@example.com',
					'device'   => 'Laptop',
					'brand'    => 'Dell',
					'model'    => 'Latitude 5490',
					'fault'    => 'Screen',
					'detail'   => '',
					'mode'     => 'Drop-off',
					'when'     => '',
					'deposit'  => 'due',
				),
				$over
			)
		);
	}

	public function test_create_sets_reference_title_and_status() {
		$id = $this->repair();
		$r  = Thaven_Repairs::get( $id );
		$this->assertSame( 'RP-' . $id, $r['ref'] );
		$this->assertSame( 'received', $r['status'] );
		$this->assertStringStartsWith( 'RP-' . $id . ' · Dell Latitude 5490', get_the_title( $id ) );
	}

	public function test_status_changes_are_logged_and_ready_emails_customer() {
		reset_phpmailer_instance();
		$id = $this->repair();
		$this->assertTrue( Thaven_Repairs::set_status( $id, 'ready' ) );
		$this->assertFalse( Thaven_Repairs::set_status( $id, 'ready' ), 'same status' );
		$this->assertFalse( Thaven_Repairs::set_status( $id, 'bogus' ) );
		$mail = tests_retrieve_phpmailer_instance()->get_sent();
		$this->assertSame( 'jane@example.com', $mail->to[0][0] );
		$this->assertGreaterThanOrEqual( 2, count( get_post_meta( $id, '_th_r_log', true ) ) );
	}

	public function test_quote_resets_approval() {
		$id = $this->repair();
		update_post_meta( $id, '_th_r_approved', 1 );
		Thaven_Repairs::set_quote( $id, 6500 );
		$r = Thaven_Repairs::get( $id );
		$this->assertSame( 6500.0, $r['quote'] );
		$this->assertEmpty( $r['approved'] );
	}

	public function test_validation() {
		$ok = array(
			'customer' => 'A',
			'model'    => 'T480',
			'phone'    => '0712345678',
			'email'    => '',
		);
		$this->assertSame( array(), Thaven_Repairs::validate( $ok ) );
		$e = Thaven_Repairs::validate(
			array(
				'customer' => '',
				'model'    => '',
				'phone'    => '12',
				'email'    => 'nope',
			)
		);
		$this->assertSame( array( 'customer', 'model', 'phone', 'email' ), array_keys( $e ) );
	}

	public function test_paid_deposit_order_marks_repair() {
		$id    = $this->repair();
		$pid   = Thaven_Repairs::deposit_product();
		$order = wc_create_order();
		$item  = $order->get_item( $order->add_product( wc_get_product( $pid ), 1 ) );
		$item->add_meta_data( '_th_repair_id', $id, true );
		$item->save();
		$order->calculate_totals();
		$order->update_status( 'processing' );
		$this->assertSame( 'paid', get_post_meta( $id, '_th_r_deposit', true ) );
		$this->assertSame( $order->get_id(), (int) get_post_meta( $id, '_th_r_order', true ) );
	}

	public function test_repairs_belong_to_user_by_email() {
		$uid = self::factory()->user->create( array( 'user_email' => 'jane@example.com' ) );
		$id  = $this->repair();
		$this->assertSame( array( $id ), wp_list_pluck( Thaven_Repairs::for_user( $uid ), 'id' ) );
		$this->assertTrue( Thaven_Repairs::owned_by( Thaven_Repairs::get( $id ), $uid ) );
		$other = self::factory()->user->create();
		$this->assertFalse( Thaven_Repairs::owned_by( Thaven_Repairs::get( $id ), $other ) );
	}
}
