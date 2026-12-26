( function ( blocks, element, components, serverSideRender, blockEditor, i18n ) {
	var el = element.createElement;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var __ = i18n.__;

	blocks.registerBlockType( 'oikode-newsletter/subscribe', {
		edit: function ( props ) {
			var a = props.attributes;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					{},
					el(
						components.PanelBody,
						{ title: __( 'Signup form', 'oikode-newsletter' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Title', 'oikode-newsletter' ),
							value: a.title,
							onChange: function ( v ) { props.setAttributes( { title: v } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Layout', 'oikode-newsletter' ),
							value: a.layout,
							options: [
								{ label: __( 'Standard', 'oikode-newsletter' ), value: 'standard' },
								{ label: __( 'Compact', 'oikode-newsletter' ), value: 'compact' },
							],
							onChange: function ( v ) { props.setAttributes( { layout: v } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Fixed group IDs (comma separated, optional)', 'oikode-newsletter' ),
							value: a.group,
							onChange: function ( v ) { props.setAttributes( { group: v } ); },
						} )
					)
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
