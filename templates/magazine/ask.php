<?php defined( 'ABSPATH' ) || exit; ?>
<form class="appgpt-majale-field" action="/chat">
	<input type="text" name="q" aria-label="<?php echo esc_attr( $data['label'] ); ?>" placeholder="<?php echo esc_attr( $data['hint'] ); ?>" enterkeyhint="send" required />
	<button type="submit" class="appgpt-majale-go" aria-label="<?php echo esc_attr( $data['button'] ); ?>"><?php echo $magazine->icon( 'send' ); ?></button>
</form>
