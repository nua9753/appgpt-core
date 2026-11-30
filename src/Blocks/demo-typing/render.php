<?php
/**
 * Renders the AppGPT demo-typing block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$prompt = $view->text( $attributes, 'prompt' );
	$image  = $view->image( $attributes, 640, 360 );
	$result = $view->text( $attributes, 'result' );
	if ( '' === $prompt && '' === $image && '' === $result ) {
		return '';
	}
	return '<div class="ag-demo"><p class="ag-demo-prompt"><span>' . $prompt . '</span></p><div class="ag-demo-stage"><span class="ag-demo-shim" aria-hidden="true"></span><figure class="ag-demo-result">'
		. $image . ( $result ? '<figcaption>' . $result . '</figcaption>' : '' ) . '</figure></div></div>';
};
