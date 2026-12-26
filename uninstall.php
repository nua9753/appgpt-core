<?php
/**
 * Removes AppGPT settings on uninstall.
 *
 * @package AppGPT\Core
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$appgpt_delete_options = static function (): void {
	delete_option( 'appgpt_core_pricing' );
	delete_option( 'appgpt_core_brand' );
	delete_option( 'appgpt_core_policy' );
	delete_option( 'appgpt_core_trend' );
	delete_option( 'appgpt_core_announce' );
	delete_option( 'appgpt_core_wheel' );
	delete_option( 'appgpt_core_wheel_counts' );
	delete_option( 'appgpt_core_summary' );
	wp_unschedule_hook( 'appgpt_core_summary' );
	delete_option( 'appgpt_core_templates' );
	delete_option( 'appgpt_core_rules' );
	delete_option( 'external_updates-appgpt-core' );
	delete_option( 'external_updates-appgpt-site-pages' );
	foreach ( array( 'enabled', 'read_only', 'guidelines', 'keys', 'grants', 'clients', 'codes', 'confirmations', 'redirect_uris', 'origins', 'upload_mb', 'remote_upload', 'media_hosts' ) as $appgpt_mcp_option ) {
		delete_option( 'appgpt_mcp_' . $appgpt_mcp_option );
	}
	delete_option( 'appgpt_redirects' );
	delete_option( 'appgpt_mcp_cloudflare' );
	delete_option( 'appgpt_mcp_auto_purge' );
	delete_option( 'appgpt_mcp_redirect_activity' );
	delete_option( 'appgpt_mcp_trailing_slash' );
	delete_option( 'appgpt_mcp_code_admin' );
	delete_option( 'appgpt_mcp_allow_without_lint' );
	delete_option( 'appgpt_mcp_write_roots' );
	delete_option( 'appgpt_mcp_file_backups' );
	wp_clear_scheduled_hook( 'appgpt_mcp_cleanup' );
	do {
		$appgpt_logs    = get_posts(
			array(
				'post_type'      => 'appgpt_mcp_log',
				'post_status'    => array( 'private', 'trash' ),
				'fields'         => 'ids',
				'posts_per_page' => 100,
			)
		);
		$appgpt_removed = 0;
		foreach ( $appgpt_logs as $appgpt_log_id ) {
			$appgpt_removed += wp_delete_post( (int) $appgpt_log_id ) ? 1 : 0;
		}
	} while ( $appgpt_removed );
	delete_option( 'rewrite_rules' );
};

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $appgpt_site_id ) {
		switch_to_blog( (int) $appgpt_site_id );
		$appgpt_delete_options();
		restore_current_blog();
	}
} else {
	$appgpt_delete_options();
}
