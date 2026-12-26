( () => {
	const { groups, counts, persian, on, say } = window.appgptLanding;
	const { after, weekday, day, label, left } = window.appgptDate;
	const POOR = { below: 3, each: 400, pays: '۲۵' };
	const OTHERS = { each: 300, pays: '۳۰' };
	const NONE = 9;

	const payday = ( wanted ) => {
		for ( let days = 0; days < 40; days += 1 ) {
			const date = after( days );
			const short =
				wanted === '۳۰' &&
				day( date ) === '۲۹' &&
				day( after( days + 1 ) ) === '۱';
			if ( day( date ) === wanted || short ) {
				return { days, date };
			}
		}
		return { days: 0, date: after( 0 ) };
	};

	const money = ( thousands ) => {
		const millions = Math.floor( thousands / 1000 );
		const rest = thousands % 1000;
		return [
			millions && `${ persian.format( millions ) } میلیون`,
			rest && `${ persian.format( rest ) } هزار`,
		]
			.filter( Boolean )
			.join( ' و ' );
	};

	const paint = () => {
		const decile = groups.decile.now;
		if ( decile === NONE ) {
			say( 'sum', 'یارانه ندارد' );
			say( 'when', 'دهک ۱۰ مشمول نیست' );
			say( 'note', 'اگر دهک را درست نمی‌دانید، اعتراض ثبت کنید.' );
			return;
		}
		const { each, pays } = decile < POOR.below ? POOR : OTHERS;
		const { days, date } = payday( pays );
		say( 'sum', `${ money( counts.people * each ) } تومان` );
		say( 'when', `${ weekday( date ) }، ${ label( date ) }` );
		say( 'note', `${ left( days ) }، به حساب سرپرست` );
	};

	on( 'show', ( { name } ) => name === 'decile' && paint() );
	on( 'count', paint );
	paint();
} )();
