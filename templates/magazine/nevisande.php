<?php
defined( 'ABSPATH' ) || exit;
$author = get_queried_object();
$posts  = $magazine->posts();
$about  = trim( wp_strip_all_tags( get_the_author_meta( 'description', $author->ID ) ) );
$topics = count( array_unique( array_map( static fn ( WP_Post $post ): int => $magazine->category( $post )?->term_id ?? 0, $posts ) ) );
echo $magazine->part(
	'crumbs',
	array(
		'links' => array( 'مجله' => $magazine->blog() ),
		'here'  => $author->display_name,
	)
);
?>
<section class="appgpt-band appgpt-majale-hero appgpt-nevisande-band">
	<div class="appgpt-wrap appgpt-majale-chat">
		<p class="appgpt-majale-user-bubble appgpt-majale-large">نویسنده‌ی این مطلب‌ها کیست؟</p>
		<div class="appgpt-majale-reply" data-reply>
			<span class="appgpt-avatar appgpt-majale-large appgpt-majale-letter" aria-hidden="true"><?php echo esc_html( $magazine->initial( $author->display_name ) ); ?></span>
			<div class="appgpt-majale-bubble">
				<span class="appgpt-majale-dots" aria-hidden="true"><i></i><i></i><i></i></span>
				<h1><?php echo esc_html( $author->display_name ); ?></h1>
				<p data-stream><?php echo esc_html( '' !== $about ? $about : 'نویسنده‌ی مجله‌ی اپ جی‌پی‌تی. همه‌ی مطلب‌هایش را پایین همین صفحه می‌بینید.' ); ?></p>
				<dl class="appgpt-majale-numbers">
					<div><dt>مطلب</dt><dd><?php echo esc_html( $magazine->number( $magazine->total() ) ); ?></dd></div>
					<div><dt>دسته</dt><dd><?php echo esc_html( $magazine->number( $topics ) ); ?></dd></div>
					<?php if ( $posts ) : ?>
						<div><dt>تازه‌ترین</dt><dd><?php echo esc_html( $magazine->date( $posts[0], 'd MMMM' ) ); ?></dd></div>
					<?php endif; ?>
				</dl>
			</div>
		</div>
	</div>
</section>
<section class="appgpt-section appgpt-wrap">
	<div class="appgpt-section-head">
		<h2>مطلب‌های <?php echo esc_html( $author->display_name ); ?></h2>
	</div>
	<div class="appgpt-majale-card-grid">
		<?php
		foreach ( $posts as $index => $post ) {
			echo $magazine->part( 'card', compact( 'post', 'index' ) );
		}
		?>
	</div>
</section>
<?php
echo $magazine->pages(), $magazine->part( 'download' );
