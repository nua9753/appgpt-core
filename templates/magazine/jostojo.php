<?php
defined( 'ABSPATH' ) || exit;
$word  = trim( (string) get_search_query( false ) );
$kinds = array(
	'post'     => 'مطلب',
	'agm_news' => 'خبر',
);
$kind  = (string) get_query_var( 'post_type' );
$link  = static fn ( array $more = array() ): string => add_query_arg( array( 's' => rawurlencode( $word ) ) + $more, home_url( '/' ) );
$posts = $magazine->posts();
echo $magazine->part(
	'crumbs',
	array(
		'links' => array( 'مجله' => $magazine->blog() ),
		'here'  => 'جستجو',
	)
);
?>
<section class="appgpt-band appgpt-majale-hero appgpt-muted-band appgpt-majale-search-hero">
	<div class="appgpt-wrap appgpt-majale-chat">
		<h1>نتیجه جستجو برای «<?php echo esc_html( $word ); ?>»</h1>
		<?php
		echo $magazine->part(
			'search-form',
			array(
				'value' => $word,
				'hint'  => 'مثلا پرامپت، ترجمه یا کلود',
			)
		);
		?>
		<nav class="appgpt-tabs" aria-label="نوع نتیجه">
			<a href="<?php echo esc_url( $link() ); ?>"<?php echo isset( $kinds[ $kind ] ) ? '' : ' aria-current="page"'; ?>>همه <small><?php echo esc_html( $magazine->number( $magazine->matches( 'any' ) ) ); ?></small></a>
			<?php foreach ( $kinds as $type => $name ) : ?>
				<a href="<?php echo esc_url( $link( array( 'post_type' => $type ) ) ); ?>"<?php echo $type === $kind ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $name ); ?> <small><?php echo esc_html( $magazine->number( $magazine->matches( $type ) ) ); ?></small></a>
			<?php endforeach; ?>
		</nav>
	</div>
</section>
<section class="appgpt-section appgpt-wrap appgpt-majale-chat">
	<div class="appgpt-majale-results">
		<?php foreach ( $posts as $post ) : ?>
			<a class="appgpt-majale-result appgpt-majale-result-<?php echo esc_attr( $post->post_type ); ?>" href="<?php echo esc_url( get_permalink( $post ) ); ?>">
				<i><?php echo esc_html( $kinds[ $post->post_type ] ?? 'صفحه' ); ?></i>
				<span><strong><?php echo $magazine->mark( get_the_title( $post ), $word ); ?></strong><small><?php echo esc_html( $magazine->excerpt( $post, 28 ) ); ?></small></span>
				<?php echo $magazine->icon( 'arrow' ); ?>
			</a>
		<?php endforeach; ?>
	</div>
	<?php echo $magazine->pages(); ?>
	<div class="appgpt-intro">
		<p class="appgpt-majale-user-bubble"><?php echo esc_html( $word ); ?></p>
		<div class="appgpt-majale-app-answer">
			<?php echo $magazine->avatar( 20 ); ?>
			<div>
				<p><?php echo esc_html( $posts ? 'اگر جوابتان بین این‌ها نبود، همین را از اپ جی‌پی‌تی بپرسید.' : 'در مجله چیزی با این عبارت پیدا نشد. املای کلمه را نگاه کنید یا همین را از اپ جی‌پی‌تی بپرسید.' ); ?></p>
				<a class="appgpt-button appgpt-majale-small" href="<?php echo esc_attr( $magazine->chat( $word ) ); ?>">پرسیدن در چت ←</a>
			</div>
		</div>
	</div>
	<div class="appgpt-majale-suggested">
		<strong>شاید دنبال این‌ها هستید</strong>
		<div class="appgpt-majale-suggested-tags">
			<?php foreach ( array( 'عکس', 'ترجمه', 'تلگرام', 'پرامپت', 'پاورپوینت' ) as $name ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 's', rawurlencode( $name ), home_url( '/' ) ) ); ?>"><?php echo esc_html( $name ); ?></a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php
echo $magazine->part( 'download' );
