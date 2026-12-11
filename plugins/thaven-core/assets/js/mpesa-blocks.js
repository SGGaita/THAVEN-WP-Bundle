/**
 * M-Pesa payment method in the block checkout.
 */
( function () {
	'use strict';
	var registry = window.wc && window.wc.wcBlocksRegistry;
	var settings = window.wc && window.wc.wcSettings;
	var el = window.wp && window.wp.element && window.wp.element.createElement;
	if ( ! registry || ! settings || ! el ) {
		return;
	}
	var data = settings.getSetting( 'thaven_mpesa_data', {} );
	var decode = window.wp.htmlEntities ? window.wp.htmlEntities.decodeEntities : function ( s ) {
		return s;
	};
	var title = decode( data.title || 'M-Pesa' );

	function Content() {
		return el(
			'div',
			{ className: 'th-mpesa-checkout' },
			data.description ? el( 'p', null, decode( data.description ) ) : null,
			el( 'p', { className: 'th-mpesa-checkout__note' }, decode( data.phoneNote || '' ) ),
			data.demo ? el( 'p', { className: 'th-mpesa-checkout__demo' }, decode( data.demoNote || '' ) ) : null
		);
	}

	function Label() {
		return el(
			'span',
			{ className: 'th-mpesa-label' },
			el( 'span', { className: 'th-mpesa-label__mark', 'aria-hidden': 'true' }, 'M' ),
			title
		);
	}

	registry.registerPaymentMethod( {
		name: 'thaven_mpesa',
		label: el( Label ),
		content: el( Content ),
		edit: el( Content ),
		canMakePayment: function () {
			return true;
		},
		ariaLabel: title,
		supports: { features: data.supports || [ 'products' ] },
	} );
}() );
