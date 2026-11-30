( function () {
	'use strict';

	for ( const catalog of document.querySelectorAll( '.ag-catalog' ) ) {
		const nav = catalog.querySelector( 'nav' );
		if ( ! nav ) {
			continue;
		}
		nav.addEventListener( 'click', ( event ) => {
			const link = event.target.closest( 'a' );
			if ( ! link ) {
				return;
			}
			event.preventDefault();
			for ( const chip of nav.querySelectorAll( 'a' ) ) {
				chip.removeAttribute( 'aria-current' );
			}
			link.setAttribute( 'aria-current', 'location' );
			for ( const group of catalog.querySelectorAll(
				'[data-ag-catalog-group]'
			) ) {
				group.hidden =
					link.hash !== '#appgpt-catalog' &&
					link.hash !== '#' + group.id;
			}
		} );
	}
} )();
