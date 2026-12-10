<?php
/**
 * Blog sidebar.
 *
 * @package THAVEN_Theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_active_sidebar( 'blog' ) ) {
	return;
}
?>
<aside class="th-sidebar" aria-label="<?php esc_attr_e( 'Sidebar', 'thaven' ); ?>"><?php dynamic_sidebar( 'blog' ); ?></aside>
