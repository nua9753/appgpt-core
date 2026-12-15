<?php
/** Tool catalog and request policies.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Safety\AuditLog;
use AppGPT\Core\Mcp\Safety\PathPolicy;
use AppGPT\Core\Mcp\Safety\RateLimiter;
use WP_Error;

final class Registry {
	/** @var array<string, array<string, mixed>> */
	private array $tools = array();

	public function __construct( private AuditLog $audit ) {}

	/**
	 * @param array<string, array<string, mixed>> $fields Input properties.
	 * @param list<string>                        $required Required properties.
	 */
	public function add( string $name, string $title, string $scope, callable $handler, array $fields = array(), array $required = array(), bool $write = false, bool $confirm = false ): void {
		if ( $write ) {
			$fields    += array(
				'reason'  => array(
					'type'      => 'string',
					'minLength' => 5,
					'maxLength' => 300,
				),
				'dry_run' => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'confirm' => self::field( 'string' ),
			);
			$required[] = 'reason';
		}
		$this->tools[ $name ] = array(
			'definition' => array(
				'name'         => $name,
				'title'        => $title,
				'description'  => $title . ( $confirm ? ' پیش از ارسال confirm، تغییرات را به کاربر نشان دهید و تأیید بگیرید.' : '' ),
				'inputSchema'  => array(
					'type'                 => 'object',
					'properties'           => (object) $fields,
					'required'             => $required,
					'additionalProperties' => false,
				),
				'outputSchema' => array( 'type' => 'object' ),
				'annotations'  => array(
					'readOnlyHint'    => ! $write,
					'destructiveHint' => $confirm,
					'idempotentHint'  => ! $write,
					'openWorldHint'   => false,
				),
			),
			'scope'      => $scope,
			'handler'    => $handler,
			'write'      => $write,
			'confirm'    => $confirm,
		);
	}

	/** @return array<string, mixed> */
	public static function field( string $type ): array {
		return array( 'type' => $type );
	}

	/**
	 * @param array<string, mixed> $identity Active credential.
	 * @return list<array<string, mixed>>
	 */
	public function definitions( array $identity ): array {
		$tools = $this->tools;
		ksort( $tools );
		$list = array();
		foreach ( $tools as $name => $tool ) {
			if ( 'code_admin' === $tool['scope'] && ! PathPolicy::enabled() ) {
				continue;
			}
			$allowed = in_array( $tool['scope'], $identity['scopes'], true ) || ( 'managed_page_action' === $name && in_array( 'publish', $identity['scopes'], true ) );
			if ( $allowed && ( ! $tool['write'] || ! get_option( 'appgpt_mcp_read_only' ) ) ) {
				$list[] = $tool['definition'];
			}
		}
		return $list;
	}

	/**
	 * @param array<string, mixed> $args Tool input.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>
	 */
	public function call( string $name, array $args, array $identity ): array {
		$start = microtime( true );
		$tool  = $this->tools[ $name ] ?? null;
		$retry = 0;
		$scope = (string) ( $tool['scope'] ?? '' );

		if ( 'managed_page_action' === $name && 'activate' !== ( $args['action'] ?? '' ) ) {
			$scope = 'publish';
		}
		if ( ! $tool ) {
			$result = new WP_Error( 'unknown_tool', 'ابزار پیدا نشد.' );
		} elseif ( ! in_array( $scope, $identity['scopes'], true ) ) {
			$result = new WP_Error( 'insufficient_scope', 'مجوز لازم برای ابزار وجود ندارد.', $scope );
		} elseif ( $tool['write'] && get_option( 'appgpt_mcp_read_only' ) ) {
			$result = new WP_Error( 'read_only', 'اتصال در حالت فقط خواندنی است.' );
		} else {
			$group = $tool['write'] ? ( $tool['confirm'] ? 'confirm' : 'write' ) : 'read';
			$retry = RateLimiter::consume(
				$identity['credential'],
				$group,
				array(
					'read'    => 120,
					'write'   => 30,
					'confirm' => 10,
				)[ $group ]
			);
			if ( ! $retry && in_array( $name, array( 'media_upload', 'media_upload_from_url' ), true ) ) {
				$retry = RateLimiter::consume( $identity['credential'], 'upload', 20, HOUR_IN_SECONDS );
			}
			if ( $retry ) {
				$result = new WP_Error( 'rate_limit', 'سقف درخواست‌ها پر شده است.' );
			} else {
				$schema               = $tool['definition']['inputSchema'];
				$schema['properties'] = (array) $schema['properties'];
				$valid                = rest_validate_value_from_schema( $args, $schema, 'arguments' );
				$result               = is_wp_error( $valid ) ? new WP_Error( 'invalid_input', 'ورودی با تعریف ابزار سازگار نیست.', $valid->get_error_message() ) : $tool['handler']( $args, $identity );
			}
		}

		$error = is_wp_error( $result );
		$data  = $error ? array(
			'error' => array(
				'code'       => (string) $result->get_error_code(),
				'message_fa' => $result->get_error_message(),
				'hint'       => is_string( $result->get_error_data() ) ? $result->get_error_data() : '',
			),
		) : $result;
		$this->audit->record( $identity, $name, $args, $data, $start );
		if ( isset( $data['needs_confirmation'] ) ) {
			$data['error'] = array(
				'code'       => 'needs_confirmation',
				'message_fa' => 'تأیید کاربر لازم است.',
				'hint'       => 'خلاصه را به کاربر نشان دهید و سپس همان ورودی را با confirm ارسال کنید.',
			);
			$error         = true;
		}
		$json = (string) wp_json_encode( (object) $data, JSON_INVALID_UTF8_SUBSTITUTE );
		if ( strlen( $json ) > 82000 ) {
			$data  = array(
				'truncated' => true,
				'error'     => array(
					'code'       => 'response_too_large',
					'message_fa' => 'خروجی بیش از حد بزرگ است.',
					'hint'       => 'از صفحه‌بندی یا فیلترهای محدودتر استفاده کنید.',
				),
			);
			$json  = (string) wp_json_encode( $data );
			$error = true;
		}
		return array(
			'result' => array(
				'content'           => array(
					array(
						'type' => 'text',
						'text' => $json,
					),
				),
				'structuredContent' => (object) $data,
				'isError'           => $error,
			),
			'retry'  => $retry,
			'scope'  => 'insufficient_scope' === ( $data['error']['code'] ?? '' ) ? $data['error']['hint'] : '',
		);
	}
}
