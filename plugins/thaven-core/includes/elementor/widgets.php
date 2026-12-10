<?php
/**
 * THAVEN Elementor widgets. Each maps its controls to a shortcode's attributes.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hero banner.
 */
class Thaven_EW_Hero extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_hero';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Hero', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-banner';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'source'       => array(
				'select',
				__( 'Content', 'thaven-core' ),
				'slides',
				array(
					'slides' => __( 'Hero slides (THAVEN › Hero slides)', 'thaven-core' ),
					'single' => __( 'Single banner (fields below)', 'thaven-core' ),
				),
				__( 'Slides, height and autoplay are edited under THAVEN › Hero slides.', 'thaven-core' ),
			),
			'title'        => array( 'textarea', __( 'Title', 'thaven-core' ), __( 'Quality Laptops, Genuine Spare Parts & Fast Repairs in Nairobi', 'thaven-core' ) ),
			'subtitle'     => array( 'textarea', __( 'Subtitle', 'thaven-core' ), '' ),
			'button_text'  => array( 'text', __( 'Button 1 text', 'thaven-core' ), __( 'Shop Laptops', 'thaven-core' ) ),
			'button_url'   => array( 'url', __( 'Button 1 link', 'thaven-core' ), '' ),
			'button2_text' => array( 'text', __( 'Button 2 text', 'thaven-core' ), __( 'Find a Spare Part', 'thaven-core' ) ),
			'button2_url'  => array( 'url', __( 'Button 2 link', 'thaven-core' ), '' ),
			'whatsapp'     => array( 'text', __( 'WhatsApp button text', 'thaven-core' ), __( 'WhatsApp a Technician', 'thaven-core' ), null, __( 'Leave empty to hide.', 'thaven-core' ) ),
			'image'        => array( 'url', __( 'Image URL', 'thaven-core' ), '', null, __( 'Leave empty for the built-in illustration.', 'thaven-core' ) ),
		);
	}
}

/**
 * Category tiles.
 */
class Thaven_EW_Category_Tiles extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_category_tiles';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Category Tiles', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-gallery-grid';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'categories' => array( 'text', __( 'Category slugs (comma separated)', 'thaven-core' ), '', null, __( 'Empty shows the top-level categories.', 'thaven-core' ) ),
			'columns'    => array( 'number', __( 'Columns', 'thaven-core' ), 5 ),
		);
	}
}

/**
 * Spec filter bar.
 */
class Thaven_EW_Filter_Bar extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_filter_bar';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Spec Filter Bar', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-filter';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'category' => array( 'text', __( 'Category slug to filter', 'thaven-core' ), 'laptops' ),
			'fields'   => array( 'text', __( 'Filters', 'thaven-core' ), 'th_brand,th_cpu,th_ram,th_cond', null, __( 'Any of th_brand, th_cpu, th_ram, th_storage, th_cond.', 'thaven-core' ) ),
			'button'   => array( 'text', __( 'Button text', 'thaven-core' ), __( 'Filter Results', 'thaven-core' ) ),
		);
	}
}

/**
 * Products grid.
 */
class Thaven_EW_Products extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_products';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Products', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-products';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'title'     => array( 'text', __( 'Heading', 'thaven-core' ), __( 'Featured Deals', 'thaven-core' ) ),
			'type'      => array(
				'select',
				__( 'Show', 'thaven-core' ),
				'featured',
				array(
					'featured'     => __( 'Featured', 'thaven-core' ),
					'sale'         => __( 'On sale', 'thaven-core' ),
					'best_selling' => __( 'Best selling', 'thaven-core' ),
					'top_rated'    => __( 'Top rated', 'thaven-core' ),
					'recent'       => __( 'Newest', 'thaven-core' ),
					'category'     => __( 'A category', 'thaven-core' ),
					'ids'          => __( 'Chosen products', 'thaven-core' ),
				),
			),
			'category'  => array( 'text', __( 'Category slug(s)', 'thaven-core' ), '' ),
			'ids'       => array( 'text', __( 'Product IDs (comma separated)', 'thaven-core' ), '' ),
			'limit'     => array( 'number', __( 'Number of products', 'thaven-core' ), 4 ),
			'columns'   => array( 'number', __( 'Columns', 'thaven-core' ), 4 ),
			'link_text' => array( 'text', __( 'Link text', 'thaven-core' ), __( 'See all', 'thaven-core' ) ),
			'link_url'  => array( 'url', __( 'Link URL', 'thaven-core' ), '' ),
		);
	}
}

/**
 * Trust badges.
 */
class Thaven_EW_Trust extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_trust';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Trust Badges', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-check-circle';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'items' => array( 'textarea', __( 'Badges', 'thaven-core' ), __( 'M-Pesa & Card Accepted', 'thaven-core' ) . '|phone;' . __( 'Same-Day Nairobi Delivery', 'thaven-core' ) . '|truck;' . __( '6-Month Warranty', 'thaven-core' ) . '|shield', null, __( 'Text|icon separated by semicolons. Icons: phone, truck, shield, check, wrench, card, clock, pin.', 'thaven-core' ) ),
		);
	}
}

/**
 * Brands.
 */
class Thaven_EW_Brands extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_brands';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Brands', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-logo';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'title'    => array( 'text', __( 'Heading', 'thaven-core' ), __( 'Shop by brand', 'thaven-core' ) ),
			'category' => array( 'text', __( 'Link to category', 'thaven-core' ), 'laptops' ),
			'limit'    => array( 'number', __( 'Brands', 'thaven-core' ), 8 ),
		);
	}
}

/**
 * Repair services band.
 */
class Thaven_EW_Repair_CTA extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_repair_cta';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Repair Services', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-tools';
	}
	protected function help_article() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'repairs';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'title'    => array( 'text', __( 'Heading', 'thaven-core' ), __( 'Laptop repairs, done properly', 'thaven-core' ) ),
			'services' => array( 'textarea', __( 'Services', 'thaven-core' ), '', null, __( 'Title|description separated by semicolons. Empty uses the defaults.', 'thaven-core' ) ),
			'button'   => array( 'text', __( 'Button text', 'thaven-core' ), __( 'Book a repair', 'thaven-core' ) ),
			'url'      => array( 'url', __( 'Button link', 'thaven-core' ), '', null, __( 'Empty uses the repair page from THAVEN settings.', 'thaven-core' ) ),
		);
	}
}

/**
 * Repair booking form.
 */
class Thaven_EW_Repair_Form extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_repair_form';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Repair Booking Form', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-form-horizontal';
	}
	protected function help_article() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'repairs';
	}
}

/**
 * Compare table.
 */
class Thaven_EW_Compare extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_compare';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Compare', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-table';
	}
	protected function help_article() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'compare-wishlist';
	}
}

/**
 * Wishlist.
 */
class Thaven_EW_Wishlist extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_wishlist';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Wishlist', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-heart';
	}
	protected function help_article() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'compare-wishlist';
	}
}

/**
 * Help & FAQ.
 */
class Thaven_EW_Help extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_help';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Help & FAQ', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-help-o';
	}
	protected function help_article() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'help-page';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'title'  => array( 'text', __( 'Heading', 'thaven-core' ), '' ),
			'search' => array( 'switch', __( 'Search box', 'thaven-core' ), 'yes' ),
		);
	}
}

/**
 * WhatsApp button.
 */
class Thaven_EW_WhatsApp extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_whatsapp';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN WhatsApp Button', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-social-icons';
	}
	protected function help_article() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'whatsapp';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'text'    => array( 'text', __( 'Button text', 'thaven-core' ), __( 'Chat on WhatsApp', 'thaven-core' ) ),
			'message' => array( 'textarea', __( 'Message', 'thaven-core' ), __( 'I have a question.', 'thaven-core' ) ),
		);
	}
}

/**
 * Product search.
 */
class Thaven_EW_Search extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_search';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Product Search', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-search';
	}
	protected function help_article() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'search';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'placeholder' => array( 'text', __( 'Placeholder', 'thaven-core' ), __( 'Search by laptop model, part # or keyword...', 'thaven-core' ) ),
		);
	}
}

/**
 * Category picture grid.
 */
class Thaven_EW_Category_Grid extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_category_grid';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Category Grid', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-gallery-grid';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'title'      => array( 'text', __( 'Heading', 'thaven-core' ), __( 'Shop by category', 'thaven-core' ) ),
			'categories' => array( 'text', __( 'Category slugs (comma separated)', 'thaven-core' ), '', null, __( 'e.g. chargers,batteries,screens. Empty shows the busiest categories.', 'thaven-core' ) ),
			'limit'      => array( 'number', __( 'Number of categories (when empty above)', 'thaven-core' ), 8 ),
			'columns'    => array( 'number', __( 'Columns', 'thaven-core' ), 4 ),
			'link_text'  => array( 'text', __( 'Link text', 'thaven-core' ), '' ),
			'link_url'   => array( 'url', __( 'Link', 'thaven-core' ), '' ),
		);
	}
}

/**
 * Product tabs, one per category.
 */
class Thaven_EW_Product_Tabs extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_product_tabs';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Product Tabs', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-tabs';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'title'      => array( 'text', __( 'Heading', 'thaven-core' ), __( 'Spare parts & accessories', 'thaven-core' ) ),
			'categories' => array( 'text', __( 'Category slugs, one tab each', 'thaven-core' ), 'chargers,batteries,screens,keyboards,memory,storage', null, __( 'Up to 6 tabs when empty.', 'thaven-core' ) ),
			'type'       => array(
				'select',
				__( 'Order', 'thaven-core' ),
				'best_selling',
				array(
					'best_selling' => __( 'Best selling first', 'thaven-core' ),
					'recent'       => __( 'Newest first', 'thaven-core' ),
					'sale'         => __( 'On sale only', 'thaven-core' ),
				),
			),
			'limit'      => array( 'number', __( 'Products per tab', 'thaven-core' ), 8 ),
			'columns'    => array( 'number', __( 'Columns', 'thaven-core' ), 4 ),
		);
	}
}

/**
 * A product row per category.
 */
class Thaven_EW_Category_Rows extends Thaven_Elementor_Widget {
	protected function tag() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'thaven_category_rows';
	}
	public function get_title() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return __( 'THAVEN Category Rows', 'thaven-core' );
	}
	protected function icon() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return 'eicon-posts-grid';
	}
	protected function fields() { // phpcs:ignore Squiz.Commenting.FunctionComment.Missing
		return array(
			'categories' => array( 'text', __( 'Category slugs, one row each', 'thaven-core' ), 'chargers,batteries', null, __( 'Each row gets the category name as its heading and an "All …" link.', 'thaven-core' ) ),
			'type'       => array(
				'select',
				__( 'Order', 'thaven-core' ),
				'best_selling',
				array(
					'best_selling' => __( 'Best selling first', 'thaven-core' ),
					'recent'       => __( 'Newest first', 'thaven-core' ),
					'sale'         => __( 'On sale only', 'thaven-core' ),
				),
			),
			'limit'      => array( 'number', __( 'Products per row', 'thaven-core' ), 4 ),
			'columns'    => array( 'number', __( 'Columns', 'thaven-core' ), 4 ),
		);
	}
}
