<?php
defined( 'ABSPATH' ) || exit;
$post     = get_queried_object();
$locked   = post_password_required( $post );
$article  = $magazine->article( $post );
$sections = $locked ? array() : $article->sections;
$category = $magazine->category( $post );
$author   = $magazine->author( $post );
$minutes  = $magazine->minutes( $post );
$title    = get_the_title( $post );
$next     = $magazine->related( $post, 3 );
$cover    = has_post_thumbnail( $post );
echo $magazine->part(
	'crumbs',
	array(
		'links' => array( 'مجله' => $magazine->blog() ) + ( $category ? array( $category->name => get_category_link( $category ) ) : array() ),
	)
);
?>
<section class="appgpt-band appgpt-majale-top<?php echo $cover ? ' has-cover' : ''; ?>" data-reply data-top>
	<div class="appgpt-majale-column">
		<h1><?php echo wp_kses_post( $title ); ?><i class="appgpt-majale-caret" aria-hidden="true"></i></h1>
		<p class="appgpt-majale-byline">
			<b><?php echo esc_html( $author->display_name ); ?></b>
			<time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo esc_html( $magazine->date( $post ) ); ?></time>
			<span><?php echo esc_html( $magazine->number( $minutes ) ); ?> دقیقه مطالعه</span>
			<?php if ( $category ) : ?>
				<a href="<?php echo esc_url( get_category_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
			<?php endif; ?>
		</p>
		<div class="appgpt-majale-lead">
			<?php echo $magazine->avatar( 22 ); ?>
			<div>
				<span class="appgpt-majale-dots" aria-hidden="true"><i></i><i></i><i></i></span>
				<p data-stream><?php echo $locked ? 'این مطلب با رمز باز می‌شود.' : wp_kses_post( $article->lead ); ?></p>
			</div>
		</div>
	</div>
</section>
<?php if ( $cover ) : ?>
	<figure class="appgpt-majale-cover" data-cover>
		<?php
		echo get_the_post_thumbnail(
			$post,
			'large',
			array(
				'loading'       => 'eager',
				'fetchpriority' => 'high',
				'sizes'         => '(max-width: 1048px) 92vw, 1000px',
			)
		);
		?>
	</figure>
<?php endif; ?>
<div class="appgpt-wrap appgpt-majale-layout">
	<aside class="appgpt-majale-side">
		<?php if ( $sections ) : ?>
			<nav class="appgpt-majale-toc" aria-label="در این مطلب" data-toc data-minutes="<?php echo esc_attr( (string) $minutes ); ?>"><?php echo $magazine->part( 'toc', compact( 'sections', 'minutes' ) ); ?></nav>
		<?php endif; ?>
		<?php echo $magazine->part( 'share', compact( 'post' ) ); ?>
	</aside>
	<article class="appgpt-majale-article">
		<?php if ( $locked ) : ?>
			<?php echo get_the_password_form( $post ); ?>
		<?php else : ?>
			<?php if ( '' !== $article->digest ) : ?>
				<section class="appgpt-majale-panel appgpt-majale-digest" aria-label="خلاصه در ۳۰ ثانیه">
					<strong>خلاصه در ۳۰ ثانیه</strong>
					<?php echo wp_kses_post( $article->digest ); ?>
				</section>
			<?php endif; ?>
			<?php if ( '' !== trim( $article->intro ) ) : ?>
				<section class="appgpt-majale-section"><?php echo $article->intro; ?></section>
			<?php endif; ?>
			<?php foreach ( $sections as $section ) : ?>
				<section id="<?php echo esc_attr( $section['id'] ); ?>" class="appgpt-majale-section" data-section>
					<?php printf( '<%1$s class="appgpt-majale-section-title">%2$s</%1$s>%3$s', tag_escape( $section['tag'] ), wp_kses_post( $section['title'] ), $section['html'] ); ?>
				</section>
			<?php endforeach; ?>
		<?php endif; ?>
		<?php echo $magazine->part( 'questions', array( 'title' => wp_strip_all_tags( $title ) ) ); ?>
		<section class="appgpt-majale-writer" aria-label="نویسنده">
			<i class="appgpt-majale-letter" aria-hidden="true"><?php echo esc_html( $magazine->initial( $author->display_name ) ); ?></i>
			<p><span>نوشته‌ی</span><b><?php echo esc_html( $author->display_name ); ?></b></p>
			<a class="appgpt-button appgpt-outline" href="<?php echo esc_url( get_author_posts_url( $author->ID ) ); ?>">مطالب نویسنده</a>
		</section>
		<?php echo $locked ? '' : $magazine->part( 'comments', compact( 'post' ) ); ?>
		<?php echo $magazine->part( 'dock', compact( 'sections', 'minutes' ) ); ?>
	</article>
</div>
<?php if ( $next ) : ?>
	<section class="appgpt-wrap appgpt-majale-related">
		<div>
			<h2>بیشتر بخوانید</h2>
			<a href="<?php echo esc_url( $magazine->blog() ); ?>">همه‌ی مطالب</a>
		</div>
		<ul>
			<?php
			foreach ( $next as $item ) {
				echo $magazine->part( 'row', array( 'post' => $item ) );
			}
			?>
		</ul>
	</section>
	<?php
endif;
