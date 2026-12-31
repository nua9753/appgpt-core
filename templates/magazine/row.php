<?php
defined( 'ABSPATH' ) || exit;
$post = $data['post'];
?>
<li>
	<article class="appgpt-majale-row">
		<?php
		echo get_the_post_thumbnail(
			$post,
			'medium_large',
			array(
				'alt'     => '',
				'loading' => 'lazy',
				'sizes'   => '180px',
			)
		);
		?>
		<div>
			<h3><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h3>
			<?php echo $magazine->part( 'meta', $data ); ?>
		</div>
		<span class="appgpt-majale-row-arrow" aria-hidden="true"><?php echo $magazine->icon( 'arrow' ); ?></span>
	</article>
</li>
