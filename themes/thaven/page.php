<?php
/**
 * Pages (including WooCommerce cart, checkout and account pages).
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
if ( ! thaven_elementor_location( 'single' ) ) :
	while ( have_posts() ) :
		the_post();
		$thaven_builder = class_exists( '\Elementor\Plugin' ) && get_post_meta( get_the_ID(), '_elementor_edit_mode', true );
		?>
		<main id="main" class="th-main th-page<?php echo $thaven_builder ? ' th-page--builder' : ' th-wrap'; ?>">
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<?php if ( ! $thaven_builder && ! is_front_page() ) : ?>
					<header class="th-page-head"><?php the_title( '<h1 class="th-page-title">', '</h1>' ); ?></header>
				<?php endif; ?>
				<div class="th-content entry-content">
					<?php
					the_content();
					wp_link_pages();
					?>
				</div>
			</article>
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</main>
		<?php
	endwhile;
endif;
get_footer();
