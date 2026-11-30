<?php
/**
 * Renders the AppGPT auto-engine block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$title   = $view->text( $attributes, 'title', 'لازم نیست مدل انتخاب کنید' );
	$columns = array(
		'inputs'  => array( 'درخواست شما', array( 'متن فارسی', 'تصویر', 'فایل' ) ),
		'outputs' => array( 'خروجی', array( 'جواب', 'عکس', 'ویدیو', 'آهنگ' ) ),
	);
	$parts   = array();
	foreach ( $columns as $key => $entry ) {
		$items = $view->values( $attributes, $key );
		if ( ! $items ) {
			$items = $entry[1];
		}
		$list = '';
		foreach ( $items as $item ) {
			$list .= '<li>' . esc_html( $item ) . '</li>';
		}
		$parts[ $key ] = '<div><p>' . esc_html( $entry[0] ) . '</p><ul>' . $list . '</ul></div>';
	}
	$track = '<span class="ag-engine-track" aria-hidden="true"></span>';
	return '<section class="ag-engine"><h2>' . $title . '</h2>' . $view->paragraph( $attributes, 'lead' )
		. '<div class="ag-engine-flow">' . $parts['inputs'] . $track . '<div class="ag-engine-core"><span aria-hidden="true">' . $view->icon( 'sparkles', 24 )
		. '</span><p>انتخاب خودکار</p></div>' . $track . $parts['outputs'] . '</div></section>';
};
