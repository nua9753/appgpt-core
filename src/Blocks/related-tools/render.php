<?php
/**
 * Renders the AppGPT related-tools block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$cards = '';
	foreach ( $view->rows( $attributes, 'items' ) as $item ) {
		$cards .= $view->part( 'tool-card', $item );
	}
	$title = $view->text( $attributes, 'title', 'ابزارهای مرتبط' );
	return '' !== $cards ? '<section class="ag-related"' . $view->anchor( $attributes ) . '><h2 class="ag-sec-title">' . $title
		. '</h2><div class="ag-related-grid">' . $cards . '</div></section>' : '';
};
