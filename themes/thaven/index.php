<?php
/**
 * Blog, archives and fallback.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
if ( ! thaven_elementor_location( 'archive' ) ) :
	?>
	<div class="th-wrap th-layout<?php echo is_active_sidebar( 'blog' ) ? ' th-layout--sidebar' : ''; ?>">
		<main id="main" class="th-main">
			<?php if ( is_home() && ! is_front_page() ) : ?>
				<header class="th-page-head"><h1 class="th-page-title"><?php single_post_title(); ?></h1></header>
			<?php elseif ( is_archive() ) : ?>
				<header class="th-page-head"><?php the_archive_title( '<h1 class="th-page-title">', '</h1>' ); ?><?php the_archive_description( '<div class="th-page-desc">', '</div>' ); ?></header>
			<?php elseif ( is_search() ) : ?>
				<header class="th-page-head"><h1 class="th-page-title">
					<?php
					/* translators: %s: search term */
					printf( esc_html__( 'Results for “%s”', 'thaven' ), esc_html( get_search_query() ) );
					?>
				</h1></header>
			<?php endif; ?>
			<?php if ( have_posts() ) : ?>
				<div class="th-posts">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/content', get_post_type() );
					endwhile;
					?>
				</div>
				<?php the_posts_pagination(); ?>
			<?php else : ?>
				<?php get_template_part( 'template-parts/content', 'none' ); ?>
			<?php endif; ?>
		</main>
		<?php get_sidebar(); ?>
	</div>
	<?php
endif;
get_footer();
