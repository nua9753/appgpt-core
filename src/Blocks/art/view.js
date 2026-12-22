( function () {
	'use strict';

	// A template removed from the app has no cover any more; its card goes away with it.
	for ( const card of document.querySelectorAll( '[data-agi-picked]' ) ) {
		const image = card.querySelector( 'img' );
		const hide = () => {
			// Every cover failing means the app is unreachable, not that all templates are gone.
			if (
				card.parentElement.querySelectorAll(
					'[data-agi-picked]:not([hidden])'
				).length > 1
			) {
				card.hidden = true;
			}
		};
		if ( image.complete && ! image.naturalWidth ) {
			hide();
		}
		image.addEventListener( 'error', hide );
	}

	if ( ! navigator.clipboard ) {
		return;
	}
	for ( const button of document.querySelectorAll( '[data-agi-copy]' ) ) {
		button.hidden = false;
		const label = button.querySelector( 'span' );
		const initial = label.textContent;
		let reset;
		label.setAttribute( 'aria-live', 'polite' );
		button.addEventListener( 'click', async () => {
			clearTimeout( reset );
			try {
				await navigator.clipboard.writeText(
					button.closest( 'figure' ).querySelector( '.agi-prompt' )
						.textContent
				);
				label.textContent = 'کپی شد';
			} catch {
				label.textContent = 'کپی نشد';
			}
			reset = setTimeout( () => {
				label.textContent = initial;
			}, 1800 );
		} );
	}
} )();
