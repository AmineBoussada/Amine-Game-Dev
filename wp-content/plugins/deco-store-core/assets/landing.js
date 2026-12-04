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
		var current = 0;
		function go( i ) {
			current = ( i + slides.length ) % slides.length;
			Array.prototype.forEach.call( slides, function ( s, n ) {
				s.classList.toggle( 'is-active', n === current );
			} );
			Array.prototype.forEach.call( thumbs, function ( t, n ) {
				t.classList.toggle( 'is-active', n === current );
				t.setAttribute( 'aria-pressed', n === current ? 'true' : 'false' );
			} );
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
		gal.classList.add( 'is-ready' );
	} );

	// Tabs (details): without JavaScript every panel shows with its heading.
	Array.prototype.forEach.call( document.querySelectorAll( '[data-ds-tabs]' ), function ( box ) {
		var list = box.querySelector( '[role="tablist"]' );
		var tabs = box.querySelectorAll( '[role="tab"]' );
		function select( tab, focus ) {
			Array.prototype.forEach.call( tabs, function ( t ) {
				var on = t === tab;
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				t.tabIndex = on ? 0 : -1;
				document.getElementById( t.getAttribute( 'aria-controls' ) ).hidden = ! on;
			} );
			if ( focus ) {
				tab.focus();
			}
		}
		Array.prototype.forEach.call( tabs, function ( t, i ) {
			t.addEventListener( 'click', function () {
				select( t, false );
			} );
			t.addEventListener( 'keydown', function ( ev ) {
				var rtl = 'rtl' === getComputedStyle( box ).direction;
				var step = { ArrowLeft: rtl ? 1 : -1, ArrowRight: rtl ? -1 : 1 }[ ev.key ];
				if ( step ) {
					ev.preventDefault();
					select( tabs[ ( i + step + tabs.length ) % tabs.length ], true );
				} else if ( 'Home' === ev.key || 'End' === ev.key ) {
					ev.preventDefault();
					select( tabs[ 'Home' === ev.key ? 0 : tabs.length - 1 ], true );
				}
			} );
		} );
		list.hidden = false;
		box.classList.add( 'is-ready' );
		select( tabs[ 0 ], false );
	} );
}() );
