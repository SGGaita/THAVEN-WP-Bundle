<?php
/**
 * Footer.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;
?>
</div><!-- #content -->
<?php if ( ! thaven_elementor_location( 'footer' ) ) : ?>
	<?php if ( get_theme_mod( 'thaven_footer_trust', true ) ) : ?>
		<div class="th-trustbar">
			<div class="th-wrap">
				<?php
				if ( shortcode_exists( 'thaven_trust' ) ) {
					echo do_shortcode( '[thaven_trust]' );
				} else {
					?>
					<ul class="th-trust">
						<li><?php thaven_the_icon( 'phone', 22 ); ?><span><?php esc_html_e( 'M-Pesa & Card Accepted', 'thaven' ); ?></span></li>
						<li><?php thaven_the_icon( 'truck', 22 ); ?><span><?php esc_html_e( 'Same-Day Nairobi Delivery', 'thaven' ); ?></span></li>
						<li><?php thaven_the_icon( 'shield', 22 ); ?><span><?php esc_html_e( '6-Month Warranty', 'thaven' ); ?></span></li>
					</ul>
					<?php
				}
				?>
			</div>
		</div>
	<?php endif; ?>
	<footer class="th-footer">
		<div class="th-wrap th-footer__cols">
			<div class="th-footer__col">
				<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
					<?php dynamic_sidebar( 'footer-1' ); ?>
				<?php else : ?>
					<div class="th-footer__brand"><?php thaven_logo(); ?></div>
					<p class="th-footer__about"><?php echo esc_html( get_theme_mod( 'thaven_footer_about', __( 'Quality new and ex-UK laptops, genuine spare parts and fast, honest repairs.', 'thaven' ) ) ); ?></p>
				<?php endif; ?>
			</div>
			<div class="th-footer__col">
				<?php if ( is_active_sidebar( 'footer-2' ) ) : ?>
					<?php dynamic_sidebar( 'footer-2' ); ?>
				<?php else : ?>
					<h2 class="th-foot__h"><?php esc_html_e( 'Shop & help', 'thaven' ); ?></h2>
					<?php
					if ( has_nav_menu( 'footer' ) ) {
						wp_nav_menu(
							array(
								'theme_location' => 'footer',
								'container'      => false,
								'menu_class'     => 'th-footer__menu',
								'depth'          => 1,
							)
						);
					}
					?>
				<?php endif; ?>
			</div>
			<div class="th-footer__col">
				<?php if ( is_active_sidebar( 'footer-3' ) ) : ?>
					<?php dynamic_sidebar( 'footer-3' ); ?>
				<?php else : ?>
					<h2 class="th-foot__h"><?php esc_html_e( 'Visit or call', 'thaven' ); ?></h2>
					<ul class="th-footer__contact">
						<li><?php thaven_the_icon( 'pin', 18 ); ?> <span class="th-footer__address"><?php echo esc_html( get_theme_mod( 'thaven_footer_address', __( 'Moi Avenue, Nairobi CBD', 'thaven' ) ) ); ?></span></li>
						<li><?php thaven_the_icon( 'clock', 18 ); ?> <span class="th-footer__hours"><?php echo esc_html( get_theme_mod( 'thaven_footer_hours', __( 'Mon–Sat 8am–7pm', 'thaven' ) ) ); ?></span></li>
						<?php if ( function_exists( 'thaven_setting' ) && thaven_setting( 'whatsapp_number' ) ) : ?>
							<li><?php thaven_the_icon( 'phone', 18 ); ?> <a href="<?php echo esc_url( thaven_wa_url() ); ?>" target="_blank" rel="noopener" data-th-wa="0"><?php echo esc_html( thaven_setting( 'whatsapp_number' ) ); ?></a></li>
						<?php endif; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
		<div class="th-footer__bottom"><div class="th-wrap">
			<span class="th-footer__copy"><?php echo thaven_copyright(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?></span>
			<span class="th-footer__credit">
				<?php
				/* translators: %s: Ascension Dynamics link */
				printf( esc_html__( 'THAVEN theme by %s', 'thaven' ), '<a href="https://ascensiondynamics.co/" target="_blank" rel="noopener">Ascension Dynamics</a>' );
				?>
			</span>
		</div></div>
	</footer>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
