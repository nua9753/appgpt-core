<?php
/**
 * Renders the AppGPT download-cards block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$brand = $view->settings->get( 'brand' );
	$cards = '';
	foreach ( array(
		'bazaar_url' => array( 'کافه‌بازار', 'دریافت از کافه‌بازار' ),
		'apk_url'    => array( 'دانلود مستقیم', 'دریافت فایل APK' ),
	) as $key => $entry ) {
		$href = esc_url( (string) $brand[ $key ], array( 'http', 'https' ) );
		if ( '' === $href ) {
			continue;
		}
		$details = '';
		if ( 'apk_url' === $key ) {
			$date    = $view->date( (string) $brand['apk_date'] );
			$meta    = array_filter( array( (string) $brand['apk_version'], (string) $brand['apk_size'], $date ) );
			$details = $meta ? '<p>' . esc_html( implode( ' · ', $meta ) ) . '</p>' : '';
		}
		$cards .= '<article><h3>' . esc_html( $entry[0] ) . '</h3>' . $details . '<a class="ag-btn ag-btn-default ag-btn-round" href="' . $href . '">' . $view->icon( 'download' ) . esc_html( $entry[1] ) . '</a></article>';
	}
	$ios   = $view->link( $view->value( $attributes, 'iosUrl' ) );
	$steps = $view->part( 'step-list', array( 'steps' => $view->rows( $attributes, 'steps' ) ) );
	if ( '' !== $ios || '' !== $steps ) {
		$cards .= '<article><h3>وب‌اپ آیفون</h3>' . $steps . ( $ios ? '<a class="ag-btn ag-btn-default ag-btn-round" href="' . esc_url( $ios ) . '">باز کردن وب‌اپ</a>' : '' ) . '</article>';
	}
	return $cards ? '<div class="ag-download-cards">' . $cards . '</div>' : '';
};
