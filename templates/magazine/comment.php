<?php
defined( 'ABSPATH' ) || exit;
$comment = $data['comment'];
?>
<li id="comment-<?php echo esc_attr( (string) $comment->comment_ID ); ?>" class="appgpt-majale-comment">
	<b class="appgpt-majale-comment-name"><?php echo esc_html( get_comment_author( $comment ) ); ?></b>
	<div class="appgpt-majale-comment-text"><?php echo wp_kses_post( apply_filters( 'comment_text', $comment->comment_content, $comment ) ); ?></div>
	<?php
	echo get_comment_reply_link(
		array(
			'depth'     => $data['depth'],
			'max_depth' => (int) get_option( 'thread_comments_depth' ),
		),
		$comment
	);
