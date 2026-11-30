<?php
/**
 * Contract for the active WordPress SEO provider.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Seo;

use AppGPT\Core\Pages\Manager;
use WP_Error;

interface Adapter {
	public function available(): bool;
	public function label(): string;
	public function register( Manager $pages ): void;

	/**
	 * @param array{title: string, description: string, keywords: list<string>, canonical?: string, robots?: list<string>} $page Approved page metadata.
	 * @return array<string, string|list<string>>
	 */
	public function metadata( array $page, string $permalink, string $image ): array;

	/** @param array<string, string|list<string>> $meta Provider metadata. */
	public function write( int $id, array $meta ): bool;

	/** @return array{title: string, description: string} */
	public function read( int $id ): array;

	public function refresh( int $id ): void;
	public function breadcrumbs(): string;

	/** @param array<string, bool|int|string> $brand Saved Brand settings. */
	public function sync_brand( array $brand ): bool|WP_Error;
}
