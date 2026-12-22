( function ( wp ) {
	'use strict';

	const {
		createElement: h,
		createRoot,
		useCallback,
		useEffect,
		useState,
	} = wp.element;
	const {
		Button,
		DropdownMenu,
		MenuGroup,
		MenuItem,
		Modal,
		Notice,
		SelectControl,
		Spinner,
		TextControl,
		TextareaControl,
		ToggleControl,
	} = wp.components;
	// Prices are managed in the app and its pricing page, not here.
	const tabs = {
		pages: 'برگه‌ها',
		brand: 'برند و تماس',
		policy: 'ضمانت بازگشت وجه',
		trend: 'باکس ترند',
	};
	// Pages missing from these groups are listed under «سایر».
	const pageGroups = [
		[
			'برگه‌های اصلی',
			[
				'home',
				'new-home',
				'tools',
				'models',
				'pricing',
				'download',
				'iranian-ai',
			],
		],
		[
			'ساخت با هوش مصنوعی',
			[
				'ai-image',
				'ai-logo',
				'photo-to-anime',
				'photo-enhancer',
				'animate-photo',
				'ai-video',
				'ai-animation',
				'ai-music',
				'birthday-song',
				'yalda',
			],
		],
		[
			'اعتماد و قوانین',
			[ 'about', 'contact', 'terms', 'privacy', 'money-back' ],
		],
		[ 'بلاگ و اخبار', [ 'blog', 'news' ] ],
	];
	// Brand fields shown as labelled cards instead of one long form.
	const brandSections = [
		[
			'هویت برند',
			[
				'logo_light',
				'logo_dark',
				'tagline',
				'legal_name',
				'national_id',
				'founding_date',
				'enamad',
			],
		],
		[
			'تماس و پشتیبانی',
			[
				'support_in_app',
				'support_email',
				'support_phone',
				'support_hours',
				'response_time',
				'address',
				'map_url',
				'telegram',
				'bale',
				'eitaa',
				'social_profiles',
			],
		],
		[
			'دانلود اپ',
			[
				'bazaar_url',
				'myket_url',
				'apk_url',
				'apk_version',
				'apk_size',
				'apk_date',
				'bazaar_rating',
				'bazaar_rating_count',
			],
		],
		[
			'محتوای صفحه‌ها',
			[
				'free_chat',
				'story',
				'team',
				'template_count',
				'home_examples',
				'screenshot_url',
				'teaser_url',
				'teaser_poster',
				'teaser_date',
				'news_category',
			],
		],
		[
			'حریم خصوصی',
			[
				'analytics',
				'data_retention',
				'privacy_security',
				'privacy_contact',
			],
		],
	];
	// What visitors see while a setting is still empty.
	const storeHint = 'تا پر نشود، دکمه‌اش در سایت «به‌زودی» می‌ماند.';
	const privacyHint =
		'تا پر نشود، بخش مربوط به آن در صفحه‌ی حریم خصوصی پنهان است.';
	const emptyHints = {
		bazaar_url: storeHint,
		myket_url: storeHint,
		apk_url: storeHint,
		analytics: privacyHint,
		data_retention: privacyHint,
		privacy_security: privacyHint,
		privacy_contact: privacyHint,
		refund_window: 'هنوز پر نشده است.',
		payout_time: 'هنوز پر نشده است.',
	};
	const ltrTypes = [
		'url',
		'path',
		'email',
		'enamad',
		'date',
		'optional-number',
	];
	const labels = {
		activate: 'فعال‌سازی',
		publish: 'انتشار',
		deactivate: 'غیرفعال‌سازی',
		rebuild: 'بازسازی از قالب',
	};
	const states = {
		live: 'منتشرشده',
		draft: 'فعال، پیش‌نویس',
		ready: 'آماده‌ی فعال‌سازی',
		off: 'غیرفعال',
		waiting: 'در انتظار قالب',
	};
	const icons = {
		search: 'M11 4a7 7 0 1 0 0 14a7 7 0 0 0 0-14M20 20l-4-4',
		view: 'M2 12s4-7 10-7s10 7 10 7s-4 7-10 7s-10-7-10-7M12 9a3 3 0 1 0 0 6a3 3 0 0 0 0-6',
		edit: 'M4 20h4L19 9l-4-4L4 16zM13 7l4 4',
		more: 'M5 12h.01M12 12h.01M19 12h.01',
		up: 'M6 14l6-6 6 6',
		down: 'M6 10l6 6 6-6',
		close: 'M6 6l12 12M18 6L6 18',
	};
	const number = new Intl.NumberFormat( 'fa-IR' );
	const root = document.getElementById( 'appgpt-core' );
	const current = root?.dataset.tab in tabs ? root.dataset.tab : 'pages';

	const request = ( path, data ) =>
		wp.apiFetch( {
			path: '/appgpt/v1/' + path,
			method: data ? 'POST' : 'GET',
			data,
			headers: { 'X-WP-Nonce': window.appgptCore.nonce },
		} );

	function icon( name ) {
		return h(
			'svg',
			{
				viewBox: '0 0 24 24',
				width: 20,
				height: 20,
				className: 'appgpt-icon is-' + name,
				'aria-hidden': true,
			},
			h( 'path', { d: icons[ name ] } )
		);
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
			return row.published ? 'live' : 'draft';
		}
		if ( row.managed ) {
			return 'off';
		}
		return row.ready ? 'ready' : 'waiting';
	}

	function grouped( items, groups, keyOf ) {
		const used = new Set( groups.flatMap( ( [ , keys ] ) => keys ) );
		return [
			...groups.map( ( [ title, keys ] ) => [
				title,
				keys
					.map( ( key ) =>
						items.find( ( item ) => keyOf( item ) === key )
					)
					.filter( Boolean ),
			] ),
			[ 'سایر', items.filter( ( item ) => ! used.has( keyOf( item ) ) ) ],
		].filter( ( [ , list ] ) => list.length );
	}

	function PageRow( { row, busy, selected, onSelect, change } ) {
		const state = pageState( row );
		const main = [ 'publish', 'activate' ].filter( ( action ) =>
			validAction( row, action )
		);
		const more = [ 'rebuild', 'deactivate' ].filter( ( action ) =>
			validAction( row, action )
		);
		return h(
			'tr',
			{ className: selected ? 'is-selected' : undefined },
			h(
				'td',
				{ className: 'appgpt-cell-check' },
				h( 'input', {
					type: 'checkbox',
					'aria-label': 'انتخاب ' + row.label,
					checked: selected,
					disabled: busy || ! row.managed,
					onChange: ( event ) => onSelect( event.target.checked ),
				} )
			),
			h(
				'th',
				{ scope: 'row', className: 'appgpt-cell-page' },
				h( 'strong', null, row.label ),
				' ',
				h( 'bdi', { dir: 'ltr' }, row.path ),
				h( 'span', null, row.title || '—' )
			),
			h(
				'td',
				{ className: 'appgpt-cell-state' },
				h(
					'span',
					{ className: 'appgpt-state is-' + state },
					states[ state ]
				),
				// WordPress can still show a page the plugin does not manage.
				state !== 'live' &&
					row.existing &&
					h( 'small', null, 'وردپرس: ' + row.status )
			),
			h(
				'td',
				{ className: 'appgpt-cell-date' },
				row.updated.replace( /[0-9]/g, ( digit ) =>
					number.format( digit )
				) || '—'
			),
			h(
				'td',
				{ className: 'appgpt-cell-actions' },
				h(
					'div',
					null,
					main.map( ( action ) =>
						h(
							Button,
							{
								key: action,
								variant: 'secondary',
								disabled: busy,
								onClick: () => change( [ row ], action ),
							},
							labels[ action ]
						)
					),
					row.view &&
						h( Button, {
							href: row.view,
							target: '_blank',
							icon: icon( 'view' ),
							label: 'مشاهده‌ی ' + row.label,
						} ),
					row.edit &&
						h( Button, {
							href: row.edit,
							icon: icon( 'edit' ),
							label: 'ویرایش ' + row.label,
						} ),
					more.length > 0 &&
						h(
							DropdownMenu,
							{
								icon: icon( 'more' ),
								label: 'کارهای بیشتر برای ' + row.label,
								toggleProps: { disabled: busy },
								popoverProps: {
									className: 'appgpt-popover',
									placement: 'bottom-end',
								},
							},
							( { onClose } ) =>
								h(
									MenuGroup,
									null,
									more.map( ( action ) =>
										h(
											MenuItem,
											{
												key: action,
												isDestructive:
													action === 'deactivate',
												onClick: () => {
													onClose();
													change( [ row ], action );
												},
											},
											labels[ action ]
										)
									)
								)
						)
				)
			)
		);
	}

	function Pages( { notify, confirm, busy, setBusy } ) {
		const [ rows, setRows ] = useState( null );
		const [ selected, setSelected ] = useState( [] );
		const [ filter, setFilter ] = useState( 'all' );
		const [ search, setSearch ] = useState( '' );
		useEffect( () => {
			let active = true;
			request( 'pages' )
				.then( ( data ) => {
					if ( active ) {
						setRows( data );
					}
				} )
				.catch( ( error ) => {
					if ( active ) {
						setRows( [] );
						notify( error.message, 'error' );
					}
				} );
			return () => {
				active = false;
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
						const agreed = await confirm( {
							title: labels[ action ] + ' «' + row.label + '»',
							message: result.message,
							button: labels[ action ],
							destructive: action === 'deactivate',
						} );
						if ( ! agreed ) {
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
			setSelected( [] );
			setBusy( false );
		}

		if ( ! rows ) {
			return h( Spinner );
		}
		const count = ( state ) =>
			rows.filter( ( row ) => pageState( row ) === state ).length;
		const filters = [
			[ 'all', 'همه', rows.length ],
			...Object.entries( states )
				.map( ( [ state, label ] ) => [ state, label, count( state ) ] )
				.filter( ( [ state, , total ] ) => total || state === filter ),
		];
		const term = search.trim().toLowerCase();
		const groups = grouped(
			rows.filter(
				( row ) =>
					( filter === 'all' || pageState( row ) === filter ) &&
					[ row.label, row.path, row.title ]
						.join( ' ' )
						.toLowerCase()
						.includes( term )
			),
			pageGroups,
			( row ) => row.key
		);
		const targets = ( action ) =>
			rows.filter(
				( row ) =>
					selected.includes( row.key ) && validAction( row, action )
			);
		return h(
			'section',
			{ 'aria-label': tabs.pages },
			h(
				'div',
				{ className: 'appgpt-toolbar' },
				h(
					'div',
					{
						className: 'appgpt-segments',
						role: 'group',
						'aria-label': 'فیلتر وضعیت',
					},
					filters.map( ( [ state, label, total ] ) =>
						h(
							'button',
							{
								key: state,
								type: 'button',
								'aria-pressed': state === filter,
								onClick: () => setFilter( state ),
							},
							label + ' ' + number.format( total )
						)
					)
				),
				h(
					'label',
					{ className: 'appgpt-search' },
					icon( 'search' ),
					h( 'input', {
						type: 'search',
						'aria-label': 'جستجوی برگه',
						placeholder: 'جستجوی نام یا نشانی برگه',
						value: search,
						onChange: ( event ) => setSearch( event.target.value ),
					} )
				)
			),
			! groups.length &&
				h(
					'p',
					{ className: 'appgpt-empty' },
					'برگه‌ای با این مشخصات پیدا نشد.'
				),
			groups.map( ( [ title, list ] ) =>
				h(
					'section',
					{ key: title, className: 'appgpt-group' },
					h( 'h2', null, title ),
					h(
						'table',
						{ className: 'appgpt-table appgpt-pages' },
						h(
							'thead',
							null,
							h(
								'tr',
								null,
								h(
									'th',
									{
										scope: 'col',
										className: 'appgpt-cell-check',
									},
									h(
										'span',
										{ className: 'screen-reader-text' },
										'انتخاب'
									)
								),
								h( 'th', { scope: 'col' }, 'برگه' ),
								h(
									'th',
									{
										scope: 'col',
										className: 'appgpt-cell-state',
									},
									'وضعیت'
								),
								h(
									'th',
									{
										scope: 'col',
										className: 'appgpt-cell-date',
									},
									'آخرین تغییر'
								),
								h(
									'th',
									{
										scope: 'col',
										className: 'appgpt-cell-actions',
									},
									h(
										'span',
										{ className: 'screen-reader-text' },
										'کارها'
									)
								)
							)
						),
						h(
							'tbody',
							null,
							list.map( ( row ) =>
								h( PageRow, {
									key: row.key,
									row,
									busy,
									change,
									selected: selected.includes( row.key ),
									onSelect: ( on ) =>
										setSelected( ( previous ) =>
											on
												? [ ...previous, row.key ]
												: previous.filter(
														( key ) =>
															key !== row.key
													)
										),
								} )
							)
						)
					)
				)
			),
			selected.length > 0 &&
				h(
					'div',
					{
						className: 'appgpt-bulk',
						role: 'region',
						'aria-label': 'کار گروهی',
					},
					h(
						'strong',
						null,
						number.format( selected.length ) + ' برگه انتخاب شده'
					),
					[ 'activate', 'publish', 'deactivate' ].map( ( action ) => {
						const items = targets( action );
						return h(
							Button,
							{
								key: action,
								variant: 'secondary',
								disabled: busy || ! items.length,
								onClick: () => change( items, action ),
							},
							labels[ action ] +
								( items.length
									? ' (' + number.format( items.length ) + ')'
									: '' )
						);
					} ),
					h( Button, {
						icon: icon( 'close' ),
						label: 'لغو انتخاب',
						disabled: busy,
						onClick: () => setSelected( [] ),
					} )
				)
		);
	}

	function SaveBar( { dirty, busy, children } ) {
		return h(
			'div',
			{ className: 'appgpt-savebar' },
			h(
				Button,
				{
					type: 'submit',
					variant: 'primary',
					disabled: busy || ! dirty,
				},
				'ذخیره‌ی تغییرات'
			),
			h(
				'span',
				{ role: 'status' },
				dirty ? 'تغییر ذخیره‌نشده دارید.' : 'همه‌چیز ذخیره است.'
			),
			children
		);
	}

	function Field( { name, field, value, busy, onChange } ) {
		const props = {
			label: field.label,
			disabled: busy,
			onChange,
			__nextHasNoMarginBottom: true,
		};
		if ( field.type === 'switch' ) {
			return h(
				'div',
				{ className: 'appgpt-field is-wide' },
				h( ToggleControl, { ...props, checked: !! value } )
			);
		}
		const empty = String( value ?? '' ).trim() === '';
		const area = [ 'textarea', 'enamad' ].includes( field.type );
		const hint = empty && emptyHints[ name ];
		return h(
			'div',
			{
				className:
					'appgpt-field' +
					( area ? ' is-wide' : '' ) +
					( hint ? ' has-hint' : '' ),
			},
			h( area ? TextareaControl : TextControl, {
				...props,
				value: value ?? '',
				help: hint || undefined,
				dir: ltrTypes.includes( field.type ) ? 'ltr' : undefined,
				...( area
					? {}
					: {
							type: field.type === 'date' ? 'date' : 'text',
							__next40pxDefaultSize: true,
						} ),
			} )
		);
	}

	function PolicyPreview( { fields, values } ) {
		const texts = fields.filter( ( [ , field ] ) => field.type !== 'text' );
		const facts = fields.filter( ( [ , field ] ) => field.type === 'text' );
		return h(
			'aside',
			{ className: 'appgpt-side', 'aria-label': 'پیش‌نمایش متن‌ها' },
			h(
				'div',
				{ className: 'appgpt-side-head' },
				h( 'h2', null, 'پیش‌نمایش متن‌ها' ),
				h( 'bdi', { dir: 'ltr' }, '/money-back' )
			),
			h(
				'div',
				{ className: 'appgpt-card appgpt-policy' },
				texts
					.filter( ( [ key ] ) => values[ key ] )
					.map( ( [ key, field ] ) =>
						h(
							'div',
							{ key },
							h( 'h3', null, field.label ),
							h( 'p', null, values[ key ] )
						)
					),
				h(
					'dl',
					null,
					facts.map( ( [ key, field ] ) =>
						h(
							'div',
							{ key },
							h( 'dt', null, field.label ),
							h( 'dd', null, values[ key ] || '—' )
						)
					)
				)
			)
		);
	}

	function Settings( {
		group,
		notify,
		confirm,
		busy,
		setBusy,
		dirty,
		setDirty,
	} ) {
		const [ settings, setSettings ] = useState( null );
		const [ values, setValues ] = useState( {} );
		const [ open, setOpen ] = useState( 0 );

		useEffect( () => {
			let active = true;
			request( 'settings/' + group )
				.then( ( data ) => {
					if ( active ) {
						setSettings( data );
						setValues( data.values );
					}
				} )
				.catch( ( error ) => {
					if ( active ) {
						setSettings( { fields: {} } );
						notify( error.message, 'error' );
					}
				} );
			return () => {
				active = false;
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
			const agreed = await confirm( {
				title: 'به‌روزرسانی هویت سایت',
				message:
					'تنظیمات هویت سراسری سایت در افزونه‌ی سئو با مقادیر ذخیره‌شده‌ی برند به‌روز شود؟',
				button: 'به‌روزرسانی',
			} );
			if ( ! agreed ) {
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
		const groups =
			group === 'brand'
				? grouped( fields, brandSections, ( [ key ] ) => key )
				: [
						[
							'متن‌های ضمانت بازگشت وجه',
							// Short answers first, long texts after them.
							[
								...fields.filter(
									( [ , field ] ) => field.type === 'text'
								),
								...fields.filter(
									( [ , field ] ) => field.type !== 'text'
								),
							],
						],
					];
		const progress = ( list ) => {
			const inputs = list.filter(
				( [ , field ] ) => field.type !== 'switch'
			);
			const filled = inputs.filter(
				( [ key ] ) => String( values[ key ] ?? '' ).trim() !== ''
			);
			return (
				number.format( filled.length ) +
				' از ' +
				number.format( inputs.length )
			);
		};
		const [ title, list ] = groups[ open ];
		return h(
			'form',
			{ onSubmit: save },
			h(
				'div',
				{ className: 'appgpt-layout is-' + group },
				group === 'brand' &&
					h(
						'nav',
						{
							className: 'appgpt-segments is-column',
							'aria-label': 'گروه تنظیمات',
						},
						groups.map( ( [ name, items ], index ) =>
							h(
								'button',
								{
									key: name,
									type: 'button',
									'aria-pressed': index === open,
									onClick: () => setOpen( index ),
								},
								name,
								h( 'small', null, progress( items ) )
							)
						)
					),
				h(
					'section',
					{ className: 'appgpt-card' },
					h( 'h2', null, title ),
					h(
						'p',
						{ className: 'appgpt-note' },
						group === 'brand'
							? progress( list ) + ' مورد پر شده است.'
							: 'هر تغییر را همان لحظه در پیش‌نمایش می‌بینید.'
					),
					h(
						'div',
						{ className: 'appgpt-fields' },
						list.map( ( [ key, field ] ) =>
							h( Field, {
								key,
								name: key,
								field,
								busy,
								value: values[ key ],
								onChange: ( value ) => {
									setValues( ( previous ) => ( {
										...previous,
										[ key ]: value,
									} ) );
									setDirty( true );
								},
							} )
						)
					)
				),
				group === 'policy' && h( PolicyPreview, { fields, values } )
			),
			h(
				SaveBar,
				{ dirty, busy },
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
			)
		);
	}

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

	function tileBackground( card, fallback ) {
		return card.image
			? 'url("' + card.image + '") center / cover'
			: 'linear-gradient(165deg, ' +
					( card.from || '#f2c48d' ) +
					', ' +
					( card.to || fallback ) +
					')';
	}

	function ColorField( { label, value, onChange, disabled } ) {
		return h(
			'label',
			{ className: 'appgpt-color' },
			label,
			h( 'input', {
				type: 'color',
				value,
				disabled,
				onChange: ( event ) => onChange( event.target.value ),
			} ),
			h( 'bdi', { dir: 'ltr' }, value )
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
					h( 'strong', null, values.title ),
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
								background: tileBackground( card, values.bg ),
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

	function Trend( { notify, busy, setBusy, dirty, setDirty } ) {
		const [ values, setValues ] = useState( null );
		// Kept apart from the stored text, so a half-typed card is not trimmed or dropped.
		const [ cards, updateCards ] = useState( [] );

		useEffect( () => {
			let active = true;
			request( 'settings/trend' )
				.then( ( data ) => {
					if ( active ) {
						setValues( data.values );
						updateCards( parseCards( data.values.cards ) );
					}
				} )
				.catch(
					( error ) => active && notify( error.message, 'error' )
				);
			return () => {
				active = false;
			};
		}, [ notify ] );

		if ( ! values ) {
			return h( Spinner );
		}
		const set = ( patch ) => {
			setValues( ( previous ) => ( { ...previous, ...patch } ) );
			setDirty( true );
		};
		const setCards = ( next ) => {
			updateCards( next );
			setDirty( true );
		};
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
				const saved = await request( 'settings/trend', {
					values: { ...values, cards: serializeCards( cards ) },
				} );
				setValues( saved );
				updateCards( parseCards( saved.cards ) );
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

		const text = ( key, label, help, area ) =>
			h(
				'div',
				{ className: 'appgpt-field' + ( area ? ' is-wide' : '' ) },
				h( area === 'text' ? TextareaControl : TextControl, {
					label,
					help,
					value: values[ key ] ?? '',
					disabled: busy,
					onChange: ( value ) => set( { [ key ]: value } ),
					__nextHasNoMarginBottom: true,
					...( area === 'text'
						? {}
						: { __next40pxDefaultSize: true } ),
				} )
			);
		const color = ( key, label ) =>
			h( ColorField, {
				label,
				value: values[ key ],
				disabled: busy,
				onChange: ( value ) => set( { [ key ]: value } ),
			} );
		const days = daysUntil( values.date );
		const past = days !== null && days < 0;

		return h(
			'form',
			{ onSubmit: save },
			h(
				'div',
				{ className: 'appgpt-layout is-trend' },
				h(
					'div',
					{ className: 'appgpt-stack' },
					h(
						'section',
						{ className: 'appgpt-card is-slim' },
						h( ToggleControl, {
							label: values.enabled
								? 'باکس ترند روشن است'
								: 'باکس ترند خاموش است',
							help: 'باکس مناسبتی صفحه‌ی «ساخت عکس با هوش مصنوعی»؛ بعد از ذخیره، بدون بازسازی برگه به‌روز می‌شود.',
							checked: !! values.enabled,
							disabled: busy,
							onChange: ( value ) => set( { enabled: value } ),
							__nextHasNoMarginBottom: true,
						} )
					),
					h(
						'section',
						{ className: 'appgpt-card' },
						h( 'h2', null, 'رنگ و حال‌وهوا' ),
						h(
							'p',
							{ className: 'appgpt-note' },
							'قالب آماده فقط رنگ‌ها و تصویرسازی را عوض می‌کند؛ متن‌ها دست نمی‌خورند.'
						),
						h(
							'div',
							{ className: 'appgpt-presets' },
							TREND_PRESETS.map( ( preset ) => {
								const { label, ...colors } = preset;
								return h(
									Button,
									{
										key: label,
										variant: 'secondary',
										disabled: busy,
										'aria-pressed':
											values.bg === preset.bg &&
											values.bg_to === preset.bg_to,
										onClick: () => set( colors ),
									},
									h( 'span', {
										className: 'appgpt-swatch',
										style: {
											background: preset.accent,
											borderColor: preset.bg,
										},
									} ),
									label
								);
							} )
						),
						h(
							'div',
							{ className: 'appgpt-colors' },
							color( 'bg', 'زمینه' ),
							color( 'bg_to', 'رنگ دوم زمینه' ),
							color( 'color', 'متن' ),
							color( 'accent', 'تأکید' )
						),
						h(
							'div',
							{ className: 'appgpt-fields' },
							h(
								'div',
								{ className: 'appgpt-field' },
								h(
									'span',
									{ className: 'appgpt-label' },
									'تصویر زمینه'
								),
								h(
									'div',
									{ className: 'appgpt-media' },
									values.image &&
										h( 'img', {
											src: values.image,
											alt: '',
										} ),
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
											? 'عوض کردن'
											: 'انتخاب تصویر'
									),
									values.image &&
										h(
											Button,
											{
												variant: 'tertiary',
												isDestructive: true,
												disabled: busy,
												onClick: () =>
													set( { image: '' } ),
											},
											'حذف تصویر'
										)
								)
							),
							h(
								'div',
								{ className: 'appgpt-field' },
								h( SelectControl, {
									label: 'تصویرسازی کارت‌های بدون عکس',
									value: values.art,
									options: ART_KINDS,
									disabled: busy,
									onChange: ( value ) =>
										set( { art: value } ),
									__nextHasNoMarginBottom: true,
									__next40pxDefaultSize: true,
								} )
							)
						)
					),
					h(
						'section',
						{ className: 'appgpt-card' },
						h( 'h2', null, 'متن و تاریخ' ),
						h(
							'div',
							{ className: 'appgpt-fields' },
							text(
								'title',
								'تیتر باکس (H2)',
								'این تیتر برای گوگل مهم است؛ کلمه‌ی کلیدی ترند را در آن نگه دارید.',
								'wide'
							),
							text( 'text', 'متن باکس', undefined, 'text' ),
							text(
								'chip',
								'برچسب بالای صفحه',
								'اولین برچسب کنار تیتر اصلی صفحه.'
							),
							text(
								'date_today',
								'متن روز مناسبت',
								'روز خود مناسبت به جای عدد نمایش داده می‌شود.'
							),
							h(
								'div',
								{
									className:
										'appgpt-field' +
										( past ? ' has-hint' : '' ),
								},
								h( TextControl, {
									label: 'تاریخ مناسبت',
									type: 'date',
									dir: 'ltr',
									help: past
										? 'این تاریخ گذشته است؛ برای مناسبت بعدی عوضش کنید.'
										: 'شمارش معکوس تا این روز نمایش داده می‌شود.',
									value: values.date || '',
									disabled: busy,
									onChange: ( value ) =>
										set( { date: value } ),
									__nextHasNoMarginBottom: true,
									__next40pxDefaultSize: true,
								} )
							),
							text(
								'date_note',
								'متن کنار شمارش معکوس',
								'مثلاً: روز تا شب یلدا، ۳۰ آذر'
							),
							h(
								'div',
								{ className: 'appgpt-field is-wide' },
								h( ToggleControl, {
									label: 'بعد از گذشتن تاریخ، باکس خودکار پنهان شود',
									checked: !! values.hide_after,
									disabled: busy,
									onChange: ( value ) =>
										set( { hide_after: value } ),
									__nextHasNoMarginBottom: true,
								} )
							)
						)
					),
					h(
						'section',
						{ className: 'appgpt-card' },
						h(
							'div',
							{ className: 'appgpt-card-head' },
							h(
								'h2',
								null,
								'کارت‌ها ',
								h(
									'small',
									null,
									number.format( cards.length ) + ' از ۸'
								)
							),
							h(
								Button,
								{
									variant: 'secondary',
									disabled: busy || cards.length >= 8,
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
						cards.map( ( card, index ) =>
							h(
								'div',
								{ className: 'appgpt-trend-card', key: index },
								h( 'div', {
									className: 'appgpt-trend-thumb',
									style: {
										background: tileBackground(
											card,
											values.bg
										),
									},
								} ),
								h(
									'div',
									{ className: 'appgpt-trend-card-fields' },
									h( TextControl, {
										label: 'عنوان کارت',
										value: card.title,
										required: true,
										disabled: busy,
										onChange: ( value ) =>
											setCard( index, { title: value } ),
										__nextHasNoMarginBottom: true,
										__next40pxDefaultSize: true,
									} ),
									h( TextareaControl, {
										label: 'پرامپت (با کلیک، همین در اپ ساخته می‌شود)',
										rows: 2,
										value: card.prompt,
										disabled: busy,
										onChange: ( value ) =>
											setCard( index, { prompt: value } ),
										__nextHasNoMarginBottom: true,
									} ),
									h(
										'div',
										{ className: 'appgpt-media' },
										h(
											Button,
											{
												variant: 'secondary',
												size: 'compact',
												disabled: busy,
												onClick: () =>
													pickImage( ( url ) =>
														setCard( index, {
															image: url,
														} )
													),
											},
											card.image
												? 'عوض کردن عکس'
												: 'عکس کارت'
										),
										card.image &&
											h(
												Button,
												{
													variant: 'tertiary',
													size: 'compact',
													disabled: busy,
													onClick: () =>
														setCard( index, {
															image: '',
														} ),
												},
												'برگشت به تصویرسازی'
											)
									)
								),
								h(
									'div',
									{ className: 'appgpt-trend-card-tools' },
									h( Button, {
										icon: icon( 'up' ),
										label: 'بالا بردن کارت',
										disabled: busy || index === 0,
										onClick: () => moveCard( index, -1 ),
									} ),
									h( Button, {
										icon: icon( 'down' ),
										label: 'پایین بردن کارت',
										disabled:
											busy || index === cards.length - 1,
										onClick: () => moveCard( index, 1 ),
									} ),
									h( Button, {
										icon: icon( 'close' ),
										label: 'حذف کارت',
										isDestructive: true,
										disabled: busy,
										onClick: () =>
											setCards(
												cards.filter(
													( _, i ) => i !== index
												)
											),
									} )
								)
							)
						)
					)
				),
				h(
					'aside',
					{
						className: 'appgpt-side',
						'aria-label': 'پیش‌نمایش زنده',
					},
					h(
						'div',
						{ className: 'appgpt-side-head' },
						h( 'h2', null, 'پیش‌نمایش زنده' )
					),
					h( TrendPreview, { values, cards } )
				)
			),
			h( SaveBar, { dirty, busy } )
		);
	}

	function ConfirmDialog( { title, message, button, destructive, answer } ) {
		return h(
			Modal,
			{
				title,
				className: 'appgpt-modal',
				onRequestClose: () => answer( false ),
			},
			h( 'p', null, message ),
			h(
				'div',
				{ className: 'appgpt-modal-actions' },
				h(
					Button,
					{
						variant: 'primary',
						isDestructive: !! destructive,
						onClick: () => answer( true ),
					},
					button
				),
				h(
					Button,
					{ variant: 'secondary', onClick: () => answer( false ) },
					'انصراف'
				)
			)
		);
	}

	function App() {
		const [ notice, setNotice ] = useState( null );
		const [ question, setQuestion ] = useState( null );
		const [ dirty, setDirty ] = useState( false );
		const [ busy, setBusy ] = useState( false );
		const notify = useCallback(
			( message, status ) => setNotice( { message, status } ),
			[]
		);
		const confirm = ( options ) =>
			new Promise( ( resolve ) =>
				setQuestion( {
					...options,
					answer: ( agreed ) => {
						setQuestion( null );
						resolve( agreed );
					},
				} )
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

		const props = { notify, confirm, busy, setBusy, dirty, setDirty };
		return h(
			wp.element.Fragment,
			null,
			notice &&
				h(
					Notice,
					{
						status: notice.status,
						onRemove: () => setNotice( null ),
					},
					h( 'div', { className: 'appgpt-message' }, notice.message )
				),
			current === 'pages' && h( Pages, props ),
			current === 'trend' && h( Trend, props ),
			[ 'brand', 'policy' ].includes( current ) &&
				h( Settings, { ...props, group: current } ),
			question && h( ConfirmDialog, question )
		);
	}

	if ( root ) {
		createRoot( root ).render( h( App ) );
	}
} )( window.wp );
