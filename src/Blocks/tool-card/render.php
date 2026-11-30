<?php
/**
 * Renders the AppGPT tool-card block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$title = $view->text( $attributes, 'title' );
	if ( '' === $title ) {
		return '';
	}
	$link = $view->link( $view->value( $attributes, 'href' ) );
	$tag  = '' !== $link ? 'a' : 'div';
	return '<' . $tag . ' class="ag-tool"' . ( $link ? ' href="' . esc_url( $link ) . '"' : '' ) . '>'
		. '<span class="ag-tool-ic">' . $view->icon( $view->value( $attributes, 'icon', 'sparkles' ), 18 ) . '</span><span class="ag-tool-text">'
		. '<span class="ag-tool-title">' . $title . $view->part(
			'badge',
			array(
				'label'   => $view->value( $attributes, 'badge' ),
				'variant' => 'secondary',
			)
		) . '</span>'
		. '<span class="ag-tool-desc">' . $view->text( $attributes, 'description' ) . '</span></span>'
		. ( $link ? $view->icon( 'chevron-left', 16, 'ag-tool-go' ) : '' ) . '</' . $tag . '>';
};
