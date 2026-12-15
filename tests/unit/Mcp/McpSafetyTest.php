<?php
/** Guardrails that do not require a WordPress fixture.
 *
 * @package AppGPT\Core
 */

use PHPUnit\Framework\TestCase;

final class McpSafetyTest extends TestCase {
	public function test_module_has_no_arbitrary_code_or_permanent_content_delete(): void {
		$source = dirname( __DIR__, 3 ) . '/src/Mcp';
		$files  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $source, FilesystemIterator::SKIP_DOTS ) );
		$seen   = 0;
		foreach ( $files as $file ) {
			if ( 'php' !== $file->getExtension() ) {
				continue;
			}
			++$seen;
			$text = (string) file_get_contents( $file->getPathname() );
			self::assertDoesNotMatchRegularExpression( '/\b(?:eval|exec|shell_exec|system|passthru|popen|unlink)\s*\(/i', $text, $file->getFilename() );
			if ( 'FileLint.php' === $file->getFilename() ) {
				self::assertSame( 1, preg_match_all( '/\bproc_open\s*\(/', $text ) );
				self::assertStringContainsString( "array( \$binary, '-n', '-l', \$path )", $text );
			} else {
				self::assertDoesNotMatchRegularExpression( '/\bproc_open\s*\(/', $text, $file->getFilename() );
			}
			self::assertDoesNotMatchRegularExpression( '/\bwp_delete_(?:post|attachment)\s*\([^;]*,\s*true\s*\)/i', $text, $file->getFilename() );
		}
		self::assertGreaterThan( 0, $seen );
	}
}
