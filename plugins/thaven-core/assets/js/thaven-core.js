/**
 * THAVEN Core storefront script: live search suggestions, wishlist and compare toggles,
 * WhatsApp click counts, shop filter auto-submit and the Help & FAQ search.
 * Plain JavaScript, no dependencies.
 */
( function () {
	'use strict';

	var cfg = window.thavenCore || { rest: '/wp-json/thaven/v1/', nonce: '', i18n: {} };
	var t = cfg.i18n || {};

	function api( path, opts ) {
		opts = opts || {};
		var init = {
			method: opts.method || 'GET',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce }
		};
		if ( opts.body ) {
			init.headers[ 'Content-Type' ] = 'application/json';
			init.body = JSON.stringify( opts.body );
		}
		return fetch( cfg.rest + path, init ).then( function ( r ) {
			if ( ! r.ok ) {
				throw new Error( 'HTTP ' + r.status );
			}
			return r.json();
		} );
	}

	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	/* Toast ------------------------------------------------------------- */
	var toastEl, toastTimer;
	function toast( msg ) {
		if ( ! toastEl ) {
			toastEl = document.createElement( 'div' );
			toastEl.className = 'th-toast';
			toastEl.setAttribute( 'role', 'status' );
			toastEl.setAttribute( 'aria-live', 'polite' );
			document.body.appendChild( toastEl );
		}
		toastEl.textContent = msg;
		toastEl.classList.add( 'is-on' );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			toastEl.classList.remove( 'is-on' );
		}, 2600 );
	}

	/* Live search -------------------------------------------------------- */
	function initSearch( form ) {
		var input = form.querySelector( 'input[type="search"]' );
		var box = form.querySelector( '[data-th-suggest]' );
		if ( ! input || ! box ) {
			return;
		}
		var timer, last = '', active = -1;
		input.setAttribute( 'role', 'combobox' );
		input.setAttribute( 'aria-autocomplete', 'list' );
		input.setAttribute( 'aria-expanded', 'false' );

		function close() {
			box.hidden = true;
			box.innerHTML = '';
			active = -1;
			input.setAttribute( 'aria-expanded', 'false' );
		}
		function render( items, q ) {
			if ( ! items.length ) {
				box.innerHTML = '<div class="th-suggest__none">' + esc( t.noResults ) + '</div>';
			} else {
				box.innerHTML = items.map( function ( it ) {
					return '<a href="' + esc( it.url ) + '" role="option"><img src="' + esc( it.image ) + '" alt="" loading="lazy"><span>' + esc( it.name ) +
						( it.fits ? ' <span class="th-suggest__fits">· ' + esc( t.fits ) + ' ' + esc( it.fits ) + '</span>' : '' ) +
						'</span><span class="th-suggest__price">' + esc( it.price ) + '</span></a>';
				} ).join( '' );
			}
			box.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
		}
		input.addEventListener( 'input', function () {
			var q = input.value.trim();
			clearTimeout( timer );
			if ( q.length < 2 ) {
				close();
				return;
			}
			timer = setTimeout( function () {
				last = q;
				api( 'suggest?q=' + encodeURIComponent( q ) ).then( function ( res ) {
					if ( q === last ) {
						render( res.items || [], q );
					}
				} ).catch( close );
			}, 180 );
		} );
		input.addEventListener( 'keydown', function ( e ) {
			var links = box.querySelectorAll( 'a' );
			if ( e.key === 'Escape' ) {
				close();
			} else if ( ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) && links.length ) {
				e.preventDefault();
				active = ( active + ( e.key === 'ArrowDown' ? 1 : -1 ) + links.length ) % links.length;
				links.forEach( function ( a, i ) {
					a.classList.toggle( 'is-active', i === active );
				} );
				links[ active ].focus();
			}
		} );
		box.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				close();
				input.focus();
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! form.contains( e.target ) ) {
				close();
			}
		} );
	}

	/* Wishlist -------------------------------------------------------------- */
	function setWish( id, on ) {
		document.querySelectorAll( '[data-th-wish="' + id + '"]' ).forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			var l = b.querySelector( '[data-th-wish-label]' );
			if ( l ) {
				l.textContent = on ? ( t.savedLabel || 'Saved' ) : ( t.saveLabel || 'Save' );
			}
		} );
	}

	/* Compare --------------------------------------------------------------- */
	function setCompare( ids ) {
		document.querySelectorAll( '[data-th-compare]' ).forEach( function ( el ) {
			var on = ids.indexOf( parseInt( el.getAttribute( 'data-th-compare' ), 10 ) ) > -1;
			if ( el.tagName === 'INPUT' ) {
				el.checked = on;
			} else if ( ! el.hasAttribute( 'data-th-compare-remove' ) ) {
				el.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			}
		} );
		document.body.classList.toggle( 'th-has-compare', ids.length > 0 );
	}
	function compareRequest( body ) {
		return api( 'compare', { method: 'POST', body: body } ).then( function ( res ) {
			var bar = document.querySelector( '[data-th-compare-bar]' );
			if ( bar ) {
				bar.innerHTML = res.bar || '';
			}
			setCompare( res.ids || [] );
			if ( res.full ) {
				toast( ( t.compareFull || '' ).replace( '%d', cfg.compareMax ) );
			}
			if ( document.querySelector( '[data-th-compare-page]' ) && ( body.clear || ! res.added ) ) {
				window.location.reload();
			}
			return res;
		} );
	}

	/* Delegated clicks -------------------------------------------------------- */
	document.addEventListener( 'click', function ( e ) {
		var wish = e.target.closest( '[data-th-wish]' );
		if ( wish ) {
			e.preventDefault();
			var id = parseInt( wish.getAttribute( 'data-th-wish' ), 10 );
			api( 'wishlist', { method: 'POST', body: { id: id } } ).then( function ( res ) {
				setWish( id, res.added );
				toast( res.added ? t.saved : t.removed );
				var list = document.querySelector( '[data-th-wishlist]' );
				if ( list && ! res.added ) {
					var li = wish.closest( 'li.product' );
					if ( li ) {
						li.remove();
					}
				}
			} ).catch( function () {
				toast( t.error );
			} );
			return;
		}
		var cmp = e.target.closest( 'button[data-th-compare]' );
		if ( cmp ) {
			e.preventDefault();
			compareRequest( { id: parseInt( cmp.getAttribute( 'data-th-compare' ), 10 ) } );
			return;
		}
		if ( e.target.closest( '[data-th-compare-clear]' ) ) {
			e.preventDefault();
			compareRequest( { clear: true } );
			return;
		}
		var wa = e.target.closest( '[data-th-wa]' );
		if ( wa ) {
			var pid = parseInt( wa.getAttribute( 'data-th-wa' ), 10 ) || 0;
			try {
				var data = JSON.stringify( { id: pid } );
				if ( navigator.sendBeacon ) {
					navigator.sendBeacon( cfg.rest + 'wa-click?_wpnonce=' + encodeURIComponent( cfg.nonce ), new Blob( [ data ], { type: 'application/json' } ) );
				} else {
					api( 'wa-click', { method: 'POST', body: { id: pid } } );
				}
			} catch ( err ) {}
		}
	} );

	document.addEventListener( 'change', function ( e ) {
		var box = e.target.closest( 'input[data-th-compare]' );
		if ( box ) {
			compareRequest( { id: parseInt( box.getAttribute( 'data-th-compare' ), 10 ) } );
		}
		var f = e.target.closest( '[data-th-filters]' );
		if ( f && window.matchMedia( '(min-width: 900px)' ).matches ) {
			submitFilters( f );
		}
	} );

	/* Shop filters: turn arrays into comma lists for short, shareable URLs. */
	function submitFilters( form ) {
		var url = new URL( form.action, window.location.href );
		var data = new FormData( form );
		var multi = {};
		data.forEach( function ( v, k ) {
			if ( k.slice( -2 ) === '[]' ) {
				var key = k.slice( 0, -2 );
				( multi[ key ] = multi[ key ] || [] ).push( v );
			} else if ( v !== '' ) {
				url.searchParams.set( k, v );
			}
		} );
		Object.keys( multi ).forEach( function ( k ) {
			url.searchParams.set( k, multi[ k ].join( ',' ) );
		} );
		window.location.href = url.toString();
	}
	document.addEventListener( 'submit', function ( e ) {
		var f = e.target.closest( '[data-th-filters]' );
		if ( f ) {
			e.preventDefault();
			submitFilters( f );
		}
	} );

	/* Help & FAQ search ---------------------------------------------------------- */
	function initFaq( root ) {
		var input = root.querySelector( '[data-th-faq-search]' );
		if ( ! input ) {
			return;
		}
		input.addEventListener( 'input', function () {
			var q = input.value.trim().toLowerCase();
			var shown = 0;
			root.querySelectorAll( '.th-faq__item' ).forEach( function ( d ) {
				var hit = ! q || d.getAttribute( 'data-search' ).indexOf( q ) > -1;
				d.hidden = ! hit;
				if ( hit ) {
					shown++;
				}
				if ( q && hit ) {
					d.open = true;
				}
			} );
			root.querySelectorAll( '[data-th-faq-group]' ).forEach( function ( g ) {
				g.hidden = ! g.querySelector( '.th-faq__item:not([hidden])' );
			} );
			var empty = root.querySelector( '[data-th-faq-empty]' );
			if ( empty ) {
				empty.hidden = shown > 0;
			}
		} );
	}

	// Card picture slider: native scroll-snap swiping, plus arrows and dots.
	function slideState( track ) {
		var box = track.closest( '[data-th-slides]' );
		var w = track.clientWidth || 1;
		var n = track.children.length;
		var at = Math.max( 0, Math.min( n - 1, Math.round( track.scrollLeft / w ) ) );
		if ( box.getAttribute( 'data-at' ) === String( at ) ) {
			return at;
		}
		box.setAttribute( 'data-at', String( at ) );
		box.querySelectorAll( '.th-slides__dots span' ).forEach( function ( d, i ) {
			d.classList.toggle( 'is-active', i === at );
		} );
		Array.prototype.forEach.call( track.children, function ( s, i ) {
			if ( i === at ) {
				s.removeAttribute( 'tabindex' );
				s.removeAttribute( 'aria-hidden' );
			} else {
				s.setAttribute( 'tabindex', '-1' );
				s.setAttribute( 'aria-hidden', 'true' );
			}
		} );
		var prev = box.querySelector( '[data-th-slide="-1"]' );
		var next = box.querySelector( '[data-th-slide="1"]' );
		if ( prev ) {
			prev.disabled = at === 0;
		}
		if ( next ) {
			next.disabled = at === n - 1;
		}
		return at;
	}
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-th-slide]' );
		if ( ! btn ) {
			return;
		}
		e.preventDefault();
		var track = btn.closest( '[data-th-slides]' ).querySelector( '.th-slides__track' );
		var to = slideState( track ) + parseInt( btn.getAttribute( 'data-th-slide' ), 10 );
		track.scrollTo( { left: to * track.clientWidth, behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
	} );
	document.addEventListener( 'scroll', function ( e ) {
		var t = e.target;
		if ( t && t.classList && t.classList.contains( 'th-slides__track' ) ) {
			slideState( t );
		}
	}, true );

	// Home hero slideshow: swipe (scroll-snap), arrows, dots, autoplay with pause.
	function initHero( box ) {
		var track = box.querySelector( '.th-hero__track' );
		var slides = track.children;
		var n = slides.length;
		var dots = box.querySelectorAll( '[data-th-hero-to]' );
		var pauseBtn = box.querySelector( '[data-th-hero-pause]' );
		var reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var delay = parseInt( box.getAttribute( 'data-autoplay' ), 10 ) || 0;
		var at = 0;
		var timer = null;
		var hold = false; // Pointer or focus inside.
		var stopped = reduce || ! delay; // Pause button or reduced motion.

		function current() {
			return Math.max( 0, Math.min( n - 1, Math.round( track.scrollLeft / ( track.clientWidth || 1 ) ) ) );
		}
		function mark( i ) {
			if ( i === at && box.hasAttribute( 'data-ready' ) ) {
				return;
			}
			at = i;
			box.setAttribute( 'data-ready', '' );
			Array.prototype.forEach.call( slides, function ( s, k ) {
				var on = k === i;
				s.toggleAttribute( 'inert', ! on );
				if ( on ) {
					s.removeAttribute( 'aria-hidden' );
				} else {
					s.setAttribute( 'aria-hidden', 'true' );
				}
			} );
			dots.forEach( function ( d, k ) {
				if ( k === i ) {
					d.setAttribute( 'aria-current', 'true' );
				} else {
					d.removeAttribute( 'aria-current' );
				}
			} );
		}
		function go( i ) {
			i = ( i + n ) % n;
			track.scrollTo( { left: i * track.clientWidth, behavior: reduce ? 'auto' : 'smooth' } );
			mark( i );
			schedule();
		}
		function schedule() {
			window.clearTimeout( timer );
			if ( ! stopped && ! hold && ! document.hidden ) {
				timer = window.setTimeout( function () {
					go( at + 1 );
				}, delay );
			}
		}
		box.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button' );
			if ( ! b ) {
				return;
			}
			if ( b.hasAttribute( 'data-th-hero-go' ) ) {
				go( at + parseInt( b.getAttribute( 'data-th-hero-go' ), 10 ) );
			} else if ( b.hasAttribute( 'data-th-hero-to' ) ) {
				go( parseInt( b.getAttribute( 'data-th-hero-to' ), 10 ) );
			} else if ( b === pauseBtn ) {
				stopped = ! stopped;
				pauseBtn.setAttribute( 'aria-pressed', stopped ? 'true' : 'false' );
				pauseBtn.setAttribute( 'aria-label', pauseBtn.getAttribute( stopped ? 'data-label-play' : 'data-label-pause' ) );
				schedule();
			}
		} );
		var settle = null;
		track.addEventListener( 'scroll', function () {
			window.clearTimeout( settle );
			settle = window.setTimeout( function () {
				mark( current() );
				schedule();
			}, 90 );
		}, { passive: true } );
		[ 'mouseenter', 'focusin', 'touchstart' ].forEach( function ( ev ) {
			box.addEventListener( ev, function () {
				hold = true;
				window.clearTimeout( timer );
			}, { passive: true } );
		} );
		[ 'mouseleave', 'focusout' ].forEach( function ( ev ) {
			box.addEventListener( ev, function ( e ) {
				if ( ev === 'focusout' && box.contains( e.relatedTarget ) ) {
					return;
				}
				hold = false;
				schedule();
			} );
		} );
		box.addEventListener( 'touchend', function () {
			window.setTimeout( function () {
				hold = false;
				schedule();
			}, 4000 );
		}, { passive: true } );
		document.addEventListener( 'visibilitychange', schedule );
		box.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowLeft' || e.key === 'ArrowRight' ) {
				if ( e.target.closest( '.th-hero__controls' ) ) {
					e.preventDefault();
					go( at + ( e.key === 'ArrowRight' ? 1 : -1 ) );
				}
			}
		} );
		if ( pauseBtn && reduce ) {
			pauseBtn.setAttribute( 'aria-pressed', 'true' );
			pauseBtn.setAttribute( 'aria-label', pauseBtn.getAttribute( 'data-label-play' ) );
		}
		mark( 0 );
		schedule();
	}

	// Product tabs (one tab per category).
	function initTabs( box ) {
		var tabs = Array.prototype.slice.call( box.querySelectorAll( '[role="tab"]' ) );
		function select( tab, focus ) {
			tabs.forEach( function ( t ) {
				var on = t === tab;
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				t.tabIndex = on ? 0 : -1;
				var panel = document.getElementById( t.getAttribute( 'aria-controls' ) );
				if ( panel ) {
					panel.hidden = ! on;
				}
			} );
			if ( focus ) {
				tab.focus();
			}
		}
		box.addEventListener( 'click', function ( e ) {
			var t = e.target.closest( '[role="tab"]' );
			if ( t ) {
				select( t, false );
			}
		} );
		box.addEventListener( 'keydown', function ( e ) {
			var i = tabs.indexOf( e.target );
			if ( i < 0 ) {
				return;
			}
			var to = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[ e.key ];
			if ( to === undefined ) {
				return;
			}
			e.preventDefault();
			select( tabs[ ( to + tabs.length ) % tabs.length ], true );
		} );
	}

	function boot() {
		document.querySelectorAll( '[data-th-search]' ).forEach( initSearch );
		document.querySelectorAll( '[data-th-faq]' ).forEach( initFaq );
		document.querySelectorAll( '[data-th-hero]' ).forEach( initHero );
		document.querySelectorAll( '[data-th-tabs]' ).forEach( initTabs );
		if ( document.querySelector( '.th-compare-bar__in' ) ) {
			document.body.classList.add( 'th-has-compare' );
		}
		if ( location.hash && location.hash.indexOf( '#th-faq-' ) === 0 ) {
			var d = document.querySelector( location.hash );
			if ( d && d.tagName === 'DETAILS' ) {
				d.open = true;
			}
		}
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
	window.thavenToast = toast;
}() );
