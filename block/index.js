( function ( blocks, element, components, serverSideRender, blockEditor, i18n ) {
	var el = element.createElement;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var useState = element.useState;
	var __ = i18n.__;

	/* Gemeinsame Tab-Leiste „Einstellungen | Design" (gleiches Muster wie
	   in den ChurchTools-Blöcken). */
	function tabBar( activeTab, setActiveTab ) {
		var tabs = [
			{ id: 'einstellungen', label: __( 'Settings', 'oikode-newsletter' ) },
			{ id: 'design', label: __( 'Design', 'oikode-newsletter' ) }
		];
		return el( 'div', { style: { display: 'flex', borderBottom: '1px solid #c3c4c7', marginBottom: '16px' } },
			tabs.map( function ( t ) {
				var isActive = activeTab === t.id;
				return el( 'button', {
					key: t.id,
					type: 'button',
					onClick: function () { setActiveTab( t.id ); },
					style: {
						flex: '1', padding: '8px 4px', marginBottom: '-1px', background: 'none',
						border: 'none', borderBottom: '2px solid ' + ( isActive ? '#007cba' : 'transparent' ),
						color: isActive ? '#007cba' : '#50575e', fontSize: '13px',
						fontWeight: isActive ? 600 : 400, cursor: 'pointer'
					}
				}, t.label );
			} )
		);
	}

	function listAttr( v ) {
		return String( v || '' ).split( ',' ).map( function ( s ) { return s.trim(); } ).filter( Boolean );
	}

	blocks.registerBlockType( 'oikode-newsletter/subscribe', {
		edit: function ( props ) {
			var a = props.attributes;
			var tab = useState( 'einstellungen' );
			var groups = window.okNlBlockGroups || [];
			var selected = listAttr( a.group );

			var groupControls = groups.length
				? groups.map( function ( g ) {
					return el( components.CheckboxControl, {
						key: g.id,
						label: g.name + ' (#' + g.id + ')',
						checked: selected.indexOf( String( g.id ) ) !== -1,
						onChange: function ( checked ) {
							var next = listAttr( a.group );
							var idx = next.indexOf( String( g.id ) );
							if ( checked && idx === -1 ) { next.push( String( g.id ) ); }
							if ( ! checked && idx !== -1 ) { next.splice( idx, 1 ); }
							props.setAttributes( { group: next.join( ',' ) } );
						}
					} );
				} )
				: el( 'p', { style: { fontSize: '12px', color: '#999', fontStyle: 'italic' } },
					__( 'No public groups yet.', 'oikode-newsletter' ) );

			var einstellungen = [
				el(
					components.PanelBody,
					{ title: __( 'Signup form', 'oikode-newsletter' ), initialOpen: true, key: 'signup' },
					el( components.TextControl, {
						label: __( 'Title', 'oikode-newsletter' ),
						value: a.title,
						onChange: function ( v ) { props.setAttributes( { title: v } ); },
					} )
				),
				el(
					components.PanelBody,
					{ title: __( 'Fixed groups', 'oikode-newsletter' ), initialOpen: false, key: 'groups' },
					el( 'p', { style: { fontSize: '11px', color: '#666', marginBottom: '8px' } },
						__( 'Subscribers are always assigned to the selected groups (no visitor choice).', 'oikode-newsletter' ) ),
					groupControls
				)
			];
			var design = el(
				components.PanelBody,
				{ title: __( 'Layout', 'oikode-newsletter' ), initialOpen: true },
				el( components.SelectControl, {
					label: __( 'Layout', 'oikode-newsletter' ),
					value: a.layout,
					options: [
						{ label: __( 'Standard', 'oikode-newsletter' ), value: 'standard' },
						{ label: __( 'Compact', 'oikode-newsletter' ), value: 'compact' },
					],
					onChange: function ( v ) { props.setAttributes( { layout: v } ); },
				} )
			);

			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					{},
					tabBar( tab[0], tab[1] ),
					'einstellungen' === tab[0] ? einstellungen : design
				),
				el( serverSideRender, { block: 'oikode-newsletter/subscribe', attributes: props.attributes } )
			);
		},
		save: function () { return null; },
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.components,
	window.wp.serverSideRender,
	window.wp.blockEditor,
	window.wp.i18n
);
