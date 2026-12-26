<?php
/**
 * Introduces the app on campaign pages: what it makes, what it costs to start, and how to begin.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$image = static fn ( string $name, int $width, int $height, string $alt = '' ): string => sprintf(
		'<img src="%s" alt="%s" width="%d" height="%d" loading="lazy" decoding="async">',
		esc_url( $view->asset( 'src/Blocks/app-intro/img/' . $name . '.webp' ) ),
		esc_attr( $alt ),
		$width,
		$height
	);
	// A page that is not published yet keeps its name and loses only the link.
	$anchor = static function ( string $path, string $text ) use ( $view ): string {
		$link = $view->link( $path );
		return '' !== $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text );
	};
	$card   = static fn ( string $name, string $title, string $text, string $art ): string =>
		'<li class="appgpt-moarefi-card is-' . $name . '"><div class="appgpt-moarefi-text"><h3>' . $title . '</h3><p>' . esc_html( $text ) . '</p></div><div class="appgpt-moarefi-art" aria-hidden="true">' . $art . '</div></li>';
	$prompt = static fn ( string $text ): string => '<span class="appgpt-moarefi-prompt">' . esc_html( $text ) . '</span>';

	$bars = '';
	foreach ( array( 34, 58, 82, 46, 70, 100, 62, 88, 40, 74, 96, 54, 80, 44, 66, 90, 50, 72, 36, 60, 84, 48 ) as $index => $height ) {
		$bars .= '<i style="height:' . $height . '%;animation-delay:-' . ( $index * 0.17 ) . 's"></i>';
	}

	$cards = $card(
		'photo',
		$anchor( '/ai-image', 'ساخت عکس با هوش مصنوعی' ),
		'بنویسید چه عکسی می‌خواهید، یا عکس خودتان را بدهید و یک قالب آماده انتخاب کنید.',
		$image( 'retro', 330, 430 ) . $image( 'scrap', 330, 430 ) . $image( 'caric', 330, 430 )
	) . $card(
		'chat',
		'چت رایگان با هوش مصنوعی',
		'سوال بپرسید، متن بنویسید، ترجمه کنید یا فایل و PDF بدهید تا خلاصه کند.',
		$prompt( 'یک کپشن کوتاه برای کافه‌ام بنویس' ) . '<span class="appgpt-moarefi-reply">یک فنجان حال خوب، همین نزدیکی. امروز مهمان ما باشید.</span>'
	) . $card(
		'music',
		$anchor( '/ai-music', 'ساخت آهنگ با هوش مصنوعی' ),
		'موضوع و حال و هوا را بگویید یا شعر خودتان را بدهید تا آهنگش را بشنوید.',
		$prompt( 'آهنگ شاد برای تولد سارا' ) . '<span class="appgpt-moarefi-bars">' . $bars . '</span>'
	) . $card(
		'video',
		$anchor( '/ai-video', 'ساخت ویدیو با هوش مصنوعی' ),
		'یک صحنه را توصیف کنید یا به یک عکس جان بدهید تا ویدیوی کوتاه بسازد.',
		$image( 'moon', 640, 500 ) . '<span class="appgpt-moarefi-play">' . $view->icon( 'play', 26 ) . '</span>' . $prompt( 'فضانوردی که از ماه، زمین را تماشا می‌کند' )
	);

	$more = '';
	foreach ( array(
		'/ai-logo'        => 'ساخت لوگو با هوش مصنوعی',
		'/photo-enhancer' => 'افزایش کیفیت عکس',
		'/photo-to-anime' => 'تبدیل عکس به انیمه',
		'/animate-photo'  => 'متحرک سازی عکس',
		'/birthday-song'  => 'آهنگ تولد با اسم',
	) as $path => $text ) {
		$link  = $view->link( $path );
		$more .= '' !== $link ? '<li><a href="' . esc_url( $link ) . '">' . esc_html( $text ) . '</a></li>' : '';
	}

	$facts = '';
	foreach ( array(
		array( 'چت رایگان', 'سهمیه چت هر ۵ ساعت دوباره پر می‌شود.' ),
		array( 'یک عکس هدیه', 'هر کاربر یک بار، رایگان عکس می‌سازد.' ),
		array( 'بدون اشتراک اجباری', 'هر عکس، ویدیو و آهنگ قیمت خودش را دارد.' ),
		array( 'بازگشت اعتبار', 'اگر ساختی ناموفق باشد، اعتبارش برمی‌گردد.' ),
	) as $fact ) {
		$facts .= '<li><strong>' . esc_html( $fact[0] ) . '</strong>' . esc_html( $fact[1] ) . '</li>';
	}

	$steps = '';
	foreach ( array(
		array( 'با شماره موبایل وارد شوید', 'ایمیل، شماره خارجی و فیلترشکن لازم نیست.' ),
		array( 'به فارسی بنویسید چه می‌خواهید', 'لازم نیست مدل انتخاب کنید؛ اپ مدل مناسب را پیدا می‌کند.' ),
		array( 'نتیجه را بگیرید', 'ساخته‌هایتان روی گوشی و کامپیوتر، در یک حساب می‌ماند.' ),
	) as $step ) {
		$steps .= '<li><div><strong>' . esc_html( $step[0] ) . '</strong>' . esc_html( $step[1] ) . '</div></li>';
	}

	$download = $view->link( '/download' );
	$back     = $view->text( $attributes, 'back' );

	return '<section class="appgpt-moarefi" id="about-app"><div class="appgpt-moarefi-head"><h2>' . $view->text( $attributes, 'title' ) . '</h2><p>' . $view->text( $attributes, 'text' ) . '</p></div>'
		. '<ul class="appgpt-moarefi-cards">' . $cards . '</ul>'
		. ( '' !== $more ? '<ul class="appgpt-moarefi-more">' . $more . '</ul>' : '' )
		. '<ul class="appgpt-moarefi-facts">' . $facts . '</ul>'
		. '<div class="appgpt-moarefi-start"><div><h2>شروع کار با اپ جی‌پی‌تی</h2><ol>' . $steps . '</ol><div class="appgpt-moarefi-go"><a class="is-main" href="' . esc_url( home_url( '/chat' ) ) . '">شروع رایگان</a>'
		. ( '' !== $download ? '<a href="' . esc_url( $download ) . '">دانلود هوش مصنوعی</a>' : '' ) . '</div></div>'
		. '<div class="appgpt-moarefi-phones">' . $image( 'app-templates', 480, 1066, 'قالب‌های آماده عکس در اپ جی‌پی‌تی' ) . $image( 'app-home', 480, 1066, 'صفحه اول اپ جی‌پی‌تی' ) . '</div></div>'
		. ( '' !== $back ? '<a class="appgpt-moarefi-back" href="#wheel">' . $back . '</a>' : '' ) . '</section>';
};
