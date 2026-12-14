<?php
/** Generate optimized assets while preserving the original attachment.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\Store;
use WP_Error;

final class ImageOptimizer {
	public function __construct( private Confirmations $confirmations ) {}

	public function register( Registry $registry ): void {
		$registry->add(
			'image_optimize',
			'بهینه‌سازی تصویر',
			'media',
			array( $this, 'optimize' ),
			array(
				'id'      => array(
					'type'    => 'integer',
					'minimum' => 1,
				),
				'width'   => array(
					'type'    => 'integer',
					'minimum' => 100,
					'maximum' => 4096,
				),
				'quality' => array(
					'type'    => 'integer',
					'minimum' => 50,
					'maximum' => 95,
				),
			),
			array( 'id' ),
			true,
			true
		);
	}

	/**
	 * @param array<string, mixed> $args Resize controls.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	public function optimize( array $args, array $identity ): array|WP_Error {
		$id = (int) $args['id'];
		if ( ! current_user_can( 'upload_files' ) || ! current_user_can( 'edit_post', $id ) || ! wp_attachment_is_image( $id ) ) {
			return new WP_Error( 'forbidden', 'بهینه‌سازی این تصویر مجاز نیست.' );
		}
		return Store::lock(
			'post_' . $id,
			function () use ( $args, $identity, $id ) {
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$file    = get_attached_file( $id, true );
				$uploads = wp_get_upload_dir();
				$path    = $file ? realpath( $file ) : false;
				$base    = realpath( $uploads['basedir'] );
				if ( ! $path || ! $base || ! str_starts_with( wp_normalize_path( $path ), trailingslashit( wp_normalize_path( $base ) ) ) || ! is_file( $path ) ) {
					return new WP_Error( 'invalid_image', 'فایل تصویر در پوشهٔ بارگذاری پیدا نشد.' );
				}
				$state  = (string) hash_file( 'sha256', $path );
				$before = wp_filesize( $path );
				$check  = $this->confirmations->check(
					$identity,
					'image_optimize',
					$args,
					array(
						'id'         => $id,
						'summary_fa' => 'نسخهٔ WebP ساخته می‌شود و اصل تصویر حفظ می‌شود.',
						'diff'       => array(
							'bytes_before' => $before,
							'width'        => $args['width'] ?? 1920,
							'quality'      => $args['quality'] ?? 82,
						),
					),
					$state
				);
				if ( true !== $check ) {
					return $check;
				}
				$editor = wp_get_image_editor( $path );
				if ( is_wp_error( $editor ) ) {
					return $editor;
				}
				$width = (int) ( $args['width'] ?? 1920 );
				$size  = $editor->get_size();
				if ( max( $size['width'], $size['height'] ) > $width ) {
					$resized = $editor->resize( $width, $width, false );
					if ( is_wp_error( $resized ) ) {
						return $resized;
					}
				}
				$editor->set_quality( (int) ( $args['quality'] ?? 82 ) );
				$old_meta = wp_get_attachment_metadata( $id );
				$saved    = $editor->save( dirname( $path ) . '/' . wp_unique_filename( dirname( $path ), pathinfo( $path, PATHINFO_FILENAME ) . '-optimized.webp' ), 'image/webp' );
				if ( is_wp_error( $saved ) ) {
					return $saved;
				}
				$optimized = wp_normalize_path( $saved['path'] );
				$backup    = array(
					'file'     => $file,
					'metadata' => $old_meta,
					'mime'     => get_post_mime_type( $id ),
					'sha256'   => $state,
				);
				if ( ! add_post_meta( $id, '_appgpt_mcp_image_backup', wp_slash( $backup ) ) ) {
					return new WP_Error( 'backup_failed', 'فرادادهٔ نسخهٔ اصلی ذخیره نشد.' );
				}
				add_filter( 'big_image_size_threshold', '__return_false' );
				try {
					$metadata = wp_generate_attachment_metadata( $id, $optimized );
				} finally {
					remove_filter( 'big_image_size_threshold', '__return_false' );
				}
				$updated_file = update_attached_file( $id, $optimized ) ||
					wp_normalize_path( $optimized ) === wp_normalize_path( (string) get_attached_file( $id, true ) );
				$changed      = wp_update_post(
					array(
						'ID'             => $id,
						'post_mime_type' => 'image/webp',
					),
					true
				);
				if ( ! $metadata || ! $updated_file || is_wp_error( $changed ) ||
					( wp_get_attachment_metadata( $id, true ) !== $metadata && ! wp_update_attachment_metadata( $id, $metadata ) ) ) {
					update_attached_file( $id, wp_normalize_path( $path ) );
					wp_update_post(
						array(
							'ID'             => $id,
							'post_mime_type' => $backup['mime'],
						)
					);
					if ( is_array( $old_meta ) ) {
						wp_update_attachment_metadata( $id, $old_meta );
					} else {
						delete_post_meta( $id, '_wp_attachment_metadata' );
					}
					return new WP_Error( 'image_failed', 'فرادادهٔ تصویر به وضعیت قبلی بازگردانده شد.' );
				}
				return array(
					'applied'      => true,
					'id'           => $id,
					'bytes_before' => $before,
					'bytes_after'  => wp_filesize( $optimized ),
					'url'          => wp_get_attachment_url( $id ),
				);
			}
		);
	}
}
