<?php
/**
 * My account › Repairs.
 *
 * Copy to yourtheme/thaven-core/account-repairs.php to change it.
 *
 * @package THAVEN
 * @var array $thaven repairs (array of repair arrays).
 */

defined( 'ABSPATH' ) || exit;

$repairs  = $thaven['repairs'];
$book_url = thaven_setting( 'repairs_page' ) ? get_permalink( (int) thaven_setting( 'repairs_page' ) ) : '';
$steps    = array_slice( array_values( Thaven_Repairs::statuses() ), 0, 4 );
$order    = array_keys( Thaven_Repairs::statuses() );
?>
<div class="th-repairs">
	<?php if ( $book_url ) : ?>
		<p><a class="th-btn th-btn--primary th-btn--sm" href="<?php echo esc_url( $book_url ); ?>"><?php esc_html_e( 'Book a repair', 'thaven-core' ); ?></a></p>
	<?php endif; ?>
	<?php if ( ! $repairs ) : ?>
		<p class="th-empty"><?php esc_html_e( 'You have no repairs with us yet.', 'thaven-core' ); ?></p>
	<?php endif; ?>
	<?php foreach ( $repairs as $r ) : ?>
		<?php $at = min( 3, (int) array_search( $r['status'], $order, true ) ); ?>
		<article class="th-repair">
			<header class="th-repair__head">
				<b><?php echo esc_html( $r['ref'] . ' · ' . trim( $r['brand'] . ' ' . $r['model'] ) ); ?></b>
				<span class="th-muted"><?php echo esc_html( $r['fault'] . ' · ' . $r['mode'] . ' · ' . $r['date'] ); ?></span>
				<span class="th-repair__quote">
					<?php
					if ( $r['quote'] ) {
						/* translators: %s: amount */
						echo wp_kses_post( sprintf( __( 'Quote %s', 'thaven-core' ), wc_price( $r['quote'] ) ) );
					} else {
						esc_html_e( 'Quote pending', 'thaven-core' );
					}
					?>
				</span>
			</header>
			<?php if ( 'cancelled' === $r['status'] ) : ?>
				<p><?php esc_html_e( 'This repair was cancelled.', 'thaven-core' ); ?></p>
			<?php else : ?>
				<?php echo Thaven_Orders::timeline( $steps, $at ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php endif; ?>
			<?php if ( $r['note'] ) : ?>
				<p class="th-repair__note"><b><?php esc_html_e( 'Technician:', 'thaven-core' ); ?></b> <?php echo esc_html( $r['note'] ); ?></p>
			<?php endif; ?>
			<?php if ( 'ready' === $r['status'] ) : ?>
				<div class="th-eta"><?php echo thaven_icon( 'check', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><b><?php esc_html_e( 'Ready for collection.', 'thaven-core' ); ?></b> <?php esc_html_e( 'Bring your booking reference.', 'thaven-core' ); ?></span></div>
			<?php endif; ?>
			<div class="th-repair__actions">
				<?php if ( $r['quote'] && ! $r['approved'] && ! in_array( $r['status'], array( 'collected', 'cancelled' ), true ) ) : ?>
					<form method="post">
						<?php wp_nonce_field( 'thaven_approve_' . $r['id'] ); ?>
						<input type="hidden" name="thaven_approve_quote" value="<?php echo (int) $r['id']; ?>">
						<button type="submit" class="th-btn th-btn--primary th-btn--sm">
							<?php
							/* translators: %s: amount */
							echo esc_html( sprintf( __( 'Approve quote %s', 'thaven-core' ), thaven_price_text( $r['quote'] ) ) );
							?>
						</button>
					</form>
				<?php endif; ?>
				<?php if ( 'due' === $r['deposit'] ) : ?>
					<span class="th-badge th-badge--low"><?php esc_html_e( 'Deposit not paid yet', 'thaven-core' ); ?></span>
				<?php endif; ?>
				<?php echo Thaven_WhatsApp::button( Thaven_WhatsApp::greeting() . sprintf( /* translators: %s: reference */ __( "I'd like an update on repair %s.", 'thaven-core' ), $r['ref'] ), __( 'WhatsApp technician', 'thaven-core' ), 'th-btn--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</article>
	<?php endforeach; ?>
</div>
