<?php
/** Authenticates MCP transport credentials.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Auth;

use AppGPT\Core\Mcp\Safety\Store;
use WP_REST_Request;

final class Guard {
	public static function revoke_all(): void {
		foreach ( array( 'codes', 'grants', ApiKeys::OPTION, 'confirmations' ) as $bucket ) {
			Store::change(
				$bucket,
				static function ( array &$rows ): void {
					$rows = array();
				}
			);
		}
	}

	/** @return array<string, mixed>|null */
	public function authenticate( WP_REST_Request $request ): ?array {
		$header = (string) $request->get_header( 'authorization' );
		if ( '' === $header ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Validated as a single Bearer token below.
			$header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
		}
		if ( '' === $header && function_exists( 'getallheaders' ) ) {
			$header = array_change_key_case( getallheaders() )['authorization'] ?? '';
		}
		$key = '' === $header ? (string) $request->get_header( 'x-api-key' ) : '';
		if ( preg_match( '/^Bearer ([A-Za-z0-9_]+)$/iD', $header, $match ) ) {
			$key = $match[1];
		}
		if ( ! preg_match( '/^(agp_live_|agp_at_)[a-f0-9]{64}$/D', $key ) || ( '' === $header && ! str_starts_with( $key, 'agp_live_' ) ) ) {
			return null;
		}
		$bucket = str_starts_with( $key, 'agp_live_' ) ? ApiKeys::OPTION : 'grants';
		$hash   = hash( 'sha256', $key );
		return Store::change(
			$bucket,
			static function ( array &$rows ) use ( $hash, $bucket ): ?array {
				foreach ( $rows as &$row ) {
					$stored = ApiKeys::OPTION === $bucket ? $row['id'] : $row['access'];
					if ( ! hash_equals( $stored, $hash ) || $row['expires'] <= time() || ! get_userdata( $row['user'] ) ) {
						continue;
					}
					$row['last'] = time();
					$row['ip']   = self::ip();
					return $row + array( 'credential' => $hash );
				}
				return null;
			}
		);
	}

	public static function ip(): string {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only an IP address is accepted.
		return (string) filter_var( $_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP );
	}
}
