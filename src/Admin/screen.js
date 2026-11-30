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
	} = wp.components;
	const tabs = {
		pages: 'برگه‌ها',
		pricing: 'قیمت‌ها',
		brand: 'برند',
		policy: 'سیاست بازگشت وجه',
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
			tab === 'pages'
				? h( Pages, { notify, busy, setBusy } )
				: h( Settings, {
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
