<?php
/**
 * The "THAVEN" tab in the WooCommerce product editor: condition grade, specifications,
 * compatible models and extended-warranty eligibility.
 *
 * Meta: _th_condition (slug), _th_model (model name), _th_specs (array), _th_fits (array), _th_warranty (yes|no),
 * _th_search (flat text used by model/part-number search).
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product data.
 */
class Thaven_Product_Data {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'refresh_index' ) );
		add_action( 'woocommerce_new_product', array( __CLASS__, 'refresh_index' ) );
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tab( $tabs ) {
		$tabs['thaven'] = array(
			'label'    => __( 'THAVEN', 'thaven-core' ),
			'target'   => 'thaven_product_data',
			'class'    => array(),
			'priority' => 65,
		);
		return $tabs;
	}

	/**
	 * Tab panel.
	 */
	public static function panel() {
		global $post;
		$id    = $post ? (int) $post->ID : 0;
		$conds = array( '' => __( '— Not set —', 'thaven-core' ) );
		foreach ( thaven_conditions() as $k => $c ) {
			$conds[ $k ] = $c['label'];
		}
		echo '<div id="thaven_product_data" class="panel woocommerce_options_panel hidden">';
		echo '<div class="options_group">';
		woocommerce_wp_select(
			array(
				'id'          => '_th_condition',
				'label'       => __( 'Condition grade', 'thaven-core' ),
				'options'     => $conds,
				'value'       => get_post_meta( $id, '_th_condition', true ),
				'desc_tip'    => true,
				'description' => __( 'Shown as a badge on cards and explained on the product page. Also used by the Condition filter.', 'thaven-core' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => '_th_model',
				'label'       => __( 'Model', 'thaven-core' ),
				'placeholder' => 'Latitude 5490',
				'value'       => get_post_meta( $id, '_th_model', true ),
				'desc_tip'    => true,
				'description' => __( 'For laptops and devices: the model name. The product page then lists spare parts whose "Compatible with" includes this model.', 'thaven-core' ),
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'          => '_th_warranty',
				'label'       => __( 'Offer extended warranty', 'thaven-core' ),
				'description' => __( 'Show +6 and +12 month warranty options (prices set in THAVEN › Settings).', 'thaven-core' ),
				'value'       => get_post_meta( $id, '_th_warranty', true ),
			)
		);
		echo '</div><div class="options_group">';
		woocommerce_wp_textarea_input(
			array(
				'id'          => '_th_specs_text',
				'label'       => __( 'Specifications', 'thaven-core' ),
				'placeholder' => "Processor: Intel Core i7-8665U (8th gen)\nRAM: 16GB DDR4\nStorage: 512GB NVMe SSD",
				'value'       => thaven_specs_to_text( thaven_product_specs( $id ) ),
				'rows'        => 7,
				'style'       => 'height:150px',
				'desc_tip'    => true,
				'description' => __( 'One per line as "Label: value". Shown in the Specifications tab and on the Compare page.', 'thaven-core' ),
			)
		);
		woocommerce_wp_textarea_input(
			array(
				'id'          => '_th_fits_text',
				'label'       => __( 'Compatible with', 'thaven-core' ),
				'placeholder' => "Latitude 5480\nLatitude 5490",
				'value'       => implode( "\n", thaven_product_fits( $id ) ),
				'rows'        => 5,
				'style'       => 'height:110px',
				'desc_tip'    => true,
				'description' => __( 'For spare parts and accessories: one model per line. Searching a model (e.g. "5490") finds parts that fit it.', 'thaven-core' ),
			)
		);
		echo '</div>';
		echo '<p class="th-admin-note">' . wp_kses_post( sprintf( /* translators: %s: Help Center link */ __( 'How these fields are used: <a href="%s">Help › Product details</a>.', 'thaven-core' ), esc_url( Thaven_Help::url( 'products' ) ) ) ) . '</p>';
		echo '</div>';
	}

	/**
	 * Save.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function save( $product ) {
		// WooCommerce verified the nonce before firing woocommerce_admin_process_product_object.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$cond = isset( $_POST['_th_condition'] ) ? sanitize_key( wp_unslash( $_POST['_th_condition'] ) ) : '';
		$specs = isset( $_POST['_th_specs_text'] ) ? thaven_parse_specs( sanitize_textarea_field( wp_unslash( $_POST['_th_specs_text'] ) ) ) : array();
		$fits  = isset( $_POST['_th_fits_text'] ) ? thaven_parse_lines( sanitize_textarea_field( wp_unslash( $_POST['_th_fits_text'] ) ) ) : array();
		$warr  = isset( $_POST['_th_warranty'] ) ? 'yes' : 'no';
		$model = isset( $_POST['_th_model'] ) ? sanitize_text_field( wp_unslash( $_POST['_th_model'] ) ) : '';
		// phpcs:enable
		self::set( $product, $cond, $specs, $fits, $warr, $model );
	}

	/**
	 * Set all THAVEN data on a product (used by the editor, the demo importer and the REST API).
	 *
	 * @param WC_Product $product Product.
	 * @param string     $cond    Condition slug.
	 * @param array      $specs   Specs.
	 * @param array      $fits    Compatible models.
	 * @param string     $warr    yes|no.
	 * @param string     $model   Model name.
	 */
	public static function set( $product, $cond, $specs, $fits, $warr, $model = '' ) {
		$product->update_meta_data( '_th_model', $model );
		$product->update_meta_data( '_th_condition', isset( thaven_conditions()[ $cond ] ) ? $cond : '' );
		$product->update_meta_data( '_th_specs', $specs );
		$product->update_meta_data( '_th_fits', $fits );
		$product->update_meta_data( '_th_warranty', 'yes' === $warr ? 'yes' : 'no' );
		$product->update_meta_data( '_th_search', self::search_text( $product, $specs, $fits ) );
	}

	/**
	 * Flat text the search looks in: SKU, compatible models and spec values.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $specs   Specs.
	 * @param array      $fits    Fits.
	 * @return string
	 */
	public static function search_text( $product, $specs, $fits ) {
		$parts = array_merge( array( $product->get_sku() ), $fits, array_values( (array) $specs ) );
		return strtolower( implode( ' | ', array_filter( $parts ) ) );
	}

	/**
	 * Keep _th_search and the Condition attribute in step after any save (REST, imports, quick edit).
	 *
	 * @param int $product_id Product ID.
	 */
	public static function refresh_index( $product_id ) {
		static $busy = array();
		if ( isset( $busy[ $product_id ] ) ) {
			return;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}
		$busy[ $product_id ] = true;
		$text                = self::search_text( $product, thaven_product_specs( $product_id ), thaven_product_fits( $product_id ) );
		if ( get_post_meta( $product_id, '_th_search', true ) !== $text ) {
			update_post_meta( $product_id, '_th_search', $text );
		}
		self::sync_condition_term( $product_id );
		unset( $busy[ $product_id ] );
	}

	/**
	 * Mirror the condition grade into the "Condition" product attribute (pa_condition) when it exists,
	 * so WooCommerce's attribute filters work with it.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function sync_condition_term( $product_id ) {
		if ( ! taxonomy_exists( 'pa_condition' ) ) {
			return;
		}
		$slug  = thaven_product_condition( $product_id );
		$terms = array();
		if ( $slug ) {
			$c    = thaven_conditions()[ $slug ];
			$term = get_term_by( 'slug', $slug, 'pa_condition' );
			if ( ! $term ) {
				$made = wp_insert_term( $c['label'], 'pa_condition', array( 'slug' => $slug ) );
				$term = is_wp_error( $made ) ? null : get_term( $made['term_id'], 'pa_condition' );
			}
			if ( $term ) {
				$terms[] = (int) $term->term_id;
			}
		}
		wp_set_object_terms( $product_id, $terms, 'pa_condition' );
	}
}
