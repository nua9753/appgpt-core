<?php
defined( 'ABSPATH' ) || exit;
$posts  = $magazine->posts();
$latest = is_paged() ? null : array_shift( $posts );
echo $magazine->part(
	'crumbs',
	array(
		'links' => array( 'مجله' => $magazine->blog() ),
		'here'  => 'همه‌ی مطالب',
	)
);
?>
<section class="appgpt-band appgpt-hero appgpt-majale-blog-hero">
	<div class="appgpt-wrap">
		<div class="appgpt-majale-blog-head">
			<div>
				<h1>همه‌ی مطالب</h1>
				<p class="appgpt-lead"><?php echo esc_html( $magazine->number( $magazine->total() ) ); ?> مطلب درباره‌ی کار با مدل‌های هوش مصنوعی؛ از تازه‌ترین به قدیمی‌ترین.</p>
			</div>
			<?php echo $magazine->part( 'search-form', array( 'hint' => 'چه چیزی می‌خواهید یاد بگیرید؟' ) ); ?>
		</div>
		<?php if ( $latest ) : ?>
			<article class="appgpt-majale-first">
				<a class="appgpt-majale-first-cover" href="<?php echo esc_url( get_permalink( $latest ) ); ?>" tabindex="-1" aria-hidden="true">
					<?php
					echo get_the_post_thumbnail(
						$latest,
						'large',
						array(
							'alt'           => '',
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'sizes'         => '(max-width: 1000px) 92vw, 600px',
						)
					);
					?>
				</a>
				<div class="appgpt-majale-latest">
					<?php
					echo $magazine->part(
						'meta',
						array(
							'post'  => $latest,
							'badge' => 'تازه‌ترین',
						)
					);
					?>
					<h2 class="appgpt-majale-card-title"><a href="<?php echo esc_url( get_permalink( $latest ) ); ?>"><?php echo esc_html( get_the_title( $latest ) ); ?></a></h2>
					<div class="appgpt-majale-reply" data-reply>
						<?php echo $magazine->avatar( 24, 'appgpt-majale-large' ); ?>
						<div class="appgpt-majale-bubble">
							<span class="appgpt-majale-dots" aria-hidden="true"><i></i><i></i><i></i></span>
							<p data-stream><?php echo esc_html( $magazine->excerpt( $latest, 34 ) ); ?></p>
						</div>
					</div>
					<a class="appgpt-button appgpt-light" href="<?php echo esc_url( get_permalink( $latest ) ); ?>">خواندن مطلب ←</a>
				</div>
			</article>
		<?php endif; ?>
	</div>
</section>
<section class="appgpt-wrap appgpt-majale-blog-list">
	<nav class="appgpt-tabs" aria-label="دسته‌ها">
		<a href="<?php echo esc_url( $magazine->blog() ); ?>" aria-current="page">همه<small><?php echo esc_html( $magazine->number( $magazine->total() ) ); ?></small></a>
		<?php foreach ( $magazine->categories() as $term ) : ?>
			<a href="<?php echo esc_url( get_category_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?><small><?php echo esc_html( $magazine->number( $term->count ) ); ?></small></a>
		<?php endforeach; ?>
	</nav>
	<div class="appgpt-majale-card-grid">
		<?php
		foreach ( $posts as $index => $post ) {
			echo $magazine->part(
				'card',
				array(
					'post'  => $post,
					'index' => $index,
					'tag'   => 'h2',
				)
			);
		}
		echo $magazine->part( 'app-card' );
		?>
	</div>
</section>
<?php
echo $magazine->pages(), $magazine->part( 'download' );
