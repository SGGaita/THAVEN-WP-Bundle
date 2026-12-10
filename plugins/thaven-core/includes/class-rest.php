<?php
/**
 * REST endpoints (namespace thaven/v1) used by the storefront script.
 *
 * GET  suggest?q=     Live search suggestions.
 * POST wishlist {id}  Toggle a product in the wishlist.
 * POST compare {id} | {clear:1}  Toggle a product in compare, or clear it.
 * POST wa-click {id}  Count a WhatsApp click.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST.
 */
class Thaven_Rest {

	const NS = 'thaven/v1';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Register routes.
	 */
	public static function routes() {
		if ( ! thaven_wc_active() ) {
			return;
		}
		$id_arg = array(
			'id' => array(
				'type'              => 'integer',
				'required'          => false,
				'sanitize_callback' => 'absint',
			),
		);
		register_rest_route(
			self::NS,
			'/suggest',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'suggest' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'q' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/wishlist',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'wishlist' ),
				'permission_callback' => '__return_true',
				'args'                => $id_arg,
			)
		);
		register_rest_route(
			self::NS,
			'/compare',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'compare' ),
				'permission_callback' => '__return_true',
				'args'                => $id_arg + array(
					'clear' => array(
						'type'     => 'boolean',
						'required' => false,
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/wa-click',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'wa_click' ),
				'permission_callback' => '__return_true',
				'args'                => $id_arg,
			)
		);
	}

	/**
	 * Suggestions.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response
	 */
	public static function suggest( $r ) {
		return rest_ensure_response( array( 'items' => Thaven_Search::suggest( (string) $r['q'] ) ) );
	}

	/**
	 * Wishlist toggle.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function wishlist( $r ) {
		$id = (int) $r['id'];
		if ( ! $id || 'product' !== get_post_type( $id ) ) {
			return new WP_Error( 'thaven_bad_product', __( 'Unknown product.', 'thaven-core' ), array( 'status' => 400 ) );
		}
		$res          = Thaven_Shortlist::toggle( 'wishlist', $id );
		$res['count'] = count( $res['ids'] );
		return rest_ensure_response( $res );
	}

	/**
	 * Compare toggle or clear.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function compare( $r ) {
		if ( ! empty( $r['clear'] ) ) {
			$res = array(
				'ids'   => Thaven_Shortlist::set( 'compare', array() ),
				'added' => false,
				'full'  => false,
			);
		} else {
			$id = (int) $r['id'];
			if ( ! $id || 'product' !== get_post_type( $id ) ) {
				return new WP_Error( 'thaven_bad_product', __( 'Unknown product.', 'thaven-core' ), array( 'status' => 400 ) );
			}
			$res = Thaven_Shortlist::toggle( 'compare', $id );
		}
		$res['bar'] = Thaven_Shortlist::compare_bar( $res['ids'] );
		return rest_ensure_response( $res );
	}

	/**
	 * Count a WhatsApp click.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response
	 */
	public static function wa_click( $r ) {
		Thaven_WhatsApp::record( (int) $r['id'] );
		return rest_ensure_response( array( 'ok' => true ) );
	}
}
