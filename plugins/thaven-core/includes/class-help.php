<?php
/**
 * Help: the admin Help Center (THAVEN › Help), contextual help tabs on THAVEN and WooCommerce
 * screens, the customer Help & FAQ ([thaven_help]) and the bundled documentation.
 *
 * @package THAVEN
 */

defined( 'ABSPATH' ) || exit;

/**
 * Help.
 */
class Thaven_Help {

	const SLUG = 'thaven-help';

	/**
	 * Hook in.
	 */
	public static function init() {
		if ( is_admin() ) {
			add_action( 'current_screen', array( __CLASS__, 'help_tabs' ) );
		}
	}

	/**
	 * Articles for a context.
	 *
	 * @param string $context admin|faq.
	 * @return array[]
	 */
	public static function articles( $context = 'admin' ) {
		$file     = THAVEN_CORE_DIR . 'includes/help/' . ( 'faq' === $context ? 'faq' : 'admin' ) . '-articles.php';
		$articles = file_exists( $file ) ? include $file : array();
		/**
		 * Filter Help articles. Add, change or remove articles.
		 *
		 * Each article: id, group, title, summary, body (HTML), keywords, screens (admin screen IDs).
		 *
		 * @param array[] $articles Articles.
		 * @param string  $context  admin (Help Center and help tabs) or faq (customer Help & FAQ).
		 */
		$articles = apply_filters( 'thaven_help_articles', (array) $articles, $context );
		$out      = array();
		foreach ( $articles as $a ) {
			if ( empty( $a['id'] ) || empty( $a['title'] ) ) {
				continue;
			}
			$out[ sanitize_key( $a['id'] ) ] = wp_parse_args(
				$a,
				array(
					'group'    => __( 'Other', 'thaven-core' ),
					'summary'  => '',
					'body'     => '',
					'keywords' => '',
					'screens'  => array(),
				)
			);
		}
		return $out;
	}

	/**
	 * Help Center URL.
	 *
	 * @param string $article Article ID.
	 * @return string
	 */
	public static function url( $article = '' ) {
		$url = admin_url( 'admin.php?page=' . self::SLUG );
		return $article ? add_query_arg( 'article', $article, $url ) : $url;
	}

	/**
	 * Bundled documentation URL.
	 *
	 * @return string
	 */
	public static function docs_url() {
		return THAVEN_CORE_URL . 'docs/index.html';
	}

	/**
	 * Body with link tokens replaced, sanitized.
	 *
	 * Tokens: {url:KEY} (see token_url), {help:ID} (link to another article), {store} (site name).
	 *
	 * @param array  $a       Article.
	 * @param string $context admin|faq.
	 * @return string
	 */
	public static function body( $a, $context = 'admin' ) {
		$all  = self::articles( $context );
		$html = str_replace( '{store}', esc_html( get_bloginfo( 'name' ) ), $a['body'] );
		$html = preg_replace_callback(
			'/\{(url|help):([a-z0-9_:-]+)\}/',
			function ( $m ) use ( $all, $context ) {
				if ( 'help' === $m[1] ) {
					if ( ! isset( $all[ $m[2] ] ) ) {
						return '';
					}
					$href = 'faq' === $context ? '#th-faq-' . $m[2] : self::url( $m[2] );
					return '<a href="' . esc_url( $href ) . '" data-th-help-link="' . esc_attr( $m[2] ) . '">' . esc_html( $all[ $m[2] ]['title'] ) . '</a>';
				}
				return esc_url( self::token_url( $m[2] ) );
			},
			$html
		);
		return wp_kses_post( $html );
	}

	/**
	 * URL for a {url:…} token.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function token_url( $key ) {
		$parts = explode( ':', $key );
		$map   = array(
			'dashboard'  => admin_url( 'admin.php?page=thaven' ),
			'settings'   => admin_url( 'admin.php?page=thaven-settings' ),
			'setup'      => admin_url( 'admin.php?page=thaven-setup' ),
			'demo'       => admin_url( 'admin.php?page=thaven-demo' ),
			'hero'       => admin_url( 'admin.php?page=thaven-hero' ),
			'board'      => admin_url( 'admin.php?page=thaven-repair-board' ),
			'repairs'    => admin_url( 'edit.php?post_type=thaven_repair' ),
			'products'   => admin_url( 'edit.php?post_type=product' ),
			'new'        => admin_url( 'post-new.php?post_type=product' ),
			'categories' => admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ),
			'attributes' => admin_url( 'edit.php?post_type=product&page=product_attributes' ),
			'orders'     => admin_url( 'admin.php?page=wc-orders' ),
			'wc'         => admin_url( 'admin.php?page=wc-settings' ),
			'shipping'   => admin_url( 'admin.php?page=wc-settings&tab=shipping' ),
			'payments'   => admin_url( 'admin.php?page=wc-settings&tab=checkout' ),
			'customize'  => admin_url( 'customize.php' ),
			'menus'      => admin_url( 'nav-menus.php' ),
			'pages'      => admin_url( 'edit.php?post_type=page' ),
			'plugins'    => admin_url( 'plugin-install.php?s=elementor&tab=search&type=term' ),
			'docs'       => self::docs_url(),
			'home'       => home_url( '/' ),
		);
		if ( 'settings' === $parts[0] && isset( $parts[1] ) ) {
			return $map['settings'] . '#th-set-' . $parts[1];
		}
		return isset( $map[ $parts[0] ] ) ? $map[ $parts[0] ] : '#';
	}

	/**
	 * Render the Help Center (THAVEN › Help).
	 */
	public static function page() {
		$articles = self::articles( 'admin' );
		$current  = isset( $_GET['article'] ) ? sanitize_key( $_GET['article'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( $articles[ $current ] ) ) {
			$current = (string) key( $articles );
		}
		$groups = array();
		foreach ( $articles as $id => $a ) {
			$groups[ $a['group'] ][ $id ] = $a;
		}
		?>
		<div class="wrap th-help" data-th-help>
			<div class="th-help__top">
				<div>
					<h1><?php esc_html_e( 'THAVEN Help Center', 'thaven-core' ); ?></h1>
					<p class="th-help__lede"><?php esc_html_e( 'Step-by-step guides for running your store: products and specs, orders and delivery, repairs, WhatsApp, the home page, Elementor and set-up.', 'thaven-core' ); ?></p>
				</div>
				<label class="th-help__search">
					<span class="screen-reader-text"><?php esc_html_e( 'Search help', 'thaven-core' ); ?></span>
					<span class="dashicons dashicons-search" aria-hidden="true"></span>
					<input type="search" placeholder="<?php esc_attr_e( 'Search help, e.g. M-Pesa, warranty, repair', 'thaven-core' ); ?>" data-th-help-search autocomplete="off">
				</label>
			</div>
			<div class="th-help__layout">
				<nav class="th-help__nav" aria-label="<?php esc_attr_e( 'Help articles', 'thaven-core' ); ?>">
					<?php foreach ( $groups as $group => $items ) : ?>
						<div class="th-help__group" data-th-help-group>
							<h2><?php echo esc_html( $group ); ?></h2>
							<ul>
								<?php foreach ( $items as $id => $a ) : ?>
									<li data-th-help-item="<?php echo esc_attr( $id ); ?>" data-search="<?php echo esc_attr( strtolower( $a['title'] . ' ' . $a['summary'] . ' ' . $a['keywords'] . ' ' . wp_strip_all_tags( $a['body'] ) ) ); ?>">
										<a href="<?php echo esc_url( self::url( $id ) ); ?>"<?php echo $id === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $a['title'] ); ?></a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endforeach; ?>
					<p class="th-help__empty" data-th-help-empty hidden><?php esc_html_e( 'No guides match. Try another word.', 'thaven-core' ); ?></p>
				</nav>
				<main class="th-help__main">
					<?php foreach ( $articles as $id => $a ) : ?>
						<article class="th-help__article" id="th-help-<?php echo esc_attr( $id ); ?>" data-th-help-article="<?php echo esc_attr( $id ); ?>"<?php echo $id === $current ? '' : ' hidden'; ?>>
							<p class="th-help__crumb"><?php echo esc_html( $a['group'] ); ?></p>
							<h2><?php echo esc_html( $a['title'] ); ?></h2>
							<?php if ( $a['summary'] ) : ?>
								<p class="th-help__summary"><?php echo esc_html( $a['summary'] ); ?></p>
							<?php endif; ?>
							<div class="th-help__body"><?php echo self::body( $a ); // phpcs:ignore WordPress.Security.EscapeOutput -- kses'd. ?></div>
						</article>
					<?php endforeach; ?>
					<aside class="th-help__more">
						<div>
							<h3><?php esc_html_e( 'Documentation', 'thaven-core' ); ?></h3>
							<p><?php esc_html_e( 'The full THAVEN guide in one page: installation, every setting, shortcodes, Elementor widgets, template overrides and hooks.', 'thaven-core' ); ?></p>
							<a class="button" href="<?php echo esc_url( self::docs_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open documentation', 'thaven-core' ); ?></a>
						</div>
						<div>
							<h3><?php esc_html_e( 'System status', 'thaven-core' ); ?></h3>
							<?php echo self::status_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</div>
						<div>
							<h3><?php esc_html_e( 'Support', 'thaven-core' ); ?></h3>
							<p><?php esc_html_e( 'Stuck, or need a custom feature? The THAVEN team at Ascension Dynamics can help.', 'thaven-core' ); ?></p>
							<a class="button button-primary" href="https://ascensiondynamics.co/" target="_blank" rel="noopener"><?php esc_html_e( 'Contact Ascension Dynamics', 'thaven-core' ); ?></a>
						</div>
					</aside>
				</main>
			</div>
			<p class="th-help__credit">
				<?php
				/* translators: %s: Ascension Dynamics link */
				printf( esc_html__( 'THAVEN is made by %s.', 'thaven-core' ), '<a href="https://ascensiondynamics.co/" target="_blank" rel="noopener">Ascension Dynamics</a>' );
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * System status checklist.
	 *
	 * @return string
	 */
	public static function status_html() {
		$theme  = wp_get_theme();
		$checks = array(
			array( __( 'WooCommerce active', 'thaven-core' ), thaven_wc_active(), defined( 'WC_VERSION' ) ? WC_VERSION : '' ),
			array( __( 'THAVEN theme active', 'thaven-core' ), 'thaven' === get_template(), $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ),
			array( __( 'Elementor active (optional)', 'thaven-core' ), defined( 'ELEMENTOR_VERSION' ), defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : __( 'Not installed', 'thaven-core' ) ),
			array( __( 'WhatsApp number set', 'thaven-core' ), (bool) thaven_wa_number(), (string) thaven_setting( 'whatsapp_number' ) ),
			array( __( 'Pretty permalinks', 'thaven-core' ), (bool) get_option( 'permalink_structure' ), get_option( 'permalink_structure' ) ? get_option( 'permalink_structure' ) : __( 'Plain', 'thaven-core' ) ),
			array( __( 'PHP 7.4 or newer', 'thaven-core' ), version_compare( PHP_VERSION, '7.4', '>=' ), PHP_VERSION ),
			array( __( 'Repair booking page set', 'thaven-core' ), (bool) thaven_setting( 'repairs_page' ), '' ),
			array( __( 'Payment method enabled', 'thaven-core' ), self::has_gateway(), '' ),
			array( __( 'Store visible to visitors (not "Coming soon")', 'thaven-core' ), 'yes' !== get_option( 'woocommerce_coming_soon' ), '' ),
		);
		$h      = '<ul class="th-status">';
		foreach ( $checks as $c ) {
			$h .= '<li class="' . ( $c[1] ? 'is-ok' : 'is-warn' ) . '"><span class="dashicons dashicons-' . ( $c[1] ? 'yes-alt' : 'warning' ) . '" aria-hidden="true"></span> ' . esc_html( $c[0] ) . ( $c[2] ? ' <small>' . esc_html( $c[2] ) . '</small>' : '' ) . '</li>';
		}
		return $h . '</ul>';
	}

	/**
	 * Is any payment gateway enabled?
	 *
	 * @return bool
	 */
	public static function has_gateway() {
		if ( ! thaven_wc_active() || ! WC()->payment_gateways() ) {
			return false;
		}
		foreach ( WC()->payment_gateways()->payment_gateways() as $g ) {
			if ( 'yes' === $g->enabled ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Contextual help tabs.
	 *
	 * @param WP_Screen $screen Screen.
	 */
	public static function help_tabs( $screen ) {
		if ( ! $screen || ! current_user_can( 'manage_woocommerce' ) || false !== strpos( $screen->id, self::SLUG ) ) {
			return;
		}
		$ours = 'thaven_repair' === $screen->post_type || false !== strpos( $screen->id, 'thaven' );
		$list = array();
		foreach ( self::articles( 'admin' ) as $id => $a ) {
			if ( in_array( $screen->id, (array) $a['screens'], true ) ) {
				$list[ $id ] = $a;
			}
		}
		if ( ! $list && ! $ours ) {
			return;
		}
		foreach ( array_slice( $list, 0, 5, true ) as $id => $a ) {
			$screen->add_help_tab(
				array(
					'id'       => 'thaven-' . $id,
					'priority' => $ours ? 10 : 40,
					'title'    => $a['title'],
					'content'  => '<h2>' . esc_html( $a['title'] ) . '</h2>' . self::body( $a ),
				)
			);
		}
		if ( ! $list ) {
			$screen->add_help_tab(
				array(
					'id'      => 'thaven-help-center',
					'title'   => __( 'THAVEN Help', 'thaven-core' ),
					'content' => '<p>' . esc_html__( 'Step-by-step guides for every part of THAVEN are in the Help Center.', 'thaven-core' ) . '</p><p><a class="button" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open the Help Center', 'thaven-core' ) . '</a></p>',
				)
			);
		}
		$sidebar  = '<p><strong>' . esc_html__( 'THAVEN', 'thaven-core' ) . '</strong></p>';
		$sidebar .= '<p><a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Help Center', 'thaven-core' ) . '</a></p>';
		$sidebar .= '<p><a href="' . esc_url( self::docs_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Documentation', 'thaven-core' ) . '</a></p>';
		$sidebar .= '<p><a href="https://ascensiondynamics.co/" target="_blank" rel="noopener">' . esc_html__( 'Support', 'thaven-core' ) . '</a></p>';
		$screen->set_help_sidebar( ( $ours ? '' : $screen->get_help_sidebar() ) . $sidebar );
	}

	/**
	 * Customer Help & FAQ (accordion with a search box).
	 *
	 * @param bool   $search Show the search box.
	 * @param string $title  Optional heading.
	 * @return string
	 */
	public static function faq_html( $search = true, $title = '' ) {
		$groups = array();
		foreach ( self::articles( 'faq' ) as $id => $a ) {
			$groups[ $a['group'] ][ $id ] = $a;
		}
		$h = '<div class="th-faq" data-th-faq>';
		if ( $title ) {
			$h .= '<h2 class="th-faq__title">' . esc_html( $title ) . '</h2>';
		}
		if ( $search ) {
			$h .= '<label class="th-faq__search"><span class="screen-reader-text">' . esc_html__( 'Search help', 'thaven-core' ) . '</span>' . thaven_icon( 'search', 20 ) . '<input type="search" placeholder="' . esc_attr__( 'Search, e.g. M-Pesa, delivery, warranty', 'thaven-core' ) . '" data-th-faq-search autocomplete="off"></label>';
		}
		$h .= '<nav class="th-faq__groups" aria-label="' . esc_attr__( 'Help topics', 'thaven-core' ) . '">';
		foreach ( array_keys( $groups ) as $g ) {
			$h .= '<a href="#th-faq-g-' . esc_attr( sanitize_title( $g ) ) . '">' . esc_html( $g ) . '</a>';
		}
		$h .= '</nav>';
		foreach ( $groups as $g => $items ) {
			$h .= '<section class="th-faq__group" id="th-faq-g-' . esc_attr( sanitize_title( $g ) ) . '" data-th-faq-group><h3>' . esc_html( $g ) . '</h3>';
			foreach ( $items as $id => $a ) {
				$h .= '<details class="th-faq__item" id="th-faq-' . esc_attr( $id ) . '" data-search="' . esc_attr( strtolower( $a['title'] . ' ' . $a['keywords'] . ' ' . wp_strip_all_tags( $a['body'] ) ) ) . '"><summary>' . esc_html( $a['title'] ) . '</summary><div class="th-faq__body">' . self::body( $a, 'faq' ) . '</div></details>';
			}
			$h .= '</section>';
		}
		$h .= '<p class="th-faq__empty" data-th-faq-empty hidden>' . esc_html__( 'No answers match. Ask us on WhatsApp and we will help.', 'thaven-core' ) . '</p>';
		if ( thaven_wa_url() ) {
			$h .= '<div class="th-faq__contact"><b>' . esc_html__( 'Still need help?', 'thaven-core' ) . '</b><span>' . esc_html__( 'Our team usually replies within minutes during opening hours.', 'thaven-core' ) . '</span>' . Thaven_WhatsApp::button( Thaven_WhatsApp::greeting() . __( 'I need some help.', 'thaven-core' ), __( 'Chat on WhatsApp', 'thaven-core' ) ) . '</div>';
		}
		return $h . '</div>';
	}
}
