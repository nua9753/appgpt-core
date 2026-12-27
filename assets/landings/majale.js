( () => {
	const root = document.querySelector( '.appgpt-landing' );
	if ( ! root ) {
		return;
	}

	const BEAT = 55;
	const WAIT = 24;
	const find = ( selector, host = root ) => host.querySelector( selector );
	const all = ( selector, host = root ) => [
		...host.querySelectorAll( selector ),
	];
	const persian = new Intl.NumberFormat( 'fa-IR' );
	const clamp = ( value ) => Math.max( 0, Math.min( 1, value ) );

	const split = ( text ) => {
		const words = [];
		const walker = document.createTreeWalker(
			text,
			window.NodeFilter.SHOW_TEXT
		);
		const nodes = [];
		while ( walker.nextNode() ) {
			nodes.push( walker.currentNode );
		}
		for ( const node of nodes ) {
			const pieces = node.data.split( /(\s+)/ ).map( ( piece ) => {
				if ( ! piece.trim() ) {
					return piece;
				}
				const word = document.createElement( 'span' );
				word.textContent = piece;
				words.push( word );
				return word;
			} );
			node.replaceWith( ...pieces );
		}
		return words;
	};

	const startReply = ( reply ) => {
		const text = find( '[data-stream]', reply );
		const dots = find( '.appgpt-majale-dots', reply );
		if ( ! text || ! dots ) {
			return;
		}
		const words = split( text );
		const figure = find( 'figure', reply );
		let clock = 0;
		const play = () => {
			clearInterval( clock );
			let beat = -WAIT;
			words.forEach( ( word ) => {
				word.style.opacity = 0;
			} );
			dots.style.display = 'flex';
			if ( figure ) {
				figure.style.opacity = 0.2;
			}
			clock = setInterval( () => {
				beat += 1;
				if ( beat < 0 ) {
					[ ...dots.children ].forEach( ( dot, index ) => {
						const lit = ( beat + WAIT - index * 2 ) % 9 < 4;
						dot.style.opacity = lit ? 1 : 0.35;
					} );
					return;
				}
				if ( beat === 0 ) {
					dots.style.display = '';
					if ( figure ) {
						figure.style.opacity = '';
					}
				}
				if ( words[ beat ] ) {
					words[ beat ].style.opacity = '';
					return;
				}
				clearInterval( clock );
			}, BEAT );
		};
		play();
		all( '[data-again]' ).forEach( ( button ) =>
			button.addEventListener( 'click', play )
		);
	};

	const startCaret = ( caret ) =>
		setInterval( () => {
			caret.style.opacity = caret.style.opacity === '0' ? 1 : 0;
		}, 530 );

	const startLinks = () => {
		const note = find( '[data-copied]' );
		let clock = 0;
		all( '[data-link]' ).forEach( ( button ) => {
			const name = button.getAttribute( 'aria-label' );
			button.addEventListener( 'click', async () => {
				try {
					await navigator.clipboard.writeText( button.dataset.link );
				} catch {
					return;
				}
				button.setAttribute( 'aria-label', 'لینک کپی شد' );
				if ( note ) {
					note.textContent = 'لینک کپی شد';
				}
				clearTimeout( clock );
				clock = setTimeout( () => {
					button.setAttribute( 'aria-label', name );
					if ( note ) {
						note.textContent = '';
					}
				}, 1800 );
			} );
		} );
	};

	const startLike = ( button ) => {
		const key = `appgpt-like-${ button.dataset.like }`;
		const show = ( liked ) =>
			button.setAttribute( 'aria-pressed', String( liked ) );
		try {
			show( window.localStorage.getItem( key ) === '1' );
		} catch {}
		button.addEventListener( 'click', () => {
			const liked = button.getAttribute( 'aria-pressed' ) !== 'true';
			show( liked );
			try {
				if ( liked ) {
					window.localStorage.setItem( key, '1' );
				} else {
					window.localStorage.removeItem( key );
				}
			} catch {}
		} );
	};

	const startContents = ( sections ) => {
		const lists = all( '[data-toc]' ).map( ( list ) => all( 'li', list ) );
		const rings = all( '.appgpt-majale-ring' );
		const numbers = all( '[data-toc-now]' );
		const notes = all( '[data-toc-left]' );
		const about = notes[ 0 ]?.textContent;
		const minutes = Number( find( '[data-toc]' ).dataset.minutes ) || 1;
		const total = sections.length;
		let queued = false;
		const track = () => {
			queued = false;
			const line = Math.min( window.innerHeight, 1000 ) * 0.4;
			const boxes = sections.map( ( section ) =>
				section.getBoundingClientRect()
			);
			const now = boxes.findLastIndex( ( box ) => box.top <= line );
			const box = boxes[ Math.max( now, 0 ) ];
			const part = now < 0 ? 0 : clamp( ( line - box.top ) / box.height );
			const whole = now < 0 ? 0 : ( now + part ) / total;
			const done = now === total - 1 && part > 0.92;
			const left = Math.max( Math.ceil( minutes * ( 1 - whole ) ), 1 );
			const count = done ? total : Math.max( now + 1, 1 );
			let note = `از ${ persian.format(
				total
			) } بخش، ${ persian.format( left ) } دقیقه مانده`;
			if ( done ) {
				note = 'همه را خواندید';
			} else if ( now < 0 ) {
				note = about;
			}
			rings.forEach( ( ring ) =>
				ring.style.setProperty( '--position', `${ whole * 100 }%` )
			);
			numbers.forEach( ( number ) => {
				number.textContent = persian.format( count );
			} );
			notes.forEach( ( item ) => {
				item.textContent = note;
			} );
			lists.flat().forEach( ( item, place ) => {
				const index = place % total;
				item.classList.toggle( 'is-done', done || index < now );
				item.classList.toggle( 'is-on', ! done && index === now );
				item.firstElementChild.style.setProperty(
					'--panel',
					index === now ? `${ part * 100 }%` : '0%'
				);
			} );
		};
		const queue = () => {
			if ( ! queued ) {
				queued = true;
				window.requestAnimationFrame( track );
			}
		};
		window.addEventListener( 'scroll', queue, { passive: true } );
		window.addEventListener( 'resize', queue );
		track();
	};

	const startDock = ( dock ) => {
		const field = find( '[data-dock-field]', dock );
		const greeting = find( '[data-greeting]', dock );
		const hello = greeting.firstElementChild;
		const ideas = find( '[data-suggestions]', dock );
		const own = find( '[data-own]', dock );
		const reply = find( '[data-own-reply]', dock );
		const sheet = find( '[data-toc]', dock );
		const opener = find( '[data-toc-open]', dock );
		let closed = false;
		let asked = false;
		const show = () => {
			const question = field.value.trim();
			hello.hidden = closed || !! question;
			ideas.hidden = closed || ! asked || !! question;
			own.hidden = ! question;
			reply.hidden = ! question;
			own.textContent = question;
			greeting.classList.toggle( 'is-on', !! question || ! ideas.hidden );
			greeting.hidden = closed && ! question;
		};
		const openSheet = ( open ) => {
			sheet.hidden = ! open;
			opener.setAttribute( 'aria-expanded', String( open ) );
		};
		field.addEventListener( 'focus', () => {
			asked = true;
			closed = false;
			show();
		} );
		field.addEventListener( 'input', show );
		find( '[data-greeting-close]', dock ).addEventListener( 'click', () => {
			closed = true;
			asked = false;
			show();
		} );
		if ( sheet && opener ) {
			opener.addEventListener( 'click', () => openSheet( sheet.hidden ) );
			sheet.addEventListener( 'click', ( event ) => {
				if ( event.target.closest( 'a' ) ) {
					openSheet( false );
				}
			} );
		}
		dock.addEventListener( 'keydown', ( event ) => {
			if ( event.key !== 'Escape' ) {
				return;
			}
			if ( sheet && ! sheet.hidden ) {
				openSheet( false );
				opener.focus();
				return;
			}
			asked = false;
			show();
		} );
	};

	const startMaker = ( maker ) => {
		const field = find( 'input[name="q"]', maker );
		const tabs = all( '[data-hint]', maker );
		let work = tabs[ 0 ].dataset.work;
		tabs.forEach( ( tab ) =>
			tab.addEventListener( 'click', () => {
				tabs.forEach( ( item ) =>
					item.setAttribute( 'aria-pressed', String( item === tab ) )
				);
				work = tab.dataset.work;
				field.placeholder = tab.dataset.hint;
				field.focus();
			} )
		);
		field.form.addEventListener( 'formdata', ( event ) =>
			event.formData.set( 'q', `${ work }: ${ field.value.trim() }` )
		);
	};

	const startLost = ( button ) =>
		button.form.addEventListener( 'submit', ( event ) => {
			find( 'input[type="text"]', button.form ).name =
				event.submitter === button ? 'q' : 's';
		} );

	const each = ( selector, start ) => all( selector ).forEach( start );
	each( '[data-reply]', startReply );
	each( '.appgpt-majale-caret', startCaret );
	each( '[data-like]', startLike );
	each( '[data-dock]', startDock );
	each( '[data-maker]', startMaker );
	each( '[data-chat]', startLost );
	startLinks();
	const sections = all( '[data-section]' );
	if ( sections.length ) {
		startContents( sections );
	}
} )();
