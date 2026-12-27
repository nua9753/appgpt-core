( () => {
	const { counts, persian, on, say } = window.appgptLanding;
	const MILLION = 1000000;
	const RATE = 0.04 / 12;
	const MONTHS = 120;
	const loan = ( age, limit ) => ( age < limit ? 350 : 300 );

	const paint = () => {
		const groom = loan( counts.groom, 25 );
		const bride = loan( counts.bride, 23 );
		const total = groom + bride;
		const monthly =
			( total * MILLION * RATE ) / ( 1 - ( 1 + RATE ) ** -MONTHS );
		const thousands = Math.round( monthly / 10000 ) * 10;
		const rest = thousands % 1000;
		say( 'hv', persian.format( groom ) );
		say( 'wv', persian.format( bride ) );
		say( 'tot', persian.format( total ) );
		say(
			'ins',
			`${ persian.format( Math.floor( thousands / 1000 ) ) } میلیون` +
				( rest ? ` و ${ persian.format( rest ) } هزار` : '' )
		);
	};

	on( 'count', paint );
	paint();
} )();
