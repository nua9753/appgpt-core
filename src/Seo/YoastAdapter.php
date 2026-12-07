<?php
/**
 * Stores managed metadata and extends the native Yoast SEO presentation.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Seo;

use AppGPT\Core\Pages\Manager;
use WP_Error;
use WP_Post;
use Yoast\WP\SEO\Integrations\Watchers\Indexable_Post_Watcher;

final class YoastAdapter extends PostMetaAdapter {
	private const PREFIX     = '_yoast_wpseo_';
	private const PAGE_TYPES = array( 'WebPage', 'AboutPage', 'ContactPage', 'CollectionPage' );

	public function available(): bool {
		return defined( 'WPSEO_VERSION' ) && function_exists( 'YoastSEO' );
	}

	public function label(): string {
		return 'Yoast SEO';
	}

	public function register( Manager $pages ): void {
		$current = static function () use ( $pages ) {
			$post = get_queried_object();
			return $post instanceof WP_Post && ! post_password_required( $post ) ? $pages->active_definition( $post ) : null;
		};
		add_filter(
			'wpseo_schema_webpage_type',
			static function ( array|string $types ) use ( $current ): array|string {
				$page = $current();
				return $page ? array_values( array_unique( array_merge( array( $page['base'] ), array_diff( (array) $types, self::PAGE_TYPES ) ) ) ) : $types;
			}
		);
		add_filter(
			'wpseo_schema_graph',
			function ( array $pieces ) use ( $pages, $current ): array {
				$post = get_queried_object();
				return $current() || ( $post instanceof WP_Post && $pages->article_type( $post ) ) ? $this->graph( $pieces ) : $pieces;
			}
		);
		add_filter( 'wpseo_canonical', static fn ( $url ) => apply_filters( 'appgpt_core_canonical', $url ) );
		// On managed pages the first crumb names the brand instead of a bare «خانه», in the visible path and in BreadcrumbList.
		add_filter(
			'wpseo_breadcrumb_links',
			static function ( $links ) use ( $current ) {
				if ( is_array( $links ) && $current() && isset( $links[0] ) && is_array( $links[0] ) ) {
					$links[0]['text'] = 'اپ جی‌پی‌تی';
				}
				return $links;
			}
		);

		// Existing managed pages can keep their content and editorial Yoast values when switching providers.
		foreach ( array(
			'wpseo_title'           => 'title',
			'wpseo_metadesc'        => 'description',
			'wpseo_opengraph_title' => 'title',
			'wpseo_opengraph_desc'  => 'description',
		) as $hook => $field ) {
			add_filter(
				$hook,
				function ( string $value ) use ( $current, $field ): string {
					$page = $current();
					$post = get_queried_object();
					return $page && $post instanceof WP_Post && '' === $this->read( $post->ID )[ $field ] ? $page[ $field ] : $value;
				}
			);
		}
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			add_action(
				'wp',
				function () use ( $pages ): void {
					$post = get_queried_object();
					if ( $post instanceof WP_Post && ( $pages->active_definition( $post ) || $pages->article_type( $post ) ) ) {
						$this->remove_rank_math_output();
					}
				},
				99
			);
		}
	}

	private function remove_rank_math_output(): void {
		global $wp_filter;
		foreach ( array( 'wp_head', 'wp_title', 'pre_get_document_title' ) as $hook ) {
			foreach ( $wp_filter[ $hook ]->callbacks ?? array() as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$handler = $callback['function'];
					if ( is_array( $handler ) && is_object( $handler[0] ) && is_a( $handler[0], 'RankMath\Frontend\Head' ) ) {
						remove_filter( $hook, $handler, $priority );
					}
				}
			}
		}
	}

	/** @param list<array<string, mixed>> $pieces Native Yoast graph pieces.
	 * @return list<array<string, mixed>>
	 */
	public function graph( array $pieces ): array {
		$graph = array();
		foreach ( $pieces as $node ) {
			if ( array_intersect( self::PAGE_TYPES, (array) ( $node['@type'] ?? array() ) ) ) {
				$graph['WebPage'] = $node;
			} else {
				$graph[] = $node;
			}
		}
		return array_values( apply_filters( 'appgpt_core_schema', $graph, true ) );
	}

	/**
	 * @param array{title: string, description: string, keywords: list<string>, canonical?: string, robots?: list<string>} $page Approved page metadata.
	 * @return array<string, string|list<string>>
	 */
	public function metadata( array $page, string $permalink, string $image ): array {
		$title       = str_replace( '%', '&#37;', $page['title'] );
		$description = str_replace( '%', '&#37;', $page['description'] );
		$robots      = $page['robots'] ?? array( 'index', 'follow' );
		$meta        = array(
			self::PREFIX . 'title'                 => $title,
			self::PREFIX . 'metadesc'              => $description,
			self::PREFIX . 'focuskw'               => $page['keywords'][0] ?? '',
			self::PREFIX . 'meta-robots-noindex'   => in_array( 'noindex', $robots, true ) ? '1' : '2',
			self::PREFIX . 'meta-robots-nofollow'  => in_array( 'nofollow', $robots, true ) ? '1' : '',
			self::PREFIX . 'canonical'             => isset( $page['canonical'] ) && $page['canonical'] !== $permalink ? $page['canonical'] : '',
			self::PREFIX . 'opengraph-title'       => $title,
			self::PREFIX . 'opengraph-description' => $description,
		);
		if ( '' !== $image ) {
			$meta[ self::PREFIX . 'opengraph-image' ]    = $image;
			$attachment                                  = attachment_url_to_postid( $image );
			$meta[ self::PREFIX . 'opengraph-image-id' ] = $attachment ? (string) $attachment : '';
		}
		return $meta;
	}

	/** @return array{title: string, description: string} */
	public function read( int $id ): array {
		return array(
			'title'       => str_replace( '&#37;', '%', (string) get_post_meta( $id, self::PREFIX . 'title', true ) ),
			'description' => str_replace( '&#37;', '%', (string) get_post_meta( $id, self::PREFIX . 'metadesc', true ) ),
		);
	}

	public function refresh( int $id ): void {
		if ( $this->available() && class_exists( Indexable_Post_Watcher::class ) ) {
			// Yoast's metadata watcher otherwise batches builds until shutdown.
			YoastSEO()->classes->get( Indexable_Post_Watcher::class )->build_indexable( $id );
		}
	}

	public function breadcrumbs(): string {
		return function_exists( 'yoast_breadcrumb' ) ? (string) yoast_breadcrumb( '', '', false ) : '';
	}

	/** @param array<string, bool|int|string> $brand Saved Brand settings. */
	public function sync_brand( array $brand ): bool|WP_Error {
		if ( ! $this->available() ) {
			return new WP_Error( 'appgpt_seo_dependency', 'ابتدا Yoast SEO را فعال کنید.', array( 'status' => 409 ) );
		}
		$identity = array(
			'company_or_person'      => 'company',
			'company_name'           => 'اپ جی‌پی‌تی',
			'company_alternate_name' => 'AppGPT, اپ جی پی تی',
			'website_name'           => 'اپ جی‌پی‌تی',
			'alternate_website_name' => 'AppGPT, اپ جی پی تی',
		);
		if ( ! empty( $brand['logo_light'] ) ) {
			$logo = attachment_url_to_postid( (string) $brand['logo_light'] );
			if ( ! $logo || ! wp_attachment_is_image( $logo ) ) {
				return new WP_Error( 'appgpt_seo_logo', 'لوگوی روشن برند را از کتابخانه رسانه انتخاب کنید.', array( 'status' => 422 ) );
			}
			$identity['company_logo']    = (string) $brand['logo_light'];
			$identity['company_logo_id'] = $logo;
		}
		$stored  = (array) get_option( 'wpseo_titles', array() );
		$updated = array_replace( $stored, $identity );
		if ( $updated !== $stored && ! update_option( 'wpseo_titles', $updated ) ) {
			return new WP_Error( 'appgpt_seo_write', '?ذخیره‌ی معرفی سایت در Yoast SEO انجام نشد.', array( 'status' => 500 ) );
		}
		return true;
	}
}
