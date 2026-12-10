/**
 * THAVEN admin: Help Center navigation and search, confirm buttons.
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( e ) {
		var c = e.target.closest( '[data-th-confirm]' );
		if ( c && ! window.confirm( c.getAttribute( 'data-th-confirm' ) ) ) { // eslint-disable-line no-alert
			e.preventDefault();
		}
	} );

	var help = document.querySelector( '[data-th-help]' );
	if ( ! help ) {
		return;
	}
	function show( id, push ) {
		var art = help.querySelector( '[data-th-help-article="' + id + '"]' );
		if ( ! art ) {
			return;
		}
		help.querySelectorAll( '[data-th-help-article]' ).forEach( function ( a ) {
			a.hidden = a !== art;
		} );
		help.querySelectorAll( '[data-th-help-item] a' ).forEach( function ( a ) {
			if ( a.parentNode.getAttribute( 'data-th-help-item' ) === id ) {
				a.setAttribute( 'aria-current', 'page' );
			} else {
				a.removeAttribute( 'aria-current' );
			}
		} );
		if ( push ) {
			var url = new URL( window.location.href );
			url.searchParams.set( 'article', id );
			window.history.pushState( { article: id }, '', url.toString() );
			art.scrollIntoView( { block: 'start' } );
		}
	}
	help.addEventListener( 'click', function ( e ) {
		var item = e.target.closest( '[data-th-help-item] a' );
		var link = e.target.closest( '[data-th-help-link]' );
		var id = item ? item.parentNode.getAttribute( 'data-th-help-item' ) : ( link ? link.getAttribute( 'data-th-help-link' ) : '' );
		if ( id ) {
			e.preventDefault();
			show( id, true );
		}
	} );
	window.addEventListener( 'popstate', function () {
		var id = new URL( window.location.href ).searchParams.get( 'article' );
		if ( id ) {
			show( id, false );
		}
	} );
	var search = help.querySelector( '[data-th-help-search]' );
	if ( search ) {
		search.addEventListener( 'input', function () {
			var q = search.value.trim().toLowerCase();
			var shown = 0;
			help.querySelectorAll( '[data-th-help-item]' ).forEach( function ( li ) {
				var hit = ! q || li.getAttribute( 'data-search' ).indexOf( q ) > -1;
				li.hidden = ! hit;
				if ( hit ) {
					shown++;
				}
			} );
			help.querySelectorAll( '[data-th-help-group]' ).forEach( function ( g ) {
				g.hidden = ! g.querySelector( '[data-th-help-item]:not([hidden])' );
			} );
			help.querySelector( '[data-th-help-empty]' ).hidden = shown > 0;
		} );
	}
}() );
