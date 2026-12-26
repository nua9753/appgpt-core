<?php
// phpcs:disable -- Static-analysis symbols mirror the vendor API.

namespace Yoast\WP\SEO\Integrations\Watchers {
	class Indexable_Post_Watcher {
		public function build_indexable( int $id ): void {}
	}
}

namespace {
	define( 'WPSEO_VERSION', '0.0.0' );

	function YoastSEO(): object {
		return (object) array( 'classes' => new AppGPT_Yoast_Classes() ); }

	class AppGPT_Yoast_Classes {
		public function get( string $class ): object {
			return new $class(); }
	}

	function yoast_breadcrumb( string $before = '', string $after = '', bool $display = true ): string {
		return ''; }
}
