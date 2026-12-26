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
use AppGPT\Core\Blog\Summary;
use AppGPT\Core\Magazine\Magazine;
use AppGPT\Core\Pages\Announcement;
use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Pages\Landing;
use AppGPT\Core\Pages\Layout;
use AppGPT\Core\Pages\Catalog;
use AppGPT\Core\Pages\Archive;
use AppGPT\Core\Pages\Templates;
use AppGPT\Core\Pages\Wheel;
use AppGPT\Core\Seo\Provider;
use AppGPT\Core\Settings\Settings;
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

final class Plugin {
	public const VERSION = '1.15.0';

	public function __construct( private string $file ) {}

	public function register(): void {
		$settings = new Settings();
		$seo      = Provider::active();
		$pages    = new Manager( plugin_dir_path( $this->file ) . 'templates/pages', $seo, $settings );

		$templates = new Templates( $pages );
		$wheel     = new Wheel( $settings );
		$summary   = new Summary();

		$seo->register( $pages );
		( new Screen( $this->file, $pages, $settings, $seo, $templates, $wheel, $summary ) )->register();
		$wheel->register();
		( new Mcp\Module( $pages, $seo, $settings, plugin_dir_path( $this->file ) ) )->register();
		$view = new View( $this->file, $settings, $seo );
		( new Library( $this->file, $pages, $view, $templates ) )->register();
		$landing = new Landing( $this->file, $pages, $view );
		$landing->register();
		( new Magazine( $this->file, $view, $landing ) )->register();
		( new Layout( $pages, $view, $landing ) )->register();
		( new Announcement( $pages, $view ) )->register();
		( new Catalog( $view, $pages ) )->register();
		( new Archive( $pages, $view ) )->register();
		$summary->register();

		if ( ( is_admin() || wp_doing_cron() ) && class_exists( PucFactory::class ) ) {
			// The same build ships as appgpt-core and as appgpt-site-pages; each install follows its own release asset.
			$slug    = 'appgpt-site-pages' === basename( dirname( $this->file ) ) ? 'appgpt-site-pages' : 'appgpt-core';
			$checker = PucFactory::buildUpdateChecker( 'https://github.com/nua9753/appgpt-core/', $this->file, $slug );
			$checker->setBranch( 'main' );
			// Without a readable release, the checker would install the repository source, which has another main file and no updater.
			$checker->addFilter(
				'vcs_update_detection_strategies',
				static fn ( array $strategies ): array => array_intersect_key( $strategies, array( 'latest_release' => true ) )
			);
			$api = $checker->getVcsApi();
			if ( method_exists( $api, 'enableReleaseAssets' ) ) {
				$api->enableReleaseAssets( '/^' . $slug . '\.zip$/', $api::REQUIRE_RELEASE_ASSETS );
			}
		}
	}
}
