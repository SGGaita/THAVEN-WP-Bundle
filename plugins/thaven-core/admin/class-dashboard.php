<?php
/**
 * THAVEN › Dashboard: today's sales, orders to fulfil, low stock, open repairs, a 14-day chart,
 * payment mix, recent orders and WhatsApp enquiries.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dashboard.
 */
class Thaven_Dashboard {

	/**
	 * Hook in.
	 */
	public static function init() {
		// Page is registered by Thaven_Admin.
	}

	/**
	 * Paid order statuses (with wc- prefix) for queries.
	 *
	 * @return string[]
	 */
	public static function paid_statuses() {
		$s = function_exists( 'wc_get_is_paid_statuses' ) ? wc_get_is_paid_statuses() : array( 'processing', 'completed' );
		return array_map(
			function ( $x ) {
				return 'wc-' . $x;
			},
			$s
		);
	}

	/**
	 * Sales totals per day for the last N days (oldest first).
	 *
	 * @param int $days Days.
	 * @return array Y-m-d => total
	 */
	public static function sales_by_day( $days = 14 ) {
		$tz    = wp_timezone();
		$start = ( new DateTimeImmutable( 'today', $tz ) )->modify( '-' . ( $days - 1 ) . ' days' );
		$out   = array();
		for ( $i = 0; $i < $days; $i++ ) {
			$out[ $start->modify( "+{$i} days" )->format( 'Y-m-d' ) ] = 0.0;
		}
		$orders = wc_get_orders(
			array(
				'status'       => self::paid_statuses(),
				'date_created' => '>=' . $start->getTimestamp(),
				'limit'        => 2000,
				'type'         => 'shop_order',
			)
		);
		foreach ( $orders as $o ) {
			$d = $o->get_date_created();
			if ( ! $d ) {
				continue;
			}
			$key = $d->setTimezone( $tz )->format( 'Y-m-d' );
			if ( isset( $out[ $key ] ) ) {
				$out[ $key ] += (float) $o->get_total() - (float) $o->get_total_refunded();
			}
		}
		return $out;
	}

	/**
	 * Low-stock product IDs.
	 *
	 * @return int[]
	 */
	public static function low_stock() {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'posts_per_page' => 100,
					'fields'         => 'ids',
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'key'   => '_manage_stock',
							'value' => 'yes',
						),
						array(
							'key'     => '_stock',
							'value'   => (int) thaven_setting( 'low_stock' ),
							'compare' => '<=',
							'type'    => 'NUMERIC',
						),
					),
				)
			)
		);
	}

	/**
	 * Payment method mix this month.
	 *
	 * @return array title => count
	 */
	public static function payment_mix() {
		$start  = ( new DateTimeImmutable( 'first day of this month 00:00', wp_timezone() ) )->getTimestamp();
		$orders = wc_get_orders(
			array(
				'status'       => self::paid_statuses(),
				'date_created' => '>=' . $start,
				'limit'        => 2000,
				'type'         => 'shop_order',
			)
		);
		$mix    = array();
		foreach ( $orders as $o ) {
			$t         = $o->get_payment_method_title() ? $o->get_payment_method_title() : __( 'Other', 'thaven-core' );
			$mix[ $t ] = ( isset( $mix[ $t ] ) ? $mix[ $t ] : 0 ) + 1;
		}
		arsort( $mix );
		return $mix;
	}

	/**
	 * Line chart SVG.
	 *
	 * @param array $series Y-m-d => total.
	 * @return string
	 */
	public static function chart( $series ) {
		$w   = 640;
		$h   = 200;
		$pad = 28;
		$v   = array_values( $series );
		$k   = array_keys( $series );
		$max = max( 1, max( $v ) ) * 1.15;
		$n   = max( 1, count( $v ) - 1 );
		$pts = array();
		foreach ( $v as $i => $y ) {
			$pts[] = array( $pad + $i * ( $w - 2 * $pad ) / $n, $h - 26 - ( $y / $max ) * ( $h - 50 ) );
		}
		$d = '';
		foreach ( $pts as $i => $p ) {
			$d .= ( $i ? 'L' : 'M' ) . round( $p[0], 1 ) . ' ' . round( $p[1], 1 ) . ' ';
		}
		$last = end( $pts );
		/* translators: 1: number of days, 2: total today */
		$s  = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . esc_attr( sprintf( __( 'Sales for the last %1$d days. Today: %2$s', 'thaven-core' ), count( $v ), thaven_price_text( end( $v ) ) ) ) . '">';
		$s .= '<path d="M' . $pad . ' ' . ( $h - 26 ) . 'H' . ( $w - $pad ) . '" stroke="#dcdcde"/>';
		$s .= '<path d="' . trim( $d ) . ' L' . ( $w - $pad ) . ' ' . ( $h - 26 ) . ' L' . $pad . ' ' . ( $h - 26 ) . 'Z" fill="#2271b1" opacity=".08"/>';
		$s .= '<path d="' . trim( $d ) . '" fill="none" stroke="#2271b1" stroke-width="2.5"/>';
		foreach ( $pts as $i => $p ) {
			$s .= '<circle cx="' . round( $p[0], 1 ) . '" cy="' . round( $p[1], 1 ) . '" r="' . ( $i === count( $pts ) - 1 ? 5 : 3 ) . '" fill="#2271b1"/>';
			if ( 0 === $i % 2 || $i === count( $pts ) - 1 ) {
				$label = $i === count( $pts ) - 1 ? __( 'Today', 'thaven-core' ) : wp_date( 'j M', strtotime( $k[ $i ] ) );
				$s    .= '<text x="' . round( $p[0], 1 ) . '" y="' . ( $h - 7 ) . '" font-size="11" text-anchor="middle" fill="#646970">' . esc_html( $label ) . '</text>';
			}
		}
		$s .= '<text x="' . round( $last[0] - 8, 1 ) . '" y="' . round( max( 14, $last[1] - 10 ), 1 ) . '" font-size="12" font-weight="600" text-anchor="end" fill="#1d2327">' . esc_html( thaven_price_text( end( $v ) ) ) . '</text>';
		return $s . '</svg>';
	}

	/**
	 * Render.
	 */
	public static function page() {
		if ( ! thaven_wc_active() ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'THAVEN Dashboard', 'thaven-core' ) . '</h1><p>' . esc_html__( 'Activate WooCommerce to see your store dashboard.', 'thaven-core' ) . '</p></div>';
			return;
		}
		$sales   = self::sales_by_day( 14 );
		$vals    = array_values( $sales );
		$today   = end( $vals );
		$yday    = prev( $vals );
		$change  = $yday > 0 ? round( ( $today - $yday ) / $yday * 100 ) : null;
		$fulfil  = wc_get_orders(
			array(
				'status' => array( 'wc-processing', 'wc-packed' ),
				'limit'  => -1,
				'return' => 'ids',
				'type'   => 'shop_order',
			)
		);
		$low     = self::low_stock();
		$counts  = Thaven_Repairs::counts();
		$open    = array_sum( $counts ) - $counts['collected'] - $counts['cancelled'];
		$mix     = self::payment_mix();
		$mixsum  = max( 1, array_sum( $mix ) );
		$recent  = wc_get_orders(
			array(
				'limit'   => 6,
				'orderby' => 'date',
				'order'   => 'DESC',
				'type'    => 'shop_order',
			)
		);
		$wa_top  = get_posts(
			array(
				'post_type'      => 'product',
				'posts_per_page' => 5,
				'meta_key'       => '_th_wa_clicks', // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'        => 'meta_value_num',
				'order'          => 'DESC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => '_th_wa_clicks',
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		$colors  = array( '#00a32a', '#2271b1', '#dba617', '#8c8f94', '#d63638' );
		$orders  = admin_url( 'admin.php?page=wc-orders' );
		?>
		<div class="wrap th-admin th-dash">
			<h1><?php esc_html_e( 'Dashboard', 'thaven-core' ); ?> <span class="th-dash__date"><?php echo esc_html( wp_date( 'l, j F Y' ) ); ?></span></h1>
			<?php if ( ! get_option( 'thaven_setup_done' ) ) : ?>
				<div class="th-card th-callout">
					<div><b><?php esc_html_e( 'Finish setting up your store', 'thaven-core' ); ?></b><p><?php esc_html_e( 'The setup wizard configures currency, payments, delivery zones and (optionally) the demo catalogue in a few minutes.', 'thaven-core' ); ?></p></div>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=thaven-setup' ) ); ?>"><?php esc_html_e( 'Open the setup wizard', 'thaven-core' ); ?></a>
				</div>
			<?php endif; ?>
			<div class="th-kpis">
				<div class="th-card th-kpi"><small><?php esc_html_e( 'Sales today', 'thaven-core' ); ?></small><b><?php echo esc_html( thaven_price_text( $today ) ); ?></b>
					<small>
						<?php
						if ( null === $change ) {
							esc_html_e( 'No sales yesterday', 'thaven-core' );
						} else {
							/* translators: 1: arrow, 2: percent */
							echo esc_html( sprintf( __( '%1$s %2$d%% vs yesterday', 'thaven-core' ), $change >= 0 ? '▲' : '▼', abs( $change ) ) );
						}
						?>
					</small>
				</div>
				<a class="th-card th-kpi" href="<?php echo esc_url( add_query_arg( 'status', 'wc-processing', $orders ) ); ?>"><small><?php esc_html_e( 'Orders to fulfil', 'thaven-core' ); ?></small><b><?php echo (int) count( $fulfil ); ?></b><small><?php esc_html_e( 'Processing and packed', 'thaven-core' ); ?></small></a>
				<a class="th-card th-kpi" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&stock_status=instock&orderby=_stock&order=asc' ) ); ?>"><small><?php esc_html_e( 'Low stock', 'thaven-core' ); ?></small><b><?php echo (int) count( $low ); ?></b><small>
					<?php
					/* translators: %d: units */
					echo esc_html( sprintf( __( '%d units or fewer', 'thaven-core' ), (int) thaven_setting( 'low_stock' ) ) );
					?>
				</small></a>
				<a class="th-card th-kpi" href="<?php echo esc_url( admin_url( 'admin.php?page=thaven-repair-board' ) ); ?>"><small><?php esc_html_e( 'Open repairs', 'thaven-core' ); ?></small><b><?php echo (int) $open; ?></b><small>
					<?php
					/* translators: %d: count */
					echo esc_html( sprintf( __( '%d ready for collection', 'thaven-core' ), (int) $counts['ready'] ) );
					?>
				</small></a>
			</div>
			<div class="th-dash__row">
				<div class="th-card th-dash__chart"><h2><?php esc_html_e( 'Sales, last 14 days', 'thaven-core' ); ?></h2><?php echo self::chart( $sales ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from numbers and escaped text. ?></div>
				<div class="th-card"><h2><?php esc_html_e( 'Payment methods this month', 'thaven-core' ); ?></h2>
					<?php if ( ! $mix ) : ?>
						<p class="description"><?php esc_html_e( 'No paid orders this month yet.', 'thaven-core' ); ?></p>
					<?php endif; ?>
					<?php
					$i = 0;
					foreach ( $mix as $title => $n ) :
						$pct = round( $n / $mixsum * 100 );
						?>
						<div class="th-hbar"><span class="th-hbar__l"><?php echo esc_html( $title ); ?></span><span class="th-hbar__t"><i style="width:<?php echo (int) $pct; ?>%;background:<?php echo esc_attr( $colors[ $i % 5 ] ); ?>"></i></span><b><?php echo (int) $pct; ?>%</b></div>
						<?php
						++$i;
					endforeach;
					?>
					<p class="description">
						<?php
						/* translators: %d: orders */
						echo esc_html( sprintf( _n( '%d paid order', '%d paid orders', array_sum( $mix ), 'thaven-core' ), array_sum( $mix ) ) );
						?>
					</p>
				</div>
			</div>
			<div class="th-dash__row">
				<div class="th-card"><h2><?php esc_html_e( 'Recent orders', 'thaven-core' ); ?></h2>
					<table class="widefat striped th-table">
						<thead><tr><th><?php esc_html_e( 'Order', 'thaven-core' ); ?></th><th><?php esc_html_e( 'Customer', 'thaven-core' ); ?></th><th><?php esc_html_e( 'Status', 'thaven-core' ); ?></th><th class="num"><?php esc_html_e( 'Total', 'thaven-core' ); ?></th></tr></thead>
						<tbody>
							<?php if ( ! $recent ) : ?>
								<tr><td colspan="4"><?php esc_html_e( 'No orders yet.', 'thaven-core' ); ?></td></tr>
							<?php endif; ?>
							<?php foreach ( $recent as $o ) : ?>
								<tr>
									<td><a href="<?php echo esc_url( $o->get_edit_order_url() ); ?>">#<?php echo esc_html( $o->get_order_number() ); ?></a></td>
									<td><?php echo esc_html( $o->get_formatted_billing_full_name() ); ?></td>
									<td><span class="th-pill th-pill--<?php echo esc_attr( $o->get_status() ); ?>"><?php echo esc_html( wc_get_order_status_name( $o->get_status() ) ); ?></span></td>
									<td class="num"><?php echo wp_kses_post( $o->get_formatted_order_total() ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<div class="th-card"><h2><?php esc_html_e( 'WhatsApp enquiries', 'thaven-core' ); ?></h2>
					<p class="th-dash__big"><?php echo (int) Thaven_WhatsApp::clicks( 30 ); ?></p>
					<p class="description"><?php esc_html_e( 'Clicks on WhatsApp buttons, last 30 days', 'thaven-core' ); ?></p>
					<?php if ( $wa_top ) : ?>
						<ul class="th-list">
							<?php foreach ( $wa_top as $p ) : ?>
								<li><a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a><b><?php echo (int) get_post_meta( $p->ID, '_th_wa_clicks', true ); ?></b></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>
			<div class="th-quick">
				<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>"><?php esc_html_e( 'Add a product', 'thaven-core' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=thaven_repair' ) ); ?>"><?php esc_html_e( 'Add a repair job', 'thaven-core' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>"><?php esc_html_e( 'Customise the look', 'thaven-core' ); ?></a>
				<a class="button" href="<?php echo esc_url( Thaven_Help::url() ); ?>"><?php esc_html_e( 'Help Center', 'thaven-core' ); ?></a>
			</div>
		</div>
		<?php
	}
}
