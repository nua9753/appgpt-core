<?php
/**
 * Renders the AppGPT rotating-words block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$words = array_slice( $view->values( $attributes, 'words' ), 0, 5 );
	if ( ! $words ) {
		return '';
	}
	$items = '';
	foreach ( $words as $word ) {
		$items .= '<span>' . esc_html( $word ) . '</span>';
	}
	$count = count( $words );
	$style = '--ag-rotation-steps:' . max( 1, $count - 1 ) . ';--ag-rotation-final:' . ( -100 + 100 / $count ) . '%';
	return '<p class="ag-rotator"><span>' . $view->text( $attributes, 'prefix' ) . '</span><span class="ag-sr">' . esc_html( implode( '، ', $words ) )
		. '</span><span class="ag-rot-window" aria-hidden="true"><span class="ag-rot-track' . ( 5 === $count ? ' ag-rot-five' : '' ) . '" style="' . esc_attr( $style ) . '">' . $items . '</span></span></p>';
};
