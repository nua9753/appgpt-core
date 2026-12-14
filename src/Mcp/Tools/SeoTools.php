<?php
/** SEO tools backed by the active adapter.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Safety\AuditLog;
use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\Store;
use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Seo\Adapter;
use AppGPT\Core\Seo\RankMathAdapter;
use AppGPT\Core\Seo\YoastAdapter;
use WP_Error;

final class SeoTools {
	private const FIELDS   = array(
		'title'               => 'title',
		'description'         => 'metadesc',
		'focuskw'             => 'focuskw',
		'canonical'           => 'canonical',
		'noindex'             => 'meta-robots-noindex',
		'nofollow'            => 'meta-robots-nofollow',
		'og_title'            => 'opengraph-title',
		'og_description'      => 'opengraph-description',
		'og_image_id'         => 'opengraph-image-id',
		'schema_page_type'    => 'schema_page_type',
		'schema_article_type' => 'schema_article_type',
		'cornerstone'         => 'is_cornerstone',
		'breadcrumb_title'    => 'bctitle',
	);
	private const SETTINGS = array(
		'wpseo_titles' => array( 'noindex-tax-post_tag', 'disable-author', 'noindex-author-wpseo', 'separator', 'breadcrumbs-enable', 'breadcrumbs-sep', 'breadcrumbs-home' ),
		'wpseo'        => array( 'company_name', 'website_name' ),
	);

	public function __construct( private Adapter $adapter, private Manager $pages, private Confirmations $confirmations ) {}

	/** @return array<string, mixed> */
	public static function schema(): array {
		$fields = array();
		foreach ( array_keys( self::FIELDS ) as $key ) {
			$fields[ $key ] = Registry::field(
				match ( $key ) {
				'noindex', 'nofollow', 'cornerstone' => 'boolean',
				'og_image_id' => 'integer',
				default => 'string',
				}
			);
		}
		return array(
			'type'                 => 'object',
			'properties'           => $fields,
			'additionalProperties' => false,
		);
	}

	public function register( Registry $registry ): void {
		$selector = Content::selector();
		$registry->add( 'seo_get', 'فرادادهٔ سئو', 'read', array( $this, 'get' ), $selector );
		$registry->add( 'seo_update', 'ویرایش فرادادهٔ سئو', 'seo', array( $this, 'update' ), $selector + array( 'seo' => self::schema() ), array( 'seo' ), true, true );
		$registry->add( 'seo_audit', 'ممیزی سئو', 'read', array( $this, 'audit' ), $selector + array( 'cursor' => Registry::field( 'integer' ) ) );
		$registry->add( 'sitemap_status', 'وضعیت نقشهٔ سایت', 'read', array( $this, 'sitemap' ) );
		$registry->add( 'yoast_settings_get', 'تنظیمات Yoast', 'read', array( $this, 'settings' ) );
		$registry->add(
			'yoast_settings_update',
			'ویرایش تنظیمات Yoast',
			'seo',
			array( $this, 'update_settings' ),
			array(
				'group' => Registry::field( 'string' ),
				'patch' => Registry::field( 'object' ),
			),
			array( 'group', 'patch' ),
			true,
			true
		);
		$registry->add(
			'yoast_reindex',
			'بازسازی ایندکس سئو',
			'seo',
			array( $this, 'reindex' ),
			array(
				'ids' => array(
					'type'     => 'array',
					'maxItems' => 25,
					'items'    => Registry::field( 'integer' ),
				),
			),
			array( 'ids' ),
			true
		);
		$registry->add(
			'canonical_audit',
			'ممیزی نشانی کانونی',
			'read',
			array( $this, 'canonical' ),
			array(
				'urls' => array(
					'type'     => 'array',
					'maxItems' => 25,
					'items'    => Registry::field( 'string' ),
				),
			)
		);
	}

	/**
	 * @param array<string, mixed> $args Post selector.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get( array $args ): array|WP_Error {
		$post = Content::post( $args );
		if ( ! $post || ! Content::readable( $post ) ) {
			return new WP_Error( 'not_found', 'محتوا در دسترس نیست.' );
		}
		$id   = $post->ID;
		$meta = $this->adapter->read( $id );
		$raw  = $meta;
		foreach ( self::FIELDS as $key => $suffix ) {
			$raw[ $key ] ??= (string) get_post_meta( $id, '_yoast_wpseo_' . $suffix, true );
		}
		$view = function_exists( 'YoastSEO' ) && $this->adapter instanceof YoastAdapter ? YoastSEO()->meta->for_post( $id ) : null;
		return array(
			'id'                => $id,
			'provider'          => $this->adapter->label(),
			'raw'               => $raw,
			'title'             => $view->title ?? $meta['title'],
			'description'       => $view->description ?? $meta['description'],
			'canonical'         => $view->canonical ?? ( '' !== $raw['canonical'] ? $raw['canonical'] : get_permalink( $id ) ),
			'robots'            => $view->robots ?? array(),
			'open_graph'        => array(
				'title'       => $view->open_graph_title ?? $raw['og_title'],
				'description' => $view->open_graph_description ?? $raw['og_description'],
				'images'      => $view->open_graph_images ?? array(),
			),
			'twitter'           => array(
				'title'       => $view->twitter_title ?? '',
				'description' => $view->twitter_description ?? '',
				'image'       => $view->twitter_image ?? '',
			),
			'schema'            => $view->schema ?? array(),
			'seo_score'         => (int) get_post_meta( $id, '_yoast_wpseo_linkdex', true ),
			'readability_score' => (int) get_post_meta( $id, '_yoast_wpseo_content_score', true ),
		);
	}

	/** @param array<string, mixed> $patch Allowed SEO values. */
	public function write( int $id, array $patch ): bool|WP_Error {
		$valid = rest_validate_value_from_schema( $patch, self::schema(), 'seo' );
		if ( is_wp_error( $valid ) || ! $this->adapter->available() ) {
			return new WP_Error( 'invalid_seo', 'فراداده یا ارائه‌دهندهٔ سئو معتبر نیست.' );
		}
		$rank   = array(
			'title'            => 'rank_math_title',
			'description'      => 'rank_math_description',
			'focuskw'          => 'rank_math_focus_keyword',
			'canonical'        => 'rank_math_canonical_url',
			'og_title'         => 'rank_math_facebook_title',
			'og_description'   => 'rank_math_facebook_description',
			'og_image_id'      => 'rank_math_facebook_image_id',
			'cornerstone'      => 'rank_math_pillar_content',
			'breadcrumb_title' => 'rank_math_breadcrumb_title',
		);
		$meta   = array();
		$robots = $this->adapter instanceof RankMathAdapter ? (array) get_post_meta( $id, 'rank_math_robots', true ) : array();
		foreach ( $patch as $key => $value ) {
			if ( $this->adapter instanceof RankMathAdapter ) {
				if ( in_array( $key, array( 'noindex', 'nofollow' ), true ) ) {
					$robots = array_values( array_diff( $robots, array( $key, 'noindex' === $key ? 'index' : 'follow' ) ) );
					if ( $value ) {
						$robots[] = $key;
					}
					$meta['rank_math_robots'] = $robots;
					continue;
				}
				if ( ! isset( $rank[ $key ] ) ) {
					return new WP_Error( 'unsupported_seo_field', 'این فیلد در ارائه‌دهندهٔ فعال پشتیبانی نمی‌شود.', $key );
				}
				$field = $rank[ $key ];
			} else {
				$field = '_yoast_wpseo_' . self::FIELDS[ $key ];
			}
			$meta[ $field ] = match ( $key ) {
				'canonical' => esc_url_raw( $value, array( 'https', 'http' ) ),
				'noindex' => $value ? '1' : '2',
				'nofollow', 'cornerstone' => $value ? '1' : '',
				'og_image_id' => (string) absint( $value ),
				default => sanitize_text_field( $value ),
			};
		}
		if ( ! $this->adapter->write( $id, $meta ) ) {
			return new WP_Error( 'seo_write_failed', 'ذخیرهٔ فراداده کامل نشد.' );
		}
		$this->adapter->refresh( $id );
		return true;
	}

	/**
	 * @param array<string, mixed> $args Update payload.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	public function update( array $args, array $identity ): array|WP_Error {
		$post = Content::post( $args );
		if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'not_found', 'محتوا در دسترس نیست.' );
		}
		return Store::lock(
			'post_' . $post->ID,
			function () use ( $post, $args, $identity ) {
				clean_post_cache( $post->ID );
				$now = get_post( $post->ID );
				if ( ! $now || ! current_user_can( 'edit_post', $now->ID ) ) {
					return new WP_Error( 'not_found', 'محتوا در دسترس نیست.' );
				}
				$before = $this->get( array( 'id' => $now->ID ) );
				if ( is_wp_error( $before ) ) {
					return $before;
				}
				$diff = array(
					'before' => array_intersect_key( $before['raw'], $args['seo'] ),
					'after'  => $args['seo'],
				);
				if ( in_array( $now->post_status, array( 'publish', 'future' ), true ) || ! empty( $args['dry_run'] ) ) {
					$result = $this->confirmations->check(
						$identity,
						'seo_update',
						$args,
						array(
							'id'         => $now->ID,
							'summary_fa' => 'فرادادهٔ سئو تغییر می‌کند.',
							'diff'       => $diff,
						),
						hash( 'sha256', (string) wp_json_encode( array( $now->post_status, $before['raw'] ) ) )
					);
					if ( true !== $result ) {
						return $result;
					}
				}
				$result = $this->write( $now->ID, $args['seo'] );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
				$managed  = $this->pages->active_definition( $now );
				$warnings = array();
				$fields   = array(
					'title'       => '',
					'description' => '',
					'canonical'   => '',
				);
				if ( $managed && ( array_diff_assoc( array_intersect_key( $args['seo'], $fields ), array_intersect_key( $managed, $fields ) ) || ( isset( $args['seo']['focuskw'] ) && ( $managed['keywords'][0] ?? '' ) !== $args['seo']['focuskw'] ) ) ) {
					$warnings[] = 'diverges_from_registry';
				}
				return array(
					'applied'  => true,
					'id'       => $now->ID,
					'warnings' => $warnings,
				);
			}
		);
	}

	/**
	 * @param array<string, mixed> $args Post selector or listing filters.
	 * @return array<string, mixed>
	 */
	public function audit( array $args ): array {
		$post   = Content::post( $args );
		$page   = max( 1, (int) ( $args['cursor'] ?? 1 ) );
		$type   = $args['post_type'] ?? 'any';
		$types  = 'any' === $type ? Content::TYPES : array_intersect( Content::TYPES, array( $type ) );
		$posts  = $post ? array( $post ) : ( isset( $args['id'] ) || isset( $args['url'] ) || ! $types ? array() : get_posts(
			array(
				'post_type'      => array_values( $types ),
				'posts_per_page' => 20,
				'paged'          => $page,
			)
		) );
		$report = array();
		$titles = array();
		foreach ( $posts as $item ) {
			if ( ! Content::readable( $item ) ) {
				continue;
			}
			$checks = Content::publish_checks( $item, $this->adapter );
			$meta   = $this->adapter->read( $item->ID );
			foreach ( array(
				'title'       => array( 30, 60 ),
				'description' => array( 70, 160 ),
			) as $key => $range ) {
				$length = function_exists( 'mb_strlen' ) ? mb_strlen( $meta[ $key ] ) : strlen( $meta[ $key ] );
				if ( $length < $range[0] || $length > $range[1] ) {
					$checks['warnings'][] = 'طول ' . $key . ' را بررسی کنید.';
				}
			}
			if ( '' !== $meta['title'] && isset( $titles[ $meta['title'] ] ) ) {
				$checks['warnings'][] = 'عنوان سئو در این صفحه از نتایج تکراری است.';
			}
			$titles[ $meta['title'] ] = true;
			$report[]                 = array(
				'id'     => $item->ID,
				'checks' => $checks,
			);
		}
		return array(
			'items'       => $report,
			'next_cursor' => 20 === count( $posts ) ? $page + 1 : null,
		);
	}

	/** @return array<string, mixed> */
	public function sitemap(): array {
		$public   = array_values( get_post_types( array( 'public' => true ) ) );
		$included = array_values( array_filter( $public, static fn( string $name ): bool => ! apply_filters( 'wpseo_sitemap_exclude_post_type', false, $name ) ) );
		return array(
			'index'               => home_url( $this->adapter instanceof YoastAdapter ? '/sitemap_index.xml' : '/wp-sitemap.xml' ),
			'post_types'          => $included,
			'excluded_post_types' => array_values( array_diff( $public, $included ) ),
			'taxonomies'          => array_values( get_taxonomies( array( 'public' => true ) ) ),
			'mcp_in_sitemap'      => in_array( AuditLog::TYPE, $included, true ),
		);
	}

	/** @return array<string, mixed> */
	public function settings(): array {
		$result = array();
		foreach ( self::SETTINGS as $group => $allow ) {
			$result[ $group ] = array_intersect_key( (array) get_option( $group, array() ), array_flip( $allow ) );
		}
		return $result;
	}

	/**
	 * @param array<string, mixed> $args Settings patch.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	public function update_settings( array $args, array $identity ): array|WP_Error {
		$group = $args['group'];
		$allow = self::SETTINGS[ $group ] ?? array();
		if ( ! $allow || ! current_user_can( 'manage_options' ) || ! $this->adapter instanceof YoastAdapter || array_diff( array_keys( $args['patch'] ), $allow ) ) {
			return new WP_Error( 'forbidden', 'تغییر این تنظیمات مجاز نیست.' );
		}
		$patch = array();
		foreach ( $args['patch'] as $key => $value ) {
			$boolean = in_array( $key, array( 'noindex-tax-post_tag', 'disable-author', 'noindex-author-wpseo', 'breadcrumbs-enable' ), true );
			if ( $boolean ? ! is_bool( $value ) : ! is_string( $value ) ) {
				return new WP_Error( 'invalid_value', 'نوع مقدار تنظیمات معتبر نیست.', $key );
			}
			$patch[ $key ] = $boolean ? $value : sanitize_text_field( $value );
		}
		return Store::lock(
			$group,
			function () use ( $group, $patch, $identity, $args ) {
				$before = (array) get_option( $group, array() );
				$check  = $this->confirmations->check(
					$identity,
					'yoast_settings_update',
					$args,
					array(
						'summary_fa' => 'تنظیمات عمومی Yoast تغییر می‌کند.',
						'diff'       => array(
							'before' => array_intersect_key( $before, $patch ),
							'after'  => $patch,
						),
					),
					hash( 'sha256', (string) wp_json_encode( array_intersect_key( $before, $patch ) ) )
				);
				if ( true !== $check ) {
					return $check;
				}
				$after = array_replace( $before, $patch );
				if ( $after !== $before && ! update_option( $group, $after ) ) {
					return new WP_Error( 'write_failed', 'تنظیمات ذخیره نشد.' );
				}
				return array(
					'applied'  => true,
					'settings' => array_intersect_key( $after, $patch ),
				);
			}
		);
	}

	/**
	 * @param array<string, mixed> $args Posts to reindex.
	 * @return array<string, mixed>|WP_Error
	 */
	public function reindex( array $args ): array|WP_Error {
		foreach ( $args['ids'] as $id ) {
			if ( ! Content::post( array( 'id' => $id ) ) || ! current_user_can( 'edit_post', $id ) ) {
				return new WP_Error( 'forbidden', 'بازسازی ایندکس این محتوا مجاز نیست.' );
			}
		}
		if ( empty( $args['dry_run'] ) ) {
			foreach ( $args['ids'] as $id ) {
				$this->adapter->refresh( $id );
			}
		}
		return array(
			'applied' => empty( $args['dry_run'] ),
			'ids'     => $args['ids'],
		);
	}

	/**
	 * @param array<string, mixed> $args URLs to classify.
	 * @return array<string, mixed>
	 */
	public function canonical( array $args ): array {
		$issues = array();
		$home   = wp_parse_url( home_url() );
		$host   = strtolower( $home['host'] ?? '' );
		foreach ( $args['urls'] ?? array( home_url( '/chat?tpl=example' ), home_url() ) as $url ) {
			$parts     = wp_parse_url( $url );
			$path      = $parts['path'] ?? '/';
			$id        = Content::url_id( $url );
			$post      = $id ? get_post( $id ) : null;
			$hostname  = strtolower( $parts['host'] ?? $host );
			$app       = '/chat' === $path || str_starts_with( $path, '/chat/' );
			$foreign   = preg_replace( '/^www\./', '', $host ) !== preg_replace( '/^www\./', '', $hostname );
			$stored    = $post && Content::readable( $post ) ? (string) get_post_meta( $id, '_yoast_wpseo_canonical', true ) : '';
			$canonical = '' !== $stored ? $stored : ( $post && Content::readable( $post ) ? get_permalink( $id ) : '' );
			$changes   = array();
			if ( ! $foreign && ( $hostname !== $host || ( $parts['scheme'] ?? $home['scheme'] ?? '' ) !== ( $home['scheme'] ?? '' ) ) ) {
				$changes[] = array(
					'layer'  => 'server/Cloudflare',
					'fix_fa' => 'میزبان و پروتکل را با تغییر مسیر ۳۰۱ یکسان کنید.',
				);
			}
			if ( ! $foreign && $app ) {
				$changes[] = array(
					'layer'  => 'Next.js',
					'fix_fa' => 'canonical و سیاست پارامتر tpl را در اپ تعریف کنید.',
				);
			} elseif ( ! $foreign && ( isset( $parts['query'] ) || (string) wp_parse_url( (string) $canonical, PHP_URL_PATH ) !== $path ) && $canonical ) {
				$changes[] = array(
					'layer'  => 'WordPress/Yoast',
					'fix_fa' => 'نسخهٔ پیوند یکتا را canonical کنید و پارامترهای غیرمحتوایی را در canonical نیاورید.',
				);
			}
			$issues[] = array(
				'url'            => $url,
				'local'          => ! $foreign,
				'changes'        => $changes,
				'canonical'      => $canonical,
				'query'          => isset( $parts['query'] ),
				'trailing_slash' => str_ends_with( $path, '/' ),
			);
		}
		return array( 'items' => $issues );
	}
}
