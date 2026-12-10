<?php
/**
 * The THAVEN admin menu, admin assets, plugin links and first-run redirect.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class Thaven_Admin {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'admin_menu', array( __CLASS__, 'menu_late' ), 99 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'first_run' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( THAVEN_CORE_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ) );
	}

	/**
	 * Top-level THAVEN menu.
	 */
	public static function menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path fill="#a7aaad" d="M3 4h26v6H19v18h-6V10H3z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- menu icon.
		add_menu_page( __( 'THAVEN', 'thaven-core' ), __( 'THAVEN', 'thaven-core' ), 'manage_woocommerce', 'thaven', array( 'Thaven_Dashboard', 'page' ), $icon, '55.6' );
		add_submenu_page( 'thaven', __( 'THAVEN Dashboard', 'thaven-core' ), __( 'Dashboard', 'thaven-core' ), 'manage_woocommerce', 'thaven', array( 'Thaven_Dashboard', 'page' ) );
	}

	/**
	 * Sub-pages after the Repair jobs list (added by the post type).
	 */
	public static function menu_late() {
		add_submenu_page( 'thaven', __( 'Repair board', 'thaven-core' ), __( 'Repair board', 'thaven-core' ), 'manage_woocommerce', 'thaven-repair-board', array( 'Thaven_Repair_Board', 'page' ) );
		add_submenu_page( 'thaven', __( 'THAVEN Settings', 'thaven-core' ), __( 'Settings', 'thaven-core' ), 'manage_woocommerce', Thaven_Settings::SLUG, array( 'Thaven_Settings', 'page' ) );
		add_submenu_page( 'thaven', __( 'Setup wizard', 'thaven-core' ), __( 'Setup wizard', 'thaven-core' ), 'manage_woocommerce', 'thaven-setup', array( 'Thaven_Setup', 'page' ) );
		add_submenu_page( 'thaven', __( 'Demo content', 'thaven-core' ), __( 'Demo content', 'thaven-core' ), 'manage_woocommerce', 'thaven-demo', array( 'Thaven_Demo', 'page' ) );
		add_submenu_page( 'thaven', __( 'THAVEN Help', 'thaven-core' ), __( 'Help', 'thaven-core' ), 'manage_woocommerce', Thaven_Help::SLUG, array( 'Thaven_Help', 'page' ) );
	}

	/**
	 * Is this a THAVEN screen?
	 *
	 * @param string $hook Hook suffix.
	 * @return bool
	 */
	public static function is_ours( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return false !== strpos( (string) $hook, 'thaven' ) || ( $screen && in_array( $screen->post_type, array( 'thaven_repair', 'product' ), true ) );
	}

	/**
	 * Admin styles and scripts.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function assets( $hook ) {
		wp_register_style( 'thaven-admin', THAVEN_CORE_URL . 'assets/css/admin.css', array(), Thaven_Assets::ver( 'assets/css/admin.css' ) );
		wp_register_script( 'thaven-admin', THAVEN_CORE_URL . 'assets/js/admin.js', array(), Thaven_Assets::ver( 'assets/js/admin.js' ), true );
		if ( self::is_ours( $hook ) ) {
			wp_enqueue_style( 'thaven-admin' );
			wp_enqueue_script( 'thaven-admin' );
		}
	}

	/**
	 * After activation, open the setup wizard once.
	 */
	public static function first_run() {
		if ( ! get_transient( 'thaven_core_activated' ) ) {
			return;
		}
		delete_transient( 'thaven_core_activated' );
		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_woocommerce' ) || get_option( 'thaven_setup_done' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=thaven-setup' ) );
		exit;
	}

	/**
	 * Links on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		return array_merge(
			array(
				'<a href="' . esc_url( admin_url( 'admin.php?page=thaven-setup' ) ) . '">' . esc_html__( 'Setup', 'thaven-core' ) . '</a>',
				'<a href="' . esc_url( Thaven_Settings::url() ) . '">' . esc_html__( 'Settings', 'thaven-core' ) . '</a>',
				'<a href="' . esc_url( Thaven_Help::url() ) . '">' . esc_html__( 'Help', 'thaven-core' ) . '</a>',
			),
			$links
		);
	}

	/**
	 * Credit line on THAVEN screens.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function footer_text( $text ) {
		$screen = get_current_screen();
		if ( $screen && ( false !== strpos( $screen->id, 'thaven' ) ) ) {
			/* translators: 1: Ascension Dynamics link, 2: Help Center link */
			return sprintf( __( 'THAVEN by %1$s · <a href="%2$s">Help Center</a>', 'thaven-core' ), '<a href="https://ascensiondynamics.co/" target="_blank" rel="noopener">Ascension Dynamics</a>', esc_url( Thaven_Help::url() ) );
		}
		return $text;
	}
}
