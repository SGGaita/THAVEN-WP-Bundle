/**
 * Customizer live preview for THAVEN colours and footer text.
 */
( function ( api ) {
	'use strict';
	var cfg = window.thavenPresets || { presets: {}, preset: 'techhaven' };
	var keys = [ 'primary', 'band', 'whatsapp', 'accent' ];
	var vars = { primary: '--th-primary', band: '--th-band', whatsapp: '--th-wa', accent: '--th-accent' };

	keys.forEach( function ( k, i ) {
		api( 'thaven_color_' + k, function ( value ) {
			value.bind( function ( to ) {
				var preset = cfg.presets[ cfg.preset ] || [];
				document.documentElement.style.setProperty( vars[ k ], to || preset[ i ] || '' );
			} );
		} );
	} );
	api( 'thaven_container', function ( value ) {
		value.bind( function ( to ) {
			document.documentElement.style.setProperty( '--th-wrap', Math.max( 960, parseInt( to, 10 ) || 1440 ) + 'px' );
		} );
	} );
	[ [ 'thaven_footer_about', '.th-footer__about' ], [ 'thaven_footer_address', '.th-footer__address' ], [ 'thaven_footer_hours', '.th-footer__hours' ] ].forEach( function ( p ) {
		api( p[ 0 ], function ( value ) {
			value.bind( function ( to ) {
				document.querySelectorAll( p[ 1 ] ).forEach( function ( el ) {
					el.textContent = to;
				} );
			} );
		} );
	} );
	api( 'thaven_footer_copyright', function ( value ) {
		value.bind( function ( to ) {
			var el = document.querySelector( '.th-footer__copy' );
			if ( el ) {
				el.textContent = to.replace( '{year}', new Date().getFullYear() ).replace( '{site}', document.title.split( /[–|-]/ ).pop().trim() );
			}
		} );
	} );
}( wp.customize ) );
