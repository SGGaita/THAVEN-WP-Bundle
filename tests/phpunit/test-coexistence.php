<?php
/**
 * The theme and the plugin can load in either order: no function is declared by both.
 * (Activating THAVEN Core while the THAVEN theme is active loads the theme first.)
 *
 * @package THAVEN
 */

/**
 * Coexistence tests.
 */
class Test_Thaven_Coexistence extends WP_UnitTestCase {

	/**
	 * Global function names declared in a folder.
	 *
	 * @param string $dir Folder.
	 * @return string[]
	 */
	private function functions_in( $dir ) {
		$names = array();
		$it    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir ) );
		foreach ( $it as $f ) {
			if ( 'php' !== $f->getExtension() ) {
				continue;
			}
			$tokens = token_get_all( file_get_contents( $f->getPathname() ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$depth  = 0;
			$class  = false;
			foreach ( $tokens as $i => $t ) {
				if ( is_array( $t ) && in_array( $t[0], array( T_CLASS, T_TRAIT, T_INTERFACE ), true ) ) {
					$class = true;
				}
				if ( '{' === $t || ( is_array( $t ) && in_array( $t[0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) ) {
					++$depth;
				} elseif ( '}' === $t ) {
					--$depth;
					if ( 0 === $depth ) {
						$class = false;
					}
				}
				if ( ! $class && is_array( $t ) && T_FUNCTION === $t[0] ) {
					for ( $j = $i + 1; isset( $tokens[ $j ] ); $j++ ) {
						if ( is_array( $tokens[ $j ] ) && T_STRING === $tokens[ $j ][0] ) {
							$names[] = strtolower( $tokens[ $j ][1] );
							break;
						}
						if ( '(' === $tokens[ $j ] ) {
							break;
						}
					}
				}
			}
		}
		return array_unique( $names );
	}

	public function test_no_function_is_declared_by_both() {
		$theme  = $this->functions_in( THAVEN_TESTS_ROOT . '/themes/thaven' );
		$plugin = $this->functions_in( THAVEN_TESTS_ROOT . '/plugins/thaven-core' );
		$this->assertContains( 'thaven_theme_icon', $theme );
		$this->assertContains( 'thaven_icon', $plugin );
		$this->assertSame( array(), array_values( array_intersect( $theme, $plugin ) ) );
	}

	public function test_theme_icon_uses_plugin_icons() {
		require_once THAVEN_TESTS_ROOT . '/themes/thaven/inc/template-tags.php';
		$this->assertStringContainsString( 'th-icon--whatsapp', thaven_theme_icon( 'whatsapp' ) );
		$this->assertStringContainsString( '<svg', thaven_theme_icon_fallback( 'cart' ) );
		$this->assertSame( '', thaven_theme_icon_fallback( 'nope' ) );
	}
}
