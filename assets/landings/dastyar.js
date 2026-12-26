( () => {
	const { root, persian } = window.appgptLanding;
	const DAY = 86400000;
	const format = ( options ) => ( date ) =>
		new Intl.DateTimeFormat( 'fa-IR-u-ca-persian', {
			timeZone: 'Asia/Tehran',
			...options,
		} ).format( date );
	const weekday = format( { weekday: 'long' } );
	const day = format( { day: 'numeric' } );
	const month = format( { month: 'long' } );

	window.appgptDate = {
		after: ( days ) => new Date( Date.now() + days * DAY ),
		weekday,
		day,
		label: ( date ) => `${ day( date ) } ${ month( date ) }`,
		left: ( days ) => {
			if ( days < 2 ) {
				return days ? 'فردا' : 'همین امروز';
			}
			return `${ persian.format( days ) } روز دیگر`;
		},
	};

	for ( const form of root.querySelectorAll( 'form' ) ) {
		form.addEventListener( 'submit', () => {
			const field = form.elements.q;
			field.value = field.value.trim();
		} );
	}
} )();
