<?php
defined( 'ABSPATH' ) || exit;
echo $magazine->part(
	'crumbs',
	array(
		'links' => array( 'مجله' => $magazine->blog() ),
		'here'  => 'اخبار',
	)
);
?>
<header class="appgpt-wrap appgpt-majale-news-head">
	<h1>اخبار</h1>
	<p>تازه‌های هوش مصنوعی و مدل‌های جدید؛ کوتاه، به ترتیب زمان و بدون حاشیه.</p>
</header>
<div class="appgpt-wrap appgpt-majale-news-head appgpt-majale-news-list">
	<?php foreach ( $magazine->days() as $day => $items ) : ?>
		<section>
			<h2><?php echo esc_html( $day ); ?></h2>
			<?php
			foreach ( $items as $post ) {
				echo $magazine->part( 'news-row', compact( 'post' ) );
			}
			?>
		</section>
	<?php endforeach; ?>
	<?php echo $magazine->pages(); ?>
</div>
