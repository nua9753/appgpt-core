( () => {
	const { root, all, find, show, groups, on, say, paused } =
		window.appgptLanding;
	const field = find( '[data-ask]' );
	const doors = find( '[data-doors]' );
	const target = find( '[data-tone]' );
	const questions = JSON.parse( field.dataset.ask );
	const TOPICS = [
		/یارانه|دهک|هدفمند/,
		/خواب|تعبیر|کابوس/,
		/بازنشست|سابقه|سنوات|تامین اجتماعی|مستمری/,
		/ثنا|ابلاغ|عدل ایران|دادگاه|شکایت|پرونده/,
		/وام|ازدواج|قسط|ضامن/,
		/کالابرگ|کالا برگ|کوپن/,
		/ارث|وراثت|وصیت|فوت|سهم|ترکه/,
	];
	const TONES = /^appgpt-dastyar-tone-/;
	const tone = ( node ) =>
		[ ...node.classList ].find( ( name ) => TONES.test( name ) );

	let letters = questions[ groups.door.now ].length;
	let rest = 70;
	let held = false;

	const reveal = ( door ) => {
		if ( doors.scrollWidth <= doors.clientWidth + 4 ) {
			return;
		}
		setTimeout( () => {
			const box = door.getBoundingClientRect();
			const row = doors.getBoundingClientRect();
			doors.scrollBy( {
				left: box.left + box.width / 2 - row.left - row.width / 2,
			} );
		}, 60 );
	};

	const open = ( index ) => {
		if ( index !== groups.door.now ) {
			show( 'door', index );
		}
	};

	on( 'show', ( { name, index } ) => {
		if ( name !== 'door' ) {
			return;
		}
		const door = doors.children[ index ];
		say( 'target', door.getAttribute( 'aria-label' ) );
		target.classList.replace( tone( target ), tone( door ) );
		reveal( door );
	} );

	root.addEventListener( 'click', ( { target: node } ) => {
		const door = node.closest( '[data-set^="door:"]' );
		const category = node.closest( '[data-category]' );
		if ( door ) {
			letters = questions[ groups.door.now ].length;
			rest = 160;
			field.value = '';
			field.placeholder = questions[ groups.door.now ];
		}
		if ( category ) {
			const kind = category.dataset.category;
			for ( const button of all( '[data-category]' ) ) {
				button.setAttribute(
					'aria-pressed',
					String( button === category )
				);
			}
			for ( const card of all( '[data-kind]' ) ) {
				card.hidden = kind !== 'all' && card.dataset.kind !== kind;
			}
		}
	} );

	field.addEventListener( 'focus', () => {
		held = true;
		field.placeholder = 'سوالت را بنویس';
	} );
	field.addEventListener( 'blur', () => {
		held = field.value !== '';
		letters = questions[ groups.door.now ].length;
		rest = 60;
		field.placeholder = questions[ groups.door.now ];
	} );
	field.addEventListener( 'input', () => {
		const topic = TOPICS.findIndex( ( words ) =>
			words.test( field.value )
		);
		if ( topic >= 0 ) {
			open( topic );
		}
	} );
	field.form.addEventListener( 'submit', () => {
		field.value = field.value.trim() || questions[ groups.door.now ];
	} );

	setInterval( () => {
		if ( held || paused() ) {
			return;
		}
		const question = questions[ groups.door.now ];
		if ( letters < question.length ) {
			letters += 1;
			field.placeholder = question.slice( 0, letters );
			rest = 90;
			return;
		}
		rest -= 1;
		if ( rest <= 0 ) {
			letters = 0;
			open( ( groups.door.now + 1 ) % questions.length );
		}
	}, 50 );
} )();
