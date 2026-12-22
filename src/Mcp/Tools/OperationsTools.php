<?php
/** Site maintenance through bounded WordPress APIs.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\Store;
use WP_Comment;
use WP_Error;
use WP_Post;

final class OperationsTools {
	private const OPTIONS       = array( 'blogname', 'blogdescription', 'permalink_structure', 'show_on_front', 'page_on_front', 'page_for_posts', 'posts_per_page', 'default_comment_status', 'timezone_string', 'blog_public' );
	private const WRITABLE      = array( 'blogdescription', 'default_comment_status', 'posts_per_page', 'show_on_front', 'page_on_front', 'blog_public' );
	private const DISCUSSION    = array( 'default_comment_status', 'comment_moderation', 'comment_previously_approved', 'comment_registration', 'close_comments_for_old_posts', 'close_comments_days_old' );
	private const CACHE_PLUGINS = array( 'litespeed-cache/litespeed-cache.php', 'wp-rocket/wp-rocket.php', 'w3-total-cache/w3-total-cache.php', 'wp-super-cache/wp-cache.php' );

	public function __construct( private Confirmations $confirmations ) {}

	public function register( Registry $registry ): void {
		$string = Registry::field( 'string' );
		$int    = Registry::field( 'integer' );
		$object = Registry::field( 'object' );
		$ids    = array(
			'type'     => 'array',
			'maxItems' => 200,
			'items'    => array(
				'type'    => 'integer',
				'minimum' => 1,
			),
		);
		$reads  = array(
			'cache_status'         => array( 'وضعیت کش', 'cache_status', array(), array() ),
			'perf_audit'           => array( 'ممیزی کارایی', 'perf_audit', array( 'url' => $string ), array() ),
			'cron_list'            => array( 'زمان‌بندی وردپرس', 'cron_list', array(), array() ),
			'comments_list'        => array(
				'فهرست دیدگاه‌ها',
				'comments_list',
				array(
					'status' => $string,
					'post'   => $int,
					'cursor' => $int,
				),
				array(),
			),
			'comment_settings_get' => array( 'تنظیمات دیدگاه', 'comments_settings', array(), array() ),
			'option_get'           => array( 'خواندن تنظیم وردپرس', 'option_get', array( 'name' => $string ), array( 'name' ) ),
			'plugins_list'         => array( 'فهرست افزونه‌ها', 'plugins_list', array(), array() ),
			'updates_available'    => array( 'به‌روزرسانی‌ها', 'updates', array(), array() ),
			'wpcode_snippets_list' => array( 'فهرست قطعه‌های WPCode', 'snippets', array(), array() ),
			'users_list'           => array( 'فهرست نویسندگان', 'users', array( 'cursor' => $int ), array() ),
		);
		foreach ( $reads as $name => $tool ) {
			$registry->add( $name, $tool[0], 'read', array( $this, $tool[1] ), $tool[2], $tool[3] );
		}
		$writes = array(
			'cache_purge'             => array(
				array(
					'scope' => array(
						'type' => 'string',
						'enum' => array( 'all', 'url', 'post' ),
					),
					'url'   => $string,
					'post'  => $int,
				),
				array( 'scope' ),
			),
			'db_cleanup'              => array(
				array(
					'keep_revisions' => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100,
					),
				),
				array(),
			),
			'cron_run'                => array( array( 'hook' => $string ), array( 'hook' ) ),
			'comments_moderate'       => array(
				array(
					'ids'    => $ids,
					'action' => array(
						'type' => 'string',
						'enum' => array( 'approve', 'spam', 'trash' ),
					),
				),
				array( 'ids', 'action' ),
			),
			'comment_settings_update' => array( array( 'settings' => $object ), array( 'settings' ) ),
			'option_update'           => array(
				array(
					'name'     => $string,
					'settings' => $object,
				),
				array( 'name', 'settings' ),
			),
			'plugin_toggle'           => array(
				array(
					'plugin' => $string,
					'active' => Registry::field( 'boolean' ),
				),
				array( 'plugin', 'active' ),
			),
		);
		foreach ( $writes as $name => $tool ) {
			$registry->add( $name, 'عملیات مدیریت وردپرس', 'site_admin', fn ( array $args, array $identity ) => $this->mutate( $name, $args, $identity ), $tool[0], $tool[1], true, true );
		}
		add_action( 'transition_post_status', array( $this, 'published' ), 20, 3 );
		add_action( 'appgpt_mcp_managed_rebuilt', array( $this, 'rebuild_purge' ) );
	}

	private function forbidden(): WP_Error {
		return new WP_Error( 'forbidden', 'مجوز انجام این عملیات وجود ندارد.' );
	}

	/** @return array<string, mixed>|WP_Error */
	public function cache_status(): array|WP_Error {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->forbidden();
		}
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$reply = wp_safe_remote_head(
			home_url( '/' ),
			array(
				'timeout'     => 3,
				'redirection' => 0,
			)
		);
		return array(
			'object_cache' => wp_using_ext_object_cache(),
			'plugins'      => array_values( array_filter( self::CACHE_PLUGINS, 'is_plugin_active' ) ),
			'headers'      => array(
				'cache-control'   => wp_remote_retrieve_header( $reply, 'cache-control' ),
				'cf-cache-status' => wp_remote_retrieve_header( $reply, 'cf-cache-status' ),
				'x-cache'         => wp_remote_retrieve_header( $reply, 'x-cache' ),
			),
		);
	}

	/**
	 * @param array<string, mixed> $args Optional public WordPress URL.
	 * @return array<string, mixed>|WP_Error
	 */
	public function perf_audit( array $args ): array|WP_Error {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->forbidden();
		}
		$sizes = array_map( 'strlen', wp_load_alloptions() );
		arsort( $sizes );
		$labeled = array_filter( $sizes, static fn ( string $name ): bool => ! preg_match( '/key|secret|token|password|salt|auth|nonce|license/i', $name ), ARRAY_FILTER_USE_KEY );
		$details = array(
			'autoload_bytes'     => array_sum( $sizes ),
			'largest_options'    => array_slice( $labeled, 0, 20, true ),
			'revisions'          => (int) ( wp_count_posts( 'revision' )->inherit ?? 0 ),
			'auto_drafts'        => (int) ( wp_count_posts( 'post' )->{'auto-draft'} ?? 0 ),
			'overdue'            => count( wp_get_ready_cron_jobs() ),
			'active_plugins'     => count( (array) get_option( 'active_plugins', array() ) ),
			'expired_transients' => $this->expired_transients(),
		);
		if ( ! empty( $args['url'] ) ) {
			$id = Content::url_id( $args['url'] );
			if ( ! $id || 'publish' !== get_post_status( $id ) ) {
				return new WP_Error( 'invalid_url', 'نشانی یک نوشتهٔ منتشرشده روی همین سایت لازم است.' );
			}
			$url             = (string) get_permalink( $id );
			$reply           = wp_safe_remote_get(
				$url,
				array(
					'redirection'         => 0,
					'timeout'             => 4,
					'limit_response_size' => 524288,
				)
			);
			$html            = wp_remote_retrieve_body( $reply );
			$assets          = $this->page_assets( $html, $url );
			$details['page'] = array(
				'url'        => $url,
				'status'     => wp_remote_retrieve_response_code( $reply ),
				'html_bytes' => strlen( $html ),
				'handles'    => array_values( array_unique( array_column( $assets, 'handle' ) ) ),
				'assets'     => $assets,
			);
		}
		return $details;
	}

	/** @return list<array{handle:string,bytes:?int}> */
	private function page_assets( string $html, string $url ): array {
		if ( '' === $html || ! class_exists( \DOMDocument::class ) ) {
			return array();
		}
		$document = new \DOMDocument();
		$document->loadHTML( '<meta charset="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
		$assets = array();
		foreach ( array(
			'script' => 'src',
			'link'   => 'href',
		) as $tag => $attribute ) {
			foreach ( $document->getElementsByTagName( $tag ) as $element ) {
				if ( 'link' === $tag && 'stylesheet' !== strtolower( $element->getAttribute( 'rel' ) ) ) {
					continue;
				}
				$source = $element->getAttribute( $attribute );
				if ( '' === $source || ! preg_match( '/^(.+)-(?:css|js)$/D', $element->getAttribute( 'id' ), $matches ) ) {
					continue;
				}
				$assets[] = array(
					'handle' => $matches[1],
					'bytes'  => $this->asset_size( $source, $url ),
				);
			}
		}
		return $assets;
	}

	private function asset_size( string $source, string $page ): ?int {
		$url   = \WP_Http::make_absolute_url( $source, $page );
		$asset = wp_parse_url( $url );
		$site  = wp_parse_url( site_url() );
		if ( ! $asset || ! $site || isset( $asset['user'] ) || isset( $asset['pass'] ) ||
			( $asset['scheme'] ?? '' ) !== ( $site['scheme'] ?? '' ) ||
			strtolower( $asset['host'] ?? '' ) !== strtolower( $site['host'] ?? '' ) ||
			( $asset['port'] ?? null ) !== ( $site['port'] ?? null ) ) {
			return null;
		}
		$path   = rawurldecode( $asset['path'] ?? '' );
		$prefix = trailingslashit( $site['path'] ?? '' );
		if ( ! str_starts_with( $path, $prefix ) || ! preg_match( '~\.(?:css|js|mjs)$~iD', $path ) || preg_match( '~[\\\\\x00-\x1f]|(?:^|/)\.{1,2}(?:/|$)~', $path ) ) {
			return null;
		}
		$file = realpath( ABSPATH . substr( $path, strlen( $prefix ) ) );
		$root = trailingslashit( wp_normalize_path( (string) realpath( ABSPATH ) ) );
		return $file && str_starts_with( wp_normalize_path( $file ), $root ) && is_file( $file ) ? wp_filesize( $file ) : null;
	}

	private function expired_transients(): int {
		global $wpdb;
		$prefix = $wpdb->esc_like( '_transient_timeout_' ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Snapshot of timeout rows, using a fixed prepared query.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d", $prefix, time() ) );
	}

	/** @return array<string, mixed>|WP_Error */
	public function cron_list(): array|WP_Error {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->forbidden();
		}
		$rows = array();
		foreach ( _get_cron_array() as $timestamp => $hooks ) {
			foreach ( $hooks as $hook => $events ) {
				$rows[] = array(
					'hook'  => $hook,
					'date'  => gmdate( DATE_ATOM, (int) $timestamp ),
					'count' => count( $events ),
				);
			}
			if ( count( $rows ) >= 100 ) {
				break;
			}
		}
		return array( 'items' => array_slice( $rows, 0, 100 ) );
	}

	/**
	 * @param array<string, mixed> $args Filters.
	 * @return array<string, mixed>|WP_Error
	 */
	public function comments_list( array $args ): array|WP_Error {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			return $this->forbidden();
		}
		$status = $args['status'] ?? 'approve';
		if ( ! in_array( $status, array( 'all', 'approve', 'hold', 'spam', 'trash' ), true ) ) {
			return new WP_Error( 'invalid_status', 'وضعیت دیدگاه معتبر نیست.' );
		}
		$offset   = max( 0, (int) ( $args['cursor'] ?? 0 ) );
		$comments = get_comments(
			array(
				'status'  => $status,
				'post_id' => (int) ( $args['post'] ?? 0 ),
				'number'  => 30,
				'offset'  => $offset,
			)
		);
		$items    = array();
		foreach ( $comments as $comment ) {
			if ( $comment instanceof WP_Comment && current_user_can( 'edit_post', $comment->comment_post_ID ) ) {
				$items[] = array(
					'id'      => (int) $comment->comment_ID,
					'post'    => (int) $comment->comment_post_ID,
					'status'  => $comment->comment_approved,
					'content' => wp_strip_all_tags( $comment->comment_content ),
					'date'    => mysql2date( DATE_ATOM, $comment->comment_date_gmt, false ),
				);
			}
		}
		return array(
			'items'       => $items,
			'next_cursor' => 30 === count( $comments ) ? $offset + 30 : null,
		);
	}

	/** @return array<string, mixed> */
	public function comments_settings(): array {
		return array( 'settings' => $this->options( self::DISCUSSION ) );
	}

	/**
	 * @param list<string> $names Allowed names.
	 * @return array<string, mixed>
	 */
	private function options( array $names ): array {
		$result = array();
		foreach ( $names as $name ) {
			$result[ $name ] = get_option( $name );
		}
		return $result;
	}

	/**
	 * @param array<string, mixed> $args Requested name.
	 * @return array<string, mixed>|WP_Error
	 */
	public function option_get( array $args ): array|WP_Error {
		$name = $args['name'];
		if ( in_array( $name, self::OPTIONS, true ) ) {
			return array( 'value' => get_option( $name ) );
		}
		$group = array_search(
			$name,
			array(
				'brand'    => 'appgpt_core_brand',
				'policy'   => 'appgpt_core_policy',
				'trend'    => 'appgpt_core_trend',
				'announce' => 'appgpt_core_announce',
			),
			true
		);
		if ( is_string( $group ) ) {
			return array( 'value' => ( new \AppGPT\Core\Settings\Settings() )->get( $group ) );
		}
		return new WP_Error( 'forbidden_option', 'خواندن این گزینه مجاز نیست.' );
	}

	/** @return array<string, mixed> */
	public function plugins_list(): array {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$update = get_site_transient( 'update_plugins' );
		$result = array();
		foreach ( get_plugins() as $file => $info ) {
			$result[] = array(
				'plugin'  => $file,
				'name'    => $info['Name'],
				'version' => $info['Version'],
				'active'  => is_plugin_active( $file ),
				'update'  => isset( $update->response[ $file ] ),
			);
		}
		return array( 'items' => $result );
	}

	/** @return array<string, mixed> */
	public function updates(): array {
		require_once ABSPATH . 'wp-admin/includes/update.php';
		return array( 'counts' => wp_get_update_data()['counts'] );
	}

	/** @return array<string, mixed>|WP_Error */
	public function snippets(): array|WP_Error {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->forbidden();
		}
		$items = array();
		foreach ( get_posts(
			array(
				'post_type'      => 'wpcode',
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 100,
			)
		) as $post ) {
			$items[] = array(
				'id'       => $post->ID,
				'title'    => $post->post_title,
				'active'   => 'publish' === $post->post_status,
				'location' => (string) get_post_meta( $post->ID, '_wpcode_auto_insert_location', true ),
			);
		}
		return array( 'items' => $items );
	}

	/**
	 * @param array<string, mixed> $args Pagination.
	 * @return array<string, mixed>|WP_Error
	 */
	public function users( array $args ): array|WP_Error {
		if ( ! current_user_can( 'list_users' ) ) {
			return $this->forbidden();
		}
		$offset = max( 0, (int) ( $args['cursor'] ?? 0 ) );
		$users  = get_users(
			array(
				'number'  => 30,
				'offset'  => $offset,
				'orderby' => 'ID',
			)
		);
		$items  = array();
		foreach ( $users as $user ) {
			$items[] = array(
				'login' => $user->user_login,
				'name'  => $user->display_name,
				'roles' => $user->roles,
				'posts' => (int) count_user_posts( $user->ID ),
			);
		}
		return array(
			'items'       => $items,
			'next_cursor' => 30 === count( $users ) ? $offset + 30 : null,
		);
	}

	/**
	 * @param array<string, mixed> $args Tool input.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	private function mutate( string $name, array $args, array $identity ): array|WP_Error {
		$cap = 'comments_moderate' === $name ? 'moderate_comments' : ( 'plugin_toggle' === $name ? 'activate_plugins' : 'manage_options' );
		if ( ! current_user_can( $cap ) ) {
			return $this->forbidden();
		}
		return Store::lock(
			'maintenance_' . $name,
			function () use ( $name, $args, $identity ) {
				$plan = $this->plan( $name, $args );
				if ( is_wp_error( $plan ) ) {
					return $plan;
				}
				$preview = array(
					'summary_fa' => 'تغییر تأییدشده در وردپرس اعمال می‌شود.',
					'diff'       => $plan,
				);
				$checked = $this->confirmations->check( $identity, $name, $args, $preview, hash( 'sha256', (string) wp_json_encode( $plan ) ) );
				return true === $checked ? $this->apply( $name, $args, $plan ) : $checked;
			}
		);
	}

	/**
	 * @param array<string, mixed> $args Tool input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function plan( string $name, array $args ): array|WP_Error {
		switch ( $name ) {
			case 'cache_purge':
				$url = '';
				if ( 'post' === $args['scope'] ) {
					$id  = (int) ( $args['post'] ?? 0 );
					$url = $id && current_user_can( 'edit_post', $id ) ? (string) get_permalink( $id ) : '';
				} elseif ( 'url' === $args['scope'] ) {
					$url = (string) ( $args['url'] ?? '' );
				}
				$parts = wp_parse_url( $url );
				$home  = wp_parse_url( home_url() );
				if ( 'all' !== $args['scope'] && ( ! $parts || isset( $parts['user'] ) || isset( $parts['pass'] ) ||
					( $parts['scheme'] ?? '' ) !== ( $home['scheme'] ?? '' ) || ( $parts['port'] ?? null ) !== ( $home['port'] ?? null ) ||
					( $parts['host'] ?? '' ) !== ( $home['host'] ?? '' ) ) ) {
					return new WP_Error( 'invalid_url', 'نشانی کش باید روی همین سایت باشد.' );
				}
				return array(
					'url'   => $url,
					'scope' => $args['scope'],
				);
			case 'comments_moderate':
				$before = array();
				foreach ( array_unique( $args['ids'] ) as $id ) {
					$item = get_comment( (int) $id );
					if ( ! $item || ! current_user_can( 'edit_comment', $id ) || ( 'trash' === $args['action'] && ! EMPTY_TRASH_DAYS ) ) {
						return $this->forbidden();
					}
					$before[] = array(
						'id'     => (int) $id,
						'status' => $item->comment_approved,
					);
				}
				return array(
					'comments' => $before,
					'action'   => $args['action'],
				);
			case 'option_update':
			case 'comment_settings_update':
				$patch = $args['settings'];
				$allow = 'option_update' === $name ? self::WRITABLE : self::DISCUSSION;
				if ( ! $patch || array_diff( array_keys( $patch ), $allow ) || ( 'option_update' === $name && array_keys( $patch ) !== array( $args['name'] ) ) ) {
					return $this->forbidden();
				}
				foreach ( $patch as $option => &$value ) {
					if ( in_array( $option, array( 'default_comment_status', 'show_on_front' ), true ) ) {
						$enums = 'show_on_front' === $option ? array( 'posts', 'page' ) : array( 'open', 'closed' );
						if ( ! in_array( $value, $enums, true ) ) {
							return new WP_Error( 'invalid_option', 'مقدار گزینه معتبر نیست.' );
						}
					} elseif ( 'blogdescription' === $option && is_string( $value ) ) {
						$value = sanitize_text_field( $value );
					} elseif ( is_bool( $value ) || ( is_int( $value ) && $value >= 0 ) ) {
						$value = (int) $value;
					} else {
						return new WP_Error( 'invalid_option', 'نوع مقدار معتبر نیست.' );
					}
					if ( 'page_on_front' === $option && $value && ( 'page' !== get_post_type( $value ) || 'publish' !== get_post_status( $value ) ) ) {
						return new WP_Error( 'invalid_page', 'صفحهٔ اصلی باید یک برگهٔ منتشرشده باشد.' );
					}
				}
				return array(
					'before' => $this->options( array_keys( $patch ) ),
					'after'  => $patch,
				);
			case 'plugin_toggle':
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
				$file = $args['plugin'];
				if ( is_multisite() || ! isset( get_plugins()[ $file ] ) || in_array( dirname( $file ), array( 'appgpt-core', 'appgpt-site-pages', 'wordpress-seo' ), true ) ) {
					return $this->forbidden();
				}
				return array(
					'plugin' => $file,
					'before' => is_plugin_active( $file ),
					'after'  => $args['active'],
				);
			case 'cron_run':
				foreach ( _get_cron_array() as $stamp => $hooks ) {
					if ( isset( $hooks[ $args['hook'] ] ) && has_action( $args['hook'] ) ) {
						$key = array_key_first( $hooks[ $args['hook'] ] );
						return array(
							'timestamp' => $stamp,
							'key'       => $key,
							'hook'      => $args['hook'],
						);
					}
				}
				return new WP_Error( 'missing_event', 'رویداد زمان‌بندی‌شده پیدا نشد.' );
			case 'db_cleanup':
				return $this->cleanup_plan( (int) ( $args['keep_revisions'] ?? 5 ) );
		}
		return $this->forbidden();
	}

	/** @return array<string, mixed> */
	private function cleanup_plan( int $keep ): array {
		$drafts    = get_posts(
			array(
				'post_type'      => Content::TYPES,
				'post_status'    => 'auto-draft',
				'fields'         => 'ids',
				'posts_per_page' => 100,
				'date_query'     => array( array( 'before' => '30 days ago' ) ),
			)
		);
		$spam      = get_comments(
			array(
				'status' => 'spam',
				'fields' => 'ids',
				'number' => 100,
			)
		);
		$revisions = array();
		foreach ( get_posts(
			array(
				'post_type'      => Content::TYPES,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 100,
			)
		) as $post ) {
			foreach ( array_slice( wp_get_post_revisions( $post->ID ), $keep ) as $revision ) {
				if ( ! get_metadata( 'post', $revision->ID, '_appgpt_core_saved_revision', true ) && count( $revisions ) < 100 ) {
					$revisions[] = $revision->ID;
				}
			}
		}
		return array(
			'drafts'             => $drafts,
			'spam'               => $spam,
			'revisions'          => $revisions,
			'expired_transients' => $this->expired_transients(),
		);
	}

	/**
	 * @param array<string, mixed> $args Tool input.
	 * @param array<string, mixed> $plan Confirmed state.
	 * @return array<string, mixed>|WP_Error
	 */
	private function apply( string $name, array $args, array $plan ): array|WP_Error {
		switch ( $name ) {
			case 'cache_purge':
				$this->purge( $plan['url'] );
				return array(
					'applied'    => true,
					'cloudflare' => Cloudflare::purge( $plan['url'] ),
				);
			case 'comments_moderate':
				$changed = array();
				foreach ( $plan['comments'] as $entry ) {
					$id = $entry['id'];
					if ( ( 'trash' === $args['action'] ? wp_trash_comment( $id ) : wp_set_comment_status( $id, $args['action'] ) ) ) {
						$changed[] = $id;
					}
				}
				return array(
					'applied' => (bool) $changed,
					'changed' => $changed,
				);
			case 'comment_settings_update':
			case 'option_update':
				foreach ( $plan['after'] as $option => $value ) {
					update_option( $option, $value );
				}
				break;
			case 'plugin_toggle':
				if ( $plan['after'] ) {
					$result = activate_plugin( $plan['plugin'] );
					if ( is_wp_error( $result ) ) {
						return $result;
					}
				} else {
					deactivate_plugins( $plan['plugin'] );
				}
				break;
			case 'cron_run':
				$events = _get_cron_array();
				$event  = $events[ $plan['timestamp'] ][ $plan['hook'] ][ $plan['key'] ] ?? null;
				if ( ! $event ) {
					return new WP_Error( 'missing_event', 'رویداد دیگر در صف نیست.' );
				}
				do_action_ref_array( $plan['hook'], $event['args'] );
				break;
			case 'db_cleanup':
				delete_expired_transients( true );
				if ( EMPTY_TRASH_DAYS ) {
					foreach ( $plan['drafts'] as $id ) {
						wp_trash_post( (int) $id );
					}
					foreach ( $plan['spam'] as $id ) {
						wp_trash_comment( (int) $id );
					}
					foreach ( $plan['revisions'] as $id ) {
						if ( ! get_metadata( 'post', $id, '_appgpt_core_saved_revision', true ) ) {
							wp_trash_post( $id );
						}
					}
				}
				break;
		}
		return array( 'applied' => true );
	}

	public function published( string $status, string $previous, WP_Post $post ): void {
		if ( 'publish' === $status && 'publish' !== $previous && in_array( $post->post_type, Content::TYPES, true ) && get_option( 'appgpt_mcp_auto_purge', true ) ) {
			$url = (string) get_permalink( $post );
			if ( '' !== $url ) {
				$this->purge( $url );
				Cloudflare::purge( $url );
			}
		}
	}

	public function rebuild_purge( int $id ): void {
		if ( ! get_option( 'appgpt_mcp_auto_purge', true ) || 'publish' !== get_post_status( $id ) ) {
			return;
		}
		$url = (string) get_permalink( $id );
		if ( '' !== $url ) {
			$this->purge( $url );
			Cloudflare::purge( $url );
		}
	}

	private function purge( string $url ): void {
		if ( '' === $url ) {
			wp_cache_flush();
			do_action( 'litespeed_purge_all' );
			foreach ( array( 'rocket_clean_domain', 'w3tc_flush_all', 'wp_cache_clear_cache' ) as $callback ) {
				$this->purge_callback( $callback, array() );
			}
		} else {
			do_action( 'litespeed_purge_url', $url );
			$this->purge_callback( 'rocket_clean_files', array( array( $url ) ) );
			$this->purge_callback( 'w3tc_flush_url', array( $url ) );
			$id = Content::url_id( $url );
			if ( $id ) {
				clean_post_cache( $id );
				$this->purge_callback( 'wp_cache_post_change', array( $id ) );
			}
		}
	}

	/** @param list<mixed> $args Arguments supported by the installed cache plugin. */
	private function purge_callback( string $callback, array $args ): void {
		if ( is_callable( $callback ) ) {
			$callback( ...$args );
		}
	}
}
