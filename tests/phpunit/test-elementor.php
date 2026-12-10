<?php
/**
 * Elementor widgets declare cleanly against Elementor's class signatures and render their shortcode.
 *
 * @package THAVEN
 */

/**
 * Elementor tests.
 */
class Test_Thaven_Elementor extends Thaven_TestCase {

	public static function set_up_before_class() {
		parent::set_up_before_class();
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			require_once __DIR__ . '/stubs/elementor.php';
			\Elementor\Plugin::$instance         = new \Elementor\Plugin();
			\Elementor\Plugin::$instance->editor = new class() {
				public function is_edit_mode() {
					return false;
				}
			};
		}
		require_once THAVEN_TESTS_ROOT . '/plugins/thaven-core/includes/elementor/class-widget.php';
		require_once THAVEN_TESTS_ROOT . '/plugins/thaven-core/includes/elementor/widgets.php';
	}

	public function test_every_widget_declares_registers_and_maps_to_a_shortcode() {
		foreach ( Thaven_Elementor::list() as $class ) {
			$this->assertTrue( class_exists( $class ), $class );
			$w = new $class();
			$this->assertStringStartsWith( 'thaven-', $w->get_name() );
			$this->assertNotSame( 'THAVEN widget', $w->get_title(), $class . ' has its own title' );
			$this->assertSame( array( 'thaven' ), $w->get_categories() );
			$w->run_register_controls();
			$this->assertArrayHasKey( 'th_help', $w->controls );
		}
	}

	public function test_widget_renders_its_shortcode_with_settings() {
		$w           = new Thaven_EW_Hero();
		$w->settings = array(
			'title'    => 'Elementor hero title',
			'whatsapp' => '',
		);
		$html        = $w->run_render();
		$this->assertStringContainsString( 'Elementor hero title', $html );
		$this->assertStringContainsString( 'th-hero', $html );
	}
}
