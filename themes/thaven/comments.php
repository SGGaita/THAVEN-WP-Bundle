<?php
/**
 * Comments.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="th-comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="th-comments__title">
			<?php
			/* translators: %d: number of comments */
			printf( esc_html( _n( '%d comment', '%d comments', get_comments_number(), 'thaven' ) ), (int) get_comments_number() );
			?>
		</h2>
		<ol class="th-comments__list">
		<?php
		wp_list_comments(
			array(
				'style' => 'ol',
				'short_ping' => true,
				'avatar_size' => 40,
			)
		);
		?>
										</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>
	<?php comment_form(); ?>
</section>
