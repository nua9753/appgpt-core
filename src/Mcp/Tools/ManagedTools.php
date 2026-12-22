<?php
/** Managed pages and plugin settings via the existing services.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\Store;
use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Seo\Adapter;
use AppGPT\Core\Settings\Settings;
use WP_Error;
use WP_Post;

final class ManagedTools {
	private const GROUPS = array( 'brand', 'policy', 'trend', 'announce' );

	public function __construct( private Manager $pages, private Settings $settings, private Adapter $seo, private Confirmations $confirmations ) {}

	public function register( Registry $registry ): void {
		$key   = array( 'key' => Registry::field( 'string' ) );
		$group = array(
			'group' => array(
				'type' => 'string',
				'enum' => self::GROUPS,
			),
		);
		$registry->add( 'managed_pages_list', 'برگه‌های مدیریت‌شده', 'read', array( $this, 'listing' ) );
		$registry->add( 'managed_page_get', 'جزئیات برگهٔ مدیریت‌شده', 'read', array( $this, 'get' ), $key, array( 'key' ) );
		$registry->add(
			'managed_page_action',
			'عملیات برگهٔ مدیریت‌شده',
			'content',
			array( $this, 'action' ),
			$key + array(
				'action'           => array(
					'type' => 'string',
					'enum' => array( 'activate', 'rebuild', 'publish', 'deactivate' ),
				),
				'allow_front_page' => Registry::field( 'boolean' ),
			),
			array( 'key', 'action' ),
			true,
			true
		);
		$registry->add( 'plugin_settings_get', 'تنظیمات افزونه', 'read', array( $this, 'get_settings' ), $group, array( 'group' ) );
		$registry->add( 'plugin_settings_save', 'ذخیرهٔ تنظیمات افزونه', 'publish', array( $this, 'save_settings' ), $group + array( 'settings' => Registry::field( 'object' ) ), array( 'group', 'settings' ), true, true );
	}

	/** @return array<string, mixed> */
	public function listing(): array {
		$rows = array();
		foreach ( $this->pages->rows() as $row ) {
			$definition = $this->pages->definition( $row['key'] );
			$rows[]     = $row + array(
				'description' => $definition['description'] ?? '',
				'keywords'    => $definition['keywords'] ?? array(),
			);
		}
		return array( 'pages' => $rows );
	}

	/**
	 * @param array<string, mixed> $args Managed page key.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get( array $args ): array|WP_Error {
		$key = $args['key'];
		foreach ( $this->listing()['pages'] as $row ) {
			if ( $row['key'] !== $key ) {
				continue;
			}
			$post     = $this->pages->find( $key );
			$text     = $post && Content::readable( $post ) ? $post->post_content : '';
			$template = $this->pages->template( $key );
			return $row + array(
				'content'   => substr( $text, 0, 18000 ),
				'template'  => substr( $template, 0, 18000 ),
				'diff'      => wp_text_diff( substr( $text, 0, 6000 ), substr( $template, 0, 6000 ) ),
				'truncated' => max( strlen( $text ), strlen( $template ) ) > 18000,
			);
		}
		return new WP_Error( 'not_found', 'برگه پیدا نشد.' );
	}

	/**
	 * @param array<string, mixed> $args Managed page operation.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	public function action( array $args, array $identity ): array|WP_Error {
		$key    = $args['key'];
		$action = $args['action'];
		if ( in_array( $key, array( 'blog', 'news' ), true ) || ( 'home' === $key && empty( $args['allow_front_page'] ) ) ) {
			return new WP_Error( 'forbidden_page', 'این برگه یا عملیات برای اتصال مجاز نیست.' );
		}
		$result = $this->pages->request(
			$key,
			$action,
			'',
			function ( ?WP_Post $post ) use ( $args, $identity, $key, $action ) {
				if ( $post ? ! current_user_can( 'edit_post', $post->ID ) : ! current_user_can( 'edit_pages' ) ) {
					return new WP_Error( 'forbidden', 'اجازهٔ ویرایش برگه وجود ندارد.' );
				}
				if ( $post && ( 'publish' === $post->post_status || (int) get_option( 'page_on_front' ) === $post->ID ) && ! in_array( 'publish', $identity['scopes'], true ) ) {
					return new WP_Error( 'insufficient_scope', 'مجوز انتشار برای برگهٔ عمومی لازم است.', 'publish' );
				}
				$checks = array();
				if ( 'publish' === $action && $post ) {
					$checks = Content::publish_checks( $post, $this->seo );
					if ( $checks['blocking'] ) {
						return new WP_Error( 'prepublish_failed', implode( ' ', $checks['blocking'] ) );
					}
				}
				$before = $post ? $post->post_content : '';
				$after  = in_array( $action, array( 'activate', 'rebuild' ), true ) ? $this->pages->template( $key ) : $before;
				return $this->confirmations->check(
					$identity,
					'managed_page_action',
					$args,
					array(
						'id'         => $post->ID ?? 0,
						'summary_fa' => 'عملیات ' . $action . ' روی برگهٔ ' . $key,
						'diff'       => wp_text_diff( substr( $before, 0, 6000 ), substr( $after, 0, 6000 ) ),
						'checks'     => $checks,
					),
					hash( 'sha256', (string) wp_json_encode( array( $post?->to_array(), $post ? $this->seo->read( $post->ID ) : array(), hash( 'sha256', $after ) ) ) )
				);
			}
		);
		if ( true !== $result ) {
			return $result;
		}
		$post = $this->pages->find( $key );
		if ( $post && 'rebuild' === $action ) {
			do_action( 'appgpt_mcp_managed_rebuilt', $post->ID );
		}
		return array(
			'applied' => true,
			'id'      => $post->ID ?? 0,
			'key'     => $key,
			'status'  => $post->post_status ?? '',
		);
	}

	/**
	 * @param array<string, mixed> $args Settings group.
	 * @return array<string, mixed>
	 */
	public function get_settings( array $args ): array {
		return array(
			'group'    => $args['group'],
			'fields'   => $this->settings->fields( $args['group'] ),
			'settings' => $this->settings->get( $args['group'] ),
		);
	}

	/**
	 * @param array<string, mixed> $args Settings mutation.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	public function save_settings( array $args, array $identity ): array|WP_Error {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'forbidden', 'مجوز ذخیرهٔ تنظیمات وجود ندارد.' );
		}
		$group = $args['group'];
		return Store::lock(
			'settings_' . $group,
			function () use ( $args, $identity, $group ) {
				$before = $this->settings->get( $group );
				$check  = $this->confirmations->check(
					$identity,
					'plugin_settings_save',
					$args,
					array(
						'summary_fa' => 'تنظیمات افزونه تغییر می‌کند.',
						'diff'       => array(
							'before' => $before,
							'after'  => $args['settings'],
						),
					),
					hash( 'sha256', (string) wp_json_encode( $before ) )
				);
				if ( true !== $check ) {
					return $check;
				}
				$result = $this->settings->save( $group, $args['settings'] );
				return is_wp_error( $result ) ? $result : array(
					'applied'  => true,
					'settings' => $result,
				);
			}
		);
	}
}
