<?php
/**
 * View for one managed AppGPT page.
 *
 * When the active theme is a classic theme with its own header.php and footer.php,
 * the page uses the theme's header and footer, so it matches the home page and the
 * rest of the site. Otherwise the plugin draws its own header and footer.
 *
 * @package AppGPT\Core
 */

defined( 'ABSPATH' ) || exit;
$appgpt_post = get_queried_object();
if ( ! $appgpt_post instanceof WP_Post ) {
	return;
}
$appgpt_content = post_password_required( $appgpt_post ) ? get_the_password_form( $appgpt_post ) : apply_filters( 'the_content', $appgpt_post->post_content );
$appgpt_content = apply_filters( 'appgpt_core_render_content', $appgpt_content, $appgpt_post );
do_action( 'appgpt_core_page_assets' );

$appgpt_theme_chrome = ! wp_is_block_theme() && '' !== locate_template( 'header.php' ) && '' !== locate_template( 'footer.php' );
if ( apply_filters( 'appgpt_core_use_theme_chrome', $appgpt_theme_chrome, $appgpt_post ) ) {
	ob_start();
	get_header();
	$appgpt_header = (string) ob_get_clean();
	ob_start();
	get_footer();
	$appgpt_footer = (string) ob_get_clean();
	// A theme header may already open <main> and its footer close it; only add our own when it does not.
	$appgpt_opens_main = 1 === preg_match( '/<main\b/i', $appgpt_header );
	echo $appgpt_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme header markup.
	if ( $appgpt_opens_main ) {
		echo $appgpt_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress content rendering.
	} else {
		echo '<main id="main">' . $appgpt_content . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress content rendering.
	}
	echo $appgpt_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme footer markup.
	return;
}

$appgpt_header = do_blocks( '<!-- wp:appgpt/site-header /-->' );
$appgpt_footer = do_blocks( '<!-- wp:appgpt/site-footer /-->' );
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
