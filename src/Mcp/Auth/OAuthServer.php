<?php
/** OAuth authorization-code server for the AppGPT MCP resource.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Auth;

use AppGPT\Core\Mcp\Module;
use AppGPT\Core\Mcp\Safety\RateLimiter;
use AppGPT\Core\Mcp\Safety\Store;
use WP_REST_Request;
use WP_REST_Response;

final class OAuthServer {
	/** @return array<string, mixed> */
	public static function resource_metadata(): array {
		return array(
			'resource'                 => Module::url(),
			'authorization_servers'    => array( self::issuer() ),
			'scopes_supported'         => Scopes::ALL,
			'bearer_methods_supported' => array( 'header' ),
		);
	}

	/** @return array<string, mixed> */
	public static function metadata(): array {
		$data = array(
			'issuer'                                => self::issuer(),
			'scopes_supported'                      => Scopes::ALL,
			'code_challenge_methods_supported'      => array( 'S256' ),
			'grant_types_supported'                 => array( 'authorization_code', 'refresh_token' ),
			'response_types_supported'              => array( 'code' ),
			'token_endpoint_auth_methods_supported' => array( 'none', 'client_secret_post' ),
			'client_id_metadata_document_supported' => true,
			'authorization_response_iss_parameter_supported' => true,
		);
		foreach ( array(
			'authorization' => 'authorize',
			'token'         => 'token',
			'registration'  => 'register',
			'revocation'    => 'revoke',
		) as $key => $route ) {
			$data[ $key . '_endpoint' ] = rest_url( 'appgpt/v1/oauth/' . $route );
		}
		return $data;
	}

	private static function issuer(): string {
		return untrailingslashit( home_url() );
	}

	public function routes(): void {
		$routes = array(
			'/resource-metadata' => array( 'GET', array( self::class, 'resource_metadata' ) ),
			'/server-metadata'   => array( 'GET', array( self::class, 'metadata' ) ),
			'/register'          => array( 'POST', array( $this, 'register' ) ),
			'/authorize'         => array( 'GET, POST', array( $this, 'authorize' ) ),
			'/token'             => array( 'POST', array( $this, 'token' ) ),
			'/revoke'            => array( 'POST', array( $this, 'revoke' ) ),
		);
		foreach ( $routes as $path => $route ) {
			register_rest_route(
				'appgpt/v1',
				'/oauth' . $path,
				array(
					'methods'             => $route[0],
					'callback'            => $route[1],
					'permission_callback' => '__return_true',
				)
			);
		}
	}

	public static function valid_redirect( string $uri ): bool {
		$parts = wp_parse_url( $uri );
		if ( ! $parts || isset( $parts['fragment'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || preg_match( '/[\x00-\x20\x7f\\\\]/', $uri ) ) {
			return false;
		}
		if ( preg_match( '~^http://(?:localhost|127\.0\.0\.1)(?::[0-9]{1,5})?/callback$~D', $uri ) ) {
			return true;
		}
		return 'https' === ( $parts['scheme'] ?? '' ) && ! empty( $parts['host'] ) &&
			in_array( $uri, array_merge( array( 'https://claude.ai/api/mcp/auth_callback' ), (array) get_option( 'appgpt_mcp_redirect_uris', array() ) ), true );
	}

	private function response( mixed $data, int $status = 200 ): WP_REST_Response {
		return new WP_REST_Response(
			$data,
			$status,
			array(
				'Cache-Control' => 'no-store',
				'Pragma'        => 'no-cache',
			)
		);
	}

	/** @param list<string> $registered Client redirect URIs. */
	private function redirect_matches( string $uri, array $registered ): bool {
		if ( ! self::valid_redirect( $uri ) ) {
			return false;
		}
		$without_loopback_port = static fn( string $url ): string => (string) preg_replace( '~^(http://(?:localhost|127\.0\.0\.1)):[0-9]+(?=/callback$)~D', '$1', $url );
		return in_array( $without_loopback_port( $uri ), array_map( $without_loopback_port, $registered ), true );
	}

	private function error( string $code, int $status = 400 ): WP_REST_Response {
		return $this->response( array( 'error' => $code ), $status );
	}

	private function throttle( string $action, int $limit ): ?WP_REST_Response {
		$retry = RateLimiter::consume( Guard::ip(), 'oauth_' . $action, $limit );
		if ( ! $retry ) {
			return null;
		}
		$result = $this->error( 'temporarily_unavailable', 429 );
		$result->header( 'Retry-After', (string) $retry );
		return $result;
	}

	/** @return array<string, mixed>|null */
	private function client( string $id ): ?array {
		$registered = Store::read( 'clients' )[ $id ] ?? null;
		if ( is_array( $registered ) ) {
			return $registered;
		}

		$url = wp_parse_url( $id );
		if ( strlen( $id ) > 512 || ! $url || 'https' !== ( $url['scheme'] ?? '' ) || empty( $url['host'] ) ||
			empty( $url['path'] ) || isset( $url['fragment'] ) || isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['port'] ) ||
			! wp_http_validate_url( $id ) ) {
			return null;
		}
		$key = 'appgpt_mcp_cimd_' . hash( 'sha256', $id );
		$hit = get_transient( $key );
		if ( false !== $hit ) {
			return is_array( $hit ) ? $hit : null;
		}
		$reply = wp_safe_remote_get(
			$id,
			array(
				'timeout'             => 2,
				'redirection'         => 0,
				'limit_response_size' => 16384,
			)
		);
		$doc   = 200 === wp_remote_retrieve_response_code( $reply ) ? json_decode( wp_remote_retrieve_body( $reply ), true ) : null;
		if ( ! is_array( $doc ) || ( $doc['client_id'] ?? null ) !== $id || 'none' !== ( $doc['token_endpoint_auth_method'] ?? 'none' ) ) {
			set_transient( $key, 'invalid', MINUTE_IN_SECONDS );
			return null;
		}
		$client = $this->client_metadata( $doc );
		set_transient( $key, $client ?? 'invalid', 5 * MINUTE_IN_SECONDS );
		return $client;
	}

	/**
	 * @param array<string, mixed> $data Dynamic registration or metadata document.
	 * @return array<string, mixed>|null
	 */
	private function client_metadata( array $data ): ?array {
		$uris = $data['redirect_uris'] ?? null;
		$name = $data['client_name'] ?? 'OAuth client';
		if ( ! is_array( $uris ) || ! $uris || count( $uris ) > 10 || ! is_string( $name ) || strlen( $name ) > 200 ) {
			return null;
		}
		foreach ( $uris as $uri ) {
			if ( ! is_string( $uri ) || ! self::valid_redirect( $uri ) ) {
				return null;
			}
		}
		return array(
			'label' => sanitize_text_field( $name ),
			'uris'  => array_values( $uris ),
		);
	}

	public function register( WP_REST_Request $request ): WP_REST_Response {
		$limited = $this->throttle( 'register', 10 );
		if ( $limited ) {
			return $limited;
		}
		$data   = (array) $request->get_json_params();
		$client = $this->client_metadata( $data );
		$method = $data['token_endpoint_auth_method'] ?? 'none';
		if ( ! $client || ! in_array( $method, array( 'none', 'client_secret_post' ), true ) ) {
			return $this->error( 'invalid_client_metadata' );
		}
		$id     = 'agp_client_' . Store::token();
		$secret = 'none' === $method ? '' : Store::token();
		if ( '' !== $secret ) {
			$client['secret'] = hash( 'sha256', $secret );
		}
		$stored = Store::change(
			'clients',
			static function ( array &$rows ) use ( $id, $client ): bool {
				if ( count( $rows ) >= 100 ) {
					return false;
				}
				$rows[ $id ] = $client;
				return true;
			}
		);
		if ( ! $stored ) {
			return $this->error( 'temporarily_unavailable', 503 );
		}
		$result = array(
			'client_id'                  => $id,
			'client_name'                => $client['label'],
			'redirect_uris'              => $client['uris'],
			'token_endpoint_auth_method' => $method,
			'grant_types'                => array( 'authorization_code', 'refresh_token' ),
			'response_types'             => array( 'code' ),
		);
		if ( '' !== $secret ) {
			$result['client_secret']            = $secret;
			$result['client_secret_expires_at'] = 0;
		}
		return $this->response( $result, 201 );
	}

	private function value( WP_REST_Request $request, string $key ): string {
		$params = 'POST' === $request->get_method() ? $request->get_body_params() : $request->get_query_params();
		return is_string( $params[ $key ] ?? null ) ? $params[ $key ] : '';
	}

	private function redirect( string $target ): WP_REST_Response {
		$response = $this->response( null, 302 );
		$response->header( 'Location', $target );
		return $response;
	}

	public function authorize( WP_REST_Request $request ): WP_REST_Response {
		$limited = $this->throttle( 'authorize', 30 );
		if ( $limited ) {
			return $limited;
		}
		$data = array();
		foreach ( array( 'client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'state', 'scope', 'resource' ) as $field ) {
			$data[ $field ] = $this->value( $request, $field );
		}
		$client = $this->client( $data['client_id'] );
		$uri    = $data['redirect_uri'];
		$scope  = '' === $data['scope'] ? Scopes::DEFAULTS : Scopes::parse( $data['scope'] );
		if ( ! $client || ! $this->redirect_matches( $uri, $client['uris'] ) ||
			'code' !== $data['response_type'] || 'S256' !== $data['code_challenge_method'] ||
			! preg_match( '/^[A-Za-z0-9_-]{43}$/D', $data['code_challenge'] ) ||
			strlen( $data['state'] ) > 1024 || array_diff( $scope, Scopes::ALL ) ||
			( '' !== $data['resource'] && Module::url() !== $data['resource'] ) ) {
			return $this->error( 'invalid_request' );
		}

		$user = wp_validate_auth_cookie( '', 'logged_in' );
		if ( ! $user ) {
			return $this->redirect( wp_login_url( $this->callback_url( rest_url( 'appgpt/v1/oauth/authorize' ), $data ) ) );
		}
		$previous = get_current_user_id();
		wp_set_current_user( $user );
		try {
			if ( ! in_array( 'administrator', wp_get_current_user()->roles, true ) || ! current_user_can( 'manage_options' ) ) {
				return $this->error( 'access_denied', 403 );
			}
			$nonce = 'appgpt_mcp_consent_' . hash( 'sha256', (string) wp_json_encode( $data ) );
			if ( 'GET' === $request->get_method() ) {
				return $this->consent( $data, $client['label'], $scope, $nonce );
			}
			if ( ! wp_verify_nonce( $this->value( $request, 'consent_nonce' ), $nonce ) ) {
				return $this->error( 'invalid_request', 403 );
			}
			$reply    = array(
				'state' => $data['state'],
				'iss'   => self::issuer(),
			);
			$selected = $request->get_body_params()['approved'] ?? array();
			$scopes   = array_values( array_intersect( $scope, is_array( $selected ) ? array_filter( $selected, 'is_string' ) : array() ) );
			if ( 'allow' !== $this->value( $request, 'decision' ) || ! $scopes ) {
				return $this->redirect( $this->callback_url( $uri, $reply + array( 'error' => 'access_denied' ) ) );
			}
			$code   = Store::token();
			$stored = Store::change(
				'codes',
				static function ( array &$rows ) use ( $code, $data, $scopes, $user ): bool {
					$rows = array_filter( $rows, static fn( array $code ): bool => $code['expires'] > time() );
					if ( count( $rows ) >= 100 ) {
						return false;
					}
					$rows[ hash( 'sha256', $code ) ] = $data + array(
						'scopes'  => $scopes,
						'user'    => $user,
						'expires' => time() + 300,
					);
					return true;
				}
			);
			return $stored ? $this->redirect( $this->callback_url( $uri, $reply + array( 'code' => $code ) ) ) : $this->error( 'temporarily_unavailable', 503 );
		} finally {
			wp_set_current_user( $previous );
		}
	}

	/** @param array<string, string> $params Callback parameters. */
	private function callback_url( string $uri, array $params ): string {
		return add_query_arg( array_map( 'rawurlencode', $params ), $uri );
	}

	/**
	 * @param array<string, string> $data Consent parameters.
	 * @param list<string> $scopes Requested scopes.
	 */
	private function consent( array $data, string $label, array $scopes, string $nonce ): WP_REST_Response {
		$host = (string) wp_parse_url( $data['redirect_uri'], PHP_URL_HOST );
		ob_start();
		?>
		<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>اتصال Claude به اپ جی‌پی‌تی</title>
		<main style="max-width:42rem;margin:4rem auto;font:18px system-ui">
			<h1>اجازهٔ اتصال به اپ جی‌پی‌تی</h1>
			<p>برنامهٔ درخواست‌کننده <bdi><?php echo esc_html( $label ); ?></bdi></p>
			<p>مقصد بازگشت <strong><bdi><?php echo esc_html( $host ); ?></bdi></strong></p>
			<form method="post" action="<?php echo esc_url( rest_url( 'appgpt/v1/oauth/authorize' ) ); ?>">
				<?php foreach ( $data as $key => $value ) : ?>
					<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
				<?php endforeach; ?>
				<input type="hidden" name="consent_nonce" value="<?php echo esc_attr( wp_create_nonce( $nonce ) ); ?>">
				<fieldset><legend>مجوزهای اتصال</legend>
					<?php foreach ( $scopes as $scope ) : ?>
						<?php $default = 'offline_access' === $scope || in_array( $scope, Scopes::DEFAULTS, true ); ?>
						<p><label><input type="checkbox" name="approved[]" value="<?php echo esc_attr( $scope ); ?>" <?php checked( $default ); ?>>
							<bdi><?php echo esc_html( $scope ); ?></bdi>
							<?php
							if ( ! $default ) :
								?>
								<strong style="color:#a00">دسترسی اضافی</strong><?php endif; ?>
						</label></p>
					<?php endforeach; ?>
				</fieldset>
				<p><button name="decision" value="allow">اجازه می‌دهم</button> <button name="decision" value="deny">رد می‌کنم</button></p>
			</form>
		</main></html>
		<?php
		$response = $this->response( (string) ob_get_clean() );
		$response->header( 'Content-Type', 'text/html; charset=UTF-8' );
		$response->header( 'X-Frame-Options', 'DENY' );
		$response->header( 'Referrer-Policy', 'no-referrer' );
		return $response;
	}

	/** @return array<string, mixed>|null */
	private function authenticated_client( WP_REST_Request $request, string $id ): ?array {
		$client = $this->client( $id );
		$secret = $this->value( $request, 'client_secret' );
		if ( ! $client || ( isset( $client['secret'] ) ? ! hash_equals( $client['secret'], hash( 'sha256', $secret ) ) : '' !== $secret ) ) {
			return null;
		}
		return $client;
	}

	public function token( WP_REST_Request $request ): WP_REST_Response {
		$limited = $this->throttle( 'token', 60 );
		if ( $limited ) {
			return $limited;
		}
		$id     = $this->value( $request, 'client_id' );
		$client = $this->authenticated_client( $request, $id );
		if ( ! $client ) {
			return $this->error( 'invalid_client', 401 );
		}
		$resource = $this->value( $request, 'resource' );
		if ( '' !== $resource && Module::url() !== $resource ) {
			return $this->error( 'invalid_target' );
		}
		$grant = $this->value( $request, 'grant_type' );
		if ( 'refresh_token' === $grant ) {
			$result = $this->refresh( $request, $id );
			return $result ? $this->response( $result ) : $this->error( 'invalid_grant' );
		}
		if ( 'authorization_code' !== $grant ) {
			return $this->error( 'unsupported_grant_type' );
		}

		$key      = hash( 'sha256', $this->value( $request, 'code' ) );
		$verifier = $this->value( $request, 'code_verifier' );
		$uri      = $this->value( $request, 'redirect_uri' );
		if ( ! $this->redirect_matches( $uri, $client['uris'] ) || ! preg_match( '/^[A-Za-z0-9._~-]{43,128}$/D', $verifier ) ) {
			return $this->error( 'invalid_grant' );
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PKCE S256 uses base64url.
		$challenge = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' );
		$code      = Store::change(
			'codes',
			static function ( array &$rows ) use ( $key, $id, $uri, $challenge ): ?array {
				$stored = $rows[ $key ] ?? null;
				if ( ! $stored || $stored['expires'] <= time() || $stored['client_id'] !== $id || $stored['redirect_uri'] !== $uri ||
					! hash_equals( $stored['code_challenge'], $challenge ) ) {
					return null;
				}
				unset( $rows[ $key ] );
				return $stored;
			}
		);
		if ( ! $code ) {
			return $this->error( 'invalid_grant' );
		}
		$result = Store::change(
			'grants',
			function ( array &$rows ) use ( $id, $client, $code ): ?array {
				$rows = array_filter( $rows, static fn( array $row ): bool => max( $row['expires'], $row['refresh_expires'] ) > time() );
				if ( count( $rows ) >= 50 ) {
					return null;
				}
				$key          = Store::token();
				$rows[ $key ] = array(
					'id'     => $key,
					'type'   => 'oauth',
					'client' => $id,
					'label'  => $client['label'],
					'user'   => $code['user'],
					'scopes' => $code['scopes'],
					'used'   => array(),
				);
				return $this->issue( $rows[ $key ] );
			}
		);
		return $result ? $this->response( $result ) : $this->error( 'temporarily_unavailable', 503 );
	}

	/**
	 * @param array<string, mixed> $row Authorized grant.
	 * @return array<string, mixed>
	 */
	private function issue( array &$row ): array {
		$access                 = 'agp_at_' . Store::token();
		$row['access']          = hash( 'sha256', $access );
		$row['expires']         = time() + HOUR_IN_SECONDS;
		$result                 = array(
			'access_token' => $access,
			'expires_in'   => HOUR_IN_SECONDS,
			'token_type'   => 'Bearer',
			'scope'        => implode( ' ', $row['scopes'] ),
		);
		$row['refresh_expires'] = 0;
		if ( in_array( 'offline_access', $row['scopes'], true ) ) {
			$result['refresh_token'] = 'agp_rt_' . Store::token();
			$row['refresh']          = hash( 'sha256', $result['refresh_token'] );
			$row['refresh_expires']  = time() + 30 * DAY_IN_SECONDS;
		}
		return $result;
	}

	/** @return array<string, mixed>|null */
	private function refresh( WP_REST_Request $request, string $id ): ?array {
		$hash  = hash( 'sha256', $this->value( $request, 'refresh_token' ) );
		$scope = Scopes::parse( $this->value( $request, 'scope' ) );
		return Store::change(
			'grants',
			function ( array &$rows ) use ( $id, $hash, $scope ): ?array {
				foreach ( $rows as $key => &$row ) {
					if ( $id !== $row['client'] ) {
						continue;
					}
					if ( isset( $row['used'][ $hash ] ) ) {
						unset( $rows[ $key ] );
						return null;
					}
					if ( ! isset( $row['refresh'] ) || ! hash_equals( $row['refresh'], $hash ) || $row['refresh_expires'] <= time() ) {
						continue;
					}
					if ( array_diff( $scope, $row['scopes'] ) ) {
						return null;
					}
					if ( count( $row['used'] ) >= 2048 ) {
						unset( $rows[ $key ] );
						return null;
					}
					$row['used'][ $hash ] = true;
					if ( $scope ) {
						$row['scopes'] = $scope;
					}
					return $this->issue( $row );
				}
				return null;
			}
		);
	}

	public function revoke( WP_REST_Request $request ): WP_REST_Response {
		$limited = $this->throttle( 'revoke', 60 );
		if ( $limited ) {
			return $limited;
		}
		$id = $this->value( $request, 'client_id' );
		if ( ! $this->authenticated_client( $request, $id ) ) {
			return $this->error( 'invalid_client', 401 );
		}
		$hash = hash( 'sha256', $this->value( $request, 'token' ) );
		Store::change(
			'grants',
			static function ( array &$rows ) use ( $id, $hash ): void {
				foreach ( $rows as $key => $row ) {
					if ( $id === $row['client'] && ( hash_equals( $row['access'], $hash ) || hash_equals( $row['refresh'] ?? '', $hash ) || isset( $row['used'][ $hash ] ) ) ) {
						unset( $rows[ $key ] );
					}
				}
			}
		);
		return $this->response( (object) array() );
	}
}
