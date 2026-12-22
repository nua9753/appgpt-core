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
			'anime'    => '<path d="M24 120c-6-50 10-78 36-78s42 28 36 78l-8-10-4 14-8-16-6 18-10-18-6 18-8-16-4 14z" fill="#3b2a6b"/>'
				. '<path d="M12 160c4-32 22-46 48-46s44 14 48 46z" fill="#000" fill-opacity=".32"/><rect x="54" y="96" width="12" height="20" rx="6" fill="#f7d6c4"/>'
				. '<ellipse cx="60" cy="82" rx="18" ry="21" fill="#ffe4d6"/><ellipse cx="52" cy="85" rx="4.6" ry="6.4" fill="#312e81"/><ellipse cx="68" cy="85" rx="4.6" ry="6.4" fill="#312e81"/>'
				. '<circle cx="53.6" cy="82.6" r="1.8" fill="#fff"/><circle cx="69.6" cy="82.6" r="1.8" fill="#fff"/><ellipse cx="46" cy="93" rx="3.4" ry="1.7" fill="#f472b6" fill-opacity=".55"/>'
				. '<ellipse cx="74" cy="93" rx="3.4" ry="1.7" fill="#f472b6" fill-opacity=".55"/><path d="M57 96q3 2 6 0" stroke="#9f1239" stroke-width="1.4" fill="none" stroke-linecap="round"/>'
				. '<path d="M40 80c0-20 10-30 21-30s21 10 20 28l-6-9-4 9-5-11-5 11-5-10-5 10-4-9z" fill="#3b2a6b"/>',
			'logo'     => '<rect x="30" y="46" width="60" height="60" rx="18" fill="#fff" fill-opacity=".92"/>'
				. '<path d="M46 92l14-30 14 30M51 82h18" stroke="#111" stroke-width="7" fill="none" stroke-linecap="round" stroke-linejoin="round"/>'
				. '<rect x="32" y="118" width="56" height="7" rx="3.5" fill="#fff" fill-opacity=".75"/><rect x="43" y="131" width="34" height="5" rx="2.5" fill="#fff" fill-opacity=".45"/>',
			'video'    => '<path d="M0 160v-44l30-24 22 18 28-34 40 42v42z" fill="#000" fill-opacity=".26"/><path d="M0 160v-20c20-8 40-8 60 0s40 8 60 0v20z" fill="#fff" fill-opacity=".16"/>'
				. '<circle cx="60" cy="106" r="15" fill="#fff" fill-opacity=".88"/><path d="M55.5 98v16l12.5-8z" fill="#111"/>'
				. '<rect x="10" y="146" width="100" height="4" rx="2" fill="#fff" fill-opacity=".3"/><rect class="agi-play" x="10" y="146" width="44" height="4" rx="2" fill="#fff"/>',
		);
		$marks = array(
			'cup'      => '<path d="M42 66h30v14a15 15 0 0 1-30 0zM72 69h5a6 6 0 0 1 0 12h-6M50 60v-6M57 60v-8M64 60v-6"/>',
			'bag'      => '<path d="M43 66h34l3 32H40zM51 72v-9a9 9 0 0 1 18 0v9"/>',
			'scissors' => '<circle cx="50" cy="93" r="6"/><circle cx="70" cy="93" r="6"/><path d="M53 88l17-32M67 88L50 56"/>',
			'chip'     => '<rect x="47" y="63" width="26" height="26" rx="6"/><path d="M54 63v-7M66 63v-7M54 96v-7M66 96v-7M47 70h-7M47 82h-7M80 70h-7M80 82h-7M56 76l3 3 6-6"/>',
			'pan'      => '<circle cx="54" cy="78" r="14"/><path d="M67 71l15-9M49 77a5 5 0 0 1 8-3"/>',
			'dumbbell' => '<path d="M50 76h20M46 64v24M74 64v24M40 69v14M80 69v14"/>',
			'book'     => '<path d="M60 66c-6-5-13-5-19-3v27c6-2 13-2 19 3 6-5 13-5 19-3V63c-6-2-13-2-19 3zM60 66v27"/>',
			'flower'   => '<circle cx="60" cy="68" r="5"/><path d="M60 63c-7-10 7-10 0 0M65 68c10-7 10 7 0 0M60 73c7 10-7 10 0 0M55 68c-10 7-10-7 0 0M60 78v18M60 90c6 0 9-3 10-7"/>',
			'speech'   => '<path d="M42 62h36v24H62l-9 9v-9H42zM50 71h20M50 78h12"/>',
		);
		$mark  = $marks[ $view->value( $item, 'mark' ) ] ?? '';
		if ( '' !== $mark ) {
			$art['logo'] = '<rect x="30" y="46" width="60" height="60" rx="18" fill="#fff" fill-opacity=".94"/><g fill="none" stroke="#111318" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">' . $mark . '</g>';
		}
		$text  = $label ? $view->text( $item, 'label' ) : '';
		$photo = esc_url( $view->value( $item, 'image' ) );
		$scene = '' !== $photo ? '<img src="' . $photo . '" alt="' . esc_attr( $view->value( $item, 'alt', $view->value( $item, 'label' ) ) ) . '" loading="lazy" decoding="async">'
			: '<svg viewBox="0 0 120 160" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false"><circle cx="92" cy="30" r="18" fill="#fff" fill-opacity=".3"/>' . ( $art[ $kind ] ?? $art['portrait'] ) . '</svg>';

		$effect = $view->value( $item, 'effect' );
		if ( in_array( $effect, array( 'blur', 'old', 'motion' ), true ) ) {
			$class_name .= ' is-fx-' . $effect;
		}
		return '<div class="agi-tile ' . esc_attr( trim( $class_name ) ) . '" style="aspect-ratio:' . esc_attr( $ratio ) . ';background:linear-gradient(165deg,' . esc_attr( $from ? $from : '#e5e5e5' ) . ',' . esc_attr( $to ? $to : '#737373' ) . ')">'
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
				$prompt = $view->paragraph( $item, 'prompt', 'agi-prompt' );
				$cards .= '<figure class="agi-card"' . ( empty( $item['picked'] ) ? '' : ' data-agi-picked' ) . '>' . $tile( $item, 'is-flat' ) . '<figcaption><strong>' . $view->text( $item, 'label' ) . '</strong>'
					. $prompt . '<div class="agi-actions">'
					. ( '' !== $prompt ? '<button hidden type="button" class="ag-btn ag-btn-outline ag-btn-sm ag-btn-round" data-agi-copy>' . $view->icon( 'copy', 14 ) . '<span>کپی پرامپت</span></button>' : '' )
					. ( '' !== $href ? '<a class="ag-btn ag-btn-default ag-btn-sm ag-btn-round" href="' . esc_url( $href ) . '">همین را بساز</a>' : '' )
					. '</div></figcaption></figure>';
			}
			return '<div class="agi-examples">' . $cards . '</div>';

		case 'cards':
			$cards = '';
			foreach ( $items as $item ) {
				$href   = $view->link( $view->value( $item, 'href' ) );
				$tag    = '' !== $href ? 'a' : 'div';
				$cards .= '<' . $tag . ' class="agi-card is-plain"' . ( empty( $item['picked'] ) ? '' : ' data-agi-picked' ) . ( '' !== $href ? ' href="' . esc_url( $href ) . '"' : '' ) . '>' . $tile( $item )
					. '<span class="agi-card-label"><span>' . $view->text( $item, 'label' ) . '</span>' . ( '' !== $href ? $view->icon( 'arrow-left', 16, 'agi-nudge' ) : '' ) . '</span></' . $tag . '>';
			}
			return '<div class="agi-cards">' . $cards . '</div>';

		case 'demo':
			$items    = array_slice( $items, 0, 4 );
			$captions = '';
			$scenes   = '';
			foreach ( $items as $index => $item ) {
				$delay     = ' style="--agi-delay:' . ( $index * 4 ) . 's"';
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
