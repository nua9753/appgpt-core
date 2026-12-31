<?php
defined( 'ABSPATH' ) || exit;
$post = $data['post'];
$tag  = $data['tag'] ?? 'h2';
$link = get_permalink( $post );
?>
<article class="appgpt-majale-card">
	<?php if ( has_post_thumbnail( $post ) ) : ?>
		<a class="appgpt-majale-card-cover" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
			<?php
			echo get_the_post_thumbnail(
				$post,
				'medium_large',
				array(
					'alt'     => '',
					'loading' => 'lazy',
					'sizes'   => '(max-width: 760px) 174px, 390px',
				)
			);
			?>
		</a>
	<?php endif; ?>
	<<?php echo tag_escape( $tag ); ?> class="appgpt-majale-card-title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></<?php echo tag_escape( $tag ); ?>>
	<p class="appgpt-majale-card-text"><?php echo esc_html( $magazine->excerpt( $post ) ); ?></p>
	<?php echo $magazine->part( 'meta', $data ); ?>
</article>
