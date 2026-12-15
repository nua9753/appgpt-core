<?php
/** Private audit records for MCP tool calls.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Safety;

use AppGPT\Core\Mcp\Auth\Guard;

final class AuditLog {
	public const TYPE = 'appgpt_mcp_log';

	public function register(): void {
		register_post_type(
			self::TYPE,
			array(
				'public'              => false,
				'show_ui'             => false,
				'exclude_from_search' => true,
				'rewrite'             => false,
				'query_var'           => false,
			)
		);
	}

	/**
	 * @param array<string, mixed> $identity Active credential.
	 * @param array<string, mixed> $args Tool input.
	 * @param array<string, mixed> $result Tool results.
	 */
	public function record( array $identity, string $tool, array $args, array $result, float $start ): void {
		$reason = sanitize_text_field( is_string( $args['reason'] ?? null ) ? $args['reason'] : '' );
		$reason = (string) preg_replace( '/agp_(?:live|at|rt)_[a-f0-9]{64}|c_[a-f0-9]{64}|\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/i', '[redacted]', $reason );
		$log    = array(
			't'            => gmdate( DATE_ATOM ),
			'user'         => $identity['user'],
			'client'       => $identity['type'],
			'tool'         => sanitize_key( $tool ),
			'args_hash'    => hash( 'sha256', (string) wp_json_encode( $args ) ),
			'args_summary' => array(
				'id'     => (int) ( $args['id'] ?? 0 ),
				'fields' => array_slice( array_map( 'sanitize_key', array_keys( $args ) ), 0, 20 ),
			),
			'reason'       => function_exists( 'mb_substr' ) ? mb_substr( $reason, 0, 300 ) : substr( $reason, 0, 300 ),
			'result'       => isset( $result['error'] ) ? 'error' : ( isset( $result['needs_confirmation'] ) ? 'needs_confirmation' : 'ok' ),
			'changed'      => ! empty( $result['applied'] ) && isset( $result['id'] ) ? array( (int) $result['id'] ) : array(),
			'ip'           => Guard::ip(),
			'ms'           => (int) ( ( microtime( true ) - $start ) * 1000 ),
		);
		wp_insert_post(
			wp_slash(
				array(
					'post_type'    => self::TYPE,
					'post_status'  => 'private',
					'post_title'   => $log['tool'] . ' ' . $log['result'],
					'post_author'  => $identity['user'],
					'post_content' => (string) wp_json_encode( $log, JSON_INVALID_UTF8_SUBSTITUTE ),
				)
			)
		);
	}

	/** @return list<array<string, mixed>> */
	public function rows( int $page = 1, int $user = 0, string $search = '', string $after = '' ): array {
		$args = array(
			'post_type'      => self::TYPE,
			'post_status'    => 'private',
			'posts_per_page' => 25,
			'paged'          => max( 1, $page ),
			's'              => $search,
		);
		if ( $user ) {
			$args['author'] = $user;
		}
		if ( '' !== $after ) {
			$args['date_query'] = array(
				array(
					'after'  => $after,
					'column' => 'post_date_gmt',
				),
			);
		}
		$rows = array();
		foreach ( get_posts( $args ) as $post ) {
			$row = json_decode( $post->post_content, true );
			if ( is_array( $row ) ) {
				$rows[] = $row;
			}
		}
		return $rows;
	}

	public function cleanup(): void {
		$base     = array(
			'post_type'      => self::TYPE,
			'post_status'    => 'private',
			'fields'         => 'ids',
			'posts_per_page' => 100,
		);
		$policies = array(
			array( 'date_query' => array( array( 'before' => '90 days ago' ) ) ),
			array( 'offset' => 20000 ),
		);
		foreach ( $policies as $policy ) {
			do {
				$ids     = get_posts(
					$base + $policy + array(
						'orderby' => array(
							'date' => 'DESC',
							'ID'   => 'DESC',
						),
					)
				);
				$removed = 0;
				foreach ( $ids as $id ) {
					// Retention applies exclusively to internal audit records.
					$removed += wp_delete_post( (int) $id ) ? 1 : 0;
				}
			} while ( $removed );
		}
	}
}
