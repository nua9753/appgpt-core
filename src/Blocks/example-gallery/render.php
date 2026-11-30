<?php
/**
 * Renders the AppGPT example-gallery block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$cards = '';
	$items = ! empty( $attributes['useHomeExamples'] ) ? $view->home_examples() : $view->rows( $attributes, 'items' );
	foreach ( $items as $item ) {
		$image  = $view->image( $item, 600, 800, '', '(max-width: 767px) 50vw, 280px' );
		$prompt = $view->text( $item, 'prompt' );
		$label  = $view->text( $item, 'label' );
		if ( '' === $image && '' === $label && '' === $prompt ) {
			continue;
		}
		$href   = $view->link( $view->value( $item, 'href' ) );
		$cards .= '<figure class="ag-ex"><div class="ag-ex-media">' . ( $image ? $image : '<span class="ag-ex-ph" aria-hidden="true">' . $view->icon( 'image', 28 ) . '</span>' )
			. '</div><figcaption>' . ( $label ? '<strong>' . $label . '</strong>' : '' ) . $view->paragraph( $item, 'prompt', 'ag-ex-prompt' )
			. '<div class="ag-ex-actions">' . ( $prompt ? '<button hidden type="button" class="ag-btn ag-btn-outline ag-btn-sm ag-btn-round" data-ag-copy>' . $view->icon( 'copy' ) . '<span>کپی پرامپت</span></button>' : '' )
			. ( '' !== $href ? '<a class="ag-btn ag-btn-default ag-btn-sm ag-btn-round" href="' . esc_url( $href ) . '">همین را بساز</a>' : '' )
			. '</div></figcaption></figure>';
	}
	return '' !== $cards ? '<div class="ag-gallery' . ( 2 === ( $attributes['columns'] ?? 0 ) ? ' is-2' : '' ) . '">' . $cards . '</div>' : '';
};
