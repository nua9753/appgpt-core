<?php defined( 'ABSPATH' ) || exit; ?>
<div class="appgpt-majale-ask-dock" data-dock>
	<?php if ( $data['sections'] ) : ?>
		<nav class="appgpt-majale-toc-sheet appgpt-majale-toc" id="majale-toc" aria-label="فهرست مطلب" data-toc hidden><?php echo $magazine->part( 'toc', $data ); ?></nav>
	<?php endif; ?>
	<div class="appgpt-majale-greeting" data-greeting>
		<div class="appgpt-majale-greeting-row">
			<span class="appgpt-majale-greeting-avatar" aria-hidden="true"><?php echo $magazine->icon( 'logo', 19 ); ?></span>
			<p class="appgpt-majale-greeting-text">سلام، من <b>اپ جی‌پی‌تی</b> هستم. هر سؤالی دارید، از من بپرسید.</p>
			<button type="button" class="appgpt-majale-greeting-close" aria-label="بستن گفتگو" data-greeting-close><?php echo $magazine->icon( 'dismiss', 17 ); ?></button>
		</div>
		<div class="appgpt-majale-suggestions" data-suggestions hidden>
			<a href="<?php echo esc_attr( $magazine->chat( 'یک ایمیل رسمی برایم بنویس' ) ); ?>">یک ایمیل رسمی برایم بنویس</a>
			<a href="<?php echo esc_attr( $magazine->chat( 'یک برنامه هفتگی برایم بنویس' ) ); ?>">یک برنامه هفتگی برایم بنویس</a>
			<a href="<?php echo esc_attr( $magazine->chat( 'یک عکس برایم بساز' ) ); ?>">یک عکس برایم بساز</a>
		</div>
		<p class="appgpt-majale-greeting-text appgpt-majale-own-question" data-own hidden></p>
		<div class="appgpt-majale-greeting-row" data-own-reply hidden>
			<span class="appgpt-majale-greeting-avatar" aria-hidden="true"><?php echo $magazine->icon( 'logo', 19 ); ?></span>
			<p class="appgpt-majale-greeting-text" role="status"><span class="appgpt-majale-greeting-dots" aria-hidden="true"><i></i><i></i><i></i></span>بفرستید تا جوابش را در چت بدهم.</p>
		</div>
	</div>
	<form class="appgpt-majale-ask-bar" action="/chat">
		<?php if ( $data['sections'] ) : ?>
			<button type="button" class="appgpt-majale-toc-button" aria-label="فهرست مطلب" aria-expanded="false" aria-controls="majale-toc" data-toc-open><span class="appgpt-majale-ring appgpt-majale-small" aria-hidden="true"><b data-toc-now>۱</b></span></button>
		<?php endif; ?>
		<span class="appgpt-majale-ask-avatar" aria-hidden="true"><?php echo $magazine->icon( 'logo', 22 ); ?></span>
		<label><input type="text" name="q" aria-label="هر سؤالی دارید بپرسید؛ جواب در اپ جی‌پی‌تی باز می‌شود" placeholder="از اپ جی‌پی‌تی بپرسید" enterkeyhint="send" autocomplete="off" data-dock-field /></label>
		<span class="appgpt-majale-ask-model" aria-hidden="true"><bdi>AppGPT 1.1</bdi></span>
		<button type="submit" class="appgpt-majale-ask-go"><span>بپرسید</span><?php echo $magazine->icon( 'send', 19 ); ?></button>
	</form>
</div>
