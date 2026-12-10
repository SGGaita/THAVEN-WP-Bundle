/**
 * THAVEN theme: mobile menu and the shop filters drawer.
 */
( function () {
	'use strict';
	var root = document.documentElement;

	document.addEventListener( 'click', function ( e ) {
		var toggle = e.target.closest( '[data-th-menu]' );
		if ( toggle ) {
			var open = ! root.classList.contains( 'th-menu-open' );
			root.classList.toggle( 'th-menu-open', open );
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			return;
		}
		if ( e.target.closest( '[data-th-filters-open]' ) ) {
			root.classList.add( 'th-filters-open' );
			var side = document.getElementById( 'th-filters' );
			if ( side ) {
				var first = side.querySelector( 'input, button, a' );
				if ( first ) {
					first.focus();
				}
			}
			return;
		}
		if ( e.target.closest( '[data-th-filters-close]' ) || ( root.classList.contains( 'th-filters-open' ) && ! e.target.closest( '#th-filters' ) ) ) {
			root.classList.remove( 'th-filters-open' );
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key !== 'Escape' ) {
			return;
		}
		if ( root.classList.contains( 'th-filters-open' ) ) {
			root.classList.remove( 'th-filters-open' );
			var b = document.querySelector( '[data-th-filters-open]' );
			if ( b ) {
				b.focus();
			}
		}
		if ( root.classList.contains( 'th-menu-open' ) ) {
			root.classList.remove( 'th-menu-open' );
			var m = document.querySelector( '[data-th-menu]' );
			if ( m ) {
				m.setAttribute( 'aria-expanded', 'false' );
				m.focus();
			}
		}
	} );
}() );
