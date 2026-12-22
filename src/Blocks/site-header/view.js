( function () {
	'use strict';

	for ( const choice of document.querySelectorAll( '[data-ag-theme]' ) ) {
		let stored = null;
		try {
			stored = localStorage.getItem( 'appgpt-theme' );
		} catch {
			// Without storage the menu starts on the system setting.
		}
		choice.value = stored || 'system';
		choice.addEventListener( 'change', () => {
			const theme = choice.value;
			if ( theme === 'system' ) {
				document.documentElement.dataset.theme = window.matchMedia(
					'(prefers-color-scheme: dark)'
				).matches
					? 'dark'
					: 'light';
			} else {
				document.documentElement.dataset.theme = theme;
			}
			try {
				localStorage.setItem( 'appgpt-theme', theme );
			} catch {
				// The current visual preference still works when storage is unavailable.
			}
		} );
	}

	for ( const menu of document.querySelectorAll( '.ag-mobile-menu' ) ) {
		document.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' && menu.open ) {
				menu.open = false;
				menu.querySelector( 'summary' ).focus();
			}
		} );
		document.addEventListener( 'click', ( event ) => {
			if ( menu.open && ! menu.contains( event.target ) ) {
				menu.open = false;
			}
		} );
	}
} )();
