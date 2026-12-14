<?php
/** OAuth metadata discovery rewrites.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Http;

final class WellKnown {
	public function rewrite(): void {
		$path = trim( (string) wp_parse_url( rest_url( 'appgpt/v1/mcp' ), PHP_URL_PATH ), '/' );
		add_rewrite_rule( '^\.well-known/oauth-protected-resource(?:/' . preg_quote( $path, '~' ) . ')?/?$', 'index.php?rest_route=/appgpt/v1/oauth/resource-metadata', 'top' );
		add_rewrite_rule( '^\.well-known/oauth-authorization-server/?$', 'index.php?rest_route=/appgpt/v1/oauth/server-metadata', 'top' );
	}
}
