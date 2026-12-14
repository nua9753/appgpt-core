<?php
/** Site tools, resources and prompts.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Safety\AuditLog;
use AppGPT\Core\Mcp\Safety\Store;
use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Plugin;
use AppGPT\Core\Seo\Adapter;
use WP_Error;

final class SiteTools {
	public const GUIDELINES = 'عنوان بدون دونقطه؛ فقط یک H1 و بدون برند به‌جز صفحهٔ اصلی و دربارهٔ ما. انکر لینک داخلی، کلمهٔ کلیدی مقصد باشد و مقصد منتشر شده باشد. طراحی وبلاگ و خبر متعلق به قالب است. صفحهٔ اصلی بدون تأیید صریح جایگزین نشود. قیمت‌ها فقط در اپ مدیریت می‌شوند. هر دستیار تازه یک خبر فارسی در /news داشته باشد. نام برند در سئو «اپ جی‌پی‌تی» است.';

	public function __construct( private Manager $pages, private Adapter $seo, private AuditLog $audit, private string $root ) {}

	public static function guidelines(): string {
		return (string) get_option( 'appgpt_mcp_guidelines', self::GUIDELINES );
	}

	public function register( Registry $registry ): void {
		$registry->add( 'site_info', 'مشخصات سایت', 'read', array( $this, 'info' ) );
		$registry->add( 'site_guidelines', 'قوانین سایت', 'read', static fn(): array => array( 'guidelines' => self::guidelines() ) );
		$registry->add(
			'whoami',
			'اتصال فعال',
			'read',
			static fn( array $args, array $identity ): array => array(
				'user'    => wp_get_current_user()->display_name,
				'scopes'  => $identity['scopes'],
				'type'    => $identity['type'],
				'expires' => gmdate( DATE_ATOM, $identity['expires'] ),
			)
		);
		$registry->add( 'site_health', 'سلامت سایت', 'read', array( $this, 'health' ) );
		$registry->add( 'resolve_url', 'تشخیص نشانی', 'read', array( $this, 'resolve' ), array( 'url' => Registry::field( 'string' ) ), array( 'url' ) );
		$registry->add( 'list_post_types', 'انواع محتوا', 'read', array( $this, 'types' ) );
		$registry->add(
			'audit_log_read',
			'گزارش عملیات',
			'read',
			function ( array $args ): array {
				$search = trim( ( $args['tool'] ?? '' ) . ' ' . ( $args['result'] ?? '' ) );
				$page   = (int) ( $args['cursor'] ?? 1 );
				$rows   = $this->audit->rows( $page, current_user_can( 'manage_options' ) ? 0 : get_current_user_id(), $search, $args['after'] ?? '' );
				return array(
					'rows'        => $rows,
					'next_cursor' => 25 === count( $rows ) ? $page + 1 : null,
				);
			},
			array(
				'cursor' => Registry::field( 'integer' ),
				'tool'   => Registry::field( 'string' ),
				'result' => Registry::field( 'string' ),
				'after'  => Registry::field( 'string' ),
			)
		);
		$registry->add(
			'confirmations_pending',
			'تأییدهای در انتظار',
			'read',
			static function ( array $args, array $identity ): array {
				$pending = array();
				foreach ( Store::read( 'confirmations' ) as $row ) {
					if ( $row['owner'] === $identity['credential'] && $row['expires'] > time() ) {
						$pending[] = array(
							'tool'    => $row['tool'],
							'expires' => gmdate( DATE_ATOM, $row['expires'] ),
						);
					}
				}
				return array( 'pending' => $pending );
			}
		);
		$registry->add( 'ping', 'آزمون اتصال', 'read', static fn(): array => array( 'ok' => true ) );
	}

	/** @return array<string, mixed> */
	public function info(): array {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$plugins = array();
		foreach ( get_plugins() as $file => $plugin ) {
			if ( is_plugin_active( $file ) ) {
				$plugins[] = array(
					'name'    => $plugin['Name'],
					'version' => $plugin['Version'],
				);
			}
		}
		$theme = wp_get_theme();
		return array(
			'name'           => get_bloginfo( 'name' ),
			'url'            => home_url(),
			'language'       => get_locale(),
			'timezone'       => wp_timezone_string(),
			'wordpress'      => get_bloginfo( 'version' ),
			'php'            => PHP_VERSION,
			'mysql'          => $wpdb->db_version(),
			'plugin_version' => Plugin::VERSION,
			'theme'          => array(
				'name'    => $theme->get( 'Name' ),
				'version' => $theme->get( 'Version' ),
			),
			'plugins'        => $plugins,
			'seo_provider'   => $this->seo->label(),
			'front_page'     => (int) get_option( 'page_on_front' ),
			'page_for_posts' => (int) get_option( 'page_for_posts' ),
			'permalinks'     => get_option( 'permalink_structure' ),
			'debug'          => WP_DEBUG,
			'object_cache'   => wp_using_ext_object_cache(),
			'page_cache'     => defined( 'WP_CACHE' ) && WP_CACHE,
		);
	}

	/** @return array<string, mixed>|WP_Error */
	public function health(): array|WP_Error {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'forbidden', 'دیدن سلامت سایت به مجوز مدیریت نیاز دارد.' );
		}
		require_once ABSPATH . 'wp-admin/includes/update.php';
		$health = get_site_transient( 'health-check-site-status-result' );
		return array(
			'cron_overdue'   => count( wp_get_ready_cron_jobs() ),
			'autoload_bytes' => array_sum( array_map( 'strlen', wp_load_alloptions() ) ),
			'revisions'      => (int) ( wp_count_posts( 'revision' )->inherit ?? 0 ),
			'updates'        => wp_get_update_data()['counts'],
			'site_health'    => is_string( $health ) ? json_decode( $health, true ) : $health,
		);
	}

	/**
	 * @param array<string, mixed> $args URL selector.
	 * @return array<string, mixed>
	 */
	public function resolve( array $args ): array {
		$path = trim( (string) wp_parse_url( $args['url'], PHP_URL_PATH ), '/' );
		if ( 'chat' === $path || str_starts_with( $path, 'chat/' ) || in_array( $path, array( 'pricing', 'models', 'contact', 'terms', 'help', 'video' ), true ) ) {
			return array(
				'type'   => 'app-route',
				'status' => 200,
			);
		}
		$id   = Content::url_id( $args['url'] );
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || ! Content::readable( $post ) ) {
			return array(
				'type'   => '404',
				'status' => 404,
			);
		}
		$canonical = (string) get_post_meta( $id, '_yoast_wpseo_canonical', true );
		return array(
			'type'      => $post->post_type,
			'id'        => $post->ID,
			'status'    => 'publish' === $post->post_status ? 200 : 404,
			'canonical' => '' !== $canonical ? $canonical : get_permalink( $id ),
			'managed'   => null !== $this->pages->active_definition( $post ),
		);
	}

	/** @return array<string, mixed> */
	public function types(): array {
		$types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			$types[] = array(
				'name'     => $type->name,
				'label'    => $type->label,
				'taxonomy' => get_object_taxonomies( $type->name ),
				'counts'   => wp_count_posts( $type->name, 'readable' ),
			);
		}
		return array( 'types' => $types );
	}

	/** @return list<array<string, string>> */
	public function resources(): array {
		return array(
			array(
				'uri'      => 'appgpt://registry',
				'name'     => 'Managed pages',
				'mimeType' => 'application/json',
			),
			array(
				'uri'      => 'appgpt://guidelines',
				'name'     => 'Site guidelines',
				'mimeType' => 'text/plain',
			),
		);
	}

	/** @return list<array<string, string>> */
	public function templates(): array {
		return array(
			array(
				'uriTemplate' => 'appgpt://template/{key}',
				'name'        => 'Page template',
				'mimeType'    => 'text/html',
			),
			array(
				'uriTemplate' => 'appgpt://page/{id}',
				'name'        => 'Raw page content',
				'mimeType'    => 'text/html',
			),
		);
	}

	/** @return array<string, string>|null */
	public function resource( string $uri ): ?array {
		$type = 'text/html';
		if ( 'appgpt://guidelines' === $uri ) {
			$text = self::guidelines();
			$type = 'text/plain';
		} elseif ( 'appgpt://registry' === $uri ) {
			$type = 'application/json';
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bundled read-only data.
			$text = (string) file_get_contents( $this->root . 'src/Pages/registry.json' );
		} elseif ( preg_match( '~^appgpt://template/([a-z0-9-]+)$~D', $uri, $match ) && $this->pages->definition( $match[1] ) ) {
			$text = $this->pages->template( $match[1] );
		} elseif ( preg_match( '~^appgpt://page/([0-9]+)$~D', $uri, $match ) ) {
			$post = Content::post( array( 'id' => (int) $match[1] ) );
			if ( ! $post || ! Content::readable( $post ) ) {
				return null;
			}
			$text = $post->post_content;
		} else {
			return null;
		}
		return array(
			'uri'      => $uri,
			'mimeType' => $type,
			'text'     => $text,
		);
	}

	/** @return list<array<string, mixed>> */
	public function prompts(): array {
		return array(
			array(
				'name'      => 'audit_page',
				'arguments' => array(
					array(
						'name'     => 'url',
						'required' => true,
					),
				),
			),
			array(
				'name'      => 'new_news_post',
				'arguments' => array(
					array(
						'name'     => 'topic',
						'required' => true,
					),
					array(
						'name'     => 'source',
						'required' => true,
					),
				),
			),
			array( 'name' => 'fix_canonical_duplicates' ),
		);
	}

	/**
	 * @param array<string, mixed> $args Prompt arguments.
	 * @return array<string, mixed>|null
	 */
	public function prompt( string $name, array $args ): ?array {
		$text = match ( $name ) {
			'audit_page' => is_string( $args['url'] ?? null ) ? 'صفحه را بررسی و پیشنهادها را گزارش کن. ' . $args['url'] : '',
			'new_news_post' => is_string( $args['topic'] ?? null ) && is_string( $args['source'] ?? null ) ? 'با این موضوع و منبع یک خبر فارسی پیش‌نویس کن. ' . $args['topic'] . ' ' . $args['source'] : '',
			'fix_canonical_duplicates' => 'نشانی‌های تکراری را بررسی و اصلاح پیشنهادی را برای هر لایه گزارش کن.',
			default => '',
		};
		return '' === $text ? null : array(
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => array(
						'type' => 'text',
						'text' => $text,
					),
				),
			),
		);
	}
}
