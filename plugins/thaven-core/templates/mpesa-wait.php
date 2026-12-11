<?php
/**
 * "Check your phone" panel on the order received page (M-Pesa).
 *
 * Copy to yourtheme/thaven-core/mpesa-wait.php to change it.
 *
 * @package ThavenCore
 * @var array $thaven order, status, amount, pay.
 */

defined( 'ABSPATH' ) || exit;

$th_order = $thaven['order'];
$th_st    = $thaven['status'];
$th_state = $th_st['state'];
?>
<section class="th-mpesa" data-th-mpesa data-order="<?php echo esc_attr( (string) $th_order->get_id() ); ?>" data-key="<?php echo esc_attr( $th_order->get_order_key() ); ?>" data-state="<?php echo esc_attr( $th_state ); ?>" data-left="<?php echo esc_attr( (string) $th_st['left'] ); ?>" data-timeout="<?php echo esc_attr( (string) $th_st['timeout'] ); ?>" aria-live="polite">
	<div class="th-mpesa__wait" <?php echo in_array( $th_state, array( 'waiting', 'new' ), true ) ? '' : 'hidden'; ?>>
		<div class="th-mpesa__ring" aria-hidden="true">
			<svg viewBox="0 0 64 64"><circle cx="32" cy="32" r="28" class="th-mpesa__track"/><circle cx="32" cy="32" r="28" class="th-mpesa__arc" data-th-mpesa-arc/></svg>
			<b data-th-mpesa-count><?php echo esc_html( (string) $th_st['left'] ); ?></b>
		</div>
		<div class="th-mpesa__text">
			<h2><?php esc_html_e( 'Check your phone', 'thaven-core' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: 1: masked phone, 2: amount */
					esc_html__( 'We sent an M-Pesa prompt to %1$s. Enter your M-Pesa PIN to pay %2$s.', 'thaven-core' ),
					'<strong>' . esc_html( $th_st['phone'] ) . '</strong>',
					wp_kses_post( $thaven['amount'] )
				);
				?>
			</p>
			<p class="th-mpesa__small"><?php esc_html_e( 'Keep this page open. It updates by itself when the payment arrives.', 'thaven-core' ); ?></p>
			<?php if ( $th_st['demo'] ) : ?>
				<p class="th-mpesa__demo"><?php esc_html_e( 'Demo mode: no money moves. The payment is approved in a few seconds.', 'thaven-core' ); ?></p>
			<?php endif; ?>
		</div>
	</div>

	<div class="th-mpesa__done" <?php echo 'paid' === $th_state ? '' : 'hidden'; ?>>
		<span class="th-mpesa__icon th-mpesa__icon--ok" aria-hidden="true"><?php echo thaven_icon( 'check', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<div class="th-mpesa__text">
			<h2><?php esc_html_e( 'Payment received', 'thaven-core' ); ?></h2>
			<p data-th-mpesa-receipt><?php echo $th_st['receipt'] ? esc_html( sprintf( /* translators: %s: receipt */ __( 'M-Pesa receipt %s', 'thaven-core' ), $th_st['receipt'] ) ) : esc_html__( 'Thank you. We are preparing your order.', 'thaven-core' ); ?></p>
		</div>
	</div>

	<div class="th-mpesa__fail" <?php echo in_array( $th_state, array( 'failed', 'cancelled', 'timeout' ), true ) ? '' : 'hidden'; ?>>
		<span class="th-mpesa__icon th-mpesa__icon--warn" aria-hidden="true">!</span>
		<div class="th-mpesa__text">
			<h2 data-th-mpesa-fail-title><?php echo 'timeout' === $th_state ? esc_html__( 'We have not heard from M-Pesa yet', 'thaven-core' ) : esc_html__( 'Payment not completed', 'thaven-core' ); ?></h2>
			<p data-th-mpesa-fail-text><?php echo esc_html( $th_st['message'] ? $th_st['message'] : __( 'If you did not get the prompt, send it again or choose another way to pay. Your order is saved.', 'thaven-core' ) ); ?></p>
			<div class="th-mpesa__actions">
				<button type="button" class="th-btn th-btn--primary" data-th-mpesa-retry <?php echo $th_st['can_retry'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Send the prompt again', 'thaven-core' ); ?></button>
				<a class="th-btn th-btn--line" href="<?php echo esc_url( $thaven['pay'] ); ?>"><?php esc_html_e( 'Pay another way', 'thaven-core' ); ?></a>
			</div>
			<p class="th-mpesa__small" data-th-mpesa-msg role="status"></p>
		</div>
	</div>
</section>
