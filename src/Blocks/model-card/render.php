<?php
/**
 * Renders the AppGPT model-card block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$name = $view->text( $attributes, 'name' );
	if ( '' === $name ) {
		return '';
	}
	$href  = $view->link( $view->value( $attributes, 'href' ) );
	$tag   = '' !== $href ? 'a' : 'div';
	$maker = $view->text( $attributes, 'maker' );
	return '<' . $tag . ' class="ag-modelcard' . ( empty( $attributes['current'] ) ? '' : ' is-current' ) . '"' . ( $href ? ' href="' . esc_url( $href ) . '"' : '' ) . '>'
		. '<span class="ag-modelcard-head"><span class="ag-modelcard-logo" aria-hidden="true">' . esc_html( wp_html_excerpt( $maker ? $maker : $name, 1 ) )
		. '</span><span class="ag-modelcard-name"><strong>' . $name . '</strong><span>' . $maker . '</span></span>'
		. $view->part(
			'badge',
			array(
				'label'   => $view->value( $attributes, 'badge' ),
				'variant' => 'outline',
			)
		)
		. '</span>' . $view->paragraph( $attributes, 'description', 'ag-modelcard-desc' ) . $view->paragraph( $attributes, 'cost', 'ag-modelcard-cost' ) . '</' . $tag . '>';
};
