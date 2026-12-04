/**
 * Homepage slider (vanilla JS): auto-advance every 6 s, paused on hover, on
 * keyboard focus, when the tab is hidden, by the pause button, and never under
 * prefers-reduced-motion. Dots go to a slide; swipe on touch screens.
 */
( function () {
	'use strict';
	var root = document.querySelector( '[data-ds-slider]' );
	if ( ! root ) {
		return;
	}
	var slides = root.querySelectorAll( '.ds-slide' );
	var dots = root.querySelectorAll( '[data-ds-slide-to]' );
	var toggle = root.querySelector( '[data-ds-slider-toggle]' );
	if ( slides.length < 2 ) {
		return;
	}
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var current = 0;
	var timer = null;
	var stopped = reduce; // Stopped by the visitor (or by reduced motion).
	var held = false; // Paused while hovered or focused.

	function show( index, moveFocus ) {
		current = ( index + slides.length ) % slides.length;
		Array.prototype.forEach.call( slides, function ( s, i ) {
			var on = i === current;
			s.classList.toggle( 'is-active', on );
			if ( 'inert' in s ) {
				s.inert = ! on;
			}
			s.setAttribute( 'aria-hidden', on ? 'false' : 'true' );
		} );
		Array.prototype.forEach.call( dots, function ( d, i ) {
			d.classList.toggle( 'is-active', i === current );
			if ( i === current ) {
				d.setAttribute( 'aria-current', 'true' );
			} else {
				d.removeAttribute( 'aria-current' );
			}
		} );
		if ( moveFocus ) {
			var link = slides[ current ].querySelector( 'a' );
			if ( link ) {
				link.focus( { preventScroll: true } );
			}
		}
	}

	function schedule() {
		window.clearTimeout( timer );
		if ( ! stopped && ! held && ! document.hidden ) {
			timer = window.setTimeout( function () {
				show( current + 1, false );
				schedule();
			}, 6000 );
		}
	}

	function setStopped( value ) {
		stopped = value;
		root.classList.toggle( 'is-stopped', stopped );
		if ( toggle ) {
			toggle.setAttribute( 'aria-label', toggle.getAttribute( stopped ? 'data-label-play' : 'data-label-pause' ) );
		}
		root.querySelector( '.ds-slider__track' ).setAttribute( 'aria-live', stopped ? 'polite' : 'off' );
		schedule();
	}

	Array.prototype.forEach.call( dots, function ( d ) {
		d.addEventListener( 'click', function ( ev ) {
			ev.preventDefault();
			show( parseInt( d.getAttribute( 'data-ds-slide-to' ), 10 ), false );
			schedule();
		} );
	} );
	if ( toggle ) {
		toggle.hidden = false;
		toggle.addEventListener( 'click', function () {
			setStopped( ! stopped );
		} );
	}
	root.addEventListener( 'mouseenter', function () {
		held = true;
		schedule();
	} );
	root.addEventListener( 'mouseleave', function () {
		held = false;
		schedule();
	} );
	root.addEventListener( 'focusin', function () {
		held = true;
		schedule();
	} );
	root.addEventListener( 'focusout', function ( ev ) {
		if ( ! root.contains( ev.relatedTarget ) ) {
			held = false;
			schedule();
		}
	} );
	root.addEventListener( 'keydown', function ( ev ) {
		// Right-to-left page: the left arrow goes forward.
		if ( 'ArrowLeft' === ev.key || 'ArrowRight' === ev.key ) {
			var rtl = 'rtl' === getComputedStyle( root ).direction;
			var forward = ( 'ArrowLeft' === ev.key ) === rtl;
			show( current + ( forward ? 1 : -1 ), false );
			schedule();
		}
	} );
	document.addEventListener( 'visibilitychange', schedule );

	var startX = null;
	root.addEventListener( 'touchstart', function ( ev ) {
		startX = ev.touches[ 0 ].clientX;
	}, { passive: true } );
	root.addEventListener( 'touchend', function ( ev ) {
		if ( null === startX ) {
			return;
		}
		var dx = ev.changedTouches[ 0 ].clientX - startX;
		startX = null;
		if ( Math.abs( dx ) > 40 ) {
			// RTL: swiping right goes to the next slide.
			show( current + ( dx > 0 ? 1 : -1 ), false );
			schedule();
		}
	}, { passive: true } );

	root.classList.add( 'is-ready' );
	show( 0, false );
	setStopped( stopped );
}() );
