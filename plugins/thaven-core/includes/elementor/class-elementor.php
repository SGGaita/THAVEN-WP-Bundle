<?php
/**
 * Elementor integration: a "THAVEN" widget category with one widget per shortcode.
 *
 * Loads only when Elementor is active. Every widget renders the matching shortcode, so the
 * output and template overrides are the same everywhere.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Elementor.
 */
class Thaven_Elementor {

	/**
	 * Hook in. Safe when Elementor is not installed: the hooks never fire.
	 */
	public static function init() {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'preview_assets' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( __CLASS__, 'editor_styles' ) );
	}

	/**
	 * The THAVEN category, first in the panel.
	 *
	 * @param \Elementor\Elements_Manager $manager Manager.
	 */
	public static function category( $manager ) {
		$manager->add_category(
			'thaven',
			array(
				'title' => __( 'THAVEN', 'thaven-core' ),
				'icon'  => 'eicon-cart',
			)
		);
	}

	/**
	 * Widget classes.
	 *
	 * @return string[]
	 */
	public static function list() {
		/**
		 * Filter the THAVEN Elementor widget classes. Remove one to hide it.
		 *
		 * @param string[] $list Classes.
		 */
		return (array) apply_filters(
			'thaven_elementor_widgets',
			array(
				'Thaven_EW_Hero',
				'Thaven_EW_Category_Tiles',
				'Thaven_EW_Filter_Bar',
				'Thaven_EW_Products',
				'Thaven_EW_Trust',
				'Thaven_EW_Brands',
				'Thaven_EW_Repair_CTA',
				'Thaven_EW_Repair_Form',
				'Thaven_EW_Compare',
				'Thaven_EW_Wishlist',
				'Thaven_EW_Help',
				'Thaven_EW_WhatsApp',
				'Thaven_EW_Search',
				'Thaven_EW_Category_Grid',
				'Thaven_EW_Product_Tabs',
				'Thaven_EW_Category_Rows',
			)
		);
	}

	/**
	 * Register widgets.
	 *
	 * @param \Elementor\Widgets_Manager $manager Manager.
	 */
	public static function widgets( $manager ) {
		if ( ! thaven_wc_active() ) {
			return;
		}
		require_once THAVEN_CORE_DIR . 'includes/elementor/class-widget.php';
		require_once THAVEN_CORE_DIR . 'includes/elementor/widgets.php';
		foreach ( self::list() as $class ) {
			if ( class_exists( $class ) ) {
				$manager->register( new $class() );
			}
		}
	}

	/**
	 * Load THAVEN styles in the editor preview.
	 */
	public static function preview_assets() {
		if ( class_exists( 'Thaven_Assets' ) && thaven_wc_active() ) {
			Thaven_Assets::enqueue( true );
		}
	}

	/**
	 * Panel icon colour.
	 */
	public static function editor_styles() {
		wp_add_inline_style( 'elementor-editor', '.elementor-panel .elementor-element .icon .th-ew-icon{color:#1E6FE0}' );
	}
}
