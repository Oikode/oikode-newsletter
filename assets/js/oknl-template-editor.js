/**
 * oikode-newsletter — visueller Vorlagen-/Content-Editor.
 * Layout im av-newsletter-Stil: Canvas links, Sidebar rechts
 * (Inspector oben + Accordion-Palette + Stile).
 * Features: Container/Spalten (columns2 mit Drop-Zonen), Blockbreiten,
 * Inline-Editing, Live-Previews per AJAX, Drop-Ghost, Inspector-Formular.
 * Mount: <div data-oknl-editor data-json-field="ID-des-hidden-inputs">
 * Speichert {blocks:[], styles:{}} als JSON in das Hidden-Field.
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
		image:        { url: '', alt: '', width: 100, height: 0, fit: 'auto', link: '', radius: 0, align: 'center' },
		button:       { text: 'Button', url: 'https://', align: 'center', bg_color: '#3b82f6', text_color: '#ffffff', font_size: 14, radius: 6, pad_v: 12, pad_h: 24 },
		divider:      { color: '#e5e7eb' },
		spacer:       { height: 24 },
		columns2:     { ratio: '50-50', cols: [ [], [] ] },
		social:       { align: 'center', links: [] },
		footer:       { text: '© {{year}} {{site_name}} · {{unsubscribe_link}}', align: 'center', color: '#6b7280', font_size: 11 },
		content_area: { text: '' },
		dynamic:      { placeholder: '{{first_name}}' }
	};
	var STYLE_DEFAULTS = {
		bg_color: '#f0f0f0', content_bg: '#ffffff', text_color: '#374151',
		link_color: '#3b82f6', width: 800, radius: 6, padding: 24, font_family: 'system'
	};

	var COLOR_KEYS = [ 'color', 'bg_color', 'text_color', 'link_color', 'content_bg' ];
	var NUM_KEYS   = [ 'font_size', 'height', 'width', 'radius', 'pad_v', 'pad_h', 'padding' ];
	var TEXT_KEYS  = [ 'text', 'col1', 'col2' ];
	var SELECTS    = {
		align:       [ 'left', 'center', 'right' ],
		level:       [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ],
		fit:         [ 'auto', 'cover', 'contain', 'fill' ],
		ratio:       [ '50-50', '33-67', '67-33' ],
		font_family: [ 'system', 'arial', 'verdana', 'georgia', 'courier' ]
	};
	var WIDTH_OPTIONS = [ 100, 75, 50, 33, 25 ];
	// Feld im Blockkopf, das inline editiert wird.
	var INLINE_KEYS = {
		heading: 'text', button: 'text', dynamic: 'placeholder'
	};
	// Blöcke mit echtem Inline-Editor im Canvas (statt Textarea im Modal).
	var EDITABLE = [ 'text', 'content_area', 'footer' ];
	var GROUPS = [ 'content', 'columns', 'layout' ];

	function init( mount ) {
		var jsonInput = document.getElementById( mount.dataset.jsonField );
		var state = { blocks: [], styles: {}, selected: null }; // selected = uid
		var uidSeq = 0;
		var ui = { viewport: 'desktop' };
		var dragCtx = null; // {kind:'new',type} | {kind:'move',uid}

		function typeDef( t ) {
			for ( var i = 0; i < TYPES.length; i++ ) { if ( TYPES[ i ].type === t ) { return TYPES[ i ]; } }
			return { type: t, label: t, icon: 'dashicons-block-default', settings: [] };
		}
		function newUid() { return 'b' + ( ++uidSeq ) + '_' + Math.random().toString( 36 ).slice( 2, 7 ); }

		// Rekursiv uids vergeben + alte col1/col2-Spalten in Kind-Blöcke migrieren.
		function normalize( list ) {
			list.forEach( function ( b ) {
				if ( ! b.uid ) { b.uid = newUid(); }
				if ( 'columns2' === b.type && ! Array.isArray( b.cols ) ) {
					b.cols = [ [], [] ];
					[ 'col1', 'col2' ].forEach( function ( k, i ) {
						if ( b[ k ] && String( b[ k ] ).trim() ) {
							b.cols[ i ].push( { type: 'text', uid: newUid(), text: b[ k ], align: 'left', color: '#374151', font_size: 16 } );
						}
						delete b[ k ];
					} );
				}
				if ( Array.isArray( b.cols ) ) {
					b.cols.forEach( function ( col ) { normalize( col ); } );
				}
			} );
		}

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
		normalize( state.blocks );

		function sync() {
			jsonInput.value = JSON.stringify( { blocks: state.blocks, styles: state.styles } );
		}

		/* ---- Block-Suche/Move über uid (rekursiv) ---- */
		function findEntry( uid, list ) {
			list = list || state.blocks;
			for ( var i = 0; i < list.length; i++ ) {
				var b = list[ i ];
				if ( b.uid === uid ) { return { list: list, index: i, block: b }; }
				if ( Array.isArray( b.cols ) ) {
					for ( var c = 0; c < b.cols.length; c++ ) {
						var r = findEntry( uid, b.cols[ c ] );
						if ( r ) { return r; }
					}
				}
			}
			return null;
		}
		function selectedBlock() {
			var e = state.selected && findEntry( state.selected );
			return e ? e.block : null;
		}
		function allowedIn( type, list ) {
			// Top-Level-Liste ist state.blocks; Spalten-Zonen sind verschachtelte Arrays.
			if ( list === state.blocks ) { return true; }
			return ! typeDef( type ).topOnly;
		}

		/* ---- Live-Preview (AJAX → PHP-Renderer, uid-keyed) ---- */
		var refresh = debounce( function () {
			var fd = new FormData();
			fd.append( 'action', 'oknl_render_blocks' );
			fd.append( 'nonce', data.nonce );
			fd.append( 'payload', JSON.stringify( { blocks: state.blocks, styles: state.styles } ) );
			fetch( data.ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					if ( ! res.success ) { return; }
					var map = res.data.blocks || {};
					mount.querySelectorAll( '.oknl-ed-live' ).forEach( function ( box ) {
						var html = map[ box.dataset.uid ] || '';
						if ( box.dataset.html === html ) { return; }
						box.dataset.html = html;
						box.innerHTML = html;
						box.querySelectorAll( 'a, input, select, textarea, button' ).forEach( function ( i ) {
							i.setAttribute( 'tabindex', '-1' );
							i.addEventListener( 'click', function ( ev ) { ev.preventDefault(); } );
						} );
					} );
				} );
		}, 300 );

		function changed() { sync(); refresh(); }

		/* ---- State-Operationen ---- */
		function addBlock( type, list, idx ) {
			var b = Object.assign( { type: type, uid: newUid() }, JSON.parse( JSON.stringify( DEFAULTS[ type ] || {} ) ) );
			list.splice( idx, 0, b );
			state.selected = b.uid;
			render();
			changed();
		}
		function removeBlock( uid ) {
			var e = findEntry( uid );
			if ( ! e ) { return; }
			e.list.splice( e.index, 1 );
			if ( state.selected === uid ) { state.selected = null; }
			render();
			changed();
		}
		function moveBlock( uid, dir ) {
			var e = findEntry( uid );
			if ( ! e ) { return; }
			var j = e.index + dir;
			if ( j < 0 || j >= e.list.length ) { return; }
			var b = e.list.splice( e.index, 1 )[ 0 ];
			e.list.splice( j, 0, b );
			render();
			changed();
		}
		function duplicateBlock( uid ) {
			var e = findEntry( uid );
			if ( ! e ) { return; }
			var copy = JSON.parse( JSON.stringify( e.block ) );
			( function reassign( b ) {
				b.uid = newUid();
				if ( Array.isArray( b.cols ) ) { b.cols.forEach( function ( c ) { c.forEach( reassign ); } ); }
			} )( copy );
			e.list.splice( e.index + 1, 0, copy );
			state.selected = copy.uid;
			render();
			changed();
		}

		/* ---- Drop-Ghost (Einfügeposition live anzeigen) ---- */
		function placeGhost( list, clientY ) {
			var ghost = list.querySelector( ':scope > .oknl-ed-ghost' );
			if ( ! ghost ) {
				ghost = el( 'div', 'oknl-ed-ghost' );
				ghost.textContent = ( dragCtx && ( dragCtx.label || typeDef( dragCtx.type ).label ) ) || '';
			}
			var before = null;
			Array.prototype.forEach.call( list.children, function ( card ) {
				if ( ! card.classList.contains( 'oknl-ed-field' ) || card.classList.contains( 'is-dragging' ) ) { return; }
				if ( null === before && clientY < card.getBoundingClientRect().top + card.offsetHeight / 2 ) { before = card; }
			} );
			list.insertBefore( ghost, before );
		}
		function ghostIndex( list ) {
			var idx = 0;
			for ( var i = 0; i < list.children.length; i++ ) {
				var c = list.children[ i ];
				if ( c.classList.contains( 'oknl-ed-ghost' ) ) { break; }
				if ( c.classList.contains( 'oknl-ed-field' ) && ! c.classList.contains( 'is-dragging' ) ) { idx++; }
			}
			return idx;
		}
		function clearGhosts() {
			mount.querySelectorAll( '.oknl-ed-ghost' ).forEach( function ( g ) { g.remove(); } );
		}
		function wireDropZone( node, list ) {
			node.addEventListener( 'dragover', function ( ev ) {
				if ( ! dragCtx ) { return; }
				var type = 'new' === dragCtx.kind ? dragCtx.type : ( findEntry( dragCtx.uid ) || {} ).block && findEntry( dragCtx.uid ).block.type;
				if ( type && ! allowedIn( type, list ) ) { return; }
				ev.preventDefault();
				ev.stopPropagation();
				placeGhost( node, ev.clientY );
			} );
			node.addEventListener( 'dragleave', function ( ev ) {
				if ( ev.relatedTarget && node.contains( ev.relatedTarget ) ) { return; }
				var g = node.querySelector( ':scope > .oknl-ed-ghost' );
				if ( g ) { g.remove(); }
			} );
			node.addEventListener( 'drop', function ( ev ) {
				if ( ! dragCtx ) { return; }
				var type = 'new' === dragCtx.kind ? dragCtx.type : ( findEntry( dragCtx.uid ) || {} ).block && findEntry( dragCtx.uid ).block.type;
				if ( type && ! allowedIn( type, list ) ) { return; }
				ev.preventDefault();
				ev.stopPropagation();
				var idx = ghostIndex( node );
				clearGhosts();
				if ( 'new' === dragCtx.kind ) {
					addBlock( dragCtx.type, list, idx );
				} else {
					var e = findEntry( dragCtx.uid );
					if ( e ) {
						var b = e.list.splice( e.index, 1 )[ 0 ];
						if ( e.list === list && e.index < idx ) { idx--; }
						list.splice( idx, 0, b );
						state.selected = b.uid;
						render();
						changed();
					}
				}
				dragCtx = null;
			} );
		}

		/* ---- Palette (rechte Sidebar, Accordion + Kacheln) ---- */
		function renderPalette() {
			var box = el( 'div', 'oknl-ed-side-palette' );
			GROUPS.forEach( function ( g, gi ) {
				var items = TYPES.filter( function ( t ) { return ( t.group || 'content' ) === g; } );
				if ( ! items.length ) { return; }
				var det = el( 'details', 'oknl-ed-sec' );
				if ( 0 === gi ) { det.open = true; }
				var sum = el( 'summary', '', esc( T[ 'group_' + g ] || g ) );
				det.appendChild( sum );
				// Accordion: nur eine Sektion offen.
				sum.addEventListener( 'click', function () {
					setTimeout( function () {
						if ( det.open ) {
							box.querySelectorAll( 'details.oknl-ed-sec' ).forEach( function ( d ) {
								if ( d !== det ) { d.open = false; }
							} );
						}
					} );
				} );
				var grid = el( 'div', 'oknl-ed-tiles' );
				items.forEach( function ( t ) {
					var item = el( 'div', 'oknl-ed-tile',
						'<span class="dashicons ' + esc( t.icon ) + '"></span><span class="oknl-ed-tile-label">' + esc( t.label ) + '</span>' );
					item.draggable = true;
					item.title = t.label;
					item.addEventListener( 'click', function () { addBlock( t.type, state.blocks, state.blocks.length ); } );
					item.addEventListener( 'dragstart', function ( ev ) {
						dragCtx = { kind: 'new', type: t.type };
						ev.dataTransfer.setData( 'text/plain', 'oknl:' + t.type );
						ev.dataTransfer.effectAllowed = 'copy';
					} );
					item.addEventListener( 'dragend', function () { dragCtx = null; clearGhosts(); } );
					grid.appendChild( item );
				} );
				det.appendChild( grid );
				box.appendChild( det );
			} );

			// Stile-Sektion (globale Dokument-Styles)
			var sdet = el( 'details', 'oknl-ed-sec' );
			sdet.appendChild( el( 'summary', '', esc( T.styles || 'Styles' ) ) );
			var sbody = el( 'div', 'oknl-ed-sec-body' );
			[ 'bg_color', 'content_bg', 'text_color', 'link_color', 'font_family', 'width', 'radius', 'padding' ]
				.forEach( function ( key ) { sbody.appendChild( renderProp( state.styles, key ) ); } );
			sdet.appendChild( sbody );
			box.appendChild( sdet );
			return box;
		}

		/* ---- Canvas (links) ---- */
		function openPreview() {
			var w = window.open( 'about:blank', '_blank' );
			if ( ! w ) {
				window.alert( T.popup_blocked || 'Popup blocked — please allow popups for this site.' );
				return;
			}
			w.document.open();
			w.document.write( '<p style="font-family:sans-serif;color:#666;padding:40px;text-align:center">&hellip;</p>' );
			w.document.close();
			var fail = function ( msg ) {
				w.document.body.innerHTML = '<p style="font-family:sans-serif;color:#b91c1c;padding:40px">' + esc( msg ) + '</p>';
			};
			var fd = new FormData();
			fd.append( 'action', 'oknl_render_blocks' );
			fd.append( 'nonce', data.nonce );
			fd.append( 'payload', JSON.stringify( { blocks: state.blocks, styles: state.styles } ) );
			fetch( data.ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					if ( ! res.success || ! res.data || ! res.data.doc ) {
						fail( ( res.data && res.data.message ) || 'Preview failed.' );
						return;
					}
					var blob = new Blob( [ res.data.doc ], { type: 'text/html' } );
					w.location.href = URL.createObjectURL( blob );
				} )
				.catch( function () { fail( 'Preview request failed.' ); } );
		}

		// Viewport-Toggle + Preview wandern in die Topbar (vor den Save-Buttons).
		function mountTopbarTools() {
			var actions = document.querySelector( '.oknl-ed-topbar-actions' );
			if ( ! actions || actions.querySelector( '.oknl-ed-chead-tools' ) ) { return; }
			var tools = el( 'span', 'oknl-ed-chead-tools' );
			var VIEWPORTS = [ 'desktop', 'mail', 'mobile' ];
			var VP_ICONS  = { desktop: 'desktop', mail: 'email-alt', mobile: 'smartphone' };
			function applyViewport( v ) {
				ui.viewport = v;
				var mw = Math.max( 400, Math.min( 1200, parseInt( state.styles.width || 800, 10 ) ) );
				var mwCss = 0 === parseInt( state.styles.width, 10 ) && null != state.styles.width ? 'none' : mw + 'px';
				var cv = mount.querySelector( '.oknl-ed-canvas' );
				if ( cv ) { cv.classList.toggle( 'is-mobile', 'mobile' === v ); }
				var fl = mount.querySelector( '.oknl-ed-flist' );
				if ( fl ) { fl.style.maxWidth = 'mobile' === v ? '375px' : ( 'mail' === v ? mwCss : 'none' ); }
				tools.querySelectorAll( '.oknl-ed-mini' ).forEach( function ( b2, i ) {
					b2.classList.toggle( 'is-active', VIEWPORTS[ i ] === v );
				} );
			}
			VIEWPORTS.forEach( function ( v ) {
				var vb = el( 'button', 'oknl-ed-mini' + ( ui.viewport === v ? ' is-active' : '' ),
					'<span class="dashicons dashicons-' + VP_ICONS[ v ] + '"></span>' );
				vb.type = 'button';
				vb.title = T[ v ] || v;
				vb.addEventListener( 'click', function () { applyViewport( v ); } );
				tools.appendChild( vb );
			} );
			var pv = el( 'button', 'oknl-ed-mini', esc( T.preview || 'Preview' ) );
			pv.type = 'button';
			pv.addEventListener( 'click', openPreview );
			tools.appendChild( pv );
			actions.insertBefore( tools, actions.firstChild );
		}

		// Anhänge der Kampagne (Kampagnen-Seite): Mediathek-Auswahl → IDs ins Hidden-Feld.
		function mountAttachments() {
			var input = document.getElementById( 'oknl-c-attach' );
			var list  = document.getElementById( 'oknl-c-attach-list' );
			var add   = document.getElementById( 'oknl-c-attach-add' );
			if ( ! input || ! list || ! add || 'undefined' === typeof wp || ! wp.media ) { return; }
			var ids = [];
			try { ids = JSON.parse( input.value || '[]' ) || []; } catch ( e ) { ids = []; }
			ids = ids.map( function ( x ) { return parseInt( x, 10 ); } ).filter( function ( x ) { return x > 0; } );

			function persist() { input.value = JSON.stringify( ids ); }
			function draw() {
				list.innerHTML = '';
				ids.forEach( function ( id, i ) {
					var row  = el( 'div', 'oknl-ed-attach-row' );
					var name = el( 'span', 'oknl-ed-attach-name', 'ID ' + id );
					wp.media.attachment( id ).fetch().then( function () {
						var j = wp.media.attachment( id ).toJSON();
						name.textContent = j.filename || j.title || ( 'ID ' + id );
						name.title = j.title || '';
					} );
					var rm = el( 'button', 'button-link-delete oknl-ed-attach-rm', '×' );
					rm.type = 'button';
					rm.addEventListener( 'click', function () { ids.splice( i, 1 ); persist(); draw(); } );
					row.innerHTML = '<span class="dashicons dashicons-media-default"></span>';
					row.appendChild( name );
					row.appendChild( rm );
					list.appendChild( row );
				} );
			}
			add.addEventListener( 'click', function () {
				var frame = wp.media( { title: T.attachments || 'Attachments', button: { text: T.attach || 'Attach' }, multiple: true } );
				frame.on( 'select', function () {
					frame.state().get( 'selection' ).each( function ( a ) {
						var id = parseInt( a.id, 10 );
						if ( id && ids.indexOf( id ) < 0 ) { ids.push( id ); }
					} );
					persist();
					draw();
				} );
				frame.open();
			} );
			draw();
		}

		function renderCanvas() {
			var box = el( 'div', 'oknl-ed-canvas' + ( 'mobile' === ui.viewport ? ' is-mobile' : '' ) );

			var list = el( 'div', 'oknl-ed-flist' );
			// Blattbreite je Ansicht: desktop=volle Breite, mail=konfigurierte Mail-Breite, mobile=375px.
			var mailW = Math.max( 400, Math.min( 1200, parseInt( state.styles.width || 800, 10 ) ) );
			var fluid = 0 === parseInt( state.styles.width, 10 ) && null != state.styles.width;
			list.style.maxWidth = 'mobile' === ui.viewport ? '375px' : ( 'mail' === ui.viewport && ! fluid ? mailW + 'px' : 'none' );
			if ( ! state.blocks.length ) {
				list.appendChild( el( 'p', 'oknl-ed-empty', esc( T.dropHere || 'Click a block type or drag it here.' ) ) );
			}
			state.blocks.forEach( function ( b ) {
				list.appendChild( renderBlockCard( b, state.blocks ) );
			} );
			wireDropZone( list, state.blocks );
			box.appendChild( list );
			return box;
		}

		// Schwebende Toolbar am selektierten Block (avn-Stil).
		function buildTools( b ) {
			var bar = el( 'div', 'oknl-ed-tools' );
			var defs = [
				[ 'dashicons-arrow-up-alt2',   T.moveUp || 'Up',          function () { moveBlock( b.uid, -1 ); } ],
				[ 'dashicons-arrow-down-alt2', T.moveDown || 'Down',      function () { moveBlock( b.uid, 1 ); } ],
				[ 'dashicons-admin-page',      T.duplicate || 'Duplicate', function () { duplicateBlock( b.uid ); } ],
				[ 'dashicons-trash',           T.delete || 'Delete',      function () { removeBlock( b.uid ); } ],
				[ 'dashicons-admin-generic',   T.blockSettings || 'Settings', function () { showInspector(); } ]
			];
			defs.forEach( function ( def ) {
				var btn = el( 'button', 'oknl-ed-tool', '<span class="dashicons ' + def[ 0 ] + '"></span>' );
				btn.type = 'button';
				btn.title = def[ 1 ];
				btn.addEventListener( 'click', function ( ev ) { ev.stopPropagation(); def[ 2 ](); } );
				bar.appendChild( btn );
			} );
			return bar;
		}

		// Inline-Rich-Editor (contenteditable + Toolbar + Platzhalter).
		function renderRichEditor( b ) {
			var wrap = el( 'div', 'oknl-ed-rte' );
			var bar = el( 'div', 'oknl-ed-rte-bar' );
			var ed = el( 'div', 'oknl-ed-rte-area' );
			ed.contentEditable = 'true';
			ed.dataset.placeholder = T.typeHere || 'Enter content…';
			var raw = ( b.text || '' ).toString();
			ed.innerHTML = raw.indexOf( '<' ) >= 0 ? raw : esc( raw ).replace( /\n/g, '<br>' );

			function cmd( c, arg ) {
				ed.focus();
				document.execCommand( c, false, arg || null );
				b.text = ed.innerHTML;
				changed();
			}
			[
				[ 'B',  'bold',   'Bold' ],
				[ 'I',  'italic', 'Italic' ],
				[ 'U',  'underline', 'Underline' ],
				[ 'S',  'strikeThrough', 'Strike' ]
			].forEach( function ( def ) {
				var btn = el( 'button', 'oknl-ed-rte-btn', '<b>' + def[ 0 ] + '</b>' );
				btn.type = 'button';
				btn.title = def[ 2 ];
				btn.style.fontStyle = 'I' === def[ 0 ] ? 'italic' : '';
				btn.style.textDecoration = 'U' === def[ 0 ] ? 'underline' : ( 'S' === def[ 0 ] ? 'line-through' : '' );
				btn.addEventListener( 'mousedown', function ( ev ) { ev.preventDefault(); } );
				btn.addEventListener( 'click', function ( ev ) { ev.stopPropagation(); cmd( def[ 1 ] ); } );
				bar.appendChild( btn );
			} );
			bar.appendChild( el( 'span', 'oknl-ed-rte-sep' ) );
			[
				[ 'dashicons-admin-links', 'link', 'Link' ],
				[ 'dashicons-editor-unlink', 'unlink', 'Remove link' ],
				[ 'dashicons-editor-ul', 'insertUnorderedList', 'List' ],
				[ 'dashicons-editor-ol', 'insertOrderedList', 'Numbered list' ],
				[ 'dashicons-editor-removeformatting', 'removeFormat', 'Clear formatting' ]
			].forEach( function ( def ) {
				var btn = el( 'button', 'oknl-ed-rte-btn', '<span class="dashicons ' + def[ 0 ] + '"></span>' );
				btn.type = 'button';
				btn.title = def[ 2 ];
				btn.addEventListener( 'mousedown', function ( ev ) { ev.preventDefault(); } );
				btn.addEventListener( 'click', function ( ev ) {
					ev.stopPropagation();
					if ( 'link' === def[ 1 ] ) {
						var url = prompt( 'URL:', 'https://' );
						if ( url ) { cmd( 'createLink', url ); }
					} else {
						cmd( def[ 1 ] );
					}
				} );
				bar.appendChild( btn );
			} );

			// Platzhalter-Dropdown
			var ph = el( 'select', 'oknl-ed-rte-ph' );
			ph.appendChild( el( 'option', '', esc( T.insertPh || 'Placeholder…' ) ) );
			( data.placeholders || [] ).forEach( function ( p ) {
				var op = el( 'option', '', esc( p.label ) );
				op.value = p.value;
				ph.appendChild( op );
			} );
			ph.addEventListener( 'mousedown', function ( ev ) { ev.stopPropagation(); } );
			ph.addEventListener( 'click', function ( ev ) { ev.stopPropagation(); } );
			ph.addEventListener( 'change', function () {
				if ( ph.value ) { cmd( 'insertText', ph.value ); }
				ph.value = '';
			} );
			bar.appendChild( ph );

			ed.addEventListener( 'input', function () {
				b.text = ed.innerHTML;
				sync();
				refresh();
			} );
			ed.addEventListener( 'click', function ( ev ) { ev.stopPropagation(); select( b.uid ); } );
			ed.addEventListener( 'keydown', function ( ev ) { ev.stopPropagation(); } );
			ed.addEventListener( 'dragstart', function ( ev ) { ev.stopPropagation(); ev.preventDefault(); } );
			wrap.appendChild( bar );
			wrap.appendChild( ed );
			return wrap;
		}

		function renderBlockCard( b, list ) {
			var t = typeDef( b.type );
			var item = el( 'div', 'oknl-ed-field' + ( state.selected === b.uid ? ' is-selected' : '' ) );
			var isEditable = EDITABLE.indexOf( b.type ) >= 0;
			item.draggable = ! isEditable;
			item.dataset.uid = b.uid;

			var ikey = INLINE_KEYS[ b.type ];
			var head = el( 'div', 'oknl-ed-frow' + ( ikey ? '' : ' oknl-ed-frow-chrome' ) );
			var handle = el( 'span', 'oknl-ed-handle dashicons dashicons-move' );
			// Drag nur über den Handle, wenn ein Inline-Editor im Block steckt.
			if ( isEditable ) {
				handle.addEventListener( 'mousedown', function () { item.draggable = true; } );
				handle.addEventListener( 'mouseup', function () { item.draggable = false; } );
			}
			head.appendChild( handle );
			head.appendChild( el( 'span', 'dashicons ' + esc( t.icon ) + ' oknl-ed-ficon' ) );

			if ( ikey ) {
				var lbl = el( 'input', 'oknl-ed-inline' );
				lbl.type = 'text';
				lbl.value = ( b[ ikey ] || '' ).toString().replace( /<[^>]+>/g, '' );
				lbl.placeholder = t.label;
				lbl.addEventListener( 'input', function () {
					b[ ikey ] = lbl.value;
					sync();
					refresh();
				} );
				lbl.addEventListener( 'keydown', function ( ev ) { ev.stopPropagation(); } );
				lbl.addEventListener( 'click', function ( ev ) { ev.stopPropagation(); select( b.uid ); } );
				head.appendChild( lbl );
			} else {
				head.appendChild( el( 'span', 'oknl-ed-flabel', esc( t.label ) ) );
			}
			item.appendChild( head );

			if ( state.selected === b.uid ) {
				item.appendChild( buildTools( b ) );
			}

			if ( 'columns2' === b.type ) {
				// Container: zwei Drop-Zonen im Spaltenverhältnis.
				var ratio = b.ratio || '50-50';
				var w1 = '33-67' === ratio ? 33 : ( '67-33' === ratio ? 67 : 50 );
				var zones = el( 'div', 'oknl-ed-zones' );
				( b.cols || [ [], [] ] ).forEach( function ( col, ci ) {
					var zone = el( 'div', 'oknl-ed-zone' );
					zone.style.width = ( 0 === ci ? w1 : 100 - w1 ) + '%';
					if ( ! col.length ) {
						zone.appendChild( el( 'p', 'oknl-ed-zone-empty', esc( T.dropHere || 'Drop blocks here' ) ) );
					}
					col.forEach( function ( child ) {
						zone.appendChild( renderBlockCard( child, col ) );
					} );
					wireDropZone( zone, col );
					zones.appendChild( zone );
				} );
				item.appendChild( zones );
			} else if ( isEditable ) {
				item.appendChild( renderRichEditor( b ) );
			} else {
				var live = el( 'div', 'oknl-ed-live' );
				live.dataset.uid = b.uid;
				item.appendChild( live );
				// Bild-Breite per Ziehgriff an der Vorschau ändern.
				if ( 'image' === b.type ) {
					var rz = el( 'div', 'oknl-ed-resize', '<span class="dashicons dashicons-move"></span>' );
					rz.title = T.resize || 'Resize';
					rz.addEventListener( 'mousedown', function ( ev ) {
						ev.preventDefault();
						ev.stopPropagation();
						item.draggable = false;
						var startX = ev.clientX;
						var startY = ev.clientY;
						var startW = Math.max( 10, Math.min( 100, parseInt( b.width || 100, 10 ) ) );
						var liveEl = item.querySelector( '.oknl-ed-live' );
						var base = liveEl.getBoundingClientRect().width || 400;
						var imgEl = liveEl.querySelector( 'img' );
						var startH = parseInt( b.height || 0, 10 ) > 0
							? parseInt( b.height, 10 )
							: ( imgEl != null ? imgEl.getBoundingClientRect().height : 200 );
						function onMove( e2 ) {
							b.width = Math.max( 10, Math.min( 100, Math.round( startW + ( e2.clientX - startX ) * 100 / base ) ) );
							b.height = Math.max( 40, Math.min( 1200, Math.round( startH + e2.clientY - startY ) ) );
							sync();
							refresh();
						}
						function onUp() {
							document.removeEventListener( 'mousemove', onMove );
							document.removeEventListener( 'mouseup', onUp );
							item.draggable = true;
							changed();
						}
						document.addEventListener( 'mousemove', onMove );
						document.addEventListener( 'mouseup', onUp );
					} );
					item.appendChild( rz );
				}
			}

			item.addEventListener( 'click', function ( ev ) {
				ev.stopPropagation();
				select( b.uid );
			} );
			item.addEventListener( 'dragstart', function ( ev ) {
				ev.stopPropagation();
				dragCtx = { kind: 'move', uid: b.uid, label: t.label };
				ev.dataTransfer.setData( 'text/plain', 'oknl:move' );
				ev.dataTransfer.effectAllowed = 'move';
				item.classList.add( 'is-dragging' );
			} );
			item.addEventListener( 'dragend', function () {
				item.classList.remove( 'is-dragging' );
				item.draggable = ! isEditable;
				dragCtx = null;
				clearGhosts();
			} );
			return item;
		}

		// Selektieren ohne Voll-Render (Fokus im Inline-Input behalten):
		// Karten-Markierung + Toolbar + Settings-Modal gezielt aktualisieren.
		function select( uid ) {
			state.selected = uid;
			mount.querySelectorAll( '.oknl-ed-tools' ).forEach( function ( t ) { t.remove(); } );
			mount.querySelectorAll( '.oknl-ed-field' ).forEach( function ( n ) {
				var on = n.dataset.uid === uid;
				n.classList.toggle( 'is-selected', on );
				if ( on ) {
					var e = findEntry( uid );
					if ( e ) { n.appendChild( buildTools( e.block ) ); }
				}
			} );
			closeInspector();
		}

		/* ---- Settings-Modal (Block-Settings als Popup statt Sidebar) ---- */
		var inspModal = null;
		function closeInspector() {
			if ( inspModal ) { inspModal.remove(); inspModal = null; }
		}
		function deselect() {
			state.selected = null;
			closeInspector();
			mount.querySelectorAll( '.oknl-ed-field.is-selected' ).forEach( function ( n ) { n.classList.remove( 'is-selected' ); } );
			mount.querySelectorAll( '.oknl-ed-tools' ).forEach( function ( t ) { t.remove(); } );
		}
		function showInspector() {
			var b = selectedBlock();
			if ( ! b ) { closeInspector(); return; }
			if ( ! inspModal ) {
				inspModal = el( 'div', 'oknl-ed-modal' );
				var card = el( 'div', 'oknl-ed-modal-card' );
				var head = el( 'div', 'oknl-ed-modal-head' );
				head.appendChild( el( 'span', 'oknl-ed-modal-title' ) );
				var x = el( 'button', 'oknl-ed-mini danger', '×' );
				x.type = 'button';
				x.addEventListener( 'click', deselect );
				head.appendChild( x );
				card.appendChild( head );
				card.appendChild( el( 'div', 'oknl-ed-modal-body' ) );
				var foot = el( 'div', 'oknl-ed-modal-foot' );
				var close = el( 'button', 'ok-btn ok-btn-secondary', esc( T.close || 'Close' ) );
				close.type = 'button';
				close.addEventListener( 'click', deselect );
				foot.appendChild( close );
				card.appendChild( foot );
				inspModal.appendChild( card );
				inspModal.addEventListener( 'click', function ( ev ) {
					if ( ev.target === inspModal ) { deselect(); }
				} );
				document.addEventListener( 'keydown', function ( ev ) {
					if ( 'Escape' === ev.key && inspModal ) { deselect(); }
				} );
				document.body.appendChild( inspModal );
			}
			var t = typeDef( b.type );
			inspModal.querySelector( '.oknl-ed-modal-title' ).textContent =
				( T.blockSettings || 'Block settings' ) + ' — ' + t.label;
			var bodyEl = inspModal.querySelector( '.oknl-ed-modal-body' );
			bodyEl.innerHTML = '';
			bodyEl.appendChild( renderInspectorBody( b ) );
		}

		/* ---- Inspector ---- */
		function propWrap( key, input, labelText ) {
			var w = el( 'div', 'oknl-ed-prop' );
			w.appendChild( el( 'label', 'oknl-ed-plabel', esc( labelText || ST[ key ] || key ) ) );
			w.appendChild( input );
			return w;
		}

		// WP-Mediathek statt URL-Textfeld für Bild-Blöcke.
		function renderMediaPicker( obj ) {
			var wrap = el( 'div', 'oknl-ed-media' );
			var prev = el( 'div', 'oknl-ed-media-prev' );
			function paint() {
				prev.innerHTML = obj.url
					? '<img src="' + esc( obj.url ) + '" alt="">'
					: '<span class="oknl-ed-media-none">' + esc( T.noImage || 'No image' ) + '</span>';
			}
			var choose = el( 'button', 'ok-btn ok-btn-secondary' );
			choose.type = 'button';
			var rm = el( 'button', 'ok-btn ok-btn-secondary oknl-ed-media-rm', esc( T.removeImage || 'Remove' ) );
			rm.type = 'button';
			function paintButtons() {
				choose.textContent = obj.url ? ( T.changeImage || 'Change image' ) : ( T.chooseImage || 'Choose image' );
				rm.style.display = obj.url ? '' : 'none';
			}
			paint();
			paintButtons();
			choose.addEventListener( 'click', function () {
				var frame = wp.media( { title: T.chooseImage || 'Choose image', library: { type: 'image' }, multiple: false, button: { text: T.chooseImage || 'Choose image' } } );
				frame.on( 'select', function () {
					var att = frame.state().get( 'selection' ).first().toJSON();
					obj.url = att.url;
					if ( ! obj.alt && att.alt ) { obj.alt = att.alt; }
					paint();
					paintButtons();
					changed();
				} );
				frame.open();
			} );
			rm.addEventListener( 'click', function () {
				obj.url = '';
				paint();
				paintButtons();
				changed();
			} );
			var btns = el( 'div', 'oknl-ed-media-btns' );
			btns.appendChild( choose );
			btns.appendChild( rm );
			wrap.appendChild( prev );
			wrap.appendChild( btns );
			return wrap;
		}

		function renderProp( obj, key ) {
			var input;
			if ( 'width' === key && obj === state.styles ) {
				input = el( 'select' );
				[ 600, 700, 800, 900, 1000, 1200 ].forEach( function ( v ) {
					var op = el( 'option', '', v + ' px' );
					op.value = v;
					if ( parseInt( obj.width || 800, 10 ) === v ) { op.selected = true; }
					input.appendChild( op );
				} );
				var ofl = el( 'option', '', esc( T.fluid || 'Full (fluid)' ) );
				ofl.value = 0;
				if ( 0 === parseInt( obj.width, 10 ) && null != obj.width ) { ofl.selected = true; }
				input.appendChild( ofl );
				input.addEventListener( 'change', function () { obj.width = parseInt( input.value, 10 ); changed(); render(); } );
				return propWrap( key, input );
			}
			if ( 'url' === key && 'image' === obj.type ) {
				return propWrap( key, renderMediaPicker( obj ), typeDef( obj.type ).label );
			}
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
				input.addEventListener( 'change', function () { obj[ key ] = input.value; changed(); render(); } );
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

		function renderInspectorBody( b ) {
			var body = el( 'div', 'oknl-ed-insp-body' );
			( typeDef( b.type ).settings || [] ).forEach( function ( key ) {
				body.appendChild( renderProp( b, key ) );
			} );
			// Blockbreite für alle Leaf-Blöcke (Bild hat eigene Breite, Container sind volle Breite).
			if ( 'columns2' !== b.type && 'image' !== b.type ) {
				var sel = el( 'select' );
				WIDTH_OPTIONS.forEach( function ( v ) {
					var op = el( 'option', '', v + '%' );
					op.value = String( v );
					if ( String( b.block_width || 100 ) === String( v ) ) { op.selected = true; }
					sel.appendChild( op );
				} );
				sel.addEventListener( 'change', function () { b.block_width = parseInt( sel.value, 10 ); changed(); render(); } );
				body.appendChild( propWrap( 'block_width', sel ) );
			}
			return body;
		}

		/* ---- Render: Canvas links | Sidebar rechts (Palette), Settings im Modal ---- */
		function render() {
			mount.innerHTML = '';
			var body = el( 'div', 'oknl-ed-body' );
			body.appendChild( renderCanvas() );
			var side = el( 'aside', 'oknl-ed-sidebar' );
			side.appendChild( renderPalette() );
			body.appendChild( side );
			// Modal aktualisieren bzw. schließen, wenn der Block weg ist.
			if ( ! state.selected || ! findEntry( state.selected ) ) {
				state.selected = null;
				closeInspector();
			} else if ( inspModal ) {
				showInspector();
			}
			mount.appendChild( body );
			refresh();
		}

		sync();
		render();
		mountTopbarTools();
		mountAttachments();
	}

	mounts.forEach( init );
} )();
