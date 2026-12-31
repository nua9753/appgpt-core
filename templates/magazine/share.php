<?php
defined( 'ABSPATH' ) || exit;
$post = $data['post'];
$link = get_permalink( $post );
$text = rawurlencode( wp_strip_all_tags( get_the_title( $post ) ) );
$url  = rawurlencode( $link );
?>
<div class="appgpt-majale-share" role="group" aria-label="اشتراک‌گذاری">
	<button type="button" aria-pressed="false" aria-label="پسندیدم" data-like="<?php echo esc_attr( (string) $post->ID ); ?>"><?php echo $magazine->icon( 'heart' ); ?></button>
	<button type="button" aria-label="کپی لینک" data-link="<?php echo esc_url( $link ); ?>"><?php echo $magazine->icon( 'link' ); ?></button>
	<a href="<?php echo esc_url( "https://t.me/share/url?url=$url&text=$text" ); ?>" target="_blank" rel="noopener nofollow" aria-label="تلگرام"><?php echo $magazine->icon( 'telegram' ); ?></a>
	<a href="<?php echo esc_url( "https://x.com/intent/tweet?url=$url&text=$text" ); ?>" target="_blank" rel="noopener nofollow" aria-label="ایکس"><?php echo $magazine->icon( 'close-thin', 18 ); ?></a>
	<button type="button" aria-label="پخش دوباره‌ی جواب" data-again><?php echo $magazine->icon( 'again' ); ?></button>
	<span aria-live="polite" data-copied></span>
</div>
