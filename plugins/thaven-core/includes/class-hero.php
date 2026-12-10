<?php
/**
 * Home hero: slides, height and autoplay, edited under THAVEN › Hero slides.
 *
 * @package ThavenCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hero slider data and output.
 */
class Thaven_Hero {

	const OPTION = 'thaven_hero';

	/**
	 * Height presets in pixels ('full' fills the screen below the header).
	 *
	 * @return array
	 */
	public static function heights() {
		return array(
			'compact' => array( __( 'Compact', 'thaven-core' ), 340 ),
			'medium'  => array( __( 'Medium', 'thaven-core' ), 440 ),
			'tall'    => array( __( 'Tall', 'thaven-core' ), 560 ),
			'full'    => array( __( 'Full screen', 'thaven-core' ), 0 ),
			'custom'  => array( __( 'Custom', 'thaven-core' ), 0 ),
		);
	}

	/**
	 * Empty slide with every field.
	 *
	 * @return array
	 */
	public static function blank_slide() {
		return array(
			'enabled'   => true,
			'layout'    => 'split',
			'label'     => '',
			'title'     => '',
			'text'      => '',
			'offer'     => '',
			'btn1_text' => '',
			'btn1_url'  => '',
			'btn2_text' => '',
			'btn2_url'  => '',
			'wa_text'   => '',
			'image'     => 0,
			'bg'        => '',
		);
	}

	/**
	 * Settings used before anything is saved: one slide like the original banner.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'height'    => 'medium',
			'height_px' => 480,
			'mobile_px' => 0,
			'autoplay'  => true,
			'interval'  => 6,
			'slides'    => array(
				array_merge(
					self::blank_slide(),
					array(
						'title'     => __( 'Quality Laptops, Genuine Spare Parts & Fast Repairs in Nairobi', 'thaven-core' ),
						'btn1_text' => __( 'Shop Laptops', 'thaven-core' ),
						'btn1_url'  => '{cat:laptops}',
						'btn2_text' => __( 'Find a Spare Part', 'thaven-core' ),
						'btn2_url'  => '{cat:spare-parts}',
						'wa_text'   => __( 'WhatsApp a Technician', 'thaven-core' ),
					)
				),
			),
		);
	}

	/**
	 * Saved settings, cleaned and completed with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, null );
		return is_array( $saved ) ? self::sanitize( $saved ) : self::defaults();
	}

	/**
	 * Clean settings from the form or the database.
	 *
	 * @param array $in Raw settings.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$d   = self::defaults();
		$in  = is_array( $in ) ? $in : array();
		$out = array(
			'height'    => isset( $in['height'] ) && isset( self::heights()[ $in['height'] ] ) ? $in['height'] : $d['height'],
			'height_px' => isset( $in['height_px'] ) ? max( 240, min( 1000, (int) $in['height_px'] ) ) : $d['height_px'],
			'mobile_px' => isset( $in['mobile_px'] ) && (int) $in['mobile_px'] > 0 ? max( 200, min( 900, (int) $in['mobile_px'] ) ) : 0,
			'autoplay'  => ! empty( $in['autoplay'] ),
			'interval'  => isset( $in['interval'] ) ? max( 3, min( 20, (int) $in['interval'] ) ) : $d['interval'],
			'slides'    => array(),
		);
		$slides = isset( $in['slides'] ) && is_array( $in['slides'] ) ? $in['slides'] : array();
		foreach ( $slides as $s ) {
			if ( ! is_array( $s ) ) {
				continue;
			}
			$s     = wp_parse_args( $s, array_merge( self::blank_slide(), array( 'enabled' => false ) ) );
			$clean = array(
				'enabled'   => ! empty( $s['enabled'] ),
				'layout'    => 'background' === $s['layout'] ? 'background' : 'split',
				'label'     => sanitize_text_field( $s['label'] ),
				'title'     => sanitize_textarea_field( $s['title'] ),
				'text'      => sanitize_textarea_field( $s['text'] ),
				'offer'     => sanitize_text_field( $s['offer'] ),
				'btn1_text' => sanitize_text_field( $s['btn1_text'] ),
				'btn1_url'  => self::clean_url( $s['btn1_url'] ),
				'btn2_text' => sanitize_text_field( $s['btn2_text'] ),
				'btn2_url'  => self::clean_url( $s['btn2_url'] ),
				'wa_text'   => sanitize_text_field( $s['wa_text'] ),
				'image'     => absint( $s['image'] ),
				'bg'        => (string) sanitize_hex_color( $s['bg'] ),
			);
			// Skip slides with nothing in them (an "Add slide" that was never filled in).
			if ( '' === $clean['title'] && '' === $clean['text'] && ! $clean['image'] ) {
				continue;
			}
			$out['slides'][] = $clean;
		}
		return $out;
	}

	/**
	 * Keep a link: a full URL, a site path (/shop/) or a {cat:slug} token.
	 *
	 * @param string $url Raw link.
	 * @return string
	 */
	public static function clean_url( $url ) {
		$url = trim( (string) $url );
		if ( preg_match( '/^\{cat:([a-z0-9\-_]+)\}$/', $url ) ) {
			return $url;
		}
		return esc_url_raw( $url );
	}

	/**
	 * Turn a stored link into a URL.
	 *
	 * @param string $url Stored link.
	 * @return string
	 */
	public static function link( $url ) {
		if ( preg_match( '/^\{cat:([a-z0-9\-_]+)\}$/', (string) $url, $m ) ) {
			return Thaven_Shortcodes::cat_url( $m[1] );
		}
		return (string) $url;
	}

	/**
	 * Inline CSS variables for the hero height.
	 *
	 * @param array $o Settings.
	 * @return string
	 */
	public static function height_style( $o ) {
		$presets = self::heights();
		if ( 'full' === $o['height'] ) {
			$h = 'calc(100svh - var(--th-header-h, 150px))';
		} elseif ( 'custom' === $o['height'] ) {
			$h = (int) $o['height_px'] . 'px';
		} else {
			$h = (int) $presets[ $o['height'] ][1] . 'px';
		}
		$style = '--th-hero-h:' . $h . ';';
		if ( $o['mobile_px'] ) {
			$style .= '--th-hero-hm:' . (int) $o['mobile_px'] . 'px;';
		}
		return $style;
	}

	/**
	 * The hero slider.
	 *
	 * @param array|null $o Settings (default: saved).
	 * @return string Empty when there is no enabled slide.
	 */
	public static function render( $o = null ) {
		$o      = null === $o ? self::get() : self::sanitize( $o );
		$slides = array_values(
			array_filter(
				$o['slides'],
				function ( $s ) {
					return $s['enabled'];
				}
			)
		);
		$n      = count( $slides );
		if ( ! $n ) {
			return '';
		}
		$auto = $n > 1 && $o['autoplay'] ? (int) $o['interval'] * 1000 : 0;
		$h    = '<section class="th-hero th-hero--slides" style="' . esc_attr( self::height_style( $o ) ) . '"' . ( $n > 1 ? ' data-th-hero data-autoplay="' . esc_attr( (string) $auto ) . '" aria-roledescription="' . esc_attr__( 'carousel', 'thaven-core' ) . '" aria-label="' . esc_attr__( 'Featured', 'thaven-core' ) . '"' : '' ) . '>';
		$h   .= '<div class="th-hero__track"' . ( $n > 1 ? ' aria-live="' . ( $auto ? 'off' : 'polite' ) . '"' : '' ) . '>';
		foreach ( $slides as $i => $s ) {
			$h .= self::slide( $s, $i, $n );
		}
		$h .= '</div>';
		if ( $n > 1 ) {
			$h .= '<div class="th-hero__controls"><div class="th-hero__controls-in">';
			$h .= '<button type="button" class="th-hero__nav" data-th-hero-go="-1" aria-label="' . esc_attr__( 'Previous slide', 'thaven-core' ) . '"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>';
			$h .= '<div class="th-hero__dots">';
			for ( $i = 0; $i < $n; $i++ ) {
				/* translators: %d: slide number */
				$h .= '<button type="button" data-th-hero-to="' . $i . '" aria-label="' . esc_attr( sprintf( __( 'Go to slide %d', 'thaven-core' ), $i + 1 ) ) . '"' . ( $i ? '' : ' aria-current="true"' ) . '></button>';
			}
			$h .= '</div>';
			$h .= '<button type="button" class="th-hero__nav" data-th-hero-go="1" aria-label="' . esc_attr__( 'Next slide', 'thaven-core' ) . '"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>';
			if ( $auto ) {
				$h .= '<button type="button" class="th-hero__nav th-hero__pause" data-th-hero-pause aria-pressed="false" aria-label="' . esc_attr__( 'Pause slideshow', 'thaven-core' ) . '" data-label-play="' . esc_attr__( 'Play slideshow', 'thaven-core' ) . '" data-label-pause="' . esc_attr__( 'Pause slideshow', 'thaven-core' ) . '"><svg class="th-i-pause" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg><svg class="th-i-play" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg></button>';
			}
			$h .= '</div></div>';
		}
		return $h . '</section>';
	}

	/**
	 * One slide.
	 *
	 * @param array $s Slide.
	 * @param int   $i Position.
	 * @param int   $n Count.
	 * @return string
	 */
	private static function slide( $s, $i, $n ) {
		$bg    = $s['bg'] ? '--th-slide-bg:' . $s['bg'] . ';' : '';
		$attrs = $n > 1 ? ' role="group" aria-roledescription="' . esc_attr__( 'slide', 'thaven-core' ) . '" aria-label="' . esc_attr( sprintf( /* translators: 1: slide number, 2: slide count */ __( '%1$d of %2$d', 'thaven-core' ), $i + 1, $n ) ) . '"' : '';
		$img   = array(
			'loading'       => $i ? 'lazy' : 'eager',
			'fetchpriority' => $i ? 'auto' : 'high',
			'alt'           => '',
		);
		$h     = '<div class="th-hero__slide th-hero__slide--' . esc_attr( $s['layout'] ) . '"' . ( $bg ? ' style="' . esc_attr( $bg ) . '"' : '' ) . $attrs . ( $i ? ' aria-hidden="true" inert' : '' ) . '>';
		if ( 'background' === $s['layout'] && $s['image'] ) {
			$h .= wp_get_attachment_image( $s['image'], 'full', false, array_merge( $img, array( 'class' => 'th-hero__bg' ) ) );
		}
		$h  .= '<div class="th-hero__in"><div class="th-hero__text">';
		$h  .= $s['label'] ? '<span class="th-hero__label">' . esc_html( $s['label'] ) . '</span>' : '';
		$tag = 0 === $i ? 'h1' : 'h2';
		$h  .= $s['title'] ? '<' . $tag . ' class="th-hero__title">' . nl2br( esc_html( $s['title'] ) ) . '</' . $tag . '>' : '';
		$h  .= $s['text'] ? '<p class="th-hero__sub">' . nl2br( esc_html( $s['text'] ) ) . '</p>' : '';
		$h  .= $s['offer'] ? '<p class="th-hero__offer">' . esc_html( $s['offer'] ) . '</p>' : '';
		$cta = '';
		if ( $s['btn1_text'] ) {
			$cta .= '<a class="th-btn th-btn--white" href="' . esc_url( self::link( $s['btn1_url'] ) ) . '">' . esc_html( $s['btn1_text'] ) . '</a>';
		}
		if ( $s['btn2_text'] ) {
			$cta .= '<a class="th-btn th-btn--ghost" href="' . esc_url( self::link( $s['btn2_url'] ) ) . '">' . esc_html( $s['btn2_text'] ) . '</a>';
		}
		if ( $s['wa_text'] && thaven_wa_url() ) {
			$cta .= '<a class="th-btn th-btn--ghost" href="' . esc_url( thaven_wa_url( Thaven_WhatsApp::greeting() . ( $s['title'] ? sprintf( /* translators: %s: slide title */ __( 'I saw this on your website: %s', 'thaven-core' ), wp_strip_all_tags( $s['title'] ) ) : '' ) ) ) . '" target="_blank" rel="noopener" data-th-wa="0">' . thaven_icon( 'whatsapp', 16 ) . esc_html( $s['wa_text'] ) . '</a>';
		}
		$h .= $cta ? '<div class="th-hero__cta">' . $cta . '</div>' : '';
		$h .= '</div>';
		if ( 'split' === $s['layout'] ) {
			$art = $s['image'] ? wp_get_attachment_image( $s['image'], 'large', false, array_merge( $img, array( 'class' => 'th-hero__img' ) ) ) : '';
			if ( ! $art && 0 === $i ) {
				$art = '<img class="th-hero__img" src="' . esc_url( THAVEN_CORE_URL . 'assets/img/hero.svg' ) . '" alt="" width="420" height="200" fetchpriority="high">';
			}
			$h .= $art ? '<div class="th-hero__art">' . $art . '</div>' : '';
		}
		return $h . '</div></div>';
	}
}
