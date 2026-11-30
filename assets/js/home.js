( function () {
	'use strict';

	const form = document.querySelector( '#appgpt-try form' );
	if ( ! form ) {
		return;
	}
	document.addEventListener( 'click', ( event ) => {
		if ( ! event.target.closest( 'a[href="#appgpt-try"]' ) ) {
			return;
		}
		const radio = form.querySelector( 'input[name="mode"][value="chat"]' );
		const prompt = form.querySelector( 'textarea' );
		if ( radio && prompt ) {
			radio.checked = true;
			prompt.focus( { preventScroll: true } );
		}
	} );
} )();
