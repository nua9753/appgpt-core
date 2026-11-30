<?php
/**
 * Renders the AppGPT legal-document block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$sections = '';
	$toc      = array();
	$seen     = array();
	$index    = 0;
	foreach ( $view->rows( $attributes, 'sections' ) as $section ) {
		$title  = $view->value( $section, 'title' );
		$body   = $view->rich( $section, 'body' );
		$anchor = rawurldecode( sanitize_title( $view->value( $section, 'anchor', $title ) ) );
		if ( '' === $title || '' === trim( wp_strip_all_tags( $body ) ) || '' === $anchor || isset( $seen[ $anchor ] ) ) {
			continue;
		}
		++$index;
		$seen[ $anchor ] = true;
		$label           = false === ( $attributes['prefixNumbers'] ?? true ) ? $title : $view->number( $index ) . '. ' . $title;
		$toc[]           = array(
			'label' => $label,
			'href'  => '#' . rawurlencode( $anchor ),
		);
		$sections       .= '<section id="' . esc_attr( $anchor ) . '"><h2>' . esc_html( $label ) . '</h2>' . wpautop( $body ) . '</section>';
	}
	if ( '' === $sections ) {
		return '';
	}
	$summary = '';
	foreach ( $view->values( $attributes, 'summary' ) as $item ) {
		$summary .= '<li>' . esc_html( $item ) . '</li>';
	}
	$updated = $view->value( $attributes, 'updated' );
	$date    = $view->date( $updated );
	$time    = $date ? '<p class="ag-muted">آخرین به‌روزرسانی <time datetime="' . esc_attr( $updated ) . '">' . esc_html( $date ) . '</time></p>' : '';
	return '<div class="ag-legal"><aside>' . $view->part(
		'toc',
		array(
			'items'  => $toc,
			'sticky' => true,
		)
	) . '</aside><div class="ag-legal-content">' . $time . wpautop( $view->rich( $attributes, 'intro' ) )
		. ( $summary ? '<section class="ag-legal-summary"><h2>خلاصه در یک نگاه</h2><ul>' . $summary . '</ul></section>' : '' ) . $sections . '</div></div>';
};
