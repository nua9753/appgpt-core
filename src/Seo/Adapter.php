<?php

namespace AppGPT\Core\Seo;

use AppGPT\Core\Pages\Manager;
use WP_Error;

interface Adapter {
	public function available(): bool;
	public function label(): string;
	public function register( Manager $pages ): void;

	public function metadata( array $page, string $permalink, string $image ): array;

	public function write( int $id, array $meta ): bool;

	public function read( int $id ): array;

	public function refresh( int $id ): void;
	public function breadcrumbs(): string;

	public function sync_brand( array $brand ): bool|WP_Error;
}
