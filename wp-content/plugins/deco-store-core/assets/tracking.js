/**
 * Facebook Pixel and TikTok Pixel loader (vanilla JS).
 * Reads window.dsTracking (printed by the plugin). Nothing from the
 * platforms is requested before the visitor agrees, when the owner chose a
 * consent bar. Events: PageView; ViewContent (product page);
 * InitiateCheckout (first use of the order form); Purchase (confirmation
 * page, once per order, with the same event id the server sends).
 */
( function () {
	'use strict';
	var cfg = window.dsTracking;
	if ( ! cfg ) {
		return;
	}
	var started = false;

	function getCookie( name ) {
		var m = document.cookie.match( new RegExp( '(?:^|; )' + name + '=([^;]*)' ) );
		return m ? decodeURIComponent( m[ 1 ] ) : '';
	}
	function setCookie( name, value, days ) {
		var secure = 'https:' === location.protocol ? '; Secure' : '';
		document.cookie = name + '=' + encodeURIComponent( value ) + '; Max-Age=' + ( days * 86400 ) + '; Path=/; SameSite=Lax' + secure;
	}

	function loadFacebook( id ) {
		! function ( f, b, e, v, n, t, s ) {
			if ( f.fbq ) { return; }
			n = f.fbq = function () { n.callMethod ? n.callMethod.apply( n, arguments ) : n.queue.push( arguments ); };
			if ( ! f._fbq ) { f._fbq = n; }
			n.push = n; n.loaded = true; n.version = '2.0'; n.queue = [];
			t = b.createElement( e ); t.async = true; t.src = v;
			s = b.getElementsByTagName( e )[ 0 ]; s.parentNode.insertBefore( t, s );
		}( window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js' );
		window.fbq( 'init', id );
	}

	function loadTikTok( id ) {
		! function ( w, d, t ) {
			w.TiktokAnalyticsObject = t;
			var ttq = w[ t ] = w[ t ] || [];
			ttq.methods = [ 'page', 'track', 'identify', 'instances', 'debug', 'on', 'off', 'once', 'ready', 'alias', 'group', 'enableCookie', 'disableCookie' ];
			ttq.setAndDefer = function ( t, e ) { t[ e ] = function () { t.push( [ e ].concat( Array.prototype.slice.call( arguments, 0 ) ) ); }; };
			for ( var i = 0; i < ttq.methods.length; i++ ) { ttq.setAndDefer( ttq, ttq.methods[ i ] ); }
			ttq.instance = function ( t ) { for ( var e = ttq._i[ t ] || [], n = 0; n < ttq.methods.length; n++ ) { ttq.setAndDefer( e, ttq.methods[ n ] ); } return e; };
			ttq.load = function ( e, n ) {
				var i = 'https://analytics.tiktok.com/i18n/pixel/events.js';
				ttq._i = ttq._i || {}; ttq._i[ e ] = []; ttq._i[ e ]._u = i; ttq._t = ttq._t || {}; ttq._t[ e ] = +new Date(); ttq._o = ttq._o || {}; ttq._o[ e ] = n || {};
				var o = document.createElement( 'script' ); o.type = 'text/javascript'; o.async = true; o.src = i + '?sdkid=' + e + '&lib=' + t;
				var a = document.getElementsByTagName( 'script' )[ 0 ]; a.parentNode.insertBefore( o, a );
			};
			ttq.load( id );
		}( window, document, 'ttq' );
	}

	function track( fbName, fbData, ttName, ttData, eventId ) {
		if ( cfg.fb && window.fbq ) {
			window.fbq( 'track', fbName, fbData || {}, eventId ? { eventID: eventId } : undefined );
		}
		if ( cfg.tt && window.ttq ) {
			window.ttq.track( ttName, ttData || {}, eventId ? { event_id: eventId } : undefined );
		}
	}

	function start() {
		if ( started ) {
			return;
		}
		started = true;
		var click = ( location.search.match( /[?&]ttclid=([^&]+)/ ) || [] )[ 1 ];
		if ( click && /^[A-Za-z0-9._\-~]{1,200}$/.test( click ) ) {
			setCookie( 'ds_ttclid', click, 30 );
		}
		if ( cfg.fb ) { loadFacebook( cfg.fb ); window.fbq( 'track', 'PageView' ); }
		if ( cfg.tt ) { loadTikTok( cfg.tt ); window.ttq.page(); }

		if ( 'product' === cfg.page && cfg.product ) {
			var p = cfg.product;
			track( 'ViewContent', { content_ids: [ p.id ], content_type: 'product', content_name: p.name, value: p.value, currency: p.currency },
				'ViewContent', { content_id: p.id, content_type: 'product', content_name: p.name, value: p.value, currency: p.currency } );
			var form = document.querySelector( 'form[data-ds-order]' );
			if ( form ) {
				var once = function () {
					form.removeEventListener( 'focusin', once );
					track( 'InitiateCheckout', { content_ids: [ p.id ], content_type: 'product', value: p.value, currency: p.currency },
						'InitiateCheckout', { content_id: p.id, content_type: 'product', value: p.value, currency: p.currency } );
				};
				form.addEventListener( 'focusin', once );
			}
		}

		if ( 'confirmation' === cfg.page && cfg.order ) {
			var o = cfg.order, key = 'ds_trk_' + o.id, done = false;
			try { done = !! window.localStorage.getItem( key ); } catch { /* Storage blocked (private browsing): count it once per page view. */ }
			if ( ! done ) {
				track( 'Purchase', { value: o.value, currency: o.currency, content_ids: o.ids, content_type: 'product', num_items: o.num_items },
					'CompletePayment', { value: o.value, currency: o.currency, content_type: 'product', contents: o.ids.map( function ( id ) { return { content_id: id }; } ) }, o.event_id );
				try { window.localStorage.setItem( key, '1' ); } catch { /* Storage blocked: nothing to remember. */ }
			}
		}
	}

	function bar() {
		var el = document.createElement( 'div' );
		el.className = 'ds-consent';
		el.setAttribute( 'role', 'region' );
		el.setAttribute( 'aria-label', cfg.i18n.message );
		var text = document.createElement( 'p' );
		text.textContent = cfg.i18n.message;
		el.appendChild( text );
		[ [ 'accepted', cfg.i18n.accept ], [ 'declined', cfg.i18n.decline ] ].forEach( function ( b ) {
			var btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.setAttribute( 'data-ds-consent', b[ 0 ] );
			btn.textContent = b[ 1 ];
			btn.addEventListener( 'click', function () {
				setCookie( 'ds_consent', b[ 0 ], 180 );
				el.parentNode.removeChild( el );
				if ( 'accepted' === b[ 0 ] ) {
					start();
				}
			} );
			el.appendChild( btn );
		} );
		document.body.insertBefore( el, document.body.firstChild );
	}

	function init() {
		var c = getCookie( 'ds_consent' );
		if ( 'always' === cfg.consent || 'accepted' === c ) {
			start();
		} else if ( 'declined' !== c ) {
			bar();
		}
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
