( () => {
	const {
		root,
		all,
		find,
		show,
		groups,
		counts,
		amount,
		number,
		persian,
		on,
		say,
	} = window.appgptLanding;
	const KINDS = {
		message: 'پیام',
		image: 'عکس',
		video: 'ویدیو',
		song: 'آهنگ',
		podcast: 'دقیقه پادکست',
	};
	const names = Object.keys( KINDS );
	const LEAST = 20000;
	const MOST = 20000000;
	const GIFTS = [ 0.1, 0.05, 0 ];
	const TERMS = [
		'مانده شارژ بعد از ۳۰ روز از بین می‌رود.',
		'مانده شارژ بعد از ۹۰ روز از بین می‌رود.',
		'این شارژ تاریخ پایان ندارد.',
	];
	const need = find( '[data-need]' );
	const models = find( '[data-models]' );
	const field = find( '[data-sum-field]' );
	const mix = find( '[data-mix]' );
	const plans = all( '[data-sum]' );
	const rate = ( name ) => {
		const select = find( `[data-model="${ name }"]` );
		return number( select.selectedOptions[ 0 ].dataset.price );
	};
	const base = ( name ) =>
		number( find( `[data-model="${ name }"]` ).options[ 0 ].dataset.price );
	const clamp = ( sum ) => Math.max( LEAST, Math.min( MOST, sum ) );

	let sum = Number( plans[ 0 ].dataset.sum );
	let started = -1;

	const label = () => {
		const plan = plans.find( ( button ) => +button.dataset.sum === sum );
		const name = plan?.querySelector( 'span' );
		return name ? name.textContent : 'مبلغ دلخواه';
	};

	const hint = ( total ) => {
		if ( total < LEAST ) {
			return `کمترین مبلغ خرید ${ amount( LEAST ) } تومان است.`;
		}
		return total > MOST
			? `بیشترین مبلغ هر خرید ${ amount( MOST ) } تومان است.`
			: 'هزینه تقریبی هر کار';
	};

	const paint = () => {
		const needs = groups.mode.now === 0;
		const costs = names.map( ( name ) => rate( name ) * counts[ name ] );
		const total = costs.reduce( ( before, cost ) => before + cost, 0 );
		const pay = needs ? clamp( total ) : sum;
		const term = groups.term.now;
		const gift = Math.round( pay * GIFTS[ term ] );
		const balance = pay + gift;

		names.forEach( ( name, index ) => {
			const many = Math.floor( balance / base( name ) );
			find( `[data-rate="${ name }"]` ).textContent = amount(
				rate( name )
			);
			say(
				`label-${ name }`,
				needs
					? `${ persian.format( counts[ name ] ) } ${ KINDS[ name ] }`
					: KINDS[ name ]
			);
			if ( needs ) {
				say( `worth-${ name }`, amount( costs[ index ] ) );
			} else {
				say(
					`worth-${ name }`,
					many ? persian.format( many ) : 'کافی نیست'
				);
			}
			find( `[data-item="${ name }"]` ).classList.toggle(
				'is-off',
				needs && ! counts[ name ]
			);
			find( `[data-part="${ name }"]` ).style.setProperty(
				'--part',
				costs[ index ]
			);
		} );
		mix.hidden = ! needs || ! total;
		for ( const button of plans ) {
			button.setAttribute(
				'aria-pressed',
				String( +button.dataset.sum === sum )
			);
		}
		say( 'title', needs ? 'حساب بر اساس نیاز' : label() );
		say( 'pay', amount( pay ) );
		say( 'gift', gift ? `${ amount( gift ) } تومان` : 'ندارد' );
		say( 'balance', amount( balance ) );
		say( 'term', TERMS[ term ] );
		say(
			'hint',
			needs ? hint( total ) : 'با این موجودی یکی از این‌ها را می‌سازید'
		);
		say(
			'start-0',
			started === 0 ? 'بالای صفحه آماده است' : 'حساب می‌کنم'
		);
		say(
			'start-1',
			started === 1 ? 'بالای صفحه آماده است' : 'پلن می‌خواهم'
		);
	};

	const spend = ( value ) => {
		sum = clamp( value );
		field.value = amount( sum );
	};

	root.addEventListener( 'click', ( { target } ) => {
		const button = target.closest( 'button' );
		if ( ! button ) {
			return;
		}
		if ( button.dataset.sum ) {
			spend( +button.dataset.sum );
		} else if ( button.dataset.usage ) {
			button.dataset.usage.split( ',' ).forEach( ( value, index ) => {
				const name = names[ index ];
				counts[ name ] = +value;
				find( `[data-amount="${ name }"]` ).textContent =
					persian.format( value );
			} );
		} else if ( button.dataset.start ) {
			started = +button.dataset.start;
			show( 'mode', started );
			need.closest( 'section' ).scrollIntoView( { block: 'start' } );
		} else if ( button === models ) {
			const open = root.classList.toggle( 'is-picking' );
			models.setAttribute( 'aria-pressed', String( open ) );
			if ( ! open ) {
				all( '[data-model]' ).forEach( ( select ) => {
					select.selectedIndex = 0;
				} );
			}
		} else {
			return;
		}
		paint();
	} );
	field.addEventListener( 'input', () => {
		const typed = number( field.value );
		field.value = typed ? amount( typed ) : '';
		sum = clamp( typed );
		paint();
	} );
	field.addEventListener( 'blur', () => spend( sum ) );
	all( '[data-model]' ).forEach( ( select ) =>
		select.addEventListener( 'change', paint )
	);
	on( 'show', ( { name } ) => {
		if ( name === 'mode' || name === 'term' ) {
			paint();
		}
	} );
	on( 'count', paint );
	spend( sum );
	paint();
} )();
