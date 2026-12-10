<?php
/**
 * Catalogue display: badges, product-page details, specification tabs, parts for this laptop,
 * and the spec filters (brand, processor, RAM, storage, condition) on shop pages.
 *
 * Filters use query args th_brand, th_cpu, th_ram, th_storage (attribute term slugs, comma separated),
 * th_cond (condition slugs) and WooCommerce's own min_price/max_price.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Catalogue.
 */
class Thaven_Catalog {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'woocommerce_before_shop_loop_item_title', array( __CLASS__, 'loop_badges' ), 9 );
		add_action( 'woocommerce_before_shop_loop_item', array( __CLASS__, 'loop_slider' ), 8 );
		remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
		add_action( 'woocommerce_before_shop_loop_item_title', array( __CLASS__, 'loop_thumbnail' ), 10 );
		remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
		add_filter( 'woocommerce_sale_flash', array( __CLASS__, 'sale_flash' ), 10, 3 );
		add_action( 'woocommerce_after_shop_loop_item_title', array( __CLASS__, 'loop_meta' ), 4 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'single_condition' ), 6 );
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'tabs' ), 20 );
		add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'parts_for_this' ), 12 );
		add_action( 'woocommerce_product_query', array( __CLASS__, 'apply_filters_to_query' ) );
		add_filter( 'woocommerce_get_availability_text', array( __CLASS__, 'availability_text' ), 10, 2 );
	}

	/**
	 * Products whose card shows the slider (badges and picture are printed with it).
	 *
	 * @var array
	 */
	private static $slid = array();

	/**
	 * Picture IDs for a product card: main picture, then gallery.
	 *
	 * @param WC_Product $product Product.
	 * @return int[]
	 */
	public static function card_images( $product ) {
		$ids = array_filter( array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) ) );
		$max = (int) apply_filters( 'thaven_card_slider_max', 5, $product );
		return array_slice( array_values( array_unique( $ids ) ), 0, max( 1, $max ) );
	}

	/**
	 * Card picture slider, printed before the product link so its buttons are not inside a link.
	 */
	public static function loop_slider() {
		global $product;
		if ( ! $product instanceof WC_Product || ! apply_filters( 'thaven_card_slider', true, $product ) ) {
			return;
		}
		$ids = self::card_images( $product );
		if ( count( $ids ) < 2 ) {
			return;
		}
		self::$slid[ $product->get_id() ] = true;
		$url  = $product->get_permalink();
		$name = $product->get_name();
		$n    = count( $ids );
		echo self::badges( $product, true, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in badges().
		echo '<div class="th-slides" data-th-slides>';
		echo '<div class="th-slides__track" tabindex="-1">';
		foreach ( $ids as $i => $att ) {
			$attr = array(
				/* translators: 1: product name, 2: picture number, 3: number of pictures */
				'alt'     => sprintf( __( '%1$s, picture %2$d of %3$d', 'thaven-core' ), $name, $i + 1, $n ),
				'loading' => $i ? 'lazy' : 'eager',
			);
			echo '<a class="th-slides__slide" href="' . esc_url( $url ) . '"' . ( $i ? ' tabindex="-1" aria-hidden="true"' : '' ) . '>' . wp_get_attachment_image( $att, 'woocommerce_thumbnail', false, $attr ) . '</a>';
		}
		echo '</div>';
		echo '<button type="button" class="th-slides__nav th-slides__nav--prev" data-th-slide="-1" aria-label="' . esc_attr__( 'Previous picture', 'thaven-core' ) . '" disabled><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>';
		echo '<button type="button" class="th-slides__nav th-slides__nav--next" data-th-slide="1" aria-label="' . esc_attr__( 'Next picture', 'thaven-core' ) . '"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>';
		echo '<div class="th-slides__dots" aria-hidden="true">';
		for ( $i = 0; $i < $n; $i++ ) {
			echo '<span' . ( $i ? '' : ' class="is-active"' ) . '></span>';
		}
		echo '</div></div>';
	}

	/**
	 * Card picture (skipped when the slider already showed it).
	 */
	public static function loop_thumbnail() {
		global $product;
		if ( $product instanceof WC_Product && isset( self::$slid[ $product->get_id() ] ) ) {
			return;
		}
		woocommerce_template_loop_product_thumbnail();
	}

	/**
	 * Filter definitions: query arg => label, source.
	 *
	 * @return array
	 */
	public static function filters() {
		$defs = array(
			'th_brand'   => array(
				'label' => __( 'Brand', 'thaven-core' ),
				'tax'   => 'pa_brand',
			),
			'th_cpu'     => array(
				'label' => __( 'Processor', 'thaven-core' ),
				'tax'   => 'pa_processor',
			),
			'th_ram'     => array(
				'label' => __( 'RAM', 'thaven-core' ),
				'tax'   => 'pa_ram',
			),
			'th_storage' => array(
				'label' => __( 'Storage', 'thaven-core' ),
				'tax'   => 'pa_storage',
			),
			'th_cond'    => array(
				'label' => __( 'Condition', 'thaven-core' ),
				'tax'   => '',
			),
		);
		/**
		 * Filter the shop spec filters. Add one with a product attribute taxonomy: 'th_gpu' => [ 'label' => 'Graphics', 'tax' => 'pa_gpu' ].
		 *
		 * @param array $defs Filters.
		 */
		return (array) apply_filters( 'thaven_shop_filters', $defs );
	}

	/**
	 * Values chosen in the current request.
	 *
	 * @return array arg => slugs[]
	 */
	public static function chosen() {
		$out = array();
		foreach ( array_keys( self::filters() ) as $arg ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- public, read-only filters; sanitized below.
			$raw = isset( $_GET[ $arg ] ) ? wp_unslash( $_GET[ $arg ] ) : '';
			$raw = is_array( $raw ) ? implode( ',', array_map( 'sanitize_text_field', $raw ) ) : sanitize_text_field( $raw );
			$out[ $arg ] = array_values( array_filter( array_map( 'sanitize_title', explode( ',', $raw ) ) ) );
		}
		return $out;
	}

	/**
	 * Apply filters to the main shop query.
	 *
	 * @param WP_Query $q Query.
	 */
	public static function apply_filters_to_query( $q ) {
		$tax  = (array) $q->get( 'tax_query' );
		$meta = (array) $q->get( 'meta_query' );
		foreach ( self::chosen() as $arg => $slugs ) {
			if ( ! $slugs ) {
				continue;
			}
			$def = self::filters()[ $arg ];
			if ( 'th_cond' === $arg ) {
				$meta[] = array(
					'key'     => '_th_condition',
					'value'   => $slugs,
					'compare' => 'IN',
				);
			} elseif ( $def['tax'] && taxonomy_exists( $def['tax'] ) ) {
				$tax[] = array(
					'taxonomy' => $def['tax'],
					'field'    => 'slug',
					'terms'    => $slugs,
					'operator' => 'IN',
				);
			}
		}
		$q->set( 'tax_query', $tax );
		$q->set( 'meta_query', $meta );
	}

	/**
	 * Badges over the product image in loops.
	 */
	public static function loop_badges() {
		global $product;
		if ( ! $product instanceof WC_Product || isset( self::$slid[ $product->get_id() ] ) ) {
			return;
		}
		echo self::badges( $product, true, true ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in badges().
	}

	/**
	 * Badge HTML: condition and low/out of stock.
	 *
	 * @param WC_Product $product Product.
	 * @param bool       $stock   Include stock badges.
	 * @param bool       $sale    Include the discount badge.
	 * @return string
	 */
	public static function badges( $product, $stock = true, $sale = false ) {
		$out  = '';
		if ( $sale && $product->is_on_sale() ) {
			$out .= self::sale_flash( '<span class="th-badge th-badge--sale">' . esc_html__( 'Sale', 'thaven-core' ) . '</span>', null, $product );
		}
		$cond = thaven_product_condition( $product );
		if ( $cond ) {
			$c    = thaven_conditions()[ $cond ];
			$out .= '<span class="th-badge th-badge--' . esc_attr( $c['class'] ) . '">' . esc_html( $c['badge'] ) . '</span>';
		}
		if ( $stock ) {
			$out .= self::stock_badge( $product );
		}
		return $out ? '<span class="th-badges">' . $out . '</span>' : '';
	}

	/**
	 * Stock badge (only for low or out of stock).
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function stock_badge( $product ) {
		if ( ! $product->is_in_stock() ) {
			return '<span class="th-badge th-badge--out">' . esc_html__( 'Out of stock', 'thaven-core' ) . '</span>';
		}
		$qty = $product->managing_stock() ? (int) $product->get_stock_quantity() : null;
		$low = (int) thaven_setting( 'low_stock' );
		if ( null !== $qty && $qty > 0 && $qty <= $low ) {
			/* translators: %d: units left */
			return '<span class="th-badge th-badge--low">' . esc_html( sprintf( _n( 'Only %d left', 'Only %d left', $qty, 'thaven-core' ), $qty ) ) . '</span>';
		}
		return '';
	}

	/**
	 * Show the discount as a percentage instead of "Sale!".
	 *
	 * @param string     $html    HTML.
	 * @param WP_Post    $post    Post.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function sale_flash( $html, $post, $product ) {
		unset( $post );
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
			return $html;
		}
		$reg  = (float) $product->get_regular_price();
		$sale = (float) $product->get_sale_price();
		if ( $reg > 0 && $sale > 0 && $sale < $reg ) {
			$cls = false !== strpos( $html, 'th-badge' ) ? 'th-badge th-badge--sale' : 'onsale th-onsale';
			return '<span class="' . $cls . '">−' . esc_html( (string) round( ( $reg - $sale ) / $reg * 100 ) ) . '%</span>';
		}
		return $html;
	}

	/**
	 * Small line under the title in loops: key specs for laptops, "Fits N models" for parts.
	 */
	public static function loop_meta() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$fits = thaven_product_fits( $product );
		if ( $fits ) {
			/* translators: %d: number of models */
			echo '<p class="th-loop-meta">' . esc_html( sprintf( _n( 'Fits %d model', 'Fits %d models', count( $fits ), 'thaven-core' ), count( $fits ) ) ) . '</p>';
		}
	}

	/**
	 * Condition badge and explanation under the title on the product page.
	 */
	public static function single_condition() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$cond = thaven_product_condition( $product );
		echo '<div class="th-single-badges">' . self::badges( $product, true ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $product->get_sku() ) {
			echo '<span class="th-badge th-badge--muted">' . esc_html__( 'SKU', 'thaven-core' ) . ' ' . esc_html( $product->get_sku() ) . '</span>';
		}
		echo '</div>';
		if ( $cond ) {
			echo '<p class="th-condition-note">' . esc_html( thaven_conditions()[ $cond ]['description'] ) . '</p>';
		}
	}

	/**
	 * Specifications and Compatible-with tabs.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tabs( $tabs ) {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return $tabs;
		}
		if ( thaven_product_specs( $product ) ) {
			$tabs['thaven_specs'] = array(
				'title'    => __( 'Specifications', 'thaven-core' ),
				'priority' => 5,
				'callback' => array( __CLASS__, 'specs_tab' ),
			);
		}
		if ( thaven_product_fits( $product ) ) {
			$tabs['thaven_fits'] = array(
				'title'    => __( 'Compatible with', 'thaven-core' ),
				'priority' => 6,
				'callback' => array( __CLASS__, 'fits_tab' ),
			);
		}
		return $tabs;
	}

	/**
	 * Specifications table.
	 */
	public static function specs_tab() {
		global $product;
		echo self::specs_table( $product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	}

	/**
	 * Specs table HTML.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function specs_table( $product ) {
		$rows = thaven_product_specs( $product );
		$cond = thaven_product_condition( $product );
		if ( $cond ) {
			$rows[ __( 'Condition', 'thaven-core' ) ] = thaven_conditions()[ $cond ]['label'];
		}
		$h = '<table class="th-spec-table"><tbody>';
		foreach ( $rows as $k => $v ) {
			$h .= '<tr><th scope="row">' . esc_html( $k ) . '</th><td>' . esc_html( $v ) . '</td></tr>';
		}
		return $h . '</tbody></table>';
	}

	/**
	 * Compatible models list.
	 */
	public static function fits_tab() {
		global $product;
		echo '<ul class="th-fits">';
		foreach ( thaven_product_fits( $product ) as $m ) {
			echo '<li>' . esc_html( $m ) . '</li>';
		}
		echo '</ul><p class="th-muted">' . esc_html__( 'Not sure it fits? Send us your model or part number on WhatsApp before you buy.', 'thaven-core' ) . '</p>';
	}

	/**
	 * Spare parts whose compatibility list contains this product's model.
	 *
	 * @param WC_Product $product Product.
	 * @param int        $limit   Max.
	 * @return int[]
	 */
	public static function parts_for( $product, $limit = 4 ) {
		$model = trim( (string) get_post_meta( $product->get_id(), '_th_model', true ) );
		if ( '' === $model ) {
			return array();
		}
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'posts_per_page' => $limit,
					'fields'         => 'ids',
					'post__not_in'   => array( $product->get_id() ),
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'key'     => '_th_search',
							'value'   => strtolower( $model ),
							'compare' => 'LIKE',
						),
					),
				)
			)
		);
	}

	/**
	 * "Spare parts for this laptop" on laptop pages.
	 */
	public static function parts_for_this() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$ids = self::parts_for( $product );
		if ( ! $ids ) {
			return;
		}
		echo '<section class="th-parts-for"><h2>' . esc_html__( 'Spare parts for this laptop', 'thaven-core' ) . '</h2>';
		echo do_shortcode( '[products ids="' . esc_attr( implode( ',', $ids ) ) . '" columns="4" orderby="post__in"]' );
		echo '</section>';
	}

	/**
	 * Friendlier stock text.
	 *
	 * @param string     $text    Text.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function availability_text( $text, $product ) {
		if ( $product->is_in_stock() && $product->managing_stock() ) {
			$qty = (int) $product->get_stock_quantity();
			if ( $qty > 0 && $qty <= (int) thaven_setting( 'low_stock' ) ) {
				/* translators: %d: units left */
				return sprintf( _n( 'Only %d left in stock', 'Only %d left in stock', $qty, 'thaven-core' ), $qty );
			}
		}
		return $text;
	}

	/**
	 * Shop filter panel (used by the theme's shop sidebar and [thaven_shop_filters]).
	 *
	 * @return string
	 */
	public static function filter_panel() {
		$chosen = self::chosen();
		$base   = remove_query_arg( array_merge( array_keys( self::filters() ), array( 'paged', 'product-page' ) ) );
		$h      = '<form class="th-filters" method="get" action="' . esc_url( strtok( $base, '?' ) ) . '" data-th-filters>';
		// Keep other query args (search, category, orderby).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		foreach ( wp_unslash( $_GET ) as $k => $v ) {
			if ( isset( self::filters()[ $k ] ) || in_array( $k, array( 'min_price', 'max_price', 'paged' ), true ) || is_array( $v ) ) {
				continue;
			}
			$h .= '<input type="hidden" name="' . esc_attr( sanitize_key( $k ) ) . '" value="' . esc_attr( sanitize_text_field( $v ) ) . '">';
		}
		$ids = self::context_ids();
		foreach ( self::filters() as $arg => $def ) {
			$opts = self::filter_counts( $arg, $def, $ids );
			if ( count( $opts ) < 2 && ! $chosen[ $arg ] ) {
				continue;
			}
			$h .= '<fieldset class="th-filters__group"><legend>' . esc_html( $def['label'] ) . '</legend>';
			foreach ( $opts as $slug => $o ) {
				$h .= '<label class="th-filters__opt"><input type="checkbox" name="' . esc_attr( $arg ) . '[]" value="' . esc_attr( $slug ) . '"' . checked( in_array( $slug, $chosen[ $arg ], true ), true, false ) . '> <span>' . esc_html( $o[0] ) . '</span><small class="th-filters__n">' . (int) $o[1] . '</small></label>';
			}
			$h .= '</fieldset>';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$max = isset( $_GET['max_price'] ) ? absint( $_GET['max_price'] ) : 0;
		$h  .= '<fieldset class="th-filters__group"><legend>' . esc_html__( 'Max price', 'thaven-core' ) . '</legend>';
		foreach ( apply_filters( 'thaven_price_steps', array( 10000, 40000, 70000, 0 ) ) as $step ) {
			$label = $step ? sprintf( /* translators: %s: price */ __( 'Under %s', 'thaven-core' ), thaven_price_text( $step ) ) : __( 'Any price', 'thaven-core' );
			$h    .= '<label class="th-filters__opt"><input type="radio" name="max_price" value="' . esc_attr( $step ? (string) $step : '' ) . '"' . checked( $max, $step, false ) . '> <span>' . esc_html( $label ) . '</span></label>';
		}
		$h .= '</fieldset><div class="th-filters__actions"><button type="submit" class="button th-btn th-btn--primary">' . esc_html__( 'Apply filters', 'thaven-core' ) . '</button>';
		$h .= '<a class="th-filters__clear" href="' . esc_url( $base ) . '">' . esc_html__( 'Clear all', 'thaven-core' ) . '</a></div></form>';
		return $h;
	}

	/**
	 * Product IDs the filters describe: the current category, search or the whole shop.
	 *
	 * @return int[]
	 */
	public static function context_ids() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 1000,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);
		if ( is_product_taxonomy() ) {
			$term              = get_queried_object();
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy' => $term->taxonomy,
					'field'    => 'term_id',
					'terms'    => (int) $term->term_id,
				),
			);
		}
		if ( is_search() ) {
			$args['s']             = get_search_query();
			$args['thaven_search'] = true;
		}
		$cache = array_map( 'intval', get_posts( $args ) );
		return $cache;
	}

	/**
	 * Options for one filter, limited to the products in context, with counts.
	 *
	 * @param string     $arg Arg.
	 * @param array      $def Definition.
	 * @param int[]|null $ids Product IDs (null = all products).
	 * @return array slug => label
	 */
	public static function filter_options( $arg, $def, $ids = null ) {
		$counts = self::filter_counts( $arg, $def, $ids );
		$out    = array();
		foreach ( $counts as $slug => $c ) {
			$out[ $slug ] = $c[0];
		}
		return $out;
	}

	/**
	 * Options with counts.
	 *
	 * @param string     $arg Arg.
	 * @param array      $def Definition.
	 * @param int[]|null $ids Product IDs (null = all products).
	 * @return array slug => [ label, count ]
	 */
	public static function filter_counts( $arg, $def, $ids = null ) {
		if ( 'th_cond' === $arg ) {
			$out = array();
			foreach ( thaven_conditions() as $k => $c ) {
				$n = null === $ids ? 1 : count(
					array_filter(
						$ids,
						function ( $id ) use ( $k ) {
							return get_post_meta( $id, '_th_condition', true ) === $k;
						}
					)
				);
				if ( $n ) {
					$out[ $k ] = array( $c['label'], $n );
				}
			}
			return $out;
		}
		if ( ! $def['tax'] || ! taxonomy_exists( $def['tax'] ) ) {
			return array();
		}
		$out = array();
		if ( null === $ids ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $def['tax'],
					'hide_empty' => true,
				)
			);
			foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
				$out[ $t->slug ] = array( $t->name, (int) $t->count );
			}
			return $out;
		}
		if ( ! $ids ) {
			return array();
		}
		$terms = wp_get_object_terms( $ids, $def['tax'], array( 'fields' => 'all_with_object_id' ) );
		foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
			if ( ! isset( $out[ $t->slug ] ) ) {
				$out[ $t->slug ] = array( $t->name, 0 );
			}
			++$out[ $t->slug ][1];
		}
		uasort(
			$out,
			function ( $x, $y ) {
				return strnatcasecmp( $x[0], $y[0] );
			}
		);
		return $out;
	}

	/**
	 * Active filter chips with remove links.
	 *
	 * @return string
	 */
	public static function chips() {
		$h = '';
		foreach ( self::chosen() as $arg => $slugs ) {
			$opts = self::filter_options( $arg, self::filters()[ $arg ] );
			foreach ( $slugs as $s ) {
				$rest = array_diff( $slugs, array( $s ) );
				$url  = $rest ? add_query_arg( $arg, implode( ',', $rest ) ) : remove_query_arg( $arg );
				$h   .= '<a class="th-chip" href="' . esc_url( remove_query_arg( 'paged', $url ) ) . '">' . esc_html( isset( $opts[ $s ] ) ? $opts[ $s ] : $s ) . thaven_icon( 'x', 14 ) . '</a>';
			}
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['max_price'] ) ) {
			$h .= '<a class="th-chip" href="' . esc_url( remove_query_arg( array( 'max_price', 'min_price' ) ) ) . '">' . esc_html( sprintf( /* translators: %s: price */ __( 'Under %s', 'thaven-core' ), thaven_price_text( absint( $_GET['max_price'] ) ) ) ) . thaven_icon( 'x', 14 ) . '</a>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		return $h ? '<div class="th-chips">' . $h . '</div>' : '';
	}
}
