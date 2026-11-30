<?php
/**
 * Renders the AppGPT breadcrumb block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view ): string {
	$breadcrumbs = wp_kses_post( $view->seo->breadcrumbs() );
	return '' !== $breadcrumbs ? '<div class="ag-crumb">' . $breadcrumbs . '</div>' : '';
};
