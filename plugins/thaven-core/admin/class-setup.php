<?php
/**
 * THAVEN › Setup wizard: store details, currency & tax, payments, delivery zones, demo content.
 *
 * Safe to run again: delivery zones it created are updated, not duplicated.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup wizard.
 */
class Thaven_Setup {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_post_thaven_setup', array( __CLASS__, 'save' ) );
	}

	/**
	 * Steps.
	 *
	 * @return string[]
	 */
	public static function steps() {
		return array(
			__( 'Store details', 'thaven-core' ),
			__( 'Currency & tax', 'thaven-core' ),
			__( 'Payments', 'thaven-core' ),
			__( 'Delivery zones', 'thaven-core' ),
			__( 'Demo content', 'thaven-core' ),
			__( 'Done', 'thaven-core' ),
		);
	}

	/**
	 * Step URL.
	 *
	 * @param int $step Step.
	 * @return string
	 */
	public static function url( $step = 0 ) {
		return admin_url( 'admin.php?page=thaven-setup&step=' . (int) $step );
	}

	/**
	 * Currencies offered.
	 *
	 * @return array
	 */
	public static function currencies() {
		return array( 'KES', 'UGX', 'TZS', 'RWF', 'NGN', 'GHS', 'ZAR', 'USD', 'GBP', 'EUR' );
	}

	/**
	 * Handle a step.
	 */
	public static function save() {
		check_admin_referer( 'thaven_setup' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'thaven-core' ) );
		}
		$step = isset( $_POST['step'] ) ? absint( $_POST['step'] ) : 0;
		$p    = wp_unslash( $_POST );
		switch ( $step ) {
			case 0:
				if ( ! empty( $p['store_name'] ) ) {
					update_option( 'blogname', sanitize_text_field( $p['store_name'] ) );
				}
				update_option( 'woocommerce_store_address', sanitize_text_field( isset( $p['address'] ) ? $p['address'] : '' ) );
				update_option( 'woocommerce_store_city', sanitize_text_field( isset( $p['city'] ) ? $p['city'] : '' ) );
				$country = isset( $p['country'] ) ? strtoupper( sanitize_key( $p['country'] ) ) : 'KE';
				update_option( 'woocommerce_default_country', $country );
				Thaven_Settings::update( array( 'whatsapp_number' => sanitize_text_field( isset( $p['whatsapp'] ) ? $p['whatsapp'] : '' ) ) );
				break;
			case 1:
				$cur = isset( $p['currency'] ) ? strtoupper( sanitize_key( $p['currency'] ) ) : 'KES';
				update_option( 'woocommerce_currency', in_array( $cur, self::currencies(), true ) ? $cur : 'KES' );
				update_option( 'woocommerce_price_num_decimals', in_array( $cur, array( 'KES', 'UGX', 'TZS', 'RWF', 'NGN' ), true ) ? 0 : 2 );
				update_option( 'woocommerce_calc_taxes', empty( $p['calc_taxes'] ) ? 'no' : 'yes' );
				update_option( 'woocommerce_prices_include_tax', empty( $p['incl_tax'] ) ? 'no' : 'yes' );
				break;
			case 2:
				update_option( 'woocommerce_checkout_phone_field', 'required' ); // M-Pesa and riders need a phone number.
				foreach ( array( 'cod', 'bacs' ) as $gw ) {
					$opt            = (array) get_option( 'woocommerce_' . $gw . '_settings', array() );
					$opt['enabled'] = empty( $p[ 'gw_' . $gw ] ) ? 'no' : 'yes';
					if ( 'cod' === $gw && empty( $opt['title'] ) ) {
						$opt['title'] = __( 'Cash on pickup', 'thaven-core' );
					}
					update_option( 'woocommerce_' . $gw . '_settings', $opt );
				}
				$mp            = (array) get_option( 'woocommerce_thaven_mpesa_settings', array() );
				$mp['enabled'] = empty( $p['gw_mpesa'] ) ? 'no' : 'yes';
				if ( empty( $mp['environment'] ) ) {
					$mp['environment'] = 'demo';
				}
				update_option( 'woocommerce_thaven_mpesa_settings', $mp );
				break;
			case 3:
				$area = sanitize_text_field( isset( $p['area'] ) ? $p['area'] : __( 'Nairobi', 'thaven-core' ) );
				Thaven_Settings::update(
					array(
						'sameday_area'   => $area,
						'sameday_cutoff' => preg_match( '/^\d{2}:\d{2}$/', isset( $p['cutoff'] ) ? $p['cutoff'] : '' ) ? $p['cutoff'] : '14:00',
					)
				);
				self::ensure_zones(
					array(
						'area'    => $area,
						'state'   => sanitize_text_field( isset( $p['state'] ) ? $p['state'] : '' ),
						'same'    => (float) ( isset( $p['fee_same'] ) ? $p['fee_same'] : 300 ),
						'courier' => (float) ( isset( $p['fee_courier'] ) ? $p['fee_courier'] : 500 ),
						'pickup'  => ! empty( $p['pickup'] ),
					)
				);
				break;
			case 4:
				if ( ! empty( $p['import'] ) ) {
					$res = Thaven_Demo::import();
					set_transient( 'thaven_setup_msg', is_wp_error( $res ) ? $res->get_error_message() : __( 'Demo content imported.', 'thaven-core' ), 60 );
				}
				break;
			case 5:
				if ( ! empty( $p['launch'] ) ) {
					update_option( 'woocommerce_coming_soon', 'no' );
				}
				update_option( 'thaven_setup_done', 1 );
				wp_safe_redirect( home_url( '/' ) );
				exit;
		}
		if ( $step >= 4 ) {
			update_option( 'thaven_setup_done', 1 );
		}
		wp_safe_redirect( self::url( min( 5, $step + 1 ) ) );
		exit;
	}

	/**
	 * Create or update the THAVEN shipping zones.
	 *
	 * @param array $a area, state (e.g. KE:KE30), same, courier, pickup.
	 * @return int[] Zone IDs.
	 */
	public static function ensure_zones( $a ) {
		if ( ! class_exists( 'WC_Shipping_Zone' ) ) {
			return array();
		}
		$country = (string) strtok( (string) get_option( 'woocommerce_default_country', 'KE' ), ':' );
		$saved   = (array) get_option( 'thaven_zones', array() );
		$state   = $a['state'] ? $a['state'] : ( 'KE' === $country ? 'KE:KE30' : '' );
		$ids     = array();
		$defs    = array();
		if ( $state ) {
			$defs['same'] = array(
				/* translators: %s: area */
				'name'     => sprintf( __( '%s (same-day)', 'thaven-core' ), $a['area'] ),
				'location' => array( $state, 'state' ),
				'methods'  => array(
					/* translators: %s: area */
					array( 'flat_rate', sprintf( __( 'Same-day %s', 'thaven-core' ), $a['area'] ), $a['same'] ),
				),
			);
		}
		$defs['country'] = array(
			'name'     => __( 'Countrywide', 'thaven-core' ),
			'location' => array( $country, 'country' ),
			'methods'  => array( array( 'flat_rate', __( 'Countrywide courier', 'thaven-core' ), $a['courier'] ) ),
		);
		foreach ( $defs as $key => $def ) {
			if ( $a['pickup'] ) {
				$def['methods'][] = array( 'local_pickup', __( 'Pickup in store', 'thaven-core' ), 0 );
			}
			$zone = null;
			if ( ! empty( $saved[ $key ] ) ) {
				try {
					$zone = new WC_Shipping_Zone( (int) $saved[ $key ] );
				} catch ( Exception $e ) {
					$zone = null;
				}
			}
			if ( ! $zone || ! $zone->get_id() ) {
				$zone = new WC_Shipping_Zone();
			}
			$zone->set_zone_name( $def['name'] );
			$zone->set_zone_order( 'same' === $key ? 0 : 1 );
			$zone->clear_locations();
			$zone->add_location( $def['location'][0], $def['location'][1] );
			$zone->save();
			foreach ( $zone->get_shipping_methods() as $instance_id => $m ) {
				unset( $m );
				$zone->delete_shipping_method( $instance_id );
			}
			foreach ( $def['methods'] as $m ) {
				$iid = $zone->add_shipping_method( $m[0] );
				if ( $iid ) {
					update_option(
						'woocommerce_' . $m[0] . '_' . $iid . '_settings',
						array(
							'title'      => $m[1],
							'cost'       => (string) $m[2],
							'tax_status' => 'none',
						)
					);
				}
			}
			$ids[ $key ] = $zone->get_id();
		}
		update_option( 'thaven_zones', $ids );
		if ( class_exists( 'WC_Cache_Helper' ) ) {
			WC_Cache_Helper::get_transient_version( 'shipping', true );
		}
		return $ids;
	}

	/**
	 * Render.
	 */
	public static function page() {
		if ( ! thaven_wc_active() ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Setup wizard', 'thaven-core' ) . '</h1><p>' . esc_html__( 'Install and activate WooCommerce first.', 'thaven-core' ) . '</p></div>';
			return;
		}
		$step = isset( $_GET['step'] ) ? min( 5, absint( $_GET['step'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$msg  = get_transient( 'thaven_setup_msg' );
		delete_transient( 'thaven_setup_msg' );
		?>
		<div class="wrap th-admin th-setup">
			<h1><?php esc_html_e( 'THAVEN setup wizard', 'thaven-core' ); ?></h1>
			<ol class="th-wiz">
				<?php foreach ( self::steps() as $i => $s ) : ?>
					<li class="<?php echo esc_attr( $i === $step ? 'is-on' : ( $i < $step ? 'is-done' : '' ) ); ?>"><a href="<?php echo esc_url( self::url( $i ) ); ?>"<?php echo $i === $step ? ' aria-current="step"' : ''; ?>><?php echo esc_html( ( $i < $step ? '✓ ' : ( $i + 1 ) . '. ' ) . $s ); ?></a></li>
				<?php endforeach; ?>
			</ol>
			<?php if ( $msg ) : ?>
				<div class="notice notice-info"><p><?php echo esc_html( $msg ); ?></p></div>
			<?php endif; ?>
			<form class="th-card th-setup__card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'thaven_setup' ); ?>
				<input type="hidden" name="action" value="thaven_setup"><input type="hidden" name="step" value="<?php echo (int) $step; ?>">
				<?php self::step_html( $step ); ?>
				<p class="th-setup__nav">
					<?php if ( $step > 0 ) : ?>
						<a class="button" href="<?php echo esc_url( self::url( $step - 1 ) ); ?>"><?php esc_html_e( 'Back', 'thaven-core' ); ?></a>
					<?php endif; ?>
					<?php if ( $step < 5 && 4 !== $step ) : ?>
						<a class="button-link" href="<?php echo esc_url( self::url( $step + 1 ) ); ?>"><?php esc_html_e( 'Skip this step', 'thaven-core' ); ?></a>
					<?php endif; ?>
					<button type="submit" class="button button-primary button-hero"><?php echo 5 === $step ? esc_html__( 'Finish and view store', 'thaven-core' ) : esc_html__( 'Save and continue', 'thaven-core' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Step body.
	 *
	 * @param int $step Step.
	 */
	private static function step_html( $step ) {
		switch ( $step ) {
			case 0:
				$c = (string) strtok( (string) get_option( 'woocommerce_default_country', 'KE' ), ':' );
				echo '<h2>' . esc_html__( 'Store details', 'thaven-core' ) . '</h2><div class="th-grid2">';
				self::field( 'store_name', __( 'Store name', 'thaven-core' ), get_bloginfo( 'name' ) );
				self::field( 'whatsapp', __( 'WhatsApp number', 'thaven-core' ), (string) thaven_setting( 'whatsapp_number' ), '+254 712 000 000' );
				self::field( 'address', __( 'Street address', 'thaven-core' ), (string) get_option( 'woocommerce_store_address' ), 'Moi Avenue' );
				self::field( 'city', __( 'City', 'thaven-core' ), (string) get_option( 'woocommerce_store_city' ), 'Nairobi' );
				echo '<p><label for="th-country"><strong>' . esc_html__( 'Country', 'thaven-core' ) . '</strong></label><br><select id="th-country" name="country">';
				foreach ( WC()->countries->get_countries() as $code => $name ) {
					echo '<option value="' . esc_attr( $code ) . '"' . selected( $c, $code, false ) . '>' . esc_html( $name ) . '</option>';
				}
				echo '</select></p></div>';
				break;
			case 1:
				$cur = get_woocommerce_currency();
				echo '<h2>' . esc_html__( 'Currency & tax', 'thaven-core' ) . '</h2><p><label for="th-currency"><strong>' . esc_html__( 'Currency', 'thaven-core' ) . '</strong></label><br><select id="th-currency" name="currency">';
				foreach ( self::currencies() as $code ) {
					echo '<option value="' . esc_attr( $code ) . '"' . selected( $cur, $code, false ) . '>' . esc_html( $code ) . '</option>';
				}
				echo '</select></p>';
				echo '<p><label><input type="checkbox" name="calc_taxes" value="1"' . checked( 'yes', get_option( 'woocommerce_calc_taxes' ), false ) . '> ' . esc_html__( 'Charge tax (VAT)', 'thaven-core' ) . '</label></p>';
				echo '<p><label><input type="checkbox" name="incl_tax" value="1"' . checked( 'yes', get_option( 'woocommerce_prices_include_tax', 'yes' ), false ) . '> ' . esc_html__( 'My prices already include tax', 'thaven-core' ) . '</label></p>';
				echo '<p class="description">' . esc_html__( 'Tax rates themselves are set in WooCommerce › Settings › Tax.', 'thaven-core' ) . '</p>';
				break;
			case 2:
				$gws = WC()->payment_gateways()->payment_gateways();
				echo '<h2>' . esc_html__( 'Payments', 'thaven-core' ) . '</h2><p>' . esc_html__( 'Payment methods enabled now:', 'thaven-core' ) . '</p><ul class="th-status">';
				$any = false;
				foreach ( $gws as $g ) {
					if ( 'yes' === $g->enabled ) {
						$any = true;
						echo '<li class="is-ok"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ' . esc_html( $g->get_title() ) . '</li>';
					}
				}
				if ( ! $any ) {
					echo '<li class="is-warn"><span class="dashicons dashicons-warning" aria-hidden="true"></span> ' . esc_html__( 'None yet', 'thaven-core' ) . '</li>';
				}
				echo '</ul><h3>' . esc_html__( 'Quick options', 'thaven-core' ) . '</h3>';
				$cod  = (array) get_option( 'woocommerce_cod_settings', array() );
				$bacs = (array) get_option( 'woocommerce_bacs_settings', array() );
				$mp = Thaven_Mpesa::settings();
				echo '<p><label><input type="checkbox" name="gw_mpesa" value="1"' . checked( 'yes', $mp['enabled'], false ) . '> ' . esc_html__( 'M-Pesa (built in)', 'thaven-core' ) . '</label> <span class="description">' . esc_html__( 'Starts in demo mode. Add your Daraja keys and switch to Sandbox or Live in the M-Pesa settings.', 'thaven-core' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=thaven_mpesa' ) ) . '">' . esc_html__( 'M-Pesa settings', 'thaven-core' ) . '</a></span></p>';
				echo '<p><label><input type="checkbox" name="gw_cod" value="1"' . checked( 'yes', isset( $cod['enabled'] ) ? $cod['enabled'] : 'no', false ) . '> ' . esc_html__( 'Cash on pickup / delivery', 'thaven-core' ) . '</label></p>';
				echo '<p><label><input type="checkbox" name="gw_bacs" value="1"' . checked( 'yes', isset( $bacs['enabled'] ) ? $bacs['enabled'] : 'no', false ) . '> ' . esc_html__( 'Bank transfer', 'thaven-core' ) . '</label></p>';
				echo '<h3>' . esc_html__( 'Recommended payment plugins', 'thaven-core' ) . '</h3><ul class="th-recs">';
				$recs = array(
					array( __( 'Card payments', 'thaven-core' ), __( 'WooPayments or Stripe. Hosted card fields and 3-D Secure.', 'thaven-core' ), 'woopayments stripe' ),
					array( __( 'PayPal', 'thaven-core' ), __( 'PayPal Payments for international buyers.', 'thaven-core' ), 'paypal payments' ),
				);
				foreach ( $recs as $r ) {
					echo '<li><b>' . esc_html( $r[0] ) . '</b> ' . esc_html( $r[1] ) . ' <a href="' . esc_url( admin_url( 'plugin-install.php?tab=search&type=term&s=' . rawurlencode( $r[2] ) ) ) . '">' . esc_html__( 'Find plugins', 'thaven-core' ) . '</a></li>';
				}
				echo '</ul><p><a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) ) . '">' . esc_html__( 'All payment settings', 'thaven-core' ) . '</a> · <a href="' . esc_url( Thaven_Help::url( 'payments' ) ) . '">' . esc_html__( 'Help: payments', 'thaven-core' ) . '</a></p>';
				break;
			case 3:
				$c = (string) strtok( (string) get_option( 'woocommerce_default_country', 'KE' ), ':' );
				echo '<h2>' . esc_html__( 'Delivery zones', 'thaven-core' ) . '</h2><p>' . esc_html__( 'Creates WooCommerce shipping zones for same-day delivery in your city, countrywide courier and store pickup.', 'thaven-core' ) . '</p><div class="th-grid2">';
				self::field( 'area', __( 'Same-day city', 'thaven-core' ), (string) thaven_setting( 'sameday_area' ) );
				$states = WC()->countries->get_states( $c );
				if ( $states ) {
					echo '<p><label for="th-state"><strong>' . esc_html__( 'Same-day region', 'thaven-core' ) . '</strong></label><br><select id="th-state" name="state">';
					foreach ( $states as $code => $name ) {
						echo '<option value="' . esc_attr( $c . ':' . $code ) . '"' . selected( 'KE30', $code, false ) . '>' . esc_html( $name ) . '</option>';
					}
					echo '</select></p>';
				}
				self::field( 'fee_same', __( 'Same-day fee', 'thaven-core' ), '300', '', 'number' );
				self::field( 'fee_courier', __( 'Countrywide courier fee', 'thaven-core' ), '500', '', 'number' );
				self::field( 'cutoff', __( 'Same-day cut-off', 'thaven-core' ), (string) thaven_setting( 'sameday_cutoff' ), '', 'time' );
				echo '<p><label><input type="checkbox" name="pickup" value="1" checked> ' . esc_html__( 'Offer free pickup in store', 'thaven-core' ) . '</label></p></div>';
				if ( get_option( 'thaven_zones' ) ) {
					echo '<p class="description">' . esc_html__( 'Your THAVEN zones already exist; saving updates them.', 'thaven-core' ) . '</p>';
				}
				break;
			case 4:
				$has = (bool) thaven_demo_product_ids();
				echo '<h2>' . esc_html__( 'Demo content', 'thaven-core' ) . '</h2><p>' . esc_html__( 'Start from the TechHaven sample store: 57 products with pictures and specs, categories, filters, Home, Repair Services, Compare, Wishlist, Deals and Help pages, and menus.', 'thaven-core' ) . '</p>';
				if ( $has ) {
					echo '<p class="th-ok">' . esc_html__( 'The demo is already imported.', 'thaven-core' ) . '</p><input type="hidden" name="import" value="0">';
				} else {
					echo '<p><label><input type="checkbox" name="import" value="1" checked> ' . esc_html__( 'Import the TechHaven demo (takes about a minute)', 'thaven-core' ) . '</label></p>';
				}
				echo '<p class="description">' . esc_html__( 'You can remove it later from THAVEN › Demo content without touching your own products.', 'thaven-core' ) . '</p>';
				break;
			default:
				echo '<h2>' . esc_html__( 'All set', 'thaven-core' ) . '</h2><p>' . esc_html__( 'Your store is configured. Next steps:', 'thaven-core' ) . '</p><ul class="th-recs">';
				echo '<li><a href="' . esc_url( admin_url( 'customize.php' ) ) . '">' . esc_html__( 'Add your logo and colours', 'thaven-core' ) . '</a></li>';
				echo '<li><a href="' . esc_url( admin_url( 'post-new.php?post_type=product' ) ) . '">' . esc_html__( 'Add your first product', 'thaven-core' ) . '</a></li>';
				echo '<li><a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) ) . '">' . esc_html__( 'Connect live payment keys', 'thaven-core' ) . '</a></li>';
				echo '<li><a href="' . esc_url( Thaven_Help::url() ) . '">' . esc_html__( 'Read the Help Center', 'thaven-core' ) . '</a></li></ul>';
				if ( 'yes' === get_option( 'woocommerce_coming_soon' ) ) {
					echo '<p><label><input type="checkbox" name="launch" value="1"> ' . esc_html__( 'Launch the store now (turn off WooCommerce "Coming soon" so visitors can shop)', 'thaven-core' ) . '</label></p>';
				}
		}
	}

	/**
	 * A text field.
	 *
	 * @param string $name        Name.
	 * @param string $label       Label.
	 * @param string $value       Value.
	 * @param string $placeholder Placeholder.
	 * @param string $type        Input type.
	 */
	private static function field( $name, $label, $value, $placeholder = '', $type = 'text' ) {
		printf(
			'<p><label for="th-%1$s"><strong>%2$s</strong></label><br><input class="regular-text" type="%5$s" id="th-%1$s" name="%1$s" value="%3$s" placeholder="%4$s"></p>',
			esc_attr( $name ),
			esc_html( $label ),
			esc_attr( $value ),
			esc_attr( $placeholder ),
			esc_attr( $type )
		);
	}
}
