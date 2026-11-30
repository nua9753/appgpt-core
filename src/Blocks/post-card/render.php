<?php
/**
 * Renders the AppGPT post-card block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$title = $view->text( $attributes, 'title' );
	if ( '' === $title ) {
		return '';
	}
	$href       = $view->link( $view->value( $attributes, 'href' ) );
	$horizontal = 'horizontal' === ( $attributes['layout'] ?? '' );
	$image      = $view->image( $attributes, 720, 405, '', '(max-width: 767px) 100vw, 360px' );
	$meta       = implode( ' · ', array_filter( array( $view->text( $attributes, 'category' ), $view->text( $attributes, 'readTime' ) ) ) );
	return '<article class="ag-post' . ( $horizontal ? ' is-h' : '' ) . '">'
		. ( '' !== $image ? '<div class="ag-post-media">' . $image . '</div>' : '' )
		. '<div class="ag-post-body">' . ( $meta ? '<p class="ag-post-meta">' . $meta . '</p>' : '' )
		. '<h3 class="ag-post-title">' . ( $href ? '<a href="' . esc_url( $href ) . '">' . $title . '</a>' : $title ) . '</h3>'
		. $view->paragraph( $attributes, 'excerpt', 'ag-post-excerpt' )
		. ( $horizontal && $href ? '<a class="ag-post-more" href="' . esc_url( $href ) . '" aria-label="خواندن مطلب ' . esc_attr( $view->value( $attributes, 'title' ) ) . '">خواندن مطلب' . $view->icon( 'arrow-left', 14 ) . '</a>' : '' )
		. '</div></article>';
};
