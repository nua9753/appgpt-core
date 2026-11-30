<?php
// phpcs:disable -- Static-analysis symbols mirror the vendor API.
/**
 * Yoast symbols used for static analysis.
 *
 * @package AppGPT\Core
 */

namespace Yoast\WP\SEO\Integrations\Watchers {
	class Indexable_Post_Watcher {
		public function build_indexable( int $id ): void {}
	}
}

namespace {
	define( 'WPSEO_VERSION', '0.0.0' );

	/** @return object{classes: AppGPT_Yoast_Classes} */
	function YoastSEO(): object {
		return (object) array( 'classes' => new AppGPT_Yoast_Classes() ); }

	class AppGPT_Yoast_Classes {
		/** @template T of object
		 * @param class-string<T> $class Name of Yoast's service.
		 * @return T
		 */
		public function get( string $class ): object {
			return new $class(); }
	}

	function yoast_breadcrumb( string $before = '', string $after = '', bool $display = true ): string {
		return ''; }
}
