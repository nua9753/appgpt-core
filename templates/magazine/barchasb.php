<?php
defined( 'ABSPATH' ) || exit;
$now  = get_queried_object();
$text = trim( wp_strip_all_tags( term_description( $now ) ) );
$tags = get_tags(
	array(
		'hide_empty' => true,
		'exclude'    => array( $now->term_id ),
		'number'     => 20,
	)
);
echo $magazine->part(
	'crumbs',
	array(
		'links' => array( 'مجله' => $magazine->blog() ),
		'here'  => $now->name,
	)
);
?>
<section class="appgpt-wrap appgpt-majale-tag-hero">
	<h1><?php echo esc_html( $now->name ); ?></h1>
	<?php if ( '' !== $text ) : ?>
		<p><?php echo esc_html( $text ); ?></p>
	<?php endif; ?>
</section>
<section class="appgpt-wrap appgpt-majale-category-picks appgpt-majale-tag-picks">
	<?php
	foreach ( $magazine->posts() as $post ) {
		echo $magazine->part(
			'pick',
			array(
				'post'     => $post,
				'category' => $magazine->category( $post ),
			)
		);
	}
	?>
</section>
<?php
echo $magazine->pages();
if ( $tags ) :
	?>
	<nav class="appgpt-section appgpt-wrap appgpt-majale-tag-words" aria-label="برچسب‌های دیگر">
		<h2>برچسب‌های دیگر</h2>
		<p>
			<?php foreach ( $tags as $tag ) : ?>
				<a href="<?php echo esc_url( get_tag_link( $tag ) ); ?>"><?php echo esc_html( $tag->name ); ?></a>
			<?php endforeach; ?>
		</p>
	</nav>
	<?php
endif;
