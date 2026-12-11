<?php
/**
 * Hero slides and category sections.
 *
 * @package ThavenCore
 */

/**
 * Hero and category section tests.
 */
class Test_Thaven_Hero extends Thaven_TestCase {

	public function tear_down() {
		delete_option( Thaven_Hero::OPTION );
		delete_option( 'thaven_demo_hero' );
		parent::tear_down();
	}

	public function test_defaults_render_one_still_banner() {
		$html = Thaven_Hero::render();
		$this->assertStringContainsString( 'th-hero--slides', $html );
		$this->assertSame( 1, substr_count( $html, 'th-hero__slide ' ) );
		$this->assertStringNotContainsString( 'data-th-hero ', $html, 'One slide is not a slideshow.' );
		$this->assertStringContainsString( '<h1 class="th-hero__title">', $html );
		$this->assertStringContainsString( '--th-hero-h:440px', $html );
	}

	public function test_sanitize_cleans_and_skips_empty_slides() {
		$o = Thaven_Hero::sanitize(
			array(
				'height'    => 'nonsense',
				'height_px' => 99999,
				'mobile_px' => 50,
				'interval'  => 1,
				'autoplay'  => '1',
				'slides'    => array(
					array(
						'enabled'  => '1',
						'title'    => '<b>Big</b> sale',
						'btn1_url' => 'javascript:alert(1)',
						'btn2_url' => '{cat:chargers}',
						'bg'       => 'red',
						'layout'   => 'weird',
					),
					array( 'title' => '' ),
				),
			)
		);
		$this->assertSame( 'medium', $o['height'] );
		$this->assertSame( 1000, $o['height_px'] );
		$this->assertSame( 200, $o['mobile_px'] );
		$this->assertSame( 3, $o['interval'] );
		$this->assertCount( 1, $o['slides'] );
		$s = $o['slides'][0];
		$this->assertSame( 'Big sale', $s['title'] );
		$this->assertSame( '', $s['btn1_url'] );
		$this->assertSame( '{cat:chargers}', $s['btn2_url'] );
		$this->assertSame( '', $s['bg'] );
		$this->assertSame( 'split', $s['layout'] );
	}

	public function test_several_slides_make_a_slideshow() {
		$cat = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'slug'     => 'chargers',
				'name'     => 'Chargers',
			)
		);
		update_option(
			Thaven_Hero::OPTION,
			array(
				'height'    => 'custom',
				'height_px' => 520,
				'mobile_px' => 380,
				'autoplay'  => 1,
				'interval'  => 5,
				'slides'    => array(
					array(
						'enabled'   => 1,
						'title'     => 'One',
						'label'     => 'New',
						'offer'     => 'From KSh 2,500',
						'btn1_text' => 'Shop chargers',
						'btn1_url'  => '{cat:chargers}',
					),
					array(
						'enabled' => 1,
						'title'   => 'Two',
						'layout'  => 'background',
						'bg'      => '#0f3a40',
					),
					array(
						'enabled' => 0,
						'title'   => 'Hidden',
					),
				),
			)
		);
		$html = Thaven_Shortcodes::hero();
		$this->assertStringContainsString( 'data-th-hero', $html );
		$this->assertStringContainsString( 'data-autoplay="5000"', $html );
		$this->assertStringContainsString( '--th-hero-h:520px;--th-hero-hm:380px;', $html );
		$this->assertSame( 2, substr_count( $html, 'data-th-hero-to=' ) );
		$this->assertStringNotContainsString( 'Hidden', $html );
		$this->assertStringContainsString( '<h2 class="th-hero__title">Two</h2>', $html );
		$this->assertStringContainsString( 'th-hero__label', $html );
		$this->assertStringContainsString( 'From KSh 2,500', $html );
		$this->assertStringContainsString( esc_url( get_term_link( $cat ) ), $html );
		$this->assertStringContainsString( '--th-slide-bg:#0f3a40', $html );
		$this->assertStringContainsString( 'data-th-hero-pause', $html );

		// A title on the shortcode means "one banner".
		$single = Thaven_Shortcodes::hero( array( 'title' => 'Just this' ) );
		$this->assertStringNotContainsString( 'th-hero--slides', $single );
		$this->assertStringContainsString( 'Just this', $single );
	}

	public function test_saving_the_screen_clears_the_demo_flag() {
		update_option( 'thaven_demo_hero', 1 );
		$admin = self::factory()->user->create_and_get( array( 'role' => 'administrator' ) );
		$admin->add_cap( 'manage_woocommerce' ); // WooCommerce roles are not always installed in the test database.
		wp_set_current_user( $admin->ID );
		$nonce                = wp_create_nonce( 'thaven_hero' );
		$_POST['_wpnonce']    = $nonce;
		$_REQUEST['_wpnonce'] = $nonce;
		$_POST['thaven_hero']  = array(
			'height' => 'tall',
			'slides' => array(
				'a' => array(
					'enabled' => 1,
					'title' => 'Mine',
				),
			),
		);
		add_filter(
			'wp_redirect',
			function () {
				throw new Exception( 'redirect' );
			}
		);
		try {
			Thaven_Hero_Admin::save();
		} catch ( Exception $e ) {
			$this->assertSame( 'redirect', $e->getMessage() );
		}
		$this->assertFalse( get_option( 'thaven_demo_hero' ) );
		$this->assertSame( 'tall', get_option( Thaven_Hero::OPTION )['height'] );
		$this->assertSame( 'Mine', get_option( Thaven_Hero::OPTION )['slides'][0]['title'] );
	}

	public function test_category_sections() {
		$parent = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'slug'     => 'accessories',
				'name'     => 'Accessories',
			)
		);
		$terms  = array();
		foreach ( array(
			'chargers' => 'Chargers',
			'batteries' => 'Batteries',
		) as $slug => $name ) {
			$terms[ $slug ] = self::factory()->term->create(
				array(
					'taxonomy' => 'product_cat',
					'slug'     => $slug,
					'name'     => $name,
					'parent'   => $parent,
				)
			);
			$p              = $this->product();
			$p->set_category_ids( array( $terms[ $slug ] ) );
			$p->set_name( $name . ' item' );
			$p->save();
		}

		$grid = Thaven_Shortcodes::category_grid( array( 'categories' => 'chargers,batteries,missing' ) );
		$this->assertSame( 2, substr_count( $grid, 'class="th-catcard"' ) );
		$this->assertStringContainsString( 'Chargers', $grid );

		// Default set: sub-categories only.
		$default = wp_list_pluck( Thaven_Shortcodes::pick_terms( '' ), 'slug' );
		$this->assertEqualsCanonicalizing( array( 'chargers', 'batteries' ), $default );

		$tabs = Thaven_Shortcodes::product_tabs( array( 'categories' => 'chargers,batteries' ) );
		$this->assertSame( 2, substr_count( $tabs, 'role="tab"' ) );
		$this->assertSame( 1, substr_count( $tabs, 'aria-selected="true"' ) );
		$this->assertSame( 1, substr_count( $tabs, ' hidden>' ) );
		$this->assertStringContainsString( 'Batteries item', $tabs );

		$rows = Thaven_Shortcodes::category_rows( array( 'categories' => 'chargers,batteries' ) );
		$this->assertSame( 2, substr_count( $rows, '<section class="th-products">' ) );
		$this->assertStringContainsString( 'All chargers', $rows );
	}
}
