<?php
/**
 * Template Name: THAVEN Full Width
 * Template Post Type: page, post
 *
 * Edge-to-edge content with the THAVEN header and footer. Use it for home pages built from
 * THAVEN shortcodes or with Elementor.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="th-main th-fullwidth">
		<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
			<div class="th-content entry-content th-fullwidth__content"><?php the_content(); ?></div>
		</article>
	</main>
	<?php
endwhile;
get_footer();
