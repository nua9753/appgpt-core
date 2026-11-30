<?php
/**
 * Sanitizes the limited HTML supported by the e-namad setting.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Settings;

use WP_HTML_Tag_Processor;

final class Enamad {
	public static function sanitize( string $snippet ): string {
		$allowed = array(
			'a'   => array(
				'href'           => true,
				'target'         => true,
				'rel'            => true,
				'referrerpolicy' => true,
				'id'             => true,
				'title'          => true,
			),
			'img' => array(
				'src'            => true,
				'alt'            => true,
				'width'          => true,
				'height'         => true,
				'referrerpolicy' => true,
				'id'             => true,
				'code'           => true,
				'style'          => true,
			),
		);
		$parts   = preg_split( '~(<script\b(?:[^\x22\x27>]|\x22[^\x22]*\x22|\x27[^\x27]*\x27)*>.*?</script\s*>)~is', $snippet, -1, PREG_SPLIT_DELIM_CAPTURE );
		$result  = '';
		foreach ( is_array( $parts ) ? $parts : array( $snippet ) as $index => $part ) {
			if ( 0 === $index % 2 ) {
				$result .= wp_kses( $part, $allowed, array( 'http', 'https' ) );
				continue;
			}
			$tag = new WP_HTML_Tag_Processor( $part );
			if ( ! $tag->next_tag( array( 'tag_name' => 'SCRIPT' ) ) ) {
				continue;
			}
			$src = $tag->get_attribute( 'src' );
			$url = is_string( $src ) ? wp_parse_url( $src ) : false;
			if ( ! is_array( $url ) || 'https' !== strtolower( $url['scheme'] ?? '' ) || 'trustseal.enamad.ir' !== strtolower( $url['host'] ?? '' ) || isset( $url['user'] ) || isset( $url['pass'] ) || ( isset( $url['port'] ) && 443 !== $url['port'] ) ) {
				continue;
			}
			// Rebuild the element with an empty body and just the validated external source.
			$script  = trim( wp_get_script_tag( array( 'src' => esc_url_raw( $src, array( 'https' ) ) ) ) );
			$result .= wp_kses( $script, array( 'script' => array( 'src' => true ) ), array( 'https' ) );
		}
		return trim( $result );
	}
}
