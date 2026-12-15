<?php
/** Resolves paths inside the WordPress installation and rejects links.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Safety;

use WP_Error;

final class PathPolicy {
	public const WRITE_ROOTS = array( 'wp-content/themes/appgpt-mag', 'wp-content/mu-plugins', 'robots.txt' );

	public static function enabled(): bool {
		return (bool) get_option( 'appgpt_mcp_code_admin', false );
	}

	public function resolve( string $relative, string $mode ): string|WP_Error {
		if ( '' === $relative || strlen( $relative ) > 400 || str_starts_with( $relative, '/' ) ||
			preg_match( '~[\\\\:\x00-\x1f\x7f%]|(?:^|/)\.{1,2}(?:/|$)|//~', $relative ) ) {
			return $this->denied();
		}
		$relative = rtrim( $relative, '/' );
		$lower    = strtolower( $relative );
		if ( '.htaccess' !== $lower && preg_match( '~(?:^|/)(?:\.[^/]+|wp-config\.php|id_rsa[^/]*|composer\.auth\.json|auth\.json|[^/]*\.(?:sql(?:\.gz)?|zip|key|pem|pfx|p12|log)|appgpt-mcp-backups)(?:/|$)~i', $lower ) ) {
			return $this->denied();
		}

		$allowed = false;
		if ( 'write' === $mode || 'create' === $mode ) {
			$allowed = self::enabled() && $this->writable( $lower );
		} elseif ( in_array( $lower, array( '.htaccess', 'robots.txt' ), true ) ) {
			$allowed = 'read' === $mode;
		} else {
			$roots = array( 'wp-content/themes', 'wp-content/plugins', 'wp-content/mu-plugins' );
			if ( 'list' === $mode ) {
				$roots[] = 'wp-content/uploads';
			}
			foreach ( $roots as $root ) {
				if ( $root === $lower || str_starts_with( $lower, $root . '/' ) ) {
					$allowed = true;
					break;
				}
			}
		}
		if ( ! $allowed ) {
			return $this->denied();
		}

		$root = realpath( ABSPATH );
		if ( ! $root ) {
			return $this->denied();
		}
		$path = $root;
		foreach ( explode( '/', $relative ) as $segment ) {
			$path .= DIRECTORY_SEPARATOR . $segment;
			if ( is_link( $path ) ) {
				return $this->denied();
			}
		}
		if ( 'create' === $mode ) {
			return $this->creatable( $root, $path, $lower );
		}
		$resolved = realpath( $path );
		if ( false === $resolved || ! str_starts_with( wp_normalize_path( $resolved ), trailingslashit( wp_normalize_path( $root ) ) ) ) {
			return $this->denied();
		}
		return $resolved;
	}

	/** A new file: it must not exist, and its folder must already exist inside the site (mu-plugins may be created). */
	private function creatable( string $root, string $path, string $lower ): string|WP_Error {
		if ( file_exists( $path ) ) {
			return $this->denied();
		}
		$parent = realpath( dirname( $path ) );
		if ( false === $parent && 'wp-content/mu-plugins' === dirname( $lower ) ) {
			$content = realpath( dirname( $path, 2 ) );
			$parent  = false === $content ? false : $content . DIRECTORY_SEPARATOR . 'mu-plugins';
		}
		if ( false === $parent || ! str_starts_with( wp_normalize_path( $parent ), trailingslashit( wp_normalize_path( $root ) ) ) ) {
			return $this->denied();
		}
		return $parent . DIRECTORY_SEPARATOR . basename( $path );
	}

	private function writable( string $path ): bool {
		if ( preg_match( '~(?:^|/)(?:vendor|appgpt-core|appgpt-site-pages)(?:/|$)~', $path ) ) {
			return false;
		}
		$stylesheet = sanitize_file_name( get_stylesheet() );
		$parent     = get_template();
		$theme_root = 'wp-content/themes/' . strtolower( $stylesheet ) . '/';
		$eligible   = str_starts_with( $path, 'wp-content/themes/appgpt-mag/' ) ||
			( 'appgpt-mag' === $parent && '' !== $stylesheet && str_starts_with( $path, $theme_root ) );
		$eligible   = $eligible && (bool) preg_match( '/\.(?:php|json|css|js|html|txt)$/D', $path );
		$eligible   = $eligible || 'robots.txt' === $path || (bool) preg_match( '~^wp-content/mu-plugins/appgpt-[a-z0-9-]+\.php$~D', $path );
		if ( ! $eligible ) {
			return false;
		}
		$roots = (array) get_option( 'appgpt_mcp_write_roots', array_merge( self::WRITE_ROOTS, array( rtrim( $theme_root, '/' ) ) ) );
		foreach ( $roots as $root ) {
			if ( is_string( $root ) && rtrim( $root, '/' ) === $root && ( $path === $root || str_starts_with( $path, $root . '/' ) ) ) {
				return true;
			}
		}
		return false;
	}

	private function denied(): WP_Error {
		return new WP_Error( 'forbidden_path', 'این مسیر در محدودهٔ مجاز قرار ندارد.' );
	}
}
