<?php
/**
 * M-Pesa in the block checkout.
 *
 * @package ThavenCore
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Block checkout integration for the M-Pesa gateway.
 */
class Thaven_Mpesa_Blocks extends AbstractPaymentMethodType {

	/**
	 * Payment method name.
	 *
	 * @var string
	 */
	protected $name = 'thaven_mpesa';

	/**
	 * Load settings.
	 */
	public function initialize() {
		$this->settings = Thaven_Mpesa::settings();
	}

	/**
	 * Same rule as the classic gateway.
	 *
	 * @return bool
	 */
	public function is_active() {
		$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		return isset( $gateways[ $this->name ] ) && $gateways[ $this->name ]->is_available();
	}

	/**
	 * Script handles.
	 *
	 * @return string[]
	 */
	public function get_payment_method_script_handles() {
		wp_register_script( 'thaven-mpesa-blocks', THAVEN_CORE_URL . 'assets/js/mpesa-blocks.js', array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ), Thaven_Assets::ver( 'assets/js/mpesa-blocks.js' ), true );
		return array( 'thaven-mpesa-blocks' );
	}

	/**
	 * Data for the script.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		$s = $this->settings;
		return array(
			'title'       => isset( $s['title'] ) && $s['title'] ? $s['title'] : __( 'M-Pesa', 'thaven-core' ),
			'description' => isset( $s['description'] ) ? $s['description'] : '',
			'demo'        => 'demo' === $s['environment'],
			'demoNote'    => __( 'Demo mode: no money is collected.', 'thaven-core' ),
			'phoneNote'   => __( 'The prompt goes to the phone number in your details.', 'thaven-core' ),
			'supports'    => array( 'products' ),
		);
	}
}
