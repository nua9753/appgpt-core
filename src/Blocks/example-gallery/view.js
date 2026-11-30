( function () {
	'use strict';

	if ( ! navigator.clipboard ) {
		return;
	}
	for ( const button of document.querySelectorAll( '[data-ag-copy]' ) ) {
		button.hidden = false;
		const label = button.querySelector( 'span' );
		const initial = label.textContent;
		let reset;
		label.setAttribute( 'aria-live', 'polite' );
		button.addEventListener( 'click', async () => {
			clearTimeout( reset );
			try {
				await navigator.clipboard.writeText(
					button.closest( 'figure' ).querySelector( '.ag-ex-prompt' )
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
