( function ( wp ) {
	'use strict';

	const { createElement: h, createRoot, useEffect, useState } = wp.element;
	const {
		Button,
		CheckboxControl,
		Notice,
		SelectControl,
		Spinner,
		TextControl,
		TextareaControl,
		ToggleControl,
		ColorPalette,
	} = wp.components;
	const tabs = {
		pages: 'برگه‌ها',
		pricing: 'قیمت‌ها',
		brand: 'برند',
		policy: 'سیاست بازگشت وجه',
		trend: 'ترند',
	};
	const labels = {
		activate: 'فعال‌سازی',
		publish: 'انتشار',
		deactivate: 'غیرفعال‌سازی',
		rebuild: 'بازسازی از قالب',
	};
	const number = new Intl.NumberFormat( 'fa-IR' );
	const root = document.getElementById( 'appgpt-core' );

	const request = ( path, data ) =>
		wp.apiFetch( {
			path: '/appgpt/v1/' + path,
			method: data ? 'POST' : 'GET',
			data,
			headers: { 'X-WP-Nonce': window.appgptCore.nonce },
		} );

	function confirmAction( message ) {
		// eslint-disable-next-line no-alert -- Use a browser-native confirmation for explicit admin actions.
		return window.confirm( message );
	}

	function displayValue( value ) {
		if ( value === true ) {
			return 'روشن';
		}
		return typeof value === 'number' ? number.format( value ) : value;
	}

	function validAction( row, action ) {
		switch ( action ) {
			case 'activate':
				return row.ready && ! row.active;
			case 'publish':
				return row.publishable && ! row.published;
			case 'deactivate':
				return row.active && row.editable;
			case 'rebuild':
				return row.ready && row.managed;
		}
		return false;
	}

	function pageState( row ) {
		if ( row.active ) {
			return 'فعال';
		}
		if ( row.managed ) {
			return 'غیرفعال';
		}
		return row.ready ? 'آماده‌ی فعال‌سازی' : 'در انتظار قالب یا پیش‌نیاز';
	}

	function Pages( { notify, busy, setBusy } ) {
		const [ rows, setRows ] = useState( null );
		const [ selected, setSelected ] = useState( [] );
		const [ bulk, setBulk ] = useState( '' );
		useEffect( () => {
			let current = true;
			request( 'pages' )
				.then( ( data ) => {
					if ( current ) {
						setRows( data );
					}
				} )
				.catch( ( error ) => {
					if ( current ) {
						setRows( [] );
						notify( error.message, 'error' );
					}
				} );
			return () => {
				current = false;
			};
		}, [ notify ] );

		async function change( items, action ) {
			setBusy( true );
			const errors = [];
			let count = 0;
			for ( const row of items ) {
				try {
					const path = 'pages/' + row.key;
					let result = await request( path, { action } );
					if ( result.confirmation ) {
						if ( ! confirmAction( result.message ) ) {
							continue;
						}
						result = await request( path, {
							action,
							confirm: result.confirmation,
						} );
					}
					setRows( result.pages );
					count++;
				} catch ( error ) {
					errors.push( row.label + ' — ' + error.message );
				}
			}
			if ( errors.length ) {
				notify( errors.join( '\n' ), 'error' );
			} else if ( count ) {
				notify( 'تغییرات ذخیره شد.', 'success' );
			}
			setBusy( false );
		}

		if ( ! rows ) {
			return h( Spinner );
		}
		const targets = rows.filter(
			( row ) =>
				selected.includes( row.key ) &&
				validAction( row, bulk ) &&
				row.managed
		);
		return h(
			'section',
			{ 'aria-label': tabs.pages },
			h(
				'div',
				{ className: 'appgpt-bulk' },
				h( SelectControl, {
					label: 'کارهای گروهی',
					value: bulk,
					options: [
						{ label: 'انتخاب عملیات', value: '' },
						...[ 'activate', 'publish', 'deactivate' ].map(
							( value ) => ( { label: labels[ value ], value } )
						),
					],
					onChange: setBulk,
					disabled: busy,
				} ),
				h(
					Button,
					{
						variant: 'secondary',
						disabled: busy || ! targets.length,
						onClick: () => change( targets, bulk ),
					},
					'اعمال'
				)
			),
			h(
				'div',
				{
					className: 'appgpt-table',
					tabIndex: 0,
					role: 'region',
					'aria-label': tabs.pages,
				},
				h(
					'table',
					null,
					h(
						'thead',
						null,
						h(
							'tr',
							null,
							[
								'انتخاب',
								'نام',
								'نشانی',
								'وضعیت وردپرس',
								'وضعیت افزونه',
								'پیش‌نمایش عنوان افزونه‌ی سئو',
								'آخرین تغییر',
								'عملیات',
							].map( ( label ) =>
								h( 'th', { key: label, scope: 'col' }, label )
							)
						)
					),
					h(
						'tbody',
						null,
						rows.map( ( row ) =>
							h(
								'tr',
								{ key: row.key },
								h(
									'td',
									null,
									h( CheckboxControl, {
										label: 'انتخاب ' + row.label,
										hideLabelFromVision: true,
										checked: selected.includes( row.key ),
										disabled: busy || ! row.managed,
										onChange: ( on ) =>
											setSelected( ( previous ) =>
												on
													? [ ...previous, row.key ]
													: previous.filter(
															( key ) =>
																key !== row.key
														)
											),
									} )
								),
								h( 'th', { scope: 'row' }, row.label ),
								h(
									'td',
									null,
									h( 'bdi', { dir: 'ltr' }, row.path )
								),
								h( 'td', null, row.status ),
								h( 'td', null, pageState( row ) ),
								h( 'td', null, row.title ),
								h(
									'td',
									null,
									row.updated.replace( /[0-9]/g, ( digit ) =>
										number.format( digit )
									) || '—'
								),
								h(
									'td',
									null,
									h(
										'div',
										{ className: 'appgpt-actions' },
										[
											row.active
												? 'deactivate'
												: 'activate',
											'publish',
											'rebuild',
										].map( ( action ) =>
											h(
												Button,
												{
													key: action,
													disabled:
														busy ||
														! validAction(
															row,
															action
														),
													onClick: () =>
														change(
															[ row ],
															action
														),
												},
												labels[ action ]
											)
										),
										row.edit &&
											h(
												Button,
												{ href: row.edit },
												'ویرایش'
											),
										row.view &&
											h(
												Button,
												{ href: row.view },
												'مشاهده'
											)
									)
								)
							)
						)
					)
				)
			)
		);
	}

	function Settings( { group, notify, busy, setBusy, setDirty } ) {
		const [ settings, setSettings ] = useState( null );
		const [ values, setValues ] = useState( {} );

		useEffect( () => {
			let current = true;
			request( 'settings/' + group )
				.then( ( data ) => {
					if ( current ) {
						setSettings( data );
						setValues( data.values );
					}
				} )
				.catch( ( error ) => {
					if ( current ) {
						setSettings( { fields: {} } );
						notify( error.message, 'error' );
					}
				} );
			return () => {
				current = false;
			};
		}, [ group, notify ] );

		async function save( event ) {
			event.preventDefault();
			setBusy( true );
			try {
				const saved = await request( 'settings/' + group, { values } );
				setValues( saved );
				setDirty( false );
				notify( 'تنظیمات ذخیره شد.', 'success' );
			} catch ( error ) {
				notify( error.message, 'error' );
			} finally {
				setBusy( false );
			}
		}

		async function sync() {
			if (
				! confirmAction(
					'تنظیمات هویت سراسری سایت در افزونه‌ی سئو با مقادیر ذخیره‌شده‌ی برند به‌روز شود؟'
				)
			) {
				return;
			}
			setBusy( true );
			try {
				await request( 'seo/identity', {} );
				notify( 'هویت سایت در افزونه‌ی سئو به‌روز شد.', 'success' );
			} catch ( error ) {
				notify( error.message, 'error' );
			} finally {
				setBusy( false );
			}
		}

		if ( ! settings ) {
			return h( Spinner );
		}
		const fields = Object.entries( settings.fields );
		if ( ! fields.length ) {
			return null;
		}
		const previews = {
			pricing: 'صفحه‌ی قیمت‌ها، پرسش‌های قیمت و اسکیمای بسته‌ها',
			brand: 'سربرگ، پابرگ، تماس، دانلود و بخش‌های معرفی',
			policy: 'صفحه‌ی ضمانت بازگشت وجه',
		};
		return h(
			'div',
			{ className: 'appgpt-settings' },
			h(
				'form',
				{ onSubmit: save },
				fields.map( ( [ key, field ] ) => {
					const control =
						{
							textarea: TextareaControl,
							enamad: TextareaControl,
							switch: ToggleControl,
						}[ field.type ] || TextControl;
					const props =
						field.type === 'switch'
							? { checked: values[ key ] }
							: {
									value: values[ key ] ?? '',
									type:
										field.type === 'date' ? 'date' : 'text',
								};
					return h( control, {
						...props,
						key,
						label: field.label,
						disabled: busy,
						onChange: ( value ) => {
							setValues( ( previous ) => ( {
								...previous,
								[ key ]: value,
							} ) );
							setDirty( true );
						},
					} );
				} ),
				h(
					Button,
					{ type: 'submit', variant: 'primary', disabled: busy },
					'ذخیره‌ی تنظیمات'
				),
				group === 'brand' &&
					settings.seo &&
					h(
						Button,
						{
							type: 'button',
							variant: 'secondary',
							disabled: busy,
							onClick: sync,
						},
						'به‌روزرسانی هویت سایت در افزونه‌ی سئو'
					)
			),
			h(
				'aside',
				{ 'aria-label': 'پیش‌نمایش', className: 'appgpt-preview' },
				h( 'h2', null, previews[ group ] ),
				h(
					'dl',
					null,
					fields
						.filter(
							( [ key ] ) =>
								values[ key ] !== '' && values[ key ] !== false
						)
						.map( ( [ key, field ] ) =>
							h(
								'div',
								{ key },
								h( 'dt', null, field.label ),
								h( 'dd', null, displayValue( values[ key ] ) )
							)
						)
				)
			)
		);
	}

	const TREND_PALETTE = [
		{ name: 'انار یلدا', color: '#b3122e' },
		{ name: 'شرابی', color: '#7a0f22' },
		{ name: 'سبز نوروز', color: '#0f766e' },
		{ name: 'سبزه', color: '#15803d' },
		{ name: 'صورتی', color: '#be185d' },
		{ name: 'بنفش', color: '#6d28d9' },
		{ name: 'آبی شب', color: '#1e3a8a' },
		{ name: 'نارنجی', color: '#c2410c' },
		{ name: 'طلایی', color: '#facc15' },
		{ name: 'مشکی', color: '#0a0a0a' },
		{ name: 'سفید', color: '#ffffff' },
	];
	const TREND_PRESETS = [
		{
			label: 'یلدا',
			bg: '#b3122e',
			bg_to: '#7a0f22',
			color: '#ffffff',
			accent: '#ffcf5a',
			art: 'yalda',
		},
		{
			label: 'نوروز',
			bg: '#0f766e',
			bg_to: '#15803d',
			color: '#ffffff',
			accent: '#fde68a',
			art: 'portrait',
		},
		{
			label: 'سپندارمذگان و ولنتاین',
			bg: '#be185d',
			bg_to: '#7a0f22',
			color: '#ffffff',
			accent: '#fecdd3',
			art: 'couple',
		},
		{
			label: 'حراج و جمعه‌ی سیاه',
			bg: '#0a0a0a',
			bg_to: '#262626',
			color: '#ffffff',
			accent: '#facc15',
			art: 'product',
		},
		{
			label: 'پاییز',
			bg: '#c2410c',
			bg_to: '#7c2d12',
			color: '#ffffff',
			accent: '#fde68a',
			art: 'portrait',
		},
	];
	const ART_KINDS = [
		{ value: 'yalda', label: 'سفره و انار (مناسبتی)' },
		{ value: 'portrait', label: 'پرتره' },
		{ value: 'couple', label: 'دو نفره' },
		{ value: 'product', label: 'محصول' },
	];

	function parseCards( text ) {
		return String( text || '' )
			.split( /\r?\n/ )
			.map( ( line ) => line.split( '|' ).map( ( part ) => part.trim() ) )
			.filter( ( parts ) => parts[ 0 ] )
			.map( ( parts ) => ( {
				title: parts[ 0 ] || '',
				prompt: parts[ 1 ] || '',
				image: parts[ 2 ] || '',
				from: parts[ 3 ] || '',
				to: parts[ 4 ] || '',
				kind: parts[ 5 ] || '',
			} ) );
	}

	function serializeCards( cards ) {
		return cards
			.map( ( card ) =>
				[
					card.title,
					card.prompt,
					card.image,
					card.from,
					card.to,
					card.kind,
				]
					.map( ( part ) =>
						String( part || '' )
							.replace( /[|\r\n]+/g, ' ' )
							.trim()
					)
					.join( ' | ' )
			)
			.join( '\n' );
	}

	function pickImage( onPick ) {
		if ( ! wp.media ) {
			return;
		}
		const frame = wp.media( {
			title: 'انتخاب تصویر',
			button: { text: 'استفاده از این تصویر' },
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', () => {
			const file = frame.state().get( 'selection' ).first().toJSON();
			onPick( file.url );
		} );
		frame.open();
	}

	function daysUntil( date ) {
		const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec( date || '' );
		if ( ! match ) {
			return null;
		}
		const target = new Date( +match[ 1 ], +match[ 2 ] - 1, +match[ 3 ] );
		const today = new Date();
		today.setHours( 0, 0, 0, 0 );
		return Math.ceil( ( target - today ) / 86400000 );
	}

	function ColorField( { label, value, onChange, disabled } ) {
		return h(
			'div',
			{ className: 'appgpt-color' },
			h(
				'span',
				{ className: 'appgpt-color-label' },
				label,
				h( 'span', {
					className: 'appgpt-swatch',
					style: { background: value },
				} ),
				h( 'bdi', null, value )
			),
			h( ColorPalette, {
				colors: TREND_PALETTE,
				value,
				disableCustomColors: !! disabled,
				clearable: false,
				onChange: ( color ) => color && onChange( color ),
			} )
		);
	}

	function TrendPreview( { values, cards } ) {
		const days = daysUntil( values.date );
		const background = values.image
			? 'linear-gradient(to left, ' +
				values.bg +
				' 30%, ' +
				values.bg +
				'8c 70%, transparent), url("' +
				values.image +
				'") center / cover, ' +
				values.bg
			: 'linear-gradient(135deg, ' +
				values.bg +
				', ' +
				( values.bg_to || values.bg ) +
				')';
		let counter = null;
		if ( days !== null && days > 0 ) {
			counter = h(
				'p',
				{ className: 'appgpt-trend-count' },
				h(
					'strong',
					{ style: { color: values.accent } },
					number.format( days )
				),
				h( 'span', null, values.date_note )
			);
		} else if ( days === 0 ) {
			counter = h(
				'p',
				{ className: 'appgpt-trend-count' },
				h(
					'strong',
					{ style: { color: values.accent } },
					values.date_today
				)
			);
		}
		return h(
			'div',
			{
				className: 'appgpt-trend-preview',
				style: { background, color: values.color },
				'aria-label': 'پیش‌نمایش باکس ترند',
			},
			! values.enabled &&
				h(
					'span',
					{ className: 'appgpt-trend-off' },
					'خاموش؛ روی سایت نمایش داده نمی‌شود'
				),
			h(
				'div',
				{ className: 'appgpt-trend-head' },
				h(
					'div',
					null,
					values.chip &&
						h(
							'span',
							{ className: 'appgpt-trend-chip' },
							values.chip
						),
					h( 'h3', null, values.title ),
					h( 'p', null, values.text )
				),
				counter
			),
			h(
				'div',
				{ className: 'appgpt-trend-cards' },
				cards.map( ( card, index ) =>
					h(
						'figure',
						{ key: index },
						h( 'div', {
							className: 'appgpt-trend-tile',
							style: {
								background: card.image
									? 'url("' + card.image + '") center / cover'
									: 'linear-gradient(165deg, ' +
										( card.from || '#f2c48d' ) +
										', ' +
										( card.to || values.bg ) +
										')',
							},
						} ),
						h(
							'figcaption',
							null,
							card.title,
							h(
								'span',
								{ style: { color: values.accent } },
								' ←'
							)
						)
					)
				)
			)
		);
	}

	function Trend( { notify, busy, setBusy, setDirty } ) {
		const [ values, setValues ] = useState( null );

		useEffect( () => {
			let current = true;
			request( 'settings/trend' )
				.then( ( data ) => current && setValues( data.values ) )
				.catch(
					( error ) => current && notify( error.message, 'error' )
				);
			return () => {
				current = false;
			};
		}, [ notify ] );

		if ( ! values ) {
			return h( Spinner );
		}
		const cards = parseCards( values.cards );
		const set = ( patch ) => {
			setValues( ( previous ) => ( { ...previous, ...patch } ) );
			setDirty( true );
		};
		const setCards = ( next ) => set( { cards: serializeCards( next ) } );
		const setCard = ( index, patch ) =>
			setCards(
				cards.map( ( card, i ) =>
					i === index ? { ...card, ...patch } : card
				)
			);
		const moveCard = ( index, step ) => {
			const next = cards.slice();
			const [ card ] = next.splice( index, 1 );
			next.splice( index + step, 0, card );
			setCards( next );
		};

		async function save( event ) {
			event.preventDefault();
			setBusy( true );
			try {
				const saved = await request( 'settings/trend', { values } );
				setValues( saved );
				setDirty( false );
				notify(
					'ترند ذخیره شد و روی صفحه‌ی ساخت عکس نشست.',
					'success'
				);
			} catch ( error ) {
				notify( error.message, 'error' );
			} finally {
				setBusy( false );
			}
		}

		const section = ( title, ...children ) =>
			h(
				'fieldset',
				{ className: 'appgpt-trend-group' },
				h( 'legend', null, title ),
				...children
			);
		const text = ( key, label, help, Control = TextControl ) =>
			h( Control, {
				label,
				help,
				value: values[ key ] ?? '',
				disabled: busy,
				onChange: ( value ) => set( { [ key ]: value } ),
			} );

		return h(
			'div',
			{ className: 'appgpt-trend' },
			h(
				'form',
				{ onSubmit: save },
				h(
					'p',
					{ className: 'description' },
					'باکس مناسبتی صفحه‌ی «ساخت عکس با هوش مصنوعی». برای هر ترند تازه (نوروز، ولنتاین، حراج و …) متن، رنگ، تصویر، تاریخ و کارت‌ها را همین‌جا عوض کنید؛ بعد از ذخیره، صفحه بی‌نیاز از بازسازی به‌روز می‌شود.'
				),
				section(
					'وضعیت',
					h( ToggleControl, {
						label: 'نمایش باکس ترند',
						checked: !! values.enabled,
						disabled: busy,
						onChange: ( value ) => set( { enabled: value } ),
					} ),
					h( ToggleControl, {
						label: 'بعد از گذشتن تاریخ، باکس خودکار پنهان شود',
						checked: !! values.hide_after,
						disabled: busy,
						onChange: ( value ) => set( { hide_after: value } ),
					} )
				),
				section(
					'قالب آماده',
					h(
						'div',
						{ className: 'appgpt-trend-presets' },
						TREND_PRESETS.map( ( preset ) =>
							h(
								Button,
								{
									key: preset.label,
									variant: 'secondary',
									disabled: busy,
									onClick: () => {
										const { label, ...colors } = preset;
										set( colors );
									},
								},
								h( 'span', {
									className: 'appgpt-swatch',
									style: {
										background:
											'linear-gradient(135deg,' +
											preset.bg +
											',' +
											preset.bg_to +
											')',
									},
								} ),
								preset.label
							)
						)
					),
					h(
						'p',
						{ className: 'description' },
						'فقط رنگ‌ها و تصویرسازی را عوض می‌کند؛ متن‌ها دست نمی‌خورند.'
					)
				),
				section(
					'متن‌ها',
					text(
						'chip',
						'برچسب بالای صفحه',
						'اولین برچسب قرمز کنار تیتر اصلی صفحه.'
					),
					text(
						'title',
						'تیتر باکس (H2)',
						'این تیتر برای گوگل مهم است؛ کلمه‌ی کلیدی ترند را در آن نگه دارید.'
					),
					text( 'text', 'متن باکس', '', TextareaControl )
				),
				section(
					'تاریخ',
					h( TextControl, {
						label: 'تاریخ مناسبت',
						type: 'date',
						value: values.date || '',
						disabled: busy,
						onChange: ( value ) => set( { date: value } ),
					} ),
					text(
						'date_note',
						'متن کنار شمارش معکوس',
						'مثلاً: روز تا شب یلدا، ۳۰ آذر'
					),
					text(
						'date_today',
						'متن روز مناسبت',
						'روز خود مناسبت به جای عدد نمایش داده می‌شود.'
					)
				),
				section(
					'رنگ‌ها',
					h( ColorField, {
						label: 'رنگ زمینه',
						value: values.bg,
						disabled: busy,
						onChange: ( color ) => set( { bg: color } ),
					} ),
					h( ColorField, {
						label: 'رنگ دوم زمینه (گرادیان)',
						value: values.bg_to,
						disabled: busy,
						onChange: ( color ) => set( { bg_to: color } ),
					} ),
					h( ColorField, {
						label: 'رنگ متن',
						value: values.color,
						disabled: busy,
						onChange: ( color ) => set( { color } ),
					} ),
					h( ColorField, {
						label: 'رنگ تأکید (شمارنده و پیکان‌ها)',
						value: values.accent,
						disabled: busy,
						onChange: ( color ) => set( { accent: color } ),
					} )
				),
				section(
					'تصویر',
					h(
						'div',
						{ className: 'appgpt-trend-media' },
						values.image &&
							h( 'img', { src: values.image, alt: '' } ),
						h(
							Button,
							{
								variant: 'secondary',
								disabled: busy,
								onClick: () =>
									pickImage( ( url ) =>
										set( { image: url } )
									),
							},
							values.image
								? 'عوض کردن تصویر زمینه'
								: 'انتخاب تصویر زمینه'
						),
						values.image &&
							h(
								Button,
								{
									variant: 'tertiary',
									isDestructive: true,
									disabled: busy,
									onClick: () => set( { image: '' } ),
								},
								'حذف تصویر'
							)
					),
					h( SelectControl, {
						label: 'تصویرسازی کارت‌های بدون عکس',
						value: values.art,
						options: ART_KINDS,
						disabled: busy,
						onChange: ( value ) => set( { art: value } ),
					} )
				),
				section(
					'کارت‌ها (حداکثر ۸)',
					cards.map( ( card, index ) =>
						h(
							'div',
							{ className: 'appgpt-trend-card', key: index },
							h( 'div', {
								className: 'appgpt-trend-thumb',
								style: {
									background: card.image
										? 'url("' +
											card.image +
											'") center / cover'
										: 'linear-gradient(165deg, ' +
											( card.from || '#f2c48d' ) +
											', ' +
											( card.to || values.bg ) +
											')',
								},
							} ),
							h(
								'div',
								{ className: 'appgpt-trend-card-fields' },
								h( TextControl, {
									label: 'عنوان کارت',
									value: card.title,
									disabled: busy,
									onChange: ( value ) =>
										setCard( index, { title: value } ),
								} ),
								h( TextareaControl, {
									label: 'پرامپت (با کلیک، همین در اپ ساخته می‌شود)',
									rows: 2,
									value: card.prompt,
									disabled: busy,
									onChange: ( value ) =>
										setCard( index, { prompt: value } ),
								} ),
								h(
									'div',
									{ className: 'appgpt-actions' },
									h(
										Button,
										{
											variant: 'secondary',
											size: 'small',
											disabled: busy,
											onClick: () =>
												pickImage( ( url ) =>
													setCard( index, {
														image: url,
													} )
												),
										},
										card.image ? 'عوض کردن عکس' : 'عکس کارت'
									),
									card.image &&
										h(
											Button,
											{
												variant: 'tertiary',
												size: 'small',
												disabled: busy,
												onClick: () =>
													setCard( index, {
														image: '',
													} ),
											},
											'برگشت به تصویرسازی'
										),
									h(
										Button,
										{
											variant: 'tertiary',
											size: 'small',
											disabled: busy || index === 0,
											onClick: () =>
												moveCard( index, -1 ),
										},
										'بالا'
									),
									h(
										Button,
										{
											variant: 'tertiary',
											size: 'small',
											disabled:
												busy ||
												index === cards.length - 1,
											onClick: () => moveCard( index, 1 ),
										},
										'پایین'
									),
									h(
										Button,
										{
											variant: 'tertiary',
											size: 'small',
											isDestructive: true,
											disabled: busy,
											onClick: () =>
												setCards(
													cards.filter(
														( _, i ) => i !== index
													)
												),
										},
										'حذف'
									)
								)
							)
						)
					),
					cards.length < 8 &&
						h(
							Button,
							{
								variant: 'secondary',
								disabled: busy,
								onClick: () =>
									setCards( [
										...cards,
										{
											title: 'کارت تازه',
											prompt: '',
											image: '',
											from: '',
											to: '',
											kind: '',
										},
									] ),
							},
							'+ کارت تازه'
						)
				),
				h(
					Button,
					{ type: 'submit', variant: 'primary', disabled: busy },
					'ذخیره‌ی ترند'
				)
			),
			h(
				'aside',
				{ className: 'appgpt-trend-side' },
				h( 'h2', null, 'پیش‌نمایش زنده' ),
				h( TrendPreview, { values, cards } )
			)
		);
	}

	function App() {
		const [ tab, setTab ] = useState( 'pages' );
		const [ notice, setNotice ] = useState( null );
		const [ dirty, setDirty ] = useState( false );
		const [ busy, setBusy ] = useState( false );
		const notify = wp.element.useCallback(
			( message, status ) => setNotice( { message, status } ),
			[]
		);

		useEffect( () => {
			if ( ! dirty ) {
				return undefined;
			}
			const guard = ( event ) => {
				event.preventDefault();
				event.returnValue = '';
			};
			window.addEventListener( 'beforeunload', guard );
			return () => window.removeEventListener( 'beforeunload', guard );
		}, [ dirty ] );

		function switchTab( target ) {
			if (
				tab === target ||
				( dirty &&
					! confirmAction( 'تغییرات ذخیره‌نشده کنار گذاشته شود؟' ) )
			) {
				return;
			}
			setTab( target );
			setNotice( null );
			setDirty( false );
		}

		return h(
			wp.element.Fragment,
			null,
			h( 'h1', null, 'اپ جی‌پی‌تی' ),
			h(
				'nav',
				{
					className: 'appgpt-tabs',
					'aria-label': 'مدیریت اپ جی‌پی‌تی',
				},
				Object.entries( tabs ).map( ( [ key, label ] ) =>
					h(
						Button,
						{
							key,
							variant: key === tab ? 'primary' : 'secondary',
							'aria-current': key === tab ? 'page' : undefined,
							disabled: busy,
							onClick: () => switchTab( key ),
						},
						label
					)
				)
			),
			notice &&
				h(
					Notice,
					{
						status: notice.status,
						onRemove: () => setNotice( null ),
					},
					h( 'div', { className: 'appgpt-message' }, notice.message )
				),
			tab === 'pages' && h( Pages, { notify, busy, setBusy } ),
			tab === 'trend' && h( Trend, { notify, busy, setBusy, setDirty } ),
			tab !== 'pages' &&
				tab !== 'trend' &&
				h( Settings, {
					key: tab,
					group: tab,
					notify,
					busy,
					setBusy,
					setDirty,
				} )
		);
	}

	if ( root ) {
		createRoot( root ).render( h( App ) );
	}
} )( window.wp );
