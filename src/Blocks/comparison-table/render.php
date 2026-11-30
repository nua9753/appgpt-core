<?php
/**
 * Renders the AppGPT comparison-table block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$columns = $view->values( $attributes, 'columns' );
	$rows    = $view->rows( $attributes, 'rows' );
	if ( ! $columns || ! $rows ) {
		return '';
	}
	$highlight = (int) ( $attributes['highlight'] ?? -1 );
	$caption   = $view->text( $attributes, 'caption' );
	$head      = '<th scope="col">' . $view->text( $attributes, 'corner', 'معیار' ) . '</th>';
	foreach ( $columns as $index => $column ) {
		$head .= '<th scope="col"' . ( $highlight === $index ? ' class="is-hl"' : '' ) . '>' . esc_html( $column ) . '</th>';
	}
	$body = '';
	foreach ( $rows as $row ) {
		$label  = $view->text( $row, 'label' );
		$values = is_array( $row['values'] ?? null ) ? array_values( $row['values'] ) : array();
		if ( '' === $label ) {
			continue;
		}
		$body .= '<tr><th scope="row">' . $label . '</th>';
		foreach ( array_keys( $columns ) as $index ) {
			$cell  = $values[ $index ] ?? '';
			$body .= '<td' . ( $highlight === $index ? ' class="is-hl"' : '' ) . '>' . esc_html( is_scalar( $cell ) ? (string) $cell : '' ) . '</td>';
		}
		$body .= '</tr>';
	}
	return '<div class="ag-table-wrap" role="region" aria-label="' . esc_attr( $view->value( $attributes, 'caption', 'جدول مقایسه' ) ) . '" tabindex="0"><table class="ag-table">'
		. ( $caption ? '<caption>' . $caption . '</caption>' : '' ) . '<thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table></div>';
};
