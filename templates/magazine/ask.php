<?php defined( 'ABSPATH' ) || exit; ?>
<form class="appgpt-majale-maker-box" action="/chat" data-ask-box>
	<label><input type="text" name="q" aria-label="<?php echo esc_attr( $data['label'] ); ?>" placeholder="<?php echo esc_attr( $data['hint'] ); ?>" enterkeyhint="send" required /></label>
	<button type="submit" class="appgpt-majale-ask-go"><span><?php echo esc_html( $data['button'] ); ?></span><?php echo $magazine->icon( 'send', 19 ); ?></button>
</form>
