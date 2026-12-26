<?php
/**
 * Shared rendering primitives for the AppGPT blocks.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Blocks;

use AppGPT\Core\Seo\Adapter;
use AppGPT\Core\Settings\Settings;

final class View {
	/** @var list<array<string, mixed>>|null */
	private ?array $home_examples = null;

	public function __construct(
		private string $plugin_file,
		public readonly Settings $settings,
		public readonly Adapter $seo
	) {}

	public function asset( string $path ): string {
		return plugins_url( $path, $this->plugin_file );
	}

	/** @param array<string, mixed> $attributes Block attributes. */
	public function part( string $name, array $attributes = array(), string $content = '' ): string {
		$render = require __DIR__ . '/' . $name . '/render.php';
		return $render( $this, $attributes, $content );
	}

	/** @param array<string, mixed> $attributes Block attributes. */
	public function block( string $name, array $attributes = array() ): string {
		return render_block(
			array(
				'blockName'    => 'appgpt/' . $name,
				'attrs'        => $attributes,
				'innerHTML'    => '',
				'innerContent' => array(),
				'innerBlocks'  => array(),
			)
		);
	}

	/** @param array<string, mixed> $data Block attributes. */
	public function value( array $data, string $key, string $fallback = '' ): string {
		$value = $data[ $key ] ?? '';
		if ( ! is_scalar( $value ) ) {
			return $fallback;
		}
		$value = (string) $value;
		if ( str_contains( $value, '{{' ) ) {
			$value = (string) preg_replace_callback(
				'/\{\{(brand|prices|pricing|policy|trend)\.([a-z_]+)\}\}/',
				function ( array $parts ): string {
					if ( 'trend' === $parts[1] && ! $this->trend_active() ) {
						return '';
					}
					$stored = $this->settings->get( $parts[1] )[ $parts[2] ] ?? '';
					if ( true === $stored ) {
						return '1';
					}
					return is_int( $stored ) ? $this->number( $stored ) : ( is_string( $stored ) ? $stored : '' );
				},
				$value
			);
		}
		return '' !== trim( $value ) ? $value : $fallback;
	}

	/** Whether the seasonal trend box is switched on and, if it hides after its date, not yet past it. */
	public function trend_active(): bool {
		$trend = $this->settings->get( 'trend' );
		if ( true !== $trend['enabled'] ) {
			return false;
		}
		if ( true === $trend['hide_after'] ) {
			$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $trend['date'], wp_timezone() );
			return ! $date || $date->getTimestamp() >= current_datetime()->setTime( 0, 0 )->getTimestamp();
		}
		return true;
	}

	/** @param array<string, mixed> $data Block attributes. */
	public function text( array $data, string $key, string $fallback = '' ): string {
		return esc_html( $this->value( $data, $key, $fallback ) );
	}

	/** @param array<string, mixed> $data Block attributes. */
	public function rich( array $data, string $key ): string {
		$html = new \WP_HTML_Tag_Processor( wp_kses_post( $this->value( $data, $key ) ) );
		while ( $html->next_tag( array( 'tag_name' => 'A' ) ) ) {
			$href = $html->get_attribute( 'href' );
			if ( is_string( $href ) && '' === $this->link( $href ) ) {
				$html->remove_attribute( 'href' );
			}
		}
		return $html->get_updated_html();
	}

	/** @param array<string, mixed> $data Block attributes.
	 * @return list<array<string, mixed>>
	 */
	public function rows( array $data, string $key ): array {
		$rows = $data[ $key ] ?? array();
		return is_array( $rows ) ? array_values( array_filter( $rows, 'is_array' ) ) : array();
	}

	/** @param array<string, mixed> $data Block attributes.
	 * @return list<string>
	 */
	public function values( array $data, string $key ): array {
		$values = $data[ $key ] ?? array();
		if ( ! is_array( $values ) ) {
			return array();
		}
		$resolved = array();
		foreach ( $values as $item ) {
			$item = is_string( $item ) ? $this->value( array( 'v' => $item ), 'v' ) : '';
			if ( '' !== trim( $item ) ) {
				$resolved[] = $item;
			}
		}
		return $resolved;
	}

	/** @param array<string, mixed> $data Block attributes. */
	public function anchor( array $data ): string {
		$value = sanitize_title( $this->value( $data, 'anchor' ) );
		return '' !== $value ? ' id="' . esc_attr( rawurldecode( $value ) ) . '"' : '';
	}

	/** @param array<string, mixed> $data Heading attributes. */
	public function paragraph( array $data, string $key, string $class_name = '' ): string {
		$value = $this->text( $data, $key );
		return '' !== $value ? '<p class="' . esc_attr( $class_name ) . '">' . $value . '</p>' : '';
	}

	public function link( string $value ): string {
		$url = esc_url_raw( $value, array( 'http', 'https', 'mailto', 'tel' ) );
		if ( '' === $url || str_starts_with( $url, '#' ) ) {
			return $url;
		}
		$parts = wp_parse_url( $url );
		if ( false === $parts ) {
			return '';
		}
		if ( isset( $parts['scheme'] ) && in_array( $parts['scheme'], array( 'mailto', 'tel' ), true ) ) {
			return $url;
		}
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( isset( $parts['host'] ) && 0 !== strcasecmp( (string) $host, $parts['host'] ) ) {
			return $url;
		}

		$path = $parts['path'] ?? '/';
		if ( preg_match( '#^/chat(?:/|$)#', $path ) ) {
			return $url;
		}
		if ( '/' === $path && empty( $parts['query'] ) ) {
			return 'page' !== get_option( 'show_on_front' ) || 'publish' === get_post_status( (int) get_option( 'page_on_front' ) ) ? $url : '';
		}
		$id = url_to_postid( isset( $parts['host'] ) ? $url : home_url( $url ) );
		if ( ! $id && empty( $parts['query'] ) ) {
			$target = get_page_by_path( trim( $path, '/' ), OBJECT, array( 'page', 'post' ) );
			$id     = $target ? $target->ID : 0;
		}
		return $id && 'publish' === get_post_status( $id ) ? $url : '';
	}

	public function media_url( string $value ): string {
		if ( str_starts_with( $value, '/' ) && ! str_starts_with( $value, '//' ) ) {
			return esc_url_raw( $value, array( 'http', 'https' ) );
		}
		$host = wp_parse_url( $value, PHP_URL_HOST );
		return $host && 0 === strcasecmp( $host, (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ? esc_url_raw( $value, array( 'http', 'https' ) ) : '';
	}

	/** @return list<array<string, mixed>> */
	public function home_examples(): array {
		if ( null !== $this->home_examples ) {
			return $this->home_examples;
		}
		$this->home_examples = array();
		$configured          = (string) $this->settings->get( 'brand' )['home_examples'];
		$lines               = preg_split( '/\R/u', $configured );
		foreach ( is_array( $lines ) ? $lines : array() as $line ) {
			$parts = array_map( 'trim', explode( '|', $line, 4 ) );
			if ( 4 !== count( $parts ) ) {
				continue;
			}
			list( $src, $alt, $label, $prompt ) = $parts;
			$src                                = $this->media_url( $src );
			if ( '' === $src || '' === $alt || '' === $label || '' === $prompt ) {
				continue;
			}
			$id = attachment_url_to_postid( str_starts_with( $src, '/' ) ? home_url( $src ) : $src );
			if ( ! $id || ! wp_attachment_is_image( $id ) ) {
				continue;
			}
			$this->home_examples[] = array(
				'src'          => $src,
				'attachmentId' => $id,
				'alt'          => $alt,
				'label'        => $label,
				'prompt'       => $prompt,
				'href'         => add_query_arg(
					array(
						'mode' => 'image',
						'q'    => rawurlencode( $prompt ),
					),
					home_url( '/chat' )
				),
			);
			if ( 8 === count( $this->home_examples ) ) {
				break;
			}
		}
		return $this->home_examples;
	}

	/** @param array<string, mixed> $data Image attributes. */
	public function image( array $data, int $width, int $height, string $class_name = '', string $sizes = '' ): string {
		$lcp = ! empty( $data['eager'] );
		$id  = absint( $data['attachmentId'] ?? 0 );
		if ( $id && wp_attachment_is_image( $id ) ) {
			$attrs = array(
				'class'         => $class_name,
				'loading'       => $lcp ? 'eager' : 'lazy',
				'fetchpriority' => $lcp ? 'high' : 'auto',
				'decoding'      => 'async',
			);
			if ( '' !== $sizes ) {
				$attrs['sizes'] = $sizes;
			}
			$alt = $this->value( $data, 'alt', $this->value( $data, 'label' ) );
			if ( '' !== $alt ) {
				$attrs['alt'] = $alt;
			}
			return wp_get_attachment_image( $id, array( $width, $height ), false, $attrs );
		}
		$url = $this->media_url( $this->value( $data, 'src' ) );
		if ( '' === $url ) {
			return '';
		}
		$image_width  = (int) ( $data['width'] ?? 0 );
		$image_height = (int) ( $data['height'] ?? 0 );
		return sprintf(
			'<img class="%s" src="%s" alt="%s" width="%d" height="%d" loading="%s" decoding="async"%s>',
			esc_attr( $class_name ),
			esc_url( $url ),
			esc_attr( $this->value( $data, 'alt', $this->value( $data, 'label' ) ) ),
			$image_width > 0 ? $image_width : $width,
			$image_height > 0 ? $image_height : $height,
			$lcp ? 'eager' : 'lazy',
			$lcp ? ' fetchpriority="high"' : ''
		);
	}

	public function icon( string $name, int $size = 16, string $class_name = '' ): string {
		$paths = array(
			'arrow-left'     => 'm12 19-7-7 7-7 M19 12H5',
			'check'          => 'm20 6-11 11-5-5',
			'clock'          => 'M12 3a9 9 0 1 0 0 18 9 9 0 1 0 0-18z M12 7v5l3 2',
			'chevron-left'   => 'm15 18-6-6 6-6',
			'chevron-down'   => 'm6 9 6 6 6-6',
			'copy'           => 'M8 8h12v12H8z M16 8V4H4v12h4',
			'download'       => 'M12 3v12m-4-4 4 4 4-4 M4 16v4h16v-4',
			'house'          => 'M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8 M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z',
			'image'          => 'M3 4h18v16H3z M3 16l5-5 4 4 3-3 6 6 M16 8h.01',
			'lightbulb'      => 'M9 18h6 M10 22h4 M12 2a7 7 0 0 0-4 12.7V16h8v-1.3A7 7 0 0 0 12 2z',
			'list'           => 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01',
			'menu'           => 'M4 6h16M4 12h16M4 18h16',
			'message-square' => 'M4 4h16v12H9l-5 4z',
			'moon'           => 'M20 15a8.6 8.6 0 0 1-11-11 8.6 8.6 0 1 0 11 11Z',
			'music'          => 'M9 18V5l11-2v13M5 19a2 2 0 1 0 4 0 2 2 0 1 0-4 0M16 17a2 2 0 1 0 4 0 2 2 0 1 0-4 0',
			'mic'            => 'M12 3a3 3 0 0 0-3 3v6a3 3 0 0 0 6 0V6a3 3 0 0 0-3-3z M5 11a7 7 0 0 0 14 0 M12 18v3',
			'play'           => 'M7 4v16l13-8z',
			'gift'           => 'M3 8h18v4H3z M5 12v9h14v-9 M12 8v13 M12 8S10 3 7.5 4.5 9 8 12 8zm0 0s2-5 4.5-3.5S15 8 12 8z',
			'heart'          => 'M12 20s-7-4.4-9-9a4.8 4.8 0 0 1 9-3 4.8 4.8 0 0 1 9 3c-2 4.6-9 9-9 9z',
			'pen-line'       => 'M12 20h9 M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z',
			'plus'           => 'M12 5v14M5 12h14',
			'refresh-cw'     => 'M21 12a9 9 0 0 1-15.5 6.3L3 16 M3 12a9 9 0 0 1 15.5-6.3L21 8 M21 3v5h-5 M3 21v-5h5',
			'sparkles'       => 'M12 2l2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5L12 2z',
			'share'          => 'M12 3v12 M8 7l4-4 4 4 M6 11H5v10h14V11h-1',
			'shield'         => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z M9 12l2 2 4-4',
			'smartphone'     => 'M7 2h10a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V3a1 1 0 0 1 1-1z M11 18h2',
			'square-pen'     => 'M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7 M18.4 2.6a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z',
			'trash'          => 'M3 6h18 M8 6V4h8v2 M19 6l-1 14H6L5 6',
			'video'          => 'M3 5h13v14H3z M16 9l5-3v12l-5-3',
			'x'              => 'm6 6 12 12M18 6 6 18',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return sprintf( '<svg class="ag-icon %s" width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="%s"/></svg>', esc_attr( $class_name ), $size, $size, esc_attr( $paths[ $name ] ) );
	}

	public function number( int $value ): string {
		return $this->digits( number_format( $value, 0, '.', '٬' ) );
	}

	public function digits( string $value ): string {
		return str_replace( str_split( '0123456789' ), array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), $value );
	}

	public function date( string $date, string $pattern = 'd MMMM y' ): string {
		$parsed = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		if ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $date ) {
			return '';
		}
		if ( class_exists( \IntlDateFormatter::class ) ) {
			$formatter = new \IntlDateFormatter( 'fa_IR@calendar=persian', \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, wp_timezone(), \IntlDateFormatter::TRADITIONAL, $pattern );
			$formatted = $formatter->format( $parsed );
			if ( false !== $formatted ) {
				return $formatted;
			}
		}
		return $this->digits( 'y' === $pattern ? $parsed->format( 'Y' ) : $date );
	}
}
