/**
 * Landing page editor on the product screen. Edits a plain JSON list of
 * sections, serialised into a hidden field when the product form is sent.
 * The server validates everything (LandingConfig). Reordering uses arrow
 * buttons (keyboard, touch and screen readers); images come from the
 * WordPress media library. All text is set through textContent / value.
 */
( function () {
	'use strict';
	var dataEl = document.getElementById( 'ds-lp-data' );
	var root = document.getElementById( 'ds-lp-editor' );
	var out = document.getElementById( 'ds-lp-sections' );
	if ( ! dataEl || ! root || ! out ) {
		return;
	}
	var cfg = JSON.parse( dataEl.textContent );
	var t = cfg.i18n;
	var sections = cfg.sections || [];
	var images = cfg.images || {};
	var open = {};
	var statusEl = document.getElementById( 'ds-lp-status' );

	function say( msg ) {
		if ( statusEl ) {
			statusEl.textContent = '';
			setTimeout( function () {
				statusEl.textContent = msg;
			}, 30 );
		}
	}

	function el( tag, attrs, text ) {
		var n = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( 'class' === k ) {
				n.className = attrs[ k ];
			} else {
				n.setAttribute( k, attrs[ k ] );
			}
		} );
		if ( undefined !== text ) {
			n.textContent = text;
		}
		return n;
	}

	function fieldLabel( key ) {
		return ( t.fields && t.fields[ key ] ) || key;
	}

	function emptyValue( def ) {
		if ( 'image' === def.kind ) {
			return { id: 0, alt: '' };
		}
		if ( 'bool' === def.kind ) {
			return !! def[ 'default' ];
		}
		if ( 'repeater' === def.kind ) {
			return [];
		}
		return '';
	}

	function hasContent( s ) {
		var d = s.data || {};
		if ( [ 'pain_points', 'benefits', 'before_after', 'steps', 'faq' ].indexOf( s.type ) !== -1 ) {
			return d.items && d.items.length > 0;
		}
		if ( 'image' === s.type ) {
			return d.image && d.image.id > 0;
		}
		if ( 'video' === s.type ) {
			return !! d.url;
		}
		if ( 'delivery_info' === s.type ) {
			return !! d.text;
		}
		return true;
	}

	var uid = 0;
	function nextId() {
		uid++;
		return 'ds-lp-f' + uid;
	}

	/* ------------------------------------------------------------ fields */
	function imageField( holder, key, value, onChange, def ) {
		var altOptional = def && 'optional' === def.alt;
		var wrap = el( 'div', { 'class': 'ds-lp-img' } );
		var thumb = el( 'span', { 'class': 'ds-lp-img__thumb' } );
		function paint() {
			thumb.textContent = '';
			if ( value.id && images[ value.id ] ) {
				var img = el( 'img', { src: images[ value.id ], alt: '' } );
				thumb.appendChild( img );
			}
			remove.hidden = ! value.id;
			altWrap.hidden = ! value.id || altOptional;
		}
		var choose = el( 'button', { type: 'button', 'class': 'button' }, t.chooseImg );
		var remove = el( 'button', { type: 'button', 'class': 'button-link' }, t.removeImg );
		var altId = nextId();
		var altWrap = el( 'p', { 'class': 'ds-lp-row' } );
		var alt = el( 'input', { type: 'text', id: altId, 'class': 'regular-text', maxlength: '150' } );
		alt.value = value.alt || '';
		alt.addEventListener( 'input', function () {
			value.alt = alt.value;
			onChange( value );
		} );
		altWrap.appendChild( el( 'label', { 'for': altId }, t.alt ) );
		altWrap.appendChild( alt );
		choose.addEventListener( 'click', function () {
			if ( ! window.wp || ! window.wp.media ) {
				return;
			}
			var frame = window.wp.media( { title: t.mediaTitle, button: { text: t.mediaBtn }, library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				value.id = a.id;
				images[ a.id ] = ( a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url );
				if ( ! value.alt && a.alt ) {
					value.alt = a.alt;
					alt.value = a.alt;
				}
				onChange( value );
				paint();
			} );
			frame.open();
		} );
		remove.addEventListener( 'click', function () {
			value.id = 0;
			value.alt = '';
			alt.value = '';
			onChange( value );
			paint();
		} );
		var title = el( 'span', { 'class': 'ds-lp-img__label' }, fieldLabel( key ) );
		wrap.appendChild( title );
		wrap.appendChild( thumb );
		wrap.appendChild( choose );
		wrap.appendChild( remove );
		wrap.appendChild( altWrap );
		holder.appendChild( wrap );
		paint();
	}

	function renderFields( holder, defs, data ) {
		Object.keys( defs ).forEach( function ( key ) {
			var def = defs[ key ];
			if ( undefined === data[ key ] || null === data[ key ] ) {
				data[ key ] = emptyValue( def );
			}
			var id = nextId();
			var row = el( 'div', { 'class': 'ds-lp-row' } );
			if ( 'text' === def.kind || 'video' === def.kind ) {
				row.appendChild( el( 'label', { 'for': id }, fieldLabel( key ) ) );
				var input = el( 'input', { type: 'video' === def.kind ? 'url' : 'text', id: id, 'class': 'large-text', maxlength: String( def.max || 300 ) } );
				if ( 'video' === def.kind ) {
					input.setAttribute( 'dir', 'ltr' );
				}
				input.value = data[ key ];
				input.addEventListener( 'input', function () {
					data[ key ] = input.value;
				} );
				row.appendChild( input );
			} else if ( 'textarea' === def.kind ) {
				row.appendChild( el( 'label', { 'for': id }, fieldLabel( key ) ) );
				var ta = el( 'textarea', { id: id, rows: '3', 'class': 'large-text', maxlength: String( def.max || 800 ) } );
				ta.value = data[ key ];
				ta.addEventListener( 'input', function () {
					data[ key ] = ta.value;
				} );
				row.appendChild( ta );
			} else if ( 'bool' === def.kind ) {
				var cb = el( 'input', { type: 'checkbox', id: id } );
				cb.checked = !! data[ key ];
				cb.addEventListener( 'change', function () {
					data[ key ] = cb.checked;
				} );
				row.appendChild( cb );
				row.appendChild( el( 'label', { 'for': id }, ' ' + fieldLabel( key ) ) );
			} else if ( 'image' === def.kind ) {
				imageField( row, key, data[ key ], function ( v ) {
					data[ key ] = v;
				}, def );
			} else if ( 'repeater' === def.kind ) {
				renderRepeater( row, key, def, data );
			}
			holder.appendChild( row );
		} );
	}

	function renderRepeater( holder, key, def, data ) {
		var box = el( 'fieldset', { 'class': 'ds-lp-rep' } );
		box.appendChild( el( 'legend', {}, fieldLabel( key ) ) );
		var list = data[ key ];
		list.forEach( function ( item, i ) {
			var it = el( 'div', { 'class': 'ds-lp-rep__item' } );
			var head = el( 'div', { 'class': 'ds-lp-rep__head' } );
			head.appendChild( el( 'strong', {}, t.item + ' ' + ( i + 1 ) ) );
			[ [ '↑', t.up, -1 ], [ '↓', t.down, 1 ] ].forEach( function ( b ) {
				var btn = el( 'button', { type: 'button', 'class': 'button button-small', 'aria-label': b[ 1 ] + ' — ' + t.item + ' ' + ( i + 1 ) }, b[ 0 ] );
				var to = i + b[ 2 ];
				btn.disabled = to < 0 || to >= list.length;
				btn.addEventListener( 'click', function () {
					var tmp = list[ i ];
					list[ i ] = list[ to ];
					list[ to ] = tmp;
					render();
					say( t.moved );
				} );
				head.appendChild( btn );
			} );
			var del = el( 'button', { type: 'button', 'class': 'button button-small button-link-delete' }, t.remove );
			del.addEventListener( 'click', function () {
				list.splice( i, 1 );
				render();
				say( t.removed );
			} );
			head.appendChild( del );
			it.appendChild( head );
			renderFields( it, def.fields, item );
			box.appendChild( it );
		} );
		var add = el( 'button', { type: 'button', 'class': 'button', 'data-act': 'add-item' }, t.addItem );
		add.disabled = list.length >= ( def.max_items || 12 );
		add.addEventListener( 'click', function () {
			var item = {};
			Object.keys( def.fields ).forEach( function ( k ) {
				item[ k ] = emptyValue( def.fields[ k ] );
			} );
			list.push( item );
			render();
			say( t.added );
		} );
		box.appendChild( add );
		holder.appendChild( box );
	}

	/* ---------------------------------------------------------- sections */
	function move( i, dir ) {
		var to = i + dir;
		if ( to < 0 || to >= sections.length ) {
			return;
		}
		var tmp = sections[ i ];
		sections[ i ] = sections[ to ];
		sections[ to ] = tmp;
		render( sections[ to ].id, dir < 0 ? 'up' : 'down' );
		say( t.moved );
	}

	function render( focusId, focusAct ) {
		root.textContent = '';
		var list = el( 'ol', { 'class': 'ds-lp-list' } );
		sections.forEach( function ( s, i ) {
			var type = cfg.types[ s.type ] || { label: s.type, fields: {} };
			s.data = s.data || {};
			var li = el( 'li', { 'class': 'ds-lp-item' + ( s.visible ? '' : ' is-hidden' ) + ( open[ s.id ] ? ' is-open' : '' ), 'data-id': s.id, 'data-type': s.type } );
			var head = el( 'div', { 'class': 'ds-lp-item__head' } );
			var visId = nextId();
			var vis = el( 'input', { type: 'checkbox', id: visId, 'data-act': 'visible' } );
			vis.checked = !! s.visible;
			vis.disabled = 'order_form' === s.type;
			if ( vis.disabled ) {
				vis.setAttribute( 'title', t.locked );
			}
			vis.addEventListener( 'change', function () {
				s.visible = vis.checked;
				render( s.id, 'visible' );
			} );
			head.appendChild( vis );
			head.appendChild( el( 'label', { 'for': visId, 'class': 'ds-lp-item__title' }, type.label ) );
			if ( ! hasContent( s ) ) {
				head.appendChild( el( 'span', { 'class': 'ds-badge' }, t.empty ) );
			}
			var tools = el( 'span', { 'class': 'ds-lp-item__tools' } );
			var up = el( 'button', { type: 'button', 'class': 'button button-small', 'data-act': 'up', 'aria-label': t.up + ': ' + type.label }, '↑' );
			var down = el( 'button', { type: 'button', 'class': 'button button-small', 'data-act': 'down', 'aria-label': t.down + ': ' + type.label }, '↓' );
			up.disabled = 0 === i;
			down.disabled = i === sections.length - 1;
			up.addEventListener( 'click', function () {
				move( i, -1 );
			} );
			down.addEventListener( 'click', function () {
				move( i, 1 );
			} );
			tools.appendChild( up );
			tools.appendChild( down );
			if ( Object.keys( type.fields ).length ) {
				var edit = el( 'button', { type: 'button', 'class': 'button button-small', 'data-act': 'edit', 'aria-expanded': open[ s.id ] ? 'true' : 'false' }, open[ s.id ] ? t.close : t.edit );
				edit.addEventListener( 'click', function () {
					open[ s.id ] = ! open[ s.id ];
					render( s.id, 'edit' );
				} );
				tools.appendChild( edit );
			}
			if ( 'order_form' !== s.type ) {
				var del = el( 'button', { type: 'button', 'class': 'button button-small button-link-delete', 'data-act': 'remove' }, t.remove );
				del.addEventListener( 'click', function () {
					sections.splice( i, 1 );
					render();
					fillAdd();
					say( t.removed );
				} );
				tools.appendChild( del );
			}
			head.appendChild( tools );
			li.appendChild( head );
			if ( open[ s.id ] ) {
				var panel = el( 'div', { 'class': 'ds-lp-item__panel' } );
				renderFields( panel, type.fields, s.data );
				li.appendChild( panel );
			}
			list.appendChild( li );
		} );
		root.appendChild( list );
		if ( focusId ) {
			var target = root.querySelector( '[data-id="' + focusId + '"] [data-act="' + ( focusAct || 'edit' ) + '"]' );
			if ( target && ! target.disabled ) {
				target.focus();
			}
		}
	}

	var addSelect = document.getElementById( 'ds-lp-add-type' );
	var addBtn = document.getElementById( 'ds-lp-add' );
	function fillAdd() {
		if ( ! addSelect ) {
			return;
		}
		addSelect.textContent = '';
		var used = sections.map( function ( s ) {
			return s.type;
		} );
		Object.keys( cfg.types ).forEach( function ( id ) {
			if ( 'order_form' === id || ( ! cfg.types[ id ].multiple && used.indexOf( id ) !== -1 ) ) {
				return;
			}
			addSelect.appendChild( el( 'option', { value: id }, cfg.types[ id ].label ) );
		} );
		addBtn.disabled = 0 === addSelect.options.length;
	}
	if ( addBtn ) {
		addBtn.addEventListener( 'click', function () {
			var type = addSelect.value;
			if ( ! type ) {
				return;
			}
			var n = sections.length + 1;
			var ids = sections.map( function ( s ) {
				return s.id;
			} );
			while ( ids.indexOf( 'a' + n ) !== -1 ) {
				n++;
			}
			var s = { id: 'a' + n, type: type, visible: true, data: {} };
			sections.push( s );
			open[ s.id ] = true;
			render( s.id, 'edit' );
			fillAdd();
			say( t.added );
		} );
	}

	var form = document.getElementById( 'post' );
	if ( form ) {
		form.addEventListener( 'submit', function () {
			out.value = JSON.stringify( sections );
		} );
	}
	render();
	fillAdd();
}() );
