<?php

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
use AppGPT\Core\Pages\Moved;
use AppGPT\Core\Pages\Pictures;
use AppGPT\Core\Pages\Archive;
use AppGPT\Core\Pages\Templates;
use AppGPT\Core\Pages\Wheel;
use AppGPT\Core\Seo\Provider;
use AppGPT\Core\Settings\Settings;
use AppGPT\Core\Site\Menu;
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

final class Plugin {
	public const VERSION = '1.19.0';

	public function __construct( private string $file ) {}

	public function register(): void {
		$settings = new Settings();
		$seo      = Provider::active();
		$pages    = new Manager( plugin_dir_path( $this->file ) . 'templates/pages', $seo, $settings );

		$templates = new Templates( $pages );
		$wheel     = new Wheel( $settings );
		$summary   = new Summary();
		$view      = new View( $this->file, $settings, $seo );
		$pictures  = new Pictures( $this->file, $pages, $view );
		$menu      = new Menu( $view, $pictures );

		$seo->register( $pages );
		( new Screen( $this->file, $pages, $settings, $seo, $templates, $wheel, $summary, $pictures, $menu ) )->register();
		$wheel->register();
		( new Mcp\Module( $pages, $seo, $settings, plugin_dir_path( $this->file ) ) )->register();
		( new Library( $this->file, $pages, $view, $templates ) )->register();
		$landing = new Landing( $this->file, $pages, $view, $pictures );
		$landing->register();
		( new Magazine( $this->file, $view, $landing ) )->register();
		( new Layout( $pages, $view, $landing ) )->register();
		$menu->register();
		( new Moved( $pages ) )->register();
		( new Announcement( $pages, $view ) )->register();
		( new Catalog( $view, $pages ) )->register();
		( new Archive( $pages, $view ) )->register();
		$summary->register();

		if ( ( is_admin() || wp_doing_cron() ) && class_exists( PucFactory::class ) ) {
			$slug    = 'appgpt-site-pages' === basename( dirname( $this->file ) ) ? 'appgpt-site-pages' : 'appgpt-core';
			$checker = PucFactory::buildUpdateChecker( 'https://github.com/nua9753/appgpt-core/', $this->file, $slug );
			$checker->setBranch( 'main' );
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
