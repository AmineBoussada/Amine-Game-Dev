/**
 * Landing page behaviour (vanilla JS):
 * - links marked data-ds-to-form scroll to the order form and focus its first field;
 * - offer overview links select the offer in the form;
 * - back-to-top button after some scrolling.
 * Without JavaScript the links are ordinary anchors to #ds-lp-order.
 */
( function () {
	'use strict';
	var order = document.getElementById( 'ds-lp-order' );
	var top = document.querySelector( '[data-ds-totop]' );
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function goToForm( ev ) {
		if ( ! order ) {
			return;
		}
		ev.preventDefault();
		order.scrollIntoView( { behavior: reduce ? 'auto' : 'smooth', block: 'start' } );
		var first = order.querySelector( '.ds-field[data-key] input:not([type=hidden]), .ds-field[data-key] select, .ds-field[data-key] textarea' );
		if ( first ) {
			window.setTimeout( function () {
				first.focus( { preventScroll: true } );
			}, reduce ? 0 : 450 );
		}
	}

	Array.prototype.forEach.call( document.querySelectorAll( '[data-ds-to-form]' ), function ( a ) {
		a.addEventListener( 'click', goToForm );
	} );

	Array.prototype.forEach.call( document.querySelectorAll( '[data-ds-pick-offer]' ), function ( a ) {
		a.addEventListener( 'click', function ( ev ) {
			var radio = order && order.querySelector( 'input[name="ds_offer"][value="' + a.getAttribute( 'data-ds-pick-offer' ) + '"]' );
			if ( radio ) {
				radio.checked = true;
				radio.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
			goToForm( ev );
		} );
	} );

	if ( top ) {
		window.addEventListener( 'scroll', function () {
			top.hidden = window.scrollY < 900;
		}, { passive: true } );
		top.addEventListener( 'click', function ( ev ) {
			ev.preventDefault();
			window.scrollTo( { top: 0, behavior: reduce ? 'auto' : 'smooth' } );
		} );
	}

	// Product gallery ("deco" template): thumbnails and arrows switch the main image.
	Array.prototype.forEach.call( document.querySelectorAll( '[data-ds-gallery]' ), function ( gal ) {
		var slides = gal.querySelectorAll( '[data-ds-gal-slide]' );
		var thumbs = gal.querySelectorAll( '[data-ds-gal-to]' );
		var rail = gal.querySelector( '[data-ds-gal-rail]' );
		var more = null;
		var current = 0;
		// "+N" on the last fully visible thumbnail: how many are still below it.
		function mark() {
			if ( ! rail ) {
				return;
			}
			var top = rail.getBoundingClientRect().top;
			var bottom = top + rail.clientHeight;
			var last = -1;
			Array.prototype.forEach.call( thumbs, function ( t, n ) {
				var r = t.getBoundingClientRect();
				if ( r.top >= top - 1 && r.bottom <= bottom + 1 ) {
					last = n;
				}
			} );
			var rest = thumbs.length - 1 - last;
			if ( more && more.parentNode ) {
				more.parentNode.removeChild( more );
			}
			if ( last >= 0 && rest > 0 ) {
				more = more || document.createElement( 'span' );
				more.className = 'ds-lp-gal__more';
				more.setAttribute( 'aria-hidden', 'true' );
				more.textContent = '+' + rest;
				thumbs[ last ].appendChild( more );
			}
		}
		function go( i ) {
			current = ( i + slides.length ) % slides.length;
			Array.prototype.forEach.call( slides, function ( s, n ) {
				s.classList.toggle( 'is-active', n === current );
			} );
			Array.prototype.forEach.call( thumbs, function ( t, n ) {
				t.classList.toggle( 'is-active', n === current );
				t.setAttribute( 'aria-pressed', n === current ? 'true' : 'false' );
			} );
			if ( rail && thumbs[ current ] ) {
				var r = thumbs[ current ].getBoundingClientRect();
				var box = rail.getBoundingClientRect();
				if ( r.top < box.top ) {
					rail.scrollTop -= box.top - r.top;
				} else if ( r.bottom > box.bottom ) {
					rail.scrollTop += r.bottom - box.bottom;
				}
			}
		}
		Array.prototype.forEach.call( thumbs, function ( t ) {
			t.addEventListener( 'click', function () {
				var paged = more && more.parentNode === t;
				go( parseInt( t.getAttribute( 'data-ds-gal-to' ), 10 ) );
				if ( paged ) {
					rail.scrollTop += t.offsetTop - rail.scrollTop; // Next page starts with this image.
				}
			} );
		} );
		Array.prototype.forEach.call( gal.querySelectorAll( '[data-ds-gal-step]' ), function ( b ) {
			b.hidden = false;
			b.addEventListener( 'click', function () {
				go( current + parseInt( b.getAttribute( 'data-ds-gal-step' ), 10 ) );
			} );
		} );
		var x0 = null;
		gal.addEventListener( 'touchstart', function ( ev ) {
			x0 = ev.touches[ 0 ].clientX;
		}, { passive: true } );
		gal.addEventListener( 'touchend', function ( ev ) {
			if ( null !== x0 && slides.length > 1 ) {
				var dx = ev.changedTouches[ 0 ].clientX - x0;
				if ( Math.abs( dx ) > 40 ) {
					go( current + ( dx > 0 ? 1 : -1 ) ); // Right-to-left: swipe right = next.
				}
			}
			x0 = null;
		}, { passive: true } );
		// A motif chosen in the order form shows its image here.
		document.addEventListener( 'ds:show-image', function ( ev ) {
			var id = String( ev.detail && ev.detail.id );
			Array.prototype.forEach.call( slides, function ( s, n ) {
				if ( s.getAttribute( 'data-image-id' ) === id ) {
					go( n );
				}
			} );
		} );
		// A resized copy missing on the server: fall back to the original file.
		Array.prototype.forEach.call( gal.querySelectorAll( 'img[data-ds-full]' ), function ( im ) {
			function full() {
				var src = im.getAttribute( 'data-ds-full' );
				if ( src && im.getAttribute( 'src' ) !== src ) {
					im.removeAttribute( 'srcset' );
					im.removeAttribute( 'sizes' );
					im.src = src;
				}
			}
			if ( im.complete && 0 === im.naturalWidth && im.getAttribute( 'src' ) ) {
				full();
			} else {
				im.addEventListener( 'error', full );
			}
		} );
		if ( rail ) {
			rail.addEventListener( 'scroll', mark, { passive: true } );
			window.addEventListener( 'resize', mark );
			Array.prototype.forEach.call( gal.querySelectorAll( 'img' ), function ( im ) {
				im.addEventListener( 'load', mark );
			} );
		}
		gal.classList.add( 'is-ready' );
		mark();
	} );
}() );
