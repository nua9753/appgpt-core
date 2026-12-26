<?php

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Seo\Crumbs;

return static function ( View $view ): string {
	$source = $view->seo->breadcrumbs();
	if ( '' === trim( wp_strip_all_tags( $source ) ) ) {
		return '';
	}
	$crumbs = new Crumbs( $source );
	if ( ! $crumbs->links ) {
		return '<nav class="ag-crumb" aria-label="مسیر صفحه">' . wp_kses_post( $source ) . '</nav>';
	}
	$list = '';
	foreach ( $crumbs->links as $link ) {
		$list .= '<li class="ag-crumb-item' . ( $link['home'] ? ' is-home' : '' ) . '"><a href="' . esc_url( $link['href'] ) . '">'
			. ( $link['home'] ? $view->icon( 'house', 14 ) : '' ) . '<span>' . esc_html( $link['label'] ) . '</span></a>'
			. $view->icon( 'chevron-left', 14, 'ag-crumb-sep' ) . '</li>';
	}
	$list .= '<li class="ag-crumb-item is-current"><span class="breadcrumb_last" aria-current="page">' . esc_html( '' !== $crumbs->current ? $crumbs->current : get_the_title() ) . '</span></li>';
	return '<nav class="ag-crumb" aria-label="مسیر صفحه"><ol>' . $list . '</ol></nav>';
};
