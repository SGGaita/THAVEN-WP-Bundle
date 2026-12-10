<?php
/**
 * Base class for THAVEN Elementor widgets: declare a shortcode and its fields, get Elementor
 * controls and rendering for free.
 *
 * Field: key => [ type (text|textarea|number|select|switch|url), label, default, options (select) ].
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

/**
 * Shortcode-backed widget.
 */
abstract class Thaven_Elementor_Widget extends Widget_Base {

	/**
	 * Shortcode tag.
	 *
	 * @return string
	 */
	abstract protected function tag();

	/**
	 * Title (each widget overrides it; Elementor's own get_title() is not abstract).
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'THAVEN widget', 'thaven-core' );
	}

	/**
	 * Fields.
	 *
	 * @return array
	 */
	protected function fields() {
		return array();
	}

	/**
	 * Elementor icon.
	 *
	 * @return string
	 */
	protected function icon() {
		return 'eicon-cart';
	}

	/**
	 * Help article.
	 *
	 * @return string
	 */
	protected function help_article() {
		return 'elementor';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return str_replace( '_', '-', $this->tag() );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return $this->icon() . ' th-ew-icon';
	}

	/**
	 * Category.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'thaven' );
	}

	/**
	 * Keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'thaven', 'shop', 'woocommerce', 'store', strtolower( $this->get_title() ) );
	}

	/**
	 * Help link.
	 *
	 * @return string
	 */
	public function get_custom_help_url() {
		return Thaven_Help::url( $this->help_article() );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'thaven-core' );
	}

	/**
	 * Scripts.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'thaven-core' );
	}

	/**
	 * Output depends on the catalogue: never cache.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'th_content',
			array(
				'label' => $this->get_title(),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$map = array(
			'text'     => Controls_Manager::TEXT,
			'textarea' => Controls_Manager::TEXTAREA,
			'number'   => Controls_Manager::NUMBER,
			'select'   => Controls_Manager::SELECT,
			'switch'   => Controls_Manager::SWITCHER,
			'url'      => Controls_Manager::TEXT,
		);
		foreach ( $this->fields() as $key => $f ) {
			$args = array(
				'label'   => $f[1],
				'type'    => $map[ $f[0] ],
				'default' => isset( $f[2] ) ? $f[2] : '',
			);
			if ( 'select' === $f[0] ) {
				$args['options'] = $f[3];
			}
			if ( 'switch' === $f[0] ) {
				$args['return_value'] = 'yes';
			}
			if ( 'url' === $f[0] ) {
				$args['placeholder'] = 'https://';
			}
			if ( isset( $f[4] ) ) {
				$args['description'] = $f[4];
			}
			$this->add_control( $key, $args );
		}
		$this->add_control(
			'th_help',
			array(
				'type' => Controls_Manager::RAW_HTML,
				/* translators: %s: Help Center link */
				'raw'  => sprintf( __( 'Same as the <code>[%1$s]</code> shortcode. <a href="%2$s" target="_blank">Help</a>', 'thaven-core' ), esc_html( $this->tag() ), esc_url( $this->get_custom_help_url() ) ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Shortcode attributes from settings.
	 *
	 * @return array
	 */
	protected function atts() {
		$s   = $this->get_settings_for_display();
		$out = array();
		foreach ( $this->fields() as $key => $f ) {
			if ( ! isset( $s[ $key ] ) ) {
				continue;
			}
			$v = $s[ $key ];
			if ( 'switch' === $f[0] ) {
				$v = 'yes' === $v ? 'yes' : 'no';
			}
			if ( is_scalar( $v ) && '' !== (string) $v ) {
				$out[ $key ] = (string) $v;
			}
		}
		return $out;
	}

	/**
	 * Render.
	 */
	protected function render() {
		$cb = Thaven_Shortcodes::tags()[ $this->tag() ];
		$h  = call_user_func( array( 'Thaven_Shortcodes', $cb ), $this->atts() );
		if ( '' === $h && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$h = '<div class="th-ew-empty">' . esc_html( sprintf( /* translators: %s: widget */ __( '%s: nothing to show yet (no matching products?).', 'thaven-core' ), $this->get_title() ) ) . '</div>';
		}
		echo $h; // phpcs:ignore WordPress.Security.EscapeOutput -- shortcode output is escaped.
	}
}
