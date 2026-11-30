<?php
/**
 * Renders the AppGPT site-footer block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Settings\Enamad;

return static function ( View $view ): string {
	$brand   = $view->settings->get( 'brand' );
	$columns = '';
	foreach ( array(
		'tools'   => 'ابزارها',
		'company' => 'اپ جی‌پی‌تی',
		'support' => 'پشتیبانی',
	) as $key => $label ) {
		$menu = wp_nav_menu(
			array(
				'theme_location' => 'appgpt-footer-' . $key,
				'container'      => '',
				'fallback_cb'    => false,
				'echo'           => false,
			)
		);
		if ( $menu ) {
			$columns .= '<nav aria-label="' . esc_attr( $label ) . '" class="ag-sitefoot-col"><p class="ag-sitefoot-title">' . esc_html( $label ) . '</p>' . $menu . '</nav>';
		}
	}
	$enamad = wp_is_serving_rest_request() ? '' : Enamad::sanitize( (string) $brand['enamad'] );
	$year   = $view->date( wp_date( 'Y-m-d' ), 'y' );
	return '<footer class="ag-sitefoot"><div class="ag-container ag-sitefoot-in"><div class="ag-sitefoot-brand">'
		. $view->part( 'logo' ) . $view->paragraph( $brand, 'tagline' ) . '</div>' . $columns
		. '</div><div class="ag-container ag-sitefoot-legal"><span>© ' . esc_html( $year ) . ' اپ جی‌پی‌تی</span>'
		. ( '' !== $enamad ? '<div id="appgpt-seal" class="ag-enamad">' . $enamad . '</div>' : '' ) . '</div></footer>';
};
