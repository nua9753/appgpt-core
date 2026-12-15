<?php
/** MCP protocol and authorization integration.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Mcp\Auth\ApiKeys;
use AppGPT\Core\Mcp\Auth\Guard;
use AppGPT\Core\Mcp\Auth\OAuthServer;
use AppGPT\Core\Mcp\Module;
use AppGPT\Core\Mcp\Safety\AuditLog;
use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Seo\Provider;
use AppGPT\Core\Settings\Settings;
use PHPUnit\Framework\TestCase;

final class McpIntegrationTest extends TestCase {
	private int $admin;

	protected function setUp(): void {
		$load = getenv( 'APPGPT_TEST_WP_LOAD' );
		if ( ! $load ) {
			self::markTestSkipped( 'Set APPGPT_TEST_WP_LOAD to an isolated WordPress site.' );
		}
		require_once $load;
		self::assertTrue( defined( 'APPGPT_TEST_ENVIRONMENT' ) && APPGPT_TEST_ENVIRONMENT && 'local' === wp_get_environment_type() );
		$admins      = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		$this->admin = (int) $admins[0];
		wp_set_current_user( $this->admin );
	}

	protected function tearDown(): void {
		if ( ! isset( $this->admin ) ) {
			return;
		}
		foreach ( array( 'enabled', 'read_only', 'codes', 'keys', 'clients', 'grants', 'confirmations' ) as $option ) {
			delete_option( 'appgpt_mcp_' . $option );
		}
		wp_set_current_user( 0 );
	}

	/** @param array<string, mixed>|string $body RPC message. */
	private function call( array|string $body, string $key = '', string $version = '' ): WP_REST_Response {
		$request = new WP_REST_Request( 'POST', '/appgpt/v1/mcp' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( is_array( $body ) ? (string) wp_json_encode( $body ) : $body );
		if ( '' !== $key ) {
			$request->set_header( 'Authorization', 'Bearer ' . $key );
		}
		if ( '' !== $version ) {
			$request->set_header( 'MCP-Protocol-Version', $version );
			$request->set_header( 'Mcp-Method', is_array( $body ) ? $body['method'] : '' );
		}
		return rest_do_request( $request );
	}

	public function test_opt_in_and_draft_first_protocol(): void {
		$root     = dirname( __DIR__, 3 ) . '/';
		$settings = new Settings();
		$seo      = Provider::active();
		$module   = new Module( new Manager( $root . 'templates/pages', $seo, $settings ), $seo, $settings, $root );
		$module->register();
		$rpc = array(
			'jsonrpc' => '2.0',
			'id'      => 1,
		);
		self::assertSame( 404, $this->call( $rpc + array( 'method' => 'ping' ) )->get_status() );

		update_option( 'appgpt_mcp_enabled', true, false );
		$module->register();
		( new AuditLog() )->register();
		do_action( 'rest_api_init', rest_get_server() );

		$challenge = $this->call( $rpc + array( 'method' => 'tools/list' ) );
		self::assertSame( 401, $challenge->get_status() );
		self::assertStringContainsString( 'resource_metadata=', $challenge->get_headers()['WWW-Authenticate'] );
		$keys = new ApiKeys();
		$read = $keys->create( 'read-only test', $this->admin, array( 'read' ) );
		$key  = $keys->create( 'editorial test', $this->admin, array( 'read', 'content', 'publish', 'media', 'seo', 'site_admin' ) );

		$init = $this->call(
			$rpc + array(
				'method' => 'initialize',
				'params' => array( 'protocolVersion' => '2025-11-25' ),
			),
			$read
		);
		self::assertSame( '2025-11-25', $init->get_data()['result']['protocolVersion'] );
		$discovery = $this->call( $rpc + array( 'method' => 'server/discover' ), $read, '2026-07-28' );
		self::assertContains( '2026-07-28', $discovery->get_data()['result']['supportedVersions'] );
		self::assertSame( -32700, $this->call( '{', $read )->get_data()['error']['code'] );
		self::assertSame( -32601, $this->call( $rpc + array( 'method' => 'no-such-method' ), $read )->get_data()['error']['code'] );

		$list = $this->call( $rpc + array( 'method' => 'tools/list' ), $read )->get_data();
		self::assertContains( 'site_info', array_column( $list['result']['tools'], 'name' ) );
		self::assertNotContains( 'content_create', array_column( $list['result']['tools'], 'name' ) );
		$create = $rpc + array(
			'method' => 'tools/call',
			'params' => array(
				'name'      => 'content_create',
				'arguments' => array(
					'post_type' => 'page',
					'title'     => 'MCP draft fixture',
					'content'   => '<p>Draft content.</p>',
					'status'    => 'publish',
					'reason'    => 'Integration fixture',
				),
			),
		);
		self::assertSame( 403, $this->call( $create, $read )->get_status() );
		$created = $this->call( $create, $key )->get_data()['result']['structuredContent'];
		self::assertSame( 'draft', get_post_status( $created->id ) );
		update_option( 'appgpt_mcp_read_only', true, false );
		self::assertSame( 'read_only', $this->call( $create, $key )->get_data()['result']['structuredContent']->error['code'] );
		delete_option( 'appgpt_mcp_read_only' );

		wp_update_post(
			array(
				'ID'          => $created->id,
				'post_status' => 'publish',
			)
		);
		$edit    = $rpc + array(
			'method' => 'tools/call',
			'params' => array(
				'name'      => 'content_update',
				'arguments' => array(
					'id'     => $created->id,
					'title'  => 'Updated fixture',
					'reason' => 'Integration update',
				),
			),
		);
		$preview = $this->call( $edit, $key )->get_data()['result']['structuredContent'];
		self::assertTrue( $preview->needs_confirmation );
		self::assertSame( 'MCP draft fixture', get_post( $created->id )->post_title );
		$edit['params']['arguments']['confirm'] = $preview->confirm;
		$changed                                = $this->call( $edit, $key )->get_data()['result']['structuredContent'];
		self::assertTrue( $changed->applied );
		self::assertSame( $created->id, wp_is_post_revision( $changed->revision_id ) );
		self::assertSame( 'invalid_confirmation', $this->call( $edit, $key )->get_data()['result']['structuredContent']->error['code'] );
		$tool = function ( string $name, array $arguments ) use ( $rpc, $key ): WP_REST_Response {
			return $this->call(
				$rpc + array(
					'method' => 'tools/call',
					'params' => array(
						'name'      => $name,
						'arguments' => $arguments,
					),
				),
				$key
			);
		};
		foreach ( array( 'blog', 'news' ) as $managed ) {
			$denied = $tool(
				'managed_page_action',
				array(
					'key'    => $managed,
					'action' => 'activate',
					'reason' => 'Test managed exclusion',
				)
			);
			self::assertSame( 'forbidden_page', $denied->get_data()['result']['structuredContent']->error['code'] );
		}
		wp_update_post(
			array(
				'ID'          => $created->id,
				'post_status' => 'draft',
			)
		);
		$seo = $tool(
			'seo_update',
			array(
				'id'     => $created->id,
				'seo'    => array( 'title' => 'MCP test metadata' ),
				'reason' => 'Test SEO persistence',
			)
		);
		self::assertTrue( $seo->get_data()['result']['structuredContent']->applied );
		self::assertSame( 'MCP test metadata', Provider::active()->read( $created->id )['title'] );
		$fake = $tool(
			'media_upload',
			array(
				'filename'    => 'test.jpg',
				'data_base64' => 'bm90IGFuIGltYWdl',
				'alt'         => 'تصویر آزمایشی',
				'reason'      => 'Test MIME rejection',
			)
		);
		self::assertSame( 'invalid_mime', $fake->get_data()['result']['structuredContent']->error['code'] );

		$bucket = 'appgpt_mcp_' . hash( 'sha256', hash( 'sha256', $key ) . ':read' );
		set_transient( $bucket, 120, 60 );
		$limited = $tool( 'ping', array( 'unused' => true ) );
		self::assertSame( 429, $limited->get_status() );
		self::assertGreaterThan( 0, (int) $limited->get_headers()['Retry-After'] );
		delete_transient( $bucket );
		delete_transient( 'appgpt_mcp_' . hash( 'sha256', hash( 'sha256', $key ) . ':confirm' ) );
		$redirect = array(
			'source'      => '/mcp-integration-source',
			'destination' => '/mcp-integration-target',
			'reason'      => 'Integration redirect',
		);
		$preview  = $tool( 'redirect_add', $redirect )->get_data()['result']['structuredContent'];
		self::assertTrue( $preview->needs_confirmation );
		self::assertTrue( $tool( 'redirect_add', $redirect + array( 'confirm' => $preview->confirm ) )->get_data()['result']['structuredContent']->applied );
		$loop = $tool(
			'redirect_add',
			array(
				'source'      => $redirect['destination'],
				'destination' => $redirect['source'],
				'reason'      => 'Check redirect cycle',
			)
		);
		self::assertSame( 'redirect_loop', $loop->get_data()['result']['structuredContent']->error['code'] );
		delete_option( 'appgpt_redirects' );

		$replace = array(
			'old_string' => 'Draft content.',
			'new_string' => 'Replacement content.',
			'post_type'  => 'page',
			'reason'     => 'Replace fixture text',
		);
		$preview = $tool( 'search_replace_apply', $replace )->get_data()['result']['structuredContent'];
		self::assertTrue( $preview->needs_confirmation );
		$changed = $tool( 'search_replace_apply', $replace + array( 'confirm' => $preview->confirm ) )->get_data()['result']['structuredContent'];
		self::assertContains( $created->id, $changed->changed );
		self::assertStringContainsString( 'Replacement content.', get_post( $created->id )->post_content );

		wp_update_post(
			array(
				'ID'          => $created->id,
				'post_status' => 'publish',
			)
		);
		$origin = get_permalink( $created->id );
		$css    = 'wp-includes/css/dashicons.min.css';
		// phpcs:disable WordPress.WP.EnqueuedResources -- Markup returned by the mock HTTP server.
		$html = '<link rel="stylesheet" id="dashicons-css" href="' . esc_url( site_url( $css ) ) . '?ver=1">'
			. '<script id="remote-js" src="https://example.invalid/app.js"></script>';
		// phpcs:enable WordPress.WP.EnqueuedResources
		$fixture = static function ( $preempt, $request, $url ) use ( $origin, $html ) {
			return $origin === $url ? array(
				'body'     => $html,
				'response' => array( 'code' => 200 ),
			) : $preempt;
		};
		add_filter( 'pre_http_request', $fixture, 10, 3 );
		try {
			$report = $tool( 'perf_audit', array( 'url' => $origin ) )->get_data()['result']['structuredContent'];
			self::assertSame( strlen( $html ), $report->page['html_bytes'] );
			$assets = array_column( $report->page['assets'], 'bytes', 'handle' );
			ksort( $assets );
			self::assertSame(
				array(
					'dashicons' => wp_filesize( ABSPATH . $css ),
					'remote'    => null,
				),
				$assets
			);
		} finally {
			remove_filter( 'pre_http_request', $fixture, 10 );
		}
		Guard::revoke_all();
		self::assertSame( 401, $this->call( $rpc + array( 'method' => 'ping' ), $key )->get_status() );
		wp_delete_post( $created->id, true );
	}

	public function test_oauth_redirect_policy_and_refresh_replay(): void {
		$oauth   = new OAuthServer();
		$call    = static function ( string $name, array $params ) use ( $oauth ): WP_REST_Response {
			$request = new WP_REST_Request( 'POST', '/appgpt/v1/oauth/' . $name );
			$request->set_body_params( $params );
			return $oauth->$name( $request );
		};
		$uri     = 'http://127.0.0.1:12345/callback';
		$request = new WP_REST_Request( 'POST' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( '{"redirect_uris":["https://other.invalid/callback"]}' );
		self::assertSame( 400, $oauth->register( $request )->get_status() );
		$request = new WP_REST_Request( 'POST' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body(
			(string) wp_json_encode(
				array(
					'redirect_uris' => array( $uri ),
					'client_name'   => 'Fixture',
				)
			)
		);
		$client   = $oauth->register( $request )->get_data()['client_id'];
		$verifier = str_repeat( 'v', 43 );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PKCE S256 uses base64url.
		$challenge = rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' );

		$auth = new WP_REST_Request( 'GET' );
		$auth->set_query_params(
			array(
				'client_id'     => $client,
				'redirect_uri'  => $uri,
				'response_type' => 'code',
			)
		);
		self::assertSame( 400, $oauth->authorize( $auth )->get_status() );

		$code = bin2hex( random_bytes( 32 ) );
		update_option(
			'appgpt_mcp_codes',
			array(
				hash( 'sha256', $code ) => array(
					'client_id'      => $client,
					'redirect_uri'   => $uri,
					'code_challenge' => $challenge,
					'expires'        => time() + 300,
					'scopes'         => array( 'read', 'offline_access' ),
					'user'           => $this->admin,
				),
			),
			false
		);
		$token = $call(
			'token',
			array(
				'grant_type'    => 'authorization_code',
				'client_id'     => $client,
				'redirect_uri'  => $uri,
				'code'          => $code,
				'code_verifier' => $verifier,
			)
		);
		self::assertSame( 200, $token->get_status() );
		$refresh = array(
			'grant_type'    => 'refresh_token',
			'client_id'     => $client,
			'refresh_token' => $token->get_data()['refresh_token'],
		);
		$rotated = $call( 'token', $refresh );
		self::assertSame( 200, $rotated->get_status() );
		self::assertSame( 'invalid_grant', $call( 'token', $refresh )->get_data()['error'] );
		$refresh['refresh_token'] = $rotated->get_data()['refresh_token'];
		self::assertSame( 'invalid_grant', $call( 'token', $refresh )->get_data()['error'] );
	}
}
