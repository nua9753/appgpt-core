<?php
defined( 'ABSPATH' ) || exit;
$post = $data['post'];
$tag  = $data['tag'] ?? 'h3';
$link = get_permalink( $post );
$tone = array( 'light', 'dark', 'tinted' )[ $data['index'] % 3 ];
?>
<article class="appgpt-majale-card appgpt-majale-card-<?php echo esc_attr( $tone ); ?>">
	<?php if ( has_post_thumbnail( $post ) ) : ?>
		<a class="appgpt-majale-card-cover" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
			<?php
			echo get_the_post_thumbnail(
				$post,
				'medium_large',
				array(
					'alt'     => '',
					'loading' => 'lazy',
					'sizes'   => '(max-width: 760px) 92vw, 390px',
				)
			);
			?>
		</a>
	<?php endif; ?>
	<<?php echo tag_escape( $tag ); ?> class="appgpt-majale-card-title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></<?php echo tag_escape( $tag ); ?>>
	<div class="appgpt-majale-card-answer">
		<?php echo $magazine->avatar(); ?>
		<div class="appgpt-majale-card-text">
			<p><?php echo esc_html( $magazine->excerpt( $post ) ); ?></p>
			<?php echo $magazine->part( 'meta', array( 'post' => $post ) ); ?>
		</div>
	</div>
</article>
