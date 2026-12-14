<?php
/** Encrypts MCP data stored at rest using an installation-specific key.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Safety;

final class SecretBox {
	public static function seal( string $value, string $context ): string|false {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return false;
		}
		$iv        = random_bytes( 12 );
		$tag       = '';
		$key       = hash_hmac( 'sha256', 'appgpt_mcp_encryption', wp_salt( 'auth' ), true );
		$encrypted = openssl_encrypt( $value, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $context );
		if ( false === $encrypted ) {
			return false;
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- ASCII storage for an authenticated ciphertext.
		return base64_encode( $iv . $tag . $encrypted );
	}

	public static function open( string $value, string $context ): string|false {
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return false;
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decode authenticated ciphertext before verification.
		$data = base64_decode( $value, true );
		if ( false === $data || strlen( $data ) < 28 ) {
			return false;
		}
		$key = hash_hmac( 'sha256', 'appgpt_mcp_encryption', wp_salt( 'auth' ), true );
		return openssl_decrypt( substr( $data, 28 ), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr( $data, 0, 12 ), substr( $data, 12, 16 ), $context );
	}
}
