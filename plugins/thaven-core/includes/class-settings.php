<?php
/**
 * THAVEN › Settings: WhatsApp, delivery, warranty, repairs, pages and data.
 *
 * Stored as one array option, `thaven_settings`.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class Thaven_Settings {

	const OPTION = 'thaven_settings';
	const SLUG   = 'thaven-settings';

	/**
	 * Cached values.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'whatsapp_number'   => '+254 712 000 000',
			'whatsapp_floating' => 1,
			'whatsapp_buttons'  => 1,
			'whatsapp_greeting' => __( 'Hi {store}, ', 'thaven-core' ),
			'sameday_enabled'   => 1,
			'sameday_cutoff'    => '14:00',
			'sameday_area'      => __( 'Nairobi', 'thaven-core' ),
			'countrywide_days'  => __( '1–2 working days', 'thaven-core' ),
			'warranty_enabled'  => 1,
			'warranty_months'   => 6,
			'warranty_6_pct'    => 5,
			'warranty_12_pct'   => 9,
			'low_stock'         => 2,
			'compare_max'       => 4,
			'compare_page'      => 0,
			'wishlist_page'     => 0,
			'repairs_page'      => 0,
			'help_page'         => 0,
			'repair_deposit'    => 500,
			'repair_pickup_fee' => 400,
			'repair_notify'     => '',
			'delete_data'       => 0,
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return self::$cache;
	}

	/**
	 * Forget cached values.
	 */
	public static function flush_cache() {
		self::$cache = null;
	}

	/**
	 * Update some settings.
	 *
	 * @param array $values Values.
	 */
	public static function update( $values ) {
		$all = self::all();
		update_option( self::OPTION, array_merge( $all, (array) $values ) );
		self::flush_cache();
	}

	/**
	 * Settings page URL.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/**
	 * Register with the Settings API.
	 */
	public static function register() {
		register_setting(
			'thaven_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Field definitions grouped by section.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'whatsapp' => array(
				'title'  => __( 'WhatsApp', 'thaven-core' ),
				'fields' => array(
					'whatsapp_number'   => array( 'text', __( 'WhatsApp number', 'thaven-core' ), __( 'International format, e.g. +254 712 000 000. Used by every WhatsApp button.', 'thaven-core' ) ),
					'whatsapp_buttons'  => array( 'checkbox', __( 'Show WhatsApp buttons on products', 'thaven-core' ), __( 'Adds "WhatsApp" next to Add to Cart on product cards and pages.', 'thaven-core' ) ),
					'whatsapp_floating' => array( 'checkbox', __( 'Floating chat button', 'thaven-core' ), __( 'A round WhatsApp button in the bottom corner of every page.', 'thaven-core' ) ),
					'whatsapp_greeting' => array( 'text', __( 'Message greeting', 'thaven-core' ), __( 'Start of every pre-filled message. {store} becomes your store name.', 'thaven-core' ) ),
				),
			),
			'delivery' => array(
				'title'  => __( 'Delivery estimate', 'thaven-core' ),
				'fields' => array(
					'sameday_enabled'  => array( 'checkbox', __( 'Show same-day countdown', 'thaven-core' ), __( 'Shows "Order within 2h 10m for same-day delivery" on product pages.', 'thaven-core' ) ),
					'sameday_cutoff'   => array( 'time', __( 'Same-day cut-off time', 'thaven-core' ), __( 'Uses the site time zone (Settings › General).', 'thaven-core' ) ),
					'sameday_area'     => array( 'text', __( 'Same-day area', 'thaven-core' ), '' ),
					'countrywide_days' => array( 'text', __( 'Countrywide delivery time', 'thaven-core' ), '' ),
				),
			),
			'warranty' => array(
				'title'  => __( 'Warranty', 'thaven-core' ),
				'fields' => array(
					'warranty_enabled' => array( 'checkbox', __( 'Offer extended warranty', 'thaven-core' ), __( 'Products marked "Offer extended warranty" show +6 and +12 month options.', 'thaven-core' ) ),
					'warranty_months'  => array( 'number', __( 'Standard warranty (months)', 'thaven-core' ), '' ),
					'warranty_6_pct'   => array( 'number', __( '+6 months price (% of item price)', 'thaven-core' ), '' ),
					'warranty_12_pct'  => array( 'number', __( '+12 months price (% of item price)', 'thaven-core' ), '' ),
				),
			),
			'catalog'  => array(
				'title'  => __( 'Catalogue, compare & wishlist', 'thaven-core' ),
				'fields' => array(
					'low_stock'     => array( 'number', __( '"Only X left" from', 'thaven-core' ), __( 'Show a low-stock badge when stock is at or below this number.', 'thaven-core' ) ),
					'compare_max'   => array( 'number', __( 'Products in compare', 'thaven-core' ), '' ),
					'compare_page'  => array( 'page', __( 'Compare page', 'thaven-core' ), __( 'A page containing [thaven_compare].', 'thaven-core' ) ),
					'wishlist_page' => array( 'page', __( 'Wishlist page (guests)', 'thaven-core' ), __( 'Signed-in customers use My account › Wishlist. Guests use a page containing [thaven_wishlist].', 'thaven-core' ) ),
					'help_page'     => array( 'page', __( 'Help & FAQ page', 'thaven-core' ), __( 'A page containing [thaven_help].', 'thaven-core' ) ),
				),
			),
			'repairs'  => array(
				'title'  => __( 'Repairs', 'thaven-core' ),
				'fields' => array(
					'repairs_page'      => array( 'page', __( 'Repair booking page', 'thaven-core' ), __( 'A page containing [thaven_repair_form].', 'thaven-core' ) ),
					'repair_deposit'    => array( 'number', __( 'Diagnosis deposit', 'thaven-core' ), __( 'Paid at checkout when booking. 0 books without payment.', 'thaven-core' ) ),
					'repair_pickup_fee' => array( 'number', __( 'Pickup fee', 'thaven-core' ), __( 'Shown when the customer asks you to collect the device.', 'thaven-core' ) ),
					'repair_notify'     => array( 'text', __( 'Notify email', 'thaven-core' ), __( 'New bookings are emailed here. Empty uses the site admin email.', 'thaven-core' ) ),
				),
			),
			'data'     => array(
				'title'  => __( 'Data', 'thaven-core' ),
				'fields' => array(
					'delete_data' => array( 'checkbox', __( 'Delete THAVEN data when the plugin is deleted', 'thaven-core' ), __( 'Removes settings, repair jobs and statistics. Products and orders are never deleted.', 'thaven-core' ) ),
				),
			),
		);
	}

	/**
	 * Sanitize the whole array.
	 *
	 * @param mixed $input Input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();
		foreach ( self::fields() as $section ) {
			foreach ( $section['fields'] as $key => $f ) {
				$v = isset( $input[ $key ] ) ? $input[ $key ] : '';
				switch ( $f[0] ) {
					case 'checkbox':
						$out[ $key ] = empty( $v ) ? 0 : 1;
						break;
					case 'number':
					case 'page':
						$out[ $key ] = max( 0, absint( $v ) );
						break;
					case 'time':
						$out[ $key ] = preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $v ) ? $v : '14:00';
						break;
					default:
						$out[ $key ] = sanitize_text_field( wp_unslash( $v ) );
				}
			}
		}
		$out['compare_max'] = min( 6, max( 2, (int) $out['compare_max'] ) );
		return $out;
	}

	/**
	 * Render the page.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$v = self::all();
		?>
		<div class="wrap th-admin">
			<h1><?php esc_html_e( 'THAVEN Settings', 'thaven-core' ); ?></h1>
			<p class="th-admin__lede">
				<?php
				printf(
					/* translators: 1: Customizer link, 2: WooCommerce settings link */
					wp_kses_post( __( 'Store features. Colours, logo, header and footer are in <a href="%1$s">Appearance › Customize › THAVEN Theme Options</a>; currency, shipping and payments are in <a href="%2$s">WooCommerce › Settings</a>.', 'thaven-core' ) ),
					esc_url( admin_url( 'customize.php' ) ),
					esc_url( admin_url( 'admin.php?page=wc-settings' ) )
				);
				?>
			</p>
			<form method="post" action="options.php" class="th-settings">
				<?php settings_fields( 'thaven_settings_group' ); ?>
				<?php foreach ( self::fields() as $sid => $section ) : ?>
					<div class="th-card" id="th-set-<?php echo esc_attr( $sid ); ?>">
						<h2><?php echo esc_html( $section['title'] ); ?></h2>
						<table class="form-table" role="presentation">
							<?php foreach ( $section['fields'] as $key => $f ) : ?>
								<?php $name = self::OPTION . '[' . $key . ']'; ?>
								<tr>
									<th scope="row"><label for="th-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $f[1] ); ?></label></th>
									<td>
										<?php
										switch ( $f[0] ) {
											case 'checkbox':
												printf( '<input type="hidden" name="%1$s" value="0"><input type="checkbox" id="th-%2$s" name="%1$s" value="1" %3$s>', esc_attr( $name ), esc_attr( $key ), checked( 1, (int) $v[ $key ], false ) );
												break;
											case 'number':
												printf( '<input type="number" min="0" step="1" class="small-text" id="th-%2$s" name="%1$s" value="%3$s">', esc_attr( $name ), esc_attr( $key ), esc_attr( $v[ $key ] ) );
												break;
											case 'time':
												printf( '<input type="time" id="th-%2$s" name="%1$s" value="%3$s">', esc_attr( $name ), esc_attr( $key ), esc_attr( $v[ $key ] ) );
												break;
											case 'page':
												wp_dropdown_pages(
													array(
														'name'             => esc_attr( $name ),
														'id'               => 'th-' . esc_attr( $key ),
														'selected'         => (int) $v[ $key ],
														'show_option_none' => esc_html__( '— Select a page —', 'thaven-core' ),
														'option_none_value' => '0',
													)
												);
												break;
											default:
												printf( '<input type="text" class="regular-text" id="th-%2$s" name="%1$s" value="%3$s">', esc_attr( $name ), esc_attr( $key ), esc_attr( $v[ $key ] ) );
										}
										if ( $f[2] ) {
											echo '<p class="description">' . esc_html( $f[2] ) . '</p>';
										}
										?>
									</td>
								</tr>
							<?php endforeach; ?>
						</table>
					</div>
				<?php endforeach; ?>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
