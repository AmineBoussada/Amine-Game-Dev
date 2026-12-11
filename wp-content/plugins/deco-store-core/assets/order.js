/**
 * Order form behaviour (vanilla JS, no dependencies besides forms.js).
 *
 * - Fetches a fresh signed token (never cached) and makes one random
 *   idempotency key per order attempt, reused on retries so a double click
 *   or a network retry can never create two orders.
 * - Asks the server for a price preview whenever a choice changes. The
 *   browser never computes or sends a price: it only echoes the total it
 *   displayed, so the server can refuse when it changed.
 * - Sends the order when forms.js reports the form valid.
 */
( function () {
	'use strict';

	function randomKey() {
		var bytes = new Uint8Array( 18 );
		( window.crypto || window.msCrypto ).getRandomValues( bytes );
		var s = '';
		for ( var i = 0; i < bytes.length; i++ ) {
			s += String.fromCharCode( bytes[ i ] );
		}
		return btoa( s ).replace( /\+/g, '-' ).replace( /\//g, '_' ).replace( /=+$/, '' );
	}

	function json( url, method, body ) {
		var opts = { method: method, credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } };
		if ( body ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( body );
		}
		return fetch( url, opts ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( data ) {
				return { status: r.status, data: data || {} };
			} );
		} );
	}

	function setup( form ) {
		var t = {};
		try {
			t = JSON.parse( form.getAttribute( 'data-order-i18n' ) || '{}' );
		} catch {
			// Unreadable texts: the form still works, messages fall back to empty.
		}
		var rest = form.getAttribute( 'data-rest' );
		var productId = parseInt( form.getAttribute( 'data-product' ), 10 );
		var formId = parseInt( form.getAttribute( 'data-form-id' ), 10 );
		var summary = form.querySelector( '.ds-order__summary' );
		var message = form.querySelector( '.ds-order__message' );
		var button = form.querySelector( '.ds-submit' );
		var token = '';
		var key = randomKey();
		var expected = null;
		var busy = false;
		var timer = null;
		var quoteSeq = 0;
		var lastQuote = null;
		// Several motifs of one product: lines of reference + quantity (see OrderWidget::motif_lines).
		var motifs = form.querySelector( '[data-ds-motifs]' );
		var motifTpl = motifs ? motifs.querySelector( '[data-ds-motif]' ).cloneNode( true ) : null;
		var motifSeq = 0;

		function motifLines() {
			return motifs ? Array.prototype.slice.call( motifs.querySelectorAll( '[data-ds-motif]' ) ) : [];
		}

		function motifChoice( line ) {
			var select = line.querySelector( 'select.ds-motif__ref' );
			var picked = line.querySelector( 'input[type=radio]:checked' );
			if ( select ) {
				picked = select.value ? select.options[ select.selectedIndex ] : null;
			}
			return picked ? { ref: picked.value, image: parseInt( picked.getAttribute( 'data-image' ), 10 ) || 0 } : null;
		}

		function motifQty( line ) {
			return Math.max( 1, parseInt( line.querySelector( '[name="ds_motif_qty"]' ).value, 10 ) || 1 );
		}

		function motifList() {
			return motifLines().map( function ( line ) {
				var c = motifChoice( line );
				return c ? { ref: c.ref, qty: motifQty( line ) } : null;
			} ).filter( Boolean );
		}

		function fieldValue( map ) {
			var wrap = form.querySelector( '.ds-field[data-maps-to="' + map + '"]' );
			if ( ! wrap || wrap.hidden ) {
				return '';
			}
			var values = window.DecoStoreForms.getValues( form );
			return values[ wrap.getAttribute( 'data-key' ) ] || '';
		}

		function control( name ) {
			var el = form.querySelector( '[name="' + name + '"]:checked' ) || form.querySelector( 'select[name="' + name + '"], input[name="' + name + '"]:not([type=radio])' );
			return el ? el.value : '';
		}

		function selection() {
			// Same price for every motif: offers and price count the total number of rolls.
			var qty = motifs ? motifLines().reduce( function ( sum, line ) {
				return sum + motifQty( line );
			}, 0 ) : parseInt( fieldValue( 'quantity' ) || control( 'ds_qty' ) || '1', 10 ) || 1;
			return {
				product_id: productId,
				variation_id: parseInt( control( 'ds_variation' ) || '0', 10 ) || 0,
				qty: qty,
				wilaya_id: parseInt( fieldValue( 'wilaya' ) || '0', 10 ) || 0,
				commune_id: parseInt( fieldValue( 'commune' ) || '0', 10 ) || 0,
				method: fieldValue( 'delivery_method' ),
				offer_id: parseInt( control( 'ds_offer' ) || '0', 10 ) || 0
			};
		}

		function say( text ) {
			message.textContent = text || '';
			message.hidden = ! text;
		}

		function row( list, label, value, cls ) {
			var dt = document.createElement( 'dt' );
			var dd = document.createElement( 'dd' );
			var run = document.createElement( 'bdi' );
			dt.textContent = label;
			// Each value is its own run: amounts (already isolated) read in Arabic order, a gift name keeps its direction.
			run.dir = 'auto';
			run.textContent = value;
			dd.appendChild( run );
			if ( cls ) {
				dt.className = cls;
				dd.className = cls;
			}
			list.appendChild( dt );
			list.appendChild( dd );
		}

		function showQuote( q ) {
			if ( ! q || q.error ) {
				if ( q && 'choose_variation' === q.error ) {
					summary.textContent = t.choose_variation;
				}
				expected = null;
				return;
			}
			lastQuote = q;
			var list = document.createElement( 'dl' );
			list.className = 'ds-order__lines';
			row( list, t.unit, ( q.unit !== q.unit_final ? q.unit + ' → ' : '' ) + q.unit_final + ' × ' + q.qty );
			var chosen = motifList();
			if ( chosen.length ) {
				row( list, t.motifs, chosen.map( function ( m ) {
					return m.ref + ' × ' + m.qty;
				} ).join( '، ' ) );
			}
			if ( q.discount ) {
				row( list, t.discount, '− ' + q.discount, 'ds-order__saving' );
			}
			( q.gifts || [] ).forEach( function ( g ) {
				row( list, t.gift, g.name + ' × ' + g.qty, 'ds-order__gift' );
			} );
			var d = { priced: q.delivery, free: t.free, not_served: t.delivery_none, unknown: t.delivery_unknown };
			row( list, t.delivery, d[ q.delivery_state ] || '' );
			row( list, t.total, q.total, 'ds-order__total' );
			summary.textContent = '';
			summary.appendChild( list );
			expected = 'priced' === q.delivery_state || 'free' === q.delivery_state ? q.total_minor : null;
		}

		function refresh() {
			var sel = selection();
			var seq = ++quoteSeq;
			return json( rest + 'quote', 'POST', sel ).then( function ( res ) {
				if ( seq === quoteSeq ) {
					showQuote( res.data );
				}
				return res;
			} ).catch( function () {} );
		}

		// Nothing can be sent: say why once and stop the form (no point filling it in).
		function lock( text ) {
			say( text );
			Array.prototype.forEach.call( form.elements, function ( el ) {
				el.disabled = true;
			} );
		}

		function loadToken() {
			return json( window.DecoStoreForms.endpoint( rest, 'token', { product: productId, form: formId } ), 'GET' ).then( function ( res ) {
				if ( 200 === res.status && res.data.token ) {
					token = res.data.token;
				} else if ( 429 === res.status ) {
					say( t.too_many );
					button.disabled = true;
				} else if ( res.data && 'sold_out' === res.data.error ) {
					lock( t.sold_out );
				} else {
					say( t.unavailable );
					button.disabled = true;
				}
			} ).catch( function () {
				say( t.network );
			} );
		}

		// Quantity: − / + buttons around the number field (the field keeps working on its own).
		function stepper( input ) {
			var wrap = document.createElement( 'div' );
			wrap.className = 'ds-qty';
			wrap.setAttribute( 'dir', 'ltr' );
			input.parentNode.insertBefore( wrap, input );
			[ [ -1, '−', t.qty_less ], [ 1, '+', t.qty_more ] ].forEach( function ( b, i ) {
				var btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.className = 'ds-qty__btn';
				btn.textContent = b[ 1 ];
				btn.setAttribute( 'aria-label', b[ 2 ] || b[ 1 ] );
				btn.addEventListener( 'click', function () {
					var min = parseInt( input.min, 10 ) || 1;
					var max = parseInt( input.max, 10 ) || 999;
					var v = Math.min( max, Math.max( min, ( parseInt( input.value, 10 ) || min ) + b[ 0 ] ) );
					if ( String( v ) !== input.value ) {
						input.value = String( v );
						input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
						input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
					}
				} );
				if ( 0 === i ) {
					wrap.appendChild( btn );
					wrap.appendChild( input );
				} else {
					wrap.appendChild( btn );
				}
			} );
		}
		Array.prototype.forEach.call( form.querySelectorAll( '[name="ds_qty"], [name="ds_motif_qty"], .ds-field[data-maps-to="quantity"] input' ), stepper );

		// Motif lines: the chosen reference shows its image in the gallery; "+" adds a line, "×" removes one.
		function showImage( id ) {
			if ( id ) {
				document.dispatchEvent( new CustomEvent( 'ds:show-image', { detail: { id: id } } ) );
			}
		}
		function markPicked( line ) {
			var picked = line.querySelector( 'input[type=radio]:checked' );
			var change = line.querySelector( '.ds-motif__change' );
			Array.prototype.forEach.call( line.querySelectorAll( '.ds-motif__opt' ), function ( opt ) {
				opt.classList.toggle( 'is-picked', !! picked && opt.contains( picked ) );
			} );
			line.classList.toggle( 'is-chosen', !! picked );
			if ( change ) {
				change.hidden = ! picked;
			}
		}
		function motifButtons() {
			var lines = motifLines();
			lines.forEach( function ( line ) {
				line.querySelector( '.ds-motif__remove' ).hidden = lines.length < 2;
			} );
		}
		function addMotif() {
			var line = motifTpl.cloneNode( true );
			var n = ++motifSeq;
			Array.prototype.forEach.call( line.querySelectorAll( '[id], [for], input[type=radio]' ), function ( el ) {
				[ 'id', 'for', 'name' ].forEach( function ( attr ) {
					var v = el.getAttribute( attr );
					if ( v && /-motif-(qty-)?0$/.test( v ) ) {
						el.setAttribute( attr, v.replace( /0$/, String( n ) ) );
					}
				} );
			} );
			motifs.querySelector( '.ds-motifs__lines' ).appendChild( line );
			stepper( line.querySelector( '[name="ds_motif_qty"]' ) );
			motifButtons();
			( line.querySelector( 'select, input[type=radio]' ) || line ).focus();
			refresh();
		}
		if ( motifs ) {
			motifs.addEventListener( 'change', function ( ev ) {
				var line = ev.target.closest( '[data-ds-motif]' );
				if ( line && ( ev.target.matches( 'select.ds-motif__ref' ) || 'radio' === ev.target.type ) ) {
					markPicked( line );
					var c = motifChoice( line );
					showImage( c ? c.image : 0 );
				}
			} );
			motifs.addEventListener( 'click', function ( ev ) {
				var btn = ev.target.closest( 'button' );
				var line = btn && btn.closest( '[data-ds-motif]' );
				if ( ! btn ) {
					return;
				}
				if ( btn.hasAttribute( 'data-ds-motif-add' ) ) {
					addMotif();
				} else if ( line && btn.classList.contains( 'ds-motif__remove' ) ) {
					var lines = motifLines();
					var prev = lines[ Math.max( 0, lines.indexOf( line ) - 1 ) ];
					line.parentNode.removeChild( line );
					motifButtons();
					( prev === line ? motifs.querySelector( '[data-ds-motif-add]' ) : prev.querySelector( 'select, input[type=radio]:checked, input[type=radio]' ) ).focus();
					refresh();
				} else if ( line && btn.classList.contains( 'ds-motif__change' ) ) {
					line.classList.remove( 'is-chosen' );
					btn.hidden = true;
					( line.querySelector( 'input[type=radio]:checked' ) || line.querySelector( 'input[type=radio]' ) ).focus();
				}
			} );
		}

		form.addEventListener( 'change', function ( ev ) {
			var t2 = ev.target;
			if ( lastQuote && t2.matches( 'select.ds-motif__ref, .ds-motif__opt input' ) ) {
				showQuote( lastQuote ); // A reference does not change the price: only the summary's list of references.
				return;
			}
			if ( t2 && 'ds_offer' === t2.name && t2.getAttribute( 'data-qty' ) && ! motifs ) {
				var need = parseInt( t2.getAttribute( 'data-qty' ), 10 );
				var qtyInput = form.querySelector( '[name="ds_qty"]' ) || form.querySelector( '.ds-field[data-maps-to="quantity"] input' );
				if ( qtyInput && ( parseInt( qtyInput.value, 10 ) || 1 ) < need ) {
					qtyInput.value = String( need ); // The offer needs this quantity to apply.
				}
			}
			clearTimeout( timer );
			timer = setTimeout( refresh, 250 );
		} );
		form.addEventListener( 'input', function ( ev ) {
			if ( ev.target && ( 'ds_qty' === ev.target.name || 'ds_motif_qty' === ev.target.name ) ) {
				clearTimeout( timer );
				timer = setTimeout( refresh, 400 );
			}
		} );

		function send( attempt ) {
			var sel = selection();
			var body = {
				token: token,
				idempotency_key: key,
				product_id: productId,
				variation_id: sel.variation_id,
				qty: sel.qty,
				offer_id: sel.offer_id,
				motifs: motifList(),
				fields: window.DecoStoreForms.getValues( form ),
				hp: ( form.querySelector( '[name="ds_hp"]' ) || {} ).value || ''
			};
			if ( null !== expected ) {
				body.expected_total = expected;
			}
			return json( rest + 'orders', 'POST', body ).then( function ( res ) {
				var d = res.data;
				if ( ( 201 === res.status || 200 === res.status ) && d.redirect ) {
					window.location.assign( d.redirect );
					return;
				}
				busy = false;
				button.disabled = false;
				button.removeAttribute( 'aria-busy' );
				if ( 409 === res.status && 'in_progress' === d.error && attempt < 3 ) {
					busy = true;
					button.disabled = true;
					setTimeout( function () {
						send( attempt + 1 );
					}, 1500 );
					return;
				}
				if ( 422 === res.status && d.fields ) {
					say( '' );
					window.DecoStoreForms.setErrors( form, d.fields );
					return;
				}
				if ( 409 === res.status && ( 'price_changed' === d.error || 'offer_changed' === d.error ) ) {
					if ( 'offer_changed' === d.error ) {
						var none = form.querySelector( '[name="ds_offer"][value="0"]' );
						if ( none ) {
							none.checked = true;
						}
					}
					showQuote( d.quote );
					say( t[ d.error ] );
					return;
				}
				if ( 400 === res.status && 'too_fast' === d.error && attempt < 2 ) {
					// Sent within two seconds of opening the page (bot check): wait and send again.
					busy = true;
					button.disabled = true;
					button.setAttribute( 'aria-busy', 'true' );
					setTimeout( function () {
						send( attempt + 1 );
					}, 2100 );
					return;
				}
				if ( 400 === res.status && ( 'expired' === d.error || 'bad_token' === d.error ) ) {
					loadToken().then( refresh );
					say( t.expired );
					return;
				}
				if ( 'sold_out' === d.error ) {
					lock( t.sold_out );
				} else if ( 'out_of_stock' === d.error ) {
					say( t.out_of_stock );
				} else if ( 'choose_variation' === d.error ) {
					say( t.choose_variation );
				} else if ( 'choose_motif' === d.error ) {
					say( t.choose_motif );
				} else if ( 429 === res.status ) {
					say( t.too_many );
				} else if ( 500 === res.status ) {
					say( t.server + ' ' + ( d.ref || '' ) );
				} else if ( 'product_unavailable' === d.error || 'variation_unavailable' === d.error ) {
					say( t.unavailable );
				} else {
					say( t.rejected );
				}
			} ).catch( function () {
				busy = false;
				button.disabled = false;
				button.removeAttribute( 'aria-busy' );
				say( t.network ); // Same key on the next click: the server will not create a second order.
			} );
		}

		form.addEventListener( 'ds-form:valid', function ( ev ) {
			if ( form.hasAttribute( 'data-preview' ) ) {
				return; // Preview: forms.js shows its note, nothing is sent.
			}
			ev.preventDefault();
			if ( busy ) {
				return;
			}
			if ( form.querySelector( '[name="ds_variation"]' ) && ! control( 'ds_variation' ) ) {
				say( t.choose_variation );
				form.querySelector( '[name="ds_variation"]' ).focus();
				return;
			}
			var missing = motifLines().filter( function ( line ) {
				return ! motifChoice( line );
			} )[ 0 ];
			if ( missing ) {
				say( t.choose_motif );
				missing.classList.remove( 'is-chosen' );
				( missing.querySelector( 'select, input[type=radio]' ) || missing ).focus();
				return;
			}
			if ( ! token ) {
				loadToken();
				say( t.network );
				return;
			}
			busy = true;
			button.disabled = true;
			button.setAttribute( 'aria-busy', 'true' );
			say( '' );
			message.hidden = true;
			send( 0 );
		} );

		loadToken();
		refresh();
	}

	/*
	 * The single order button stays in its place under the form while any part
	 * of the form is on screen; elsewhere on the page it is pinned to the bottom
	 * of the screen. Only the first order form on a page floats. Without IntersectionObserver
	 * the button simply stays under the form.
	 */
	function dock( form ) {
		var box = form.querySelector( '[data-ds-dock]' );
		if ( ! box || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		var actions = box.firstElementChild;
		// The page keeps the same height whether the button floats or not: the placeholder
		// keeps the in-place height, and the bottom padding (room for the floating bar) stays
		// once added. Otherwise, near the end of the page, the switch moves the form and flips it back.
		var set = function ( on ) {
			if ( on && ! box.classList.contains( 'is-floating' ) ) {
				box.style.setProperty( '--ds-dock-h', box.offsetHeight + 'px' );
			}
			box.classList.toggle( 'is-floating', on );
			if ( on ) {
				document.body.classList.add( 'ds-has-dock' );
				document.body.style.setProperty( '--ds-dock-h', actions.offsetHeight + 'px' );
			}
		};
		new IntersectionObserver( function ( entries ) {
			set( ! entries[ 0 ].isIntersecting );
		} ).observe( form );
	}

	function boot() {
		var forms = document.querySelectorAll( 'form[data-ds-order]' );
		Array.prototype.forEach.call( forms, setup );
		if ( forms.length ) {
			dock( forms[ 0 ] );
		}
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
