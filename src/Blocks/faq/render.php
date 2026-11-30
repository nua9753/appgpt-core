<?php
/**
 * Renders the AppGPT faq block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Blocks\FaqSchema;

return static function ( View $view, array $attributes ): string {
	$items = '';
	foreach ( FaqSchema::entries( $view, $attributes ) as $index => $item ) {
		$open   = 0 === $index && ! empty( $attributes['firstOpen'] ) ? ' open' : '';
		$items .= '<details' . $open . '><summary><span>' . esc_html( $item['question'] ) . '</span>' . $view->icon( 'chevron-down' )
			. '</summary><div class="ag-faq-a">' . $item['answer'] . '</div></details>';
	}
	return '' !== $items ? '<div class="ag-faq">' . $items . '</div>' : '';
};
