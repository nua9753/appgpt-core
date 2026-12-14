<?php
/** Per-credential fixed-window request limits.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Safety;

final class RateLimiter {
	public static function consume( string $credential, string $action, int $limit, int $interval = 60 ): int {
		$key = 'appgpt_mcp_' . hash( 'sha256', $credential . ':' . $action );
		return Store::lock(
			$key,
			static function () use ( $key, $limit, $interval ): int {
				$remaining = $interval - time() % $interval;
				$hits      = (int) get_transient( $key );
				if ( $hits >= $limit ) {
					return $remaining;
				}
				set_transient( $key, $hits + 1, $remaining );
				return 0;
			}
		);
	}
}
