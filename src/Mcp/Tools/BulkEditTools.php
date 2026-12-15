<?php
/** Preview and apply bounded literal replacements.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\Store;
use AppGPT\Core\Pages\Manager;
use WP_Error;
use WP_Post;

final class BulkEditTools {
	public function __construct( private Confirmations $confirmations ) {}

	public function register( Registry $registry ): void {
		$fields   = array(
			'old_string' => array(
				'type'      => 'string',
				'minLength' => 1,
				'maxLength' => 5000,
			),
			'new_string' => array(
				'type'      => 'string',
				'maxLength' => 5000,
			),
			'post_type'  => array(
				'type' => 'string',
				'enum' => Content::TYPES,
			),
			'cursor'     => array(
				'type'    => 'integer',
				'minimum' => 1,
			),
		);
		$required = array( 'old_string', 'new_string' );
		$registry->add( 'search_replace_preview', 'پیش‌نمایش جایگزینی گروهی', 'read', fn ( array $args ) => $this->run( $args, array(), false ), $fields, $required );
		$registry->add( 'search_replace_apply', 'اجرای جایگزینی گروهی', 'publish', fn ( array $args, array $identity ) => $this->run( $args, $identity, true ), $fields, $required, true, true );
	}

	/**
	 * @param array<string, mixed> $args Replacement and cursor.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	private function run( array $args, array $identity, bool $write ): array|WP_Error {
		$page = (int) ( $args['cursor'] ?? 1 );
		// phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Fixed upper bound for a single bulk edit.
		$posts = get_posts(
			array(
				'post_type'      => $args['post_type'] ?? Content::TYPES,
				'post_status'    => array( 'draft', 'pending', 'publish' ),
				// phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Fixed bulk edit ceiling.
				'posts_per_page' => 200,
				'paged'          => $page,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		$changes = array();
		foreach ( $posts as $post ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) || (int) get_option( 'page_on_front' ) === $post->ID ) {
				continue;
			}
			$type = get_post_type_object( $post->post_type );
			if ( ! $type || ( 'publish' === $post->post_status && ! current_user_can( $type->cap->publish_posts ) ) ) {
				continue;
			}
			$count = substr_count( $post->post_content, $args['old_string'] );
			if ( $count ) {
				$changes[ $post->ID ] = array(
					'id'      => $post->ID,
					'matches' => $count,
					'hash'    => $this->state( $post ),
				);
			}
		}
		$preview = array(
			'summary_fa'  => 'جایگزینی متن در نوشته‌های مشخص‌شده.',
			'diff'        => array_values( $changes ),
			'next_cursor' => 200 === count( $posts ) ? $page + 1 : null,
		);
		if ( ! $write ) {
			return $preview;
		}
		$checked = $this->confirmations->check( $identity, 'search_replace_apply', $args, $preview, hash( 'sha256', (string) wp_json_encode( $changes ) ) );
		if ( true !== $checked ) {
			return $checked;
		}
		$updated = array();
		$skipped = array();
		foreach ( $changes as $id => $change ) {
			$result = Store::lock(
				'post_' . $id,
				function () use ( $id, $change, $args ): bool {
					clean_post_cache( $id );
					$post = get_post( $id );
					if ( ! $post || ! current_user_can( 'edit_post', $id ) || ! hash_equals( $change['hash'], $this->state( $post ) ) ) {
						return false;
					}
					$after = str_replace( $args['old_string'], $args['new_string'], $post->post_content );
					if ( is_wp_error( Content::validate_markup_edit( $post->post_content, $after ) ) ) {
						return false;
					}
					$revision = _wp_put_post_revision( $post );
					if ( ! $revision || is_wp_error( $revision ) || ! Manager::protect_snapshot( $revision ) ) {
						return false;
					}
					add_metadata( 'post', $revision, '_appgpt_mcp_reason', sanitize_text_field( $args['reason'] ), true );
					$result = wp_update_post(
						wp_slash(
							array(
								'ID'           => $id,
								'post_content' => $after,
							)
						),
						true
					);
					return ! is_wp_error( $result );
				}
			);
			if ( $result ) {
				$updated[] = $id;
			} else {
				$skipped[] = $id;
			}
		}
		return array(
			'applied'     => (bool) $updated,
			'changed'     => $updated,
			'skipped'     => $skipped,
			'next_cursor' => $preview['next_cursor'],
		);
	}

	private function state( WP_Post $post ): string {
		return hash( 'sha256', $post->post_status . "\0" . $post->post_modified_gmt . "\0" . $post->post_content );
	}
}
