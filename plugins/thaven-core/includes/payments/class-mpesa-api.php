<?php
/**
 * Safaricom Daraja API: OAuth token, STK Push and STK Push query.
 *
 * @package ThavenCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Small Daraja client.
 */
class Thaven_Mpesa_Api {

	/**
	 * Settings: env (sandbox|live), key, secret, shortcode, passkey, type (paybill|till), till.
	 *
	 * @var array
	 */
	private $s;

	/**
	 * Constructor.
	 *
	 * @param array $settings Settings.
	 */
	public function __construct( $settings ) {
		$this->s = wp_parse_args(
			$settings,
			array(
				'env'       => 'sandbox',
				'key'       => '',
				'secret'    => '',
				'shortcode' => '',
				'passkey'   => '',
				'type'      => 'paybill',
				'till'      => '',
			)
		);
	}

	/**
	 * API host.
	 *
	 * @return string
	 */
	public function base() {
		return 'live' === $this->s['env'] ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
	}

	/**
	 * STK password: base64( shortcode . passkey . timestamp ).
	 *
	 * @param string $timestamp YmdHis in Nairobi time.
	 * @return string
	 */
	public function password( $timestamp ) {
		return base64_encode( $this->s['shortcode'] . $this->s['passkey'] . $timestamp ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Daraja requires it.
	}

	/**
	 * Daraja timestamp (Africa/Nairobi).
	 *
	 * @param int|null $time Unix time.
	 * @return string
	 */
	public static function timestamp( $time = null ) {
		$d = new DateTime( '@' . ( null === $time ? time() : (int) $time ) );
		$d->setTimezone( new DateTimeZone( 'Africa/Nairobi' ) );
		return $d->format( 'YmdHis' );
	}

	/**
	 * OAuth token, cached for 50 minutes.
	 *
	 * @return string|WP_Error
	 */
	public function token() {
		if ( '' === $this->s['key'] || '' === $this->s['secret'] ) {
			return new WP_Error( 'thaven_mpesa_keys', __( 'M-Pesa consumer key and secret are not set.', 'thaven-core' ) );
		}
		$cache = 'thaven_mpesa_tok_' . md5( $this->s['env'] . $this->s['key'] );
		$tok   = get_transient( $cache );
		if ( $tok ) {
			return $tok;
		}
		$res = wp_remote_get(
			$this->base() . '/oauth/v1/generate?grant_type=client_credentials',
			array(
				'timeout' => 20,
				'headers' => array( 'Authorization' => 'Basic ' . base64_encode( $this->s['key'] . ':' . $this->s['secret'] ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP basic auth.
			)
		);
		$body = $this->decode( $res );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		if ( empty( $body['access_token'] ) ) {
			return new WP_Error( 'thaven_mpesa_auth', __( 'M-Pesa did not accept the consumer key and secret.', 'thaven-core' ) );
		}
		set_transient( $cache, $body['access_token'], 50 * MINUTE_IN_SECONDS );
		return $body['access_token'];
	}

	/**
	 * Send the STK Push.
	 *
	 * @param string $msisdn   2547XXXXXXXX.
	 * @param int    $amount   Whole shillings.
	 * @param string $ref      Account reference (max 12 characters).
	 * @param string $desc     Description.
	 * @param string $callback Callback URL.
	 * @return array|WP_Error Daraja response (CheckoutRequestID, MerchantRequestID, CustomerMessage).
	 */
	public function stk_push( $msisdn, $amount, $ref, $desc, $callback ) {
		$ts   = self::timestamp();
		$till = 'till' === $this->s['type'];
		return $this->post(
			'/mpesa/stkpush/v1/processrequest',
			array(
				'BusinessShortCode' => $this->s['shortcode'],
				'Password'          => $this->password( $ts ),
				'Timestamp'         => $ts,
				'TransactionType'   => $till ? 'CustomerBuyGoodsOnline' : 'CustomerPayBillOnline',
				'Amount'            => max( 1, (int) ceil( $amount ) ),
				'PartyA'            => $msisdn,
				'PartyB'            => $till && $this->s['till'] ? $this->s['till'] : $this->s['shortcode'],
				'PhoneNumber'       => $msisdn,
				'CallBackURL'       => $callback,
				'AccountReference'  => substr( preg_replace( '/[^A-Za-z0-9 \-]/', '', $ref ), 0, 12 ),
				'TransactionDesc'   => substr( $desc, 0, 13 ),
			),
			'CheckoutRequestID'
		);
	}

	/**
	 * Ask Daraja how an STK Push ended.
	 *
	 * @param string $checkout_id CheckoutRequestID.
	 * @return array|WP_Error Response with ResultCode/ResultDesc, or errorCode while still processing.
	 */
	public function stk_query( $checkout_id ) {
		$ts = self::timestamp();
		return $this->post(
			'/mpesa/stkpushquery/v1/query',
			array(
				'BusinessShortCode' => $this->s['shortcode'],
				'Password'          => $this->password( $ts ),
				'Timestamp'         => $ts,
				'CheckoutRequestID' => $checkout_id,
			),
			''
		);
	}

	/**
	 * Authenticated POST.
	 *
	 * @param string $path     Path.
	 * @param array  $payload  Body.
	 * @param string $required Key that must be in a successful answer ('' = any JSON).
	 * @return array|WP_Error
	 */
	private function post( $path, $payload, $required ) {
		$tok = $this->token();
		if ( is_wp_error( $tok ) ) {
			return $tok;
		}
		$res  = wp_remote_post(
			$this->base() . $path,
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $tok,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);
		$body = $this->decode( $res );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		if ( $required && empty( $body[ $required ] ) ) {
			$msg = isset( $body['errorMessage'] ) ? $body['errorMessage'] : ( isset( $body['ResponseDescription'] ) ? $body['ResponseDescription'] : __( 'M-Pesa did not accept the request.', 'thaven-core' ) );
			return new WP_Error( 'thaven_mpesa_rejected', $msg, $body );
		}
		return $body;
	}

	/**
	 * JSON body of a response.
	 *
	 * @param array|WP_Error $res Response.
	 * @return array|WP_Error
	 */
	private function decode( $res ) {
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'thaven_mpesa_http', __( 'Could not reach M-Pesa. Please try again.', 'thaven-core' ), $res->get_error_message() );
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $body ) ) {
			/* translators: %d: HTTP status code */
			return new WP_Error( 'thaven_mpesa_http', sprintf( __( 'M-Pesa returned an unexpected answer (HTTP %d).', 'thaven-core' ), (int) wp_remote_retrieve_response_code( $res ) ) );
		}
		return $body;
	}
}
