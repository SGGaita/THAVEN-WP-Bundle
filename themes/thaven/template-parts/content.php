<?php
/**
 * A post in a list.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'th-card th-post' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="th-post__img" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'medium_large' ); ?></a>
	<?php endif; ?>
	<div class="th-post__body">
		<?php the_title( '<h2 class="th-post__title"><a href="' . esc_url( get_permalink() ) . '">', '</a></h2>' ); ?>
		<?php if ( 'post' === get_post_type() ) : ?>
			<?php thaven_posted_on(); ?>
		<?php endif; ?>
		<div class="th-post__excerpt"><?php the_excerpt(); ?></div>
	</div>
</article>
