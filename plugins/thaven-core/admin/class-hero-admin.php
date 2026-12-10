<?php
/**
 * THAVEN › Hero slides screen.
 *
 * @package ThavenCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Edit the home hero slides.
 */
class Thaven_Hero_Admin {

	const SLUG = 'thaven-hero';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_post_thaven_hero_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Menu item, right after the dashboard.
	 */
	public static function menu() {
		add_submenu_page( 'thaven', __( 'Hero slides', 'thaven-core' ), __( 'Hero slides', 'thaven-core' ), 'manage_woocommerce', self::SLUG, array( __CLASS__, 'page' ), 1 );
	}

	/**
	 * Screen URL.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/**
	 * Media picker and the slide editor script.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'thaven-hero-admin', THAVEN_CORE_URL . 'assets/js/hero-admin.js', array( 'jquery' ), Thaven_Assets::ver( 'assets/js/hero-admin.js' ), true );
		wp_localize_script(
			'thaven-hero-admin',
			'thavenHero',
			array(
				'choose'  => __( 'Choose picture', 'thaven-core' ),
				'use'     => __( 'Use this picture', 'thaven-core' ),
				'confirm' => __( 'Remove this slide?', 'thaven-core' ),
				'untitled' => __( '(no title)', 'thaven-core' ),
			)
		);
	}

	/**
	 * Save.
	 */
	public static function save() {
		check_admin_referer( 'thaven_hero' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'thaven-core' ) );
		}
		$raw = isset( $_POST['thaven_hero'] ) ? wp_unslash( $_POST['thaven_hero'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in Thaven_Hero::sanitize().
		if ( isset( $raw['slides'] ) && is_array( $raw['slides'] ) ) {
			unset( $raw['slides']['__i__'] );
		}
		update_option( Thaven_Hero::OPTION, Thaven_Hero::sanitize( $raw ), false );
		delete_option( 'thaven_demo_hero' );
		wp_safe_redirect( add_query_arg( 'saved', '1', self::url() ) );
		exit;
	}

	/**
	 * Screen.
	 */
	public static function page() {
		$o = Thaven_Hero::get();
		?>
		<div class="wrap th-admin th-hero-admin">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Hero slides', 'thaven-core' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank"><?php esc_html_e( 'View home page', 'thaven-core' ); ?></a>
			<hr class="wp-header-end">
			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Hero slides saved.', 'thaven-core' ); ?></p></div>
			<?php endif; ?>
			<p class="description"><?php esc_html_e( 'The big banner at the top of the home page. One slide shows as a still banner; two or more become a slideshow that visitors can swipe.', 'thaven-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-th-hero-form>
				<?php wp_nonce_field( 'thaven_hero' ); ?>
				<input type="hidden" name="action" value="thaven_hero_save">

				<div class="th-card th-hero-settings">
					<h2><?php esc_html_e( 'Height and slideshow', 'thaven-core' ); ?></h2>
					<fieldset class="th-hero-heights">
						<legend><?php esc_html_e( 'Height on computers', 'thaven-core' ); ?></legend>
						<?php foreach ( Thaven_Hero::heights() as $key => $h ) : ?>
							<label class="th-hero-height">
								<input type="radio" name="thaven_hero[height]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $o['height'], $key ); ?>>
								<span class="th-hero-height__shape th-hero-height__shape--<?php echo esc_attr( $key ); ?>" aria-hidden="true"></span>
								<b><?php echo esc_html( $h[0] ); ?></b>
								<small>
									<?php
									if ( $h[1] ) {
										echo esc_html( $h[1] . 'px' );
									} elseif ( 'full' === $key ) {
										esc_html_e( 'Fills the screen', 'thaven-core' );
									} else {
										esc_html_e( 'Your own height', 'thaven-core' );
									}
									?>
								</small>
							</label>
						<?php endforeach; ?>
					</fieldset>
					<div class="th-hero-fields th-hero-fields--3">
						<p data-th-show-if-height="custom">
							<label for="th-hero-hpx"><?php esc_html_e( 'Custom height (px)', 'thaven-core' ); ?></label>
							<input id="th-hero-hpx" type="number" min="240" max="1000" step="10" name="thaven_hero[height_px]" value="<?php echo esc_attr( (string) $o['height_px'] ); ?>" class="small-text">
						</p>
						<p>
							<label for="th-hero-mpx"><?php esc_html_e( 'Height on phones (px)', 'thaven-core' ); ?></label>
							<input id="th-hero-mpx" type="number" min="0" max="900" step="10" name="thaven_hero[mobile_px]" value="<?php echo esc_attr( $o['mobile_px'] ? (string) $o['mobile_px'] : '' ); ?>" class="small-text" placeholder="<?php esc_attr_e( 'Auto', 'thaven-core' ); ?>">
							<span class="description"><?php esc_html_e( 'Empty = as tall as the text needs.', 'thaven-core' ); ?></span>
						</p>
						<p>
							<label><input type="checkbox" name="thaven_hero[autoplay]" value="1" <?php checked( $o['autoplay'] ); ?>> <?php esc_html_e( 'Move to the next slide automatically every', 'thaven-core' ); ?></label>
							<input type="number" min="3" max="20" name="thaven_hero[interval]" value="<?php echo esc_attr( (string) $o['interval'] ); ?>" class="small-text" aria-label="<?php esc_attr_e( 'Seconds per slide', 'thaven-core' ); ?>"> <?php esc_html_e( 'seconds', 'thaven-core' ); ?>
							<span class="description"><?php esc_html_e( 'It pauses while a visitor points at or taps the banner, and never runs for visitors who ask for reduced motion.', 'thaven-core' ); ?></span>
						</p>
					</div>
				</div>

				<div class="th-hero-slides" data-th-hero-slides>
					<?php
					foreach ( $o['slides'] as $i => $s ) {
						self::slide_form( $s, 's' . $i, $i );
					}
					?>
				</div>
				<template data-th-hero-template><?php self::slide_form( Thaven_Hero::blank_slide(), '__i__', -1 ); ?></template>
				<p class="th-hero-actions">
					<button type="button" class="button" data-th-hero-add><?php esc_html_e( '+ Add slide', 'thaven-core' ); ?></button>
					<?php submit_button( __( 'Save slides', 'thaven-core' ), 'primary', 'submit', false ); ?>
				</p>
			</form>
			<p class="description">
				<?php esc_html_e( 'Links: paste a full address, a path on your site such as /shop/, or {cat:slug} for a product category (for example {cat:chargers}).', 'thaven-core' ); ?>
				<a href="<?php echo esc_url( Thaven_Help::url( 'hero-slides' ) ); ?>"><?php esc_html_e( 'Help: hero slides', 'thaven-core' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * One slide's fields.
	 *
	 * @param array      $s   Slide.
	 * @param string     $key Field key.
	 * @param int        $pos Position (-1 for the template).
	 */
	private static function slide_form( $s, $key, $pos ) {
		$n     = 'thaven_hero[slides][' . $key . ']';
		$id    = 'th-hero-' . $key;
		$thumb = $s['image'] ? wp_get_attachment_image_url( $s['image'], 'medium' ) : '';
		?>
		<details class="th-card th-hero-slide" <?php echo 0 === $pos || -1 === $pos ? 'open' : ''; ?> data-th-hero-slide>
			<summary>
				<span class="th-hero-slide__thumb" style="<?php echo $s['bg'] ? esc_attr( '--th-slide-bg:' . $s['bg'] ) : ''; ?>"><?php echo $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="">' : ''; ?></span>
				<span class="th-hero-slide__name">
					<b data-th-hero-name><?php echo esc_html( $s['title'] ? wp_trim_words( $s['title'], 9 ) : __( '(no title)', 'thaven-core' ) ); ?></b>
					<small><?php echo 'background' === $s['layout'] ? esc_html__( 'Background picture', 'thaven-core' ) : esc_html__( 'Picture on the right', 'thaven-core' ); ?><?php echo $s['enabled'] ? '' : ' · ' . esc_html__( 'Hidden', 'thaven-core' ); ?></small>
				</span>
				<span class="th-hero-slide__tools">
					<button type="button" class="button-link" data-th-hero-move="-1" aria-label="<?php esc_attr_e( 'Move up', 'thaven-core' ); ?>">&#8593;</button>
					<button type="button" class="button-link" data-th-hero-move="1" aria-label="<?php esc_attr_e( 'Move down', 'thaven-core' ); ?>">&#8595;</button>
					<button type="button" class="button-link" data-th-hero-copy><?php esc_html_e( 'Duplicate', 'thaven-core' ); ?></button>
					<button type="button" class="button-link button-link-delete" data-th-hero-remove><?php esc_html_e( 'Remove', 'thaven-core' ); ?></button>
				</span>
			</summary>
			<div class="th-hero-slide__body">
				<div class="th-hero-fields">
					<p class="th-hero-fields__wide">
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Show this slide', 'thaven-core' ); ?></label>
					</p>
					<fieldset class="th-hero-fields__wide th-hero-layouts">
						<legend><?php esc_html_e( 'Layout', 'thaven-core' ); ?></legend>
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[layout]" value="split" <?php checked( $s['layout'], 'split' ); ?>> <span class="th-hero-layout th-hero-layout--split" aria-hidden="true"><i></i><i></i></span><?php esc_html_e( 'Text left, picture right', 'thaven-core' ); ?></label>
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[layout]" value="background" <?php checked( $s['layout'], 'background' ); ?>> <span class="th-hero-layout th-hero-layout--background" aria-hidden="true"><i></i></span><?php esc_html_e( 'Picture fills the background', 'thaven-core' ); ?></label>
					</fieldset>
					<p>
						<label for="<?php echo esc_attr( $id ); ?>-label"><?php esc_html_e( 'Small label above the title', 'thaven-core' ); ?></label>
						<input id="<?php echo esc_attr( $id ); ?>-label" type="text" class="widefat" name="<?php echo esc_attr( $n ); ?>[label]" value="<?php echo esc_attr( $s['label'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Back to school', 'thaven-core' ); ?>">
					</p>
					<p>
						<label for="<?php echo esc_attr( $id ); ?>-offer"><?php esc_html_e( 'Offer line', 'thaven-core' ); ?></label>
						<input id="<?php echo esc_attr( $id ); ?>-offer" type="text" class="widefat" name="<?php echo esc_attr( $n ); ?>[offer]" value="<?php echo esc_attr( $s['offer'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. From KSh 2,500 · Free fitting', 'thaven-core' ); ?>">
					</p>
					<p class="th-hero-fields__wide">
						<label for="<?php echo esc_attr( $id ); ?>-title"><?php esc_html_e( 'Title', 'thaven-core' ); ?></label>
						<textarea id="<?php echo esc_attr( $id ); ?>-title" class="widefat" rows="2" name="<?php echo esc_attr( $n ); ?>[title]" data-th-hero-title><?php echo esc_textarea( $s['title'] ); ?></textarea>
					</p>
					<p class="th-hero-fields__wide">
						<label for="<?php echo esc_attr( $id ); ?>-text"><?php esc_html_e( 'Text under the title', 'thaven-core' ); ?></label>
						<textarea id="<?php echo esc_attr( $id ); ?>-text" class="widefat" rows="2" name="<?php echo esc_attr( $n ); ?>[text]"><?php echo esc_textarea( $s['text'] ); ?></textarea>
					</p>
					<p>
						<label for="<?php echo esc_attr( $id ); ?>-b1"><?php esc_html_e( 'Button 1 text', 'thaven-core' ); ?></label>
						<input id="<?php echo esc_attr( $id ); ?>-b1" type="text" class="widefat" name="<?php echo esc_attr( $n ); ?>[btn1_text]" value="<?php echo esc_attr( $s['btn1_text'] ); ?>">
					</p>
					<p>
						<label for="<?php echo esc_attr( $id ); ?>-b1u"><?php esc_html_e( 'Button 1 link', 'thaven-core' ); ?></label>
						<input id="<?php echo esc_attr( $id ); ?>-b1u" type="text" class="widefat code" name="<?php echo esc_attr( $n ); ?>[btn1_url]" value="<?php echo esc_attr( $s['btn1_url'] ); ?>" placeholder="{cat:laptops}">
					</p>
					<p>
						<label for="<?php echo esc_attr( $id ); ?>-b2"><?php esc_html_e( 'Button 2 text', 'thaven-core' ); ?></label>
						<input id="<?php echo esc_attr( $id ); ?>-b2" type="text" class="widefat" name="<?php echo esc_attr( $n ); ?>[btn2_text]" value="<?php echo esc_attr( $s['btn2_text'] ); ?>">
					</p>
					<p>
						<label for="<?php echo esc_attr( $id ); ?>-b2u"><?php esc_html_e( 'Button 2 link', 'thaven-core' ); ?></label>
						<input id="<?php echo esc_attr( $id ); ?>-b2u" type="text" class="widefat code" name="<?php echo esc_attr( $n ); ?>[btn2_url]" value="<?php echo esc_attr( $s['btn2_url'] ); ?>" placeholder="/shop/">
					</p>
					<p>
						<label for="<?php echo esc_attr( $id ); ?>-wa"><?php esc_html_e( 'WhatsApp button text', 'thaven-core' ); ?></label>
						<input id="<?php echo esc_attr( $id ); ?>-wa" type="text" class="widefat" name="<?php echo esc_attr( $n ); ?>[wa_text]" value="<?php echo esc_attr( $s['wa_text'] ); ?>">
						<span class="description"><?php esc_html_e( 'Empty hides it.', 'thaven-core' ); ?></span>
					</p>
					<p>
						<label for="<?php echo esc_attr( $id ); ?>-bg"><?php esc_html_e( 'Background colour', 'thaven-core' ); ?></label>
						<span class="th-hero-color">
							<input id="<?php echo esc_attr( $id ); ?>-bg" type="color" value="<?php echo esc_attr( $s['bg'] ? $s['bg'] : '#1f2a3a' ); ?>" data-th-hero-color>
							<input type="text" class="code" name="<?php echo esc_attr( $n ); ?>[bg]" value="<?php echo esc_attr( $s['bg'] ); ?>" placeholder="<?php esc_attr_e( 'Theme colour', 'thaven-core' ); ?>" size="9" data-th-hero-color-text>
						</span>
					</p>
					<div class="th-hero-fields__wide th-hero-media">
						<span class="th-hero-media__label"><?php esc_html_e( 'Picture', 'thaven-core' ); ?></span>
						<span class="th-hero-media__preview" data-th-hero-preview><?php echo $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="">' : ''; ?></span>
						<input type="hidden" name="<?php echo esc_attr( $n ); ?>[image]" value="<?php echo esc_attr( (string) $s['image'] ); ?>" data-th-hero-image>
						<button type="button" class="button" data-th-hero-pick><?php esc_html_e( 'Choose picture', 'thaven-core' ); ?></button>
						<button type="button" class="button-link button-link-delete" data-th-hero-clear <?php echo $s['image'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove picture', 'thaven-core' ); ?></button>
						<span class="description"><?php esc_html_e( 'Right-hand picture: a transparent PNG or illustration about 900 × 500 px. Background picture: a wide photo at least 1920 × 800 px; the text side is darkened automatically.', 'thaven-core' ); ?></span>
					</div>
				</div>
			</div>
		</details>
		<?php
	}
}
