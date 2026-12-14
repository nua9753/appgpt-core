<?php
/** Serialized updates to bounded, non-autoloaded MCP options.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Safety;

use RuntimeException;

final class Store {
	public static function lock( string $name, callable $operation ): mixed {
		global $wpdb;
		$key = 'appgpt_mcp_' . md5( $wpdb->options . ':' . $name );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Named locks synchronize requests across workers.
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 3)', $key ) ) ) {
			throw new RuntimeException( 'MCP lock unavailable' );
		}
		try {
			return $operation();
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $key ) );
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
	}

	/** @return array<string, mixed> */
	public static function read( string $name ): array {
		return (array) get_option( 'appgpt_mcp_' . $name, array() );
	}

	public static function change( string $name, callable $operation ): mixed {
		return self::lock(
			$name,
			static function () use ( $name, $operation ) {
				$option = 'appgpt_mcp_' . $name;
				wp_cache_delete( $option, 'options' );
				wp_cache_delete( 'notoptions', 'options' );
				$rows   = self::read( $name );
				$before = $rows;
				$result = $operation( $rows );
				if ( $before !== $rows && ! update_option( $option, $rows, false ) ) {
					throw new RuntimeException( 'MCP option update failed' );
				}
				return $result;
			}
		);
	}

	public static function token(): string {
		return bin2hex( random_bytes( 32 ) );
	}
}
