<?php
/**
 * Renders the AppGPT page-hero block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes, string $content ): string {
	$title = $view->text( $attributes, 'title' );
	if ( '' === $title ) {
		return '';
	}
	$chips = '';
	foreach ( $view->values( $attributes, 'chips' ) as $chip ) {
		$chips .= '<li>' . esc_html( $chip ) . '</li>';
	}
	$class = 'start' === ( $attributes['align'] ?? '' ) ? ' is-start' : '';
	$dark  = 'dark' === ( $attributes['theme'] ?? '' ) ? ' data-theme="dark"' : '';
	return '<section class="ag-hero' . $class . '"' . $dark . '>' . ( $chips ? '<ul class="ag-hero-chips">' . $chips . '</ul>' : '' )
		. '<h1 class="ag-hero-title">' . $title . '</h1>' . $view->paragraph( $attributes, 'lead', 'ag-hero-lead' ) . $content . '</section>';
};
