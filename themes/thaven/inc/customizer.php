<?php
/**
 * Customizer: Appearance › Customize › THAVEN Theme Options (live preview).
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Style presets: primary, band, whatsapp, accent.
 *
 * @return array
 */
function thaven_presets() {
	return (array) apply_filters(
		'thaven_presets',
		array(
			'techhaven' => array(
				'label' => __( 'TechHaven Light', 'thaven' ),
				'c'     => array( '#1E6FE0', '#1F2A3A', '#25D366', '#13A89E' ),
			),
			'midnight'  => array(
				'label' => __( 'Midnight Tech', 'thaven' ),
				'c'     => array( '#6D5DF6', '#0E1220', '#25D366', '#22D3EE' ),
			),
			'red'       => array(
				'label' => __( 'Retail Red', 'thaven' ),
				'c'     => array( '#D92D20', '#2A1D1D', '#1FAF5A', '#F59E0B' ),
			),
			'teal'      => array(
				'label' => __( 'Teal Market', 'thaven' ),
				'c'     => array( '#0F8C80', '#123234', '#25D366', '#E8A33D' ),
			),
		)
	);
}

/**
 * Resolved colours (custom colour if set, else the preset's).
 *
 * @return array primary, band, whatsapp, accent
 */
function thaven_theme_colors() {
	$presets = thaven_presets();
	$preset  = get_theme_mod( 'thaven_preset', 'techhaven' );
	$base    = isset( $presets[ $preset ] ) ? $presets[ $preset ]['c'] : $presets['techhaven']['c'];
	$keys    = array( 'primary', 'band', 'whatsapp', 'accent' );
	$out     = array();
	foreach ( $keys as $i => $k ) {
		$mod       = sanitize_hex_color( (string) get_theme_mod( 'thaven_color_' . $k, '' ) );
		$out[ $k ] = $mod ? $mod : $base[ $i ];
	}
	return $out;
}

/**
 * CSS variables for the front end.
 *
 * @return string
 */
function thaven_css_vars() {
	$c    = thaven_theme_colors();
	$wrap = max( 960, min( 1920, (int) get_theme_mod( 'thaven_container', 1440 ) ) );
	return sprintf(
		':root{--th-primary:%1$s;--th-band:%2$s;--th-wa:%3$s;--th-accent:%4$s;--th-wrap:%5$dpx}',
		esc_attr( $c['primary'] ),
		esc_attr( $c['band'] ),
		esc_attr( $c['whatsapp'] ),
		esc_attr( $c['accent'] ),
		$wrap
	);
}

/**
 * Sanitize a checkbox.
 *
 * @param mixed $v Value.
 * @return bool
 */
function thaven_sanitize_bool( $v ) {
	return (bool) $v;
}

/**
 * Sanitize the preset.
 *
 * @param string $v Value.
 * @return string
 */
function thaven_sanitize_preset( $v ) {
	return isset( thaven_presets()[ $v ] ) ? $v : 'techhaven';
}

/**
 * Register settings.
 *
 * @param WP_Customize_Manager $wp Manager.
 */
function thaven_customize( $wp ) {
	$wp->add_panel(
		'thaven',
		array(
			'title'       => __( 'THAVEN Theme Options', 'thaven' ),
			'description' => __( 'Colours, header, footer and layout. Store features (WhatsApp, delivery, warranty, repairs) are in THAVEN › Settings.', 'thaven' ),
			'priority'    => 25,
		)
	);
	$sections = array(
		'thaven_colors' => __( 'Colours', 'thaven' ),
		'thaven_header' => __( 'Header', 'thaven' ),
		'thaven_footer' => __( 'Footer', 'thaven' ),
		'thaven_layout' => __( 'Layout & fonts', 'thaven' ),
	);
	foreach ( $sections as $id => $title ) {
		$wp->add_section(
			$id,
			array(
				'title' => $title,
				'panel' => 'thaven',
			)
		);
	}

	// Colours.
	$choices = array();
	foreach ( thaven_presets() as $k => $p ) {
		$choices[ $k ] = $p['label'];
	}
	$wp->add_setting(
		'thaven_preset',
		array(
			'default'           => 'techhaven',
			'sanitize_callback' => 'thaven_sanitize_preset',
		)
	);
	$wp->add_control(
		'thaven_preset',
		array(
			'label'       => __( 'Style preset', 'thaven' ),
			'description' => __( 'Sets all colours at once. Colours you pick below override the preset; clear a colour to go back to the preset.', 'thaven' ),
			'section'     => 'thaven_colors',
			'type'        => 'select',
			'choices'     => $choices,
		)
	);
	$colors = array(
		'primary'  => __( 'Primary (buttons, links)', 'thaven' ),
		'band'     => __( 'Header band (hero, filter bar, footer)', 'thaven' ),
		'whatsapp' => __( 'WhatsApp buttons', 'thaven' ),
		'accent'   => __( 'Accent (logo mark)', 'thaven' ),
	);
	foreach ( $colors as $k => $label ) {
		$wp->add_setting(
			'thaven_color_' . $k,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_hex_color',
				'transport'         => 'postMessage',
			)
		);
		$wp->add_control(
			new WP_Customize_Color_Control(
				$wp,
				'thaven_color_' . $k,
				array(
					'label'   => $label,
					'section' => 'thaven_colors',
				)
			)
		);
	}

	// Header.
	$wp->add_setting(
		'thaven_topbar_text',
		array(
			'default'           => __( 'Same-day delivery in Nairobi · M-Pesa & card accepted · 6-month warranty', 'thaven' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp->add_control(
		'thaven_topbar_text',
		array(
			'label'       => __( 'Top bar message', 'thaven' ),
			'description' => __( 'Leave empty to hide the top bar.', 'thaven' ),
			'section'     => 'thaven_header',
			'type'        => 'text',
		)
	);
	$bools = array(
		'thaven_header_account'  => array( 'thaven_header', __( 'Show account icon', 'thaven' ), true ),
		'thaven_header_cart'     => array( 'thaven_header', __( 'Show cart icon', 'thaven' ), true ),
		'thaven_header_whatsapp' => array( 'thaven_header', __( 'Show WhatsApp icon', 'thaven' ), true ),
		'thaven_sticky_header'   => array( 'thaven_header', __( 'Sticky header', 'thaven' ), true ),
		'thaven_footer_trust'    => array( 'thaven_footer', __( 'Show trust badges strip', 'thaven' ), true ),
		'thaven_shop_sidebar'    => array( 'thaven_layout', __( 'Filters sidebar on shop pages', 'thaven' ), true ),
		'thaven_google_fonts'    => array( 'thaven_layout', __( 'Load Inter and Roboto Condensed from Google Fonts', 'thaven' ), true ),
	);
	foreach ( $bools as $id => $b ) {
		$wp->add_setting(
			$id,
			array(
				'default'           => $b[2],
				'sanitize_callback' => 'thaven_sanitize_bool',
			)
		);
		$wp->add_control(
			$id,
			array(
				'label'   => $b[1],
				'section' => $b[0],
				'type'    => 'checkbox',
			)
		);
	}

	// Footer.
	$texts = array(
		'thaven_footer_about'     => array( 'textarea', __( 'About text', 'thaven' ), __( 'Quality new and ex-UK laptops, genuine spare parts and fast, honest repairs.', 'thaven' ) ),
		'thaven_footer_address'   => array( 'text', __( 'Address', 'thaven' ), __( 'Moi Avenue, Nairobi CBD', 'thaven' ) ),
		'thaven_footer_hours'     => array( 'text', __( 'Opening hours', 'thaven' ), __( 'Mon–Sat 8am–7pm', 'thaven' ) ),
		'thaven_footer_copyright' => array( 'text', __( 'Copyright line', 'thaven' ), __( '© {year} {site}. All rights reserved.', 'thaven' ) ),
	);
	foreach ( $texts as $id => $t ) {
		$wp->add_setting(
			$id,
			array(
				'default'           => $t[2],
				'sanitize_callback' => 'textarea' === $t[0] ? 'sanitize_textarea_field' : 'sanitize_text_field',
				'transport'         => 'postMessage',
			)
		);
		$wp->add_control(
			$id,
			array(
				'label'       => $t[1],
				'section'     => 'thaven_footer',
				'type'        => $t[0],
				'description' => 'thaven_footer_copyright' === $id ? __( '{year} and {site} are replaced automatically.', 'thaven' ) : '',
			)
		);
	}

	// Layout.
	$wp->add_setting(
		'thaven_container',
		array(
			'default'           => 1440,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp->add_control(
		'thaven_container',
		array(
			'label'       => __( 'Content width (px)', 'thaven' ),
			'section'     => 'thaven_layout',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => 960,
				'max'  => 1600,
				'step' => 10,
			),
		)
	);
	$wp->add_setting(
		'thaven_shop_columns',
		array(
			'default'           => 3,
			'sanitize_callback' => 'absint',
		)
	);
	$wp->add_control(
		'thaven_shop_columns',
		array(
			'label'   => __( 'Products per row on shop pages', 'thaven' ),
			'section' => 'thaven_layout',
			'type'    => 'select',
			'choices' => array(
				2 => '2',
				3 => '3',
				4 => '4',
			),
		)
	);

	$wp->selective_refresh->add_partial(
		'thaven_topbar_text',
		array(
			'selector'        => '.th-topbar',
			'render_callback' => 'thaven_topbar_text',
		)
	);
}
add_action( 'customize_register', 'thaven_customize' );

/**
 * Live preview script.
 */
function thaven_customize_preview() {
	wp_enqueue_script( 'thaven-customize', THAVEN_THEME_URL . 'assets/js/customize-preview.js', array( 'customize-preview' ), THAVEN_THEME_VERSION, true );
	$presets = array();
	foreach ( thaven_presets() as $k => $p ) {
		$presets[ $k ] = $p['c'];
	}
	wp_localize_script(
		'thaven-customize',
		'thavenPresets',
		array(
			'presets' => $presets,
			'preset'  => get_theme_mod( 'thaven_preset', 'techhaven' ),
		)
	);
}
add_action( 'customize_preview_init', 'thaven_customize_preview' );
