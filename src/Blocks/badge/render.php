<?php
/**
 * Renders the AppGPT badge block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$label = $view->text( $attributes, 'label' );
	$class = sanitize_html_class( $view->value( $attributes, 'variant', 'default' ) );
	return '' !== $label ? '<span class="ag-badge ag-badge-' . esc_attr( $class ) . '">' . $label . '</span>' : '';
};
