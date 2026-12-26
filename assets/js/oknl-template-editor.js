/**
 * oikode-newsletter — visueller Vorlagen-/Content-Editor.
 * Palette | Canvas (Blockliste + Live-Dokument-Vorschau) | Inspector.
 * Mount: <div data-oknl-editor data-json-field="ID-des-hidden-inputs">
 * Speichert {blocks:[], styles:{}} als JSON in das Hidden-Field (body_json/content_json).
 */
( function () {
	'use strict';

	var data = window.oknlEditor || {};
	var T = data.i18n || {};
	var ST = data.settingsI18n || {};
	var TYPES = data.blockTypes || [];
	var mounts = document.querySelectorAll( '[data-oknl-editor]' );
	if ( ! mounts.length || ! TYPES.length ) { return; }

	function el( tag, cls, html ) {
		var e = document.createElement( tag );
		if ( cls ) { e.className = cls; }
		if ( html !== undefined ) { e.innerHTML = html; }
		return e;
	}
	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s == null ? '' : s;
		return d.innerHTML;
	}
	function debounce( fn, ms ) {
		var t = null;
		return function () { clearTimeout( t ); t = setTimeout( fn, ms ); };
	}

	var DEFAULTS = {
		heading:      { text: '', level: 'h2', align: 'left', color: '#1f2937', font_size: 22 },
		text:         { text: '', align: 'left', color: '#374151', font_size: 16 },
		image:        { url: '', alt: '', width: 100, align: 'center' },
		button:       { text: 'Button', url: 'https://', align: 'center', bg_color: '#3b82f6', text_color: '#ffffff', font_size: 14, radius: 6, pad_v: 12, pad_h: 24 },
		divider:      { color: '#e5e7eb' },
		spacer:       { height: 24 },
		columns2:     { ratio: '50-50', col1: '', col2: '' },
		social:       { align: 'center', links: [] },
		footer:       { text: '', align: 'center', color: '#6b7280', font_size: 11 },
		content_area: { text: '' },
		dynamic:      { placeholder: '{{first_name}}' }
	};
	var STYLE_DEFAULTS = {
		bg_color: '#f0f0f0', content_bg: '#ffffff', text_color: '#374151',
		link_color: '#3b82f6', width: 600, radius: 6, padding: 24, font_family: 'system'
	};

	var COLOR_KEYS = [ 'color', 'bg_color', 'text_color', 'link_color', 'content_bg' ];
	var NUM_KEYS   = [ 'font_size', 'height', 'width', 'radius', 'pad_v', 'pad_h', 'padding' ];
	var TEXT_KEYS  = [ 'text', 'col1', 'col2' ];
	var SELECTS    = {
		align:       [ 'left', 'center', 'right' ],
		level:       [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ],
		ratio:       [ '50-50', '33-67', '67-33' ],
		font_family: [ 'system', 'arial', 'verdana', 'georgia', 'courier' ]
	};

	function init( mount ) {
		var jsonInput = document.getElementById( mount.dataset.jsonField );
		var state = { blocks: [], styles: {}, selected: null };
		try {
			var parsed = JSON.parse( jsonInput.value || '{}' );
			if ( Array.isArray( parsed ) ) {
				state.blocks = parsed;
			} else if ( parsed && Array.isArray( parsed.blocks ) ) {
				state.blocks = parsed.blocks;
				state.styles = parsed.styles || {};
			}
		} catch ( e ) { /* leer */ }
		state.styles = Object.assign( {}, STYLE_DEFAULTS, state.styles || {} );

		var dragIdx = null;

		function typeDef( t ) {
			for ( var i = 0; i < TYPES.length; i++ ) { if ( TYPES[ i ].type === t ) { return TYPES[ i ]; } }
			return { type: t, label: t, icon: 'dashicons-block-default', settings: [] };
		}
		function sync() {
			jsonInput.value = JSON.stringify( state.styles && Object.keys( state.styles ).length
				? { blocks: state.blocks, styles: state.styles }
				: state.blocks );
		}
		function blockLabel( b ) {
			var t = typeDef( b.type );
			var txt = ( b.text || b.placeholder || b.url || '' ).toString().replace( /<[^>]+>/g, '' ).trim();
			return t.label + ( txt ? ' — ' + txt.slice( 0, 40 ) : '' );
		}

		/* ---- Live-Preview (AJAX → PHP-Renderer) ---- */
		var refresh = debounce( function () {
			var fd = new FormData();
			fd.append( 'action', 'oknl_render_blocks' );
			fd.append( 'nonce', data.nonce );
			fd.append( 'payload', JSON.stringify( { blocks: state.blocks, styles: state.styles } ) );
			fetch( data.ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					if ( ! res.success ) { return; }
					mount.querySelectorAll( '.oknl-ed-live' ).forEach( function ( box ) {
						var html = ( res.data.blocks || {} )[ box.dataset.idx ] || '';
						if ( box.dataset.html === html ) { return; }
						box.dataset.html = html;
						box.innerHTML = html;
					} );
				} );
		}, 300 );

		function changed() { sync(); refresh(); }

		/* ---- Palette ---- */
		function renderPalette() {
			var box = el( 'div', 'oknl-ed-palette' );
			var head = el( 'div', 'oknl-ed-pgroup is-open', esc( T.blocks || 'Blocks' ) );
			box.appendChild( head );
			TYPES.forEach( function ( t ) {
				var item = el( 'div', 'oknl-ed-pitem' );
				item.draggable = true;
				item.innerHTML = '<span class="dashicons ' + esc( t.icon ) + '"></span><span>' + esc( t.label ) + '</span>';
				item.addEventListener( 'click', function () { addBlock( t.type, state.blocks.length ); } );
				item.addEventListener( 'dragstart', function ( ev ) {
					dragIdx = 'new:' + t.type;
					ev.dataTransfer.setData( 'text/plain', 'oknl:' + t.type );
					ev.dataTransfer.effectAllowed = 'copy';
				} );
				box.appendChild( item );
			} );
			return box;
		}

		function addBlock( type, idx ) {
			var b = Object.assign( { type: type }, DEFAULTS[ type ] || {} );
			state.blocks.splice( idx, 0, b );
			state.selected = idx;
			render();
			changed();
		}

		/* ---- Canvas ---- */
		/* Gesamt-Vorschau als eigene Seite (neuer Tab, aktueller Editor-Stand). */
		function openPreview() {
			var w = window.open( 'about:blank', '_blank' );
			var fd = new FormData();
			fd.append( 'action', 'oknl_render_blocks' );
			fd.append( 'nonce', data.nonce );
			fd.append( 'payload', JSON.stringify( { blocks: state.blocks, styles: state.styles } ) );
			fetch( data.ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					if ( ! res.success || ! w ) { return; }
					w.document.open();
					w.document.write( res.data.doc );
					w.document.close();
				} );
		}

		function renderCanvas() {
			var box = el( 'div', 'oknl-ed-canvas' );

			var phead = el( 'div', 'oknl-ed-chead' );
			phead.appendChild( el( 'span', 'oknl-ed-ctitle', esc( T.content || 'Content' ) ) );
			var pv = el( 'button', 'oknl-ed-mini', esc( T.preview || 'Preview' ) );
			pv.type = 'button';
			pv.addEventListener( 'click', openPreview );
			phead.appendChild( pv );
			box.appendChild( phead );

			var list = el( 'div', 'oknl-ed-flist' );
			if ( ! state.blocks.length ) {
				list.appendChild( el( 'p', 'oknl-ed-empty', esc( T.dropHere || 'Click a block type or drag it here.' ) ) );
			}
			state.blocks.forEach( function ( b, i ) {
				list.appendChild( renderBlockCard( b, i ) );
			} );
			list.addEventListener( 'dragover', function ( ev ) { ev.preventDefault(); } );
			list.addEventListener( 'drop', function ( ev ) {
				ev.preventDefault();
				if ( null === dragIdx ) { return; }
				var y = ev.clientY, idx = state.blocks.length;
				list.querySelectorAll( '.oknl-ed-field' ).forEach( function ( card, i ) {
					var r = card.getBoundingClientRect();
					if ( y < r.top + r.height / 2 && idx === state.blocks.length ) { idx = i; }
				} );
				if ( 'string' === typeof dragIdx && 0 === dragIdx.indexOf( 'new:' ) ) {
					addBlock( dragIdx.slice( 4 ), idx );
				} else if ( 'number' === typeof dragIdx ) {
					var b = state.blocks.splice( dragIdx, 1 )[ 0 ];
					if ( idx > dragIdx ) { idx--; }
					state.blocks.splice( idx, 0, b );
					state.selected = idx;
					render();
					changed();
				}
				dragIdx = null;
			} );
			box.appendChild( list );
			return box;
		}

		function renderBlockCard( b, i ) {
			var t = typeDef( b.type );
			var item = el( 'div', 'oknl-ed-field' + ( state.selected === i ? ' is-selected' : '' ) );
			item.draggable = true;
			var head = el( 'div', 'oknl-ed-frow' );
			var handle = el( 'span', 'oknl-ed-handle dashicons dashicons-menu' );
			head.appendChild( handle );
			head.appendChild( el( 'span', 'oknl-ed-flabel', esc( blockLabel( b ) ) ) );
			var del = el( 'button', 'oknl-ed-mini', '✕' );
			del.type = 'button';
			del.title = T.delete || 'Delete';
			del.addEventListener( 'click', function ( ev ) {
				ev.stopPropagation();
				state.blocks.splice( i, 1 );
				if ( state.selected === i ) { state.selected = null; }
				render();
				changed();
			} );
			head.appendChild( del );
			item.appendChild( head );

			var live = el( 'div', 'oknl-ed-live' );
			live.dataset.idx = i;
			item.appendChild( live );

			item.addEventListener( 'click', function () { state.selected = i; render(); } );
			item.addEventListener( 'dragstart', function ( ev ) {
				dragIdx = i;
				ev.dataTransfer.setData( 'text/plain', 'oknl:move' );
				ev.dataTransfer.effectAllowed = 'move';
			} );
			return item;
		}

		/* ---- Inspector ---- */
		function propWrap( key, input ) {
			var w = el( 'div', 'oknl-ed-prop' );
			w.appendChild( el( 'label', 'oknl-ed-plabel', esc( ST[ key ] || key ) ) );
			w.appendChild( input );
			return w;
		}

		function renderProp( obj, key ) {
			var input;
			if ( COLOR_KEYS.indexOf( key ) >= 0 ) {
				input = el( 'input' );
				input.type = 'color';
				input.value = /^#[0-9a-f]{6}$/i.test( obj[ key ] || '' ) ? obj[ key ] : '#ffffff';
				input.addEventListener( 'input', function () { obj[ key ] = input.value; changed(); } );
				return propWrap( key, input );
			}
			if ( NUM_KEYS.indexOf( key ) >= 0 ) {
				input = el( 'input' );
				input.type = 'number';
				input.value = obj[ key ] != null ? obj[ key ] : '';
				input.addEventListener( 'input', function () { obj[ key ] = parseInt( input.value, 10 ) || 0; changed(); } );
				return propWrap( key, input );
			}
			if ( SELECTS[ key ] ) {
				input = el( 'select' );
				SELECTS[ key ].forEach( function ( v ) {
					var op = el( 'option', '', esc( ( ST[ key + '_' + v ] || v ).toString() ) );
					op.value = v;
					if ( String( obj[ key ] ) === v ) { op.selected = true; }
					input.appendChild( op );
				} );
				input.addEventListener( 'change', function () { obj[ key ] = input.value; changed(); } );
				return propWrap( key, input );
			}
			if ( 'links' === key ) {
				input = el( 'textarea' );
				input.rows = 5;
				input.value = ( obj.links || [] ).map( function ( l ) {
					return [ l.icon || 'web', l.label || '', l.url || '' ].join( '|' );
				} ).join( '\n' );
				input.placeholder = 'facebook|Facebook|https://…';
				input.addEventListener( 'input', function () {
					obj.links = input.value.split( '\n' ).map( function ( line ) {
						var p = line.split( '|' );
						return p.length >= 3 ? { icon: p[ 0 ].trim(), label: p[ 1 ].trim(), url: p.slice( 2 ).join( '|' ).trim() } : null;
					} ).filter( Boolean );
					changed();
				} );
				return propWrap( key, input );
			}
			if ( TEXT_KEYS.indexOf( key ) >= 0 ) {
				input = el( 'textarea' );
				input.rows = 'text' === key ? 5 : 4;
				input.value = obj[ key ] || '';
				input.addEventListener( 'input', function () { obj[ key ] = input.value; changed(); } );
				return propWrap( key, input );
			}
			input = el( 'input' );
			input.type = 'text';
			input.value = obj[ key ] != null ? obj[ key ] : '';
			input.addEventListener( 'input', function () { obj[ key ] = input.value; changed(); } );
			return propWrap( key, input );
		}

		function renderInspector() {
			var box = el( 'div', 'oknl-ed-inspector' );
			var b = null === state.selected ? null : state.blocks[ state.selected ];
			box.appendChild( el( 'div', 'oknl-ed-insp-head', esc( b ? ( T.blockSettings || 'Block settings' ) : ( T.design || 'Design' ) ) ) );
			var body = el( 'div', 'oknl-ed-insp-body' );
			if ( b ) {
				( typeDef( b.type ).settings || [] ).forEach( function ( key ) {
					body.appendChild( renderProp( b, key ) );
				} );
			} else {
				[ 'bg_color', 'content_bg', 'text_color', 'link_color', 'font_family', 'width', 'radius', 'padding' ]
					.forEach( function ( key ) {
						body.appendChild( renderProp( state.styles, key ) );
					} );
			}
			box.appendChild( body );
			return box;
		}

		/* ---- Render ---- */
		function render() {
			mount.innerHTML = '';
			var body = el( 'div', 'oknl-ed-body' );
			body.appendChild( renderPalette() );
			body.appendChild( renderCanvas() );
			body.appendChild( renderInspector() );
			mount.appendChild( body );
			refresh();
		}

		sync();
		render();
	}

	mounts.forEach( init );
} )();
