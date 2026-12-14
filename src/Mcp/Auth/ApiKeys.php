<?php
/** Scoped API keys.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Auth;

use AppGPT\Core\Mcp\Safety\Store;

final class ApiKeys {
	public const OPTION = 'keys';

	/** @param list<string> $scopes Granted scopes. */
	public function create( string $label, int $user, array $scopes, int $days = 90 ): string {
		if ( ! get_userdata( $user ) || ! $scopes || array_diff( $scopes, Scopes::ALL ) || $days < 1 || $days > 365 ) {
			throw new \InvalidArgumentException( 'Invalid API key settings' );
		}
		$key = 'agp_live_' . Store::token();
		Store::change(
			self::OPTION,
			static function ( array &$rows ) use ( $key, $label, $user, $scopes, $days ): void {
				$rows = array_filter( $rows, static fn( array $row ): bool => $row['expires'] > time() );
				if ( count( $rows ) >= 50 ) {
					throw new \OverflowException( 'API key limit reached' );
				}
				$id          = hash( 'sha256', $key );
				$rows[ $id ] = array(
					'id'      => $id,
					'label'   => sanitize_text_field( $label ),
					'user'    => $user,
					'scopes'  => $scopes,
					'expires' => time() + $days * DAY_IN_SECONDS,
					'type'    => 'api_key',
				);
			}
		);
		return $key;
	}
}
