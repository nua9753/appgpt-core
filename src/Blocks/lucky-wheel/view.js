( function () {
	'use strict';

	const SPEED = 780; // Degrees per second while the wheel waits for the answer.
	const STORE = 'appgpt-wheel';

	document.querySelectorAll( '.appgpt-gardoone' ).forEach( ( root ) => {
		const find = ( selector ) => root.querySelector( selector );
		const button = find( 'button.appgpt-gardoone-go' );
		const box = find( '.appgpt-gardoone-wheel' );
		const turn = find( '.appgpt-gardoone-turn' );
		const pin = find( '.appgpt-gardoone-pin' );
		const eyes = find( '.appgpt-gardoone-eyes' );
		const status = find( '.appgpt-gardoone-status' );
		const sound = find( '.appgpt-gardoone-sound' );
		const win = find( '.appgpt-gardoone-win' );
		const slices = [ ...root.querySelectorAll( '.appgpt-gardoone-turn [data-key]' ) ];
		const step = 360 / ( slices.length || 1 );

		let angle = 0;
		let kick = 0;
		let peg = 0;
		let prize = null;
		let spinning = false;
		let audio = null;

		function track( name ) {
			// The site's tag manager forwards this event to Analytics.
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push( {
				event: 'ag_button',
				ag_name: name,
				ag_area: 'wheel',
			} );
		}

		function tone( frequency, delay, length, volume ) {
			if ( ! audio || sound.getAttribute( 'aria-pressed' ) === 'false' ) {
				return;
			}
			const start = audio.currentTime + delay;
			const wave = audio.createOscillator();
			const gain = audio.createGain();
			wave.type = 'triangle';
			wave.frequency.value = frequency;
			gain.gain.setValueAtTime( volume, start );
			gain.gain.exponentialRampToValueAtTime( 0.001, start + length );
			wave.connect( gain ).connect( audio.destination );
			wave.start( start );
			wave.stop( start + length );
		}

		// Turns the disc; every peg that passes the pin bends it and ticks.
		function rotate( next ) {
			const direction = next < angle ? -1 : 1;
			angle = next;
			turn.setAttribute(
				'transform',
				'rotate(' + angle.toFixed( 2 ) + ')'
			);
			const passed = Math.floor( angle / step - 0.5 );
			if ( passed !== peg ) {
				peg = passed;
				kick = -22 * direction;
				tone( 900, 0, 0.03, 0.07 );
			}
			kick *= 0.86;
			pin.style.transform = 'rotate(' + kick.toFixed( 1 ) + 'deg)';
		}

		function settle() {
			if ( ! spinning && Math.abs( kick ) > 0.3 ) {
				rotate( angle );
				window.requestAnimationFrame( settle );
			} else if ( ! spinning ) {
				pin.style.transform = '';
			}
		}

		function read() {
			try {
				const saved = JSON.parse(
					window.localStorage.getItem( STORE )
				);
				return saved && saved.until * 1000 > Date.now() ? saved : null;
			} catch {
				return null;
			}
		}

		function save() {
			try {
				window.localStorage.setItem( STORE, JSON.stringify( prize ) );
			} catch {
				// A private window without storage: the server still knows the prize.
			}
		}

		function restAngle( key ) {
			const options = slices
				.map( ( slice, index ) =>
					slice.dataset.key === key ? index : -1
				)
				.filter( ( index ) => index >= 0 );
			if ( ! options.length ) {
				return null;
			}
			return (
				-options[ Math.floor( Math.random() * options.length ) ] * step
			);
		}

		function persian( text ) {
			return text.replace( /[0-9]/g, ( digit ) =>
				new Intl.NumberFormat( 'fa-IR' ).format( digit )
			);
		}

		function wait() {
			const days = Math.ceil(
				( prize.until - Date.now() / 1000 ) / 86400
			);
			return days > 1 ? persian( String( days ) ) + ' روز دیگر' : 'فردا';
		}

		function showPrize() {
			const art = find( 'template[data-icon="' + prize.icon + '"]' );
			const gift = find( '.appgpt-gardoone-gift' );
			gift.replaceChildren();
			if ( art ) {
				gift.append( art.content.cloneNode( true ) );
			}
			const lost = prize.icon === 'none';
			root.classList.toggle( 'is-lost', lost );
			find( '#appgpt-gardoone-prize' ).textContent = lost
				? 'این بار پوچ بود'
				: persian( prize.name );
			find( '.appgpt-gardoone-code bdi' ).textContent = prize.code;
			find( '.appgpt-gardoone-lost p' ).textContent = wait() + ' دوباره شانس دارید.';
			win.showModal();
		}

		function remember() {
			const lost = prize.icon === 'none';
			button.textContent = lost ? wait() + ' بیا' : 'دیدن جایزه';
			status.textContent = lost
				? 'این بار پوچ بود.'
				: persian( prize.name ) + ' برای شماست.';
			root.classList.add( lost ? 'is-lost' : 'is-won' );
		}

		function confetti() {
			const canvas = find( '.appgpt-gardoone-confetti' );
			const pen = canvas.getContext( '2d' );
			const bounds = root.getBoundingClientRect();
			const wheel = box.getBoundingClientRect();
			canvas.width = bounds.width;
			canvas.height = bounds.height;
			const x = wheel.left - bounds.left + wheel.width / 2;
			const y = wheel.top - bounds.top + wheel.height / 2;
			const bits = Array.from( { length: 110 }, ( _, index ) => {
				const way = Math.random() * Math.PI * 2;
				const force = 260 + Math.random() * 620;
				return {
					x,
					y,
					vx: Math.cos( way ) * force,
					vy: Math.sin( way ) * force - 320,
					size: 7 + Math.random() * 9,
					turn: Math.random() * 6,
					color: index % 2 ? '#fff' : '#ffb82e',
				};
			} );
			const clock = { last: 0, end: 0 };
			window.requestAnimationFrame( function draw( now ) {
				const delta = clock.last
					? Math.min( 0.04, ( now - clock.last ) / 1000 )
					: 0;
				clock.end = clock.end || now + 2600;
				clock.last = now;
				pen.clearRect( 0, 0, canvas.width, canvas.height );
				if ( now > clock.end ) {
					return;
				}
				for ( const bit of bits ) {
					bit.vy += 1100 * delta;
					bit.x += bit.vx * delta;
					bit.y += bit.vy * delta;
					bit.turn += 7 * delta;
					pen.save();
					pen.translate( bit.x, bit.y );
					pen.rotate( bit.turn );
					pen.fillStyle = bit.color;
					pen.fillRect(
						-bit.size / 2,
						( -bit.size / 2 ) * Math.cos( bit.turn ),
						bit.size,
						bit.size * Math.cos( bit.turn )
					);
					pen.restore();
				}
				window.requestAnimationFrame( draw );
			} );
		}

		function finish( message ) {
			spinning = false;
			root.classList.remove( 'is-spinning' );
			button.removeAttribute( 'aria-disabled' );
			settle();
			if ( message ) {
				status.textContent = message;
				return;
			}
			save();
			remember();
			if ( prize.icon === 'none' ) {
				tone( 330, 0, 0.3, 0.1 );
				tone( 247, 0.22, 0.5, 0.1 );
			} else {
				[ 523, 659, 784, 1047 ].forEach( ( note, index ) =>
					tone( note, index * 0.1, 0.3, 0.12 )
				);
				navigator.vibrate?.( [ 40, 50, 90 ] );
				confetti();
			}
			window.setTimeout( showPrize, 900 );
			track( 'wheel_win_' + prize.key );
		}

		async function ask() {
			const response = await window.fetch( root.dataset.api, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( {
					prizes: root.dataset.prizes.split( ',' ),
				} ),
			} );
			const data = await response.json();
			if ( ! response.ok ) {
				throw Object.assign( new Error( data.message ), {
					shown: true,
				} );
			}
			return data;
		}

		function spin( way = 1 ) {
			if ( spinning ) {
				return;
			}
			if ( prize ) {
				showPrize();
				return;
			}
			spinning = true;
			track( 'wheel_spin' );
			root.classList.add( 'is-spinning' );
			button.setAttribute( 'aria-disabled', 'true' );
			status.textContent = 'وای، سرم گیج رفت…';
			if ( window.AudioContext ) {
				audio = audio || new window.AudioContext();
				audio.resume();
			}

			let problem = '';
			let stop = null;
			ask()
				.then( ( data ) => {
					prize = data;
				} )
				.catch( ( error ) => {
					problem = error.shown
						? error.message
						: 'جواب نیامد. اینترنت را ببینید و دوباره بچرخانید.';
				} );

			const begin = window.performance.now();
			let last = begin;
			window.requestAnimationFrame( function frame( now ) {
				const delta = Math.min(
					0.05,
					Math.max( 0, now - last ) / 1000
				);
				last = now;
				if ( ! stop ) {
					// Speeds up, then holds until the server has answered.
					const pace = Math.min( 1, ( now - begin ) / 350 );
					rotate( angle + way * SPEED * pace * delta );
					if ( pace === 1 && ( prize || problem ) ) {
						const rest = prize ? restAngle( prize.key ) : null;
						// Off the middle of the slice, but never near its edge.
						const target =
							rest === null
								? angle
								: rest + ( Math.random() - 0.5 ) * step * 0.6;
						const gap =
							( ( ( way * ( target - angle ) ) % 360 ) + 360 ) %
							360;
						const way0 = gap + ( problem ? 360 : 1080 );
						// Cubic ease out whose first speed equals SPEED, so nothing jumps.
						stop = {
							from: angle,
							distance: way0,
							start: now,
							time: ( 3000 * way0 ) / SPEED,
						};
					}
				} else {
					const part = Math.min(
						1,
						( now - stop.start ) / stop.time
					);
					rotate(
						stop.from +
							way * stop.distance * ( 1 - ( 1 - part ) ** 3 )
					);
					if ( part === 1 ) {
						finish( problem );
						return;
					}
				}
				window.requestAnimationFrame( frame );
			} );
		}

		// Eyes follow the pointer, and the star blinks now and then.
		window.addEventListener( 'pointermove', ( event ) => {
			const hub = find( '.appgpt-gardoone-hub' ).getBoundingClientRect();
			const x = event.clientX - hub.left - hub.width / 2;
			const y = event.clientY - hub.top - hub.height / 2;
			const far = Math.max( 90, Math.hypot( x, y ) );
			eyes.setAttribute(
				'transform',
				'translate(' + ( 9 * x ) / far + ' ' + ( 7 * y ) / far + ')'
			);
		} );
		window.setInterval( () => {
			root.classList.add( 'is-blink' );
			window.setTimeout( () => root.classList.remove( 'is-blink' ), 130 );
		}, 3400 );

		sound.addEventListener( 'click', () =>
			sound.setAttribute(
				'aria-pressed',
				String( sound.getAttribute( 'aria-pressed' ) === 'false' )
			)
		);
		win.addEventListener( 'click', ( event ) => {
			if (
				event.target === win ||
				event.target.closest( '.appgpt-gardoone-close' )
			) {
				win.close();
			}
		} );
		find( '.appgpt-gardoone-code button' ).addEventListener(
			'click',
			async ( event ) => {
				const copy = event.currentTarget;
				try {
					await navigator.clipboard.writeText( prize.code );
					copy.textContent = 'کپی شد';
				} catch {
					copy.ownerDocument.defaultView
						.getSelection()
						.selectAllChildren( find( '.appgpt-gardoone-code bdi' ) );
					copy.textContent = 'انتخاب شد';
				}
				window.setTimeout( () => {
					copy.textContent = 'کپی کد';
				}, 2000 );
				track( 'wheel_copy' );
			}
		);
		// Keep the ad's own tags on the way into the app.
		root.querySelectorAll( '.appgpt-gardoone-use' ).forEach( ( link ) => {
			const target = new URL( link.href, window.location.href );
			new URLSearchParams( window.location.search ).forEach(
				( value, key ) => {
					if ( key.startsWith( 'utm_' ) ) {
						target.searchParams.set( key, value );
					}
				}
			);
			link.href = target.href;
			link.addEventListener( 'click', () => track( 'wheel_use' ) );
		} );

		if ( ! button || ! slices.length ) {
			return;
		}
		button.addEventListener( 'click', () => spin() );
		find( '.appgpt-gardoone-hub' ).addEventListener( 'click', () => spin() );

		// Grab the wheel and throw it.
		let grab = null;
		const heading = ( event ) => {
			const area = box.getBoundingClientRect();
			return (
				( Math.atan2(
					event.clientY - area.top - area.height / 2,
					event.clientX - area.left - area.width / 2
				) *
					180 ) /
				Math.PI
			);
		};
		find( '.appgpt-gardoone-disc' ).addEventListener( 'pointerdown', ( event ) => {
			if ( ! spinning && ! prize ) {
				grab = {
					at: heading( event ),
					time: event.timeStamp,
					speed: 0,
				};
				event.currentTarget.setPointerCapture( event.pointerId );
			}
		} );
		find( '.appgpt-gardoone-disc' ).addEventListener( 'pointermove', ( event ) => {
			if ( ! grab || spinning ) {
				return;
			}
			const at = heading( event );
			const moved =
				( ( ( ( at - grab.at + 180 ) % 360 ) + 360 ) % 360 ) - 180;
			const time = Math.max( 1, event.timeStamp - grab.time );
			grab = {
				at,
				time: event.timeStamp,
				speed: 0.6 * grab.speed + ( 0.4 * moved * 1000 ) / time,
			};
			rotate( angle + moved );
		} );
		const release = () => {
			const speed = grab ? grab.speed : 0;
			grab = null;
			if ( Math.abs( speed ) > 90 ) {
				spin( Math.sign( speed ) );
			} else {
				settle();
			}
		};
		find( '.appgpt-gardoone-disc' ).addEventListener( 'pointerup', release );
		find( '.appgpt-gardoone-disc' ).addEventListener( 'pointercancel', release );

		const calm = window.matchMedia( '(prefers-reduced-motion: reduce)' );
		prize = read();
		if ( prize ) {
			rotate( restAngle( prize.key ) || 0 );
			settle();
			remember();
		} else if ( ! calm.matches ) {
			// A slow drift until the first touch says "this turns".
			let last = window.performance.now();
			window.requestAnimationFrame( function drift( now ) {
				if ( spinning || grab ) {
					return;
				}
				turn.setAttribute(
					'transform',
					'rotate(' +
						( angle += Math.min( 40, now - last ) * 0.008 ) +
						')'
				);
				peg = Math.floor( angle / step - 0.5 );
				last = now;
				window.requestAnimationFrame( drift );
			} );
		}
	} );
} )();
