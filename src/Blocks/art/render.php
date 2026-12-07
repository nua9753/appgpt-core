<?php
/**
 * Renders the AppGPT art block: lightweight illustrated tiles with CSS-only motion.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$variant = $view->value( $attributes, 'variant', 'wall' );

	$tile = static function ( array $item, string $class_name = '', bool $label = false ) use ( $view ): string {
		$from  = sanitize_hex_color( $view->value( $item, 'from' ) );
		$to    = sanitize_hex_color( $view->value( $item, 'to' ) );
		$ratio = preg_match( '#^\d{1,2}\s*/\s*\d{1,2}$#', $view->value( $item, 'ratio' ) ) ? $view->value( $item, 'ratio' ) : '3 / 4';
		$kind  = $view->value( $item, 'kind', 'portrait' );
		$face  = '<path d="M30 92c-4-30 10-50 30-50s34 20 30 50c-2 14-8 22-8 22H38s-6-8-8-22z" fill="#2a1d1a" fill-opacity=".78"/>'
			. '<path d="M12 160c4-32 22-46 48-46s44 14 48 46z" fill="#000" fill-opacity=".32"/>'
			. '<rect x="53" y="94" width="14" height="22" rx="6" fill="#e9c2a6"/><ellipse cx="60" cy="80" rx="17" ry="21" fill="#f1cfb5"/>'
			. '<path d="M42 74c4-16 14-22 22-21 10 1 16 8 15 20-8-8-20-10-37 1z" fill="#2a1d1a" fill-opacity=".9"/>';
		$art   = array(
			'portrait' => $face,
			'couple'   => '<g transform="translate(-20 14) scale(.86)">' . $face . '</g><g transform="translate(36 22) scale(.82)">' . $face . '</g>',
			'yalda'    => '<circle cx="58" cy="120" r="30" fill="#8e1022"/><path d="M49 93l4-11 5 8 5-8 4 11z" fill="#8e1022"/><circle cx="47" cy="110" r="8" fill="#fff" fill-opacity=".22"/>'
				. '<circle cx="98" cy="138" r="19" fill="#a8182d"/><rect x="16" y="98" width="11" height="44" rx="2" fill="#f6e7c8"/><ellipse class="agi-flame" cx="21.5" cy="90" rx="4" ry="7" fill="#ffcf5a"/>',
			'product'  => '<ellipse cx="60" cy="142" rx="46" ry="12" fill="#000" fill-opacity=".3"/><rect x="44" y="70" width="32" height="70" rx="9" fill="#fff" fill-opacity=".6"/>'
				. '<rect x="53" y="54" width="14" height="18" rx="3" fill="#fff" fill-opacity=".6"/><rect x="48" y="96" width="24" height="18" rx="3" fill="#000" fill-opacity=".18"/>',
		);
		$text  = $label ? $view->text( $item, 'label' ) : '';
		$photo = esc_url( $view->value( $item, 'image' ) );
		$scene = '' !== $photo ? '<img src="' . $photo . '" alt="' . esc_attr( $view->value( $item, 'alt', $view->value( $item, 'label' ) ) ) . '" loading="lazy" decoding="async">'
			: '<svg viewBox="0 0 120 160" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false"><circle cx="92" cy="30" r="18" fill="#fff" fill-opacity=".3"/>' . ( $art[ $kind ] ?? $art['portrait'] ) . '</svg>';
		return '<div class="agi-tile ' . esc_attr( $class_name ) . '" style="aspect-ratio:' . esc_attr( $ratio ) . ';background:linear-gradient(165deg,' . esc_attr( $from ? $from : '#e5e5e5' ) . ',' . esc_attr( $to ? $to : '#737373' ) . ')">'
			. $scene
			. ( '' !== $text ? '<span class="agi-tile-label">' . $text . '</span>' : '' ) . '</div>';
	};

	$items = $view->rows( $attributes, 'items' );

	if ( 'countdown' === $variant ) {
		$target = \DateTimeImmutable::createFromFormat( '!Y-m-d', $view->value( $attributes, 'date' ), wp_timezone() );
		if ( ! $target ) {
			return '';
		}
		$days = (int) ceil( ( $target->getTimestamp() - current_datetime()->setTime( 0, 0 )->getTimestamp() ) / 86400 );
		if ( $days < 0 ) {
			return '';
		}
		if ( 0 === $days ) {
			return '<p class="agi-countdown is-today"><strong>' . esc_html( $view->value( $attributes, 'today', 'امروز است' ) ) . '</strong></p>';
		}
		return '<p class="agi-countdown"><strong>' . esc_html( $view->number( $days ) ) . '</strong><span>' . esc_html( $view->value( $attributes, 'note', 'روز مانده' ) ) . '</span></p>';
	}
	if ( ! $items ) {
		return '';
	}

	switch ( $variant ) {
		case 'wall':
			$lanes = array( '', '', '' );
			foreach ( $items as $index => $item ) {
				$lanes[ $index % 3 ] .= $tile( $item, '', true );
			}
			$html = '';
			foreach ( $lanes as $key => $lane ) {
				$html .= '<div class="agi-lane"><div class="agi-track agi-' . ( 1 === $key ? 'down' : 'up' ) . '">' . $lane . $lane . '</div></div>';
			}
			return '<div class="agi-wall" aria-hidden="true" data-ag-marquee>' . $html . '</div>';

		case 'strip':
			$half = (int) ceil( count( $items ) / 2 );
			$rows = array( array_slice( $items, 0, $half ), array_slice( $items, $half ) );
			$html = '';
			foreach ( $rows as $key => $row ) {
				$set = '';
				foreach ( $row as $item ) {
					$set .= $tile( array_merge( $item, array( 'ratio' => '3 / 4' ) ) );
				}
				$html .= '<div class="agi-row' . ( $key ? ' is-reverse' : '' ) . '">' . $set . $set . '</div>';
			}
			return '<div class="agi-strip" aria-hidden="true" data-ag-marquee>' . $html . '</div>';

		case 'examples':
			$cards = '';
			foreach ( $items as $item ) {
				$href   = $view->link( $view->value( $item, 'href' ) );
				$cards .= '<figure class="agi-card">' . $tile( $item, 'is-flat' ) . '<figcaption><strong>' . $view->text( $item, 'label' ) . '</strong>'
					. $view->paragraph( $item, 'prompt', 'agi-prompt' ) . '<div class="agi-actions">'
					. '<button hidden type="button" class="ag-btn ag-btn-outline ag-btn-sm ag-btn-round" data-agi-copy>' . $view->icon( 'copy', 14 ) . '<span>کپی پرامپت</span></button>'
					. ( '' !== $href ? '<a class="ag-btn ag-btn-default ag-btn-sm ag-btn-round" href="' . esc_url( $href ) . '">همین را بساز</a>' : '' )
					. '</div></figcaption></figure>';
			}
			return '<div class="agi-examples">' . $cards . '</div>';

		case 'cards':
			$cards = '';
			foreach ( $items as $item ) {
				$href   = $view->link( $view->value( $item, 'href' ) );
				$tag    = '' !== $href ? 'a' : 'div';
				$cards .= '<' . $tag . ' class="agi-card is-plain"' . ( '' !== $href ? ' href="' . esc_url( $href ) . '"' : '' ) . '>' . $tile( $item )
					. '<span class="agi-card-label"><span>' . $view->text( $item, 'label' ) . '</span>' . ( '' !== $href ? $view->icon( 'arrow-left', 16, 'agi-nudge' ) : '' ) . '</span></' . $tag . '>';
			}
			return '<div class="agi-cards">' . $cards . '</div>';

		case 'demo':
			$items    = array_slice( $items, 0, 4 );
			$captions = '';
			$scenes   = '';
			foreach ( $items as $index => $item ) {
				$delay     = ' style="animation-delay:' . ( $index * 4 ) . 's"';
				$captions .= '<span class="agi-cap"' . $delay . '>' . $view->text( $item, 'prompt' ) . '</span>';
				$scenes   .= '<div class="agi-scene"' . $delay . '>' . $tile( array_merge( $item, array( 'ratio' => '4 / 3' ) ), 'is-flat' ) . '</div>';
			}
			return '<div class="agi-demo" aria-hidden="true"><div class="agi-demo-bar"><div class="agi-demo-caps">' . $captions . '</div><span class="agi-demo-send">'
				. $view->icon( 'arrow-left', 16 ) . '</span></div><div class="agi-demo-progress"><span></span></div><div class="agi-demo-stage">' . $scenes . '</div></div>';

		case 'compare':
			$before = $items[0];
			$after  = $items[1] ?? $items[0];
			return '<div class="agi-compare" aria-hidden="true"><div class="agi-compare-frame">' . $tile( array_merge( $before, array( 'ratio' => '4 / 5' ) ), 'is-flat' )
				. '<div class="agi-compare-after">' . $tile( array_merge( $after, array( 'ratio' => '4 / 5' ) ), 'is-flat' ) . '</div><span class="agi-compare-line"></span>'
				. '<span class="agi-compare-tag is-before">' . $view->text( $before, 'label', 'عکس شما' ) . '</span><span class="agi-compare-tag is-after">' . $view->text( $after, 'label', 'بعد از ساخت' ) . '</span></div></div>';
	}
	return '';
};
