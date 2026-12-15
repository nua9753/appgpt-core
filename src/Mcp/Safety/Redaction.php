<?php
/** Removes common credential forms before displaying files and logs.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Safety;

final class Redaction {
	public static function text( string $value, bool $log = false ): string {
		$patterns = array(
			'~-----BEGIN [^-]+PRIVATE KEY-----.*?-----END [^-]+PRIVATE KEY-----~s' => '[redacted private key]',
			'~(?i)(\b(?:authorization|cookie|set-cookie)\s*:\s*)[^\r\n]+~' => '$1***',
			'~(?im)([^\r\n=:\x27"]*(?:key|password|passwd|secret|token|salt|nonce|license|credential)[^\r\n=:\x27"]{0,80}[\x27"]?\s*(?:=>|=|:|,)\s*)[^\r\n]+~' => '$1***',
			'~(?i)\b(?:agp_(?:live|at|rt)_[a-f0-9]{64}|gh[pousr]_[a-z0-9]+|sk-[a-z0-9_-]{16,}|AKIA[A-Z0-9]{16})\b~' => '***',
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
