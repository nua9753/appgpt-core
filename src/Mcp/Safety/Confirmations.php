<?php
/** Expiring, single-use write confirmations.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Safety;

use WP_Error;

final class Confirmations {
	/**
	 * @param array<string, mixed> $identity Authenticated identity.
	 * @param array<string, mixed> $args Tool arguments.
	 * @param array<string, mixed> $preview Preview shown before approval.
	 * @return array<string, mixed>|true|WP_Error
	 */
	public function check( array $identity, string $tool, array $args, array $preview, string $state ): array|bool|WP_Error {
		if ( ! empty( $args['dry_run'] ) ) {
			return $preview + array( 'applied' => false );
		}
		$token = $args['confirm'] ?? '';
		unset( $args['confirm'], $args['dry_run'] );
		ksort( $args );
		$hash = hash( 'sha256', (string) wp_json_encode( array( $identity['user'], $identity['credential'], $tool, $args, $state ) ) );

		return Store::change(
			'confirmations',
			static function ( array &$rows ) use ( $identity, $tool, $token, $hash, $preview ): array|bool|WP_Error {
				$now  = time();
				$rows = array_filter( $rows, static fn( array $row ): bool => $row['expires'] > $now );
				if ( '' !== $token ) {
					$id  = hash( 'sha256', $token );
					$row = $rows[ $id ] ?? null;
					if ( ! $row || ! hash_equals( $row['hash'], $hash ) ) {
						return new WP_Error( 'invalid_confirmation', 'تأیید نامعتبر، منقضی یا قبلاً مصرف شده است.' );
					}
					unset( $rows[ $id ] );
					return true;
				}
				if ( count( $rows ) >= 500 ) {
					return new WP_Error( 'confirmation_limit', 'ظرفیت تأییدهای در انتظار تکمیل شده است.' );
				}
				$token                            = 'c_' . Store::token();
				$rows[ hash( 'sha256', $token ) ] = array(
					'hash'    => $hash,
					'user'    => $identity['user'],
					'owner'   => $identity['credential'],
					'tool'    => $tool,
					'expires' => $now + 600,
				);
				return $preview + array(
					'needs_confirmation' => true,
					'confirm'            => $token,
					'expires_in'         => 600,
				);
			}
		);
	}
}
