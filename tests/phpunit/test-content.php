<?php
/**
 * Shortcodes, help and demo content.
 *
 * @package THAVEN
 */

/**
 * Content tests.
 */
class Test_Thaven_Content extends Thaven_TestCase {

	public function test_every_shortcode_is_registered() {
		foreach ( array_keys( Thaven_Shortcodes::tags() ) as $tag ) {
			$this->assertTrue( shortcode_exists( $tag ), $tag );
			$this->assertTrue( method_exists( 'Thaven_Shortcodes', Thaven_Shortcodes::tags()[ $tag ] ), $tag );
		}
	}

	public function test_hero_escapes_title() {
		$html = do_shortcode( '[thaven_hero title="Laptops <script>x</script>" whatsapp=""]' );
		$this->assertStringContainsString( 'Laptops &lt;script&gt;', $html );
		$this->assertStringNotContainsString( '<script>', $html );
	}

	public function test_products_shortcode_heading_and_empty() {
		$this->assertSame( '', do_shortcode( '[thaven_products type="sale" title="Deals"]' ) );
		$p = $this->product();
		$p->set_sale_price( '20000' );
		$p->save();
		$html = do_shortcode( '[thaven_products type="ids" ids="' . $p->get_id() . '" title="Deals" link_text="All" link_url="https://example.com/x"]' );
		$this->assertStringContainsString( '<h2>Deals</h2>', $html );
		$this->assertStringContainsString( 'https://example.com/x', $html );
	}

	public function test_help_articles_and_tokens() {
		$admin = Thaven_Help::articles( 'admin' );
		$this->assertArrayHasKey( 'welcome', $admin );
		$this->assertGreaterThanOrEqual( 15, count( $admin ) );
		$body = Thaven_Help::body( $admin['welcome'] );
		$this->assertStringNotContainsString( '{url:', $body );
		$this->assertStringNotContainsString( '{help:', $body );
		$this->assertStringContainsString( 'page=thaven-setup', $body );
		$faq = Thaven_Help::articles( 'faq' );
		$this->assertArrayHasKey( 'mpesa', $faq );
		$html = Thaven_Help::faq_html();
		$this->assertStringContainsString( 'th-faq__item', $html );
		$this->assertStringContainsString( '#th-faq-warranty', $html );
	}

	public function test_help_article_tokens_resolve_to_known_urls() {
		foreach ( Thaven_Help::articles( 'admin' ) as $id => $a ) {
			preg_match_all( '/\{url:([a-z0-9_:-]+)\}/', $a['body'], $m );
			foreach ( $m[1] as $key ) {
				$this->assertNotSame( '#', Thaven_Help::token_url( $key ), "$id uses unknown token $key" );
			}
		}
	}

	public function test_settings_sanitize() {
		$s = Thaven_Settings::sanitize(
			array(
				'whatsapp_number' => '<b>+254</b> 712',
				'sameday_cutoff'  => '25:99',
				'compare_max'     => 99,
				'low_stock'       => -3,
			)
		);
		$this->assertSame( '+254 712', $s['whatsapp_number'] );
		$this->assertSame( '14:00', $s['sameday_cutoff'] );
		$this->assertSame( 6, $s['compare_max'] );
		$this->assertSame( 3, $s['low_stock'] );
	}

	public function test_demo_menus_skip_missing_pages() {
		$pages = array(
			'repairs'  => 999999,
			'deals'    => 0,
			'help'     => self::factory()->post->create( array( 'post_type' => 'page' ) ),
			'compare'  => -1,
			'wishlist' => 0,
		);
		update_option( 'woocommerce_myaccount_page_id', 888888 );
		Thaven_Demo::menus( $pages );
		$footer = wp_get_nav_menu_items( (int) get_option( 'thaven_demo_menus' )['footer'] );
		$this->assertSame( array( 'Help $this->assertSame( array( 'Help & FAQ' ), wp_list_pluck( $footer, 'title' ) );amp; FAQ' ), wp_list_pluck( $footer, 'title' ) );
	}

	public function test_demo_import_and_remove() {
		$this->assertSame( 57, Thaven_Demo::import() );
		$this->assertCount( 57, thaven_demo_product_ids() );
		$id = wc_get_product_id_by_sku( 'GJKNX' );
		$this->assertContains( 'Latitude 5490', thaven_product_fits( $id ) );
		$this->assertNotEmpty( get_term_by( 'slug', 'laptops', 'product_cat' ) );
		$this->assertGreaterThan( 0, (int) get_option( 'page_on_front' ) );
		$this->assertGreaterThan( 0, (int) thaven_setting( 'repairs_page' ) );
		$this->assertSame( 57, Thaven_Demo::import(), 're-import does not duplicate' );
		$this->assertCount( 57, thaven_demo_product_ids() );
		Thaven_Demo::remove();
		$this->assertCount( 0, thaven_demo_product_ids() );
	}
}
