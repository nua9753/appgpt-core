<?php
/**
 * Renders the AppGPT category-strip block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$items      = '';
	$duplicates = '';
	foreach ( $view->rows( $attributes, 'items' ) as $item ) {
		$label = $view->text( $item, 'label' );
		if ( '' === $label ) {
			continue;
		}
		$href        = $view->link( $view->value( $item, 'href' ) );
		$chip        = '<span class="ag-category-chip">' . $label . '</span>';
		$items      .= '<li>' . ( $href ? '<a class="ag-category-chip" href="' . esc_url( $href ) . '">' . $label . '</a>' : $chip ) . '</li>';
		$duplicates .= '<li>' . $chip . '</li>';
	}
	return $items ? '<div class="ag-category-strip" data-ag-marquee><div class="ag-category-track"><ul aria-label="دسته‌ها">' . $items . '</ul><ul inert aria-hidden="true">' . $duplicates . '</ul></div></div>' : '';
};
