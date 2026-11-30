<?php
/**
 * Plugin Name: AppGPT Core
 * Description: Manages the main AppGPT pages and their Rank Math settings.
 * Version: 1.0.1
 * Requires at least: 6.7
 * Requires PHP: 8.1
 * Requires Plugins: seo-by-rank-math
 * Update URI: https://github.com/nua9753/appgpt-core
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: appgpt-core
 *
 * @package AppGPT\Core
 */

defined( 'ABSPATH' ) || exit;

$appgpt_autoloader = __DIR__ . '/vendor/autoload.php';
if ( is_readable( $appgpt_autoloader ) ) {
	require_once $appgpt_autoloader;
} else {
	spl_autoload_register(
		static function ( string $class_name ): void {
			$prefix = 'AppGPT\\Core\\';
			if ( ! str_starts_with( $class_name, $prefix ) ) {
				return;
			}
			$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

// WordPress plugin activation has no content, settings, or rewrite side effects.
add_action(
	'plugins_loaded',
	static function (): void {
		( new AppGPT\Core\Plugin( __FILE__ ) )->register();
	}
);
