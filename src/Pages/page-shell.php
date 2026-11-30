<?php
/**
 * View for one managed AppGPT page.
 *
 * @package AppGPT\Core
 */

defined( 'ABSPATH' ) || exit;
$appgpt_post = get_queried_object();
if ( ! $appgpt_post instanceof WP_Post ) {
	return;
}
$appgpt_header  = do_blocks( '<!-- wp:appgpt/site-header /-->' );
$appgpt_content = post_password_required( $appgpt_post ) ? get_the_password_form( $appgpt_post ) : apply_filters( 'the_content', $appgpt_post->post_content );
$appgpt_content = apply_filters( 'appgpt_core_render_content', $appgpt_content, $appgpt_post );
$appgpt_footer  = do_blocks( '<!-- wp:appgpt/site-footer /-->' );
do_action( 'appgpt_core_page_assets' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php echo $appgpt_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered block HTML. ?>
<main id="main"><?php echo $appgpt_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress content rendering. ?></main>
<?php echo $appgpt_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered block HTML. ?>
<?php wp_footer(); ?>
</body>
</html>
