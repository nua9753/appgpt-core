<?php
/**
 * Renders the AppGPT try-box block: the same composer people see in the AppGPT app.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$svg   = static function ( string $body, int $size = 17 ): string {
		return '<svg aria-hidden="true" focusable="false" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $body . '</svg>';
	};
	$modes = array(
		'auto'  => array( 'خودکار', '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/>', 'از متن پیامت می‌فهمم چه بسازم', 'هر چه می‌خواهی بنویس؛ متن، عکس، ویدئو یا موسیقی…', 'از سهمیهٔ همان نوع' ),
		'chat'  => array( 'گفتگو', '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>', 'رایگان – نوشتن، ترجمه، تحلیل فایل', 'سؤالت را بپرس…', 'گفتگو رایگان است' ),
		'image' => array( 'تصویر', '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>', 'از متن یا از روی عکس خودت', 'چه عکسی بسازیم؟ سوژه، فضا و نور را بگو…', '۱ تصویر از سهمیه' ),
		'video' => array( 'ویدئو', '<path d="m16 13 5.22 3.48a.5.5 0 0 0 .78-.42V7.87a.5.5 0 0 0-.75-.43L16 10.5"/><rect x="2" y="6" width="14" height="12" rx="2"/>', 'از متن یا جان دادن به یک عکس', 'چه ویدئویی بسازیم؟ صحنه و حرکت دوربین را بگو…', '۱ ویدئو از سهمیه' ),
		'music' => array( 'موسیقی', '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>', 'با شعر فارسی یا بی‌کلام', 'مثلاً: آهنگ پاپ شاد برای تولد مریم با گیتار…', '۱ موسیقی از سهمیه' ),
	);
	$mode  = $view->value( $attributes, 'mode', 'image' );
	$mode  = isset( $modes[ $mode ] ) ? $mode : 'image';
	$id    = wp_unique_id( 'ag-try-' );
	$tray  = '';
	$hints = '';
	$costs = '';
	foreach ( $modes as $key => $entry ) {
		$tray  .= '<label class="ag-mt" title="' . esc_attr( $entry[0] ) . '"><input class="ag-mt-input" type="radio" name="mode" value="' . esc_attr( $key ) . '" data-placeholder="' . esc_attr( $entry[3] ) . '"' . checked( $mode, $key, false ) . '>'
			. '<span class="ag-pv">' . $svg( $entry[1] ) . '</span><span class="ag-tx"><b>' . esc_html( $entry[0] ) . '</b></span></label>';
		$hints .= '<span class="ag-mhint" data-mode="' . esc_attr( $key ) . '">' . esc_html( $entry[2] ) . '</span>';
		$costs .= '<span class="ag-comp-cost" data-mode="' . esc_attr( $key ) . '">' . esc_html( $entry[4] ) . '</span>';
	}
	$placeholder = $view->value( $attributes, 'placeholder', $modes[ $mode ][3] );
	$note        = $view->value( $attributes, 'note' );
	$cta         = $view->value( $attributes, 'cta', 'ارسال' );
	return '<form class="ag-try ag-comp" action="' . esc_url( home_url( '/chat' ) ) . '" method="get" aria-label="امتحان کنید">'
		. '<div class="ag-comp-top"><fieldset class="ag-mtray"><legend class="ag-sr">نوع ساخت</legend>' . $tray . '</fieldset>' . $hints . '</div>'
		. '<label for="' . esc_attr( $id ) . '" class="ag-sr">دستور خود را بنویسید</label><textarea id="' . esc_attr( $id ) . '" name="q" rows="3" maxlength="6000" placeholder="' . esc_attr( $placeholder ) . '">'
		. esc_textarea( $view->value( $attributes, 'prompt' ) ) . '</textarea>'
		. '<div class="ag-comp-bar"><a class="ag-ibtn ag-attach" href="' . esc_url( home_url( '/chat' ) ) . '" aria-label="افزودن عکس یا فایل">' . $svg( '<path d="M5 12h14"/><path d="M12 5v14"/>', 18 ) . '</a>'
		. '<span class="ag-comp-spacer"></span>'
		. ( '' !== $note ? '<span class="ag-comp-cost ag-comp-note">' . esc_html( $note ) . '</span>' : $costs )
		. '<button type="submit" class="ag-send" aria-label="' . esc_attr( $cta ) . '">' . $svg( '<path d="m5 12 7-7 7 7"/><path d="M12 19V5"/>', 18 ) . '</button></div></form>';
};
