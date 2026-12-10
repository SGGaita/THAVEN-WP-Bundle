<?php
/**
 * Order tracking timeline (My account › View order, and the Thank you page).
 *
 * Copy to yourtheme/thaven-core/order-tracking.php to change it.
 *
 * @package THAVEN
 * @var array $thaven order (WC_Order).
 */

defined( 'ABSPATH' ) || exit;

$order = $thaven['order'];
$step  = Thaven_Orders::step( $order );
$rider = $order->get_meta( '_th_rider' );
?>
<section class="th-track">
	<h2 class="th-track__title"><?php esc_html_e( 'Order progress', 'thaven-core' ); ?></h2>
	<?php if ( $step < 0 ) : ?>
		<p class="th-track__note">
			<?php
			/* translators: %s: order status */
			printf( esc_html__( 'This order is %s.', 'thaven-core' ), esc_html( strtolower( wc_get_order_status_name( $order->get_status() ) ) ) );
			?>
		</p>
	<?php else : ?>
		<?php echo Thaven_Orders::timeline( Thaven_Orders::steps(), $step ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php if ( 3 === $step ) : ?>
			<div class="th-eta">
				<?php echo thaven_icon( 'truck', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span>
					<?php
					if ( 'pickup' === Thaven_Orders::delivery_type( $order ) ) {
						esc_html_e( 'Ready for pickup at our store.', 'thaven-core' );
					} elseif ( $rider ) {
						/* translators: %s: rider */
						printf( esc_html__( 'Out for delivery with %s.', 'thaven-core' ), esc_html( $rider ) );
					} else {
						esc_html_e( 'Out for delivery today.', 'thaven-core' );
					}
					?>
				</span>
			</div>
		<?php elseif ( 4 === $step ) : ?>
			<div class="th-eta"><?php echo thaven_icon( 'check', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Delivered. Your warranty starts from the delivery date.', 'thaven-core' ); ?></span></div>
		<?php endif; ?>
	<?php endif; ?>
	<?php if ( thaven_wa_url() ) : ?>
		<p><?php echo Thaven_WhatsApp::button( Thaven_WhatsApp::greeting() . sprintf( /* translators: %s: order number */ __( 'I have a question about order #%s.', 'thaven-core' ), $order->get_order_number() ), __( 'Ask about this order', 'thaven-core' ), 'th-btn--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
	<?php endif; ?>
</section>
