<?php
defined( 'ABSPATH' ) || exit;
$post = $data['post'];
?>
<article class="appgpt-majale-pick">
	<?php if ( has_post_thumbnail( $post ) ) : ?>
		<a class="appgpt-majale-pick-cover" href="<?php echo esc_url( get_permalink( $post ) ); ?>" tabindex="-1" aria-hidden="true"><?php echo get_the_post_thumbnail( $post, 'large', array( 'alt' => '', 'sizes' => '(max-width: 760px) 92vw, 640px' ) ); ?></a>
	<?php endif; ?>
	<h2><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h2>
	<?php echo $magazine->part( 'meta', $data ); ?>
</article>
