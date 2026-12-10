<?php
/**
 * Single posts.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
if ( ! thaven_elementor_location( 'single' ) ) :
	?>
	<div class="th-wrap th-layout<?php echo is_active_sidebar( 'blog' ) ? ' th-layout--sidebar' : ''; ?>">
		<main id="main" class="th-main">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'th-single' ); ?>>
					<header class="th-page-head">
						<?php the_title( '<h1 class="th-page-title">', '</h1>' ); ?>
						<?php thaven_posted_on(); ?>
					</header>
					<?php if ( has_post_thumbnail() ) : ?>
						<div class="th-single__img"><?php the_post_thumbnail( 'large' ); ?></div>
					<?php endif; ?>
					<div class="th-content entry-content">
						<?php
						the_content();
						wp_link_pages();
						?>
					</div>
					<footer class="th-single__foot"><?php the_tags( '<p class="th-tags">', ' ', '</p>' ); ?></footer>
				</article>
				<?php
				the_post_navigation();
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
			endwhile;
			?>
		</main>
		<?php get_sidebar(); ?>
	</div>
	<?php
endif;
get_footer();
