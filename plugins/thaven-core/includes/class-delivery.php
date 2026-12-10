<?php
/**
 * Delivery estimate on product pages: "Order within 2h 10m for same-day delivery in Nairobi".
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Delivery.
 */
class Thaven_Delivery {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'single' ), 35 );
	}

	/**
	 * Work out the message for a moment in time.
	 *
	 * @param int|null $now Unix time (defaults to now).
	 * @return array type (sameday|nextday|off), text, minutes (left before cut-off).
	 */
	public static function estimate( $now = null ) {
		$now  = null === $now ? time() : (int) $now;
		$area = (string) thaven_setting( 'sameday_area' );
		$days = (string) thaven_setting( 'countrywide_days' );
		if ( ! thaven_setting( 'sameday_enabled' ) ) {
			return array(
				'type'    => 'off',
				'text'    => '',
				'minutes' => 0,
			);
		}
		$tz     = wp_timezone();
		$local  = ( new DateTimeImmutable( '@' . $now ) )->setTimezone( $tz );
		$parts  = explode( ':', (string) thaven_setting( 'sameday_cutoff' ) );
		$cutoff = $local->setTime( (int) $parts[0], isset( $parts[1] ) ? (int) $parts[1] : 0 );
		$sunday = '7' === $local->format( 'N' );
		if ( ! $sunday && $local < $cutoff ) {
			$mins = (int) floor( ( $cutoff->getTimestamp() - $now ) / 60 );
			$left = $mins >= 60 ? sprintf( /* translators: 1: hours, 2: minutes */ __( '%1$dh %2$dm', 'thaven-core' ), intdiv( $mins, 60 ), $mins % 60 ) : sprintf( /* translators: %d: minutes */ __( '%dm', 'thaven-core' ), $mins );
			return array(
				'type'    => 'sameday',
				/* translators: 1: time left, 2: area, 3: countrywide delivery time */
				'text'    => sprintf( __( 'Order within <b>%1$s</b> for <b>same-day delivery in %2$s</b>. Countrywide in %3$s.', 'thaven-core' ), esc_html( $left ), esc_html( $area ), esc_html( $days ) ),
				'minutes' => $mins,
			);
		}
		return array(
			'type'    => 'nextday',
			/* translators: 1: area, 2: countrywide delivery time */
			'text'    => sprintf( __( 'Order now for <b>next-day delivery in %1$s</b>. Countrywide in %2$s.', 'thaven-core' ), esc_html( $area ), esc_html( $days ) ),
			'minutes' => 0,
		);
	}

	/**
	 * Product page line.
	 */
	public static function single() {
		global $product;
		if ( ! $product instanceof WC_Product || ! $product->is_in_stock() || $product->is_virtual() ) {
			return;
		}
		$e = self::estimate();
		if ( $e['text'] ) {
			echo '<div class="th-eta th-eta--' . esc_attr( $e['type'] ) . '">' . thaven_icon( 'truck', 22 ) . '<span>' . wp_kses( $e['text'], array( 'b' => array() ) ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
}
