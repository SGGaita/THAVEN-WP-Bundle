<?php
/**
 * Repairs: the thaven_repair post type, booking with a diagnosis deposit paid through WooCommerce,
 * statuses, quotes and customer notifications.
 *
 * Meta (prefix _th_r_): customer, email, phone, user, device, brand, model, fault, detail, mode,
 * date, status, quote, approved, deposit (paid|due|none), order, note, log.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Repairs.
 */
class Thaven_Repairs {

	const CPT = 'thaven_repair';

	/**
	 * Booking form errors for this request.
	 *
	 * @var array
	 */
	public static $errors = array();

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_booking' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_approve' ) );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'cart_item_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'deposit_price' ), 30 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_item_meta' ), 10, 3 );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'deposit_paid' ) );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'deposit_paid' ) );
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'deposit_paid' ) );
		if ( is_admin() ) {
			add_action( 'add_meta_boxes_' . self::CPT, array( __CLASS__, 'meta_boxes' ) );
			add_action( 'save_post_' . self::CPT, array( __CLASS__, 'save_admin' ), 10, 2 );
			add_filter( 'manage_' . self::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
			add_action( 'manage_' . self::CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		}
	}

	/**
	 * Register the post type.
	 */
	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'               => __( 'Repair jobs', 'thaven-core' ),
					'singular_name'      => __( 'Repair job', 'thaven-core' ),
					'add_new'            => __( 'Add repair job', 'thaven-core' ),
					'add_new_item'       => __( 'Add repair job', 'thaven-core' ),
					'edit_item'          => __( 'Edit repair job', 'thaven-core' ),
					'search_items'       => __( 'Search repair jobs', 'thaven-core' ),
					'not_found'          => __( 'No repair jobs yet.', 'thaven-core' ),
					'all_items'          => __( 'Repair jobs', 'thaven-core' ),
					'menu_name'          => __( 'Repair jobs', 'thaven-core' ),
					'not_found_in_trash' => __( 'No repair jobs in the bin.', 'thaven-core' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'thaven',
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array(
					'edit_post'          => 'manage_woocommerce',
					'read_post'          => 'manage_woocommerce',
					'delete_post'        => 'manage_woocommerce',
					'edit_posts'         => 'manage_woocommerce',
					'edit_others_posts'  => 'manage_woocommerce',
					'publish_posts'      => 'manage_woocommerce',
					'read_private_posts' => 'manage_woocommerce',
					'delete_posts'       => 'manage_woocommerce',
					'create_posts'       => 'manage_woocommerce',
				),
				'map_meta_cap'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'show_in_rest'    => false,
			)
		);
	}

	/**
	 * Repair statuses.
	 *
	 * @return array slug => label
	 */
	public static function statuses() {
		return array(
			'received'   => __( 'Received', 'thaven-core' ),
			'diagnosing' => __( 'Diagnosing', 'thaven-core' ),
			'repairing'  => __( 'Repairing', 'thaven-core' ),
			'ready'      => __( 'Ready for collection', 'thaven-core' ),
			'collected'  => __( 'Collected', 'thaven-core' ),
			'cancelled'  => __( 'Cancelled', 'thaven-core' ),
		);
	}

	/**
	 * Faults offered in the booking form.
	 *
	 * @return string[]
	 */
	public static function faults() {
		return (array) apply_filters(
			'thaven_repair_faults',
			array(
				__( 'Cracked or broken screen', 'thaven-core' ),
				__( "Won't charge / battery", 'thaven-core' ),
				__( 'Keyboard or touchpad not working', 'thaven-core' ),
				__( 'Slow / needs an upgrade', 'thaven-core' ),
				__( "Won't turn on", 'thaven-core' ),
				__( 'Water damage', 'thaven-core' ),
				__( 'Overheating / noisy fan', 'thaven-core' ),
				__( 'Other', 'thaven-core' ),
			)
		);
	}

	/**
	 * Reference shown to customers.
	 *
	 * @param int $id Repair ID.
	 * @return string
	 */
	public static function ref( $id ) {
		return 'RP-' . (int) $id;
	}

	/**
	 * All fields of a repair.
	 *
	 * @param int $id Repair ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::CPT !== $post->post_type ) {
			return null;
		}
		$r = array(
			'id'   => (int) $post->ID,
			'ref'  => self::ref( $post->ID ),
			'date' => get_the_date( '', $post ),
		);
		foreach ( array( 'customer', 'email', 'phone', 'user', 'device', 'brand', 'model', 'fault', 'detail', 'mode', 'when', 'status', 'quote', 'approved', 'deposit', 'order', 'note' ) as $k ) {
			$r[ $k ] = get_post_meta( $post->ID, '_th_r_' . $k, true );
		}
		$r['status'] = isset( self::statuses()[ $r['status'] ] ) ? $r['status'] : 'received';
		$r['quote']  = (float) $r['quote'];
		$r['user']   = (int) $r['user'];
		return $r;
	}

	/**
	 * Create a repair job.
	 *
	 * @param array $d Data.
	 * @return int|WP_Error
	 */
	public static function create( $d ) {
		$id = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'publish',
				'post_title'  => trim( ( isset( $d['brand'] ) ? $d['brand'] : '' ) . ' ' . ( isset( $d['model'] ) ? $d['model'] : '' ) ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$d = wp_parse_args(
			$d,
			array(
				'status'  => 'received',
				'deposit' => 'none',
			)
		);
		foreach ( $d as $k => $v ) {
			update_post_meta( $id, '_th_r_' . sanitize_key( $k ), $v );
		}
		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => self::ref( $id ) . ' · ' . trim( $d['brand'] . ' ' . $d['model'] ),
			)
		);
		self::log( $id, __( 'Booking received.', 'thaven-core' ) );
		/**
		 * A repair was booked.
		 *
		 * @param int   $id Repair ID.
		 * @param array $d  Data.
		 */
		do_action( 'thaven_repair_created', $id, $d );
		return $id;
	}

	/**
	 * Add a line to the job history.
	 *
	 * @param int    $id   Repair ID.
	 * @param string $text Text.
	 */
	public static function log( $id, $text ) {
		$log   = get_post_meta( $id, '_th_r_log', true );
		$log   = is_array( $log ) ? $log : array();
		$log[] = array(
			'time' => time(),
			'text' => $text,
		);
		update_post_meta( $id, '_th_r_log', $log );
	}

	/**
	 * Change status and notify.
	 *
	 * @param int    $id     Repair ID.
	 * @param string $status New status.
	 * @return bool
	 */
	public static function set_status( $id, $status ) {
		$r = self::get( $id );
		if ( ! $r || ! isset( self::statuses()[ $status ] ) || $r['status'] === $status ) {
			return false;
		}
		update_post_meta( $id, '_th_r_status', $status );
		/* translators: %s: status */
		self::log( $id, sprintf( __( 'Status changed to %s.', 'thaven-core' ), self::statuses()[ $status ] ) );
		if ( 'ready' === $status ) {
			self::email_customer(
				$id,
				/* translators: %s: reference */
				sprintf( __( 'Your device is ready for collection (%s)', 'thaven-core' ), $r['ref'] ),
				/* translators: 1: brand and model, 2: store name */
				sprintf( __( "Good news! Your %1\$s is repaired and ready for collection.\n\nBring your booking reference when you come.\n\n%2\$s", 'thaven-core' ), trim( $r['brand'] . ' ' . $r['model'] ), get_bloginfo( 'name' ) )
			);
		}
		do_action( 'thaven_repair_status_changed', $id, $status, $r['status'] );
		return true;
	}

	/**
	 * Set a quote and ask the customer to approve it.
	 *
	 * @param int   $id    Repair ID.
	 * @param float $quote Amount.
	 */
	public static function set_quote( $id, $quote ) {
		$r = self::get( $id );
		if ( ! $r || (float) $quote === (float) $r['quote'] ) {
			return;
		}
		update_post_meta( $id, '_th_r_quote', (float) $quote );
		update_post_meta( $id, '_th_r_approved', 0 );
		if ( $quote > 0 ) {
			/* translators: %s: amount */
			self::log( $id, sprintf( __( 'Quote of %s sent to the customer.', 'thaven-core' ), thaven_price_text( $quote ) ) );
			self::email_customer(
				$id,
				/* translators: %s: reference */
				sprintf( __( 'Your repair quote (%s)', 'thaven-core' ), $r['ref'] ),
				/* translators: 1: device, 2: amount, 3: account link */
				sprintf( __( "We've checked your %1\$s. The repair will cost %2\$s.\n\nApprove the quote here: %3\$s", 'thaven-core' ), trim( $r['brand'] . ' ' . $r['model'] ), thaven_price_text( $quote ), Thaven_Account::repairs_url() )
			);
		}
	}

	/**
	 * Email the customer.
	 *
	 * @param int    $id      Repair ID.
	 * @param string $subject Subject.
	 * @param string $body    Body.
	 */
	public static function email_customer( $id, $subject, $body ) {
		$r = self::get( $id );
		if ( $r && is_email( $r['email'] ) ) {
			wp_mail( $r['email'], $subject, $body );
		}
	}

	/**
	 * Repairs belonging to a user (by account or email).
	 *
	 * @param int $user_id User ID.
	 * @return array[]
	 */
	public static function for_user( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return array();
		}
		$ids = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'OR',
					array(
						'key'   => '_th_r_user',
						'value' => (int) $user_id,
					),
					array(
						'key'   => '_th_r_email',
						'value' => $user->user_email,
					),
				),
			)
		);
		return array_values( array_filter( array_map( array( __CLASS__, 'get' ), $ids ) ) );
	}

	/**
	 * Count open jobs by status.
	 *
	 * @return array status => count
	 */
	public static function counts() {
		$out = array_fill_keys( array_keys( self::statuses() ), 0 );
		$ids = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$s = get_post_meta( $id, '_th_r_status', true );
			if ( isset( $out[ $s ] ) ) {
				++$out[ $s ];
			}
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Booking form
	 * ------------------------------------------------------------------- */

	/**
	 * Deposit amount.
	 *
	 * @return float
	 */
	public static function deposit_amount() {
		return (float) thaven_setting( 'repair_deposit' );
	}

	/**
	 * The hidden virtual product used to take deposits; created on demand.
	 *
	 * @return int Product ID or 0.
	 */
	public static function deposit_product() {
		if ( ! thaven_wc_active() ) {
			return 0;
		}
		$id = (int) get_option( 'thaven_repair_deposit_product' );
		if ( $id && 'product' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
			return $id;
		}
		$p = new WC_Product_Simple();
		$p->set_name( __( 'Repair diagnosis deposit', 'thaven-core' ) );
		$p->set_status( 'publish' );
		$p->set_catalog_visibility( 'hidden' );
		$p->set_virtual( true );
		$p->set_sold_individually( true );
		$p->set_regular_price( (string) self::deposit_amount() );
		$p->set_short_description( __( 'Deducted from your final repair bill.', 'thaven-core' ) );
		$id = $p->save();
		update_option( 'thaven_repair_deposit_product', $id );
		return (int) $id;
	}

	/**
	 * Handle the booking form.
	 */
	public static function handle_booking() {
		if ( empty( $_POST['thaven_repair_book'] ) ) {
			return;
		}
		if ( ! isset( $_POST['thaven_repair_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['thaven_repair_nonce'] ), 'thaven_repair_book' ) ) {
			self::$errors['form'] = __( 'Your session expired. Please submit the form again.', 'thaven-core' );
			return;
		}
		$f = array();
		foreach ( array( 'th_customer', 'th_email', 'th_phone', 'th_device', 'th_brand', 'th_model', 'th_fault', 'th_mode', 'th_when' ) as $k ) {
			$f[ substr( $k, 3 ) ] = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
		}
		$f['detail'] = isset( $_POST['th_detail'] ) ? sanitize_textarea_field( wp_unslash( $_POST['th_detail'] ) ) : '';
		$errors      = self::validate( $f );
		if ( $errors ) {
			self::$errors = $errors;
			return;
		}
		$deposit   = self::deposit_amount();
		$f['user'] = get_current_user_id();
		$f['deposit'] = $deposit > 0 && thaven_wc_active() ? 'due' : 'none';
		$id           = self::create( $f );
		if ( is_wp_error( $id ) ) {
			self::$errors['form'] = $id->get_error_message();
			return;
		}
		self::notify_staff( $id );
		if ( 'due' === $f['deposit'] && function_exists( 'WC' ) && WC()->cart ) {
			$pid = self::deposit_product();
			if ( $pid ) {
				WC()->cart->add_to_cart( $pid, 1, 0, array(), array( 'th_repair_id' => $id ) );
				wp_safe_redirect( wc_get_checkout_url() );
				exit;
			}
		}
		wp_safe_redirect( add_query_arg( 'th_booked', $id, wp_get_referer() ? wp_get_referer() : home_url( '/' ) ) );
		exit;
	}

	/**
	 * Validate booking fields.
	 *
	 * @param array $f Fields.
	 * @return array field => message
	 */
	public static function validate( $f ) {
		$e = array();
		if ( '' === trim( (string) $f['customer'] ) ) {
			$e['customer'] = __( 'Please enter your name.', 'thaven-core' );
		}
		if ( '' === trim( (string) $f['model'] ) ) {
			$e['model'] = __( 'Tell us the model, e.g. Latitude 5490.', 'thaven-core' );
		}
		if ( ! thaven_is_ke_mobile( $f['phone'] ) && ! preg_match( '/^\+?\d[\d\s-]{7,}$/', (string) $f['phone'] ) ) {
			$e['phone'] = __( 'Enter a mobile number we can call or text, e.g. 0712 345 678.', 'thaven-core' );
		}
		if ( '' !== $f['email'] && ! is_email( $f['email'] ) ) {
			$e['email'] = __( 'Check the email address.', 'thaven-core' );
		}
		return $e;
	}

	/**
	 * Email staff about a booking.
	 *
	 * @param int $id Repair ID.
	 */
	public static function notify_staff( $id ) {
		$r  = self::get( $id );
		$to = thaven_setting( 'repair_notify' );
		$to = is_email( $to ) ? $to : get_option( 'admin_email' );
		/* translators: 1: reference, 2: device */
		$subject = sprintf( __( 'New repair booking %1$s: %2$s', 'thaven-core' ), $r['ref'], trim( $r['brand'] . ' ' . $r['model'] ) );
		$body    = sprintf( "%s\n%s · %s\n%s\n\n%s: %s\n%s: %s\n\n%s", $r['customer'], $r['phone'], $r['email'], $r['mode'], __( 'Fault', 'thaven-core' ), $r['fault'], __( 'Details', 'thaven-core' ), $r['detail'], admin_url( 'post.php?post=' . $id . '&action=edit' ) );
		wp_mail( $to, $subject, $body );
	}

	/**
	 * Customer approves a quote from My account.
	 */
	public static function handle_approve() {
		if ( empty( $_POST['thaven_approve_quote'] ) || ! is_user_logged_in() ) {
			return;
		}
		$id = absint( $_POST['thaven_approve_quote'] );
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'thaven_approve_' . $id ) ) {
			return;
		}
		$r = self::get( $id );
		if ( ! $r || ! self::owned_by( $r, get_current_user_id() ) ) {
			return;
		}
		update_post_meta( $id, '_th_r_approved', 1 );
		self::log( $id, __( 'Customer approved the quote.', 'thaven-core' ) );
		if ( in_array( $r['status'], array( 'received', 'diagnosing' ), true ) ) {
			self::set_status( $id, 'repairing' );
		}
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( __( 'Thanks! Your quote is approved and the technician has been notified.', 'thaven-core' ) );
		}
		wp_safe_redirect( Thaven_Account::repairs_url() );
		exit;
	}

	/**
	 * Does a repair belong to this user?
	 *
	 * @param array $r       Repair.
	 * @param int   $user_id User.
	 * @return bool
	 */
	public static function owned_by( $r, $user_id ) {
		$user = get_userdata( $user_id );
		return $user && ( (int) $r['user'] === (int) $user_id || ( $r['email'] && strtolower( $r['email'] ) === strtolower( $user->user_email ) ) );
	}

	/* ---------------------------------------------------------------------
	 * Deposit through WooCommerce
	 * ------------------------------------------------------------------- */

	/**
	 * Show the repair reference in the cart.
	 *
	 * @param array $data Data.
	 * @param array $item Item.
	 * @return array
	 */
	public static function cart_item_data( $data, $item ) {
		if ( ! empty( $item['th_repair_id'] ) ) {
			$data[] = array(
				'key'   => __( 'Repair booking', 'thaven-core' ),
				'value' => self::ref( $item['th_repair_id'] ),
			);
		}
		return $data;
	}

	/**
	 * Keep the deposit price in step with the setting.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function deposit_price( $cart ) {
		foreach ( $cart->get_cart() as $item ) {
			if ( ! empty( $item['th_repair_id'] ) ) {
				$item['data']->set_price( self::deposit_amount() );
			}
		}
	}

	/**
	 * Link the order item to the repair.
	 *
	 * @param WC_Order_Item_Product $order_item Order item.
	 * @param string                $key        Cart key.
	 * @param array                 $values     Cart item.
	 */
	public static function order_item_meta( $order_item, $key, $values ) {
		unset( $key );
		if ( ! empty( $values['th_repair_id'] ) ) {
			$order_item->add_meta_data( '_th_repair_id', (int) $values['th_repair_id'], true );
			$order_item->add_meta_data( __( 'Repair booking', 'thaven-core' ), self::ref( $values['th_repair_id'] ), true );
		}
	}

	/**
	 * Mark deposits as paid when the order is paid.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function deposit_paid( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		foreach ( $order->get_items() as $item ) {
			$rid = (int) $item->get_meta( '_th_repair_id' );
			if ( $rid && self::get( $rid ) && 'paid' !== get_post_meta( $rid, '_th_r_deposit', true ) ) {
				update_post_meta( $rid, '_th_r_deposit', 'paid' );
				update_post_meta( $rid, '_th_r_order', $order->get_id() );
				if ( ! get_post_meta( $rid, '_th_r_user', true ) && $order->get_customer_id() ) {
					update_post_meta( $rid, '_th_r_user', $order->get_customer_id() );
				}
				if ( ! get_post_meta( $rid, '_th_r_email', true ) ) {
					update_post_meta( $rid, '_th_r_email', $order->get_billing_email() );
				}
				/* translators: %s: order number */
				self::log( $rid, sprintf( __( 'Deposit paid (order #%s).', 'thaven-core' ), $order->get_order_number() ) );
			}
		}
	}

	/* ---------------------------------------------------------------------
	 * Admin edit screen
	 * ------------------------------------------------------------------- */

	/**
	 * Meta boxes.
	 */
	public static function meta_boxes() {
		add_meta_box( 'thaven-repair', __( 'Repair details', 'thaven-core' ), array( __CLASS__, 'box_details' ), self::CPT, 'normal', 'high' );
		add_meta_box( 'thaven-repair-status', __( 'Status & quote', 'thaven-core' ), array( __CLASS__, 'box_status' ), self::CPT, 'side', 'high' );
		add_meta_box( 'thaven-repair-log', __( 'History', 'thaven-core' ), array( __CLASS__, 'box_log' ), self::CPT, 'side', 'default' );
	}

	/**
	 * Details box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function box_details( $post ) {
		$r = self::get( $post->ID );
		$r = $r ? $r : array();
		wp_nonce_field( 'thaven_repair_admin', 'thaven_repair_admin_nonce' );
		$fields = array(
			'customer' => __( 'Customer name', 'thaven-core' ),
			'phone'    => __( 'Phone', 'thaven-core' ),
			'email'    => __( 'Email', 'thaven-core' ),
			'device'   => __( 'Device', 'thaven-core' ),
			'brand'    => __( 'Brand', 'thaven-core' ),
			'model'    => __( 'Model', 'thaven-core' ),
			'fault'    => __( 'Fault', 'thaven-core' ),
			'mode'     => __( 'Drop-off or pickup', 'thaven-core' ),
			'when'     => __( 'Preferred date', 'thaven-core' ),
		);
		echo '<div class="th-grid2">';
		foreach ( $fields as $k => $label ) {
			echo '<p><label for="th-r-' . esc_attr( $k ) . '"><strong>' . esc_html( $label ) . '</strong></label><br><input class="widefat" type="text" id="th-r-' . esc_attr( $k ) . '" name="th_r[' . esc_attr( $k ) . ']" value="' . esc_attr( isset( $r[ $k ] ) ? $r[ $k ] : '' ) . '"></p>';
		}
		echo '</div><p><label for="th-r-detail"><strong>' . esc_html__( 'Problem description', 'thaven-core' ) . '</strong></label><textarea class="widefat" rows="3" id="th-r-detail" name="th_r[detail]">' . esc_textarea( isset( $r['detail'] ) ? $r['detail'] : '' ) . '</textarea></p>';
		echo '<p><label for="th-r-note"><strong>' . esc_html__( 'Note to customer', 'thaven-core' ) . '</strong></label><textarea class="widefat" rows="2" id="th-r-note" name="th_r[note]" placeholder="' . esc_attr__( 'e.g. Replacing the 14" FHD panel. Ready by Thursday.', 'thaven-core' ) . '">' . esc_textarea( isset( $r['note'] ) ? $r['note'] : '' ) . '</textarea><span class="description">' . esc_html__( 'Shown in the customer\'s My account › Repairs.', 'thaven-core' ) . '</span></p>';
		if ( ! empty( $r['order'] ) ) {
			$o = wc_get_order( (int) $r['order'] );
			if ( $o ) {
				/* translators: %s: order link */
				echo '<p>' . wp_kses_post( sprintf( __( 'Deposit paid in order %s.', 'thaven-core' ), '<a href="' . esc_url( $o->get_edit_order_url() ) . '">#' . esc_html( $o->get_order_number() ) . '</a>' ) ) . '</p>';
			}
		}
	}

	/**
	 * Status box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function box_status( $post ) {
		$r = self::get( $post->ID );
		$s = $r ? $r['status'] : 'received';
		echo '<p><label for="th-r-status"><strong>' . esc_html__( 'Status', 'thaven-core' ) . '</strong></label><select class="widefat" id="th-r-status" name="th_r_status">';
		foreach ( self::statuses() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $s, $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p><p><label for="th-r-quote"><strong>' . esc_html__( 'Quote', 'thaven-core' ) . '</strong> (' . esc_html( get_woocommerce_currency_symbol() ) . ')</label><input class="widefat" type="number" min="0" step="50" id="th-r-quote" name="th_r_quote" value="' . esc_attr( $r && $r['quote'] ? (string) $r['quote'] : '' ) . '"></p>';
		if ( $r && $r['quote'] ) {
			echo '<p>' . ( $r['approved'] ? '<span class="th-pill th-pill--ok">' . esc_html__( 'Quote approved', 'thaven-core' ) . '</span>' : '<span class="th-pill th-pill--warn">' . esc_html__( 'Waiting for approval', 'thaven-core' ) . '</span>' ) . '</p>';
		}
		$dep = $r ? $r['deposit'] : 'none';
		$map = array(
			'paid' => __( 'Deposit paid', 'thaven-core' ),
			'due'  => __( 'Deposit not paid yet', 'thaven-core' ),
			'none' => __( 'No deposit', 'thaven-core' ),
		);
		echo '<p class="description">' . esc_html( isset( $map[ $dep ] ) ? $map[ $dep ] : $map['none'] ) . '</p>';
		echo '<p class="description">' . esc_html__( 'Setting "Ready for collection" emails the customer. Setting a quote asks them to approve it.', 'thaven-core' ) . '</p>';
	}

	/**
	 * History box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function box_log( $post ) {
		$log = get_post_meta( $post->ID, '_th_r_log', true );
		if ( ! is_array( $log ) || ! $log ) {
			echo '<p class="description">' . esc_html__( 'Nothing yet.', 'thaven-core' ) . '</p>';
			return;
		}
		echo '<ul class="th-log">';
		foreach ( array_reverse( $log ) as $l ) {
			echo '<li><time>' . esc_html( wp_date( get_option( 'date_format' ) . ' H:i', (int) $l['time'] ) ) . '</time> ' . esc_html( $l['text'] ) . '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Save from the edit screen.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save_admin( $post_id, $post ) {
		unset( $post );
		if ( ! isset( $_POST['thaven_repair_admin_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['thaven_repair_admin_nonce'] ), 'thaven_repair_admin' ) || ! current_user_can( 'manage_woocommerce' ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field below.
		$in = isset( $_POST['th_r'] ) && is_array( $_POST['th_r'] ) ? wp_unslash( $_POST['th_r'] ) : array();
		foreach ( array( 'customer', 'phone', 'email', 'device', 'brand', 'model', 'fault', 'mode', 'when' ) as $k ) {
			if ( isset( $in[ $k ] ) ) {
				update_post_meta( $post_id, '_th_r_' . $k, sanitize_text_field( $in[ $k ] ) );
			}
		}
		foreach ( array( 'detail', 'note' ) as $k ) {
			if ( isset( $in[ $k ] ) ) {
				update_post_meta( $post_id, '_th_r_' . $k, sanitize_textarea_field( $in[ $k ] ) );
			}
		}
		if ( ! get_post_meta( $post_id, '_th_r_status', true ) ) {
			update_post_meta( $post_id, '_th_r_status', 'received' );
			update_post_meta( $post_id, '_th_r_deposit', 'none' );
		}
		if ( isset( $_POST['th_r_quote'] ) ) {
			self::set_quote( $post_id, (float) $_POST['th_r_quote'] );
		}
		if ( isset( $_POST['th_r_status'] ) ) {
			self::set_status( $post_id, sanitize_key( $_POST['th_r_status'] ) );
		}
	}

	/**
	 * List columns.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function columns( $cols ) {
		return array(
			'cb'          => isset( $cols['cb'] ) ? $cols['cb'] : '',
			'title'       => __( 'Job', 'thaven-core' ),
			'th_customer' => __( 'Customer', 'thaven-core' ),
			'th_fault'    => __( 'Fault', 'thaven-core' ),
			'th_status'   => __( 'Status', 'thaven-core' ),
			'th_quote'    => __( 'Quote', 'thaven-core' ),
			'date'        => __( 'Booked', 'thaven-core' ),
		);
	}

	/**
	 * Column values.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Post ID.
	 */
	public static function column( $col, $post_id ) {
		$r = self::get( $post_id );
		if ( ! $r ) {
			return;
		}
		switch ( $col ) {
			case 'th_customer':
				echo esc_html( $r['customer'] ) . '<br><small>' . esc_html( $r['phone'] ) . '</small>';
				break;
			case 'th_fault':
				echo esc_html( $r['fault'] ) . '<br><small>' . esc_html( $r['mode'] ) . '</small>';
				break;
			case 'th_status':
				echo '<span class="th-pill th-pill--' . esc_attr( $r['status'] ) . '">' . esc_html( self::statuses()[ $r['status'] ] ) . '</span>';
				if ( 'due' === $r['deposit'] ) {
					echo '<br><small class="th-warn">' . esc_html__( 'Deposit unpaid', 'thaven-core' ) . '</small>';
				}
				break;
			case 'th_quote':
				echo $r['quote'] ? wp_kses_post( wc_price( $r['quote'] ) ) . ( $r['approved'] ? ' ✓' : '' ) : '—';
				break;
		}
	}
}
