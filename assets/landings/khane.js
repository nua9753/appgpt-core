( () => {
	const { all, find, counts, amount, number, on } = window.appgptLanding;
	const total = find( '[data-total]' );
	const piles = all( '[data-pile]' ).map( ( pile ) => ( {
		pile,
		name: pile.dataset.pile,
		block: pile.firstElementChild.cloneNode(),
	} ) );
	const prices = {};
	for ( const node of all( '[data-price]' ) ) {
		prices[ node.dataset.amount ] = number( node.dataset.price );
	}

	on( 'count', ( { name } ) => {
		const sum = Object.keys( prices ).reduce(
			( before, key ) => before + prices[ key ] * counts[ key ],
			0
		);
		total.textContent = amount( sum );
		for ( const { pile, name: owner, block } of piles ) {
			if ( owner === name ) {
				pile.replaceChildren(
					...Array.from( { length: counts[ name ] }, () =>
						block.cloneNode()
					)
				);
			}
		}
	} );
} )();
