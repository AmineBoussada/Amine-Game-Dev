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
		var down = null;
		var current = 0;
		// More thumbnails below: a light down arrow over a faded edge (the thumbnails stay reachable by keyboard).
		function mark() {
			if ( down ) {
				down.hidden = rail.scrollTop + rail.clientHeight >= rail.scrollHeight - 2;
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
				go( parseInt( t.getAttribute( 'data-ds-gal-to' ), 10 ) );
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
			down = document.createElement( 'span' );
			down.className = 'ds-lp-gal__down';
			down.setAttribute( 'aria-hidden', 'true' );
			down.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>';
			down.hidden = true;
			down.addEventListener( 'click', function () {
				rail.scrollBy( { top: rail.clientHeight * 0.75, behavior: 'smooth' } );
			} );
			rail.parentNode.appendChild( down );
			// Once, when the gallery is first seen: the thumbnails slide up a little and back, to show they scroll.
			var nudge = function () {
				if ( ! down.hidden ) {
					rail.classList.add( 'is-nudge' );
					rail.addEventListener( 'animationend', function () {
						rail.classList.remove( 'is-nudge' );
					}, { once: true } );
				}
			};
			if ( 'IntersectionObserver' in window ) {
				var seen = new IntersectionObserver( function ( entries ) {
					if ( entries[ 0 ].isIntersecting ) {
						seen.disconnect();
						setTimeout( nudge, 600 );
					}
				}, { threshold: 0.6 } );
				seen.observe( rail );
			}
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
