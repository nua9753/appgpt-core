<?php defined( 'ABSPATH' ) || exit; ?>
<section class="appgpt-majale-panel appgpt-majale-next" aria-label="ادامه در اپ جی‌پی‌تی">
	<p>ما اپ جی‌پی‌تی هستیم؛ اپ و سایت چت فارسی با GPT، Claude و مدل‌های دیگر. <a href="/chat">همین را آن‌جا امتحان کنید ←</a></p>
	<ul>
		<?php foreach ( $magazine->questions( $data['title'] ) as $question => $href ) : ?>
			<li><a href="<?php echo esc_attr( $href ); ?>"><?php echo esc_html( $question ), $magazine->icon( 'arrow', 18 ); ?></a></li>
		<?php endforeach; ?>
	</ul>
	<div class="appgpt-majale-next-app">
		<p><strong>همه‌ی مدل‌ها، در یک اپ فارسی</strong>با GPT، Claude و DeepSeek فارسی چت کنید و همان‌جا متن بنویسید و ترجمه کنید.</p>
		<a class="appgpt-button" href="/chat">ورود به اپ ←</a>
	</div>
</section>
