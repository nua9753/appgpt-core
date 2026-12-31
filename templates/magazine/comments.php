<?php
defined( 'ABSPATH' ) || exit;
$post  = $data['post'];
$items = get_comments(
	array(
		'post_id' => $post->ID,
		'status'  => 'approve',
		'order'   => 'ASC',
	)
);
if ( ! $items && ! comments_open( $post ) ) {
	return;
}
?>
<section class="appgpt-majale-comments" id="comments">
	<h2>دیدگاه‌ها (<?php echo esc_html( $magazine->number( count( $items ) ) ); ?>)</h2>
	<?php if ( $items ) : ?>
		<ol class="appgpt-majale-comment-list">
			<?php
			wp_list_comments(
				array(
					'style'    => 'ol',
					'callback' => static function ( WP_Comment $comment, array $args, int $depth ) use ( $magazine ): void {
						echo $magazine->part( 'comment', compact( 'comment', 'depth' ) );
					},
				),
				$items
			);
			?>
		</ol>
	<?php else : ?>
		<p class="appgpt-muted">هنوز کسی چیزی ننوشته؛ شما اولین نفر باشید.</p>
	<?php endif; ?>
	<?php
	comment_form(
		array(
			'class_form'           => 'appgpt-majale-comment-form',
			'title_reply'          => '',
			'title_reply_before'   => '<p class="comment-reply-title">',
			'title_reply_after'    => '</p>',
			'comment_notes_before' => '',
			'comment_field'        => '<label class="appgpt-visually-hidden" for="comment">دیدگاه شما</label><textarea id="comment" name="comment" placeholder="دیدگاه شما" required></textarea>',
			'fields'               => array(
				'author' => '<div class="appgpt-majale-comment-fields"><input name="author" aria-label="نام شما" placeholder="نام شما" autocomplete="name" required>',
				'email'  => '<input name="email" type="email" aria-label="ایمیل شما، نمایش داده نمی‌شود" placeholder="ایمیل، نمایش داده نمی‌شود" autocomplete="email" dir="auto" required></div>',
			),
			'submit_button'        => '<button name="%1$s" type="submit" id="%2$s" class="appgpt-button">ارسال</button>',
		),
		$post->ID
	);
	?>
</section>
