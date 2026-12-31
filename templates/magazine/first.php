<?php
defined( 'ABSPATH' ) || exit;
$post = $data['post'];
$link = get_permalink( $post );
?>
<section class="appgpt-wrap">
	<article class="appgpt-majale-first">
		<?php if ( has_post_thumbnail( $post ) ) : ?>
			<a class="appgpt-majale-first-cover" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">
				<?php
				echo get_the_post_thumbnail(
					$post,
					'large',
					array(
						'alt'           => '',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'sizes'         => '(max-width: 760px) 92vw, 590px',
					)
				);
				?>
			</a>
		<?php endif; ?>
		<div class="appgpt-majale-first-text">
			<?php
			echo $magazine->part(
				'meta',
				array(
					'post'  => $post,
					'badge' => 'تازه‌ترین',
				)
			);
			?>
			<h2><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h2>
			<p><?php echo esc_html( $magazine->excerpt( $post, 34 ) ); ?></p>
			<a class="appgpt-button" href="<?php echo esc_url( $link ); ?>">خواندن مطلب ←</a>
		</div>
	</article>
</section>
