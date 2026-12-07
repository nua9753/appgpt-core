<?php
/**
 * Renders the AppGPT phone-demo block: a CSS-only animated phone.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$ios   = 'ios' === $view->value( $attributes, 'scene' );
	$chips = '';
	foreach ( array_slice( (array) ( $attributes['chips'] ?? array() ), 0, 3 ) as $index => $chip ) {
		if ( is_string( $chip ) && '' !== trim( $chip ) ) {
			$chips .= '<span class="ag-pd-chip is-' . ( (int) $index + 1 ) . '">' . $view->icon( 'check', 14 ) . esc_html( $chip ) . '</span>';
		}
	}
	$bar = '<div class="ag-pd-bar"><span class="ag-pd-logo" aria-hidden="true">' . $view->icon( 'sparkles', 14 ) . '</span>اپ جی‌پی‌تی</div>';
	if ( $ios ) {
		$label  = 'مراحل افزودن اپ جی‌پی‌تی به صفحه‌ی اصلی آیفون';
		$screen = '<div class="ag-pd-safari"><div class="ag-pd-url">appgpt.chat</div>' . $bar . '<div class="ag-pd-ghost"><i></i><i></i><i></i></div>'
			. '<div class="ag-pd-tabbar"><span class="ag-pd-share">' . $view->icon( 'share', 18 ) . '</span></div>'
			. '<div class="ag-pd-sheet"><b>اشتراک‌گذاری</b><span>' . $view->icon( 'copy', 16 ) . 'کپی</span><span class="is-add">' . $view->icon( 'plus', 16 ) . 'افزودن به صفحه‌ی اصلی<small>Add to Home Screen</small></span><span>' . $view->icon( 'list', 16 ) . 'افزودن به فهرست مطالعه</span></div></div>'
			. '<div class="ag-pd-home"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><span class="ag-pd-app"><em>' . $view->icon( 'sparkles', 22 ) . '</em>اپ جی‌پی‌تی</span></div>';
	} else {
		$label  = 'نمای برنامه‌ی اپ جی‌پی‌تی: گفتگو، ساخت عکس و ساخت آهنگ به فارسی';
		$screen = $bar . '<div class="ag-pd-scenes">'
			. '<div class="ag-pd-scene is-1"><p class="ag-pd-me">یک کپشن کوتاه برای عکس یلدایی‌ام بنویس</p><p class="ag-pd-bot"><span class="ag-pd-dots"><i></i><i></i><i></i></span><span class="ag-pd-reply">بلندترین شب سال، کنار کسانی که دلم را گرم می‌کنند. یلدایتان مبارک</span></p></div>'
			. '<div class="ag-pd-scene is-2"><p class="ag-pd-me">عکس من کنار سفره‌ی یلدا با انار و شمع</p><div class="ag-pd-img"><span class="ag-pd-pom"></span><span class="ag-pd-candle"></span><span class="ag-pd-scan"></span></div></div>'
			. '<div class="ag-pd-scene is-3"><p class="ag-pd-me">یک آهنگ شاد برای تولد مامان</p><div class="ag-pd-player"><span class="ag-pd-play">' . $view->icon( 'music', 16 ) . '</span><span class="ag-pd-eq">' . str_repeat( '<i></i>', 14 ) . '</span></div></div>'
			. '</div><div class="ag-pd-comp"><span>پیامت را بنویس…</span><span class="ag-pd-send">' . $view->icon( 'arrow-left', 14 ) . '</span></div>';
	}
	return '<figure class="ag-pd' . ( $ios ? ' is-ios' : '' ) . '" role="img" aria-label="' . esc_attr( $label ) . '"><div class="ag-pd-device"><span class="ag-pd-notch"></span><div class="ag-pd-screen">' . $screen . '</div></div>' . $chips . '</figure>';
};
