( () => {
	const { find, groups, counts, persian, on, say } = window.appgptLanding;
	const YEAR = 12;
	const FULL = 30 * YEAR;
	const SPAN = 35 * YEAR;
	const LAW = 1403 * YEAR + 4;
	const MONTHS = [
		'فروردین',
		'اردیبهشت',
		'خرداد',
		'تیر',
		'مرداد',
		'شهریور',
		'مهر',
		'آبان',
		'آذر',
		'دی',
		'بهمن',
		'اسفند',
	];
	const AGES = [
		{ early: 50, normal: 60, last: 62, cap: 35 },
		{ early: 45, normal: 55, last: 55, cap: 30 },
	];

	const today = () => {
		const part = ( options ) =>
			Number(
				new Intl.DateTimeFormat( 'en-u-ca-persian', {
					timeZone: 'Asia/Tehran',
					...options,
				} )
					.format( new Date() )
					.replace( /\D/g, '' )
			);
		return (
			part( { year: 'numeric' } ) * YEAR +
			part( { month: 'numeric' } ) -
			1
		);
	};

	const span = ( months ) =>
		[
			months >= YEAR &&
				`${ persian.format( Math.floor( months / YEAR ) ) } سال`,
			months % YEAR && `${ persian.format( months % YEAR ) } ماه`,
		]
			.filter( Boolean )
			.join( ' و ' );

	const extra = ( years ) => {
		if ( years >= 28 ) {
			return 0;
		}
		if ( years < 15 ) {
			return 60;
		}
		const each = [
			[ 25, 2 ],
			[ 20, 3 ],
			[ 15, 4 ],
		].find( ( [ from ] ) => years >= from )[ 1 ];
		return ( 30 - years ) * each;
	};

	const part = ( name, months ) =>
		find( `[data-part="${ name }"]` ).style.setProperty(
			'--part',
			`${ ( ( months / SPAN ) * 100 ).toFixed( 2 ) }%`
		);

	const paint = () => {
		const { early, normal, last, cap } = AGES[ groups.gender.now ];
		const { age, years } = counts;
		const now = today();
		const at = ( wanted ) => now + ( wanted - age ) * YEAR;
		const lastAge = persian.format( last );
		const added = Math.min( extra( years ), cap * YEAR - FULL );
		const needed = FULL + added;
		const full = LAW + needed - years * YEAR;
		const before = LAW + FULL - years * YEAR;

		let end = full;
		let why = added
			? `قانون جدید ${ span( added ) } به سابقه لازم شما اضافه کرده است.`
			: 'قانون جدید چیزی به ۳۰ سال سابقه لازم شما اضافه نمی‌کند.';
		if ( added && at( last ) < full ) {
			end = Math.max( at( last ), before );
			why = `پیش از کامل شدن سابقه به ${ lastAge } سالگی می‌رسید و افزایش قانون جدید همان‌جا متوقف می‌شود.`;
		}
		if ( end < at( early ) && needed < SPAN ) {
			end = at( early );
			why = `سابقه زودتر کامل می‌شود، ولی با کمتر از ۳۵ سال سابقه باید به ${ persian.format(
				early
			) } سالگی برسید.`;
		}
		const done = end <= now;
		if ( ! done && at( normal ) < end ) {
			why += ` در ${ persian.format(
				normal
			) } سالگی با سابقه کمتر هم می‌شود درخواست داد، با حقوق کمتر.`;
		}
		const months = age * YEAR + ( done ? 0 : end - now );

		part( 'done', years * YEAR );
		part( 'left', Math.max( 0, FULL - years * YEAR ) );
		part( 'added', added );
		say(
			'need',
			span( end < full && added ? end - LAW + years * YEAR : needed )
		);
		say(
			'date',
			done
				? 'همین حالا'
				: `${ MONTHS[ end % YEAR ] } ${ persian.format(
						Math.floor( end / YEAR )
					) }`
		);
		say(
			'ageAt',
			`حدود ${ persian.format( Math.floor( months / YEAR ) ) } سال`
		);
		say(
			'note',
			done
				? 'سابقه و سن شما کامل است. درخواست را از خدمات غیرحضوری یا شعبه بدهید.'
				: why
		);
	};

	on( 'show', ( { name } ) => name === 'gender' && paint() );
	on( 'count', () => {
		const most = Math.max( 0, counts.age - 17 );
		if ( counts.years > most ) {
			counts.years = most;
			find( '[data-amount="years"]' ).textContent =
				persian.format( most );
		}
		paint();
	} );
	paint();
} )();
