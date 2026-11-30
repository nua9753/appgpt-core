<?php
/**
 * Renders the AppGPT try-box block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$modes    = array(
		'chat'  => array( 'گفتگو', 'message-square' ),
		'image' => array( 'تصویر', 'image' ),
		'video' => array( 'ویدئو', 'video' ),
		'music' => array( 'موسیقی', 'music' ),
	);
	$controls = '';
	$mode     = $view->value( $attributes, 'mode', 'image' );
	$id       = wp_unique_id( 'ag-try-' );
	foreach ( $modes as $key => $entry ) {
		$controls .= '<label class="ag-try-mode"><input type="radio" name="mode" value="' . $key . '"' . checked( $mode, $key, false )
			. '><span>' . $view->icon( $entry[1], 14 ) . esc_html( $entry[0] ) . '</span></label>';
	}
	return '<form class="ag-try" action="' . esc_url( home_url( '/chat' ) ) . '" method="get" aria-label="امتحان کنید"><fieldset class="ag-try-modes"><legend class="ag-sr">نوع خروجی</legend>' . $controls
		. '</fieldset><label for="' . esc_attr( $id ) . '" class="ag-sr">دستور خود را بنویسید</label><textarea id="' . esc_attr( $id ) . '" name="q" rows="2" placeholder="' . esc_attr( $view->value( $attributes, 'placeholder', 'چه چیزی بسازیم؟' ) ) . '">'
		. esc_textarea( $view->value( $attributes, 'prompt' ) ) . '</textarea><div class="ag-try-bar">'
		. $view->paragraph( $attributes, 'note', 'ag-muted ag-try-note' )
		. '<button type="submit" class="ag-btn ag-btn-default ag-btn-round">' . $view->icon( 'sparkles' ) . $view->text( $attributes, 'cta', 'بساز' ) . '</button></div></form>';
};
