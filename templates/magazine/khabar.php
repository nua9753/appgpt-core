<?php
defined( 'ABSPATH' ) || exit;
$post    = get_queried_object();
$article = $magazine->article( $post );
$next    = $magazine->related( $post, 2 );
echo $magazine->part(
	'crumbs',
	array(
		'links' => array(
			'مجله'  => $magazine->blog(),
			'اخبار' => $magazine->news(),
		),
	)
);
?>
<header class="appgpt-wrap appgpt-majale-news-head appgpt-khabar-top">
	<h1><?php echo esc_html( get_the_title( $post ) ); ?></h1>
	<p class="appgpt-majale-news-by"><b><?php echo esc_html( $magazine->author( $post )->display_name ); ?></b><time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo esc_html( $magazine->date( $post ) . '، ' . $magazine->time( $post ) ); ?></time></p>
</header>
<article class="appgpt-wrap appgpt-majale-news-head appgpt-khabar-body">
	<div class="appgpt-majale-news-lead" data-reply>
		<?php echo $magazine->avatar( 20 ); ?>
		<div>
			<span class="appgpt-majale-dots" aria-hidden="true"><i></i><i></i><i></i></span>
			<p data-stream><?php echo wp_kses_post( $article->lead ); ?></p>
		</div>
	</div>
	<?php
	echo $article->intro;
	foreach ( $article->sections as $section ) {
		printf( '<%1$s id="%2$s">%3$s</%1$s>%4$s', tag_escape( $section['tag'] ), esc_attr( $section['id'] ), $section['title'], $section['html'] );
	}
	echo $magazine->part(
		'ask',
		array(
			'label'  => 'درباره‌ی این خبر بپرسید؛ جواب در اپ جی‌پی‌تی باز می‌شود',
			'hint'   => 'درباره‌ی این خبر بپرسید',
			'button' => 'بپرسید',
		)
	);
	?>
</article>
<?php if ( $next ) : ?>
	<section class="appgpt-wrap appgpt-majale-news-head appgpt-majale-news-next">
		<h2>خبرهای دیگر</h2>
		<?php
		foreach ( $next as $item ) {
			echo $magazine->part( 'news-row', array( 'post' => $item ) );
		}
		?>
	</section>
	<?php
endif;
