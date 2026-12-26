<?php

defined( 'ABSPATH' ) || exit;

$appgpt_content = apply_filters( 'appgpt_core_magazine', '' );
ob_start();
get_header();
$appgpt_header = (string) ob_get_clean();
$appgpt_inside = 1 === preg_match( '/<main\b/i', $appgpt_header );
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
echo $appgpt_header, $appgpt_inside ? '' : '<main id="main">', $appgpt_content, $appgpt_inside ? '' : '</main>';
// phpcs:enable
get_footer();
