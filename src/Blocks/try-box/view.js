( function () {
	'use strict';

	for ( const form of document.querySelectorAll( '.ag-comp' ) ) {
		const area = form.querySelector( 'textarea' );
		form.addEventListener( 'change', ( event ) => {
			const input = event.target;
			if (
				area &&
				input.matches( '.ag-mt-input' ) &&
				input.dataset.placeholder
			) {
				area.placeholder = input.dataset.placeholder;
			}
		} );
	}
} )();
