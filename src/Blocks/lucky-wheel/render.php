<?php
/**
 * Renders the lucky wheel from the settings in اپ جی‌پی‌تی › گردونه شانس.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Pages\Wheel;

return static function ( View $view, array $attributes ): string {
	$wheel  = new Wheel( $view->settings );
	$values = $view->settings->get( 'wheel' );
	$open   = $wheel->open();
	// Lines break only between the clauses of the title.
	$title = '<h1><span>' . str_replace( '، ', '،</span> <span>', $view->text( $attributes, 'title' ) ) . '</span></h1>';
	// A closed wheel is still drawn, so the page never looks broken; only the button changes.
	$prizes = $open ? $wheel->available() : $wheel->prizes();

	$star  = 'M0 -92C10 -34 34 -10 92 0C34 10 10 34 0 92C-10 34 -34 10 -92 0C-34 -10 -10 -34 0 -92Z';
	$photo = static fn ( string $name, int $turn = 0 ): string => sprintf(
		'<g transform="rotate(%1$d 50 96)"><rect class="f" x="23" y="15" width="54" height="68" rx="8"/><image href="%2$s" x="26" y="18" width="48" height="62" preserveAspectRatio="xMidYMid slice" clip-path="inset(0 round 5px)"/></g>',
		$turn,
		esc_url( $view->asset( 'src/Blocks/lucky-wheel/img/' . $name . '.webp' ) )
	);
	$icons = array(
		'photo'  => '<g transform="translate(-12 -11) scale(1.24)">' . $photo( 'ghibli' ) . '</g>',
		'photos' => $photo( 'oil', -15 ) . $photo( 'sky', 15 ) . $photo( 'avatar3d' ),
		'album'  => $photo( 'sky', -28 ) . $photo( 'ghibli', 28 ) . $photo( 'avatar3d', -14 ) . $photo( 'oil', 14 ) . $photo( 'toon' ),
		'wallet' => '<rect class="f" x="26" y="14" width="46" height="34" rx="6" transform="rotate(-9 50 34)"/><rect class="b" x="12" y="30" width="76" height="54" rx="13"/><path class="y" d="M88 48H71a9.5 9.5 0 0 0 0 19h17z"/><circle class="k" cx="72" cy="57.5" r="3.4"/>',
		'none'   => '<g transform="translate(50 50) scale(.46)"><path class="g" d="' . $star . '"/><path class="l" d="M-24 -9q8 7 16 0M8 -9q8 7 16 0M-10 20q10 -10 20 0"/></g>',
	);

	$keys = array_keys( $prizes );
	$sum  = array_sum( array_column( $prizes, 'chance' ) );
	$disc = '';
	$odds = '';
	if ( count( $keys ) > 1 ) {
		// Always 6 or 8 slices: the likelier prizes appear twice, on opposite sides.
		$ranked = $keys;
		usort( $ranked, static fn ( string $a, string $b ): int => $prizes[ $b ]['chance'] <=> $prizes[ $a ]['chance'] );
		$total  = 3 === count( $ranked ) ? 6 : 8;
		$ranked = 2 === count( $ranked ) ? array_merge( $ranked, $ranked ) : $ranked;
		$twice  = array_slice( $ranked, 0, $total - count( $ranked ) );
		$once   = array_slice( $ranked, count( $twice ) );
		$middle = intdiv( count( $once ), 2 );
		$slices = array_merge( $twice, array_slice( $once, 0, $middle ), $twice, array_slice( $once, $middle ) );
		$step   = 360 / $total;
		$half   = deg2rad( $step / 2 );
		$x      = round( 432 * sin( $half ), 1 );
		$y      = round( -432 * cos( $half ), 1 );
		$size   = 6 === $total ? 216 : 184;
		foreach ( $slices as $index => $key ) {
			$name  = $view->digits( $prizes[ $key ]['name'] );
			$font  = round( min( 54, 2 * 350 * sin( $half ) * 0.84 / ( 0.44 * max( 1, mb_strlen( $name ) ) ) ) );
			$disc .= sprintf(
				'<g class="%1$s" data-key="%2$s" transform="rotate(%3$s)"><path class="s" d="M0 0L%4$s %5$sA432 432 0 0 1 %6$s %5$sz"/><text y="-352" font-size="%7$d">%8$s</text><svg x="%9$s" y="%10$s" width="%11$s" height="%11$s" viewBox="0 0 100 100" overflow="visible">%12$s</svg></g>',
				array( 'is-white', 'is-navy', 8 === $total ? 'is-sky' : 'is-gold', 'is-gold' )[ $index % ( $total / 2 ) ],
				esc_attr( $key ),
				round( $index * $step, 3 ),
				-$x,
				$y,
				$x,
				$font,
				esc_html( $name ),
				-$size / 2,
				-244 - $size / 2,
				$size,
				$icons[ $prizes[ $key ]['icon'] ] ?? $icons['photo']
			);
		}
		for ( $index = 0; $index < $total; $index++ ) {
			$disc .= '<circle class="agw-peg" cy="-414" r="10" transform="rotate(' . ( $index + 0.5 ) * $step . ')"/>';
		}
		foreach ( $prizes as $prize ) {
			$share = 100 * $prize['chance'] / $sum;
			$odds .= '<li>' . esc_html( $view->digits( $prize['name'] ) ) . ' <b>' . esc_html( $view->digits( rtrim( rtrim( number_format( $share, 1, '٫', '' ), '0' ), '٫' ) ) ) . '٪</b></li>';
		}
	}

	$bulbs = '';
	for ( $index = 0; $index < 24; $index++ ) {
		$bulbs .= '<circle cy="-468" r="11" transform="rotate(' . ( $index * 15 + 7.5 ) . ')"/>';
	}

	$end    = '' !== $values['end'] ? $view->date( (string) $values['end'], 'd MMMM' ) : '';
	$target = $view->link( (string) $values['href'] );
	$icon   = '';
	foreach ( $icons as $name => $drawing ) {
		$icon .= '<template data-icon="' . esc_attr( $name ) . '"><svg viewBox="0 0 100 100" overflow="visible" aria-hidden="true">' . $drawing . '</svg></template>';
	}

	return '<div class="agw" id="wheel" data-prizes="' . esc_attr( implode( ',', $keys ) ) . '" data-api="' . esc_url( rest_url( 'appgpt/v1/wheel/spin' ) ) . '" data-retry="' . esc_attr( (string) $values['retry'] ) . '">'
		. '<section class="agw-panel"><div class="agw-stage"><div class="agw-copy">'
		. '<ul class="agw-pills"><li>هر نفر یک چرخش</li>' . ( '' !== $end ? '<li>تا ' . esc_html( $end ) . '</li>' : '' ) . '</ul>' . $title
		. '<p class="agw-lead">' . $view->text( $attributes, 'text' ) . '</p>'
		. ( $open
			? '<button type="button" class="agw-go">بچرخون!</button><p class="agw-status" role="status"></p>'
			: '<a class="agw-go" href="' . esc_url( home_url( '/chat' ) ) . '">رفتن به اپ</a><p class="agw-status">گردونه فعلا بسته است. به زودی برمی گردیم.</p>' )
		. '</div>'
		. '<div class="agw-wheel"><svg class="agw-disc" viewBox="-500 -500 1000 1000" aria-hidden="true"><defs><linearGradient id="agw-gold" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffdc7d"/><stop offset=".45" stop-color="#ffb82e"/><stop offset="1" stop-color="#e88f00"/></linearGradient><radialGradient id="agw-shade"><stop offset=".78" stop-color="#081042" stop-opacity="0"/><stop offset="1" stop-color="#081042" stop-opacity=".09"/></radialGradient></defs>'
		. '<circle class="agw-rim" r="498"/><circle class="agw-edge" r="438"/><g class="agw-turn">' . $disc . '</g><circle class="agw-shade" r="432"/><g class="agw-bulbs">' . $bulbs . '</g></svg>'
		. '<svg class="agw-hub" viewBox="-130 -130 260 260" aria-hidden="true"><circle class="agw-hub-ring" r="122"/><g class="agw-star"><path d="' . $star . '"/><g class="agw-eyes"><g class="agw-open"><circle cx="-16" cy="-8" r="9"/><circle cx="16" cy="-8" r="9"/></g><path class="agw-dizzy" d="M-23 -15l14 14m0 -14l-14 14M9 -15l14 14m0 -14l-14 14"/><path class="agw-joy" d="M-25 -4q9 -13 18 0M7 -4q9 -13 18 0"/></g><path class="agw-smile" d="M-11 13q11 10 22 0"/><path class="agw-sad" d="M-11 20q11 -10 22 0"/><ellipse class="agw-wow" cy="18" rx="7" ry="9"/></g></svg>'
		. '<svg class="agw-pin" viewBox="-40 -34 80 114" aria-hidden="true"><path d="M0 74C-9 44 -32 32 -32 2A32 32 0 0 1 32 2C32 32 9 44 0 74Z"/></svg>'
		. '<button type="button" class="agw-sound" aria-pressed="true" aria-label="صدای گردونه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path class="on" d="M16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12"/><path class="off" d="M17 9.5l5 5m0-5l-5 5"/></svg></button></div></div>'
		. '<ol class="agw-how"><li><b>۱</b>بچرخانید</li><li><b>۲</b>کد را کپی کنید</li><li><b>۳</b>در اپ استفاده کنید</li></ol></section>'
		. '<details class="agw-rules"><summary>قانون ها و شانس هر جایزه</summary><div>' . ( '' !== $odds ? '<ul>' . $odds . '</ul>' : '' )
		. ( '' !== $values['rules'] ? '<p>' . nl2br( esc_html( (string) $values['rules'] ) ) . '</p>' : '' ) . '</div></details>'
		. '<dialog class="agw-win" aria-labelledby="agw-prize"><button type="button" class="agw-close" aria-label="بستن"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>'
		. '<div class="agw-gift" aria-hidden="true"></div><h2 id="agw-prize" tabindex="-1" autofocus></h2>'
		. '<div class="agw-won"><div class="agw-code"><bdi dir="ltr"></bdi><button type="button">کپی کد</button></div>'
		. ( '' !== $values['howto'] ? '<p>' . nl2br( esc_html( (string) $values['howto'] ) ) . '</p>' : '' )
		. ( '' !== $target ? '<a class="agw-use" href="' . esc_url( $target ) . '">استفاده از جایزه</a>' : '' ) . '</div>'
		. '<div class="agw-lost"><p></p><a class="agw-use" href="' . esc_url( home_url( '/chat' ) ) . '">رفتن به اپ</a></div></dialog>'
		. $icon . '<canvas class="agw-confetti" aria-hidden="true"></canvas></div>';
};
