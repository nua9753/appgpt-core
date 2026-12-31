<?php
defined( 'ABSPATH' ) || exit;
$now   = get_queried_object();
$text  = trim( wp_strip_all_tags( term_description( $now ) ) );
$posts = $magazine->posts();
$first = is_paged() ? null : array_shift( $posts );
$makes = array(
	'ساخت عکس'          => 'مثلا یک گربه‌ی نارنجی کنار پنجره‌ی بارانی، نور غروب',
	'تبدیل عکس به انیمه' => 'مثلا عکس پروفایلم را به سبک انیمه‌ی ملایم تبدیل کن',
	'افزایش کیفیت'       => 'مثلا این عکس قدیمی را واضح و تمیز کن',
	'ساخت لوگو'          => 'مثلا لوگوی ساده برای کافه‌ای به نام ماهور',
);
echo $magazine->part(
	'crumbs',
	array(
		'links' => array( 'مجله' => $magazine->blog() ),
		'here'  => $now->name,
	)
), $magazine->part(
	'heading',
	array(
		'title' => $now->name,
		'text'  => $text,
	)
), $first ? $magazine->part( 'first', array( 'post' => $first ) ) : '';
?>
<section class="appgpt-wrap appgpt-majale-list">
	<?php echo $magazine->part( 'tabs', array( 'now' => $now->term_id ) ); ?>
	<div class="appgpt-majale-card-grid">
		<?php
		foreach ( $posts as $post ) {
			echo $magazine->part( 'card', compact( 'post' ) );
		}
		?>
	</div>
</section>
<?php echo $magazine->pages(); ?>
<section class="appgpt-wrap appgpt-majale-maker" data-maker>
	<div>
		<h2>چه عکسی در ذهن دارید؟</h2>
		<p class="appgpt-muted">کار را انتخاب کنید و در یک جمله بنویسید. ادامه‌اش در اپ جی‌پی‌تی باز می‌شود. عکس اول برای هر کاربر رایگان است.</p>
	</div>
	<div>
		<div class="appgpt-majale-maker-tabs" role="group" aria-label="نوع کار">
			<?php foreach ( $makes as $name => $hint ) : ?>
				<button type="button" aria-pressed="<?php echo array_key_first( $makes ) === $name ? 'true' : 'false'; ?>" data-hint="<?php echo esc_attr( $hint ); ?>" data-work="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $name ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php
		echo $magazine->part(
			'ask',
			array(
				'label'  => 'عکسی که می‌خواهید',
				'hint'   => $makes['ساخت عکس'],
				'button' => 'بساز',
			)
		);
		?>
		<a class="appgpt-majale-maker-link" href="/ai-image/">ساخت عکس با هوش مصنوعی چطور کار می‌کند؟</a>
	</div>
</section>
<?php
echo $magazine->part( 'download' );
