<?php defined( 'ABSPATH' ) || exit; ?>
<div class="appgpt-majale-dock" data-dock>
	<?php if ( $data['sections'] ) : ?>
		<nav class="appgpt-majale-toc appgpt-majale-toc-sheet" id="majale-toc" aria-label="فهرست مطلب" data-toc hidden><?php echo $magazine->part( 'toc', $data ); ?></nav>
	<?php endif; ?>
	<form class="appgpt-majale-field" action="/chat">
		<?php if ( $data['sections'] ) : ?>
			<button type="button" class="appgpt-majale-toc-button" aria-label="فهرست مطلب" aria-expanded="false" aria-controls="majale-toc" data-toc-open><span class="appgpt-majale-ring" aria-hidden="true"><b data-toc-now>۱</b></span></button>
		<?php endif; ?>
		<input type="text" name="q" aria-label="سؤالتان را بنویسید؛ جواب در اپ جی‌پی‌تی باز می‌شود" placeholder="از اپ جی‌پی‌تی بپرسید" enterkeyhint="send" autocomplete="off" />
		<button type="submit" class="appgpt-majale-go" aria-label="بپرسید"><?php echo $magazine->icon( 'send' ); ?></button>
	</form>
</div>
