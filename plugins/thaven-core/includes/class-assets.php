<?php
/**
 * Front-end styles and scripts.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Assets.
 */
class Thaven_Assets {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
	}

	/**
	 * Version string that changes when the file changes.
	 *
	 * @param string $rel Path relative to the plugin.
	 * @return string
	 */
	public static function ver( $rel ) {
		$f = THAVEN_CORE_DIR . $rel;
		return THAVEN_CORE_VERSION . ( file_exists( $f ) ? '.' . (int) filemtime( $f ) : '' );
	}

	/**
	 * Register handles.
	 */
	public static function register() {
		wp_register_style( 'thaven-core', THAVEN_CORE_URL . 'assets/css/thaven-core.css', array(), self::ver( 'assets/css/thaven-core.css' ) );
		wp_register_script( 'thaven-core', THAVEN_CORE_URL . 'assets/js/thaven-core.js', array(), self::ver( 'assets/js/thaven-core.js' ), true );
		wp_localize_script(
			'thaven-core',
			'thavenCore',
			array(
				'rest'       => esc_url_raw( rest_url( 'thaven/v1/' ) ),
				'nonce'      => wp_create_nonce( 'wp_rest' ),
				'compareUrl' => esc_url_raw( Thaven_Shortlist::compare_url() ),
				'compareMax' => (int) thaven_setting( 'compare_max' ),
				'i18n'       => array(
					'added'       => __( 'Added', 'thaven-core' ),
					'saveLabel'   => __( 'Save', 'thaven-core' ),
					'savedLabel'  => __( 'Saved', 'thaven-core' ),
					'saved'       => __( 'Saved to wishlist', 'thaven-core' ),
					'removed'     => __( 'Removed from wishlist', 'thaven-core' ),
					'compareFull' => __( 'You can compare up to %d products.', 'thaven-core' ),
					'compare'     => __( 'Compare', 'thaven-core' ),
					'compareNow'  => __( 'Compare now', 'thaven-core' ),
					'clear'       => __( 'Clear', 'thaven-core' ),
					'noResults'   => __( 'No matches. Press Enter to search, or ask us on WhatsApp.', 'thaven-core' ),
					'fits'        => __( 'fits', 'thaven-core' ),
					'error'       => __( 'Something went wrong. Please try again.', 'thaven-core' ),
				),
			)
		);
	}

	/**
	 * Enqueue on the front end.
	 *
	 * @param bool $force Load even where nothing needs it (Elementor preview).
	 */
	public static function enqueue( $force = false ) {
		unset( $force );
		self::register();
		wp_enqueue_style( 'thaven-core' );
		wp_enqueue_script( 'thaven-core' );
		$vars = self::css_vars();
		if ( $vars ) {
			wp_add_inline_style( 'thaven-core', $vars );
		}
	}

	/**
	 * Colour variables when the THAVEN theme is not active (the theme prints its own).
	 *
	 * @return string
	 */
	public static function css_vars() {
		if ( function_exists( 'thaven_theme_colors' ) ) {
			return '';
		}
		/**
		 * Filter the colours THAVEN Core uses when another theme (e.g. Hello Elementor) is active.
		 *
		 * @param array $colors primary, band, whatsapp, accent.
		 */
		$c = apply_filters(
			'thaven_core_colors',
			array(
				'primary'  => '#1E6FE0',
				'band'     => '#1F2A3A',
				'whatsapp' => '#25D366',
				'accent'   => '#13A89E',
			)
		);
		return sprintf( ':root{--th-primary:%s;--th-band:%s;--th-wa:%s;--th-accent:%s}', esc_attr( $c['primary'] ), esc_attr( $c['band'] ), esc_attr( $c['whatsapp'] ), esc_attr( $c['accent'] ) );
	}
}
