<?php
/**
 * Renders the AppGPT download-cards block.
 *
 * Android stores and the direct file always show; a store whose link is not
 * set yet shows as «به‌زودی» until it is filled in under اپ جی‌پی‌تی › برند.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$brand = $view->settings->get( 'brand' );
	$cards = '';
	foreach ( array(
		'bazaar_url' => array( 'کافه‌بازار', 'نسخه‌ی رسمی اندروید با به‌روزرسانی خودکار', 'دریافت از کافه‌بازار', 'ب', 'is-bazaar' ),
		'myket_url'  => array( 'مایکت', 'نصب و به‌روزرسانی از مایکت', 'دریافت از مایکت', 'م', 'is-myket' ),
		'apk_url'    => array( 'دانلود مستقیم', 'فایل نصب APK بدون نیاز به فروشگاه', 'دانلود فایل APK', 'APK', 'is-apk' ),
	) as $key => $entry ) {
		$href = esc_url( (string) ( $brand[ $key ] ?? '' ), array( 'http', 'https' ) );
		$meta = '';
		if ( 'apk_url' === $key ) {
			$parts = array_filter( array( (string) $brand['apk_version'], (string) $brand['apk_size'], $view->date( (string) $brand['apk_date'] ) ) );
			$meta  = $parts ? '<p class="ag-dl-meta">' . esc_html( implode( ' · ', $parts ) ) . '</p>' : '';
		}
		$action = '' !== $href
			? '<a class="ag-btn ag-btn-default ag-btn-round" href="' . $href . '"' . ( 'apk_url' === $key ? ' download' : ' rel="noopener"' ) . '>' . $view->icon( 'download' ) . esc_html( $entry[2] ) . '</a>'
			: '<span class="ag-dl-soon">به‌زودی</span>';
		$cards .= '<article class="ag-dl ' . esc_attr( $entry[4] ) . ( '' === $href ? ' is-soon' : '' ) . '"><span class="ag-dl-mark" aria-hidden="true">' . esc_html( $entry[3] ) . '</span><h3>' . esc_html( $entry[0] ) . '</h3><p>' . esc_html( $entry[1] ) . '</p>' . $meta . $action . '</article>';
	}
	$ios   = $view->link( $view->value( $attributes, 'iosUrl' ) );
	$steps = $view->part( 'step-list', array( 'steps' => $view->rows( $attributes, 'steps' ) ) );
	if ( '' !== $ios || '' !== $steps ) {
		$cards .= '<article class="ag-dl is-ios"><span class="ag-dl-mark" aria-hidden="true">' . $view->icon( 'smartphone', 20 ) . '</span><h3>وب‌اپ آیفون</h3>' . $steps . ( $ios ? '<a class="ag-btn ag-btn-default ag-btn-round" href="' . esc_url( $ios ) . '">باز کردن وب‌اپ</a>' : '' ) . '</article>';
	}
	return '<div class="ag-download-cards">' . $cards . '</div>';
};
