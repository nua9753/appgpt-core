( () => {
	const { find, groups, counts, persian, on, say } = window.appgptLanding;
	const { after, weekday, label } = window.appgptDate;
	const NOTICES = [
		[ 'تجدیدنظرخواهی', 20, 'ماده ۳۳۶ آیین دادرسی مدنی' ],
		[ 'واخواهی', 20, 'ماده ۳۰۶ آیین دادرسی مدنی' ],
		[ 'کامل کردن دادخواست', 10, 'ماده ۵۴ آیین دادرسی مدنی' ],
		[ 'اعتراض به قرار', 10, 'ماده ۲۷۰ آیین دادرسی کیفری' ],
		[ 'پرداخت یا معرفی مال', 10, 'ماده ۳۴ اجرای احکام مدنی' ],
	];
	const row = find( '[data-days]' );

	const mark = ( index, total ) => {
		if ( index === total ) {
			return 'is-end';
		}
		if ( index === counts.days ) {
			return 'is-now';
		}
		return index < counts.days ? 'is-past' : '';
	};

	const hint = ( left, date ) => {
		if ( left < 0 ) {
			return 'همین امروز با وکیل یا شماره ۱۲۹ مشورت کنید.';
		}
		return left
			? `${ weekday( date ) }، ${ persian.format( left ) } روز دیگر`
			: `همین امروز، ${ weekday( date ) }`;
	};

	const paint = () => {
		const [ act, total, law ] = NOTICES[ groups.notice.now ];
		const left = total - counts.days;
		const date = after( left );
		say( 'act', act );
		say( 'law', `${ law }، مهلت ${ persian.format( total ) } روز` );
		say( 'day', left < 0 ? 'مهلت گذشته' : label( date ) );
		say( 'left', hint( left, date ) );
		row.replaceChildren(
			...Array.from( { length: total + 1 }, ( _, index ) => {
				const dot = document.createElement( 'i' );
				dot.className = mark( index, total );
				return dot;
			} )
		);
	};

	on( 'show', ( { name } ) => name === 'notice' && paint() );
	on( 'count', paint );
	paint();
} )();
