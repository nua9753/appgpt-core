<?php
/**
 * Renders the AppGPT pricing-calculator block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Blocks\Pricing;

return static function ( View $view ): string {
	$pricing    = $view->settings->get( 'pricing' );
	$units      = '';
	$rows       = array();
	$quantities = array();
	$checkout   = (string) $pricing['checkout_custom'];
	$start      = current_datetime();
	foreach ( Pricing::UNITS as $key => $label ) {
		$min                = (int) $pricing[ $key . '_min' ];
		$max                = (int) $pricing[ $key . '_max' ];
		$price              = (int) $pricing[ $key . '_price' ];
		$quantities[ $key ] = $min;
		$input              = wp_unique_id( 'ag-quantity-' );
		$units             .= '<div class="ag-calc-row"><label for="' . esc_attr( $input ) . '">' . esc_html( $label ) . '</label>'
			. '<input type="range" id="' . esc_attr( $input ) . '" name="' . $key . '" data-ag-price="' . $price . '" min="' . $min . '" max="' . $max . '" value="' . $min . '">'
			. '<output for="' . esc_attr( $input ) . '">' . esc_html( $view->number( $min ) ) . '</output></div>';
		$rows[]             = array(
			'label'  => $label,
			'values' => array( $view->number( $price ) ),
		);
	}
	$months       = '';
	$end          = '';
	$duration_min = max( 1, min( 120, (int) $pricing['months_min'] ) );
	$duration_max = max( $duration_min, min( 120, (int) $pricing['months_max'] ) );
	for ( $month = $duration_min; $month <= $duration_max; ++$month ) {
		$date      = Pricing::end_date( $start, $month )->format( 'Y-m-d' );
		$formatted = $view->date( $date );
		if ( $duration_min === $month ) {
			$end = $formatted;
		}
		$months .= '<option value="' . $month . '" data-end="' . esc_attr( $formatted ) . '">' . esc_html( $view->number( $month ) ) . ' ماه</option>';
	}
	$money = '';
	foreach ( Pricing::totals( $quantities, $pricing ) as $key => $amount ) {
		$labels = array(
			'net'   => 'جمع پیش از مالیات',
			'tax'   => 'مالیات بر ارزش افزوده',
			'total' => 'مبلغ قابل پرداخت',
		);
		$money .= '<div><dt>' . esc_html( $labels[ $key ] ) . '</dt><dd><output data-ag-total="' . $key . '">' . esc_html( $view->number( $amount ) ) . '</output> تومان</dd></div>';
	}
	$checkout        = str_starts_with( $checkout, '/chat/' ) ? home_url( $checkout ) : '';
	$checkout_values = array_merge( $quantities, array( 'months' => $duration_min ) );
	$initial_url     = $checkout;
	foreach ( $checkout_values as $key => $value ) {
		$initial_url = str_replace( '{' . $key . '}', rawurlencode( (string) $value ), $initial_url );
	}
	return '<section class="ag-calc" aria-label="ماشین‌حساب بسته" data-ag-calculator data-ag-vat="' . (int) $pricing['vat'] . '">'
		. $view->part(
			'comparison-table',
			array(
				'caption' => 'قیمت هر واحد',
				'columns' => array( 'قیمت (تومان)' ),
				'rows'    => $rows,
			)
		)
		. '<div class="ag-calc-inputs">' . $units . '<label>مدت بسته <select name="months">' . $months . '</select></label><p>پایان اعتبار <output data-ag-end>'
		. esc_html( $end ) . '</output></p><dl aria-live="polite">' . $money . '</dl>'
		. ( $checkout ? '<a class="ag-btn ag-btn-default ag-btn-round" href="' . esc_url( $initial_url ) . '" data-ag-checkout="' . esc_attr( $checkout ) . '">خرید این بسته</a>' : '' ) . '</div></section>';
};
