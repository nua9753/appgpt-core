<?php
/**
 * Renders the AppGPT breadcrumb block from the SEO plugin's trail, so the
 * visible path and the BreadcrumbList schema always agree.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view ): string {
	$source = $view->seo->breadcrumbs();
	if ( '' === trim( wp_strip_all_tags( $source ) ) ) {
		return '';
	}
	$items = array();
	if ( preg_match_all( '#<a\b[^>]*href=(["\'])(.*?)\1[^>]*>(.*?)</a>#is', $source, $links, PREG_SET_ORDER ) ) {
		foreach ( $links as $link ) {
			$items[] = array( html_entity_decode( $link[2], ENT_QUOTES ), trim( wp_strip_all_tags( $link[3] ) ) );
		}
	}
	$current = '';
	if ( preg_match( '#<(span|li|strong)\b[^>]*(?:breadcrumb_last|aria-current|last)[^>]*>(.*?)</\1>#is', $source, $last ) ) {
		$current = trim( wp_strip_all_tags( $last[2] ) );
	}
	if ( '' === $current ) {
		$current = get_the_title();
	}
	if ( ! $items ) {
		return '<nav class="ag-crumb" aria-label="مسیر صفحه">' . wp_kses_post( $source ) . '</nav>';
	}
	$list = '';
	foreach ( $items as $index => $item ) {
		$is_home = 0 === $index && untrailingslashit( $item[0] ) === untrailingslashit( home_url( '/' ) );
		$label   = $is_home ? 'اپ جی‌پی‌تی' : $item[1];
		$list   .= '<li class="ag-crumb-item' . ( $is_home ? ' is-home' : '' ) . '"><a href="' . esc_url( $item[0] ) . '">'
			. ( $is_home ? $view->icon( 'house', 14 ) : '' ) . '<span>' . esc_html( $label ) . '</span></a>'
			. $view->icon( 'chevron-left', 14, 'ag-crumb-sep' ) . '</li>';
	}
	$list .= '<li class="ag-crumb-item is-current"><span class="breadcrumb_last" aria-current="page">' . esc_html( $current ) . '</span></li>';
	return '<nav class="ag-crumb" aria-label="مسیر صفحه"><ol>' . $list . '</ol></nav>';
};
