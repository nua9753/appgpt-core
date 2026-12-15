<?php
/** Local syntax validation of staged source files.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Safety;

use WP_Error;

final class FileLint {
	public function check( string $path, string $extension, string $content ): ?WP_Error {
		if ( 'json' === $extension ) {
			try {
				json_decode( $content, true, 64, JSON_THROW_ON_ERROR );
			} catch ( \JsonException ) {
				return new WP_Error( 'lint_failed', 'ساختار JSON معتبر نیست.' );
			}
		}
		if ( 'php' !== $extension ) {
			return null;
		}
		$name   = '\\' === DIRECTORY_SEPARATOR ? 'php.exe' : 'php';
		$binary = dirname( PHP_BINARY ) . DIRECTORY_SEPARATOR . $name;
		if ( ! is_file( $binary ) ) {
			$binary = PHP_BINDIR . DIRECTORY_SEPARATOR . $name;
		}
		if ( ! function_exists( 'proc_open' ) || ! is_file( $binary ) || ! is_executable( $binary ) ) {
			return new WP_Error( 'lint_unavailable', 'PHP CLI برای بررسی نحوی در دسترس نیست.' );
		}
		$discard = '\\' === DIRECTORY_SEPARATOR ? 'NUL' : '/dev/null';
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_proc_open -- Fixed PHP CLI, lint-only arguments, and no shell.
		$process = proc_open(
			array( $binary, '-n', '-l', $path ),
			array(
				0 => array( 'file', $discard, 'r' ),
				1 => array( 'file', $discard, 'w' ),
				2 => array( 'file', $discard, 'w' ),
			),
			$pipes,
			null,
			null,
			array( 'bypass_shell' => true )
		);
		if ( ! is_resource( $process ) ) {
			return new WP_Error( 'lint_unavailable', 'بررسی نحوی PHP اجرا نشد.' );
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_proc_close -- Wait for the lint-only subprocess.
		return 0 === proc_close( $process ) ? null : new WP_Error( 'lint_failed', 'فایل در بررسی نحوی PHP رد شد.' );
	}
}
