<?php
/**
 * Repair booking form ([thaven_repair_form]).
 *
 * Copy to yourtheme/thaven-core/repair-form.php to change it.
 *
 * @package THAVEN
 * @var array $thaven errors (field => message), booked (repair array or null).
 */

defined( 'ABSPATH' ) || exit;

$errors  = $thaven['errors'];
$booked  = $thaven['booked'];
$deposit = Thaven_Repairs::deposit_amount();
$user    = wp_get_current_user();
// phpcs:disable WordPress.Security.NonceVerification.Missing -- repopulating the form after a failed, nonce-checked submit.
$val = function ( $k, $fallback = '' ) {
	return isset( $_POST[ 'th_' . $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'th_' . $k ] ) ) : $fallback;
};
// phpcs:enable
$err = function ( $k ) use ( $errors ) {
	return isset( $errors[ $k ] ) ? '<span class="th-field__err" role="alert">' . esc_html( $errors[ $k ] ) . '</span>' : '';
};
if ( $booked ) :
	?>
	<div class="th-booked th-card">
		<?php echo thaven_icon( 'check', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<h2>
			<?php
			/* translators: %s: reference */
			printf( esc_html__( 'Repair %s is booked', 'thaven-core' ), esc_html( $booked['ref'] ) );
			?>
		</h2>
		<p><?php esc_html_e( "We'll call you to confirm. You can follow progress in My account › Repairs.", 'thaven-core' ); ?></p>
	</div>
	<?php
	return;
endif;
?>
<form class="th-repair-form" method="post" novalidate>
	<?php wp_nonce_field( 'thaven_repair_book', 'thaven_repair_nonce' ); ?>
	<input type="hidden" name="thaven_repair_book" value="1">
	<?php if ( isset( $errors['form'] ) ) : ?>
		<p class="th-notice th-notice--error" role="alert"><?php echo esc_html( $errors['form'] ); ?></p>
	<?php elseif ( $errors ) : ?>
		<p class="th-notice th-notice--error" role="alert"><?php esc_html_e( 'Please check the highlighted fields.', 'thaven-core' ); ?></p>
	<?php endif; ?>
	<div class="th-repair-form__main">
		<fieldset class="th-card">
			<legend><span class="th-step">1</span> <?php esc_html_e( 'Your device', 'thaven-core' ); ?></legend>
			<div class="th-grid2">
				<label class="th-field"><?php esc_html_e( 'Device', 'thaven-core' ); ?>
					<select name="th_device">
						<?php foreach ( array( __( 'Laptop', 'thaven-core' ), __( 'Desktop', 'thaven-core' ), __( 'Phone', 'thaven-core' ), __( 'Tablet', 'thaven-core' ) ) as $d ) : ?>
							<option <?php selected( $val( 'device' ), $d ); ?>><?php echo esc_html( $d ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="th-field"><?php esc_html_e( 'Brand', 'thaven-core' ); ?>
					<select name="th_brand">
						<?php foreach ( array( 'Dell', 'HP', 'Lenovo', 'Apple', 'Asus', 'Acer', 'Microsoft', __( 'Other', 'thaven-core' ) ) as $b ) : ?>
							<option <?php selected( $val( 'brand' ), $b ); ?>><?php echo esc_html( $b ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="th-field<?php echo isset( $errors['model'] ) ? ' has-error' : ''; ?>"><?php esc_html_e( 'Model', 'thaven-core' ); ?>
					<input type="text" name="th_model" value="<?php echo esc_attr( $val( 'model' ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. Latitude 5490', 'thaven-core' ); ?>" required>
					<?php echo $err( 'model' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</label>
				<label class="th-field"><?php esc_html_e( 'Fault', 'thaven-core' ); ?>
					<select name="th_fault">
						<?php foreach ( Thaven_Repairs::faults() as $f ) : ?>
							<option <?php selected( $val( 'fault' ), $f ); ?>><?php echo esc_html( $f ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<label class="th-field"><?php esc_html_e( 'Describe the problem', 'thaven-core' ); ?>
				<?php // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>
				<textarea name="th_detail" rows="3" placeholder="<?php esc_attr_e( 'What happened, and when did it start?', 'thaven-core' ); ?>"><?php echo isset( $_POST['th_detail'] ) ? esc_textarea( sanitize_textarea_field( wp_unslash( $_POST['th_detail'] ) ) ) : ''; ?></textarea>
			</label>
		</fieldset>
		<fieldset class="th-card">
			<legend><span class="th-step">2</span> <?php esc_html_e( 'Drop-off or pickup', 'thaven-core' ); ?></legend>
			<div class="th-grid2">
				<?php
				$fee   = (float) thaven_setting( 'repair_pickup_fee' );
				$modes = array(
					__( 'Drop-off', 'thaven-core' ) => array( __( "I'll bring it to the shop", 'thaven-core' ), __( 'Free', 'thaven-core' ) ),
					__( 'Pickup', 'thaven-core' )   => array( __( 'Collect it from me', 'thaven-core' ), $fee > 0 ? thaven_price_text( $fee ) : __( 'Free', 'thaven-core' ) ),
				);
				$cur   = $val( 'mode', __( 'Drop-off', 'thaven-core' ) );
				foreach ( $modes as $m => $info ) :
					?>
					<label class="th-radio th-radio--card"><input type="radio" name="th_mode" value="<?php echo esc_attr( $m ); ?>" <?php checked( $cur, $m ); ?>> <span><b><?php echo esc_html( $m ); ?></b><small><?php echo esc_html( $info[0] ); ?></small></span><b><?php echo esc_html( $info[1] ); ?></b></label>
				<?php endforeach; ?>
				<label class="th-field"><?php esc_html_e( 'Preferred date', 'thaven-core' ); ?>
					<input type="date" name="th_when" value="<?php echo esc_attr( $val( 'when', wp_date( 'Y-m-d', time() + DAY_IN_SECONDS ) ) ); ?>">
				</label>
			</div>
		</fieldset>
		<fieldset class="th-card">
			<legend><span class="th-step">3</span> <?php esc_html_e( 'Your details', 'thaven-core' ); ?></legend>
			<div class="th-grid2">
				<label class="th-field<?php echo isset( $errors['customer'] ) ? ' has-error' : ''; ?>"><?php esc_html_e( 'Full name', 'thaven-core' ); ?>
					<input type="text" name="th_customer" autocomplete="name" value="<?php echo esc_attr( $val( 'customer', $user->exists() ? $user->display_name : '' ) ); ?>" required>
					<?php echo $err( 'customer' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</label>
				<label class="th-field<?php echo isset( $errors['phone'] ) ? ' has-error' : ''; ?>"><?php esc_html_e( 'Mobile number', 'thaven-core' ); ?>
					<input type="tel" name="th_phone" autocomplete="tel" inputmode="tel" value="<?php echo esc_attr( $val( 'phone', $user->exists() ? get_user_meta( $user->ID, 'billing_phone', true ) : '' ) ); ?>" placeholder="07XX XXX XXX" required>
					<?php echo $err( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</label>
				<label class="th-field<?php echo isset( $errors['email'] ) ? ' has-error' : ''; ?>"><?php esc_html_e( 'Email (for updates)', 'thaven-core' ); ?>
					<input type="email" name="th_email" autocomplete="email" value="<?php echo esc_attr( $val( 'email', $user->exists() ? $user->user_email : '' ) ); ?>">
					<?php echo $err( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</label>
			</div>
		</fieldset>
	</div>
	<aside class="th-card th-repair-form__side">
		<h3><?php esc_html_e( 'Diagnosis deposit', 'thaven-core' ); ?></h3>
		<?php if ( $deposit > 0 ) : ?>
			<p class="th-repair-form__amount"><span><?php esc_html_e( 'Pay now', 'thaven-core' ); ?></span><b><?php echo wp_kses_post( wc_price( $deposit ) ); ?></b></p>
			<p class="th-muted"><?php esc_html_e( "Deducted from your final repair bill. We'll send a quote before any work starts.", 'thaven-core' ); ?></p>
			<button type="submit" class="th-btn th-btn--primary"><?php esc_html_e( 'Book & pay deposit', 'thaven-core' ); ?></button>
		<?php else : ?>
			<p class="th-muted"><?php esc_html_e( "No deposit needed. We'll send a quote before any work starts.", 'thaven-core' ); ?></p>
			<button type="submit" class="th-btn th-btn--primary"><?php esc_html_e( 'Book repair', 'thaven-core' ); ?></button>
		<?php endif; ?>
		<?php echo Thaven_WhatsApp::button( Thaven_WhatsApp::greeting() . __( "I'd like to talk to a technician first.", 'thaven-core' ), __( 'Ask a technician first', 'thaven-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</aside>
</form>
