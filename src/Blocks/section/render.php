<?php
/**
 * Renders the AppGPT section block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes, string $content ): string {
	if ( ! ( $attributes['enabled'] ?? true ) || '' === trim( $content ) ) {
		return '';
	}
	if ( ! empty( $attributes['useHomeExamples'] ) && ! $view->home_examples() ) {
		return '';
	}
	$background = $view->value( $attributes, 'background', 'default' );
	$width      = $view->value( $attributes, 'width', 'site' );
	if ( ! empty( $attributes['setting'] ) && '' === $view->value( $attributes, 'setting' ) ) {
		return '';
	}
	return '<section class="ag-section ag-section-' . esc_attr( sanitize_html_class( $background ) ) . '"' . $view->anchor( $attributes )
		. ( 'dark' === $background ? ' data-theme="dark"' : '' ) . '><div class="ag-section-' . esc_attr( sanitize_html_class( $width ) ) . '">' . $content . '</div></section>';
};
