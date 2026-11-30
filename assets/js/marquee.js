( function () {
	'use strict';

	if ( ! ( 'IntersectionObserver' in window ) ) {
		return;
	}
	const observer = new window.IntersectionObserver( ( entries ) => {
		for ( const entry of entries ) {
			entry.target.classList.toggle(
				'ag-motion-paused',
				! entry.isIntersecting
			);
		}
	} );
	document
		.querySelectorAll( '[data-ag-marquee]' )
		.forEach( ( element ) => observer.observe( element ) );
} )();
