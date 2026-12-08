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
	delete_option( 'appgpt_core_rules' );
	delete_option( 'external_updates-appgpt-core' );
	delete_option( 'external_updates-appgpt-site-pages' );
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
