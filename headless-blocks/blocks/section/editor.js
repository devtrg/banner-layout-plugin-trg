( function ( wp ) {
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var InnerBlocks = wp.blockEditor.InnerBlocks;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var MediaUpload = wp.blockEditor.MediaUpload;
	var MediaUploadCheck = wp.blockEditor.MediaUploadCheck;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var ColorPalette = wp.components.ColorPalette;
	var Button = wp.components.Button;

	var palette = [
		{ name: 'Black', color: '#111111' },
		{ name: 'White', color: '#ffffff' },
		{ name: 'Light grey', color: '#f2f2f2' },
		{ name: 'Orange', color: '#f5a623' },
		{ name: 'Blue', color: '#1e73be' },
		{ name: 'Green', color: '#2e8b57' }
	];

	registerBlockType( 'headless/section', {
		apiVersion: 2,
		title: 'Section',
		icon: 'align-wide',
		category: 'design',
		description: 'A wrapper with background and width options',
		attributes: {
			layout:     { type: 'string', default: 'full_bg' },
			bgType:     { type: 'string', default: 'none' },
			bgColor:    { type: 'string', default: '#111111' },
			bgImageUrl: { type: 'string', default: '' },
			text:       { type: 'string', default: 'dark' },
			padding:    { type: 'string', default: 'md' }
		},

		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;

			var style = { padding: '24px', border: '1px dashed #999' };
			if ( a.bgType === 'color' ) {
				style.background = a.bgColor;
			}
			if ( a.bgType === 'image' && a.bgImageUrl ) {
				style.background = 'url(' + a.bgImageUrl + ') center/cover';
			}
			if ( a.text === 'light' ) {
				style.color = '#fff';
			}

			var blockProps = useBlockProps( { style: style } );

			var controls = [
				el( SelectControl, {
					key: 'layout',
					label: 'Layout',
					value: a.layout,
					options: [
						{ label: 'Boxed', value: 'contained' },
						{ label: 'Full-width background, boxed content', value: 'full_bg' },
						{ label: 'Full width (edge to edge)', value: 'full' }
					],
					onChange: function ( v ) { set( { layout: v } ); }
				} ),
				el( SelectControl, {
					key: 'bgType',
					label: 'Background',
					value: a.bgType,
					options: [
						{ label: 'None', value: 'none' },
						{ label: 'Color', value: 'color' },
						{ label: 'Image', value: 'image' }
					],
					onChange: function ( v ) { set( { bgType: v } ); }
				} )
			];

			if ( a.bgType === 'color' ) {
				controls.push( el( ColorPalette, {
					key: 'bgColor',
					colors: palette,
					value: a.bgColor,
					clearable: false,
					onChange: function ( v ) { set( { bgColor: v || '#111111' } ); }
				} ) );
			}

			if ( a.bgType === 'image' ) {
				controls.push( el( MediaUploadCheck, { key: 'bgImage' },
					el( MediaUpload, {
						allowedTypes: [ 'image' ],
						onSelect: function ( m ) { set( { bgImageUrl: m.url } ); },
						render: function ( o ) {
							return el( Button, { variant: 'secondary', onClick: o.open },
								a.bgImageUrl ? 'Change image' : 'Choose image' );
						}
					} )
				) );
			}

			controls.push(
				el( SelectControl, {
					key: 'text',
					label: 'Text color',
					value: a.text,
					options: [
						{ label: 'Dark text', value: 'dark' },
						{ label: 'Light text', value: 'light' }
					],
					onChange: function ( v ) { set( { text: v } ); }
				} ),
				el( SelectControl, {
					key: 'padding',
					label: 'Spacing',
					value: a.padding,
					options: [
						{ label: 'Small', value: 'sm' },
						{ label: 'Medium', value: 'md' },
						{ label: 'Large', value: 'lg' }
					],
					onChange: function ( v ) { set( { padding: v } ); }
				} )
			);

			return el( Fragment, null,
				el( InspectorControls, null,
					el( PanelBody, { title: 'Section settings', initialOpen: true }, controls )
				),
				el( 'div', blockProps, el( InnerBlocks ) )
			);
		},

		save: function () {
			return el( InnerBlocks.Content );
		}
	} );
} )( window.wp );