<?php
/** JSON-RPC dispatch for supported MCP transports.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Protocol;

use AppGPT\Core\Mcp\Tools\Registry;
use AppGPT\Core\Mcp\Tools\SiteTools;
use AppGPT\Core\Plugin;
use stdClass;
use WP_REST_Request;
use WP_REST_Response;

final class Server {
	public const LEGACY  = '2025-11-25';
	public const CURRENT = '2026-07-28';

	public function __construct( private Registry $tools, private SiteTools $site ) {}

	/** @param array<string, mixed> $identity Active credential. */
	public function handle( WP_REST_Request $request, array $identity ): WP_REST_Response {
		$message = json_decode( $request->get_body(), false, 64 );
		if ( JSON_ERROR_NONE !== json_last_error() ) {
			return new WP_REST_Response( $this->error( null, -32700, 'JSON نامعتبر است.' ), 400 );
		}
		$version = (string) $request->get_header( 'mcp-protocol-version' );
		if ( '' === $version ) {
			$version = self::LEGACY;
		}
		if ( ! in_array( $version, array( self::LEGACY, self::CURRENT ), true ) ) {
			$id = $message instanceof stdClass ? $this->id( $message ) : null;
			return new WP_REST_Response( $this->version_error( $id ), 400 );
		}
		$batch = is_array( $message );
		if ( $batch && ( self::CURRENT === $version || ! $message || count( $message ) > 20 ) ) {
			return new WP_REST_Response( $this->error( null, -32600, 'دستهٔ درخواست معتبر نیست.' ), 400 );
		}
		$replies = array();
		$status  = 200;
		$headers = array();
		foreach ( $batch ? $message : array( $message ) as $item ) {
			$result = $this->dispatch( $item, $request, $version, $identity );
			if ( null === $result ) {
				continue;
			}
			$replies[] = $result['body'];
			if ( ! $batch ) {
				$status  = $result['status'];
				$headers = $result['headers'];
			}
		}
		if ( ! $replies ) {
			return new WP_REST_Response( null, 202 );
		}
		$encoded = (string) wp_json_encode( $batch ? $replies : $replies[0] );
		if ( strlen( $encoded ) > 200000 ) {
			$id = $message instanceof stdClass ? $this->id( $message ) : null;
			return new WP_REST_Response( $this->error( $id, -32603, 'خروجی بیش از حد بزرگ است. درخواست را صفحه‌بندی کنید.' ), 400 );
		}
		return new WP_REST_Response( $batch ? $replies : $replies[0], $status, $headers );
	}

	private function id( stdClass $message ): string|int|float|null {
		$id = $message->id ?? null;
		return is_string( $id ) || is_int( $id ) || is_float( $id ) ? $id : null;
	}

	/** @return array<string, mixed> */
	private function error( string|int|float|null $id, int $code, string $message, mixed $data = null ): array {
		$error = array(
			'code'    => $code,
			'message' => $message,
		);
		if ( null !== $data ) {
			$error['data'] = $data;
		}
		return array(
			'jsonrpc' => '2.0',
			'id'      => $id,
			'error'   => $error,
		);
	}

	/** @return array<string, mixed> */
	private function version_error( string|int|float|null $id ): array {
		return $this->error( $id, -32602, 'نسخهٔ پروتکل پشتیبانی نمی‌شود.', array( 'supported' => array( self::LEGACY, self::CURRENT ) ) );
	}

	/**
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|null
	 */
	private function dispatch( mixed $message, WP_REST_Request $request, string $version, array $identity ): ?array {
		$status  = 200;
		$headers = array();
		$id      = $message instanceof stdClass ? $this->id( $message ) : null;
		if ( ! $message instanceof stdClass || '2.0' !== ( $message->jsonrpc ?? null ) ||
			! is_string( $message->method ?? null ) || ( isset( $message->id ) && null === $id ) ) {
			return array(
				'body'    => $this->error( null, -32600, 'درخواست JSON-RPC معتبر نیست.' ),
				'status'  => 400,
				'headers' => $headers,
			);
		}

		$method = $message->method;
		$params = $message->params ?? new stdClass();
		$is_new = self::CURRENT === $version;
		if ( ! property_exists( $message, 'id' ) ) {
			return null;
		}
		if ( ! $params instanceof stdClass ) {
			return array(
				'body'    => $this->error( $id, -32602, 'پارامترها باید شیء JSON باشند.' ),
				'status'  => 400,
				'headers' => $headers,
			);
		}
		$name = $params->name ?? '';
		if ( $is_new && ( $request->get_header( 'mcp-method' ) !== $method ||
			( in_array( $method, array( 'tools/call', 'prompts/get' ), true ) && $request->get_header( 'mcp-name' ) !== $name ) ||
			( 'resources/read' === $method && $request->get_header( 'mcp-name' ) !== ( $params->uri ?? '' ) ) ) ) {
			return array(
				'body'    => $this->error( $id, -32602, 'هدرهای فراخوانی با درخواست منطبق نیستند.' ),
				'status'  => 400,
				'headers' => $headers,
			);
		}
		$reply = array(
			'jsonrpc' => '2.0',
			'id'      => $id,
		);
		$info  = array(
			'serverInfo'   => array(
				'name'    => 'appgpt-wp',
				'version' => Plugin::VERSION,
			),
			'capabilities' => array(
				'tools'     => array( 'listChanged' => false ),
				'resources' => new stdClass(),
				'prompts'   => new stdClass(),
			),
			'instructions' => SiteTools::guidelines(),
		);
		$cache = $is_new ? array(
			'ttlMs'      => 300000,
			'cacheScope' => 'private',
		) : array();
		$read  = in_array( 'read', $identity['scopes'], true );
		switch ( $method ) {
			case 'initialize':
				if ( $is_new ) {
					break;
				}
				$requested_version = ( (array) $params )['protocolVersion'] ?? '';
				if ( ! in_array( $requested_version, array( self::LEGACY, self::CURRENT ), true ) ) {
					return array(
						'body'    => $this->version_error( $id ),
						'status'  => 200,
						'headers' => $headers,
					);
				}
				$reply['result'] = $info + array( 'protocolVersion' => self::LEGACY );
				break;
			case 'server/discover':
				if ( $is_new ) {
					$reply['result'] = array(
						'supportedVersions' => array( self::CURRENT, self::LEGACY ),
						'capabilities'      => $info['capabilities'],
						'instructions'      => $info['instructions'],
					) + $cache;
				}
				break;
			case 'ping':
				$reply['result'] = new stdClass();
				break;
			case 'tools/list':
				$reply['result'] = array( 'tools' => $this->tools->definitions( $identity ) ) + $cache;
				break;
			case 'tools/call':
				if ( ! is_string( $name ) || '' === $name || ( isset( $params->arguments ) && ! $params->arguments instanceof stdClass ) ) {
					$reply = $this->error( $id, -32602, 'نام و ورودی ابزار معتبر نیست.' );
					break;
				}
				$args            = json_decode( (string) wp_json_encode( $params->arguments ?? new stdClass() ), true );
				$call            = $this->tools->call( $name, $args, $identity );
				$reply['result'] = $call['result'];
				if ( $call['retry'] ) {
					$status                 = 429;
					$headers['Retry-After'] = (string) $call['retry'];
				} elseif ( '' !== $call['scope'] ) {
					$status                      = 403;
					$headers['WWW-Authenticate'] = 'Bearer error="insufficient_scope", scope="' . $call['scope'] . '"';
				}
				break;
			case 'resources/list':
				$reply['result'] = array( 'resources' => $read ? $this->site->resources() : array() ) + $cache;
				break;
			case 'resources/templates/list':
				$reply['result'] = array( 'resourceTemplates' => $read ? $this->site->templates() : array() ) + $cache;
				break;
			case 'resources/read':
				$resource = $read && is_string( $params->uri ?? null ) ? $this->site->resource( $params->uri ) : null;
				$reply    = null === $resource ? $this->error( $id, -32002, 'منبع در دسترس نیست.' ) : $reply + array( 'result' => array( 'contents' => array( $resource ) ) + $cache );
				break;
			case 'prompts/list':
				$reply['result'] = array( 'prompts' => $read ? $this->site->prompts() : array() ) + $cache;
				break;
			case 'prompts/get':
				$prompt = $read && is_string( $name ) ? $this->site->prompt( $name, (array) ( $params->arguments ?? array() ) ) : null;
				$reply  = null === $prompt ? $this->error( $id, -32602, 'پرامپت در دسترس نیست یا ورودی نامعتبر است.' ) : $reply + array( 'result' => $prompt );
				break;
		}
		if ( ! isset( $reply['result'] ) && ! isset( $reply['error'] ) ) {
			$reply = $this->error( $id, -32601, 'متد پشتیبانی نمی‌شود.' );
		}
		if ( $is_new && isset( $reply['result'] ) ) {
			$reply['result'] = (array) $reply['result'] + array(
				'resultType' => 'complete',
				'_meta'      => array( 'io.modelcontextprotocol/serverInfo' => $info['serverInfo'] ),
			);
		}
		return array(
			'body'    => $reply,
			'status'  => $status,
			'headers' => $headers,
		);
	}
}
