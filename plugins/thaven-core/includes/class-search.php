<?php
/**
 * Model and part-number search: product searches also match SKUs, compatible models and spec
 * values (the _th_search meta), so "5490" finds parts that fit a Latitude 5490.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Search.
 */
class Thaven_Search {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'posts_search', array( __CLASS__, 'posts_search' ), 20, 2 );
	}

	/**
	 * Is this a product search query?
	 *
	 * @param WP_Query $q Query.
	 * @return bool
	 */
	private static function is_product_search( $q ) {
		if ( '' === trim( (string) $q->get( 's' ) ) ) {
			return false;
		}
		$pt = $q->get( 'post_type' );
		if ( $q->get( 'thaven_search' ) ) {
			return true;
		}
		return 'product' === $pt || ( is_array( $pt ) && array( 'product' ) === array_values( $pt ) );
	}

	/**
	 * Widen the search SQL.
	 *
	 * @param string   $search SQL.
	 * @param WP_Query $q      Query.
	 * @return string
	 */
	public static function posts_search( $search, $q ) {
		global $wpdb;
		if ( '' === trim( $search ) || ! self::is_product_search( $q ) ) {
			return $search;
		}
		$inner = preg_replace( '/^\s*AND\s*/i', '', $search );
		$like  = '%' . $wpdb->esc_like( strtolower( trim( (string) $q->get( 's' ) ) ) ) . '%';
		$meta  = $wpdb->prepare( "{$wpdb->posts}.ID IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_th_search' AND meta_value LIKE %s )", $like );
		return ' AND ( ' . $inner . ' OR ' . $meta . ' ) ';
	}

	/**
	 * Suggestions for the live search box.
	 *
	 * @param string $term  Search term.
	 * @param int    $limit Max results.
	 * @return array[]
	 */
	public static function suggest( $term, $limit = 6 ) {
		$term = trim( sanitize_text_field( $term ) );
		if ( strlen( $term ) < 2 ) {
			return array();
		}
		$q   = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				's'              => $term,
				'posts_per_page' => $limit,
				'no_found_rows'  => true,
				'thaven_search'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'name',
						'terms'    => array( 'exclude-from-search' ),
						'operator' => 'NOT IN',
					),
				),
			)
		);
		$out = array();
		foreach ( $q->posts as $post ) {
			$p = wc_get_product( $post );
			if ( ! $p ) {
				continue;
			}
			$fit = '';
			foreach ( thaven_product_fits( $p ) as $m ) {
				if ( false !== stripos( $m, $term ) ) {
					$fit = $m;
					break;
				}
			}
			$img   = wp_get_attachment_image_url( $p->get_image_id(), 'thumbnail' );
			$out[] = array(
				'id'    => $p->get_id(),
				'name'  => html_entity_decode( wp_strip_all_tags( $p->get_name() ), ENT_QUOTES, 'UTF-8' ),
				'price' => html_entity_decode( wp_strip_all_tags( $p->get_price_html() ), ENT_QUOTES, 'UTF-8' ),
				'url'   => get_permalink( $p->get_id() ),
				'image' => $img ? $img : wc_placeholder_img_src( 'thumbnail' ),
				'fits'  => $fit,
			);
		}
		return $out;
	}
}
