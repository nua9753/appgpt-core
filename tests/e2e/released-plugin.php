<?php
/**
 * Verifies a published plugin archive on disposable WordPress.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Plugin;

if ( 'local' !== wp_get_environment_type() || ! defined( 'APPGPT_TEST_ENVIRONMENT' ) || ! APPGPT_TEST_ENVIRONMENT ) {
	WP_CLI::error( 'Use a disposable local WordPress installation.' );
}

$appgpt_mode = $args[0] ?? '';
$expected    = $args[1] ?? '';
if ( 'snapshot' === $appgpt_mode ) {
	$post_ids = get_posts(
		array(
			'post_type'        => array_values( get_post_types() ),
			'post_status'      => array_values( get_post_stati() ),
			'numberposts'      => -1,
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'fields'           => 'ids',
			'suppress_filters' => true,
		)
	);
	$snapshot = array();
	foreach ( $post_ids as $fixture_id ) {
		$snapshot['posts'][ $fixture_id ] = array( get_post( $fixture_id, ARRAY_A ), get_post_meta( $fixture_id ) );
	}
	foreach ( array( 'show_on_front', 'page_on_front', 'page_for_posts', 'permalink_structure', 'rewrite_rules', 'rank-math-options-titles', 'appgpt_core_pricing', 'appgpt_core_brand', 'appgpt_core_policy' ) as $option ) {
		$snapshot['options'][ $option ] = get_option( $option );
	}
	WP_CLI::line( hash( 'sha256', (string) wp_json_encode( $snapshot ) ) );
	return;
}

if ( 'current' !== $appgpt_mode || Plugin::VERSION !== $expected || ! defined( 'RANK_MATH_VERSION' ) ) {
	WP_CLI::error( 'Expected the released AppGPT Core version with Rank Math active.' );
}

// Use the checker the installed plugin registered in the WordPress admin context.
global $wp_filter;
$callbacks = $wp_filter['site_transient_update_plugins']->callbacks ?? array();
foreach ( $callbacks as $priority ) {
	foreach ( $priority as $callback ) {
		$handler = $callback['function'];
		if ( ! is_array( $handler ) || 'injectUpdate' !== $handler[1] || ! is_object( $handler[0] ) || 'appgpt-core' !== ( $handler[0]->slug ?? '' ) ) {
			continue;
		}
		$checker        = $handler[0];
		$available      = $checker->checkForUpdates();
		$state          = $checker->getUpdateState();
		$remote         = $state->getUpdate();
		$remote_version = $remote->version ?? '';
		if ( null !== $available || $state->getCheckedVersion() !== $expected || $expected !== $remote_version || ! str_contains( $remote->download_url ?? '', '/releases/download/v' . $expected . '/appgpt-core.zip' ) ) {
			WP_CLI::error( 'The public update checker did not confirm the release asset at the installed version.' );
		}
		WP_CLI::success( 'The update checker found v' . $expected . ' current on WordPress ' . get_bloginfo( 'version' ) . ' with Rank Math ' . RANK_MATH_VERSION . '.' );
		return;
	}
}

WP_CLI::error( 'AppGPT Core did not register its update checker.' );
