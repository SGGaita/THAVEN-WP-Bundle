<?php
/**
 * Checkout: Kenyan address labels and M-Pesa phone checks.
 *
 * @package ThavenCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checkout address and phone rules.
 */
class Thaven_Checkout {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_get_country_locale', array( __CLASS__, 'ke_locale' ) );
		add_filter( 'woocommerce_billing_fields', array( __CLASS__, 'phone_hint' ) );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate_classic' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'validate_blocks' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'store_mpesa_phone' ), 10, 1 );
	}

	/**
	 * Kenya: "County" and "Town", postcode optional.
	 *
	 * @param array $locale Locales by country.
	 * @return array
	 */
	public static function ke_locale( $locale ) {
		$ke             = isset( $locale['KE'] ) ? $locale['KE'] : array();
		$locale['KE']   = array_replace_recursive(
			$ke,
			array(
				'state'    => array(
					'label'    => __( 'County', 'thaven-core' ),
					'required' => true,
				),
				'city'     => array( 'label' => __( 'Town', 'thaven-core' ) ),
				'postcode' => array( 'required' => false ),
			)
		);
		return $locale;
	}

	/**
	 * Tell shoppers which phone number format works for M-Pesa and the rider.
	 *
	 * @param array $fields Billing fields.
	 * @return array
	 */
	public static function phone_hint( $fields ) {
		if ( isset( $fields['billing_phone'] ) && 'KE' === WC()->countries->get_base_country() ) {
			$fields['billing_phone']['placeholder'] = '07XX XXX XXX';
			$fields['billing_phone']['description'] = __( 'Used for M-Pesa and by the delivery rider.', 'thaven-core' );
		}
		return $fields;
	}

	/**
	 * Is this payment method M-Pesa? Any gateway whose ID contains "mpesa", plus the `thaven_mpesa_gateways` filter.
	 *
	 * @param string $gateway Gateway ID.
	 * @return bool
	 */
	public static function is_mpesa( $gateway ) {
		$gateway = strtolower( (string) $gateway );
		$listed  = (array) apply_filters( 'thaven_mpesa_gateways', array() );
		return '' !== $gateway && ( false !== strpos( str_replace( array( '-', '_' ), '', $gateway ), 'mpesa' ) || in_array( $gateway, $listed, true ) );
	}

	/**
	 * A Kenyan mobile in M-Pesa form (2547XXXXXXXX / 2541XXXXXXXX), or '' when it is not one.
	 *
	 * @param string $phone Phone as typed.
	 * @return string
	 */
	public static function mpesa_msisdn( $phone ) {
		$p = preg_replace( '/[\s\-().]/', '', (string) $phone );
		if ( ! thaven_is_ke_mobile( $p ) ) {
			return '';
		}
		return '254' . substr( $p, -9 );
	}

	/**
	 * Error text for a phone that M-Pesa cannot use, or '' when it is fine.
	 *
	 * @param string $gateway Gateway ID.
	 * @param string $phone   Billing phone.
	 * @return string
	 */
	public static function phone_error( $gateway, $phone ) {
		if ( ! self::is_mpesa( $gateway ) || '' !== self::mpesa_msisdn( $phone ) ) {
			return '';
		}
		return __( 'For M-Pesa, enter a Kenyan mobile number such as 0712 345 678, 0110 345 678 or +254 712 345 678.', 'thaven-core' );
	}

	/**
	 * Classic (shortcode) checkout.
	 *
	 * @param array    $data   Posted data.
	 * @param WP_Error $errors Errors.
	 */
	public static function validate_classic( $data, $errors ) {
		$msg = self::phone_error( isset( $data['payment_method'] ) ? $data['payment_method'] : '', isset( $data['billing_phone'] ) ? $data['billing_phone'] : '' );
		if ( $msg ) {
			$errors->add( 'billing_phone_validation', $msg, array( 'id' => 'billing_phone' ) );
		}
	}

	/**
	 * Block checkout (Store API).
	 *
	 * @param WC_Order        $order   Order.
	 * @param WP_REST_Request $request Request.
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException When the phone cannot be used for M-Pesa.
	 */
	public static function validate_blocks( $order, $request ) {
		$gateway = (string) $request->get_param( 'payment_method' );
		$billing = (array) $request->get_param( 'billing_address' );
		$phone   = isset( $billing['phone'] ) ? $billing['phone'] : $order->get_billing_phone();
		$msg     = self::phone_error( $gateway, $phone );
		if ( $msg ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'thaven_mpesa_phone', esc_html( $msg ), 400 );
		}
		if ( self::is_mpesa( $gateway ) ) {
			$order->update_meta_data( '_th_mpesa_phone', self::mpesa_msisdn( $phone ) );
		}
	}

	/**
	 * Keep the M-Pesa number (2547…) on classic checkout orders.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function store_mpesa_phone( $order ) {
		if ( self::is_mpesa( $order->get_payment_method() ) ) {
			$order->update_meta_data( '_th_mpesa_phone', self::mpesa_msisdn( $order->get_billing_phone() ) );
		}
	}
}
