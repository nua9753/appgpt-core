<?php
/** File policy, staged lint, and automatic recovery.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Mcp\Safety\AuditLog;
use AppGPT\Core\Mcp\Module;
use AppGPT\Core\Mcp\Safety\Backups;
use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\FileLint;
use AppGPT\Core\Mcp\Safety\PathPolicy;
use AppGPT\Core\Mcp\Tools\FileTools;
use AppGPT\Core\Mcp\Tools\Registry;
use PHPUnit\Framework\TestCase;

final class McpFilesTest extends TestCase {
	public function test_file_policy_and_automatic_rollback(): void {
		$load = getenv( 'APPGPT_TEST_WP_LOAD' );
		if ( ! $load ) {
			self::markTestSkipped( 'Set APPGPT_TEST_WP_LOAD to an isolated WordPress site.' );
		}
		require_once $load;
		self::assertTrue( defined( 'APPGPT_TEST_ENVIRONMENT' ) && APPGPT_TEST_ENVIRONMENT && 'local' === wp_get_environment_type() );
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		$user   = (int) $admins[0];
		wp_set_current_user( $user );
		$paths = new PathPolicy();
		foreach ( array( '../wp-config.php', 'wp-config.php', 'wp-content/plugins/.env', 'wp-content/uploads/appgpt-mcp-backups' ) as $path ) {
			self::assertInstanceOf( WP_Error::class, $paths->resolve( $path, 'read' ) );
		}
		self::assertFalse( PathPolicy::enabled() );
		$file     = ABSPATH . 'robots.txt';
		$original = is_file( $file ) ? file_get_contents( $file ) : false;
		$fixture  = "User-agent: *\nDisallow: /fixture\n";
		file_put_contents( $file, $fixture );
		update_option( 'appgpt_mcp_code_admin', true, false );
		$audit = new AuditLog();
		$audit->register();
		$registry = new Registry( $audit );
		$backups  = new Backups();
		( new FileTools( new Confirmations(), $paths, $backups ) )->register( $registry );
		$identity  = array(
			'user'       => $user,
			'type'       => 'api_key',
			'credential' => wp_generate_uuid4(),
			'scopes'     => array( 'code_admin' ),
		);
		$request   = array(
			'path'            => 'robots.txt',
			'expected_sha256' => hash( 'sha256', $fixture ),
			'content'         => "User-agent: *\nDisallow: /changed\n",
			'reason'          => 'Verify rollback on failed health check',
		);
		$intercept = static fn (): array => array(
			'response' => array(
				'code'    => 503,
				'message' => 'Fixture',
			),
			'body'     => '',
		);
		add_filter( 'pre_http_request', $intercept );
		try {
			$preview = $registry->call( 'file_write', $request, $identity )['result']['structuredContent'];
			self::assertTrue( $preview->needs_confirmation ?? false, (string) wp_json_encode( $preview ) );
			$write = $registry->call( 'file_write', $request + array( 'confirm' => $preview->confirm ), $identity )['result']['structuredContent'];
			self::assertObjectNotHasProperty( 'error', $write, (string) wp_json_encode( $write ) );
			self::assertTrue( $write->rolled_back );
			self::assertSame( $fixture, file_get_contents( $file ) );
			self::assertSame( $fixture, $backups->load( $write->backup_id )['contents'] );
		} finally {
			remove_filter( 'pre_http_request', $intercept );
			delete_option( 'appgpt_mcp_code_admin' );
			if ( false === $original ) {
				wp_delete_file( $file );
			} else {
				file_put_contents( $file, $original );
			}
			wp_set_current_user( 0 );
		}
	}

	public function test_invalid_php_fails_lint(): void {
		if ( ! function_exists( 'proc_open' ) ) {
			self::markTestSkipped( 'PHP process support is unavailable.' );
		}
		$temp = tempnam( sys_get_temp_dir(), 'mcp-lint-' );
		self::assertNotFalse( $temp );
		try {
			file_put_contents( $temp, '<?php function { ' );
			self::assertSame( 'lint_failed', ( new FileLint() )->check( $temp, 'php', '<?php function { ' )->get_error_code() );
			file_put_contents( $temp, '<?php return; ' );
			self::assertNull( ( new FileLint() )->check( $temp, 'php', '<?php return; ' ) );
		} finally {
			unlink( $temp );
		}
	}

	/** @return array{0: Registry, 1: array<string, mixed>, 2: Backups} */
	private function boot(): array {
		$load = getenv( 'APPGPT_TEST_WP_LOAD' );
		if ( ! $load ) {
			self::markTestSkipped( 'Set APPGPT_TEST_WP_LOAD to an isolated WordPress site.' );
		}
		require_once $load;
		self::assertTrue( defined( 'APPGPT_TEST_ENVIRONMENT' ) && APPGPT_TEST_ENVIRONMENT && 'local' === wp_get_environment_type() );
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		wp_set_current_user( (int) $admins[0] );
		update_option( 'appgpt_mcp_code_admin', true, false );
		$audit = new AuditLog();
		$audit->register();
		$registry = new Registry( $audit );
		$backups  = new Backups();
		( new FileTools( new Confirmations(), new PathPolicy(), $backups ) )->register( $registry );
		$identity = array(
			'user'       => (int) $admins[0],
			'type'       => 'api_key',
			'credential' => wp_generate_uuid4(),
			'scopes'     => array( 'files_read', 'code_admin' ),
		);
		return array( $registry, $identity, $backups );
	}

	/** Answers the loopback health check: the site responds with $home, the MCP endpoint with the 405 it gives a GET. */
	private function loopback( int $home ): Closure {
		return static fn ( mixed $pre, array $args, string $url ): array => array(
			'response' => array(
				'code'    => str_starts_with( $url, Module::url() ) ? 405 : $home,
				'message' => 'Fixture',
			),
			'headers'  => array(),
			'cookies'  => array(),
			'body'     => '',
		);
	}

	/**
	 * @param array<string, mixed> $args Tool input.
	 * @param array<string, mixed> $identity Credential.
	 * @return object
	 */
	private function call( Registry $registry, string $tool, array $args, array $identity ): object {
		return $registry->call( $tool, $args, $identity )['result']['structuredContent'];
	}

	/**
	 * @param array<string, mixed> $args Tool input.
	 * @param array<string, mixed> $identity Credential.
	 * @return object
	 */
	private function confirmed( Registry $registry, string $tool, array $args, array $identity ): object {
		$preview = $this->call( $registry, $tool, $args, $identity );
		self::assertTrue( $preview->needs_confirmation ?? false, (string) wp_json_encode( $preview ) );
		return $this->call( $registry, $tool, $args + array( 'confirm' => $preview->confirm ), $identity );
	}

	public function test_redacted_theme_file_is_edited_without_touching_secrets(): void {
		$boot      = $this->boot();
		$registry  = $boot[0];
		$identity  = $boot[1];
		$directory = ABSPATH . 'wp-content/themes/appgpt-mag';
		$made      = ! is_dir( $directory ) && wp_mkdir_p( $directory );
		$file      = $directory . '/appgpt-redaction-fixture.php';
		$relative  = 'wp-content/themes/appgpt-mag/appgpt-redaction-fixture.php';
		$source    = "<?php\ndefine( 'AUTH_KEY', 'supersecretvalue1234567890' );\nwp_nonce_field( 'a', 'nonce' );\n\$greeting = 'hello';\n";
		file_put_contents( $file, $source );
		$intercept = $this->loopback( 200 );
		add_filter( 'pre_http_request', $intercept, 10, 3 );
		try {
			$read = $this->call( $registry, 'file_read', array( 'path' => $relative ), $identity );
			self::assertTrue( $read->redacted );
			self::assertSame( array( 2 ), $read->redacted_lines );
			self::assertStringContainsString( "wp_nonce_field( 'a', 'nonce' );", $read->content );
			self::assertStringNotContainsString( 'supersecretvalue', $read->content );
			self::assertStringContainsString( '***', $read->content );
			self::assertSame( hash( 'sha256', $source ), $read->sha256 );

			$base = array(
				'path'            => $relative,
				'expected_sha256' => $read->sha256,
				'reason'          => 'Verify masked files are never written back',
			);
			$full = $this->call( $registry, 'file_write', $base + array( 'content' => $read->content ), $identity );
			self::assertSame( 'redacted_file', $full->error['code'] );
			$masked = $this->call(
				$registry,
				'file_write',
				$base + array(
					'old_string' => "'AUTH_KEY', '***'",
					'new_string' => "'AUTH_KEY', 'x'",
				),
				$identity
			);
			self::assertSame( 'redacted_text', $masked->error['code'] );
			self::assertSame( $source, file_get_contents( $file ) );

			$write = $this->confirmed(
				$registry,
				'file_write',
				$base + array(
					'old_string' => "'hello'",
					'new_string' => "'goodbye'",
				),
				$identity
			);
			self::assertTrue( $write->applied, (string) wp_json_encode( $write ) );
			self::assertSame( str_replace( "'hello'", "'goodbye'", $source ), file_get_contents( $file ) );
			self::assertStringContainsString( "'AUTH_KEY', 'supersecretvalue1234567890'", (string) file_get_contents( $file ) );
		} finally {
			remove_filter( 'pre_http_request', $intercept, 10 );
			delete_option( 'appgpt_mcp_code_admin' );
			wp_delete_file( $file );
			if ( $made ) {
				rmdir( $directory );
			}
			wp_set_current_user( 0 );
		}
	}

	public function test_new_allowed_file_is_created_and_a_failed_one_is_moved_to_backups(): void {
		$boot      = $this->boot();
		$registry  = $boot[0];
		$identity  = $boot[1];
		$backups   = $boot[2];
		$directory = ABSPATH . 'wp-content/mu-plugins';
		$made      = ! is_dir( $directory );
		$relative  = 'wp-content/mu-plugins/appgpt-unit-new.php';
		$file      = ABSPATH . $relative;
		$moved     = '';
		$request   = array(
			'path'    => $relative,
			'content' => "<?php\n// AppGPT unit fixture\n",
			'reason'  => 'Verify new file creation',
		);
		try {
			$denied = $this->call( $registry, 'file_write', array( 'path' => 'wp-content/mu-plugins/other.php' ) + $request, $identity );
			self::assertSame( 'forbidden', $denied->error['code'] );

			$fail = $this->loopback( 503 );
			add_filter( 'pre_http_request', $fail, 10, 3 );
			$result = $this->confirmed( $registry, 'file_write', $request, $identity );
			remove_filter( 'pre_http_request', $fail, 10 );
			self::assertTrue( $result->rolled_back, (string) wp_json_encode( $result ) );
			self::assertFileDoesNotExist( $file );
			$listing = $backups->listing( 0 )['items'][0];
			self::assertSame( $result->backup_id, $listing['backup_id'] );
			self::assertSame( 'rolledback', $listing['kind'] );
			$moved = WP_CONTENT_DIR . '/uploads/appgpt-mcp-backups/' . gmdate( 'Y-m-d' ) . '/' . $result->backup_id . '.rolledback';
			self::assertSame( $request['content'], file_get_contents( $moved ) );

			$pass = $this->loopback( 200 );
			add_filter( 'pre_http_request', $pass, 10, 3 );
			$result = $this->confirmed( $registry, 'file_write', $request, $identity );
			remove_filter( 'pre_http_request', $pass, 10 );
			self::assertTrue( $result->applied && $result->created, (string) wp_json_encode( $result ) );
			self::assertSame( $request['content'], file_get_contents( $file ) );
		} finally {
			delete_option( 'appgpt_mcp_code_admin' );
			wp_delete_file( $file );
			if ( '' !== $moved ) {
				wp_delete_file( $moved );
			}
			if ( $made && is_dir( $directory ) ) {
				rmdir( $directory );
			}
			wp_set_current_user( 0 );
		}
	}
}
