<?php
/** Removes common credential forms before displaying files and logs.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Safety;

final class Redaction {
	private const KEY_BLOCK = '~-----BEGIN [^-]+PRIVATE KEY-----.*?-----END [^-]+PRIVATE KEY-----~s';
	private const TOKENS    = '~(?i)\b(?:agp_(?:live|at|rt)_[a-f0-9]{64}|gh[pousr]_[a-z0-9]+|sk-[a-z0-9_-]{16,}|AKIA[A-Z0-9]{16})\b~';

	/** Narrow masking for source files: only values that are certainly secret, so ordinary template code stays editable.
	 *
	 * @return array<string, string>
	 */
	private static function code_patterns(): array {
		return array(
			self::KEY_BLOCK => '[redacted private key]',
			'~(\bdefine\s*\(\s*([\x27"])[\w-]*(?:KEY|SECRET|TOKEN|PASSWORD|SALT)[\w-]*\2\s*,\s*)([\x27"])(?:\\\\.|(?!\3)[^\\\\\r\n])*\3~i' => '${1}${3}***${3}',
			'~([\w$-]*(?:KEY|SECRET|TOKEN|PASSWORD|PASSWD|SALT)[\w-]*[\x27"]?\s*(?:=>|=|:)\s*)([\x27"])[^\x27"\r\n]{16,}\2~i' => '${1}${2}***${2}',
			self::TOKENS    => '***',
		);
	}

	public static function code( string $value ): string {
		foreach ( self::code_patterns() as $pattern => $replacement ) {
			$value = preg_replace( $pattern, $replacement, $value ) ?? '';
		}
		return $value;
	}

	/**
	 * Line numbers (1-based) that code() would mask.
	 *
	 * @return list<int>
	 */
	public static function code_lines( string $value ): array {
		$lines = array();
		foreach ( array_keys( self::code_patterns() ) as $pattern ) {
			if ( ! preg_match_all( $pattern, $value, $found, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			foreach ( $found[0] as $match ) {
				$first = substr_count( $value, "\n", 0, $match[1] ) + 1;
				$last  = $first + substr_count( $match[0], "\n" );
				for ( $number = $first; $number <= $last; ++$number ) {
					$lines[ $number ] = true;
				}
			}
		}
		$lines = array_keys( $lines );
		sort( $lines );
		return $lines;
	}

	/** Broad masking for logs, where any line may carry credentials. */
	public static function text( string $value, bool $log = false ): string {
		$patterns = array(
			self::KEY_BLOCK => '[redacted private key]',
			'~(?i)(\b(?:authorization|cookie|set-cookie)\s*:\s*)[^\r\n]+~' => '$1***',
			'~(?im)([^\r\n=:\x27"]*(?:key|password|passwd|secret|token|salt|nonce|license|credential)[^\r\n=:\x27"]{0,80}[\x27"]?\s*(?:=>|=|:|,)\s*)[^\r\n]+~' => '$1***',
			self::TOKENS    => '***',
		);
		if ( $log ) {
			$patterns += array(
				'~(?i)[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}~' => '[email]',
				'~\b(?:\d{1,3}\.){3}\d{1,3}\b|\b(?:[a-f0-9]{0,4}:){2,}[a-f0-9:]{0,4}\b~i' => '[ip]',
				'~(?<![a-z0-9])(?:[a-z]:[\\\\/]|/)(?:[^ \r\n\t:]+[\\\\/])+[^ \r\n\t:]*~i' => '[path]',
			);
		}
		foreach ( $patterns as $pattern => $replacement ) {
			$value = preg_replace( $pattern, $replacement, $value ) ?? '';
		}
		return $value;
	}
}
