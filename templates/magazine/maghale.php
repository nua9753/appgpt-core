<?php
defined( 'ABSPATH' ) || exit;
$post     = get_queried_object();
$locked   = post_password_required( $post );
$article  = $magazine->article( $post );
$sections = $locked ? array() : $article->sections;
$category = $magazine->category( $post );
$author   = $magazine->author( $post );
$minutes  = $magazine->minutes( $post );
$link     = get_permalink( $post );
$title    = get_the_title( $post );
$plain    = wp_strip_all_tags( $title );
$next     = $magazine->related( $post, 3 );
echo $magazine->part(
	'crumbs',
	array(
		'links' => array( 'مجله' => $magazine->blog() ) + ( $category ? array( $category->name => get_category_link( $category ) ) : array() ),
	)
);
?>
<section class="appgpt-band appgpt-hero appgpt-majale-hero">
	<div class="appgpt-wrap appgpt-majale-chat">
		<div class="appgpt-majale-composer appgpt-majale-question-box">
			<h1><?php echo wp_kses_post( $title ); ?><i class="appgpt-majale-caret" aria-hidden="true"></i></h1>
			<div class="appgpt-composer-foot">
				<span class="appgpt-attach" aria-hidden="true"><?php echo $magazine->icon( 'plus', 18 ); ?></span>
				<?php if ( $category ) : ?>
					<a class="appgpt-majale-label" href="<?php echo esc_url( get_category_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
				<?php endif; ?>
				<span class="appgpt-majale-label appgpt-majale-again"><?php echo $magazine->icon( 'clock', 16 ), esc_html( $magazine->number( $minutes ) ); ?> دقیقه مطالعه</span>
				<button type="button" class="appgpt-send is-ready" aria-label="پخش دوباره‌ی جواب" data-again><?php echo $magazine->icon( 'send' ); ?></button>
			</div>
		</div>
		<div class="appgpt-majale-reply" data-reply>
			<?php echo $magazine->avatar( 26, 'appgpt-majale-large' ); ?>
			<div class="appgpt-majale-bubble">
				<span class="appgpt-majale-dots" aria-hidden="true"><i></i><i></i><i></i></span>
				<p data-stream><?php echo $locked ? 'این مطلب با رمز باز می‌شود.' : wp_kses_post( $article->lead ); ?></p>
				<?php if ( has_post_thumbnail( $post ) ) : ?>
					<figure>
						<?php
						echo get_the_post_thumbnail(
							$post,
							'large',
							array(
								'loading'       => 'eager',
								'fetchpriority' => 'high',
								'sizes'         => '(max-width: 760px) 86vw, 820px',
							)
						);
						?>
					</figure>
				<?php endif; ?>
				<div class="appgpt-majale-answer-tools">
					<span class="appgpt-majale-byline"><i aria-hidden="true"><?php echo esc_html( $magazine->initial( $author->display_name ) ); ?></i><span><b><?php echo esc_html( $author->display_name ); ?></b><time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo esc_html( $magazine->date( $post ) ); ?></time></span></span>
					<button type="button" aria-pressed="false" aria-label="پسندیدم" data-like="<?php echo esc_attr( (string) $post->ID ); ?>"><?php echo $magazine->icon( 'heart' ); ?></button>
					<button type="button" aria-label="کپی لینک" data-link="<?php echo esc_url( $link ); ?>"><?php echo $magazine->icon( 'link' ); ?></button>
					<button type="button" aria-label="پخش دوباره‌ی جواب" data-again><?php echo $magazine->icon( 'again' ); ?></button>
				</div>
			</div>
		</div>
	</div>
</section>
<div class="appgpt-wrap appgpt-majale-layout">
	<aside class="appgpt-majale-side">
		<?php if ( $sections ) : ?>
			<nav class="appgpt-majale-toc" aria-label="در این مطلب" data-toc data-minutes="<?php echo esc_attr( (string) $minutes ); ?>"><?php echo $magazine->part( 'toc', compact( 'sections', 'minutes' ) ); ?></nav>
		<?php endif; ?>
		<div class="appgpt-majale-share">
			<strong>اشتراک‌گذاری</strong>
			<div>
				<button type="button" class="appgpt-majale-round-button" aria-label="کپی لینک" data-link="<?php echo esc_url( $link ); ?>"><?php echo $magazine->icon( 'link' ); ?></button>
				<a class="appgpt-majale-round-button" href="<?php echo esc_url( 'https://t.me/share/url?url=' . rawurlencode( $link ) . '&text=' . rawurlencode( $plain ) ); ?>" target="_blank" rel="noopener nofollow" aria-label="تلگرام"><?php echo $magazine->icon( 'telegram' ); ?></a>
				<a class="appgpt-majale-round-button" href="<?php echo esc_url( 'https://x.com/intent/tweet?url=' . rawurlencode( $link ) . '&text=' . rawurlencode( $plain ) ); ?>" target="_blank" rel="noopener nofollow" aria-label="ایکس"><?php echo $magazine->icon( 'close-thin', 19 ); ?></a>
				<span aria-live="polite" data-copied></span>
			</div>
		</div>
		<div class="appgpt-majale-app-card appgpt-majale-small">
			<strong>همه‌ی مدل‌ها، در یک اپ فارسی</strong>
			<p>با GPT، Claude و DeepSeek فارسی چت کنید و همان‌جا متن بنویسید و ترجمه کنید.</p>
			<a class="appgpt-button appgpt-light" href="/chat">ورود به اپ ←</a>
		</div>
	</aside>
	<article class="appgpt-majale-article">
		<?php if ( $locked ) : ?>
			<?php echo get_the_password_form( $post ); ?>
		<?php else : ?>
			<?php if ( '' !== $article->digest ) : ?>
				<section class="appgpt-majale-digest" aria-label="خلاصه در ۳۰ ثانیه">
					<p class="appgpt-majale-user-bubble">خلاصه در ۳۰ ثانیه</p>
					<div class="appgpt-majale-app-answer"><?php echo $magazine->avatar( 20 ); ?><div><?php echo wp_kses_post( $article->digest ); ?></div></div>
				</section>
			<?php endif; ?>
			<?php if ( '' !== trim( $article->intro ) ) : ?>
				<section class="appgpt-majale-section"><?php echo $magazine->part( 'section', array( 'html' => $article->intro ) ); ?></section>
			<?php endif; ?>
			<?php foreach ( $sections as $section ) : ?>
				<section id="<?php echo esc_attr( $section['id'] ); ?>" class="appgpt-majale-section" data-section>
					<?php
					printf( '<%1$s class="appgpt-majale-user-bubble">%2$s</%1$s>', tag_escape( $section['tag'] ), wp_kses_post( $section['title'] ) );
					echo $magazine->part( 'section', $section );
					?>
				</section>
			<?php endforeach; ?>
		<?php endif; ?>
		<section class="appgpt-majale-next-questions" aria-label="ادامه در اپ جی‌پی‌تی">
			<a class="appgpt-majale-app-intro" href="/chat"><?php echo $magazine->avatar( 24, 'appgpt-majale-large' ); ?><span class="appgpt-majale-bubble">ما اپ جی‌پی‌تی هستیم؛ اپ و سایت چت فارسی با GPT، Claude و مدل‌های دیگر. <b>همین را آن‌جا امتحان کنید ←</b></span></a>
			<div class="appgpt-majale-next-list">
				<?php foreach ( $magazine->questions( $plain ) as $question => $href ) : ?>
					<a href="<?php echo esc_attr( $href ); ?>"><?php echo esc_html( $question ), $magazine->icon( 'send', 18 ); ?></a>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="appgpt-majale-writer">
			<i aria-hidden="true"><?php echo esc_html( $magazine->initial( $author->display_name ) ); ?></i>
			<p><span>نوشته‌ی</span><b><?php echo esc_html( $author->display_name ); ?></b></p>
			<a class="appgpt-button appgpt-outline appgpt-majale-small" href="<?php echo esc_url( get_author_posts_url( $author->ID ) ); ?>">مطالب نویسنده</a>
		</section>
		<?php echo $locked ? '' : $magazine->part( 'comments', compact( 'post' ) ); ?>
		<?php echo $magazine->part( 'dock', compact( 'sections', 'minutes' ) ); ?>
	</article>
</div>
<?php if ( $next ) : ?>
	<section class="appgpt-section appgpt-wrap appgpt-majale-related">
		<div class="appgpt-section-head">
			<h2>بیشتر بخوانید</h2>
			<a class="appgpt-button appgpt-outline" href="<?php echo esc_url( $magazine->blog() ); ?>">همه‌ی مطالب</a>
		</div>
		<div class="appgpt-majale-card-grid">
			<?php
			foreach ( $next as $index => $item ) {
				echo $magazine->part(
					'card',
					array(
						'post'  => $item,
						'index' => $index,
					)
				);
			}
			?>
		</div>
	</section>
	<?php
endif;
