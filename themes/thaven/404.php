<?php
/**
 * Not found.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="th-main th-wrap th-404">
	<p class="th-404__code">404</p>
	<h1 class="th-page-title"><?php esc_html_e( "We couldn't find that page", 'thaven' ); ?></h1>
	<p><?php esc_html_e( 'Search for a laptop model, part number or keyword instead:', 'thaven' ); ?></p>
	<div class="th-404__search"><?php thaven_header_search(); ?></div>
	<p><a class="th-btn th-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to the home page', 'thaven' ); ?></a></p>
</main>
<?php
get_footer();
