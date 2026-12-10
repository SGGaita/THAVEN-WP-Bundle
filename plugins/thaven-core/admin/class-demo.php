<?php
/**
 * THAVEN › Demo content: import or remove the TechHaven sample store.
 *
 * Everything the importer creates is marked with the _th_demo meta (terms: thaven_demo term meta),
 * so removal only touches demo content.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Demo importer.
 */
class Thaven_Demo {

	const HOME_GRID = 'spare-parts,chargers,batteries,screens,keyboards,memory,storage,accessories';
	const HOME_TABS = 'screens,keyboards,memory,storage,cooling';
	const HOME_ROWS = 'chargers,batteries';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_post_thaven_demo', array( __CLASS__, 'handle' ) );
	}

	/**
	 * Category tree: slug => [name, parent slug].
	 *
	 * @return array
	 */
	public static function categories() {
		return array(
			'laptops'             => array( __( 'Laptops', 'thaven-core' ), '' ),
			'ex-uk-laptops'       => array( __( 'Ex-UK Laptops', 'thaven-core' ), 'laptops' ),
			'new-laptops'         => array( __( 'Brand New Laptops', 'thaven-core' ), 'laptops' ),
			'spare-parts'         => array( __( 'Spare Parts', 'thaven-core' ), '' ),
			'batteries'           => array( __( 'Batteries', 'thaven-core' ), 'spare-parts' ),
			'screens'             => array( __( 'Screens', 'thaven-core' ), 'spare-parts' ),
			'keyboards'           => array( __( 'Keyboards', 'thaven-core' ), 'spare-parts' ),
			'storage'             => array( __( 'Storage (SSD)', 'thaven-core' ), 'spare-parts' ),
			'memory'              => array( __( 'Memory (RAM)', 'thaven-core' ), 'spare-parts' ),
			'cooling'             => array( __( 'Cooling Fans', 'thaven-core' ), 'spare-parts' ),
			'accessories'         => array( __( 'Accessories', 'thaven-core' ), '' ),
			'chargers'            => array( __( 'Chargers', 'thaven-core' ), 'accessories' ),
			'docks-hubs'          => array( __( 'Docks & Hubs', 'thaven-core' ), 'accessories' ),
			'bags'                => array( __( 'Bags & Sleeves', 'thaven-core' ), 'accessories' ),
			'audio'               => array( __( 'Headsets & Audio', 'thaven-core' ), 'accessories' ),
			'mice'                => array( __( 'Mice & Keyboards', 'thaven-core' ), 'accessories' ),
			'cooling-accessories' => array( __( 'Cooling Pads', 'thaven-core' ), 'accessories' ),
		);
	}

	/**
	 * Attributes used by filters: slug => label.
	 *
	 * @return array
	 */
	public static function attributes() {
		return array(
			'brand'     => __( 'Brand', 'thaven-core' ),
			'processor' => __( 'Processor', 'thaven-core' ),
			'ram'       => __( 'RAM', 'thaven-core' ),
			'storage'   => __( 'Storage', 'thaven-core' ),
		);
	}

	/**
	 * Admin page.
	 */
	public static function page() {
		$ids = thaven_wc_active() ? thaven_demo_product_ids() : array();
		$msg = get_transient( 'thaven_demo_msg' );
		delete_transient( 'thaven_demo_msg' );
		?>
		<div class="wrap th-admin">
			<h1><?php esc_html_e( 'Demo content', 'thaven-core' ); ?></h1>
			<?php if ( $msg ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
			<?php endif; ?>
			<div class="th-demo-grid">
				<div class="th-card th-demo-card">
					<div class="th-demo-card__img"><img src="<?php echo esc_url( THAVEN_CORE_URL . 'assets/img/hero.svg' ); ?>" alt="" width="420" height="200"></div>
					<h2><?php esc_html_e( 'TechHaven: laptops, parts & repairs', 'thaven-core' ); ?></h2>
					<p><?php esc_html_e( '57 products (26 laptops, 20 spare parts, 11 accessories) with pictures, specifications, condition grades and compatible models; categories and filters; Home, Repair Services, Deals, Compare, Wishlist and Help & FAQ pages; menus; three sample repair jobs.', 'thaven-core' ); ?></p>
					<?php if ( defined( 'ELEMENTOR_VERSION' ) ) : ?>
						<p class="th-ok"><?php esc_html_e( 'Elementor is active: the Home page will be built with THAVEN Elementor widgets.', 'thaven-core' ); ?></p>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'Demo prices are in Kenyan shillings. If your shop currency is still the WooCommerce default, it is switched to KES.', 'thaven-core' ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'thaven_demo' ); ?>
						<input type="hidden" name="action" value="thaven_demo">
						<?php if ( $ids ) : ?>
							<p class="th-ok">
								<?php
								/* translators: %d: number of products */
								echo esc_html( sprintf( __( 'Imported: %d demo products.', 'thaven-core' ), count( $ids ) ) );
								?>
							</p>
							<button class="button" name="do" value="import"><?php esc_html_e( 'Re-import (fills in anything missing)', 'thaven-core' ); ?></button>
							<button class="button" name="do" value="home" data-th-confirm="<?php esc_attr_e( 'Replace the demo Home page layout with the latest one? Changes you made to that page are lost.', 'thaven-core' ); ?>"><?php esc_html_e( 'Update demo Home page', 'thaven-core' ); ?></button>
							<button class="button button-link-delete" name="do" value="remove" data-th-confirm="<?php esc_attr_e( 'Remove all demo products, demo pages and demo repair jobs?', 'thaven-core' ); ?>"><?php esc_html_e( 'Remove demo content', 'thaven-core' ); ?></button>
						<?php else : ?>
							<button class="button button-primary button-hero" name="do" value="import"><?php esc_html_e( 'Import demo content', 'thaven-core' ); ?></button>
						<?php endif; ?>
					</form>
				</div>
				<div class="th-card">
					<h2><?php esc_html_e( 'What removal does', 'thaven-core' ); ?></h2>
					<p><?php esc_html_e( 'Deletes only the demo products (and their pictures), demo pages, demo menus and demo repair jobs. Your own products, orders, customers and pages are never touched. Empty demo categories are removed too.', 'thaven-core' ); ?></p>
					<p><a href="<?php echo esc_url( Thaven_Help::url( 'demo' ) ); ?>"><?php esc_html_e( 'Help: demo content', 'thaven-core' ); ?></a></p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Handle import/remove.
	 */
	public static function handle() {
		check_admin_referer( 'thaven_demo' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'thaven-core' ) );
		}
		$do = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		if ( 'home' === $do ) {
			set_transient( 'thaven_demo_msg', self::refresh_home() ? __( 'Home page updated to the latest demo layout.', 'thaven-core' ) : __( 'The Home page is not a demo page, so it was left alone.', 'thaven-core' ), 60 );
		} elseif ( 'remove' === $do ) {
			$n = self::remove();
			/* translators: %d: items removed */
			set_transient( 'thaven_demo_msg', sprintf( __( 'Demo content removed (%d items).', 'thaven-core' ), $n ), 60 );
		} else {
			$res = self::import();
			set_transient( 'thaven_demo_msg', is_wp_error( $res ) ? $res->get_error_message() : sprintf( /* translators: %d: products */ __( 'Demo imported: %d products, pages and menus. Visit your store to see it.', 'thaven-core' ), (int) $res ), 60 );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=thaven-demo' ) );
		exit;
	}

	/**
	 * Import everything.
	 *
	 * @return int|WP_Error Number of demo products.
	 */
	public static function import() {
		if ( ! thaven_wc_active() ) {
			return new WP_Error( 'thaven_no_wc', __( 'WooCommerce is not active.', 'thaven-core' ) );
		}
		$file = THAVEN_CORE_DIR . 'demo/products.json';
		$data = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'thaven_demo_missing', __( 'The demo data file is missing.', 'thaven-core' ) );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- image import can take a while.
		}
		wp_defer_term_counting( true );
		self::currency();
		update_option( 'woocommerce_thumbnail_cropping', 'uncropped' );
		$attrs = self::ensure_attributes();
		$cats  = self::ensure_categories();
		$count = 0;
		foreach ( $data as $row ) {
			if ( self::product( $row, $cats, $attrs ) ) {
				++$count;
			}
		}
		wp_defer_term_counting( false );
		self::galleries( $data );
		self::hero();
		self::category_thumbs();
		$pages = self::pages();
		self::menus( $pages );
		self::clear_footer_widgets();
		self::repairs();
		Thaven_Repairs::deposit_product();
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients();
		}
		update_option( 'thaven_demo_imported', time() );
		flush_rewrite_rules();
		return $count;
	}

	/**
	 * Switch a default-USD store to KES for the demo prices.
	 */
	private static function currency() {
		if ( 'USD' === get_option( 'woocommerce_currency', 'USD' ) && ! wc_get_orders(
			array(
				'limit'  => 1,
				'return' => 'ids',
			)
		) ) {
			update_option( 'woocommerce_currency', 'KES' );
			update_option( 'woocommerce_price_num_decimals', 0 );
		}
	}

	/**
	 * Create the filter attributes and register their taxonomies for this request.
	 *
	 * @return array slug => attribute ID
	 */
	public static function ensure_attributes() {
		$out = array();
		foreach ( self::attributes() as $slug => $label ) {
			$id = wc_attribute_taxonomy_id_by_name( $slug );
			if ( ! $id ) {
				$id = wc_create_attribute(
					array(
						'name'         => $label,
						'slug'         => $slug,
						'type'         => 'select',
						'order_by'     => 'menu_order',
						'has_archives' => false,
					)
				);
				if ( is_wp_error( $id ) ) {
					continue;
				}
			}
			$tax = wc_attribute_taxonomy_name( $slug );
			if ( ! taxonomy_exists( $tax ) ) {
				register_taxonomy(
					$tax,
					array( 'product' ),
					array(
						'hierarchical' => false,
						'show_ui'      => false,
						'query_var'    => true,
						'rewrite'      => false,
					)
				);
			}
			$out[ $slug ] = (int) $id;
		}
		delete_transient( 'wc_attribute_taxonomies' );
		return $out;
	}

	/**
	 * Create categories.
	 *
	 * @return array slug => term ID
	 */
	public static function ensure_categories() {
		$out = array();
		foreach ( self::categories() as $slug => $c ) {
			$t = get_term_by( 'slug', $slug, 'product_cat' );
			if ( ! $t ) {
				$made = wp_insert_term(
					$c[0],
					'product_cat',
					array(
						'slug'   => $slug,
						'parent' => $c[1] && isset( $out[ $c[1] ] ) ? $out[ $c[1] ] : 0,
					)
				);
				if ( is_wp_error( $made ) ) {
					continue;
				}
				$out[ $slug ] = (int) $made['term_id'];
				update_term_meta( $out[ $slug ], 'thaven_demo', 1 );
			} else {
				$out[ $slug ] = (int) $t->term_id;
			}
		}
		return $out;
	}

	/**
	 * Term ID for an attribute value, created if needed.
	 *
	 * @param string $slug  Attribute slug.
	 * @param string $value Value.
	 * @return int
	 */
	private static function attr_term( $slug, $value ) {
		$tax = wc_attribute_taxonomy_name( $slug );
		$t   = get_term_by( 'name', $value, $tax );
		if ( $t ) {
			return (int) $t->term_id;
		}
		$made = wp_insert_term( $value, $tax );
		return is_wp_error( $made ) ? 0 : (int) $made['term_id'];
	}

	/**
	 * Create one product (skipped if its SKU already exists).
	 *
	 * @param array $row   Row.
	 * @param array $cats  Category IDs.
	 * @param array $attrs Attribute IDs.
	 * @return int Product ID (0 when skipped).
	 */
	private static function product( $row, $cats, $attrs ) {
		$existing = wc_get_product_id_by_sku( $row['sku'] );
		if ( $existing ) {
			return get_post_meta( $existing, '_th_demo', true ) ? (int) $existing : 0;
		}
		$p = new WC_Product_Simple();
		$p->set_name( $row['name'] );
		$p->set_status( 'publish' );
		$p->set_sku( $row['sku'] );
		$p->set_regular_price( (string) $row['regular'] );
		if ( ! empty( $row['sale'] ) ) {
			$p->set_sale_price( (string) $row['sale'] );
		}
		$p->set_manage_stock( true );
		$p->set_stock_quantity( (int) $row['stock'] );
		$p->set_stock_status( (int) $row['stock'] > 0 ? 'instock' : 'outofstock' );
		$p->set_featured( ! empty( $row['featured'] ) );
		$p->set_description( '<p>' . esc_html( $row['description'] ) . '</p>' );
		$p->set_short_description( esc_html( strtok( $row['description'], '.' ) . '.' ) );
		$ids = array();
		foreach ( (array) $row['cats'] as $slug ) {
			if ( isset( $cats[ $slug ] ) ) {
				$ids[] = $cats[ $slug ];
				$c     = self::categories()[ $slug ];
				if ( $c[1] && isset( $cats[ $c[1] ] ) ) {
					$ids[] = $cats[ $c[1] ];
				}
			}
		}
		$p->set_category_ids( array_values( array_unique( $ids ) ) );
		$list = array();
		$pos  = 0;
		foreach ( array(
			'brand'     => $row['brand'],
			'processor' => $row['cpu'],
			'ram'       => $row['ram'],
			'storage'   => $row['storage'],
		) as $slug => $value ) {
			if ( '' === (string) $value || empty( $attrs[ $slug ] ) ) {
				continue;
			}
			$term = self::attr_term( $slug, $value );
			if ( ! $term ) {
				continue;
			}
			$a = new WC_Product_Attribute();
			$a->set_id( $attrs[ $slug ] );
			$a->set_name( wc_attribute_taxonomy_name( $slug ) );
			$a->set_options( array( $term ) );
			$a->set_position( $pos++ );
			$a->set_visible( true );
			$a->set_variation( false );
			$list[] = $a;
		}
		$p->set_attributes( $list );
		Thaven_Product_Data::set( $p, $row['cond'], (array) $row['specs'], (array) $row['fits'], $row['warranty'] ? 'yes' : 'no', (string) $row['model'] );
		$p->update_meta_data( '_th_demo', '1' );
		$id = $p->save();
		if ( ! $id ) {
			return 0;
		}
		update_post_meta( $id, 'total_sales', (int) $row['sold'] );
		$img = self::image( THAVEN_CORE_DIR . 'demo/images/' . basename( $row['image'] ), $id, $row['name'] );
		if ( $img ) {
			set_post_thumbnail( $id, $img );
		}
		Thaven_Product_Data::refresh_index( $id );
		return (int) $id;
	}

	/**
	 * Add the extra pictures (product gallery) to demo products that have none yet.
	 * Shared pictures are imported once and reused.
	 *
	 * @param array $data Rows from products.json.
	 * @return int Products updated.
	 */
	public static function galleries( $data ) {
		$cache = (array) get_option( 'thaven_demo_gallery_images', array() );
		$n     = 0;
		foreach ( $data as $row ) {
			if ( empty( $row['gallery'] ) ) {
				continue;
			}
			$id = wc_get_product_id_by_sku( $row['sku'] );
			if ( ! $id || ! get_post_meta( $id, '_th_demo', true ) ) {
				continue;
			}
			$product = wc_get_product( $id );
			if ( ! $product || $product->get_gallery_image_ids() ) {
				continue;
			}
			$ids = array();
			foreach ( (array) $row['gallery'] as $file ) {
				$file = basename( $file );
				if ( empty( $cache[ $file ] ) || ! get_post( (int) $cache[ $file ] ) ) {
					$cache[ $file ] = self::image( THAVEN_CORE_DIR . 'demo/images/' . $file, 0, $row['name'] );
				}
				if ( $cache[ $file ] ) {
					$ids[] = (int) $cache[ $file ];
				}
			}
			if ( $ids ) {
				$product->set_gallery_image_ids( $ids );
				$product->save();
				++$n;
			}
		}
		update_option( 'thaven_demo_gallery_images', $cache, false );
		return $n;
	}

	/**
	 * Three demo hero slides (only when no slides were saved yet, unless forced).
	 *
	 * @param bool $force Replace saved slides.
	 * @return bool Seeded.
	 */
	public static function hero( $force = false ) {
		if ( ! $force && is_array( get_option( Thaven_Hero::OPTION, null ) ) ) {
			return false;
		}
		$cache = (array) get_option( 'thaven_demo_gallery_images', array() );
		foreach ( array( 'hero-repair-bg.jpg', 'hero-chargers.png' ) as $file ) {
			if ( empty( $cache[ $file ] ) || ! get_post( (int) $cache[ $file ] ) ) {
				$cache[ $file ] = self::image( THAVEN_CORE_DIR . 'demo/images/' . $file, 0, '' );
			}
		}
		update_option( 'thaven_demo_gallery_images', $cache, false );
		$repairs = get_page_by_path( 'repair-services' );
		$slide   = Thaven_Hero::blank_slide();
		$slides  = array(
			array_merge(
				$slide,
				array(
					'label'     => __( 'Ex-UK & brand new · 6-month warranty', 'thaven-core' ),
					'title'     => __( 'Quality Laptops, Genuine Spare Parts & Fast Repairs in Nairobi', 'thaven-core' ),
					'text'      => __( 'Every laptop is tested by our technicians before it reaches you. Pay with M-Pesa or card; same-day delivery in Nairobi.', 'thaven-core' ),
					'btn1_text' => __( 'Shop Laptops', 'thaven-core' ),
					'btn1_url'  => '{cat:laptops}',
					'btn2_text' => __( 'Find a Spare Part', 'thaven-core' ),
					'btn2_url'  => '{cat:spare-parts}',
					'wa_text'   => __( 'WhatsApp a Technician', 'thaven-core' ),
				)
			),
			array_merge(
				$slide,
				array(
					'layout'    => 'background',
					'label'     => __( 'Repairs', 'thaven-core' ),
					'title'     => __( 'Cracked screen or tired battery? Fixed today.', 'thaven-core' ),
					'text'      => __( 'Screens, batteries, keyboards and fans replaced with genuine parts. You get a quote before any work starts.', 'thaven-core' ),
					'offer'     => __( '6-month warranty on every repair', 'thaven-core' ),
					'btn1_text' => __( 'Book a repair', 'thaven-core' ),
					'btn1_url'  => $repairs ? (string) get_permalink( $repairs ) : '',
					'wa_text'   => __( 'Ask a technician', 'thaven-core' ),
					'image'     => (int) $cache['hero-repair-bg.jpg'],
					'bg'        => '#0f3a40',
				)
			),
			array_merge(
				$slide,
				array(
					'label'     => __( 'Chargers, batteries & RAM', 'thaven-core' ),
					'title'     => __( 'Genuine chargers & batteries for every brand', 'thaven-core' ),
					'text'      => __( 'Original and high-grade replacements for HP, Dell, Lenovo and Apple, checked for the right fit before we send them.', 'thaven-core' ),
					'offer'     => __( 'From KSh 2,500', 'thaven-core' ),
					'btn1_text' => __( 'Shop chargers', 'thaven-core' ),
					'btn1_url'  => '{cat:chargers}',
					'btn2_text' => __( 'Shop batteries', 'thaven-core' ),
					'btn2_url'  => '{cat:batteries}',
					'image'     => (int) $cache['hero-chargers.png'],
					'bg'        => '#24324a',
				)
			),
		);
		update_option(
			Thaven_Hero::OPTION,
			Thaven_Hero::sanitize(
				array(
					'height'    => 'medium',
					'height_px' => 480,
					'autoplay'  => 1,
					'interval'  => 6,
					'slides'    => $slides,
				)
			),
			false
		);
		update_option( 'thaven_demo_hero', 1, false ); // Cleared when someone saves the Hero slides screen.
		return true;
	}

	/**
	 * Pictures for the top-level demo categories (sub-categories use their best seller's picture).
	 */
	public static function category_thumbs() {
		$map = array(
			'spare-parts' => 'B140HAN04.0',
			'accessories' => 'UG-HUB7',
		);
		foreach ( $map as $slug => $sku ) {
			$t  = get_term_by( 'slug', $slug, 'product_cat' );
			$id = wc_get_product_id_by_sku( $sku );
			if ( $t && $id && ! get_term_meta( $t->term_id, 'thumbnail_id', true ) && get_post_thumbnail_id( $id ) ) {
				update_term_meta( $t->term_id, 'thumbnail_id', (int) get_post_thumbnail_id( $id ) );
			}
		}
	}

	/**
	 * Bring an existing demo Home page up to the latest layout (and add demo slides if none are saved).
	 *
	 * @return bool Updated.
	 */
	public static function refresh_home() {
		$home = get_page_by_path( 'home' );
		if ( ! $home || ! get_post_meta( $home->ID, '_th_demo', true ) ) {
			return false;
		}
		self::hero();
		self::category_thumbs();
		wp_update_post(
			array(
				'ID'           => $home->ID,
				'post_content' => self::home_shortcodes(),
			)
		);
		if ( defined( 'ELEMENTOR_VERSION' ) && get_post_meta( $home->ID, '_elementor_data', true ) ) {
			update_post_meta( $home->ID, '_elementor_version', ELEMENTOR_VERSION );
			update_post_meta( $home->ID, '_elementor_data', wp_slash( wp_json_encode( self::home_elementor() ) ) );
			delete_post_meta( $home->ID, '_elementor_css' );
			delete_post_meta( $home->ID, '_elementor_element_cache' );
			delete_post_meta( $home->ID, '_elementor_page_assets' );
		}
		return true;
	}

	/**
	 * Copy a bundled image into the media library.
	 *
	 * @param string $path    File.
	 * @param int    $post_id Parent.
	 * @param string $title   Alt text.
	 * @return int Attachment ID.
	 */
	private static function image( $path, $post_id, $title ) {
		if ( ! file_exists( $path ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tmp = wp_tempnam( basename( $path ) );
		if ( ! $tmp || ! copy( $path, $tmp ) ) {
			return 0;
		}
		$file = array(
			'name'     => 'thaven-' . basename( $path ),
			'tmp_name' => $tmp,
		);
		$id   = media_handle_sideload( $file, $post_id, $title );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			return 0;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $title );
		update_post_meta( $id, '_th_demo', '1' );
		return (int) $id;
	}

	/**
	 * Home page content made of shortcodes.
	 *
	 * @return string
	 */
	public static function home_shortcodes() {
		$blocks = array(
			'[thaven_hero]',
			'[thaven_category_tiles categories="ex-uk-laptops,new-laptops,batteries,screens,keyboards"]',
			'[thaven_filter_bar category="laptops"]',
			'[thaven_products type="featured" limit="4" columns="4" title="' . esc_attr__( 'Featured Deals', 'thaven-core' ) . '" link_text="' . esc_attr__( 'See all deals', 'thaven-core' ) . '"]',
			'[thaven_category_grid categories="' . self::HOME_GRID . '" columns="4" title="' . esc_attr__( 'Shop by category', 'thaven-core' ) . '"]',
			'[thaven_product_tabs categories="' . self::HOME_TABS . '" limit="4" columns="4" title="' . esc_attr__( 'Spare parts', 'thaven-core' ) . '"]',
			'[thaven_category_rows categories="' . self::HOME_ROWS . '" limit="4" columns="4"]',
			'[thaven_brands title="' . esc_attr__( 'Shop by brand', 'thaven-core' ) . '"]',
			'[thaven_repair_cta]',
			'[thaven_products type="recent" category="laptops" limit="8" columns="4" title="' . esc_attr__( 'New arrivals', 'thaven-core' ) . '" link_text="' . esc_attr__( 'All laptops', 'thaven-core' ) . '"]',
		);
		$out    = '';
		foreach ( $blocks as $b ) {
			$out .= "<!-- wp:shortcode -->\n" . $b . "\n<!-- /wp:shortcode -->\n\n";
		}
		return $out;
	}

	/**
	 * Elementor data for the Home page (same sections as widgets).
	 *
	 * @return array
	 */
	public static function home_elementor() {
		$sections = array(
			array( 'thaven-hero', array(), 'full' ),
			array( 'thaven-category-tiles', array( 'categories' => 'ex-uk-laptops,new-laptops,batteries,screens,keyboards' ), 'boxed' ),
			array( 'thaven-filter-bar', array( 'category' => 'laptops' ), 'boxed' ),
			array(
				'thaven-products',
				array(
					'type'      => 'featured',
					'limit'     => 4,
					'title'     => __( 'Featured Deals', 'thaven-core' ),
					'link_text' => __( 'See all deals', 'thaven-core' ),
				),
				'boxed',
			),
			array(
				'thaven-category-grid',
				array(
					'categories' => self::HOME_GRID,
					'title'      => __( 'Shop by category', 'thaven-core' ),
				),
				'boxed',
			),
			array(
				'thaven-product-tabs',
				array(
					'categories' => self::HOME_TABS,
					'limit'      => 4,
					'title'      => __( 'Spare parts', 'thaven-core' ),
				),
				'boxed',
			),
			array( 'thaven-category-rows', array( 'categories' => self::HOME_ROWS ), 'boxed' ),
			array( 'thaven-brands', array( 'title' => __( 'Shop by brand', 'thaven-core' ) ), 'boxed' ),
			array( 'thaven-repair-cta', array(), 'boxed' ),
			array(
				'thaven-products',
				array(
					'type'      => 'recent',
					'category'  => 'laptops',
					'limit'     => 8,
					'title'     => __( 'New arrivals', 'thaven-core' ),
					'link_text' => __( 'All laptops', 'thaven-core' ),
				),
				'boxed',
			),
		);
		$out      = array();
		foreach ( $sections as $s ) {
			$out[] = array(
				'id'       => substr( md5( wp_generate_uuid4() ), 0, 7 ),
				'elType'   => 'container',
				'isInner'  => false,
				'settings' => 'full' === $s[2] ? array(
					'content_width' => 'full',
					'padding'       => array(
						'unit'     => 'px',
						'top'      => '0',
						'right'    => '0',
						'bottom'   => '0',
						'left'     => '0',
						'isLinked' => true,
					),
				) : array( 'content_width' => 'boxed' ),
				'elements' => array(
					array(
						'id'         => substr( md5( wp_generate_uuid4() ), 0, 7 ),
						'elType'     => 'widget',
						'widgetType' => $s[0],
						'settings'   => $s[1],
						'elements'   => array(),
					),
				),
			);
		}
		return $out;
	}

	/**
	 * Create (or find) a page.
	 *
	 * @param string $slug    Slug.
	 * @param string $title   Title.
	 * @param string $content Content.
	 * @return int
	 */
	private static function page_once( $slug, $title, $content ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			return (int) $existing->ID;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $title,
				'post_content' => $content,
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_th_demo', '1' );
		}
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	/**
	 * Pages.
	 *
	 * @return array key => page ID
	 */
	public static function pages() {
		$sc    = function ( $s ) {
			return "<!-- wp:shortcode -->\n" . $s . "\n<!-- /wp:shortcode -->";
		};
		$pages = array(
			'home'     => self::page_once( 'home', __( 'Home', 'thaven-core' ), self::home_shortcodes() ),
			'repairs'  => self::page_once( 'repair-services', __( 'Repair Services', 'thaven-core' ), "<!-- wp:paragraph -->\n<p>" . esc_html__( 'Genuine parts, a 6-month warranty on repairs, and updates by email and in your account. Book below and pay a small diagnosis deposit; we send a quote before any work starts.', 'thaven-core' ) . "</p>\n<!-- /wp:paragraph -->\n\n" . $sc( '[thaven_repair_form]' ) ),
			'deals'    => self::page_once( 'deals', __( 'Deals', 'thaven-core' ), $sc( '[thaven_products type="sale" limit="24" columns="4"]' ) ),
			'compare'  => self::page_once( 'compare', __( 'Compare', 'thaven-core' ), $sc( '[thaven_compare]' ) ),
			'wishlist' => self::page_once( 'wishlist', __( 'Wishlist', 'thaven-core' ), $sc( '[thaven_wishlist]' ) ),
			'help'     => self::page_once( 'help', __( 'Help & FAQ', 'thaven-core' ), $sc( '[thaven_help]' ) ),
		);
		if ( $pages['home'] ) {
			update_post_meta( $pages['home'], '_wp_page_template', 'page-templates/full-width.php' );
			if ( defined( 'ELEMENTOR_VERSION' ) && ! get_post_meta( $pages['home'], '_elementor_data', true ) ) {
				update_post_meta( $pages['home'], '_elementor_edit_mode', 'builder' );
				update_post_meta( $pages['home'], '_elementor_template_type', 'wp-page' );
				update_post_meta( $pages['home'], '_elementor_version', ELEMENTOR_VERSION );
				update_post_meta( $pages['home'], '_elementor_data', wp_slash( wp_json_encode( self::home_elementor() ) ) );
			}
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $pages['home'] );
		}
		Thaven_Settings::update(
			array(
				'repairs_page'  => $pages['repairs'],
				'compare_page'  => $pages['compare'],
				'wishlist_page' => $pages['wishlist'],
				'help_page'     => $pages['help'],
			)
		);
		if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) < 1 && class_exists( 'WC_Install' ) ) {
			WC_Install::create_pages();
		}
		return $pages;
	}

	/**
	 * Menus.
	 *
	 * @param array $pages Pages.
	 */
	public static function menus( $pages ) {
		$made = (array) get_option( 'thaven_demo_menus', array() );
		$defs = array(
			'primary' => array(
				__( 'Main menu', 'thaven-core' ),
				array(
					array( 'cat', 'laptops', __( 'Laptops (New/Ex-UK)', 'thaven-core' ) ),
					array( 'cat', 'spare-parts', __( 'Spare Parts', 'thaven-core' ) ),
					array( 'cat', 'accessories', __( 'Accessories', 'thaven-core' ) ),
					array( 'page', $pages['repairs'], __( 'Repair Services', 'thaven-core' ) ),
					array( 'page', $pages['deals'], __( 'Deals', 'thaven-core' ) ),
				),
			),
			'footer'  => array(
				__( 'Footer menu', 'thaven-core' ),
				array(
					array( 'page', $pages['help'], __( 'Help & FAQ', 'thaven-core' ) ),
					array( 'page', $pages['repairs'], __( 'Book a repair', 'thaven-core' ) ),
					array( 'page', $pages['compare'], __( 'Compare', 'thaven-core' ) ),
					array( 'page', function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'myaccount' ) : 0, __( 'My account', 'thaven-core' ) ),
					array( 'page', function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0, __( 'Shop', 'thaven-core' ) ),
				),
			),
		);
		$locs = (array) get_theme_mod( 'nav_menu_locations', array() );
		foreach ( $defs as $loc => $def ) {
			if ( ! empty( $made[ $loc ] ) && wp_get_nav_menu_object( $made[ $loc ] ) ) {
				$locs[ $loc ] = (int) $made[ $loc ];
				continue;
			}
			$menu_id = wp_create_nav_menu( $def[0] . ' (THAVEN)' );
			if ( is_wp_error( $menu_id ) ) {
				continue;
			}
			foreach ( $def[1] as $i => $item ) {
				$args = array(
					'menu-item-title'    => $item[2],
					'menu-item-status'   => 'publish',
					'menu-item-position' => $i + 1,
				);
				if ( 'cat' === $item[0] ) {
					$t = get_term_by( 'slug', $item[1], 'product_cat' );
					if ( ! $t ) {
						continue;
					}
					$args += array(
						'menu-item-type'      => 'taxonomy',
						'menu-item-object'    => 'product_cat',
						'menu-item-object-id' => $t->term_id,
					);
				} else {
					if ( ! $item[1] || $item[1] < 1 || ! get_post( (int) $item[1] ) || 'publish' !== get_post_status( (int) $item[1] ) ) {
						continue;
					}
					$args += array(
						'menu-item-type'      => 'post_type',
						'menu-item-object'    => 'page',
						'menu-item-object-id' => (int) $item[1],
					);
				}
				wp_update_nav_menu_item( $menu_id, 0, $args );
			}
			$made[ $loc ] = (int) $menu_id;
			$locs[ $loc ] = (int) $menu_id;
		}
		set_theme_mod( 'nav_menu_locations', $locs );
		update_option( 'thaven_demo_menus', $made );
	}

	/**
	 * Move WordPress' default widgets out of the THAVEN footer columns so the designed footer shows.
	 * They go to Inactive widgets (Appearance › Widgets), nothing is deleted.
	 */
	public static function clear_footer_widgets() {
		$sidebars = wp_get_sidebars_widgets();
		$moved    = false;
		foreach ( array( 'footer-1', 'footer-2', 'footer-3' ) as $sb ) {
			if ( ! empty( $sidebars[ $sb ] ) ) {
				$sidebars['wp_inactive_widgets'] = array_merge( isset( $sidebars['wp_inactive_widgets'] ) ? (array) $sidebars['wp_inactive_widgets'] : array(), $sidebars[ $sb ] );
				$sidebars[ $sb ]                 = array();
				$moved                           = true;
			}
		}
		if ( $moved ) {
			wp_set_sidebars_widgets( $sidebars );
		}
	}

	/**
	 * Sample repair jobs.
	 */
	public static function repairs() {
		if ( get_posts(
			array(
				'post_type'   => Thaven_Repairs::CPT,
				'meta_key'    => '_th_demo', // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'      => 'ids',
				'numberposts' => 1,
			)
		) ) {
			return;
		}
		$jobs = array(
			array( 'Peter Kariuki', '0722 118 004', 'HP', 'EliteBook 840 G5', "Won't charge / battery", 'diagnosing', 0 ),
			array( 'Grace Achieng', '0701 554 210', 'Lenovo', 'ThinkPad T470', 'Keyboard or touchpad not working', 'ready', 3900 ),
			array( 'John Kiprop', '0733 902 117', 'Dell', 'Latitude 5490', 'Cracked or broken screen', 'repairing', 7800 ),
		);
		foreach ( $jobs as $j ) {
			$id = Thaven_Repairs::create(
				array(
					'customer' => $j[0],
					'phone'    => $j[1],
					'email'    => '',
					'device'   => __( 'Laptop', 'thaven-core' ),
					'brand'    => $j[2],
					'model'    => $j[3],
					'fault'    => $j[4],
					'detail'   => '',
					'mode'     => __( 'Drop-off', 'thaven-core' ),
					'when'     => wp_date( 'Y-m-d' ),
					'status'   => $j[5],
					'quote'    => $j[6],
					'approved' => $j[6] ? 1 : 0,
					'deposit'  => 'paid',
				)
			);
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_th_demo', '1' );
			}
		}
	}

	/**
	 * Remove demo content.
	 *
	 * @return int Items removed.
	 */
	public static function remove() {
		$n = 0;
		foreach ( thaven_demo_product_ids() as $id ) {
			$thumb = (int) get_post_thumbnail_id( $id );
			if ( $thumb && get_post_meta( $thumb, '_th_demo', true ) ) {
				wp_delete_attachment( $thumb, true );
			}
			wp_delete_post( $id, true );
			++$n;
		}
		$demo_hero = (bool) get_option( 'thaven_demo_hero' );
		foreach ( (array) get_option( 'thaven_demo_gallery_images', array() ) as $file => $att ) {
			// Hero pictures stay when the store owner has edited the slides (they may still use them).
			if ( ! $demo_hero && 0 === strpos( (string) $file, 'hero-' ) ) {
				continue;
			}
			if ( $att && get_post_meta( (int) $att, '_th_demo', true ) ) {
				wp_delete_attachment( (int) $att, true );
			}
		}
		delete_option( 'thaven_demo_gallery_images' );
		if ( $demo_hero ) {
			delete_option( Thaven_Hero::OPTION );
			delete_option( 'thaven_demo_hero' );
		}
		foreach ( array( 'page', Thaven_Repairs::CPT ) as $pt ) {
			$ids = get_posts(
				array(
					'post_type'      => $pt,
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_key'       => '_th_demo', // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			foreach ( $ids as $id ) {
				if ( (int) get_option( 'page_on_front' ) === (int) $id ) {
					update_option( 'show_on_front', 'posts' );
					update_option( 'page_on_front', 0 );
				}
				wp_delete_post( $id, true );
				++$n;
			}
		}
		foreach ( (array) get_option( 'thaven_demo_menus', array() ) as $menu_id ) {
			wp_delete_nav_menu( (int) $menu_id );
		}
		delete_option( 'thaven_demo_menus' );
		foreach ( array_reverse( array_keys( self::categories() ) ) as $slug ) {
			$t = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $t && get_term_meta( $t->term_id, 'thaven_demo', true ) && 0 === (int) $t->count ) {
				wp_delete_term( $t->term_id, 'product_cat' );
			}
		}
		delete_option( 'thaven_demo_imported' );
		return $n;
	}
}
