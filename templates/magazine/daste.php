<?php
defined( 'ABSPATH' ) || exit;
$now   = get_queried_object();
$terms = $magazine->categories();
$text  = trim( wp_strip_all_tags( term_description( $now ) ) );
$makes = array(
	'ساخت عکس'          => array( 'image', 'مثلا یک گربه‌ی نارنجی کنار پنجره‌ی بارانی، نور غروب' ),
	'تبدیل عکس به انیمه' => array( 'image', 'مثلا عکس پروفایلم را به سبک انیمه‌ی ملایم تبدیل کن' ),
	'افزایش کیفیت'       => array( 'image', 'مثلا این عکس قدیمی را واضح و تمیز کن' ),
	'ساخت لوگو'          => array( 'image', 'مثلا لوگوی ساده برای کافه‌ای به نام ماهور' ),
);
echo $magazine->part(
	'crumbs',
	array(
		'links' => array( 'مجله' => $magazine->blog() ),
		'here'  => $now->name,
	)
);
?>
<section class="appgpt-band appgpt-majale-category-hero appgpt-daste-band">
	<div class="appgpt-wrap">
		<nav class="appgpt-majale-category-rail" aria-label="دسته‌ها">
			<a href="<?php echo esc_url( $magazine->blog() ); ?>">همه</a>
			<?php foreach ( $terms as $term ) : ?>
				<a href="<?php echo esc_url( get_category_link( $term ) ); ?>"<?php echo $term->term_id === $now->term_id ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $term->name ); ?></a>
			<?php endforeach; ?>
		</nav>
		<div class="appgpt-majale-category-title">
			<h1><?php echo esc_html( $now->name ); ?></h1>
			<?php if ( '' !== $text ) : ?>
				<p><?php echo esc_html( $text ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</section>
<section class="appgpt-wrap appgpt-majale-category-picks">
	<?php
	foreach ( $magazine->posts() as $post ) {
		echo $magazine->part( 'pick', compact( 'post' ) );
	}
	?>
</section>
<?php echo $magazine->pages(); ?>
<section class="appgpt-section appgpt-wrap appgpt-majale-maker" data-maker>
	<div>
		<h2>چه عکسی در ذهن دارید؟</h2>
		<p class="appgpt-muted">کار را انتخاب کنید و در یک جمله بنویسید. ادامه‌اش در اپ جی‌پی‌تی باز می‌شود. عکس اول برای هر کاربر رایگان است.</p>
	</div>
	<div>
		<div class="appgpt-majale-maker-tabs" role="group" aria-label="نوع کار">
			<?php foreach ( $makes as $name => list( $mode, $hint ) ) : ?>
				<button type="button" aria-pressed="<?php echo array_key_first( $makes ) === $name ? 'true' : 'false'; ?>" data-hint="<?php echo esc_attr( $hint ); ?>" data-work="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $name ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php
		echo $magazine->part(
			'ask',
			array(
				'label'  => 'عکسی که می‌خواهید',
				'hint'   => $makes['ساخت عکس'][1],
				'button' => 'بساز',
			)
		);
		?>
		<a class="appgpt-majale-maker-link" href="/ai-image/">ساخت عکس با هوش مصنوعی چطور کار می‌کند؟</a>
	</div>
</section>
<?php
echo $magazine->part( 'download' );
