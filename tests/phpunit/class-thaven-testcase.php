<?php
/**
 * Shared helpers for THAVEN tests.
 *
 * @package THAVEN
 */

/**
 * Base test case.
 */
abstract class Thaven_TestCase extends WP_UnitTestCase {

	/**
	 * Make a simple product with THAVEN data.
	 *
	 * @param array $a name, price, sku, cond, specs, fits, model, warranty, stock.
	 * @return WC_Product_Simple
	 */
	protected function product( $a = array() ) {
		$a = wp_parse_args(
			$a,
			array(
				'name'     => 'Test laptop',
				'price'    => 30000,
				'sku'      => 'SKU-' . wp_generate_password( 6, false ),
				'cond'     => 'ex-uk-a',
				'specs'    => array(
					'Processor' => 'Core i5',
					'RAM'       => '8GB',
					'Storage'   => '256GB SSD',
				),
				'fits'     => array(),
				'model'    => '',
				'warranty' => 'yes',
				'stock'    => 5,
			)
		);
		$p = new WC_Product_Simple();
		$p->set_name( $a['name'] );
		$p->set_status( 'publish' );
		$p->set_regular_price( (string) $a['price'] );
		$p->set_sku( $a['sku'] );
		$p->set_manage_stock( true );
		$p->set_stock_quantity( $a['stock'] );
		Thaven_Product_Data::set( $p, $a['cond'], $a['specs'], $a['fits'], $a['warranty'], $a['model'] );
		$p->save();
		Thaven_Product_Data::refresh_index( $p->get_id() );
		return wc_get_product( $p->get_id() );
	}
}
