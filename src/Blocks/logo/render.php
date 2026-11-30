<?php
/**
 * Renders the AppGPT logo block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$brand = $view->settings->get( 'brand' );
	$size  = (int) ( $attributes['size'] ?? 0 );
	$size  = $size > 0 ? min( $size, 256 ) : 32;
	$mark  = '';
	foreach ( array(
		'light' => 'black',
		'dark'  => 'white',
	) as $theme => $color ) {
		$src = $view->media_url( (string) $brand[ 'logo_' . $theme ] );
		if ( '' === $src ) {
			$src = $view->asset( 'assets/logo/appgpt-mark-' . $color . '.png' );
		}
		$mark .= '<img class="ag-logo-mark ag-logo-' . $theme . '" src="' . esc_url( $src ) . '" width="' . $size . '" height="' . $size . '" alt="" decoding="async">';
	}
	$wordmark = $attributes['wordmark'] ?? true;
	$label    = $wordmark ? '' : ' aria-label="اپ جی‌پی‌تی"';
	return '<a class="ag-logo" href="' . esc_url( home_url( '/' ) ) . '"' . $label . '>' . $mark
		. ( $wordmark ? '<span class="ag-logo-words"><span class="ag-logo-fa">اپ جی‌پی‌تی</span> <span class="ag-logo-en">AppGPT</span></span>' : '' ) . '</a>';
};
