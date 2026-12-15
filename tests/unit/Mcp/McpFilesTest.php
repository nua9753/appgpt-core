<?php
/** File policy, staged lint, and automatic recovery.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Mcp\Safety\AuditLog;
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
}
