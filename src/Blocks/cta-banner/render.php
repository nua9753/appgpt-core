<?php
/**
 * Renders the AppGPT cta-banner block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$title = $view->text( $attributes, 'title' );
	if ( '' === $title ) {
		return '';
	}
	$href = $view->link( $view->value( $attributes, 'href', '/chat' ) );
	return '<section class="ag-cta"><div><h2>' . $title . '</h2>' . $view->paragraph( $attributes, 'text' ) . '</div>'
		. ( $href ? '<a href="' . esc_url( $href ) . '" class="ag-btn ag-btn-lg ag-btn-round ag-cta-btn">' . $view->text( $attributes, 'cta', 'شروع ساختن' ) . $view->icon( 'arrow-left' ) . '</a>' : '' ) . '</section>';
};
