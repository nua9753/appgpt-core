<?php
/**
 * Seeds and verifies owner content in the disposable update test.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Plugin;
use AppGPT\Core\Settings\Settings;

if ( 'local' !== wp_get_environment_type() || ! defined( 'APPGPT_TEST_ENVIRONMENT' ) || ! APPGPT_TEST_ENVIRONMENT ) {
	WP_CLI::error( 'Use a disposable local WordPress installation.' );
}

$appgpt_content = '<!-- wp:paragraph --><p>Owner content retained across the plugin update.</p><!-- /wp:paragraph -->';
$appgpt_mode    = $args[0] ?? '';

if ( 'seed' === $appgpt_mode ) {
	// This fixture runs against the code installed from the previous release.
	$appgpt_seo     = class_exists( \AppGPT\Core\Seo\Provider::class ) ? \AppGPT\Core\Seo\Provider::active() : new \AppGPT\Core\RankMath\Integration();
	$appgpt_manager = new Manager( WP_PLUGIN_DIR . '/appgpt-core/templates/pages', $appgpt_seo, new Settings() );
	if ( true !== $appgpt_manager->request( 'pricing', 'activate', '' ) ) {
		WP_CLI::error( 'Could not activate the fixture draft.' );
	}
	$appgpt_page = get_page_by_path( 'pricing' );
	if ( ! $appgpt_page instanceof WP_Post || ! wp_update_post(
		array(
			'ID'           => $appgpt_page->ID,
			'post_content' => $appgpt_content,
		)
	) ) {
		WP_CLI::error( 'Could not save owner content.' );
	}
	update_option( 'appgpt_upgrade_fixture_id', $appgpt_page->ID );
} elseif ( 'verify' === $appgpt_mode ) {
	$appgpt_page = get_post( (int) get_option( 'appgpt_upgrade_fixture_id' ) );
	if ( ( $args[1] ?? '' ) !== Plugin::VERSION || ! $appgpt_page instanceof WP_Post || $appgpt_content !== $appgpt_page->post_content || 'draft' !== $appgpt_page->post_status || 'pricing' !== get_post_meta( $appgpt_page->ID, Manager::KEY, true ) ) {
		WP_CLI::error( 'The update or owner-content preservation failed.' );
	}
	WP_CLI::success( 'Installed the requested version with the original page ID, draft status, ownership and edits.' );
} else {
	WP_CLI::error( 'Expected seed or verify.' );
}
