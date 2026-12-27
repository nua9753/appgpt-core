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
	const tabs = {
		pages: 'برگه‌ها',
		pictures: 'تصویرها',
		prices: 'قیمت‌ها',
		magazine: 'بلاگ و اخبار',
		brand: 'برند و تماس',
		policy: 'ضمانت بازگشت وجه',
		trend: 'باکس ترند',
		announce: 'اعلان',
		wheel: 'گردونه شانس',
		summary: 'خلاصه‌ی مطالب',
	};
	const groupTitles = {
		prices: 'قیمت هر کار به تومان',
		magazine: 'طرح بلاگ، مقاله و اخبار',
		policy: 'متن‌های ضمانت بازگشت وجه',
	};
	const groupNotes = {
		prices: 'این عددها همان لحظه در همه‌ی لندینگ‌ها عوض می‌شوند. آن‌ها را با قیمت داخل اپ یکی نگه دارید.',
		magazine:
			'با روشن شدن، بلاگ، مقاله، خبر، دسته، برچسب، نویسنده، جستجو و صفحه‌ی ۴۰۴ با طرح تازه نشان داده می‌شوند. متن و نشانی‌ها عوض نمی‌شوند.',
		policy: 'هر تغییر را همان لحظه در پیش‌نمایش می‌بینید.',
	};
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
		[ 'کمپین', [ 'lucky-wheel' ] ],
	];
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
	const PAGES_URL = 'admin.php?page=appgpt-core';
	const templatesPage = new URLSearchParams( window.location.search ).get(
		'appgpt_templates'
	);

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
					( more.length > 0 || row.templates ) &&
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
									row.templates &&
										h(
											MenuItem,
											{
												onClick: () =>
													window.location.assign(
														PAGES_URL +
															'&appgpt_templates=' +
															row.key
													),
											},
											'قالب‌های این برگه'
										),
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
							groupTitles[ group ],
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
							: groupNotes[ group ]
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
			onPick( file.url, file );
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
		const [ cards, updateCards ] = useState( [] );
		const [ picking, setPicking ] = useState( null );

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
										help:
											! card.prompt &&
											coverSlug( card.image )
												? 'خالی است؛ با کلیک، همان قالب در اپ باز می‌شود.'
												: undefined,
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
													setPicking( index ),
											},
											'از قالب‌های اپ'
										),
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
			h( SaveBar, { dirty, busy } ),
			picking !== null &&
				h( TemplateDialog, {
					chosen: [ coverSlug( cards[ picking ].image ) ],
					close: () => setPicking( null ),
					onPick: ( { slug, title } ) => {
						setCard( picking, {
							title,
							image: cover( slug ),
							prompt: '',
						} );
						setPicking( null );
					},
				} )
		);
	}

	const GALLERY = '/api/public/template-gallery';
	const GALLERY_CACHE = 'appgpt-gallery';
	const GALLERY_HOURS = 12;
	const GALLERY_STEP = 24;
	const TOPICS = [
		[ 'همه', /./ ],
		[ 'یلدا', /یلدا/ ],
		[ 'مادر', /مادر|مامان/ ],
		[ 'زوج', /زوج|کاپل|دونفره|دو نفره|عاشقانه|عروس|نامزد/ ],
		[ 'کودک', /کودک|بچه|نوزاد|فرزند|دختربچه|پسربچه/ ],
		[ 'پرتره', /پرتره/ ],
		[ 'کلاژ', /کلاژ/ ],
		[ 'اینستاگرام', /اینستا/ ],
	];
	const cover = ( slug ) => GALLERY + '/' + slug + '/cover?format=webp';
	const coverSlug = ( image ) =>
		/\/template-gallery\/([\w-]+)\/cover/.exec( image )?.[ 1 ] || '';
	const plain = ( text ) =>
		text
			.replace( /ي/g, 'ی' )
			.replace( /ك/g, 'ک' )
			.replace( /\u200c/g, ' ' )
			.toLowerCase();

	function cachedGallery() {
		try {
			const saved = JSON.parse(
				window.localStorage.getItem( GALLERY_CACHE )
			);
			return Date.now() - saved.at < GALLERY_HOURS * 3600000
				? saved.items
				: null;
		} catch {
			return null;
		}
	}

	async function readGallery( onItems, isActive ) {
		const found = new Map();
		let page = 1;
		let done = false;
		const worker = async () => {
			while ( ! done && isActive() ) {
				const index = page++;
				const response = await window.fetch(
					GALLERY + '?page=' + index
				);
				if ( ! response.ok ) {
					throw new Error( String( response.status ) );
				}
				const { groups, more } = await response.json();
				for ( const item of groups.image ) {
					found.set( item.slug, {
						slug: item.slug,
						title: item.title,
						uses: item.useCount || 0,
						added: String( item.coverVersion || '' ).slice( 1, 9 ),
					} );
				}
				done = done || ! more.image;
				if ( index === 1 || index % 12 === 0 ) {
					onItems( [ ...found.values() ] );
				}
			}
		};
		await Promise.all( Array.from( { length: 6 }, worker ) );
		return [ ...found.values() ];
	}

	function useGallery() {
		const [ state, setState ] = useState( {
			items: [],
			loading: true,
			failed: false,
		} );
		const [ round, setRound ] = useState( 0 );
		useEffect( () => {
			let active = true;
			const show = ( next ) =>
				active &&
				setState( ( previous ) => ( { ...previous, ...next } ) );
			const saved = round === 0 && cachedGallery();
			if ( saved ) {
				show( { items: saved, loading: false } );
				return undefined;
			}
			show( { loading: true, failed: false } );
			readGallery(
				( items ) => show( { items } ),
				() => active
			)
				.then( ( items ) => {
					if ( ! active ) {
						return;
					}
					show( { items, loading: false } );
					try {
						window.localStorage.setItem(
							GALLERY_CACHE,
							JSON.stringify( { at: Date.now(), items } )
						);
					} catch {}
				} )
				.catch( () => show( { loading: false, failed: true } ) );
			return () => {
				active = false;
			};
		}, [ round ] );
		return { ...state, refresh: () => setRound( round + 1 ) };
	}

	function filterGallery( items, { search, topic, sort } ) {
		const words = plain( search ).split( /\s+/ ).filter( Boolean );
		const pattern = TOPICS.find( ( [ name ] ) => name === topic )[ 1 ];
		const byAge = ( a, b ) => ( a.added < b.added ? 1 : -1 );
		return items
			.filter( ( item ) => {
				const title = plain( item.title );
				return (
					pattern.test( title ) &&
					words.every( ( word ) => title.includes( word ) )
				);
			} )
			.sort( ( a, b ) =>
				sort === 'new'
					? byAge( a, b )
					: b.uses - a.uses || byAge( a, b )
			);
	}

	function Gallery( { gallery, view, setView, chosen, full, onPick } ) {
		const [ shown, setShown ] = useState( GALLERY_STEP );
		const change = ( patch ) => {
			setView( { ...view, ...patch } );
			setShown( GALLERY_STEP );
		};
		const list = filterGallery( gallery.items, view );
		let status = number.format( list.length ) + ' قالب';
		if ( gallery.loading ) {
			status =
				number.format( gallery.items.length ) +
				' قالب خوانده شد؛ بقیه در حال خواندن است…';
		} else if ( gallery.failed ) {
			status = gallery.items.length
				? 'همه‌ی قالب‌ها خوانده نشد؛ دوباره بخوانید.'
				: 'گالری اپ در دسترس نیست. کمی بعد دوباره بخوانید.';
		}
		return h(
			'section',
			{ className: 'appgpt-gallery', 'aria-label': 'گالری اپ' },
			h(
				'div',
				{ className: 'appgpt-gallery-tools' },
				h(
					'label',
					{ className: 'appgpt-search' },
					icon( 'search' ),
					h( 'input', {
						type: 'search',
						'aria-label': 'جستجوی قالب',
						placeholder: 'جستجو در قالب‌های اپ',
						value: view.search,
						onKeyDown: ( event ) =>
							event.key === 'Enter' && event.preventDefault(),
						onChange: ( event ) =>
							change( { search: event.target.value } ),
					} )
				),
				h( SelectControl, {
					label: 'مرتب‌سازی',
					hideLabelFromVision: true,
					value: view.sort,
					options: [
						{ value: 'uses', label: 'پراستفاده‌ترین' },
						{ value: 'new', label: 'تازه‌ترین' },
					],
					onChange: ( sort ) => change( { sort } ),
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} )
			),
			h(
				'div',
				{
					className: 'appgpt-segments',
					role: 'group',
					'aria-label': 'موضوع',
				},
				TOPICS.map( ( [ topic ] ) =>
					h(
						'button',
						{
							key: topic,
							type: 'button',
							'aria-pressed': topic === view.topic,
							onClick: () => change( { topic } ),
						},
						topic
					)
				)
			),
			h(
				'div',
				{ className: 'appgpt-gallery-status' },
				h( 'span', { role: 'status' }, status ),
				! gallery.loading &&
					h(
						Button,
						{ variant: 'link', onClick: gallery.refresh },
						'خواندن دوباره از اپ'
					)
			),
			h(
				'div',
				{ className: 'appgpt-tiles' },
				list.slice( 0, shown ).map( ( item ) => {
					const index = chosen.indexOf( item.slug );
					return h(
						'button',
						{
							key: item.slug,
							type: 'button',
							className: 'appgpt-tile',
							'aria-pressed': index >= 0,
							disabled: full && index < 0,
							onClick: () => onPick( item ),
						},
						h(
							'span',
							{ className: 'appgpt-tile-cover' },
							h( 'img', {
								src: cover( item.slug ),
								alt: '',
								loading: 'lazy',
							} ),
							h(
								'span',
								{ 'aria-hidden': true },
								index < 0 ? '+' : number.format( index + 1 )
							)
						),
						h( 'strong', null, item.title ),
						item.uses > 0 &&
							h(
								'small',
								null,
								number.format( item.uses ) + ' بار استفاده'
							)
					);
				} )
			),
			! gallery.loading &&
				gallery.items.length > 0 &&
				! list.length &&
				h(
					'p',
					{ className: 'appgpt-empty' },
					'قالبی با این مشخصات پیدا نشد.'
				),
			list.length > shown &&
				h(
					Button,
					{
						variant: 'secondary',
						className: 'appgpt-gallery-more',
						onClick: () => setShown( shown + GALLERY_STEP ),
					},
					'قالب‌های بیشتر'
				)
		);
	}

	const GALLERY_VIEW = { search: '', topic: TOPICS[ 0 ][ 0 ], sort: 'uses' };

	function Templates( { page, notify, busy, setBusy, dirty, setDirty } ) {
		const [ data, setData ] = useState( null );
		const [ lists, setLists ] = useState( {} );
		const [ open, setOpen ] = useState( 0 );
		const [ gone, setGone ] = useState( [] );
		const [ view, setView ] = useState( GALLERY_VIEW );
		const gallery = useGallery();
		const load = useCallback( ( result ) => {
			setData( result );
			setLists(
				Object.fromEntries(
					result.places.map( ( place ) => [ place.id, place.items ] )
				)
			);
		}, [] );
		useEffect( () => {
			let active = true;
			request( 'pages/' + page + '/templates' )
				.then( ( result ) => active && load( result ) )
				.catch( ( error ) => {
					if ( active ) {
						setData( { places: [] } );
						notify( error.message, 'error' );
					}
				} );
			return () => {
				active = false;
			};
		}, [ page, notify, load ] );

		if ( ! data ) {
			return h( Spinner );
		}
		const place = data.places[ open ];
		if ( ! place ) {
			return h( 'a', { href: PAGES_URL }, 'برگشت به برگه‌ها' );
		}
		const items = lists[ place.id ];
		const put = ( next ) => {
			setLists( { ...lists, [ place.id ]: next } );
			setDirty( true );
		};
		const move = ( index, step ) => {
			const next = items.slice();
			const [ item ] = next.splice( index, 1 );
			next.splice( index + step, 0, item );
			put( next );
		};
		const toCard = ( { slug, title } ) => ( { slug, label: title } );
		const pick = ( item ) =>
			put(
				items.some( ( { slug } ) => slug === item.slug )
					? items.filter( ( { slug } ) => slug !== item.slug )
					: [ ...items, toCard( item ) ]
			);
		const popular = filterGallery( gallery.items, {
			...view,
			sort: 'uses',
		} ).slice( 0, place.original.length );
		const missing = items.filter( ( { slug } ) => gone.includes( slug ) );

		async function save( event ) {
			event.preventDefault();
			setBusy( true );
			try {
				load(
					await request( 'pages/' + page + '/templates', {
						places: lists,
					} )
				);
				setDirty( false );
				notify( 'قالب‌ها ذخیره شد و روی برگه نشست.', 'success' );
			} catch ( error ) {
				notify( error.message, 'error' );
			} finally {
				setBusy( false );
			}
		}

		return h(
			'form',
			{ onSubmit: save },
			h(
				'nav',
				{ className: 'appgpt-crumbs', 'aria-label': 'مسیر' },
				h( 'a', { href: PAGES_URL }, tabs.pages ),
				h( 'span', { 'aria-hidden': true }, '/' ),
				h( 'h2', null, 'قالب‌های «' + data.label + '»' ),
				h( 'bdi', { dir: 'ltr' }, data.path )
			),
			h(
				'div',
				{ className: 'appgpt-layout is-templates' },
				h( Gallery, {
					gallery,
					view,
					setView,
					chosen: items.map( ( { slug } ) => slug ),
					full: busy || items.length >= data.limit,
					onPick: pick,
				} ),
				h(
					'section',
					{
						className: 'appgpt-side appgpt-card appgpt-chosen',
						'aria-label': 'روی این برگه',
					},
					h( 'h2', null, 'روی این برگه' ),
					h(
						'div',
						{
							className: 'appgpt-segments',
							role: 'group',
							'aria-label': 'بخش برگه',
						},
						data.places.map( ( { id, title }, index ) =>
							h(
								'button',
								{
									key: id,
									type: 'button',
									'aria-pressed': index === open,
									onClick: () => setOpen( index ),
								},
								title +
									' ' +
									number.format( lists[ id ].length )
							)
						)
					),
					h(
						'p',
						{ className: 'appgpt-note' },
						'کاور و لینک از خود اپ می‌آید. عنوان کارت را اگر خواستید کوتاه کنید.',
						place.examples &&
							' متن پرامپت فقط زیر نمونه‌های اصلی برگه نشان داده می‌شود.'
					),
					missing.length > 0 &&
						h(
							'p',
							{ className: 'appgpt-warning', role: 'status' },
							'کاور ' +
								number.format( missing.length ) +
								' قالب باز نشد. اگر از اپ حذف شده‌اند، کارتشان روی سایت پنهان می‌ماند؛ جایگزین انتخاب کنید.'
						),
					h(
						'ol',
						null,
						items.map( ( { slug, label }, index ) =>
							h(
								'li',
								{
									key: slug,
									className: gone.includes( slug )
										? 'is-gone'
										: undefined,
								},
								h( 'img', {
									src: cover( slug ),
									alt: '',
									onError: () =>
										setGone( ( previous ) => [
											...previous,
											slug,
										] ),
								} ),
								h( 'input', {
									type: 'text',
									required: true,
									'aria-label':
										'عنوان کارت ' +
										number.format( index + 1 ),
									value: label,
									disabled: busy,
									onChange: ( event ) =>
										put(
											items.map( ( item, i ) =>
												i === index
													? {
															slug,
															label: event.target
																.value,
														}
													: item
											)
										),
								} ),
								h(
									'span',
									{ className: 'appgpt-order' },
									h( Button, {
										icon: icon( 'up' ),
										label: 'بالا بردن ' + label,
										disabled: busy || index === 0,
										onClick: () => move( index, -1 ),
									} ),
									h( Button, {
										icon: icon( 'down' ),
										label: 'پایین بردن ' + label,
										disabled:
											busy || index === items.length - 1,
										onClick: () => move( index, 1 ),
									} )
								),
								h( Button, {
									icon: icon( 'close' ),
									label: 'برداشتن ' + label,
									disabled: busy,
									onClick: () => pick( { slug } ),
								} )
							)
						)
					),
					! items.length &&
						h(
							'p',
							{ className: 'appgpt-note' },
							'قالبی انتخاب نشده است. اگر همین‌طور ذخیره کنید، کارت‌های اصلی برگه برمی‌گردند.'
						),
					h(
						Button,
						{
							variant: 'secondary',
							disabled:
								busy || gallery.loading || ! popular.length,
							onClick: () => put( popular.map( toCard ) ),
						},
						view.topic === TOPICS[ 0 ][ 0 ]
							? 'پر کردن با پراستفاده‌ترین‌ها'
							: 'پر کردن با پراستفاده‌ترین‌های «' +
									view.topic +
									'»'
					)
				)
			),
			h(
				SaveBar,
				{ dirty, busy },
				h(
					Button,
					{
						variant: 'secondary',
						href: data.view,
						target: '_blank',
					},
					'دیدن برگه'
				)
			)
		);
	}

	function TemplateDialog( { chosen, onPick, close } ) {
		const gallery = useGallery();
		const [ view, setView ] = useState( GALLERY_VIEW );
		return h(
			Modal,
			{
				title: 'انتخاب از قالب‌های اپ',
				className: 'appgpt-modal is-wide',
				onRequestClose: close,
			},
			h(
				'div',
				{ className: 'appgpt-admin' },
				h( Gallery, {
					gallery,
					view,
					setView,
					chosen,
					full: false,
					onPick,
				} )
			)
		);
	}

	const TONES = {
		ink: 'مشکی',
		red: 'اناری',
		teal: 'فیروزه‌ای',
		yellow: 'زرد',
	};
	const PLACES = {
		all: [ 'همه‌ی صفحه‌ها' ],
		landings: [ 'فقط لندینگ‌ها', 'ساخت عکس، لوگو، ویدیو و بقیه' ],
		blog: [ 'فقط بلاگ و اخبار' ],
	};

	function persianDate( date, full ) {
		const parts = {};
		new Intl.DateTimeFormat( 'fa-IR-u-ca-persian', {
			weekday: 'long',
			day: 'numeric',
			month: 'long',
			year: 'numeric',
		} )
			.formatToParts( new Date( date + 'T00:00' ) )
			.forEach( ( { type, value } ) => {
				parts[ type ] = value;
			} );
		const short = parts.day + ' ' + parts.month;
		return full ? parts.weekday + ' ' + short + ' ' + parts.year : short;
	}

	function announceState( { enabled, text, start, end } ) {
		if ( ! enabled ) {
			return 'اعلان خاموش است';
		}
		if ( ! text.trim() ) {
			return 'متن اعلان را بنویسید';
		}
		if ( start && end && start > end ) {
			return 'تاریخ‌ها را درست کنید';
		}
		if ( end && daysUntil( end ) < 0 ) {
			return 'تمام شده است';
		}
		const until = end ? ' تا ' + persianDate( end ) : '';
		if ( start && daysUntil( start ) > 0 ) {
			return 'زمان‌بندی شده: از ' + persianDate( start ) + until;
		}
		return 'روی سایت است' + until;
	}

	function AnnouncePreview( { values } ) {
		const [ dark, setDark ] = useState( false );
		const { text, button, href, tone, start, end, timer } = values;
		let left = '';
		if ( timer && end ) {
			const days =
				daysUntil( end ) - Math.max( 0, daysUntil( start ) || 0 );
			left =
				days > 0 ? number.format( days ) + ' روز مانده' : 'آخرین روز';
		}
		const site = ( name ) =>
			h(
				'div',
				{
					className:
						'appgpt-site is-' + name + ( dark ? ' is-dark' : '' ),
				},
				h(
					'div',
					{ className: 'appgpt-site-bar is-' + tone },
					h( 'strong', null, text || 'متن اعلان این‌جا می‌آید' ),
					left && h( 'span', null, left ),
					button.trim() && href.trim() && h( 'b', null, button ),
					icon( 'close' )
				),
				h(
					'div',
					{ className: 'appgpt-site-head' },
					h( 'strong', null, 'اپ جی‌پی‌تی' ),
					h( 'i' ),
					name === 'desktop' && [
						h( 'i', { key: 1 } ),
						h( 'i', { key: 2 } ),
					]
				),
				h(
					'div',
					{ className: 'appgpt-site-body' },
					h(
						'div',
						null,
						h( 'strong', null, 'ساخت عکس با هوش مصنوعی' ),
						h( 'i' ),
						h( 'i' )
					),
					h( 'u' ),
					h( 'u' ),
					h( 'u' )
				)
			);
		return h(
			'aside',
			{ className: 'appgpt-side', 'aria-label': 'پیش‌نمایش زنده' },
			h(
				'div',
				{ className: 'appgpt-side-head' },
				h( 'h2', null, 'پیش‌نمایش زنده' ),
				h(
					'div',
					{
						className: 'appgpt-segments',
						role: 'group',
						'aria-label': 'حالت سایت',
					},
					[
						[ false, 'روشن' ],
						[ true, 'تاریک' ],
					].map( ( [ value, label ] ) =>
						h(
							'button',
							{
								key: label,
								type: 'button',
								'aria-pressed': value === dark,
								onClick: () => setDark( value ),
							},
							label
						)
					)
				)
			),
			site( 'desktop' ),
			site( 'phone' ),
			h(
				'p',
				{ className: 'appgpt-note' },
				'هر کس نوار را ببندد، تا اعلان بعدی آن را نمی‌بیند.'
			)
		);
	}

	function Announce( { notify, busy, setBusy, dirty, setDirty } ) {
		const [ values, setValues ] = useState( null );
		useEffect( () => {
			let active = true;
			request( 'settings/announce' )
				.then( ( data ) => active && setValues( data.values ) )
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

		async function save( event ) {
			event.preventDefault();
			setBusy( true );
			try {
				setValues( await request( 'settings/announce', { values } ) );
				setDirty( false );
				notify( 'اعلان ذخیره شد.', 'success' );
			} catch ( error ) {
				notify( error.message, 'error' );
			} finally {
				setBusy( false );
			}
		}

		const { text, button, href, start, end } = values;
		const wrong = start && end && start > end;
		const field = ( key, label, help, props, className = '' ) =>
			h(
				'div',
				{ className: 'appgpt-field ' + className },
				h( TextControl, {
					label,
					help,
					value: values[ key ],
					disabled: busy,
					onChange: ( value ) => set( { [ key ]: value } ),
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					...props,
				} )
			);
		const date = ( key, label, empty ) =>
			field(
				key,
				label,
				values[ key ] ? persianDate( values[ key ], true ) : empty,
				{ type: 'date', dir: 'ltr' }
			);
		return h(
			'form',
			{ onSubmit: save },
			h(
				'div',
				{ className: 'appgpt-layout is-announce' },
				h(
					'div',
					{ className: 'appgpt-stack' },
					h(
						'section',
						{ className: 'appgpt-card is-slim' },
						h( ToggleControl, {
							label:
								( dirty ? 'بعد از ذخیره: ' : '' ) +
								announceState( values ),
							help: 'نوار باریک بالای هدر، در صفحه‌های وردپرس. داخل خود اپ نشان داده نمی‌شود.',
							checked: values.enabled,
							disabled: busy,
							onChange: ( value ) => set( { enabled: value } ),
							__nextHasNoMarginBottom: true,
						} )
					),
					h(
						'section',
						{ className: 'appgpt-card' },
						h( 'h2', null, 'پیام' ),
						h(
							'div',
							{ className: 'appgpt-fields' },
							field(
								'text',
								'متن اعلان',
								number.format( text.length ) +
									( text.length > 70
										? ' نویسه؛ در موبایل بلند می‌شود، کوتاه‌تر کنید.'
										: ' نویسه' ),
								{ required: values.enabled },
								'is-wide'
							),
							field(
								'button',
								'متن دکمه',
								'خالی بماند، دکمه نشان داده نمی‌شود.'
							),
							field(
								'href',
								'لینک دکمه',
								button.trim() && ! href.trim()
									? 'دکمه بدون لینک نشان داده نمی‌شود.'
									: 'مثلاً \u2066/ai-image\u2069 یا نشانی کامل با https',
								{ dir: 'ltr' },
								button.trim() && ! href.trim() ? 'has-hint' : ''
							)
						),
						h( 'h3', null, 'رنگ' ),
						h(
							'div',
							{ className: 'appgpt-presets' },
							Object.entries( TONES ).map( ( [ tone, label ] ) =>
								h(
									Button,
									{
										key: tone,
										variant: 'secondary',
										disabled: busy,
										'aria-pressed': tone === values.tone,
										onClick: () => set( { tone } ),
									},
									h( 'span', {
										className:
											'appgpt-swatch appgpt-site-bar is-' +
											tone,
									} ),
									label
								)
							)
						)
					),
					h(
						'section',
						{ className: 'appgpt-card' },
						h( 'h2', null, 'زمان' ),
						h(
							'div',
							{ className: 'appgpt-fields' },
							date(
								'start',
								'شروع',
								'خالی بماند، از همین حالا شروع می‌شود.'
							),
							date(
								'end',
								'پایان',
								'خالی بماند، تا وقتی خاموشش کنید می‌ماند.'
							),
							wrong &&
								h(
									'p',
									{
										className:
											'appgpt-warning appgpt-field is-wide',
										role: 'alert',
									},
									'تاریخ پایان باید بعد از شروع باشد.'
								),
							h(
								'div',
								{ className: 'appgpt-field is-wide' },
								h( ToggleControl, {
									label: 'نمایش روزهای باقی‌مانده تا پایان',
									checked: values.timer,
									disabled: busy || ! end,
									onChange: ( value ) =>
										set( { timer: value } ),
									__nextHasNoMarginBottom: true,
								} )
							)
						)
					),
					h(
						'fieldset',
						{ className: 'appgpt-card appgpt-choices' },
						h( 'legend', null, 'کجا نشان داده شود' ),
						Object.entries( PLACES ).map(
							( [ where, [ label, note ] ] ) =>
								h(
									'label',
									{ key: where },
									h( 'input', {
										type: 'radio',
										name: 'appgpt-where',
										checked: where === values.where,
										disabled: busy,
										onChange: () => set( { where } ),
									} ),
									label,
									note && h( 'small', null, note )
								)
						)
					)
				),
				h( AnnouncePreview, { values } )
			),
			h( SaveBar, { dirty, busy: busy || wrong } )
		);
	}

	const SUMMARY_SOURCES = {
		ai: 'هوش مصنوعی',
		text: 'از جمله‌های خود متن',
		manual: 'نوشته‌ی شما',
	};

	function SummaryRow( { row, busy, build, save } ) {
		const [ draft, setDraft ] = useState( null );
		return h(
			'article',
			{ className: 'appgpt-summary' },
			h(
				'header',
				null,
				h(
					'a',
					{ href: row.view, target: '_blank', rel: 'noopener' },
					row.title
				),
				h(
					'small',
					null,
					( row.news ? 'خبر · ' : 'مقاله · ' ) +
						( SUMMARY_SOURCES[ row.source ] ||
							( row.short
								? 'کوتاه است و خلاصه لازم ندارد'
								: 'خلاصه ندارد' ) ) +
						( row.outdated ? ' · متن مطلب عوض شده' : '' )
				)
			),
			draft === null
				? row.text && h( 'p', null, row.text )
				: h( TextareaControl, {
						label: 'متن خلاصه، هر جمله در یک خط',
						rows: 4,
						value: draft,
						disabled: busy,
						onChange: setDraft,
						__nextHasNoMarginBottom: true,
					} ),
			h(
				'div',
				{ className: 'appgpt-media' },
				draft === null
					? [
							h(
								Button,
								{
									key: 'build',
									variant: 'secondary',
									size: 'compact',
									disabled: busy || row.short,
									onClick: () => build( row ),
								},
								row.text ? 'دوباره بساز' : 'بساز'
							),
							h(
								Button,
								{
									key: 'edit',
									variant: 'tertiary',
									size: 'compact',
									disabled: busy,
									onClick: () => setDraft( row.text ),
								},
								row.text ? 'ویرایش' : 'خودم می‌نویسم'
							),
						]
					: [
							h(
								Button,
								{
									key: 'save',
									variant: 'primary',
									size: 'compact',
									disabled: busy || ! draft.trim(),
									onClick: async () =>
										( await save( row, draft ) ) &&
										setDraft( null ),
								},
								'ذخیره‌ی خلاصه'
							),
							h(
								Button,
								{
									key: 'cancel',
									variant: 'tertiary',
									size: 'compact',
									disabled: busy,
									onClick: () => setDraft( null ),
								},
								'انصراف'
							),
						]
			)
		);
	}

	function Summaries( { notify, confirm, busy, setBusy, dirty, setDirty } ) {
		const [ values, setValues ] = useState( null );
		const [ rows, setRows ] = useState( [] );
		const [ step, setStep ] = useState( '' );
		useEffect( () => {
			let active = true;
			request( 'summaries' )
				.then( ( data ) => {
					if ( active ) {
						setValues( { ...data.settings, key: '' } );
						setRows( data.posts );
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

		async function save( event, extra = {} ) {
			event?.preventDefault();
			setBusy( true );
			try {
				const saved = await request( 'summaries', {
					values: { ...values, ...extra },
				} );
				setValues( { ...saved, key: '' } );
				setDirty( false );
				notify( 'تنظیمات خلاصه ذخیره شد.', 'success' );
			} catch ( error ) {
				notify( error.message, 'error' );
			} finally {
				setBusy( false );
			}
		}

		async function run( list, data = {} ) {
			setBusy( true );
			const problems = [];
			let done = 0;
			for ( const row of list ) {
				setStep(
					number.format( done + problems.length + 1 ) +
						' از ' +
						number.format( list.length )
				);
				try {
					const saved = await request( 'summaries/' + row.id, data );
					setRows( ( previous ) =>
						previous.map( ( item ) =>
							item.id === saved.id ? saved : item
						)
					);
					done++;
					if ( saved.notice ) {
						problems.push( row.title + ' — ' + saved.notice );
					}
				} catch ( error ) {
					problems.push( row.title + ' — ' + error.message );
				}
			}
			setStep( '' );
			setBusy( false );
			if ( problems.length ) {
				notify( problems.join( '\n' ), done ? 'warning' : 'error' );
			} else {
				notify(
					'خلاصه‌ی ' + number.format( done ) + ' مطلب ذخیره شد.',
					'success'
				);
			}
			return done > 0;
		}

		async function build( row ) {
			if (
				row.source === 'manual' &&
				! ( await confirm( {
					title: 'ساخت دوباره‌ی خلاصه',
					message:
						'خلاصه‌ای که خودتان نوشته‌اید با متن خودکار عوض می‌شود.',
					button: 'دوباره بساز',
				} ) )
			) {
				return;
			}
			run( [ row ] );
		}

		const ready = values.has_key && values.endpoint && values.model;
		const waiting = rows.filter(
			( row ) =>
				! row.short &&
				( ! row.text ||
					row.outdated ||
					( ready && row.source === 'text' ) )
		);
		let allLabel = 'همه خلاصه دارند';
		if ( step ) {
			allLabel = 'در حال ساخت، ' + step;
		} else if ( waiting.length ) {
			allLabel =
				'ساخت خلاصه برای ' + number.format( waiting.length ) + ' مطلب';
		}
		const field = ( key, label, help, props = {} ) =>
			h(
				'div',
				{ className: 'appgpt-field' },
				h( TextControl, {
					label,
					help,
					value: values[ key ],
					dir: 'ltr',
					autoComplete: 'off',
					disabled: busy,
					onChange: ( value ) => set( { [ key ]: value } ),
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					...props,
				} )
			);
		return h(
			'form',
			{ onSubmit: save },
			h(
				'div',
				{ className: 'appgpt-layout is-summary' },
				h(
					'div',
					{ className: 'appgpt-stack' },
					h(
						'section',
						{ className: 'appgpt-card is-slim' },
						h( ToggleControl, {
							label: values.enabled
								? '«خلاصه در ۳۰ ثانیه» روشن است'
								: '«خلاصه در ۳۰ ثانیه» خاموش است',
							help: 'بالای هر مقاله و خبر نشان داده می‌شود و برای هر مطلب تازه خودکار ساخته می‌شود.',
							checked: values.enabled,
							disabled: busy,
							onChange: ( enabled ) => set( { enabled } ),
							__nextHasNoMarginBottom: true,
						} )
					),
					h(
						'section',
						{ className: 'appgpt-card' },
						h( 'h2', null, 'هوش مصنوعی' ),
						h(
							'p',
							{ className: 'appgpt-note' },
							ready
								? 'وصل است؛ خلاصه‌ها را هوش مصنوعی می‌نویسد.'
								: 'تا این سه مورد پر نشود، خلاصه از مهم‌ترین جمله‌های خود متن ساخته می‌شود.'
						),
						h(
							'div',
							{ className: 'appgpt-fields' },
							field(
								'endpoint',
								'آدرس API',
								'هر سرویس سازگار با OpenAI، تا قبل از ‎/chat/completions‎',
								{ placeholder: 'https://…/v1' }
							),
							field(
								'model',
								'نام مدل',
								'همان نامی که سرویس اعلام کرده است.'
							),
							field(
								'key',
								'کلید API',
								values.has_key
									? 'کلید ذخیره شده و دیگر نمایش داده نمی‌شود. برای عوض کردن، کلید تازه را بنویسید.'
									: 'رمزگذاری‌شده ذخیره می‌شود. اگر آدرس API عوض شود، کلید را دوباره بنویسید.',
								{
									type: 'password',
									autoComplete: 'new-password',
								}
							)
						),
						values.has_key &&
							h(
								Button,
								{
									type: 'button',
									variant: 'tertiary',
									isDestructive: true,
									disabled: busy,
									onClick: () =>
										save( null, { forget: true, key: '' } ),
								},
								'پاک کردن کلید'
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
							'مطلب‌ها ',
							h( 'small', null, number.format( rows.length ) )
						),
						h(
							Button,
							{
								type: 'button',
								variant: 'secondary',
								disabled: busy || dirty || ! waiting.length,
								onClick: () => run( waiting ),
							},
							allLabel
						)
					),
					! rows.length &&
						h(
							'p',
							{ className: 'appgpt-empty' },
							'هنوز مطلبی منتشر نشده است.'
						),
					rows.map( ( row ) =>
						h( SummaryRow, {
							key: row.id,
							row,
							busy,
							build,
							save: ( item, text ) => run( [ item ], { text } ),
						} )
					)
				)
			),
			h( SaveBar, { dirty, busy } )
		);
	}

	const PRIZE_ICONS = {
		photo: 'یک عکس',
		photos: 'چند عکس',
		album: 'یک دسته عکس',
		wallet: 'کیف پول',
		none: 'پوچ (بدون کد)',
	};

	function Wheel( { notify, confirm, busy, setBusy, dirty, setDirty } ) {
		const [ values, setValues ] = useState( null );
		const [ counts, setCounts ] = useState( {} );
		useEffect( () => {
			let active = true;
			Promise.all( [
				request( 'settings/wheel' ),
				request( 'wheel/counts' ),
			] )
				.then( ( [ settings, wins ] ) => {
					if ( active ) {
						setCounts( wins.counts );
						setValues( settings.values );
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
		const slots = [ 'p1', 'p2', 'p3', 'p4', 'p5', 'p6' ];
		const amount = ( slot, key ) =>
			parseInt(
				String( values[ slot + key ] ).replace( /[۰-۹]/g, ( digit ) =>
					'۰۱۲۳۴۵۶۷۸۹'.indexOf( digit )
				),
				10
			) || 0;
		const blank = ( slot ) => values[ slot + '_icon' ] === 'none';
		const ready = ( slot ) =>
			String( values[ slot + '_name' ] ).trim() &&
			( blank( slot ) || String( values[ slot + '_code' ] ).trim() ) &&
			amount( slot, '_chance' ) > 0;
		const playing = slots.filter( ready );
		const short =
			playing.length < 2 || playing.every( ( slot ) => blank( slot ) );
		const total = playing.reduce(
			( sum, slot ) => sum + amount( slot, '_chance' ),
			0
		);
		const wins = Object.values( counts ).reduce(
			( sum, count ) => sum + count,
			0
		);
		const set = ( patch ) => {
			setValues( ( previous ) => ( { ...previous, ...patch } ) );
			setDirty( true );
		};

		async function save( event ) {
			event.preventDefault();
			setBusy( true );
			try {
				setValues( await request( 'settings/wheel', { values } ) );
				setDirty( false );
				notify(
					'گردونه ذخیره شد. اگر سایت کش دارد، کش صفحه‌ی گردونه را پاک کنید.',
					'success'
				);
			} catch ( error ) {
				notify( error.message, 'error' );
			} finally {
				setBusy( false );
			}
		}

		async function reset() {
			const agreed = await confirm( {
				title: 'صفر کردن شمارنده',
				message:
					'تعداد چرخش‌ها صفر می‌شود و سقف جایزه‌ها از نو شمرده می‌شود. برگشت ندارد.',
				button: 'صفر شود',
				destructive: true,
			} );
			if ( ! agreed ) {
				return;
			}
			try {
				setCounts( ( await request( 'wheel/counts', {} ) ).counts );
			} catch ( error ) {
				notify( error.message, 'error' );
			}
		}

		const input = ( key, label, props ) =>
			h( TextControl, {
				label,
				hideLabelFromVision: true,
				value: String( values[ key ] ),
				disabled: busy,
				onChange: ( value ) => set( { [ key ]: value } ),
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
				...props,
			} );
		const field = ( key, label, help, props, wide ) =>
			h(
				'div',
				{ className: 'appgpt-field' + ( wide ? ' is-wide' : '' ) },
				h( wide ? TextareaControl : TextControl, {
					label,
					help,
					value: String( values[ key ] ),
					disabled: busy,
					onChange: ( value ) => set( { [ key ]: value } ),
					__nextHasNoMarginBottom: true,
					...( wide ? {} : { __next40pxDefaultSize: true } ),
					...props,
				} )
			);
		const prizeState = ( slot ) => {
			const limit = amount( slot, '_limit' );
			if ( ready( slot ) ) {
				if ( limit && ( counts[ slot ] || 0 ) >= limit ) {
					return 'تمام شد';
				}
				return (
					new Intl.NumberFormat( 'fa-IR', {
						maximumFractionDigits: 1,
					} ).format( ( 100 * amount( slot, '_chance' ) ) / total ) +
					'٪'
				);
			}
			if ( ! String( values[ slot + '_name' ] ).trim() ) {
				return 'خالی';
			}
			return String( values[ slot + '_code' ] ).trim()
				? 'بدون شانس'
				: 'کد ندارد';
		};
		return h(
			'form',
			{ onSubmit: save },
			h(
				'div',
				{ className: 'appgpt-stack appgpt-wheel' },
				h(
					'section',
					{ className: 'appgpt-card is-slim' },
					h( ToggleControl, {
						label: 'گردونه روشن باشد',
						help: short
							? 'اول کد تخفیف دست‌کم یک جایزه را وارد کنید.'
							: 'صفحه‌اش را از «برگه‌ها» فعال و منتشر کنید: \u2066/lucky-wheel\u2069',
						checked: values.enabled,
						disabled: busy || ( short && ! values.enabled ),
						onChange: ( value ) => set( { enabled: value } ),
						__nextHasNoMarginBottom: true,
					} )
				),
				h(
					'section',
					{ className: 'appgpt-card' },
					h(
						'div',
						{ className: 'appgpt-card-head' },
						h( 'h2', null, 'جایزه‌ها' ),
						h(
							'span',
							null,
							'چرخش تا حالا: ' + number.format( wins ),
							wins > 0 &&
								h(
									Button,
									{
										variant: 'link',
										disabled: busy,
										onClick: reset,
									},
									'صفر کردن'
								)
						)
					),
					h(
						'table',
						{ className: 'appgpt-table appgpt-prizes' },
						h(
							'thead',
							null,
							h(
								'tr',
								null,
								[
									'نام روی گردونه',
									'شکل',
									'کد تخفیف',
									'وزن شانس',
									'سقف تعداد',
									'شانس واقعی',
									'تعداد',
								].map( ( label ) =>
									h(
										'th',
										{ key: label, scope: 'col' },
										label
									)
								)
							)
						),
						h(
							'tbody',
							null,
							slots.map( ( slot, index ) => {
								const which =
									' جایزه‌ی ' + number.format( index + 1 );
								const cell = ( label, child ) =>
									h( 'td', { 'data-label': label }, child );
								return h(
									'tr',
									{ key: slot },
									cell(
										'نام',
										input( slot + '_name', 'نام' + which )
									),
									cell(
										'شکل',
										h( SelectControl, {
											label: 'شکل' + which,
											hideLabelFromVision: true,
											value: values[ slot + '_icon' ],
											disabled: busy,
											options: Object.entries(
												PRIZE_ICONS
											).map( ( [ value, label ] ) => ( {
												value,
												label,
											} ) ),
											onChange: ( value ) =>
												set( {
													[ slot + '_icon' ]: value,
												} ),
											__nextHasNoMarginBottom: true,
											__next40pxDefaultSize: true,
										} )
									),
									cell(
										'کد تخفیف',
										input(
											slot + '_code',
											'کد تخفیف' + which,
											blank( slot )
												? {
														value: '',
														placeholder:
															'لازم نیست',
														disabled: true,
													}
												: { dir: 'ltr' }
										)
									),
									cell(
										'وزن شانس',
										input(
											slot + '_chance',
											'وزن شانس' + which,
											{ inputMode: 'numeric' }
										)
									),
									cell(
										'سقف تعداد',
										input(
											slot + '_limit',
											'سقف تعداد' + which,
											{
												inputMode: 'numeric',
												placeholder: 'بدون سقف',
											}
										)
									),
									cell( 'شانس واقعی', prizeState( slot ) ),
									cell(
										'تعداد',
										number.format( counts[ slot ] || 0 )
									)
								);
							} )
						)
					),
					h(
						'p',
						{ className: 'appgpt-note' },
						'کدها در سورس صفحه دیده نمی‌شوند و فقط به برنده می‌رسند. چون هر کد برای همه‌ی برنده‌های آن جایزه یکی است، در پنل اپ برایش سقف کل و «هر کاربر یک بار» بگذارید.'
					)
				),
				h(
					'section',
					{ className: 'appgpt-card' },
					h( 'h2', null, 'کمپین' ),
					h(
						'div',
						{ className: 'appgpt-fields' },
						field(
							'end',
							'پایان کمپین',
							values.end
								? persianDate( values.end, true )
								: 'خالی بماند، تا وقتی خاموشش کنید می‌ماند.',
							{ type: 'date', dir: 'ltr' }
						),
						field(
							'days',
							'هر نفر بعد از چند روز دوباره بچرخاند',
							'تا آن موقع، همان جایزه‌ی قبلی را می‌بیند.',
							{ inputMode: 'numeric' }
						),
						field(
							'retry',
							'بعد از پوچ، چند روز بعد دوباره بچرخاند',
							'پوچ گرفته‌ها زودتر برمی‌گردند.',
							{ inputMode: 'numeric' }
						),
						field(
							'href',
							'لینک دکمه‌ی «استفاده از جایزه»',
							'برچسب‌های تبلیغ (utm) خودکار به آن اضافه می‌شوند.',
							{ dir: 'ltr' }
						),
						field(
							'howto',
							'راهنمای استفاده از کد',
							'زیر کد جایزه نشان داده می‌شود.',
							{ rows: 2 },
							true
						),
						field(
							'rules',
							'قانون‌ها',
							'زیر درصد شانس‌ها می‌آید؛ مثلاً مهلت استفاده از کد.',
							{ rows: 3 },
							true
						)
					)
				)
			),
			h( SaveBar, { dirty, busy } )
		);
	}

	const EVERYWHERE = '*';
	const PICTURE_STEP = 24;
	const PICTURE_GROUPS = {
		menu: [ 'منو', 'عکس کنار زیرمنوهای سربرگ.' ],
		drawings: [ 'نقاشی‌ها', 'طرح‌هایی که با وکتور کشیده شده‌اند.' ],
		icons: [ 'آیکون‌ها', 'نشانه‌های کوچک دکمه‌ها، کارت‌ها و لوگوها.' ],
		photos: [ 'عکس‌ها', 'عکس‌های نمونه، قبل و بعد و کارت‌ها.' ],
	};

	const pickedScopes = ( chosen ) =>
		Object.fromEntries(
			Object.entries( chosen ).map( ( [ scope, { image } ] ) => [
				scope,
				image,
			] )
		);

	function Picture( { item, page, only, pages, busy, onChange } ) {
		const usedOn = Object.keys( item.pages );
		const single = only && usedOn.length > 1;
		const own = page ? item.chosen[ page ] : null;
		const chosen = own || item.chosen[ EVERYWHERE ];
		const some = ! chosen && Object.keys( item.chosen ).length > 0;
		const removed = chosen?.image === 0;
		const changed = single ? !! own : !! chosen || some;
		const picks = pickedScopes( item.chosen );
		const put = ( image, message ) =>
			onChange(
				item,
				single ? { ...picks, [ page ]: image } : { '*': image },
				message
			);
		const reset = () => {
			const rest = { ...picks };
			delete rest[ page ];
			onChange( item, single ? rest : {}, 'به اصل برگشت.' );
		};
		let where = item.note;
		if ( usedOn.length ) {
			where =
				usedOn.length === 1
					? pages[ usedOn[ 0 ] ]
					: 'در ' + number.format( usedOn.length ) + ' برگه';
			const times = item.pages[ page || usedOn[ 0 ] ];
			if ( ( page || usedOn.length === 1 ) && times > 1 ) {
				where += '، ' + number.format( times ) + ' بار در همین برگه';
			}
		}
		let badge = null;
		if ( removed ) {
			badge = 'برداشته شده';
		} else if ( chosen ) {
			badge = 'عوض شده';
		} else if ( some ) {
			badge = 'در بعضی برگه‌ها عوض شده';
		}
		const source = chosen?.url || item.preview;
		const name = item.label + ( item.note ? '، ' + item.note : '' );
		return h(
			'li',
			{ className: 'appgpt-picture is-' + item.group },
			h(
				'button',
				{
					type: 'button',
					className: 'appgpt-picture-cover',
					'aria-label': 'عوض کردن ' + name,
					disabled: busy,
					onClick: () =>
						pickImage( ( url, file ) => put( file.id, 'عوض شد.' ) ),
				},
				source && ! removed
					? h( 'img', { src: source, alt: '', loading: 'lazy' } )
					: h( 'span', null, 'بدون عکس' ),
				badge && h( 'em', null, badge )
			),
			h( 'strong', null, item.label ),
			usedOn.length > 0 &&
				item.note &&
				h( 'small', null, 'بخش «' + item.note + '»' ),
			where && h( 'small', null, where ),
			h(
				'div',
				{ className: 'appgpt-picture-actions' },
				h(
					Button,
					{
						variant: 'secondary',
						disabled: busy,
						onClick: () =>
							pickImage( ( url, file ) =>
								put( file.id, 'عوض شد.' )
							),
					},
					source && ! removed ? 'عوض کردن' : 'گذاشتن عکس'
				),
				source &&
					! removed &&
					h(
						Button,
						{
							variant: 'tertiary',
							disabled: busy,
							onClick: () => put( 0, 'برداشته شد.' ),
						},
						'برداشتن'
					),
				changed &&
					h(
						Button,
						{
							variant: 'tertiary',
							disabled: busy,
							onClick: reset,
						},
						'برگشت به اصل'
					)
			)
		);
	}

	function Pictures( { notify, busy, setBusy } ) {
		const [ data, setData ] = useState( null );
		const [ group, setGroup ] = useState( 'menu' );
		const [ page, setPage ] = useState( '' );
		const [ only, setOnly ] = useState( false );
		const [ edited, setEdited ] = useState( false );
		const [ shown, setShown ] = useState( PICTURE_STEP );
		useEffect( () => {
			request( 'pictures' )
				.then( setData )
				.catch( ( error ) => notify( error.message, 'error' ) );
		}, [ notify ] );
		if ( ! data ) {
			return h( Spinner );
		}

		const change = async ( item, picks, message, undone ) => {
			setBusy( true );
			try {
				const { chosen } = await request( 'pictures', {
					key: item.key,
					picks,
				} );
				const next = { ...item, chosen };
				setData( ( previous ) => ( {
					...previous,
					items: previous.items.map( ( row ) =>
						row.key === item.key ? next : row
					),
				} ) );
				const text = '«' + item.label + '» ' + message;
				notify(
					undone
						? text
						: h(
								wp.element.Fragment,
								null,
								text + ' ',
								h(
									'button',
									{
										type: 'button',
										className: 'components-button is-link',
										onClick: () =>
											change(
												next,
												pickedScopes( item.chosen ),
												'به حالت قبل برگشت.',
												true
											),
									},
									'پشیمان شدم'
								)
							),
					'success'
				);
			} catch ( error ) {
				notify( error.message, 'error' );
			} finally {
				setBusy( false );
			}
		};
		const show = ( setter ) => ( value ) => {
			setter( value );
			setShown( PICTURE_STEP );
		};
		const names = Object.fromEntries(
			data.pages.map( ( { key, label } ) => [ key, label ] )
		);
		const fits = ( item ) =>
			( ! edited || Object.keys( item.chosen ).length > 0 ) &&
			( ! page || item.group === 'menu' || page in item.pages );
		const available = data.items.filter( fits );
		const list = available.filter( ( item ) => item.group === group );
		const view = data.pages.find( ( { key } ) => key === page )?.view;
		return h(
			'section',
			{ className: 'appgpt-card appgpt-pictures' },
			h( 'h2', null, 'تصویرهای سایت' ),
			h(
				'p',
				{ className: 'appgpt-note' },
				'هر تغییر همان لحظه روی سایت می‌نشیند و با بازسازی برگه یا بروزرسانی افزونه از بین نمی‌رود. کاور نوشته‌ها از خود نوشته عوض می‌شود.'
			),
			h(
				'div',
				{
					className: 'appgpt-segments',
					role: 'group',
					'aria-label': 'نوع تصویر',
				},
				Object.entries( PICTURE_GROUPS ).map( ( [ key, [ label ] ] ) =>
					h(
						'button',
						{
							key,
							type: 'button',
							'aria-pressed': key === group,
							onClick: () => show( setGroup )( key ),
						},
						label +
							' ' +
							number.format(
								available.filter(
									( item ) => item.group === key
								).length
							)
					)
				)
			),
			h(
				'div',
				{ className: 'appgpt-pictures-tools' },
				group !== 'menu' &&
					h( SelectControl, {
						label: 'برگه',
						value: page,
						options: [
							{ value: '', label: 'همه‌ی برگه‌ها' },
							...data.pages.map( ( { key, label } ) => ( {
								value: key,
								label,
							} ) ),
						],
						onChange: show( setPage ),
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
				group !== 'menu' &&
					page &&
					h( ToggleControl, {
						label: 'تغییر فقط در همین برگه',
						checked: only,
						onChange: setOnly,
						__nextHasNoMarginBottom: true,
					} ),
				h( ToggleControl, {
					label: 'فقط عوض‌شده‌ها',
					checked: edited,
					onChange: show( setEdited ),
					__nextHasNoMarginBottom: true,
				} ),
				group !== 'menu' &&
					view &&
					h(
						'a',
						{ href: view, target: '_blank', rel: 'noopener' },
						'دیدن برگه'
					)
			),
			h(
				'p',
				{ className: 'appgpt-note' },
				PICTURE_GROUPS[ group ][ 1 ]
			),
			list.length
				? h(
						'ul',
						{ className: 'appgpt-picture-list' },
						list.slice( 0, shown ).map( ( item ) =>
							h( Picture, {
								key: item.key,
								item,
								page: group === 'menu' ? '' : page,
								only: only && page !== '',
								pages: names,
								busy,
								onChange: change,
							} )
						)
					)
				: h(
						'p',
						null,
						edited
							? 'هنوز چیزی در این بخش عوض نشده است.'
							: 'این برگه چنین تصویری ندارد.'
					),
			list.length > shown &&
				h(
					'div',
					{ className: 'appgpt-gallery-more' },
					h(
						Button,
						{
							variant: 'secondary',
							onClick: () => setShown( shown + PICTURE_STEP ),
						},
						'نمایش بیشتر'
					)
				)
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
			current === 'pages' &&
				( templatesPage
					? h( Templates, { ...props, page: templatesPage } )
					: h( Pages, props ) ),
			current === 'pictures' && h( Pictures, props ),
			current === 'trend' && h( Trend, props ),
			current === 'announce' && h( Announce, props ),
			current === 'wheel' && h( Wheel, props ),
			current === 'summary' && h( Summaries, props ),
			[ 'brand', 'policy', 'prices', 'magazine' ].includes( current ) &&
				h( Settings, { ...props, group: current } ),
			question && h( ConfirmDialog, question )
		);
	}

	if ( root ) {
		createRoot( root ).render( h( App ) );
	}
} )( window.wp );
