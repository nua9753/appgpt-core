<?php
/**
 * Renders the seasonal trend box from the Trend settings (اپ جی‌پی‌تی › ترند).
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Pages\Templates;

return static function ( View $view ): string {
	if ( ! $view->trend_active() ) {
		return '';
	}
	$trend  = $view->settings->get( 'trend' );
	$color  = static function ( string $key, string $fallback ) use ( $trend ): string {
		$value = sanitize_hex_color( (string) ( $trend[ $key ] ?? '' ) );
		return is_string( $value ) && '' !== $value ? $value : $fallback;
	};
	$bg     = $color( 'bg', '#b3122e' );
	$bg_to  = $color( 'bg_to', $bg );
	$ink    = $color( 'color', '#ffffff' );
	$accent = $color( 'accent', $ink );
	$image  = esc_url( (string) $trend['image'] );
	$kind   = (string) $trend['art'];

	$items = array();
	$lines = preg_split( '/\R/u', (string) $trend['cards'] );
	foreach ( is_array( $lines ) ? $lines : array() as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( '' === $parts[0] ) {
			continue;
		}
		$prompt   = $parts[1] ?? '';
		$template = '' === $prompt ? Templates::slug_from_cover( $parts[2] ?? '' ) : '';
		$items[]  = array(
			'label' => $parts[0],
			'alt'   => $parts[0],
			'image' => $parts[2] ?? '',
			'from'  => $parts[3] ?? '',
			'to'    => '' !== ( $parts[4] ?? '' ) ? $parts[4] : $bg,
			'kind'  => '' !== ( $parts[5] ?? '' ) ? $parts[5] : $kind,
			'ratio' => '4 / 5',
			'href'  => '' !== $template ? Templates::link( $template ) : '/chat?' . http_build_query(
				array(
					'mode' => 'image',
					'q'    => '' !== $prompt ? $prompt : $parts[0],
				),
				'',
				'&',
				PHP_QUERY_RFC3986
			),
		);
		if ( count( $items ) >= 8 ) {
			break;
		}
	}

	$style     = sprintf(
		'--trend-bg:%1$s;--trend-bg-to:%2$s;--trend-ink:%3$s;--trend-accent:%4$s;%5$s',
		$bg,
		$bg_to,
		$ink,
		$accent,
		'' !== $image ? '--trend-image:url(' . $image . ');' : ''
	);
	$title     = trim( (string) $trend['title'] );
	$countdown = $view->part(
		'art',
		array(
			'variant' => 'countdown',
			'date'    => (string) $trend['date'],
			'note'    => (string) $trend['date_note'],
			'today'   => (string) $trend['date_today'],
		)
	);
	return '<div class="agi-yalda agi-trend' . ( '' !== $image ? ' has-image' : '' ) . '" style="' . esc_attr( $style ) . '">'
		. '<div class="agi-yalda-head"><div class="agi-yalda-copy">'
		. ( '' !== $title ? '<h2 class="wp-block-heading">' . esc_html( $title ) . '</h2>' : '' )
		. ( '' !== trim( (string) $trend['text'] ) ? '<p>' . esc_html( (string) $trend['text'] ) . '</p>' : '' )
		. '</div>' . $countdown . '</div>'
		. ( $items ? $view->part(
			'art',
			array(
				'variant' => 'cards',
				'items'   => $items,
			)
		) : '' )
		. '</div>';
};
