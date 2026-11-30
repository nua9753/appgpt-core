<?php
/**
 * Renders the AppGPT author-box block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$name = $view->text( $attributes, 'name' );
	if ( '' === $name ) {
		return '';
	}
	$role  = $view->text( $attributes, 'role' );
	$dates = '';
	foreach ( array(
		'published' => 'انتشار',
		'updated'   => 'به‌روزرسانی',
	) as $key => $label ) {
		$value = $view->value( $attributes, $key );
		$date  = $view->date( $value );
		if ( '' !== $date ) {
			$dates .= '<span>' . esc_html( $label ) . ' <time datetime="' . esc_attr( $value ) . '">' . esc_html( $date ) . '</time></span>';
		}
	}
	$image = $view->image( $attributes, 48, 48 );
	return '<aside class="ag-author" aria-label="نویسنده"><span class="ag-author-av" aria-hidden="true">' . ( $image ? $image : esc_html( wp_html_excerpt( $name, 1 ) ) )
		. '</span><div><p class="ag-author-name">' . $name . ( $role ? '<span> · ' . $role . '</span>' : '' ) . '</p>'
		. $view->paragraph( $attributes, 'bio', 'ag-author-bio' ) . ( $dates ? '<p class="ag-author-dates">' . $dates . '</p>' : '' ) . '</div></aside>';
};
