/**
 * THAVEN › Hero slides: add, remove, reorder, duplicate slides and pick pictures.
 */
( function ( $ ) {
	'use strict';

	var form = document.querySelector( '[data-th-hero-form]' );
	if ( ! form ) {
		return;
	}
	var list = form.querySelector( '[data-th-hero-slides]' );
	var tpl = form.querySelector( '[data-th-hero-template]' );
	var i18n = window.thavenHero || {};
	var seq = 0;

	function uid() {
		seq++;
		return 'n' + Date.now().toString( 36 ) + seq;
	}

	// Give a slide's fields a fresh key so the order on screen is the order saved.
	function rekey( slide ) {
		var key = uid();
		slide.querySelectorAll( '[name], [id], [for]' ).forEach( function ( el ) {
			[ 'name', 'id', 'for' ].forEach( function ( a ) {
				var v = el.getAttribute( a );
				if ( v ) {
					el.setAttribute( a, v.replace( /\[slides\]\[[^\]]+\]/, '[slides][' + key + ']' ).replace( /th-hero-(__i__|s\d+|n[a-z0-9]+)/, 'th-hero-' + key ) );
				}
			} );
		} );
	}

	function syncHeight() {
		var picked = form.querySelector( 'input[name="thaven_hero[height]"]:checked' );
		form.querySelectorAll( '[data-th-show-if-height]' ).forEach( function ( el ) {
			el.hidden = ! picked || picked.value !== el.getAttribute( 'data-th-show-if-height' );
		} );
	}
	form.addEventListener( 'change', function ( e ) {
		if ( e.target.name === 'thaven_hero[height]' ) {
			syncHeight();
		}
		if ( e.target.matches( '[data-th-hero-color]' ) ) {
			var text = e.target.parentNode.querySelector( '[data-th-hero-color-text]' );
			text.value = e.target.value;
			e.target.closest( '[data-th-hero-slide]' ).querySelector( '.th-hero-slide__thumb' ).style.setProperty( '--th-slide-bg', e.target.value );
		}
		if ( e.target.matches( '[data-th-hero-color-text]' ) && /^#[0-9a-f]{6}$/i.test( e.target.value ) ) {
			e.target.parentNode.querySelector( '[data-th-hero-color]' ).value = e.target.value;
		}
	} );
	syncHeight();

	form.addEventListener( 'input', function ( e ) {
		if ( e.target.matches( '[data-th-hero-title]' ) ) {
			var name = e.target.closest( '[data-th-hero-slide]' ).querySelector( '[data-th-hero-name]' );
			name.textContent = e.target.value.trim() || i18n.untitled || '';
		}
	} );

	form.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( 'button' );
		if ( ! btn ) {
			return;
		}
		var slide = btn.closest( '[data-th-hero-slide]' );

		if ( btn.hasAttribute( 'data-th-hero-add' ) ) {
			var node = tpl.content.firstElementChild.cloneNode( true );
			rekey( node );
			node.open = true;
			list.appendChild( node );
			node.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			var first = node.querySelector( 'textarea' );
			if ( first ) {
				first.focus( { preventScroll: true } );
			}
			return;
		}
		if ( ! slide ) {
			return;
		}
		if ( btn.hasAttribute( 'data-th-hero-move' ) ) {
			e.preventDefault();
			var dir = parseInt( btn.getAttribute( 'data-th-hero-move' ), 10 );
			var sib = dir < 0 ? slide.previousElementSibling : slide.nextElementSibling;
			if ( sib ) {
				list.insertBefore( slide, dir < 0 ? sib : sib.nextElementSibling );
				btn.focus();
			}
		} else if ( btn.hasAttribute( 'data-th-hero-copy' ) ) {
			e.preventDefault();
			var copy = slide.cloneNode( true );
			// Carry over values typed since load (cloneNode copies attributes, not live values).
			var src = slide.querySelectorAll( 'input, textarea' );
			copy.querySelectorAll( 'input, textarea' ).forEach( function ( el, i ) {
				if ( el.type === 'checkbox' || el.type === 'radio' ) {
					el.checked = src[ i ].checked;
				} else {
					el.value = src[ i ].value;
				}
			} );
			rekey( copy );
			slide.parentNode.insertBefore( copy, slide.nextElementSibling );
			copy.open = true;
		} else if ( btn.hasAttribute( 'data-th-hero-remove' ) ) {
			e.preventDefault();
			if ( window.confirm( i18n.confirm ) ) {
				slide.remove();
			}
		} else if ( btn.hasAttribute( 'data-th-hero-pick' ) ) {
			var frame = wp.media( {
				title: i18n.choose,
				button: { text: i18n.use },
				library: { type: 'image' },
				multiple: false,
			} );
			frame.on( 'select', function () {
				var att = frame.state().get( 'selection' ).first().toJSON();
				var url = att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url;
				slide.querySelector( '[data-th-hero-image]' ).value = att.id;
				slide.querySelector( '[data-th-hero-preview]' ).innerHTML = '<img src="' + url + '" alt="">';
				slide.querySelector( '.th-hero-slide__thumb' ).innerHTML = '<img src="' + url + '" alt="">';
				slide.querySelector( '[data-th-hero-clear]' ).hidden = false;
			} );
			frame.open();
		} else if ( btn.hasAttribute( 'data-th-hero-clear' ) ) {
			slide.querySelector( '[data-th-hero-image]' ).value = '';
			slide.querySelector( '[data-th-hero-preview]' ).innerHTML = '';
			slide.querySelector( '.th-hero-slide__thumb' ).innerHTML = '';
			btn.hidden = true;
		}
	} );
}( jQuery ) );
