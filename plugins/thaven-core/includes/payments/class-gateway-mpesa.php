<?php
/**
 * WooCommerce payment gateway: M-Pesa (STK Push).
 *
 * @package ThavenCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * M-Pesa gateway.
 */
class Thaven_Gateway_Mpesa extends WC_Payment_Gateway {

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id                 = Thaven_Mpesa::ID;
		$this->method_title       = __( 'M-Pesa (THAVEN)', 'thaven-core' );
		$this->method_description = __( 'Shoppers get a prompt on their phone and approve the payment with their M-Pesa PIN (Safaricom Daraja STK Push). Start in Demo or Sandbox; switch to Live when Safaricom approves your app.', 'thaven-core' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );
		$this->icon               = '';
		$this->init_form_fields();
		$this->init_settings();
		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Settings.
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'         => array(
				'title'   => __( 'Enable', 'thaven-core' ),
				'type'    => 'checkbox',
				'label'   => __( 'Accept M-Pesa', 'thaven-core' ),
				'default' => 'no',
			),
			'title'           => array(
				'title'   => __( 'Name at checkout', 'thaven-core' ),
				'type'    => 'text',
				'default' => __( 'M-Pesa', 'thaven-core' ),
			),
			'description'     => array(
				'title'   => __( 'Text at checkout', 'thaven-core' ),
				'type'    => 'textarea',
				'default' => __( 'After you place the order, you will get a prompt on your phone. Enter your M-Pesa PIN to pay.', 'thaven-core' ),
			),
			'environment'     => array(
				'title'       => __( 'Mode', 'thaven-core' ),
				'type'        => 'select',
				'default'     => 'demo',
				'options'     => array(
					'demo'    => __( 'Demo: no keys, no money; approves after a few seconds', 'thaven-core' ),
					'sandbox' => __( 'Sandbox: Safaricom test system', 'thaven-core' ),
					'live'    => __( 'Live: real payments', 'thaven-core' ),
				),
				'description' => __( 'Demo mode is shown only to store managers unless the site is set as local, development or staging.', 'thaven-core' ),
			),
			'type'            => array(
				'title'   => __( 'Account type', 'thaven-core' ),
				'type'    => 'select',
				'default' => 'paybill',
				'options' => array(
					'paybill' => __( 'Paybill', 'thaven-core' ),
					'till'    => __( 'Buy Goods (Till)', 'thaven-core' ),
				),
			),
			'shortcode'       => array(
				'title'       => __( 'Business short code', 'thaven-core' ),
				'type'        => 'text',
				'default'     => '174379',
				'description' => __( 'Paybill number, or the store number (head office) for a Till. Sandbox: 174379.', 'thaven-core' ),
			),
			'till'            => array(
				'title'       => __( 'Till number', 'thaven-core' ),
				'type'        => 'text',
				'default'     => '',
				'description' => __( 'Only for Buy Goods: the till that receives the money.', 'thaven-core' ),
			),
			'consumer_key'    => array(
				'title'       => __( 'Consumer key', 'thaven-core' ),
				'type'        => 'text',
				'default'     => '',
				'description' => __( 'From your app on developer.safaricom.co.ke.', 'thaven-core' ),
			),
			'consumer_secret' => array(
				'title'   => __( 'Consumer secret', 'thaven-core' ),
				'type'    => 'password',
				'default' => '',
			),
			'passkey'         => array(
				'title'       => __( 'Passkey', 'thaven-core' ),
				'type'        => 'password',
				'default'     => 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919',
				'description' => __( 'Lipa na M-Pesa Online passkey. The sandbox passkey is filled in.', 'thaven-core' ),
			),
			'account_ref'     => array(
				'title'       => __( 'Account reference', 'thaven-core' ),
				'type'        => 'text',
				'default'     => '',
				'description' => __( 'Shown on the shopper\'s prompt (12 characters). Empty uses the order number.', 'thaven-core' ),
			),
			'timeout'         => array(
				'title'             => __( 'Waiting time (seconds)', 'thaven-core' ),
				'type'              => 'number',
				'default'           => 60,
				'custom_attributes' => array(
					'min' => 30,
					'max' => 180,
				),
				'description'       => __( 'How long the "Check your phone" countdown runs before offering Retry or another payment method.', 'thaven-core' ),
			),
			'callback_info'   => array(
				'title'       => __( 'Callback URL', 'thaven-core' ),
				'type'        => 'title',
				/* translators: %s: callback URL */
				'description' => sprintf( __( 'Sent with every prompt automatically: %s. Sites that M-Pesa cannot reach (such as a local computer) still work: the waiting screen asks M-Pesa for the result.', 'thaven-core' ), '<code>' . esc_html( Thaven_Mpesa::callback_url() ) . '</code>' ),
			),
		);
	}

	/**
	 * Shown at checkout only when it can work.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( ! parent::is_available() || 'KES' !== get_woocommerce_currency() ) {
			return false;
		}
		if ( 'demo' === $this->get_option( 'environment' ) ) {
			return Thaven_Mpesa::demo_allowed();
		}
		return '' !== trim( (string) $this->get_option( 'consumer_key' ) ) && '' !== trim( (string) $this->get_option( 'consumer_secret' ) ) && '' !== trim( (string) $this->get_option( 'shortcode' ) );
	}

	/**
	 * Send the prompt and go to the waiting screen.
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		$sent  = Thaven_Mpesa::send( $order );
		if ( is_wp_error( $sent ) ) {
			wc_add_notice( $sent->get_error_message(), 'error' );
			return array( 'result' => 'failure' );
		}
		if ( ! $order->has_status( 'pending' ) ) {
			$order->update_status( 'pending', __( 'Waiting for the M-Pesa payment.', 'thaven-core' ) );
		}
		WC()->cart->empty_cart();
		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}
}
