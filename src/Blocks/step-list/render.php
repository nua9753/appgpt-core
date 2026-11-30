<?php
/**
 * Renders the AppGPT step-list block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$items = '';
	$index = 0;
	foreach ( $view->rows( $attributes, 'steps' ) as $step ) {
		$title = $view->text( $step, 'title' );
		if ( '' === $title ) {
			continue;
		}
		++$index;
		$items .= '<li><span class="ag-steps-n" aria-hidden="true">' . esc_html( $view->number( $index ) ) . '</span><div><h3>' . $title . '</h3>' . $view->paragraph( $step, 'text' ) . '</div></li>';
	}
	return '' !== $items ? '<ol class="ag-steps">' . $items . '</ol>' : '';
};
