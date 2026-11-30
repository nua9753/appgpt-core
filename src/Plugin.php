<?php
/**
 * Registers the plugin services.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core;

use AppGPT\Core\Admin\Screen;
use AppGPT\Core\Blocks\Library;
use AppGPT\Core\Blocks\View;
use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Pages\Layout;
use AppGPT\Core\Pages\Catalog;
use AppGPT\Core\Pages\Archive;
use AppGPT\Core\RankMath\Integration;
use AppGPT\Core\Settings\Settings;
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

final class Plugin {
	public const VERSION = '1.0.1';

	public function __construct( private string $file ) {}

	public function register(): void {
		$settings = new Settings();
		$seo      = new Integration();
		$pages    = new Manager( plugin_dir_path( $this->file ) . 'templates/pages', $seo, $settings );

		$seo->register( $pages );
		( new Screen( $this->file, $pages, $settings, $seo ) )->register();
		$view = new View( $this->file, $settings, $seo );
		( new Library( $this->file, $pages, $view ) )->register();
		( new Layout( $pages, $view ) )->register();
		( new Catalog( $view, $pages ) )->register();
		( new Archive( $pages, $view ) )->register();

		if ( ( is_admin() || wp_doing_cron() ) && class_exists( PucFactory::class ) ) {
			$checker = PucFactory::buildUpdateChecker( 'https://github.com/nua9753/appgpt-core/', $this->file, 'appgpt-core' );
			$checker->setBranch( 'main' );
			$api = $checker->getVcsApi();
			if ( method_exists( $api, 'enableReleaseAssets' ) ) {
				$api->enableReleaseAssets( '/^appgpt-core\.zip$/', $api::REQUIRE_RELEASE_ASSETS );
			}
		}
	}
}
