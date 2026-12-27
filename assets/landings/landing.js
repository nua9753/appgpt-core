( () => {
	const root = document.querySelector( '.appgpt-landing' );
	if ( ! root ) {
		return;
	}

	const TICK = 50;
	const PACE = {
		step: 90,
		example: 70,
		card: 76,
		lyric: 48,
		scene: 28,
		shot: 50,
	};
	const PACES = {
		aks: { example: 56 },
		video: { step: 110, example: 110 },
		khane: { clip: 135, step: 135 },
		irani: { step: 110 },
		danlod: { screen: 68, ability: 68, install: 102 },
		gheymat: { step: 88 },
	};
	const QUIET = [ 'khane', 'irani', 'danlod' ];
	const HOLD = { video: 8 };
	const look = root.dataset.look;
	const pace = { ...PACE, ...PACES[ look ] };
	const hold = HOLD[ look ] || 4.5;

	const all = ( selector, host = root ) => [
		...host.querySelectorAll( selector ),
	];
	const find = ( selector ) => root.querySelector( selector );
	const { sin, abs, max, min, floor, cos } = Math;
	const persian = new Intl.NumberFormat( 'fa-IR', { useGrouping: false } );
	const digits = '۰۱۲۳۴۵۶۷۸۹';
	const amount = ( value ) =>
		persian
			.format( Math.round( value ) )
			.replace( /(?<=[۰-۹])(?=([۰-۹]{3})+$)/g, '٬' );
	const number = ( text ) =>
		Number(
			String( text )
				.replace( /[۰-۹]/g, ( digit ) => digits.indexOf( digit ) )
				.replace( /[٠-٩]/g, ( digit ) => '٠١٢٣٤٥٦٧٨٩'.indexOf( digit ) )
				.replace( /[^0-9]/g, '' )
		);
	const calm = window.matchMedia(
		'(prefers-reduced-motion: reduce)'
	).matches;

	const groups = {};
	for ( const node of all( '[data-set], [data-show], [data-only]' ) ) {
		for ( const kind of [ 'set', 'show', 'only' ] ) {
			if ( ! node.dataset[ kind ] ) {
				continue;
			}
			const [ name, index ] = node.dataset[ kind ].split( ':' );
			const group = ( groups[ name ] ??= {
				now: 0,
				count: 0,
				held: false,
				set: [],
				show: [],
				only: [],
			} );
			group[ kind ].push( [ node, +index ] );
			group.count = max( group.count, +index + 1 );
			if (
				node.classList.contains( 'is-on' ) ||
				node.getAttribute( 'aria-pressed' ) === 'true'
			) {
				group.now = +index;
			}
		}
	}

	const counts = {};
	for ( const node of all( '[data-amount][data-value]' ) ) {
		counts[ node.dataset.amount ] = +node.dataset.value;
	}

	const tell = ( name, detail ) =>
		root.dispatchEvent( new CustomEvent( `appgpt:${ name }`, { detail } ) );

	const typed = find( '[data-typed]' );
	const prompt = typed && find( '[data-prompt]' );
	const send = typed && find( '[data-send]' );
	const improve = find( '[data-toggle="improve"]' );
	const progress = find( '[data-progress]' );
	const clock = find( '[data-clock]' );
	const viewfinder = find( '[data-viewfinder]' );
	const stage = find( '[data-compare-stage]' );
	const range = find( '[data-compare]' );
	const captions = find( '[data-captions]' );
	const lines = typed ? JSON.parse( typed.dataset.typed ) : [];

	let still = calm && QUIET.includes( look );
	let paused = false;
	let letters = lines[ 0 ]?.length || 0;
	let rested = 0;
	let auto = true;
	let compared = false;
	let ticks = 0;

	const show = ( name, index ) => {
		const group = groups[ name ];
		if ( ! group ) {
			return;
		}
		group.now = index;
		for ( const [ node, at ] of group.show ) {
			node.classList.toggle(
				'is-on',
				name === 'scene' ? at <= index : at === index
			);
		}
		for ( const [ node, at ] of group.set ) {
			node.setAttribute( 'aria-pressed', String( at === index ) );
		}
		for ( const [ node, at ] of group.only ) {
			node.hidden = at !== index;
		}
		for ( const node of all( `[data-follow="${ name }"]` ) ) {
			node.dataset.frame = index;
		}
		if ( name === 'sample' ) {
			root.dataset.sample = index;
		}
		if ( name === 'example' && captions ) {
			captions.textContent =
				captions.dataset.captions.split( '|' )[ index ] || '';
		}
		if ( name === 'filter' ) {
			filter( index );
		}
		tell( 'show', { name, index } );
	};

	const count = ( rule ) => {
		const [ name, by, least, most ] = rule.split( ':' );
		counts[ name ] = max( +least, min( +most, counts[ name ] + +by ) );
		for ( const node of all( `[data-amount="${ name }"]` ) ) {
			node.textContent = persian.format( counts[ name ] );
		}
		tell( 'count', { name } );
	};

	const filter = ( index ) => {
		for ( const node of all( '[data-filter]' ) ) {
			node.classList.toggle(
				'is-dimmed',
				index > 0 && +node.dataset.filter !== index - 1
			);
		}
		for ( const node of all( '[data-filters]' ) ) {
			node.classList.toggle( 'is-single', index > 0 );
		}
	};

	const address = () => {
		if ( ! send ) {
			return;
		}
		const text = prompt?.value.trim() || lines[ sample() ] || '';
		const better =
			improve?.getAttribute( 'aria-pressed' ) === 'true'
				? '. پیش از ساخت، متن من را کامل‌تر کن.'
				: '';
		send.href =
			'/chat?mode=' +
			send.dataset.send +
			'&q=' +
			encodeURIComponent( text + better );
	};

	const sample = () => groups.sample?.now || 0;

	const paint = () => {
		if ( ! typed ) {
			return;
		}
		const line = lines[ sample() ] || '';
		typed.textContent = line.slice( 0, letters );
		typed.hidden = ! auto;
		if ( ! viewfinder ) {
			return;
		}
		const done = rested / hold;
		viewfinder.style.setProperty(
			'--distance',
			( max( 0, 1 - letters / line.length ) * 14 ).toFixed( 1 )
		);
		if ( progress ) {
			progress.style.transform = `scaleX(${ done.toFixed( 3 ) })`;
		}
		if ( clock ) {
			clock.textContent = '۰:۰' + persian.format( floor( rested ) );
		}
		const current = groups.sample?.set[ sample() ]?.[ 0 ];
		current?.style.setProperty( '--position', done.toFixed( 3 ) );
	};

	const pick = ( index ) => {
		letters = 0;
		rested = 0;
		auto = true;
		show( 'sample', index );
		address();
		paint();
	};

	const write = () => {
		const line = lines[ sample() ];
		if ( letters < line.length + 6 ) {
			letters += 1;
		} else {
			rested += TICK / 1000;
			if ( rested >= hold ) {
				pick( ( sample() + 1 ) % lines.length );
				return;
			}
		}
		paint();
	};

	setInterval( () => {
		if ( still || document.hidden ) {
			return;
		}
		ticks += 1;
		if ( lines.length && auto ) {
			write();
		}
		if ( stage && ! compared ) {
			stage.style.setProperty(
				'--compare',
				( 50 + 36 * sin( ticks / 45 ) ).toFixed( 1 )
			);
		}
		for ( const [ name, every ] of Object.entries( pace ) ) {
			const group = groups[ name ];
			if ( group && ! group.held && ticks % every === 0 ) {
				show( name, ( group.now + 1 ) % group.count );
			}
		}
	}, TICK );

	const pulse = ( time, speed, size ) => 1 + size * sin( time * speed );
	const move = ( x, y ) => `translate(${ x }px,${ y }px)`;
	const turn = ( angle ) => `rotate(${ angle.toFixed( 2 ) }deg)`;
	const up = ( size ) => move( 0, size.toFixed( 2 ) );

	const MOTIONS = {
		nudge: ( t ) => [
			up( t % 2.6 < 0.9 ? 4 * sin( ( ( t % 2.6 ) / 0.9 ) * 6.283 ) : 0 ),
		],
		'column-up': ( t, p, i ) => [
			`translate3d(0,${
				-50 * ( ( t / [ 38, 44, 50 ][ i % 3 ] ) % 1 )
			}%,0)`,
		],
		'column-down': ( t, p, i ) => [
			`translate3d(0,${
				-50 * ( 1 - ( ( t / [ 38, 44, 50 ][ i % 3 ] ) % 1 ) )
			}%,0)`,
		],
		bob: ( t, p ) => [ up( 6 * sin( p * 1.5 ) ) ],
		'bob-s': ( t, p ) => [ up( 3 * sin( p * 1.8 ) ) ],
		sway: ( t, p ) => [ turn( 5 * sin( p * 1.3 ) ) ],
		'sway-s': ( t, p ) => [ turn( 2 * sin( p * 1.4 ) ) ],
		pulse: ( t, p ) => [ `scale(${ pulse( p, 1.6, 0.05 ) })` ],
		flame: ( t, p ) => [
			`scale(${ pulse( p, 9, -0.08 ) },${ pulse( p, 7, 0.14 ) })`,
		],
		spin: ( t ) => [ turn( ( t * 24 ) % 360 ) ],
		eq: ( t, p, i ) => [
			`scaleY(${ 0.3 + 0.7 * abs( sin( p * 2.6 ) * sin( p * 1.1 + i ) ) })`,
		],
		tw: ( t, p ) => [ '', 0.55 + 0.45 * sin( p * 2.4 ) ],
		snip: ( t ) => [ `scaleX(${ 1 - 0.22 * max( 0, sin( t * 4 ) ) })` ],
		hop: ( t ) => [ up( -14 * abs( sin( t * 2.6 ) ) ) ],
		jump: ( t ) => [ up( -34 * abs( sin( t * 1.3 ) ) ) ],
		page: ( t ) => [ `scaleX(${ cos( max( 0, sin( t * 1.2 ) ) * 1.4 ) })` ],
		rise: ( t, p ) => [
			up( -5 * sin( p * 1.6 ) ),
			0.7 + 0.3 * sin( p * 1.6 ),
		],
		shake: ( t, p ) => [ move( ( 1.2 * sin( p * 22 ) ).toFixed( 2 ), 0 ) ],
		dash: ( t ) => [ up( ( t * 34 ) % 30 ) ],
		rain: ( t ) => [ up( ( ( t * 190 ) % 71 ) - 60 ) ],
		'rain-b': ( t ) => [ up( ( t * 420 ) % 540 ) ],
		ring: ( t, p, i ) => {
			const part = ( t * 0.5 + i * 0.33 ) % 1;
			return [ `scale(${ 0.5 + 0.7 * part })`, 1 - part ];
		},
		beat: ( t ) => [ `scale(${ 1 + 0.09 * abs( sin( t * 2.6 ) ) ** 8 })` ],
		beam: ( t, p ) => [ turn( 9 * sin( p ) ) ],
		shimmer: ( t ) => [ '', 0.86 + 0.14 * sin( t * 5 ) ],
		tail: ( t ) => [ turn( 8 * sin( t * 2.2 ) ) ],
		blink: ( t, p ) => [ `scaleY(${ p % 3.6 < 0.16 ? 0.1 : 1 })` ],
		nod: ( t ) => [ turn( 3 * sin( t * 1.4 ) ) ],
		umb: ( t ) => {
			const open =
				t % 7 > 6.7
					? 0.2
					: min( 1, max( 0, ( ( t % 7 ) - 0.5 ) / 0.6 ) );
			return [ `scale(${ 0.12 + 0.88 * open },${ 0.8 + 0.2 * open })` ];
		},
		hair: ( t ) => [ `skewX(${ -5 * sin( t * 1.7 ) }deg)` ],
		shoot: ( t ) => {
			const part = ( t * 0.28 ) % 1;
			return [
				move( part * 330 - 230, part * 160 - 60 ),
				part < 0.3 ? part * 3 : max( 0, 1 - ( part - 0.3 ) * 4 ),
			];
		},
		flag: ( t ) => [ `skewY(${ 7 * sin( t * 3 ) }deg)` ],
		zoom: ( t, p ) => [ `scale(${ 1.05 + 0.05 * sin( p * 0.45 ) })` ],
		shine: ( t, p, i ) => [
			`translateX(${ 130 - ( ( t * 0.22 + i * 0.13 ) % 1 ) * 260 }%)`,
		],
		frame: ( t, p, i ) => [ '', i % 8 === floor( t * 4 ) % 8 ? 1 : 0.5 ],
		wipe: ( t, p, i, node ) => {
			node.style.clipPath = `inset(0 0 0 ${ 50 + 42 * sin( p * 0.9 ) }%)`;
			return [];
		},
		wind: ( t, p, i, node ) => {
			node.setAttribute( 'scale', ( 15 * sin( t * 1.7 ) ).toFixed( 2 ) );
			return [];
		},
		mq: ( t, p, i, node, item, step ) => {
			if (
				node.matches( ':hover' ) ||
				node.contains( node.ownerDocument.activeElement )
			) {
				item.rest = ( item.rest || 0 ) + step;
			}
			const part = ( ( t - ( item.rest || 0 ) ) / 58 ) % 1;
			return [ `translate3d(${ -50 * part }%,0,0)` ];
		},
	};
	MOTIONS.string = MOTIONS.shake;
	MOTIONS.ripple = MOTIONS.ring;

	const ORIGINS = {
		'sway-s': '50% 100%',
		flame: '50% 100%',
		eq: '50% 100%',
		umb: '50% 100%',
		beam: '50% 0',
		hair: '50% 0',
		tail: '0 100%',
		page: '0 50%',
		flag: '0 50%',
		nod: '50% 90%',
	};

	const actors = new Map();
	const visible = new Set();
	const watcher = new window.IntersectionObserver(
		( entries ) => {
			for ( const { target, isIntersecting } of entries ) {
				visible[ isIntersecting ? 'add' : 'delete' ]( target );
			}
		},
		{ rootMargin: '120px' }
	);
	all( '[data-motion]' ).forEach( ( node, index ) => {
		const kind = node.dataset.motion;
		if ( ! MOTIONS[ kind ] ) {
			return;
		}
		const host = node.closest( 'svg' ) || node.parentElement;
		if ( node.ownerSVGElement ) {
			node.style.transformBox = 'fill-box';
		}
		node.style.transformOrigin = ORIGINS[ kind ] || '50% 50%';
		if ( ! actors.has( host ) ) {
			actors.set( host, [] );
			watcher.observe( host );
		}
		actors.get( host ).push( { node, kind, index } );
	} );

	let last = 0;
	let time = 0;
	const flow = ( now ) => {
		window.requestAnimationFrame( flow );
		if ( now - last < 30 ) {
			return;
		}
		const step = min( 100, now - ( last || now ) ) / 1000;
		last = now;
		if ( still ) {
			return;
		}
		time += step;
		for ( const host of visible ) {
			for ( const actor of actors.get( host ) ) {
				const { node, kind, index } = actor;
				const [ transform, opacity ] = MOTIONS[ kind ](
					time,
					time + index * 0.73,
					index,
					node,
					actor,
					step
				);
				if ( transform ) {
					node.style.transform = transform;
				}
				if ( opacity !== undefined ) {
					node.style.opacity = opacity.toFixed( 3 );
				}
			}
		}
	};
	window.requestAnimationFrame( flow );

	const settle = () => {
		root.classList.toggle( 'is-paused', still );
		root.classList.toggle( 'is-ready', ! still );
		for ( const node of all( '[data-toggle="motion"][aria-pressed]' ) ) {
			node.setAttribute( 'aria-pressed', String( still ) );
		}
	};
	const pause = () => {
		still = ! still;
		paused = still;
		settle();
	};

	const stores = ( button, open ) => {
		const box = button.closest( '[data-download]' );
		const next = open ?? ! box.classList.contains( 'is-open' );
		box.classList.toggle( 'is-open', next );
		button.setAttribute( 'aria-expanded', String( next ) );
		box.closest( '[data-sticky]' )?.classList.toggle( 'is-expanded', next );
	};

	const copy = async ( button ) => {
		const label = button.querySelector( 'span' ) || button;
		const text = label.textContent;
		try {
			await navigator.clipboard.writeText( button.dataset.copy );
		} catch {
			return;
		}
		label.textContent = 'کپی شد';
		setTimeout( () => {
			label.textContent = text;
		}, 1800 );
	};

	root.addEventListener( 'click', ( { target } ) => {
		const button = target.closest(
			'[data-set], [data-toggle], [data-copy], [data-count]'
		);
		if ( ! button ) {
			return;
		}
		const { set, toggle } = button.dataset;
		if ( set ) {
			const [ name, index ] = set.split( ':' );
			if ( name === 'sample' ) {
				pick( +index );
				return;
			}
			groups[ name ].held = true;
			show( name, +index );
		} else if ( button.dataset.count ) {
			count( button.dataset.count );
		} else if ( toggle === 'download' ) {
			stores( button );
		} else if ( toggle === 'motion' ) {
			pause();
		} else if ( toggle === 'improve' ) {
			const on = button.getAttribute( 'aria-pressed' ) !== 'true';
			button.setAttribute( 'aria-pressed', String( on ) );
			address();
		} else if ( button.dataset.copy && ! button.dataset.busy ) {
			button.dataset.busy = '1';
			copy( button );
			setTimeout( () => delete button.dataset.busy, 1900 );
		}
	} );

	document.addEventListener( 'keydown', ( { key } ) => {
		if ( key === 'Escape' ) {
			all( '[data-download].is-open [data-toggle]' ).forEach(
				( button ) => stores( button, false )
			);
		}
	} );

	prompt?.addEventListener( 'focus', () => {
		auto = false;
		paint();
	} );
	prompt?.addEventListener( 'blur', () => {
		if ( ! prompt.value.trim() ) {
			pick( sample() );
		}
	} );
	prompt?.addEventListener( 'input', address );
	prompt?.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Enter' && ! event.shiftKey && send ) {
			event.preventDefault();
			address();
			send.click();
		}
	} );

	range?.addEventListener( 'input', () => {
		compared = true;
		stage?.style.setProperty( '--compare', range.value );
	} );

	const singer = find( '[data-song-name]' );
	singer?.addEventListener( 'input', () => {
		const text = singer.value.trim() || singer.defaultValue;
		all( '[data-song]' ).forEach( ( node ) => {
			node.textContent = text;
		} );
	} );

	const bar = find( '[data-sticky]' );
	const sentinel = find( '[data-sentinel]' );
	if ( bar && sentinel ) {
		new window.IntersectionObserver(
			( entries ) => {
				const seen = entries[ entries.length - 1 ].isIntersecting;
				bar.classList.toggle( 'is-visible', ! seen );
				bar.toggleAttribute( 'inert', seen );
				if ( seen ) {
					all( '[data-toggle="download"]', bar ).forEach(
						( button ) => stores( button, false )
					);
				}
			},
			{ rootMargin: '0px 0px 100000px 0px' }
		).observe( sentinel );
	}

	if ( lines.length ) {
		letters = 0;
		paint();
	}
	settle();

	window.appgptLanding = {
		root,
		all,
		find,
		show,
		groups,
		counts,
		amount,
		number,
		persian,
		calm,
		paused: () => paused || document.hidden,
		on: ( name, run ) =>
			root.addEventListener( `appgpt:${ name }`, ( { detail } ) =>
				run( detail )
			),
		say: ( name, text ) => {
			for ( const node of all( `[data-out="${ name }"]` ) ) {
				node.textContent = text;
			}
		},
	};
} )();
