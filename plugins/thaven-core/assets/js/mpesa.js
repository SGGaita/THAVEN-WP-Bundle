/**
 * "Check your phone" countdown and status polling (M-Pesa).
 */
( function () {
	'use strict';
	var box = document.querySelector( '[data-th-mpesa]' );
	var cfg = window.thavenMpesa;
	if ( ! box || ! cfg ) {
		return;
	}
	var i18n = cfg.i18n || {};
	var order = box.getAttribute( 'data-order' );
	var key = box.getAttribute( 'data-key' );
	var total = parseInt( box.getAttribute( 'data-timeout' ), 10 ) || 60;
	var left = parseInt( box.getAttribute( 'data-left' ), 10 );
	var state = box.getAttribute( 'data-state' );
	var arc = box.querySelector( '[data-th-mpesa-arc]' );
	var count = box.querySelector( '[data-th-mpesa-count]' );
	var retry = box.querySelector( '[data-th-mpesa-retry]' );
	var msg = box.querySelector( '[data-th-mpesa-msg]' );
	var LEN = 2 * Math.PI * 28;
	var tick = null;
	var poll = null;
	var lateChecks = 0;

	function show( name ) {
		box.querySelector( '.th-mpesa__wait' ).hidden = name !== 'wait';
		box.querySelector( '.th-mpesa__done' ).hidden = name !== 'done';
		box.querySelector( '.th-mpesa__fail' ).hidden = name !== 'fail';
	}
	function draw() {
		if ( count ) {
			count.textContent = String( Math.max( 0, left ) );
		}
		if ( arc ) {
			arc.style.strokeDasharray = LEN;
			arc.style.strokeDashoffset = String( LEN * ( 1 - Math.max( 0, left ) / total ) );
		}
	}
	function apply( s ) {
		state = s.state;
		box.setAttribute( 'data-state', state );
		if ( retry ) {
			retry.hidden = ! s.can_retry;
		}
		if ( state === 'paid' ) {
			stop();
			show( 'done' );
			var r = box.querySelector( '[data-th-mpesa-receipt]' );
			if ( r && s.receipt ) {
				r.textContent = ( i18n.receipt || 'M-Pesa receipt' ) + ' ' + s.receipt;
			}
			var h = box.querySelector( '.th-mpesa__done h2' );
			h.setAttribute( 'tabindex', '-1' );
			h.focus();
			return;
		}
		if ( state === 'failed' || state === 'cancelled' || state === 'timeout' ) {
			clearInterval( tick );
			show( 'fail' );
			box.querySelector( '[data-th-mpesa-fail-title]' ).textContent = state === 'timeout' ? i18n.timeout : i18n.failed;
			box.querySelector( '[data-th-mpesa-fail-text]' ).textContent = s.message || i18n.timeoutTx;
			// A late payment can still arrive: keep checking for a while, more slowly.
			if ( state === 'timeout' && lateChecks < 12 ) {
				return;
			}
			if ( state !== 'timeout' ) {
				stop();
			}
			return;
		}
		left = s.left;
		show( 'wait' );
		draw();
	}
	function stop() {
		clearInterval( tick );
		clearTimeout( poll );
	}
	function url( path ) {
		return cfg.rest + path + '?order=' + encodeURIComponent( order ) + '&key=' + encodeURIComponent( key );
	}
	function check() {
		fetch( url( 'status' ), { credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( s ) {
				if ( s && s.state ) {
					if ( s.state === 'timeout' ) {
						lateChecks++;
					}
					apply( s );
				}
			} )
			.catch( function () {} )
			.then( function () {
				if ( state === 'waiting' || state === 'new' || ( state === 'timeout' && lateChecks < 12 ) ) {
					poll = setTimeout( check, state === 'timeout' ? 10000 : 3000 );
				}
			} );
	}
	function countdown() {
		clearInterval( tick );
		tick = setInterval( function () {
			left--;
			draw();
			if ( left <= 0 ) {
				clearInterval( tick );
			}
		}, 1000 );
	}

	if ( retry ) {
		retry.addEventListener( 'click', function () {
			retry.disabled = true;
			msg.textContent = '';
			fetch( url( 'retry' ), { method: 'POST', credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json().then( function ( j ) {
						return { ok: r.ok, body: j };
					} );
				} )
				.then( function ( res ) {
					if ( ! res.ok ) {
						msg.textContent = ( res.body && res.body.message ) || i18n.error;
						return;
					}
					lateChecks = 0;
					apply( res.body );
					countdown();
					clearTimeout( poll );
					poll = setTimeout( check, 3000 );
					var h = box.querySelector( '.th-mpesa__wait h2' );
					if ( h ) {
						h.setAttribute( 'tabindex', '-1' );
						h.focus();
					}
				} )
				.catch( function () {
					msg.textContent = i18n.error;
				} )
				.then( function () {
					retry.disabled = false;
				} );
		} );
	}

	draw();
	if ( state === 'waiting' || state === 'new' ) {
		countdown();
		poll = setTimeout( check, 3000 );
	} else if ( state === 'timeout' ) {
		poll = setTimeout( check, 5000 );
	}
}() );
