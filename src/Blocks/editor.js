( function ( wp, blocks ) {
	'use strict';

	const { createElement: h } = wp.element;
	const {
		InspectorControls,
		InnerBlocks,
		MediaUpload,
		MediaUploadCheck,
		useBlockProps,
	} = wp.blockEditor;
	const {
		Button,
		PanelBody,
		SelectControl,
		TextControl,
		TextareaControl,
		ToggleControl,
	} = wp.components;
	const ServerSideRender = wp.serverSideRender.default || wp.serverSideRender;
	const containers = new Set( [ 'appgpt/page-hero', 'appgpt/section' ] );

	function defaultValue( field ) {
		if ( field.enum ) {
			return field.enum[ 0 ];
		}
		return {
			boolean: false,
			integer: 0,
			array: [],
			object: {},
			string: '',
		}[ field.type ];
	}

	function ImagePicker( { values, update } ) {
		return h(
			MediaUploadCheck,
			null,
			h( MediaUpload, {
				allowedTypes: [ 'image' ],
				value: values?.attachmentId,
				onSelect: ( image ) =>
					update( {
						attachmentId: image.id,
						src: image.url,
						alt: image.alt || '',
						width: image.width,
						height: image.height,
					} ),
				render: ( { open } ) =>
					h(
						Button,
						{ variant: 'secondary', onClick: open },
						'انتخاب تصویر از کتابخانه'
					),
			} )
		);
	}

	function Field( { field, value, onChange, fallback } ) {
		const label = field.description || fallback;
		if ( field.type === 'object' ) {
			return h(
				'div',
				null,
				field.properties.attachmentId &&
					h( ImagePicker, {
						values: value,
						update: ( image ) => onChange( { ...value, ...image } ),
					} ),
				Object.entries( field.properties ).map( ( [ key, property ] ) =>
					h( Field, {
						key,
						field: property,
						value: value?.[ key ],
						onChange: ( item ) =>
							onChange( { ...value, [ key ]: item } ),
						fallback: key,
					} )
				)
			);
		}
		if ( field.type === 'array' ) {
			const items = Array.isArray( value ) ? value : [];
			const format = new Intl.NumberFormat( 'fa-IR' );
			function move( index ) {
				const updated = [ ...items ];
				[ updated[ index - 1 ], updated[ index ] ] = [
					updated[ index ],
					updated[ index - 1 ],
				];
				onChange( updated );
			}
			return h(
				'fieldset',
				{ className: 'ag-editor-list' },
				h( 'legend', null, label ),
				items.map( ( item, index ) =>
					h(
						'fieldset',
						{ key: index },
						h(
							'legend',
							null,
							'ردیف ' + format.format( index + 1 )
						),
						h( Field, {
							field: field.items,
							value: item,
							fallback: label,
							onChange: ( next ) =>
								onChange(
									items.map( ( previous, i ) =>
										i === index ? next : previous
									)
								),
						} ),
						h(
							Button,
							{
								variant: 'tertiary',
								disabled: index === 0,
								onClick: () => move( index ),
							},
							'بردن به بالا'
						),
						h(
							Button,
							{
								variant: 'tertiary',
								isDestructive: true,
								onClick: () =>
									onChange(
										items.filter( ( _, i ) => i !== index )
									),
							},
							'حذف'
						)
					)
				),
				h(
					Button,
					{
						variant: 'secondary',
						onClick: () =>
							onChange( [
								...items,
								defaultValue( field.items ),
							] ),
					},
					'افزودن'
				)
			);
		}
		if ( field.enum ) {
			return h( SelectControl, {
				label,
				value: value ?? field.default ?? field.enum[ 0 ],
				options: field.enum.map( ( option, i ) => ( {
					label: field.enumLabels?.[ i ] ?? option,
					value: option,
				} ) ),
				onChange,
			} );
		}
		if ( field.type === 'boolean' ) {
			return h( ToggleControl, {
				label,
				checked: ( value ?? field.default ) === true,
				onChange,
			} );
		}
		if ( field.type === 'integer' ) {
			return h( TextControl, {
				label,
				type: 'number',
				value: value ?? field.default ?? '',
				onChange: ( number ) => onChange( Number( number ) ),
			} );
		}
		const Control =
			field.format === 'multiline' ? TextareaControl : TextControl;
		return h( Control, { label, value: value ?? '', onChange } );
	}

	for ( const block of blocks ) {
		const attributes = Array.isArray( block.attributes )
			? {}
			: block.attributes;
		const nested = containers.has( block.name );
		wp.blocks.registerBlockType( block.name, {
			...block,
			attributes,
			icon: nested ? 'layout' : 'screenoptions',
			edit: function Edit( { attributes: values, setAttributes } ) {
				const props = useBlockProps( {
					dir: 'rtl',
					className: 'ag-editor-block',
				} );
				const fields = Object.entries( attributes );
				const preview =
					block.name === 'appgpt/section'
						? h(
								'div',
								{ className: 'ag-editor-section' },
								values.enabled === false
									? 'بخش غیرفعال است'
									: block.title
							)
						: h( ServerSideRender, {
								block: block.name,
								attributes: values,
								EmptyResponsePlaceholder: () =>
									h( 'p', null, block.title ),
							} );
				return h(
					'div',
					props,
					fields.length > 0 &&
						h(
							InspectorControls,
							null,
							h(
								PanelBody,
								{ title: block.title, initialOpen: true },
								attributes.attachmentId &&
									h( ImagePicker, {
										values,
										update: setAttributes,
									} ),
								fields.map( ( [ key, field ] ) =>
									h( Field, {
										key,
										field,
										value: values[ key ],
										onChange: ( value ) =>
											setAttributes( { [ key ]: value } ),
										fallback: key,
									} )
								)
							)
						),
					preview,
					nested && h( InnerBlocks )
				);
			},
			save: nested ? () => h( InnerBlocks.Content ) : () => null,
		} );
	}
} )( window.wp, window.appgptBlocks );
