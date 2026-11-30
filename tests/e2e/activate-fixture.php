<?php
/**
 * Activates one page on an isolated WordPress installation via WP-CLI.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Seo\Provider;
use AppGPT\Core\Settings\Settings;

if ( ! defined( 'APPGPT_TEST_ENVIRONMENT' ) || ! APPGPT_TEST_ENVIRONMENT || 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Use a disposable local WordPress installation.' );
}

$appgpt_key      = $args[0] ?? '';
$appgpt_root     = dirname( __DIR__, 2 );
$appgpt_registry = wp_json_file_decode( $appgpt_root . '/src/Pages/registry.json', array( 'associative' => true ) );
if ( ! isset( $appgpt_registry[ $appgpt_key ] ) ) {
	WP_CLI::error( 'Unknown fixture page.' );
}
$appgpt_admins = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
wp_set_current_user( (int) $appgpt_admins[0] );

if ( ! get_option( 'permalink_structure' ) ) {
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' );
	flush_rewrite_rules( false );
}
$appgpt_seo = Provider::active();
if ( 'Yoast SEO' === $appgpt_seo->label() ) {
	$appgpt_options                       = (array) get_option( 'wpseo_titles', array() );
	$appgpt_options['breadcrumbs-enable'] = true;
	update_option( 'wpseo_titles', $appgpt_options );
} else {
	$appgpt_options                = (array) get_option( 'rank-math-options-general', array() );
	$appgpt_options['breadcrumbs'] = true;
	update_option( 'rank-math-options-general', $appgpt_options );
	update_option( 'rank_math_registration_skip', 1 );
}
$appgpt_brand = ( new Settings() )->get( 'brand' );
if ( ! empty( $args[1] ) ) {
	$appgpt_brand['logo_light'] = (string) wp_get_attachment_url( (int) $args[1] );
}
$appgpt_sync = $appgpt_seo->sync_brand( $appgpt_brand );
if ( is_wp_error( $appgpt_sync ) ) {
	WP_CLI::error( $appgpt_sync );
}
if ( 'home' === $appgpt_key && 'page' !== get_option( 'show_on_front' ) ) {
	$appgpt_home = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_title'   => 'Existing fixture homepage',
			'post_content' => 'Existing content',
			'post_status'  => 'publish',
		)
	);
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $appgpt_home );
}
if ( in_array( $appgpt_key, array( 'blog', 'news', 'terms', 'contact' ), true ) && ! get_page_by_path( $appgpt_key, OBJECT, array( 'page' ) ) ) {
	wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_name'    => $appgpt_key,
			'post_title'   => 'Existing fixture ' . $appgpt_key,
			'post_content' => 'Existing content',
			'post_status'  => 'publish',
		)
	);
}
$appgpt_pages = new Manager( $appgpt_root . '/templates/pages', Provider::active(), new Settings() );
if ( in_array( $appgpt_key, array( 'blog', 'news' ), true ) ) {
	$appgpt_post_category = 0;
	if ( 'news' === $appgpt_key ) {
		$appgpt_term = term_exists( 'appgpt-audit-news', 'category' );
		if ( ! $appgpt_term ) {
			$appgpt_term = wp_insert_term( 'خبر آزمایشی', 'category', array( 'slug' => 'appgpt-audit-news' ) );
		}
		$appgpt_post_category = is_array( $appgpt_term ) ? (int) $appgpt_term['term_id'] : 0;
		( new Settings() )->save( 'brand', array( 'news_category' => 'appgpt-audit-news' ) );
	}
	for ( $appgpt_i = 1; $appgpt_i <= ( 'blog' === $appgpt_key ? 10 : 3 ); ++$appgpt_i ) {
		$appgpt_slug = 'appgpt-audit-' . $appgpt_key . '-' . $appgpt_i;
		if ( get_page_by_path( $appgpt_slug, OBJECT, array( 'post' ) ) ) {
			continue;
		}
		$appgpt_post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'     => 'post',
					'post_status'   => 'publish',
					'post_name'     => $appgpt_slug,
					'post_title'    => 'نوشته‌ی آزمایشی ' . $appgpt_i,
					'post_content'  => '<!-- wp:paragraph --><p>این مطلب برای آزمون قالب منتشر شده است.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>چیدمان و مسیرهای صفحه در این نوشته بررسی می‌شود.</p><!-- /wp:paragraph --><!-- wp:heading --><h2 class="wp-block-heading">جزئیات نمونه</h2><!-- /wp:heading -->',
					'post_category' => $appgpt_post_category ? array( $appgpt_post_category ) : array(),
					'meta_input'    => array( 'appgpt_post_prompt' => 'یک متن کوتاه درباره‌ی یک موضوع آشنا بنویسید.' ),
				)
			)
		);
		if ( 'news' === $appgpt_key && $appgpt_post_id ) {
			wp_set_post_tags( $appgpt_post_id, 'خبر آزمایشی' );
		}
	}
}
$appgpt_next = $appgpt_pages->request( $appgpt_key, 'activate', '' );
if ( is_array( $appgpt_next ) ) {
	$appgpt_next = $appgpt_pages->request( $appgpt_key, 'activate', $appgpt_next['confirmation'] );
}
if ( is_wp_error( $appgpt_next ) ) {
	WP_CLI::error( $appgpt_next );
}
$appgpt_next = $appgpt_pages->request( $appgpt_key, 'publish', '' );
if ( is_wp_error( $appgpt_next ) ) {
	WP_CLI::error( $appgpt_next );
}
WP_CLI::success( $appgpt_registry[ $appgpt_key ]['path'] );
