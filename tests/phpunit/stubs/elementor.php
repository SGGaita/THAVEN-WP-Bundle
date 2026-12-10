<?php
/**
 * Minimal Elementor stand-ins with the same method signatures as Elementor 4.4, so the THAVEN
 * widget classes can be declared and checked without Elementor installed.
 *
 * @package THAVEN
 */

// phpcs:disable

namespace Elementor;

abstract class Controls_Stack {
	abstract public function get_name();
	protected function register_controls() {}
	protected function render() {}
	protected function content_template() {}
	public function start_controls_section( $id, $args = array() ) {}
	public function end_controls_section() {}
	public function add_control( $id, $args = array() ) { $this->controls[ $id ] = $args; }
	public $controls = array();
	public $settings = array();
	public function get_settings_for_display( $key = null ) { return $this->settings; }
	public function run_register_controls() { $this->register_controls(); }
	public function run_render() { ob_start(); $this->render(); return ob_get_clean(); }
}

abstract class Element_Base extends Controls_Stack {
	public function get_script_depends() { return array(); }
	public function get_style_depends() { return array(); }
	public function get_title() { return ''; }
	public function get_icon() { return 'eicon-columns'; }
	public function get_custom_help_url() { return ''; }
	protected function is_dynamic_content(): bool { return false; }
	public function has_widget_inner_wrapper(): bool { return true; }
}

abstract class Widget_Base extends Element_Base {
	public function get_icon() { return 'eicon-apps'; }
	public function get_keywords() { return array(); }
	public function get_categories() { return array( 'general' ); }
}

class Controls_Manager {
	const TAB_CONTENT = 'content';
	const TEXT        = 'text';
	const TEXTAREA    = 'textarea';
	const NUMBER      = 'number';
	const SELECT      = 'select';
	const SWITCHER    = 'switcher';
	const RAW_HTML    = 'raw_html';
}

class Plugin {
	public static $instance;
	public $editor;
}
