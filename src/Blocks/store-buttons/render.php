<?php
/**
 * Renders the AppGPT store-buttons block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$brand   = $view->settings->get( 'brand' );
	$buttons = '';
	foreach ( array(
		'bazaar_url' => array( 'دریافت از', 'کافه‌بازار', 'ب', 'is-bazaar' ),
		'myket_url'  => array( 'دریافت از', 'مایکت', 'م', 'is-myket' ),
		'apk_url'    => array( 'دانلود مستقیم', 'فایل APK', '', 'is-apk' ),
	) as $key => $entry ) {
		$href  = esc_url( (string) ( $brand[ $key ] ?? '' ), array( 'http', 'https' ) );
		$mark  = '' !== $entry[2] ? esc_html( $entry[2] ) : $view->icon( 'download', 18 );
		$inner = '<span class="ag-store-mark" aria-hidden="true">' . $mark . '</span><span class="ag-store-text"><small>' . esc_html( '' !== $href ? $entry[0] : 'به‌زودی در' ) . '</small><strong>' . esc_html( $entry[1] ) . '</strong></span>';

		$buttons .= '' !== $href
			? '<a class="ag-store ' . esc_attr( $entry[3] ) . '" href="' . $href . '"' . ( 'apk_url' === $key ? ' download' : ' rel="noopener"' ) . '>' . $inner . '</a>'
			: '<span class="ag-store ' . esc_attr( $entry[3] ) . ' is-soon">' . $inner . '</span>';
	}
	$ios      = $view->value( $attributes, 'ios', '#ios' );
	$ios      = str_starts_with( $ios, '#' ) ? '#' . sanitize_html_class( substr( $ios, 1 ) ) : $view->link( $ios );
	$buttons .= '<a class="ag-store is-ios" href="' . esc_url( $ios ) . '"><span class="ag-store-mark" aria-hidden="true">' . $view->icon( 'smartphone', 18 ) . '</span><span class="ag-store-text"><small>آیفون</small><strong>افزودن به صفحه‌ی اصلی</strong></span></a>';
	return '<div class="ag-stores">' . $buttons . '</div>';
};
