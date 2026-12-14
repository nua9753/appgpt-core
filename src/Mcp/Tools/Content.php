<?php
/** Shared post resolution and publication checks.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Seo\Adapter;
use WP_Error;
use WP_Post;

final class Content {
	public static function validate_markup_edit( string $before, string $after ): bool|WP_Error {
		$pattern = '~<\s*/?\s*script\b[^>]*>~i';
		preg_match_all( $pattern, $before, $original );
		preg_match_all( $pattern, $after, $changed );
		if ( $original[0] !== $changed[0] || ( $original[0] && $before !== $after ) ) {
			return new WP_Error( 'unsafe_markup', 'ویرایش محتوای دارای اسکریپت از این ابزار مجاز نیست.' );
		}
		if ( ! current_user_can( 'unfiltered_html' ) && wp_kses_post( $after ) !== $after ) {
			return new WP_Error( 'unsafe_markup', 'ویرایش بدون حذف ساختار HTML فعلی ممکن نیست.' );
		}
		return true;
	}

	public const TYPES = array( 'page', 'post', 'agm_news' );

	/** @return array<string, array<string, mixed>> */
	public static function selector(): array {
		return array(
			'id'        => Registry::field( 'integer' ),
			'url'       => Registry::field( 'string' ),
			'post_type' => Registry::field( 'string' ),
			'slug'      => Registry::field( 'string' ),
		);
	}

	public static function url_id( string $url ): int {
		$base = wp_parse_url( home_url() );
		$url  = str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ? home_url( $url ) : $url;
		$uri  = wp_parse_url( $url );
		$host = static fn( string $name ): string => preg_replace( '/^www\./', '', strtolower( $name ) ) ?? '';
		if ( ! $uri || ! isset( $uri['host'] ) || $host( $uri['host'] ) !== $host( $base['host'] ?? '' ) || ! in_array( $uri['scheme'] ?? '', array( 'http', 'https' ), true ) || isset( $uri['user'] ) ) {
			return 0;
		}
		$origin = ( $base['scheme'] ?? 'https' ) . '://' . $base['host'] . ( isset( $base['port'] ) ? ':' . $base['port'] : '' );
		$path   = $uri['path'] ?? '/';
		$full   = $origin . $path . ( isset( $uri['query'] ) ? '?' . $uri['query'] : '' );
		$id     = url_to_postid( $full );
		if ( $id ) {
			return $id;
		}
		foreach ( self::TYPES as $type ) {
			$post = get_page_by_path( trim( $path, '/' ), OBJECT, $type );
			if ( $post instanceof WP_Post ) {
				return $post->ID;
			}
		}
		return 0;
	}

	/** @param array<string, mixed> $args Post selector. */
	public static function post( array $args ): ?WP_Post {
		$id = (int) ( $args['id'] ?? 0 );
		if ( $id < 1 && ! empty( $args['url'] ) ) {
			$id = self::url_id( $args['url'] );
		}
		$post = $id > 0 ? get_post( $id ) : null;
		if ( ! $post && ! empty( $args['slug'] ) && in_array( $args['post_type'] ?? '', self::TYPES, true ) ) {
			$post = get_page_by_path( $args['slug'], OBJECT, $args['post_type'] );
		}
		return $post instanceof WP_Post && in_array( $post->post_type, self::TYPES, true ) ? $post : null;
	}

	public static function readable( WP_Post $post ): bool {
		return ( 'publish' === $post->post_status && '' === $post->post_password ) || current_user_can( 'edit_post', $post->ID );
	}

	/** @return array<string, mixed> */
	public static function row( WP_Post $post ): array {
		$date    = get_post_datetime( $post, 'modified', 'gmt' );
		$created = get_post_datetime( $post, 'date', 'gmt' );
		$words   = preg_split( '/\s+/u', trim( wp_strip_all_tags( $post->post_content ) ), -1, PREG_SPLIT_NO_EMPTY );
		return array(
			'id'             => $post->ID,
			'title'          => $post->post_title,
			'slug'           => $post->post_name,
			'url'            => get_permalink( $post ),
			'status'         => $post->post_status,
			'post_type'      => $post->post_type,
			'date'           => $created ? $created->format( DATE_ATOM ) : null,
			'modified'       => $date ? $date->format( DATE_ATOM ) : '',
			'date_fa'        => self::date_fa( $date ? $date->getTimestamp() : time() ),
			'author'         => (string) get_the_author_meta( 'display_name', (int) $post->post_author ),
			'managed_key'    => (string) get_post_meta( $post->ID, Manager::KEY, true ),
			'words'          => is_array( $words ) ? count( $words ) : 0,
			'featured_media' => (int) get_post_thumbnail_id( $post ),
		);
	}

	public static function date_fa( int $timestamp ): string {
		if ( class_exists( \IntlDateFormatter::class ) ) {
			$formatter = new \IntlDateFormatter( 'fa_IR@calendar=persian', \IntlDateFormatter::SHORT, \IntlDateFormatter::NONE, wp_timezone_string(), \IntlDateFormatter::TRADITIONAL );
			return (string) $formatter->format( $timestamp );
		}
		return '';
	}

	/** @return array<string, list<array<string, string>>> */
	public static function inspect( string $html ): array {
		$result = array(
			'headings' => array(),
			'links'    => array(),
			'images'   => array(),
		);
		if ( '' === $html || ! class_exists( \DOMDocument::class ) ) {
			return $result;
		}
		$dom = new \DOMDocument();
		$dom->loadHTML( '<meta charset="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Native DOM properties.
		foreach ( $dom->getElementsByTagName( '*' ) as $node ) {
			if ( in_array( $node->tagName, array( 'h1', 'h2', 'h3', 'h4' ), true ) ) {
				$result['headings'][] = array(
					'tag'  => $node->tagName,
					'text' => trim( $node->textContent ),
				);
			} elseif ( 'a' === $node->tagName && $node->hasAttribute( 'href' ) ) {
				$result['links'][] = array(
					'url'    => $node->getAttribute( 'href' ),
					'anchor' => trim( $node->textContent ),
				);
			} elseif ( 'img' === $node->tagName ) {
				$result['images'][] = array(
					'src'    => $node->getAttribute( 'src' ),
					'alt'    => $node->getAttribute( 'alt' ),
					'width'  => $node->getAttribute( 'width' ),
					'height' => $node->getAttribute( 'height' ),
				);
			}
		}
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		return $result;
	}

	/** @return array{blocking: list<string>, warnings: list<string>} */
	public static function publish_checks( WP_Post $post, Adapter $seo ): array {
		$errors   = array();
		$warnings = array();
		$meta     = $seo->read( $post->ID );
		$html     = do_blocks( $post->post_content );
		$info     = self::inspect( $html );
		if ( '' === trim( $post->post_title ) || str_contains( $post->post_title, ':' ) ) {
			$errors[] = 'عنوان خالی است یا دونقطه دارد.';
		}
		if ( '' === trim( $meta['title'] ) || '' === trim( $meta['description'] ) ) {
			$errors[] = 'عنوان و توضیح سئو لازم است.';
		}
		if ( 1 !== count( array_filter( $info['headings'], static fn( array $row ): bool => 'h1' === $row['tag'] ) ) ) {
			$errors[] = 'محتوا باید دقیقاً یک H1 داشته باشد.';
		}
		if ( 'page' !== $post->post_type && ! get_post_thumbnail_id( $post ) ) {
			$errors[] = 'تصویر شاخص لازم است.';
		}
		if ( ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $post->post_name ) ||
			wp_unique_post_slug( $post->post_name, $post->ID, 'publish', $post->post_type, $post->post_parent ) !== $post->post_name ) {
			$errors[] = 'شناسهٔ لاتین و یکتا لازم است.';
		}
		$internal = 0;
		foreach ( $info['links'] as $link ) {
			$id = self::url_id( $link['url'] );
			if ( $id && $id !== $post->ID ) {
				++$internal;
				if ( 'publish' !== get_post_status( $id ) ) {
					$errors[] = 'یک لینک داخلی به محتوای منتشرنشده اشاره می‌کند.';
					break;
				}
			}
		}
		if ( $internal < 3 ) {
			$warnings[] = 'کمتر از سه لینک داخلی به محتوای وردپرس وجود دارد.';
		}
		foreach ( $info['images'] as $image ) {
			if ( '' === $image['alt'] ) {
				$warnings[] = 'تصویر بدون متن جایگزین وجود دارد.';
				break;
			}
		}
		return array(
			'blocking' => $errors,
			'warnings' => $warnings,
		);
	}
}
