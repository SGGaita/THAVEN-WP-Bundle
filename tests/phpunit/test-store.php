<?php
/**
 * Search, warranty, delivery, compare, orders.
 *
 * @package THAVEN
 */

/**
 * Store feature tests.
 */
class Test_Thaven_Store extends Thaven_TestCase {

	public function test_card_slider_only_with_several_pictures() {
		global $product;
		$att = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$att[] = self::factory()->attachment->create_object(
				array(
					'file'           => 'pic' . $i . '.jpg',
					'post_mime_type' => 'image/jpeg',
				)
			);
		}
		$product = $this->product();
		$product->set_image_id( $att[0] );
		$product->save();
		ob_start();
		Thaven_Catalog::loop_slider();
		$this->assertSame( '', ob_get_clean(), 'One picture: no slider.' );

		$product->set_gallery_image_ids( array( $att[1], $att[2], $att[1] ) );
		$product->save();
		$this->assertSame( $att, Thaven_Catalog::card_images( $product ) );
		ob_start();
		Thaven_Catalog::loop_slider();
		Thaven_Catalog::loop_thumbnail();
		Thaven_Catalog::loop_badges();
		$html = ob_get_clean();
		$this->assertSame( 3, substr_count( $html, 'class="th-slides__slide"' ) );
		$this->assertSame( 1, substr_count( $html, 'th-badges' ), 'Badges print once, with the slider.' );
		$this->assertStringContainsString( 'data-th-slide="1"', $html );
		$this->assertStringNotContainsString( '<a href="' . esc_url( $product->get_permalink() ) . '"><button', $html );
	}

	public function test_account_dashboard_and_profile() {
		$uid = self::factory()->user->create(
			array(
				'role'       => 'customer',
				'first_name' => 'Amina',
				'last_name'  => 'Otieno',
			)
		);
		wp_set_current_user( $uid );
		$order = wc_create_order( array( 'customer_id' => $uid ) );
		$order->add_product( $this->product(), 1 );
		$order->calculate_totals();
		$order->update_status( 'packed' );

		ob_start();
		Thaven_Account::profile_card();
		$profile = ob_get_clean();
		$this->assertStringContainsString( '>AO<', $profile );
		$this->assertStringContainsString( 'Amina Otieno', $profile );

		ob_start();
		Thaven_Account::dashboard_cards();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'Hi, Amina', $html );
		$this->assertStringContainsString( 'Order #' . $order->get_order_number(), $html );
		$this->assertStringContainsString( 'th-timeline', $html );
		$this->assertStringContainsString( 'th-pill--info', $html );
		$this->assertStringContainsString( 'No repairs in progress', $html );
		$this->assertSame( 'bad', Thaven_Account::order_tone( 'failed' ) );
	}

	public function test_search_finds_parts_by_model_and_sku() {
		$part = $this->product(
			array(
				'name' => 'Battery 60Wh',
				'sku'  => 'GJKNX',
				'fits' => array( 'Latitude 5490', 'Latitude 5590' ),
				'cond' => 'new',
			)
		);
		$this->product( array( 'name' => 'Unrelated mouse' ) );
		$ids = wp_list_pluck( Thaven_Search::suggest( '5490' ), 'id' );
		$this->assertContains( $part->get_id(), $ids );
		$this->assertSame( 'Latitude 5490', Thaven_Search::suggest( '5490' )[0]['fits'] );
		$this->assertContains( $part->get_id(), wp_list_pluck( Thaven_Search::suggest( 'gjknx' ), 'id' ) );
		$this->assertSame( array(), Thaven_Search::suggest( 'x' ) );
	}

	public function test_parts_for_a_laptop() {
		$laptop = $this->product( array( 'model' => 'Latitude 5490' ) );
		$part   = $this->product( array( 'fits' => array( 'Dell Latitude 5490' ) ) );
		$this->assertSame( array( $part->get_id() ), Thaven_Catalog::parts_for( $laptop ) );
	}

	public function test_warranty_fee_rounds_to_hundreds() {
		Thaven_Settings::update(
			array(
				'warranty_6_pct'  => 5,
				'warranty_12_pct' => 9,
			)
		);
		$this->assertSame( 1900.0, Thaven_Warranty::fee( 38500, 6 ) );
		$this->assertSame( 3500.0, Thaven_Warranty::fee( 38500, 12 ) );
		$this->assertSame( 0.0, Thaven_Warranty::fee( 38500, 3 ) );
		$this->assertSame( 50.0, Thaven_Warranty::fee( 1000, 6 ) );
	}

	public function test_warranty_eligibility() {
		$this->assertTrue( Thaven_Warranty::eligible( $this->product() ) );
		$this->assertFalse( Thaven_Warranty::eligible( $this->product( array( 'warranty' => 'no' ) ) ) );
	}

	public function test_delivery_estimate_before_and_after_cutoff() {
		update_option( 'timezone_string', 'Africa/Nairobi' );
		Thaven_Settings::update(
			array(
				'sameday_enabled' => 1,
				'sameday_cutoff'  => '14:00',
			)
		);
		$tz       = new DateTimeZone( 'Africa/Nairobi' );
		$thursday = ( new DateTimeImmutable( '2026-12-10 11:50', $tz ) )->getTimestamp();
		$e        = Thaven_Delivery::estimate( $thursday );
		$this->assertSame( 'sameday', $e['type'] );
		$this->assertSame( 130, $e['minutes'] );
		$this->assertStringContainsString( '2h 10m', $e['text'] );
		$this->assertSame( 'nextday', Thaven_Delivery::estimate( ( new DateTimeImmutable( '2026-12-10 15:00', $tz ) )->getTimestamp() )['type'] );
		$this->assertSame( 'nextday', Thaven_Delivery::estimate( ( new DateTimeImmutable( '2026-12-13 09:00', $tz ) )->getTimestamp() )['type'], 'Sunday' );
		Thaven_Settings::update( array( 'sameday_enabled' => 0 ) );
		$this->assertSame( 'off', Thaven_Delivery::estimate( $thursday )['type'] );
	}

	public function test_compare_is_capped() {
		Thaven_Settings::update( array( 'compare_max' => 2 ) );
		$a = $this->product()->get_id();
		$b = $this->product()->get_id();
		$c = $this->product()->get_id();
		Thaven_Shortlist::set( 'compare', array() );
		$this->assertTrue( Thaven_Shortlist::toggle( 'compare', $a )['added'] );
		$this->assertTrue( Thaven_Shortlist::toggle( 'compare', $b )['added'] );
		$full = Thaven_Shortlist::toggle( 'compare', $c );
		$this->assertTrue( $full['full'] );
		$this->assertSame( array( $a, $b ), $full['ids'] );
		$this->assertFalse( Thaven_Shortlist::toggle( 'compare', $a )['added'] );
		$this->assertSame( array( $b ), Thaven_Shortlist::get( 'compare' ) );
	}

	public function test_wishlist_for_signed_in_user() {
		$uid = self::factory()->user->create();
		wp_set_current_user( $uid );
		$p = $this->product()->get_id();
		Thaven_Shortlist::toggle( 'wishlist', $p );
		$this->assertSame( array( $p ), array_map( 'intval', get_user_meta( $uid, '_th_wishlist', true ) ) );
	}

	public function test_compare_table_highlights_differences() {
		$a    = $this->product( array( 'specs' => array( 'RAM' => '8GB' ) ) );
		$b    = $this->product( array( 'specs' => array( 'RAM' => '16GB' ) ) );
		$html = Thaven_Shortlist::compare_table( array( $a->get_id(), $b->get_id() ) );
		$this->assertStringContainsString( 'is-diff', $html );
		$this->assertStringContainsString( '16GB', $html );
		$this->assertStringContainsString( 'th-empty', Thaven_Shortlist::compare_table( array( $a->get_id() ) ) );
	}

	public function test_order_statuses_and_timeline() {
		Thaven_Orders::register_statuses();
		$this->assertArrayHasKey( 'wc-packed', Thaven_Orders::order_statuses( wc_get_order_statuses() ) );
		$this->assertContains( 'out-for-delivery', Thaven_Orders::paid_statuses( array( 'processing' ) ) );
		$order = wc_create_order();
		$this->assertSame( 0, Thaven_Orders::step( $order ) );
		$order->set_status( 'processing' );
		$this->assertSame( 1, Thaven_Orders::step( $order ) );
		$order->set_status( 'completed' );
		$this->assertSame( 4, Thaven_Orders::step( $order ) );
		$order->set_status( 'cancelled' );
		$this->assertSame( -1, Thaven_Orders::step( $order ) );
		$html = Thaven_Orders::timeline( Thaven_Orders::steps(), 2 );
		$this->assertSame( 2, substr_count( $html, 'is-done' ) );
		$this->assertStringContainsString( 'aria-current="step"', $html );
	}

	public function test_condition_filter_changes_query() {
		$_GET['th_cond'] = 'new,ex-uk-a';
		$q               = new WP_Query();
		Thaven_Catalog::apply_filters_to_query( $q );
		$meta = $q->get( 'meta_query' );
		$this->assertSame( array( 'new', 'ex-uk-a' ), end( $meta )['value'] );
		unset( $_GET['th_cond'] );
	}
}
