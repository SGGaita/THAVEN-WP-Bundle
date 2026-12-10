<?php
/**
 * Shortcodes. They are the building blocks of THAVEN pages: the Elementor widgets wrap them,
 * and the demo Home page is made from them.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcodes.
 */
class Thaven_Shortcodes {

	/**
	 * Hook in.
	 */
	public static function init() {
		foreach ( self::tags() as $tag => $cb ) {
			add_shortcode( $tag, array( __CLASS__, $cb ) );
		}
	}

	/**
	 * Tag => method.
	 *
	 * @return array
	 */
	public static function tags() {
		return array(
			'thaven_hero'           => 'hero',
			'thaven_category_tiles' => 'category_tiles',
			'thaven_filter_bar'     => 'filter_bar',
			'thaven_products'       => 'products',
			'thaven_trust'          => 'trust',
			'thaven_brands'         => 'brands',
			'thaven_repair_cta'     => 'repair_cta',
			'thaven_repair_form'    => 'repair_form',
			'thaven_compare'        => 'compare',
			'thaven_wishlist'       => 'wishlist',
			'thaven_help'           => 'help',
			'thaven_whatsapp'       => 'whatsapp',
			'thaven_shop_filters'   => 'shop_filters',
			'thaven_search'         => 'search',
			'thaven_category_grid'  => 'category_grid',
			'thaven_product_tabs'   => 'product_tabs',
			'thaven_category_rows'  => 'category_rows',
		);
	}

	/**
	 * Hero banner.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function hero( $atts = array() ) {
		$atts   = is_array( $atts ) ? $atts : array();
		$source = isset( $atts['source'] ) ? $atts['source'] : ( isset( $atts['title'] ) ? 'single' : 'slides' );
		if ( 'single' !== $source ) {
			$slides = Thaven_Hero::render();
			if ( '' !== $slides ) {
				return $slides;
			}
		}
		$a     = shortcode_atts(
			array(
				'title'        => __( 'Quality Laptops, Genuine Spare Parts & Fast Repairs in Nairobi', 'thaven-core' ),
				'subtitle'     => '',
				'button_text'  => __( 'Shop Laptops', 'thaven-core' ),
				'button_url'   => self::cat_url( 'laptops' ),
				'button2_text' => __( 'Find a Spare Part', 'thaven-core' ),
				'button2_url'  => self::cat_url( 'spare-parts' ),
				'whatsapp'     => __( 'WhatsApp a Technician', 'thaven-core' ),
				'image'        => '',
			),
			$atts,
			'thaven_hero'
		);
		$img   = $a['image'];
		$img   = is_numeric( $img ) ? wp_get_attachment_image( (int) $img, 'large', false, array( 'class' => 'th-hero__img' ) ) : ( $img ? '<img class="th-hero__img" src="' . esc_url( $img ) . '" alt="">' : '<img class="th-hero__img" src="' . esc_url( THAVEN_CORE_URL . 'assets/img/hero.svg' ) . '" alt="" width="420" height="200">' );
		$h     = '<section class="th-hero"><div class="th-hero__in"><div class="th-hero__text"><h1 class="th-hero__title">' . esc_html( $a['title'] ) . '</h1>';
		$h    .= $a['subtitle'] ? '<p class="th-hero__sub">' . esc_html( $a['subtitle'] ) . '</p>' : '';
		$h    .= '<div class="th-hero__cta">';
		$h    .= $a['button_text'] ? '<a class="th-btn th-btn--white" href="' . esc_url( $a['button_url'] ) . '">' . esc_html( $a['button_text'] ) . '</a>' : '';
		$h    .= $a['button2_text'] ? '<a class="th-btn th-btn--ghost" href="' . esc_url( $a['button2_url'] ) . '">' . esc_html( $a['button2_text'] ) . '</a>' : '';
		if ( $a['whatsapp'] && thaven_wa_url() ) {
			$h .= '<a class="th-btn th-btn--ghost" href="' . esc_url( thaven_wa_url( Thaven_WhatsApp::greeting() . __( "I'd like to talk to a technician.", 'thaven-core' ) ) ) . '" target="_blank" rel="noopener" data-th-wa="0">' . esc_html( $a['whatsapp'] ) . '</a>';
		}
		$h .= '</div></div><div class="th-hero__art">' . $img . '</div></div></section>';
		return $h;
	}

	/**
	 * Category URL by slug, falling back to the shop.
	 *
	 * @param string $slug Slug.
	 * @return string
	 */
	public static function cat_url( $slug ) {
		$t = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $t ) {
			$l = get_term_link( $t );
			if ( ! is_wp_error( $l ) ) {
				return $l;
			}
		}
		return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	}

	/**
	 * Product IDs in a category (for filter options).
	 *
	 * @param string $slug Category slug ('' = all).
	 * @return int[]|null
	 */
	public static function cat_ids( $slug ) {
		if ( ! $slug ) {
			return null;
		}
		return wc_get_products(
			array(
				'status'   => 'publish',
				'limit'    => 1000,
				'return'   => 'ids',
				'category' => array( sanitize_title( $slug ) ),
			)
		);
	}

	/**
	 * Icon for a category name.
	 *
	 * @param string $name Name or slug.
	 * @return string
	 */
	public static function cat_icon( $name ) {
		$name = strtolower( $name );
		$map  = array(
			'batter'   => 'battery',
			'screen'   => 'screen',
			'display'  => 'screen',
			'keyboard' => 'keyboard',
			'charger'  => 'plug',
			'memory'   => 'chip',
			'ram'      => 'chip',
			'storage'  => 'chip',
			'ssd'      => 'chip',
			'repair'   => 'wrench',
			'deal'     => 'tag',
			'new'      => 'laptop',
			'laptop'   => 'laptop',
		);
		foreach ( $map as $k => $icon ) {
			if ( false !== strpos( $name, $k ) ) {
				return $icon;
			}
		}
		return 'tag';
	}

	/**
	 * Category tiles.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function category_tiles( $atts = array() ) {
		$a     = shortcode_atts(
			array(
				'categories' => '',
				'columns'    => 5,
			),
			$atts,
			'thaven_category_tiles'
		);
		$terms = array();
		if ( $a['categories'] ) {
			foreach ( array_map( 'trim', explode( ',', $a['categories'] ) ) as $slug ) {
				$t = get_term_by( 'slug', sanitize_title( $slug ), 'product_cat' );
				if ( $t ) {
					$terms[] = $t;
				}
			}
		} else {
			$got   = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'parent'     => 0,
					'hide_empty' => true,
					'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
					'number'     => 5,
				)
			);
			$terms = is_wp_error( $got ) ? array() : $got;
		}
		if ( ! $terms ) {
			return '';
		}
		$h = '<nav class="th-tiles" style="--th-cols:' . (int) $a['columns'] . '" aria-label="' . esc_attr__( 'Shop by category', 'thaven-core' ) . '">';
		foreach ( $terms as $t ) {
			$h .= '<a class="th-tile" href="' . esc_url( get_term_link( $t ) ) . '">' . thaven_icon( self::cat_icon( $t->slug . ' ' . $t->name ), 30 ) . '<span>' . esc_html( $t->name ) . '</span></a>';
		}
		return $h . '</nav>';
	}

	/**
	 * Categories from a comma-separated slug list, or a sensible default set.
	 *
	 * @param string $slugs Slugs ('' = default).
	 * @param int    $limit Maximum for the default set.
	 * @return WP_Term[]
	 */
	public static function pick_terms( $slugs, $limit = 8 ) {
		$terms = array();
		if ( '' !== trim( (string) $slugs ) ) {
			foreach ( array_map( 'trim', explode( ',', $slugs ) ) as $slug ) {
				$t = get_term_by( 'slug', sanitize_title( $slug ), 'product_cat' );
				if ( $t && ! is_wp_error( $t ) ) {
					$terms[] = $t;
				}
			}
			return $terms;
		}
		// Default: the busiest sub-categories (e.g. Chargers, Batteries, Screens), else top-level ones.
		$exclude = array( (int) get_option( 'default_product_cat' ) );
		$got     = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'exclude'    => $exclude,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => 50,
			)
		);
		$got     = is_wp_error( $got ) ? array() : $got;
		$subs    = array_values(
			array_filter(
				$got,
				function ( $t ) {
					return (int) $t->parent > 0;
				}
			)
		);
		return array_slice( $subs ? $subs : $got, 0, max( 1, (int) $limit ) );
	}

	/**
	 * A category's picture: its own thumbnail, else the newest product picture in it.
	 *
	 * @param WP_Term $t    Category.
	 * @param string  $size Image size.
	 * @return string <img> or ''.
	 */
	public static function cat_image( $t, $size = 'woocommerce_thumbnail' ) {
		$att = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
		if ( ! $att ) {
			$ids = wc_get_products(
				array(
					'status'   => 'publish',
					'limit'    => 1,
					'return'   => 'ids',
					'category' => array( $t->slug ),
					'orderby'  => 'popularity',
				)
			);
			$att = $ids ? (int) get_post_thumbnail_id( $ids[0] ) : 0;
		}
		return $att ? wp_get_attachment_image(
			$att,
			$size,
			false,
			array(
				'alt'     => '',
				'loading' => 'lazy',
			)
		) : '';
	}

	/**
	 * Section heading with an optional link.
	 *
	 * @param string $title Title.
	 * @param string $text  Link text.
	 * @param string $url   Link.
	 * @return string
	 */
	private static function sec_head( $title, $text = '', $url = '' ) {
		if ( ! $title && ! $text ) {
			return '';
		}
		$h = '<div class="th-sec-head">' . ( $title ? '<h2>' . esc_html( $title ) . '</h2>' : '' );
		if ( $text && $url ) {
			$h .= '<a class="th-btn th-btn--line th-btn--sm" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
		}
		return $h . '</div>';
	}

	/**
	 * Picture grid of categories.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function category_grid( $atts = array() ) {
		$a     = shortcode_atts(
			array(
				'categories' => '',
				'columns'    => 4,
				'limit'      => 8,
				'title'      => __( 'Shop by category', 'thaven-core' ),
				'link_text'  => '',
				'link_url'   => '',
			),
			$atts,
			'thaven_category_grid'
		);
		$terms = self::pick_terms( $a['categories'], (int) $a['limit'] );
		if ( ! $terms ) {
			return '';
		}
		$h  = '<section class="th-catgrid-wrap">' . self::sec_head( $a['title'], $a['link_text'], $a['link_url'] ? $a['link_url'] : self::cat_url( '' ) );
		$h .= '<ul class="th-catgrid" style="--th-cols:' . max( 2, min( 6, (int) $a['columns'] ) ) . '">';
		foreach ( $terms as $t ) {
			$img   = self::cat_image( $t );
			$count = (int) $t->count;
			$h    .= '<li><a class="th-catcard" href="' . esc_url( get_term_link( $t ) ) . '">';
			$h    .= '<span class="th-catcard__img">' . ( $img ? $img : thaven_icon( self::cat_icon( $t->slug . ' ' . $t->name ), 44 ) ) . '</span>';
			/* translators: %s: number of products */
			$h .= '<span class="th-catcard__text"><b>' . esc_html( $t->name ) . '</b><small>' . esc_html( sprintf( _n( '%s product', '%s products', $count, 'thaven-core' ), number_format_i18n( $count ) ) ) . '</small></span>';
			$h .= '<span class="th-catcard__go" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>';
			$h .= '</a></li>';
		}
		return $h . '</ul></section>';
	}

	/**
	 * One section with a tab per category.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function product_tabs( $atts = array() ) {
		static $n = 0;
		$a     = shortcode_atts(
			array(
				'categories' => '',
				'limit'      => 8,
				'columns'    => 4,
				'type'       => 'best_selling',
				'title'      => __( 'Spare parts & accessories', 'thaven-core' ),
			),
			$atts,
			'thaven_product_tabs'
		);
		$tabs  = array();
		foreach ( self::pick_terms( $a['categories'], 6 ) as $t ) {
			$grid = self::products(
				array(
					'type'     => 'category' === $a['type'] ? 'category' : sanitize_key( $a['type'] ),
					'category' => $t->slug,
					'limit'    => $a['limit'],
					'columns'  => $a['columns'],
				)
			);
			if ( '' !== $grid ) {
				$tabs[] = array( $t, $grid );
			}
		}
		if ( ! $tabs ) {
			return '';
		}
		++$n;
		$id = 'th-tabs-' . $n;
		$h  = '<section class="th-ptabs" data-th-tabs>';
		$h .= '<div class="th-sec-head th-ptabs__head">' . ( $a['title'] ? '<h2 id="' . esc_attr( $id ) . '-h">' . esc_html( $a['title'] ) . '</h2>' : '' );
		$h .= '<div class="th-ptabs__list" role="tablist"' . ( $a['title'] ? ' aria-labelledby="' . esc_attr( $id ) . '-h"' : '' ) . '>';
		foreach ( $tabs as $i => $tab ) {
			$h .= '<button type="button" role="tab" id="' . esc_attr( $id . '-t' . $i ) . '" aria-controls="' . esc_attr( $id . '-p' . $i ) . '" aria-selected="' . ( $i ? 'false' : 'true' ) . '"' . ( $i ? ' tabindex="-1"' : '' ) . '>' . esc_html( $tab[0]->name ) . '</button>';
		}
		$h .= '</div></div>';
		foreach ( $tabs as $i => $tab ) {
			/* translators: %s: category name */
			$more = sprintf( __( 'See all %s', 'thaven-core' ), $tab[0]->name );
			$h   .= '<div class="th-ptabs__panel" role="tabpanel" id="' . esc_attr( $id . '-p' . $i ) . '" aria-labelledby="' . esc_attr( $id . '-t' . $i ) . '" tabindex="0"' . ( $i ? ' hidden' : '' ) . '>' . $tab[1];
			$h   .= '<p class="th-ptabs__more"><a class="th-btn th-btn--line th-btn--sm" href="' . esc_url( get_term_link( $tab[0] ) ) . '">' . esc_html( $more ) . ' &rarr;</a></p></div>';
		}
		return $h . '</section>';
	}

	/**
	 * A product row for each category.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function category_rows( $atts = array() ) {
		$a = shortcode_atts(
			array(
				'categories' => '',
				'limit'      => 4,
				'columns'    => 4,
				'type'       => 'best_selling',
			),
			$atts,
			'thaven_category_rows'
		);
		$h = '';
		foreach ( self::pick_terms( $a['categories'], 3 ) as $t ) {
			$h .= self::products(
				array(
					'type'      => sanitize_key( $a['type'] ),
					'category'  => $t->slug,
					'limit'     => $a['limit'],
					'columns'   => $a['columns'],
					'title'     => $t->name,
					/* translators: %s: category name */
					'link_text' => sprintf( __( 'All %s', 'thaven-core' ), strtolower( $t->name ) ),
				)
			);
		}
		return $h ? '<div class="th-catrows">' . $h . '</div>' : '';
	}

	/**
	 * Quick spec filter bar (Brand, Processor, RAM, Condition) that opens a filtered category.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function filter_bar( $atts = array() ) {
		$a      = shortcode_atts(
			array(
				'category' => 'laptops',
				'button'   => __( 'Filter Results', 'thaven-core' ),
				'fields'   => 'th_brand,th_cpu,th_ram,th_cond',
			),
			$atts,
			'thaven_filter_bar'
		);
		$action = self::cat_url( $a['category'] );
		$defs   = Thaven_Catalog::filters();
		$h      = '<form class="th-filterbar" method="get" action="' . esc_url( $action ) . '">';
		foreach ( array_map( 'trim', explode( ',', $a['fields'] ) ) as $arg ) {
			if ( ! isset( $defs[ $arg ] ) ) {
				continue;
			}
			$opts = Thaven_Catalog::filter_options( $arg, $defs[ $arg ], self::cat_ids( $a['category'] ) );
			if ( ! $opts ) {
				continue;
			}
			$h .= '<label class="th-filterbar__f"><span class="screen-reader-text">' . esc_html( $defs[ $arg ]['label'] ) . '</span><select name="' . esc_attr( $arg ) . '"><option value="">' . esc_html( $defs[ $arg ]['label'] ) . '</option>';
			foreach ( $opts as $slug => $label ) {
				$h .= '<option value="' . esc_attr( $slug ) . '">' . esc_html( $label ) . '</option>';
			}
			$h .= '</select></label>';
		}
		return $h . '<button type="submit" class="th-btn th-btn--primary">' . esc_html( $a['button'] ) . '</button></form>';
	}

	/**
	 * Product grid with a heading.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function products( $atts = array() ) {
		$a    = shortcode_atts(
			array(
				'type'      => 'featured',
				'category'  => '',
				'ids'       => '',
				'limit'     => 4,
				'columns'   => 4,
				'title'     => '',
				'link_text' => '',
				'link_url'  => '',
			),
			$atts,
			'thaven_products'
		);
		$args = array(
			'limit'   => max( 1, min( 48, (int) $a['limit'] ) ),
			'columns' => max( 1, min( 6, (int) $a['columns'] ) ),
		);
		switch ( $a['type'] ) {
			case 'sale':
				$args['on_sale'] = 'true';
				break;
			case 'best_selling':
				$args['best_selling'] = 'true';
				break;
			case 'top_rated':
				$args['top_rated'] = 'true';
				break;
			case 'recent':
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
				break;
			case 'ids':
				$args['ids']     = preg_replace( '/[^0-9,]/', '', $a['ids'] );
				$args['orderby'] = 'post__in';
				break;
			case 'category':
				break;
			default:
				$args['visibility'] = 'featured';
		}
		if ( $a['category'] ) {
			$args['category'] = sanitize_text_field( $a['category'] );
		}
		$inner = '';
		foreach ( $args as $k => $v ) {
			$inner .= ' ' . $k . '="' . esc_attr( (string) $v ) . '"';
		}
		$grid = do_shortcode( '[products' . $inner . ']' );
		if ( false === strpos( $grid, '<li' ) ) {
			return '';
		}
		$h = '<section class="th-products">';
		if ( $a['title'] || $a['link_text'] ) {
			$h .= '<div class="th-sec-head">' . ( $a['title'] ? '<h2>' . esc_html( $a['title'] ) . '</h2>' : '' );
			if ( $a['link_text'] ) {
				$url = $a['link_url'] ? $a['link_url'] : ( $a['category'] ? self::cat_url( strtok( $a['category'], ',' ) ) : self::cat_url( '' ) );
				$h  .= '<a class="th-btn th-btn--line th-btn--sm" href="' . esc_url( $url ) . '">' . esc_html( $a['link_text'] ) . '</a>';
			}
			$h .= '</div>';
		}
		return $h . $grid . '</section>';
	}

	/**
	 * Trust badges strip.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function trust( $atts = array() ) {
		$a     = shortcode_atts(
			array(
				'items' => __( 'M-Pesa & Card Accepted', 'thaven-core' ) . '|phone;' . __( 'Same-Day Nairobi Delivery', 'thaven-core' ) . '|truck;' . __( '6-Month Warranty', 'thaven-core' ) . '|shield',
			),
			$atts,
			'thaven_trust'
		);
		$h     = '<ul class="th-trust">';
		foreach ( array_filter( array_map( 'trim', explode( ';', $a['items'] ) ) ) as $item ) {
			$p  = array_map( 'trim', explode( '|', $item ) );
			$h .= '<li>' . thaven_icon( isset( $p[1] ) ? sanitize_key( $p[1] ) : 'check', 22 ) . '<span>' . esc_html( $p[0] ) . '</span></li>';
		}
		return $h . '</ul>';
	}

	/**
	 * Shop by brand.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function brands( $atts = array() ) {
		$a = shortcode_atts(
			array(
				'category' => 'laptops',
				'title'    => '',
				'limit'    => 8,
			),
			$atts,
			'thaven_brands'
		);
		if ( ! taxonomy_exists( 'pa_brand' ) ) {
			return '';
		}
		$args = array(
			'status' => 'publish',
			'limit'  => 500,
			'return' => 'ids',
		);
		if ( $a['category'] ) {
			$args['category'] = array( sanitize_title( $a['category'] ) );
		}
		$ids    = wc_get_products( $args );
		$counts = array();
		foreach ( $ids ? wp_get_object_terms( $ids, 'pa_brand', array( 'fields' => 'all_with_object_id' ) ) : array() as $t ) {
			if ( ! isset( $counts[ $t->term_id ] ) ) {
				$counts[ $t->term_id ] = array( $t, 0 );
			}
			++$counts[ $t->term_id ][1];
		}
		uasort(
			$counts,
			function ( $x, $y ) {
				return $y[1] - $x[1];
			}
		);
		$terms = array_slice( wp_list_pluck( $counts, 0 ), 0, (int) $a['limit'] );
		if ( ! $terms ) {
			return '';
		}
		$base = self::cat_url( $a['category'] );
		$h    = '<section class="th-brands">' . ( $a['title'] ? '<div class="th-sec-head"><h2>' . esc_html( $a['title'] ) . '</h2></div>' : '' ) . '<div class="th-brands__row">';
		foreach ( $terms as $t ) {
			$h .= '<a class="th-brand" href="' . esc_url( add_query_arg( 'th_brand', $t->slug, $base ) ) . '">' . esc_html( $t->name ) . '</a>';
		}
		return $h . '</div></section>';
	}

	/**
	 * Repair services band.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function repair_cta( $atts = array() ) {
		$a     = shortcode_atts(
			array(
				'title'    => __( 'Laptop repairs, done properly', 'thaven-core' ),
				'services' => __( 'Screen replacement', 'thaven-core' ) . '|' . __( 'Same day for most models', 'thaven-core' ) . ';' . __( 'Battery & charging', 'thaven-core' ) . '|' . __( 'Genuine batteries, 6-month warranty', 'thaven-core' ) . ';' . __( 'Keyboard & hinges', 'thaven-core' ) . '|' . __( 'Parts in stock for HP, Dell, Lenovo', 'thaven-core' ),
				'button'   => __( 'Book a repair', 'thaven-core' ),
				'url'      => '',
			),
			$atts,
			'thaven_repair_cta'
		);
		$url   = $a['url'] ? $a['url'] : ( thaven_setting( 'repairs_page' ) ? get_permalink( (int) thaven_setting( 'repairs_page' ) ) : '' );
		$h     = '<section class="th-repair-cta"><div class="th-sec-head"><h2>' . esc_html( $a['title'] ) . '</h2></div><div class="th-repair-cta__grid">';
		foreach ( array_filter( array_map( 'trim', explode( ';', $a['services'] ) ) ) as $s ) {
			$p  = array_map( 'trim', explode( '|', $s ) );
			$h .= '<div class="th-repair-cta__item">' . thaven_icon( 'wrench', 26 ) . '<div><b>' . esc_html( $p[0] ) . '</b>' . ( isset( $p[1] ) ? '<span>' . esc_html( $p[1] ) . '</span>' : '' ) . '</div></div>';
		}
		if ( $url ) {
			$h .= '<div class="th-repair-cta__go"><b>' . esc_html__( 'Book a repair in 2 minutes', 'thaven-core' ) . '</b><a class="th-btn th-btn--primary" href="' . esc_url( $url ) . '">' . esc_html( $a['button'] ) . '</a></div>';
		}
		return $h . '</div></section>';
	}

	/**
	 * Repair booking form.
	 *
	 * @return string
	 */
	public static function repair_form() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$booked = isset( $_GET['th_booked'] ) ? absint( $_GET['th_booked'] ) : 0;
		return thaven_template(
			'repair-form',
			array(
				'errors' => Thaven_Repairs::$errors,
				'booked' => $booked ? Thaven_Repairs::get( $booked ) : null,
			)
		);
	}

	/**
	 * Compare table.
	 *
	 * @return string
	 */
	public static function compare() {
		return '<div class="th-compare-page" data-th-compare-page>' . Thaven_Shortlist::compare_table( Thaven_Shortlist::get( 'compare' ) ) . '</div>';
	}

	/**
	 * Wishlist grid.
	 *
	 * @return string
	 */
	public static function wishlist() {
		$ids = Thaven_Shortlist::get( 'wishlist' );
		if ( ! $ids ) {
			$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
			return '<div class="th-empty"><p>' . esc_html__( 'Your wishlist is empty. Tap the heart on any product to save it here.', 'thaven-core' ) . '</p><a class="th-btn th-btn--primary" href="' . esc_url( $shop ) . '">' . esc_html__( 'Browse products', 'thaven-core' ) . '</a></div>';
		}
		return '<div class="th-wishlist" data-th-wishlist>' . do_shortcode( '[products ids="' . esc_attr( implode( ',', $ids ) ) . '" orderby="post__in" columns="3" limit="48"]' ) . '</div>';
	}

	/**
	 * Customer Help & FAQ.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function help( $atts = array() ) {
		$a = shortcode_atts(
			array(
				'search' => 'yes',
				'title'  => '',
			),
			$atts,
			'thaven_help'
		);
		return Thaven_Help::faq_html( 'yes' === $a['search'], $a['title'] );
	}

	/**
	 * WhatsApp button.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function whatsapp( $atts = array() ) {
		$a = shortcode_atts(
			array(
				'text'    => __( 'Chat on WhatsApp', 'thaven-core' ),
				'message' => __( 'I have a question.', 'thaven-core' ),
			),
			$atts,
			'thaven_whatsapp'
		);
		return Thaven_WhatsApp::button( Thaven_WhatsApp::greeting() . $a['message'], $a['text'] );
	}

	/**
	 * Shop filter panel.
	 *
	 * @return string
	 */
	public static function shop_filters() {
		return Thaven_Catalog::filter_panel();
	}

	/**
	 * Search box with live suggestions.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function search( $atts = array() ) {
		$a = shortcode_atts(
			array(
				'placeholder' => __( 'Search by laptop model, part # or keyword...', 'thaven-core' ),
			),
			$atts,
			'thaven_search'
		);
		$q  = get_search_query();
		$id = 'th-s-' . wp_unique_id();
		return '<form class="th-search" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '" data-th-search><label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html__( 'Search products', 'thaven-core' ) . '</label><input type="search" id="' . esc_attr( $id ) . '" name="s" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr( $a['placeholder'] ) . '" autocomplete="off"><input type="hidden" name="post_type" value="product"><button type="submit" aria-label="' . esc_attr__( 'Search', 'thaven-core' ) . '">' . thaven_icon( 'search', 20 ) . '</button><div class="th-suggest" data-th-suggest hidden></div></form>';
	}
}
