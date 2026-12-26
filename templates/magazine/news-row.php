<?php
defined( 'ABSPATH' ) || exit;
$post = $data['post'];
?>
<article class="appgpt-majale-news-row">
	<time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo esc_html( $magazine->time( $post ) ); ?></time>
	<div>
		<h3><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h3>
		<p><?php echo esc_html( $magazine->excerpt( $post, 34 ) ); ?></p>
	</div>
</article>
