<?php
/**
 * Header.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'thaven' ); ?></a>
<?php if ( ! thaven_elementor_location( 'header' ) ) : ?>
	<?php $thaven_topbar = thaven_topbar_text(); ?>
	<?php if ( $thaven_topbar || has_nav_menu( 'topbar' ) ) : ?>
		<div class="th-topbar"><div class="th-wrap th-topbar__in">
			<span class="th-topbar__text"><?php echo $thaven_topbar; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in thaven_topbar_text(). ?></span>
			<?php
			if ( has_nav_menu( 'topbar' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'topbar',
						'container'      => false,
						'menu_class'     => 'th-topbar__menu',
						'depth'          => 1,
					)
				);
			}
			?>
		</div></div>
	<?php endif; ?>
	<header class="th-header" id="th-header">
		<div class="th-wrap">
			<div class="th-header__row">
				<button type="button" class="th-icon-btn th-menu-toggle" aria-controls="th-nav" aria-expanded="false" data-th-menu>
					<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'thaven' ); ?></span>
					<span class="th-menu-toggle__open"><?php thaven_the_icon( 'menu', 24 ); ?></span>
					<span class="th-menu-toggle__close"><?php thaven_the_icon( 'x', 24 ); ?></span>
				</button>
				<div class="th-header__logo"><?php thaven_logo(); ?></div>
				<div class="th-header__search"><?php thaven_header_search(); ?></div>
				<div class="th-header__icons"><?php thaven_header_icons(); ?></div>
			</div>
			<nav class="th-nav" id="th-nav" aria-label="<?php esc_attr_e( 'Main menu', 'thaven' ); ?>">
				<?php
				if ( has_nav_menu( 'primary' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'primary',
							'container'      => false,
							'menu_class'     => 'th-nav__menu',
							'depth'          => 2,
						)
					);
				} elseif ( current_user_can( 'edit_theme_options' ) ) {
					echo '<ul class="th-nav__menu"><li><a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">' . esc_html__( 'Add a menu', 'thaven' ) . '</a></li></ul>';
				}
				?>
			</nav>
		</div>
	</header>
<?php endif; ?>
<div id="content" class="th-site-content">
