<?php
defined( 'ABSPATH' ) || exit;
$posts = $magazine->posts();
$first = is_paged() ? null : array_shift( $posts );
echo $magazine->part(
	'crumbs',
	array(
		'links' => array( 'مجله' => $magazine->blog() ),
		'here'  => 'همه‌ی مطالب',
	)
), $magazine->part(
	'heading',
	array(
		'title'  => 'همه‌ی مطالب',
		'text'   => $magazine->number( $magazine->total() ) . ' مطلب درباره‌ی کار با مدل‌های هوش مصنوعی؛ از تازه‌ترین به قدیمی‌ترین.',
		'search' => 'چه چیزی می‌خواهید یاد بگیرید؟',
	)
), $first ? $magazine->part( 'first', array( 'post' => $first ) ) : '';
?>
<section class="appgpt-wrap appgpt-majale-list">
	<?php echo $magazine->part( 'tabs' ); ?>
	<div class="appgpt-majale-card-grid">
		<?php
		foreach ( $posts as $post ) {
			echo $magazine->part( 'card', compact( 'post' ) );
		}
		echo $magazine->part( 'app-card' );
		?>
	</div>
</section>
<?php
echo $magazine->pages(), $magazine->part( 'download' );
