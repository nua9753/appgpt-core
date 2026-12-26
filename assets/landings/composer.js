( () => {
	const { root, find, show, groups, paused, on, calm } = window.appgptLanding;
	const typed = find( '[data-script]' );
	const prompt = find( '[data-prompt]' );
	const send = find( '[data-mode-send]' );
	const improve = find( '[data-toggle="improve"]' );
	const orbit = find( '[data-orbit]' );
	const ray = find( '[data-ray]' );
	const deck = [ ...root.querySelectorAll( '[data-place]' ) ];
	const script = JSON.parse( typed.dataset.script );
	const hints = JSON.parse( prompt.dataset.placeholders || '[]' );
	const modes = [ 'auto', 'chat', 'image', 'video', 'music' ];
	const follows = ! orbit;
	const cards = orbit ? [ ...orbit.children ] : [];
	const around = script.length;

	let line = 0;
	let letters = 0;
	let rest = 0;
	let only = -1;
	let auto = true;
	let leaving = false;

	const mode = () => groups.mode.now;

	const sharpen = ( part ) => {
		cards[ line ]?.style.setProperty(
			'--distance',
			Math.round( ( 1 - part ) * 18 )
		);
		ray?.classList.toggle( 'is-on', part < 1 );
		ray?.classList.toggle( 'is-done', part >= 1 );
	};

	const turn = () => {
		cards.forEach( ( card, index ) => {
			const place = ( ( index - line + around + 7 ) % around ) - 7;
			const before = Number( card.style.getPropertyValue( '--slot' ) );
			card.style.transition =
				Math.abs( place - before ) > 6 ? 'none' : '';
			card.style.setProperty( '--slot', place );
			card.classList.toggle( 'is-on', place === 0 );
			card.classList.toggle( 'is-far', Math.abs( place ) === 2 );
			card.classList.toggle( 'is-away', Math.abs( place ) > 2 );
			card.tabIndex = Math.abs( place ) > 2 ? -1 : 0;
		} );
		sharpen( auto ? 0 : 1 );
	};

	const deal = () => {
		deck.forEach( ( card, index ) => {
			card.dataset.place = ( index - line + deck.length ) % deck.length;
		} );
	};

	const address = () => {
		const text = prompt.value.trim();
		const better =
			text && improve?.getAttribute( 'aria-pressed' ) === 'true'
				? '. پیش از ساخت، متن من را کامل‌تر کن.'
				: '';
		const query = new URLSearchParams();
		if ( mode() ) {
			query.set( 'mode', modes[ mode() ] );
		}
		if ( text ) {
			query.set( 'q', text + better );
		}
		send.href = '/chat' + ( query.size ? `?${ query }` : '' );
	};

	const next = ( from ) => {
		let index = from % around;
		while ( only > 0 && script[ index ][ 0 ] !== only ) {
			index = ( index + 1 ) % around;
		}
		line = index;
		letters = 0;
		leaving = false;
		turn();
		const wanted = follows && only < 0 ? script[ index ][ 0 ] : only;
		if ( wanted >= 0 && wanted !== mode() ) {
			show( 'mode', wanted );
		}
	};

	const write = () => {
		if ( paused() || ! auto ) {
			return;
		}
		const text = script[ line ][ 1 ];
		if ( leaving ) {
			letters = follows ? 0 : letters - 2;
			if ( letters <= 0 ) {
				next( line + 1 );
			}
		} else if ( letters < text.length ) {
			letters += 1;
			if ( letters === text.length ) {
				rest = follows ? 75 : 64;
				deal();
			}
		} else {
			rest -= 1;
			leaving = rest <= 0;
		}
		typed.textContent = script[ line ][ 1 ].slice( 0, letters );
		if ( ! leaving ) {
			sharpen( letters / script[ line ][ 1 ].length );
		}
	};

	const demo = ( running ) => {
		auto = running;
		typed.hidden = ! running;
	};

	on( 'show', ( { name, index } ) => {
		if ( name !== 'mode' ) {
			return;
		}
		root.dataset.mode = index;
		if ( hints.length ) {
			prompt.placeholder = hints[ index ];
		}
		address();
	} );

	root.addEventListener( 'click', ( { target } ) => {
		const button = target.closest( '[data-set^="mode:"]' );
		if ( button ) {
			only = Number( button.dataset.set.split( ':' )[ 1 ] );
			if ( ! prompt.value.trim() ) {
				demo( true );
			}
			next( line );
		}
		address();
	} );

	prompt.addEventListener( 'focus', () => {
		demo( false );
		sharpen( 1 );
	} );
	prompt.addEventListener( 'blur', () => demo( ! prompt.value.trim() ) );
	prompt.addEventListener( 'input', address );
	prompt.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Enter' && ! event.shiftKey ) {
			event.preventDefault();
			address();
			send.click();
		}
	} );

	root.dataset.mode = mode();
	prompt.placeholder = hints[ mode() ] || prompt.placeholder;
	typed.textContent = '';
	if ( calm ) {
		deal();
	}
	setInterval( write, follows ? 50 : 45 );
} )();
