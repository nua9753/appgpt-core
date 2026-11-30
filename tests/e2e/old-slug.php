<?php
/**
 * Renames a published post and verifies the previous slug is retained by WordPress.
 *
 * @package AppGPT\Core
 */

if ( ! defined( 'APPGPT_TEST_ENVIRONMENT' ) || ! APPGPT_TEST_ENVIRONMENT || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use a disposable local WordPress installation.' );
}

$appgpt_old = 'retired-article-fixture';
$appgpt_new = 'published-article-fixture';
$appgpt_id  = wp_insert_post(
	array(
		'post_type'   => 'post',
		'post_status' => 'publish',
		'post_name'   => $appgpt_old,
		'post_title'  => 'Old slug fixture',
	)
);
wp_update_post(
	array(
		'ID'        => $appgpt_id,
		'post_name' => $appgpt_new,
	)
);
if ( ! in_array( $appgpt_old, get_post_meta( $appgpt_id, '_wp_old_slug', false ), true ) ) {
	WP_CLI::error( 'WordPress did not retain the previous post slug.' );
}
