<?php
/** Optional Cloudflare cache purge for a single configured zone.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Safety\SecretBox;

final class Cloudflare {
	public static function configure( string $zone, string $token, bool $clear ): bool {
		$current = (array) get_option( 'appgpt_mcp_cloudflare', array() );
		if ( $clear ) {
			delete_option( 'appgpt_mcp_cloudflare' );
			return true;
		}
		if ( '' === $zone && '' === $token && ! $current ) {
			return true;
		}
		if ( ! preg_match( '/^[a-f0-9]{32}$/D', $zone ) ) {
			return false;
		}
		if ( '' !== $token ) {
			if ( ! preg_match( '/^[A-Za-z0-9_-]{20,200}$/D', $token ) ) {
				return false;
			}
			$encrypted = SecretBox::seal( $token, 'cloudflare:' . $zone );
		} else {
			$encrypted = ( $current['zone'] ?? '' ) === $zone ? ( $current['token'] ?? false ) : false;
		}
		if ( ! $encrypted ) {
			return false;
		}
		$record = array(
			'zone'  => $zone,
			'token' => $encrypted,
		);
		return $record === $current || update_option( 'appgpt_mcp_cloudflare', $record, false );
	}

	public static function purge( string $url ): ?bool {
		$config = (array) get_option( 'appgpt_mcp_cloudflare', array() );
		if ( ! isset( $config['zone'], $config['token'] ) || ! preg_match( '/^[a-f0-9]{32}$/D', $config['zone'] ) ) {
			return null;
		}
		$token = SecretBox::open( $config['token'], 'cloudflare:' . $config['zone'] );
		if ( false === $token ) {
			return false;
		}
		$response = wp_safe_remote_post(
			'https://api.cloudflare.com/client/v4/zones/' . $config['zone'] . '/purge_cache',
			array(
				'timeout'             => 5,
				'redirection'         => 0,
				'limit_response_size' => 8192,
				'headers'             => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'                => wp_json_encode( '' === $url ? array( 'purge_everything' => true ) : array( 'files' => array( $url ) ) ),
			)
		);
		$body     = json_decode( wp_remote_retrieve_body( $response ), true );
		return 200 === wp_remote_retrieve_response_code( $response ) && true === ( $body['success'] ?? false );
	}
}
