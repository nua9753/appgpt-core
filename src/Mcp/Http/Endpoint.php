<?php
/** WordPress REST transport for MCP.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Http;

use AppGPT\Core\Mcp\Auth\Guard;
use AppGPT\Core\Mcp\Protocol\Server;
use WP_HTTP_Response;
use WP_REST_Request;
use WP_REST_Response;

final class Endpoint {
	public function __construct( private Guard $guard, private Server $server ) {}

	public function routes(): void {
		register_rest_route(
			'appgpt/v1',
			'/mcp',
			array(
				'methods'             => 'POST, GET, DELETE',
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function handle( WP_REST_Request $request ): WP_REST_Response {
		$origin = (string) $request->get_header( 'origin' );
		$site   = wp_parse_url( home_url() );
		$local  = ( $site['scheme'] ?? 'https' ) . '://' . ( $site['host'] ?? '' ) . ( isset( $site['port'] ) ? ':' . $site['port'] : '' );
		$allow  = array_merge( array( $local ), (array) get_option( 'appgpt_mcp_origins', array() ) );
		if ( '' !== $origin && ! in_array( $origin, $allow, true ) ) {
			return new WP_REST_Response( array( 'error' => 'invalid_origin' ), 403 );
		}
		if ( 'POST' !== $request->get_method() ) {
			return new WP_REST_Response( null, 405, array( 'Allow' => 'POST' ) );
		}
		$probe = (string) $request->get_header( 'x-appgpt-mcp-probe' );
		if ( preg_match( '/^Bearer (appgpt_probe_[a-f0-9]{64})$/D', (string) $request->get_header( 'authorization' ), $matches ) &&
			hash_equals( hash( 'sha256', $matches[1] ), $probe ) ) {
			return new WP_REST_Response( array( 'error' => 'invalid_token' ), 401, array( 'X-AppGPT-MCP-Probe' => 'received' ) );
		}
		$identity = $this->guard->authenticate( $request );
		if ( ! $identity ) {
			return new WP_REST_Response(
				array( 'error' => 'invalid_token' ),
				401,
				array( 'WWW-Authenticate' => 'Bearer resource_metadata="' . rest_url( 'appgpt/v1/oauth/resource-metadata' ) . '", scope="read content seo media"' )
			);
		}
		if ( strlen( $request->get_body() ) > 16 * MB_IN_BYTES ) {
			return new WP_REST_Response( array( 'error' => 'request_too_large' ), 413 );
		}
		$previous = get_current_user_id();
		wp_set_current_user( $identity['user'] );
		try {
			return $this->server->handle( $request, $identity );
		} finally {
			wp_set_current_user( $previous );
		}
	}

	public function dispatch( mixed $result, \WP_REST_Server $server, WP_REST_Request $request ): mixed {
		if ( null === $result && '/appgpt/v1/mcp' === $request->get_route() && 'POST' === $request->get_method() ) {
			// WordPress normally parses JSON before invoking the route callback.
			return $this->handle( $request );
		}
		return $result;
	}

	public function serve( bool $served, WP_HTTP_Response $response, WP_REST_Request $request ): bool {
		$route = $request->get_route();
		if ( '/appgpt/v1/mcp' !== $route && ! str_starts_with( $route, '/appgpt/v1/oauth/' ) ) {
			return $served;
		}
		header_remove( 'Access-Control-Allow-Origin' );
		header_remove( 'Access-Control-Allow-Credentials' );
		header_remove( 'Access-Control-Allow-Methods' );
		header_remove( 'Access-Control-Allow-Headers' );
		header( 'Cache-Control: no-store' );
		header( 'X-Content-Type-Options: nosniff' );
		if ( ! $served && '/appgpt/v1/oauth/authorize' === $route && is_string( $response->get_data() ) ) {
			header( 'Content-Type: text/html; charset=UTF-8' );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- All dynamic fields are escaped in the consent template.
			echo $response->get_data();
			return true;
		}
		return $served || in_array( $response->get_status(), array( 202, 302, 405 ), true );
	}
}
