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
}() );
