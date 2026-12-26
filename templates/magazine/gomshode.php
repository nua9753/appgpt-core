<?php
defined( 'ABSPATH' ) || exit;
$doors = array(
	'/ai-image/' => array( 'image', 'ساخت عکس با هوش مصنوعی', 'appgpt-gomshode-door' ),
	'/ai-video/' => array( 'video', 'ساخت ویدیو با هوش مصنوعی', 'appgpt-gomshode-door-2' ),
	'/ai-music/' => array( 'music', 'ساخت آهنگ با هوش مصنوعی', 'appgpt-gomshode-door-3' ),
	'/blog/'     => array( 'list', 'آموزش هوش مصنوعی', 'appgpt-gomshode-door-4' ),
);
?>
<section class="appgpt-band appgpt-majale-hero appgpt-majale-lost appgpt-gomshode-band">
	<div class="appgpt-wrap appgpt-majale-chat">
		<p class="appgpt-majale-user-bubble appgpt-majale-large"><bdi dir="ltr">appgpt.chat/…</bdi></p>
		<div class="appgpt-majale-reply" data-reply>
			<?php echo $magazine->avatar( 26, 'appgpt-majale-large' ); ?>
			<div class="appgpt-majale-bubble">
				<span class="appgpt-majale-dots" aria-hidden="true"><i></i><i></i><i></i></span>
				<div class="appgpt-gomshode-code" aria-hidden="true"><i>۴</i><i><?php echo $magazine->icon( 'logo', 92 ); ?></i><i>۴</i></div>
				<h1>این صفحه پیدا نشد</h1>
				<p data-stream>شاید آدرسش عوض شده یا یک حرف جا افتاده است. بگویید دنبال چه بودید تا با هم پیدایش کنیم.</p>
			</div>
		</div>
		<form class="appgpt-majale-composer appgpt-majale-search-box" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="appgpt-visually-hidden" for="lost-search">دنبال چه بودید؟</label>
			<input id="lost-search" type="text" name="s" placeholder="دنبال چه بودید؟" required />
			<button type="submit" class="appgpt-button appgpt-outline">جستجو در مجله</button>
			<button type="submit" class="appgpt-button" formaction="/chat" data-chat>پرسیدن در چت</button>
		</form>
	</div>
</section>
<section class="appgpt-section appgpt-wrap">
	<h2 class="appgpt-gomshode-spaced">یا از این‌جا ادامه دهید</h2>
	<div class="appgpt-majale-lost-doors appgpt-gomshode-doors">
		<?php foreach ( $doors as $href => list( $icon, $name, $door ) ) : ?>
			<a class="<?php echo esc_attr( $door ); ?>" href="<?php echo esc_attr( $href ); ?>"><?php echo $magazine->icon( $icon, 24 ); ?><strong><?php echo esc_html( $name ); ?></strong></a>
		<?php endforeach; ?>
	</div>
</section>
