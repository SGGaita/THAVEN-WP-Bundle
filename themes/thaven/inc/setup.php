<?php
/**
 * Theme setup: supports, menus, sidebars, assets.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme supports and menus.
 */
function thaven_setup() {
	load_theme_textdomain( 'thaven', THAVEN_THEME_DIR . 'languages' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 240,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_editor_style( 'assets/css/editor.css' );
	register_nav_menus(
		array(
			'primary' => __( 'Main menu (under the search bar)', 'thaven' ),
			'footer'  => __( 'Footer menu', 'thaven' ),
			'topbar'  => __( 'Top bar links', 'thaven' ),
		)
	);
}
add_action( 'after_setup_theme', 'thaven_setup' );

/**
 * Content width.
 */
function thaven_content_width() {
	$GLOBALS['content_width'] = (int) apply_filters( 'thaven_content_width', 1180 ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
}
add_action( 'after_setup_theme', 'thaven_content_width', 0 );

/**
 * Widget areas.
 */
function thaven_widgets() {
	$common = array(
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	);
	register_sidebar(
		array_merge(
			$common,
			array(
				'name'        => __( 'Shop sidebar', 'thaven' ),
				'id'          => 'shop',
				'description' => __( 'Below the THAVEN filters on shop and category pages.', 'thaven' ),
			)
		)
	);
	register_sidebar(
		array_merge(
			$common,
			array(
				'name'        => __( 'Blog sidebar', 'thaven' ),
				'id'          => 'blog',
				'description' => __( 'Next to blog posts.', 'thaven' ),
			)
		)
	);
	for ( $i = 1; $i <= 3; $i++ ) {
		register_sidebar(
			array_merge(
				$common,
				array(
					/* translators: %d: column number */
					'name'          => sprintf( __( 'Footer column %d', 'thaven' ), $i ),
					'id'            => 'footer-' . $i,
					'before_title'  => '<h2 class="th-foot__h">',
					'description'   => __( 'Optional. Replaces the default footer column.', 'thaven' ),
				)
			)
		);
	}
}
add_action( 'widgets_init', 'thaven_widgets' );

/**
 * Styles and scripts.
 */
function thaven_assets() {
	$ver = THAVEN_THEME_VERSION . '.' . (int) filemtime( THAVEN_THEME_DIR . 'assets/css/theme.css' );
	if ( get_theme_mod( 'thaven_google_fonts', true ) ) {
		wp_enqueue_style( 'thaven-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Roboto+Condensed:wght@500;600;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}
	wp_enqueue_style( 'thaven', THAVEN_THEME_URL . 'assets/css/theme.css', array(), $ver );
	wp_add_inline_style( 'thaven', thaven_css_vars() );
	wp_enqueue_script( 'thaven', THAVEN_THEME_URL . 'assets/js/theme.js', array(), THAVEN_THEME_VERSION . '.' . (int) filemtime( THAVEN_THEME_DIR . 'assets/js/theme.js' ), true );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'thaven_assets', 15 );

/**
 * Preconnect for Google Fonts.
 *
 * @param array  $urls URLs.
 * @param string $rel  Relation.
 * @return array
 */
function thaven_resource_hints( $urls, $rel ) {
	if ( 'preconnect' === $rel && get_theme_mod( 'thaven_google_fonts', true ) ) {
		$urls[] = array(
			'href' => 'https://fonts.gstatic.com',
			'crossorigin',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'thaven_resource_hints', 10, 2 );

/**
 * Body classes.
 *
 * @param array $classes Classes.
 * @return array
 */
function thaven_body_class( $classes ) {
	if ( get_theme_mod( 'thaven_sticky_header', true ) ) {
		$classes[] = 'th-sticky-header';
	}
	if ( is_page_template( 'page-templates/full-width.php' ) ) {
		$classes[] = 'th-full-width';
	}
	if ( is_singular() && class_exists( '\Elementor\Plugin' ) && get_post_meta( get_the_ID(), '_elementor_edit_mode', true ) ) {
		$classes[] = 'th-elementor-page';
	}
	return $classes;
}
add_filter( 'body_class', 'thaven_body_class' );

/**
 * Skip link target and no-JS class.
 */
function thaven_head_js() {
	echo "<script>document.documentElement.classList.add('js');</script>\n";
}
add_action( 'wp_head', 'thaven_head_js', 1 );
