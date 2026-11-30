<?php
/**
 * Renders the AppGPT button block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$label = $view->text( $attributes, 'label' );
	if ( '' === $label ) {
		return '';
	}
	$href   = $view->link( $view->value( $attributes, 'href' ) );
	$class  = 'ag-btn ag-btn-' . sanitize_html_class( $view->value( $attributes, 'variant', 'default' ) );
	$size   = $view->value( $attributes, 'size', 'default' );
	$class .= 'default' === $size ? '' : ' ag-btn-' . sanitize_html_class( $size );
	$class .= empty( $attributes['round'] ) ? '' : ' ag-btn-round';
	$html   = $view->icon( $view->value( $attributes, 'icon' ) ) . $label;
	return '' !== $href ? '<a href="' . esc_url( $href ) . '" class="' . esc_attr( $class ) . '">' . $html . '</a>'
		: '<span class="' . esc_attr( $class ) . '">' . $html . '</span>';
};
