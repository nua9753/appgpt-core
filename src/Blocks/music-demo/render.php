<?php
/**
 * Renders the AppGPT music-demo block: a CSS-only animated song player or style cards.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$color = static function ( mixed $value, string $fallback ): string {
		$hex = is_string( $value ) ? sanitize_hex_color( $value ) : '';
		return is_string( $hex ) && '' !== $hex ? $hex : $fallback;
	};
	if ( 'styles' === $view->value( $attributes, 'variant' ) ) {
		$mode  = $view->value( $attributes, 'mode', 'music' );
		$mode  = in_array( $mode, array( 'music', 'image', 'video', 'chat' ), true ) ? $mode : 'music';
		$cards = '';
		foreach ( array_slice( (array) ( $attributes['items'] ?? array() ), 0, 12 ) as $item ) {
			if ( ! is_array( $item ) || '' === trim( (string) ( $item['label'] ?? '' ) ) ) {
				continue;
			}
			$prompt = trim( (string) ( $item['prompt'] ?? '' ) );
			$href   = '/chat?mode=' . $mode . '&q=' . rawurlencode( $prompt );
			$note   = trim( (string) ( $item['note'] ?? '' ) );
			$style  = '--ag-md-from:' . $color( $item['from'] ?? '', '#3b0764' ) . ';--ag-md-to:' . $color( $item['to'] ?? '', '#b3122e' );
			$icon   = $view->icon( (string) ( $item['icon'] ?? 'music' ), 18 );
			$cards .= '<li class="ag-md-card" style="' . esc_attr( $style ) . '"><div class="ag-md-cover" aria-hidden="true"><span class="ag-md-icon">' . ( '' !== $icon ? $icon : $view->icon( 'music', 18 ) ) . '</span>'
				. ( 'music' === $mode ? '<span class="ag-md-eq">' . str_repeat( '<i></i>', 18 ) . '</span>' : '<span class="ag-md-glyph">' . ( '' !== $icon ? $icon : $view->icon( 'sparkles', 18 ) ) . '</span>' ) . '</div>'
				. '<div class="ag-md-body"><strong>' . esc_html( (string) $item['label'] ) . '</strong>'
				. ( '' !== $note ? '<small class="ag-md-note">' . $view->icon( 'lightbulb', 14 ) . esc_html( $note ) . '</small>' : '' )
				. ( '' !== $prompt ? '<p>' . esc_html( $prompt ) . '</p><a class="ag-md-make" href="' . esc_url( $href ) . '">همین را بساز' . $view->icon( 'arrow-left', 14 ) . '</a>' : '' )
				. '</div></li>';
		}
		return '' === $cards ? '' : '<ul class="ag-md-styles is-' . esc_attr( $mode ) . '">' . $cards . '</ul>';
	}

	$title = trim( $view->value( $attributes, 'title' ) );
	$meta  = trim( $view->value( $attributes, 'meta' ) );
	$lines = '';
	foreach ( array_slice( (array) ( $attributes['lines'] ?? array() ), 0, 4 ) as $index => $line ) {
		if ( is_string( $line ) && '' !== trim( $line ) ) {
			$lines .= '<span class="is-' . ( (int) $index + 1 ) . '">' . esc_html( $line ) . '</span>';
		}
	}
	$chips = '';
	foreach ( array_slice( (array) ( $attributes['chips'] ?? array() ), 0, 3 ) as $index => $chip ) {
		if ( is_string( $chip ) && '' !== trim( $chip ) ) {
			$chips .= '<span class="ag-md-chip is-' . ( (int) $index + 1 ) . '">' . $view->icon( 'check', 14 ) . esc_html( $chip ) . '</span>';
		}
	}
	$label = 'نمای پخش آهنگ ساخته‌شده با هوش مصنوعی' . ( '' !== $title ? ': ' . $title : '' );
	return '<figure class="ag-md" role="img" aria-label="' . esc_attr( $label ) . '"><div class="ag-md-player">'
		. '<div class="ag-md-top"><span class="ag-md-disc" aria-hidden="true"><i></i></span><div class="ag-md-info"><b>' . esc_html( $title ) . '</b><small>' . esc_html( $meta ) . '</small></div>'
		. '<span class="ag-md-badge">' . $view->icon( 'sparkles', 12 ) . 'ساخته‌شده با هوش مصنوعی</span></div>'
		. '<div class="ag-md-wave" aria-hidden="true">' . str_repeat( '<i></i>', 32 ) . '</div>'
		. '<div class="ag-md-progress" aria-hidden="true"><span></span></div>'
		. '<div class="ag-md-controls" aria-hidden="true"><span class="ag-md-time">۰:۴۲</span><span class="ag-md-play">' . $view->icon( 'play', 18 ) . '</span><span class="ag-md-time">۲:۴۸</span></div>'
		. ( '' !== $lines ? '<p class="ag-md-lyrics">' . $lines . '</p>' : '' )
		. '</div>' . $chips . '</figure>';
};
