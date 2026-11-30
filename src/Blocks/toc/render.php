<?php
/**
 * Renders the AppGPT toc block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$items = '';
	foreach ( $view->rows( $attributes, 'items' ) as $item ) {
		$label = $view->text( $item, 'label' );
		$href  = $view->link( $view->value( $item, 'href' ) );
		if ( '' === $label || '' === $href ) {
			continue;
		}
		$items .= '<li' . ( 3 === ( $item['level'] ?? 0 ) ? ' class="is-sub"' : '' ) . '><a href="' . esc_url( $href ) . '">' . $label . '</a></li>';
	}
	return '' !== $items ? '<nav class="ag-toc' . ( empty( $attributes['sticky'] ) ? '' : ' ag-toc-sticky' ) . '" aria-label="فهرست مطالب"><p class="ag-toc-title">'
		. $view->icon( 'list' ) . $view->text( $attributes, 'title', 'در این مطلب' ) . '</p><ol>' . $items . '</ol></nav>' : '';
};
