<?php
/**
 * Selects one SEO provider from the plugins loaded by WordPress.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Seo;

final class Provider {
	public static function active(): Adapter {
		$yoast = new YoastAdapter();
		return $yoast->available() ? $yoast : new RankMathAdapter();
	}
}
