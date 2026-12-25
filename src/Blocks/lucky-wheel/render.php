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
	// Lines break only between the clauses of the title.
	$title = '<h1><span>' . str_replace( '، ', '،</span> <span>', $view->text( $attributes, 'title' ) ) . '</span></h1>';
	$open  = $wheel->open();
	// A closed wheel is still drawn, so the page never looks broken; only the button changes.
	$prizes = $open ? $wheel->available() : $wheel->prizes();

	// Line drawings in a 100 by 100 box; the face makes them one family.
	$face  = '<path class="l" d="M41 47v4M59 47v4M41 60q9 8 18 0"/>';
	$frame = '<rect class="w" x="22" y="18" width="56" height="64" rx="9"/><rect class="y" x="29" y="26" width="42" height="42" rx="5"/>' . $face;
	$back  = '<rect class="y" x="22" y="18" width="56" height="64" rx="9" transform="rotate(%d 50 88)"/>';
	$icons = array(
		'photo'  => $frame,
		'photos' => sprintf( $back, -17 ) . sprintf( $back, 17 ) . $frame,
		'album'  => sprintf( $back, -34 ) . sprintf( $back, 34 ) . sprintf( $back, -17 ) . sprintf( $back, 17 ) . $frame,
		'wallet' => '<rect class="w" x="28" y="16" width="46" height="34" rx="6" transform="rotate(-8 50 34)"/><rect class="y" x="14" y="32" width="72" height="52" rx="12"/><path class="l" d="M32 50v4M48 50v4M33 63q7 6 14 0"/><path class="w" d="M88 49H72a9 9 0 0 0 0 18h16z"/><path class="l" d="M73 58h.1"/>',
	);

	$keys = array_keys( $prizes );
	$sum  = array_sum( array_column( $prizes, 'chance' ) );
	$disc = '';
	$pegs = '';
	$odds = '';
	if ( count( $keys ) > 1 ) {
		// Repeat few prizes, so the wheel always has 6 to 10 slices and neighbours differ.
		$slices = array_merge( ...array_fill( 0, max( 1, (int) ceil( 6 / count( $keys ) ) ), $keys ) );
		$count  = count( $slices );
		$step   = 360 / $count;
		$half   = deg2rad( $step / 2 );
		$x      = round( 466 * sin( $half ), 1 );
		$y      = round( -466 * cos( $half ), 1 );
		$size   = round( min( 150, 2 * 236 * sin( $half ) * 0.84 ) );
		foreach ( $slices as $index => $key ) {
			$name  = $view->digits( $prizes[ $key ]['name'] );
			$font  = round( min( 66, 2 * 375 * sin( $half ) * 0.86 / ( 0.44 * max( 1, mb_strlen( $name ) ) ) ) );
			$disc .= sprintf(
				'<g class="%1$s" data-key="%2$s" transform="rotate(%3$s)"><path class="s" d="M0 0L%4$s %5$sA466 466 0 0 1 %6$s %5$sz"/><text y="-342" font-size="%7$d">%8$s</text><svg x="%9$s" y="%10$s" width="%11$s" height="%11$s" viewBox="0 0 100 100" overflow="visible">%12$s</svg></g>',
				1 === $index % 2 ? 'is-ink' : 'is-white',
				esc_attr( $key ),
				round( $index * $step, 3 ),
				-$x,
				$y,
				$x,
				$font,
				esc_html( $name ),
				-$size / 2,
				-236 - $size / 2,
				$size,
				$icons[ $prizes[ $key ]['icon'] ] ?? $frame
			);
			$pegs .= sprintf( '<circle r="11" cy="-483" transform="rotate(%s)"/>', round( ( $index + 0.5 ) * $step, 3 ) );
		}
		foreach ( $prizes as $prize ) {
			$share = 100 * $prize['chance'] / $sum;
			$odds .= '<li>' . esc_html( $view->digits( $prize['name'] ) ) . ' <b>' . esc_html( $view->digits( rtrim( rtrim( number_format( $share, 1, '٫', '' ), '0' ), '٫' ) ) ) . '٪</b></li>';
		}
	}

	$star   = 'M0 -92C10 -34 34 -10 92 0C34 10 10 34 0 92C-10 34 -34 10 -92 0C-34 -10 -10 -34 0 -92Z';
	$end    = '' !== $values['end'] ? $view->date( (string) $values['end'], 'd MMMM' ) : '';
	$target = $view->link( (string) $values['href'] );
	$icon   = '';
	foreach ( $icons as $name => $drawing ) {
		$icon .= '<template data-icon="' . esc_attr( $name ) . '"><svg viewBox="0 0 100 100" overflow="visible" aria-hidden="true">' . $drawing . '</svg></template>';
	}

	return '<div class="agw" data-prizes="' . esc_attr( implode( ',', $keys ) ) . '" data-api="' . esc_url( rest_url( 'appgpt/v1/wheel/spin' ) ) . '">'
		. '<section class="agw-stage"><div class="agw-copy">' . $title
		. '<p class="agw-lead">' . $view->text( $attributes, 'text' ) . '</p>'
		. ( $open
			? '<button type="button" class="agw-go">بچرخون!</button>'
				. '<p class="agw-status" role="status">' . esc_html( '' !== $end ? 'هر نفر یک بار، تا ' . $end : 'هر نفر یک بار' ) . '</p>'
			: '<a class="agw-go" href="' . esc_url( home_url( '/chat' ) ) . '">رفتن به اپ</a><p class="agw-status">گردونه فعلا بسته است. به زودی برمی گردیم.</p>' )
		. '</div>'
		. '<div class="agw-wheel"><svg class="agw-disc" viewBox="-500 -500 1000 1000" aria-hidden="true"><circle class="agw-rim" r="498"/><g class="agw-turn">' . $disc . '<g class="agw-pegs">' . $pegs . '</g></g></svg>'
		. '<svg class="agw-hub" viewBox="-130 -130 260 260" aria-hidden="true"><circle class="agw-hub-ring" r="126"/><g class="agw-star"><path d="' . $star . '"/><g class="agw-eyes"><g class="agw-open"><circle cx="-16" cy="-8" r="9"/><circle cx="16" cy="-8" r="9"/></g><path class="agw-dizzy" d="M-23 -15l14 14m0 -14l-14 14M9 -15l14 14m0 -14l-14 14"/><path class="agw-joy" d="M-25 -4q9 -13 18 0M7 -4q9 -13 18 0"/></g><path class="agw-smile" d="M-11 13q11 10 22 0"/><ellipse class="agw-wow" cy="18" rx="7" ry="9"/></g></svg>'
		. '<svg class="agw-pin" viewBox="-40 -34 80 114" aria-hidden="true"><path d="M0 74C-9 44 -32 32 -32 2A32 32 0 0 1 32 2C32 32 9 44 0 74Z"/><circle cy="1" r="11"/></svg>'
		. '<button type="button" class="agw-sound" aria-pressed="true" aria-label="صدای گردونه"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path class="on" d="M16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12"/><path class="off" d="M17 9.5l5 5m0-5l-5 5"/></svg></button></div></section>'
		. '<section class="agw-how"><ol><li><b>۱</b><span>گردونه را بچرخانید</span></li><li><b>۲</b><span>کد جایزه را کپی کنید</span></li><li><b>۳</b><span>در اپ جی پی تی استفاده کنید</span></li></ol>'
		. '<details><summary>قانون ها و شانس هر جایزه</summary><div>' . ( '' !== $odds ? '<ul>' . $odds . '</ul>' : '' )
		. ( '' !== $values['rules'] ? '<p>' . nl2br( esc_html( (string) $values['rules'] ) ) . '</p>' : '' ) . '</div></details></section>'
		. '<dialog class="agw-win" aria-labelledby="agw-prize"><button type="button" class="agw-close" aria-label="بستن"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>'
		. '<div class="agw-gift" aria-hidden="true"></div><p>جایزه شما</p><h2 id="agw-prize" tabindex="-1" autofocus></h2>'
		. '<div class="agw-code"><bdi dir="ltr"></bdi><button type="button">کپی کد</button></div>'
		. ( '' !== $values['howto'] ? '<p class="agw-howto">' . nl2br( esc_html( (string) $values['howto'] ) ) . '</p>' : '' )
		. ( '' !== $target ? '<a class="agw-use" href="' . esc_url( $target ) . '">استفاده از جایزه</a>' : '' ) . '</dialog>'
		. $icon . '<canvas class="agw-confetti" aria-hidden="true"></canvas></div>';
};
