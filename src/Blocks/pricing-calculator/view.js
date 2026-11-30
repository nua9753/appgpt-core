( function () {
	'use strict';

	const format = new Intl.NumberFormat( 'fa-IR' );
	for ( const calculator of document.querySelectorAll(
		'[data-ag-calculator]'
	) ) {
		const inputs = Array.from(
			calculator.querySelectorAll( '[data-ag-price]' )
		);
		const duration = calculator.querySelector( 'select[name="months"]' );
		const end = calculator.querySelector( '[data-ag-end]' );
		const checkout = calculator.querySelector( '[data-ag-checkout]' );

		function update() {
			const values = { months: duration.value };
			let net = 0;
			for ( const input of inputs ) {
				const quantity = Number( input.value );
				input.nextElementSibling.textContent =
					format.format( quantity );
				net += quantity * Number( input.dataset.agPrice );
				values[ input.name ] = input.value;
			}
			const tax = Math.round(
				( net * Number( calculator.dataset.agVat ) ) / 100
			);
			for ( const [ key, amount ] of Object.entries( {
				net,
				tax,
				total: net + tax,
			} ) ) {
				calculator.querySelector(
					'[data-ag-total="' + key + '"]'
				).textContent = format.format( amount );
			}
			end.textContent = duration.selectedOptions[ 0 ].dataset.end;
			if ( checkout ) {
				checkout.href = checkout.dataset.agCheckout.replace(
					/\{(message|image|video|song|months)\}/g,
					( _, key ) => encodeURIComponent( values[ key ] )
				);
				checkout.hidden = false;
			}
		}

		calculator.addEventListener( 'input', update );
		update();
	}
} )();
