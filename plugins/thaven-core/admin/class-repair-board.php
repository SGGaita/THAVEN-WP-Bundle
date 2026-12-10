<?php
/**
 * THAVEN › Repair board: open jobs in a column per status, with move buttons and quotes.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Repair board.
 */
class Thaven_Repair_Board {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_post_thaven_repair_move', array( __CLASS__, 'move' ) );
		add_action( 'admin_post_thaven_repair_quote', array( __CLASS__, 'quote' ) );
	}

	/**
	 * Board URL.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=thaven-repair-board' );
	}

	/**
	 * Move a job.
	 */
	public static function move() {
		$id = isset( $_POST['repair'] ) ? absint( $_POST['repair'] ) : 0;
		check_admin_referer( 'thaven_repair_move_' . $id );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'thaven-core' ) );
		}
		$to = isset( $_POST['to'] ) ? sanitize_key( $_POST['to'] ) : '';
		$ok = Thaven_Repairs::set_status( $id, $to );
		wp_safe_redirect( add_query_arg( $ok ? array( 'moved' => $id ) : array(), self::url() ) . '#th-job-' . $id );
		exit;
	}

	/**
	 * Save a quote.
	 */
	public static function quote() {
		$id = isset( $_POST['repair'] ) ? absint( $_POST['repair'] ) : 0;
		check_admin_referer( 'thaven_repair_quote_' . $id );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'thaven-core' ) );
		}
		Thaven_Repairs::set_quote( $id, isset( $_POST['quote'] ) ? (float) $_POST['quote'] : 0 );
		wp_safe_redirect( add_query_arg( 'quoted', $id, self::url() ) . '#th-job-' . $id );
		exit;
	}

	/**
	 * Render.
	 */
	public static function page() {
		$statuses = Thaven_Repairs::statuses();
		unset( $statuses['cancelled'] );
		$keys = array_keys( $statuses );
		$ids  = get_posts(
			array(
				'post_type'      => Thaven_Repairs::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'date_query'     => array( array( 'after' => '-120 days' ) ),
			)
		);
		$cols = array_fill_keys( $keys, array() );
		foreach ( $ids as $id ) {
			$r = Thaven_Repairs::get( $id );
			if ( $r && isset( $cols[ $r['status'] ] ) ) {
				$cols[ $r['status'] ][] = $r;
			}
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$moved = isset( $_GET['moved'] ) ? absint( $_GET['moved'] ) : 0;
		?>
		<div class="wrap th-admin">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Repair board', 'thaven-core' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=thaven_repair' ) ); ?>"><?php esc_html_e( 'Add repair job', 'thaven-core' ); ?></a>
			<hr class="wp-header-end">
			<?php if ( $moved ) : ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					$r = Thaven_Repairs::get( $moved );
					/* translators: 1: reference, 2: status */
					echo esc_html( $r ? sprintf( __( '%1$s moved to %2$s.', 'thaven-core' ), $r['ref'], Thaven_Repairs::statuses()[ $r['status'] ] ) : '' );
					if ( $r && 'ready' === $r['status'] ) {
						echo ' ' . esc_html__( 'The customer was emailed.', 'thaven-core' );
					}
					?>
				</p></div>
			<?php endif; ?>
			<div class="th-board">
				<?php foreach ( $statuses as $s => $label ) : ?>
					<?php $i = array_search( $s, $keys, true ); ?>
					<section class="th-board__col" aria-label="<?php echo esc_attr( $label ); ?>">
						<h2><span><?php echo esc_html( $label ); ?></span><span class="th-board__n"><?php echo (int) count( $cols[ $s ] ); ?></span></h2>
						<?php if ( ! $cols[ $s ] ) : ?>
							<p class="th-board__empty"><?php esc_html_e( 'No jobs', 'thaven-core' ); ?></p>
						<?php endif; ?>
						<?php foreach ( $cols[ $s ] as $r ) : ?>
							<article class="th-job" id="th-job-<?php echo (int) $r['id']; ?>">
								<header><a href="<?php echo esc_url( get_edit_post_link( $r['id'] ) ); ?>"><b><?php echo esc_html( $r['ref'] ); ?></b></a><?php echo 'due' === $r['deposit'] ? '<span class="th-pill th-pill--warn">' . esc_html__( 'Deposit unpaid', 'thaven-core' ) . '</span>' : ''; ?></header>
								<div class="th-job__dev"><?php echo esc_html( trim( $r['brand'] . ' ' . $r['model'] ) ); ?></div>
								<div class="th-job__meta"><?php echo esc_html( $r['fault'] ); ?><br><?php echo esc_html( $r['customer'] . ' · ' . $r['phone'] ); ?></div>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="th-job__quote">
									<?php wp_nonce_field( 'thaven_repair_quote_' . $r['id'] ); ?>
									<input type="hidden" name="action" value="thaven_repair_quote"><input type="hidden" name="repair" value="<?php echo (int) $r['id']; ?>">
									<label><span class="screen-reader-text"><?php esc_html_e( 'Quote', 'thaven-core' ); ?></span><input type="number" min="0" step="50" name="quote" value="<?php echo esc_attr( $r['quote'] ? (string) $r['quote'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Quote', 'thaven-core' ); ?>"></label>
									<button class="button button-small"><?php esc_html_e( 'Send quote', 'thaven-core' ); ?></button>
								</form>
								<?php if ( $r['quote'] ) : ?>
									<small class="<?php echo $r['approved'] ? 'th-ok' : 'th-warn'; ?>"><?php echo $r['approved'] ? esc_html__( 'Quote approved', 'thaven-core' ) : esc_html__( 'Waiting for approval', 'thaven-core' ); ?></small>
								<?php endif; ?>
								<div class="th-job__move">
									<?php if ( $i > 0 ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<?php wp_nonce_field( 'thaven_repair_move_' . $r['id'] ); ?>
											<input type="hidden" name="action" value="thaven_repair_move"><input type="hidden" name="repair" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="to" value="<?php echo esc_attr( $keys[ $i - 1 ] ); ?>">
											<button class="button button-small" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: status */ __( 'Move back to %s', 'thaven-core' ), $statuses[ $keys[ $i - 1 ] ] ) ); ?>">◀</button>
										</form>
									<?php endif; ?>
									<?php if ( $i < count( $keys ) - 1 ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="th-job__fwd">
											<?php wp_nonce_field( 'thaven_repair_move_' . $r['id'] ); ?>
											<input type="hidden" name="action" value="thaven_repair_move"><input type="hidden" name="repair" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="to" value="<?php echo esc_attr( $keys[ $i + 1 ] ); ?>">
											<button class="button button-primary button-small"><?php echo esc_html( $statuses[ $keys[ $i + 1 ] ] ); ?> ▶</button>
										</form>
									<?php endif; ?>
								</div>
							</article>
						<?php endforeach; ?>
					</section>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
