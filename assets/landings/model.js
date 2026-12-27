( () => {
	const root = document.querySelector( '.appgpt-landing' );
	if ( ! root ) {
		return;
	}

	const kinds = root.querySelectorAll( '[data-set^="kind:"]' );
	const cards = root.querySelectorAll( '[data-kind]' );
	kinds.forEach( ( button ) =>
		button.addEventListener( 'click', () => {
			const kind = button.dataset.set.split( ':' )[ 1 ];
			cards.forEach( ( card ) => {
				card.hidden = kind !== '0' && card.dataset.kind !== kind;
			} );
		} )
	);

	const field = root.querySelector( '[data-question]' );
	const send = root.querySelector( '[data-question-send]' );
	if ( ! field || ! send ) {
		return;
	}

	const update = () => {
		const question = field.value.trim();
		send.href = question
			? `/chat?q=${ encodeURIComponent( question ) }`
			: '/chat';
	};
	field.addEventListener( 'input', update );
	root.querySelectorAll( '[data-fill]' ).forEach( ( button ) =>
		button.addEventListener( 'click', () => {
			field.value = button.dataset.fill;
			update();
			field.focus();
			const place = field.value.indexOf( '[' );
			if ( place >= 0 ) {
				field.setSelectionRange(
					place,
					field.value.indexOf( ']' ) + 1
				);
			}
		} )
	);
	update();
} )();
