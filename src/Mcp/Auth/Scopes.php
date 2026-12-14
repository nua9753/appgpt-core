<?php
/** MCP authorization scopes.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Auth;

final class Scopes {
	public const DEFAULTS = array( 'read', 'content', 'seo', 'media' );
	public const ALL      = array( 'read', 'content', 'seo', 'media', 'publish', 'site_admin', 'files_read', 'code_admin', 'offline_access' );

	/** @return list<string> */
	public static function parse( string $scopes ): array {
		$parts = preg_split( '/\s+/', trim( $scopes ), -1, PREG_SPLIT_NO_EMPTY );
		return is_array( $parts ) ? array_values( array_unique( $parts ) ) : array();
	}
}
