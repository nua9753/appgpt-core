<?php
/**
 * Renders the AppGPT marquee-columns block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$lanes = array( '', '', '' );
	$index = 0;
	$items = ! empty( $attributes['useHomeExamples'] ) ? $view->home_examples() : $view->rows( $attributes, 'items' );
	foreach ( $items as $item ) {
		$image = $view->image( $item, 480, 640, '', '(max-width: 767px) 160px, 220px' );
		$label = $view->text( $item, 'label' );
		if ( '' === $image && '' === $label ) {
			continue;
		}
		$lanes[ $index % 3 ] .= '<figure class="ag-ex">' . $image . ( $label ? '<figcaption>' . $label . '</figcaption>' : '' ) . '</figure>';
		++$index;
	}
	$columns = '';
	foreach ( $lanes as $key => $lane ) {
		if ( '' !== $lane ) {
			$columns .= '<div class="ag-mq-lane"><div class="ag-mq-track ag-mq-' . ( 1 === $key ? 'down' : 'up' ) . '"><div class="ag-mq-set">' . $lane . '</div>'
				. '<div class="ag-mq-set" aria-hidden="true" inert>' . $lane . '</div></div></div>';
		}
	}
	return $columns ? '<div class="ag-mq-grid" data-ag-marquee>' . $columns . '</div>' : '';
};
