<?php
/** Scoped attachment tools with bounded, validated uploads.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\Store;
use WP_Error;
use WP_Post;
use WP_Query;

final class MediaTools {
	private const MIMES = array(
		'jpg|jpeg' => 'image/jpeg',
		'png'      => 'image/png',
		'gif'      => 'image/gif',
		'webp'     => 'image/webp',
		'mp4'      => 'video/mp4',
		'mp3'      => 'audio/mpeg',
		'pdf'      => 'application/pdf',
	);

	public function __construct( private Confirmations $confirmations ) {}

	public function register( Registry $registry ): void {
		$string = Registry::field( 'string' );
		$int    = Registry::field( 'integer' );
		$bool   = Registry::field( 'boolean' );
		$list   = array(
			'search'     => $string,
			'mime'       => $string,
			'no_alt'     => $bool,
			'min_kb'     => $int,
			'unattached' => $bool,
			'cursor'     => $int,
		);
		$patch  = array(
			'alt'         => $string,
			'title'       => $string,
			'caption'     => $string,
			'description' => $string,
		);
		$input  = $patch + array(
			'filename'     => $string,
			'attach_to'    => $int,
			'convert_webp' => $bool,
		);
		$registry->add( 'media_list', 'فهرست رسانه', 'read', array( $this, 'listing' ), $list );
		$registry->add( 'media_get', 'جزئیات رسانه', 'read', array( $this, 'get' ), array( 'id' => $int ), array( 'id' ) );
		$registry->add( 'media_upload', 'بارگذاری رسانه', 'media', array( $this, 'upload' ), $input + array( 'data_base64' => $string ), array( 'filename', 'alt', 'data_base64' ), true );
		$registry->add( 'media_upload_from_url', 'بارگذاری رسانه از نشانی', 'media', array( $this, 'from_url' ), $input + array( 'url' => $string ), array( 'filename', 'alt', 'url' ), true );
		$registry->add( 'media_update', 'ویرایش مشخصات رسانه', 'media', fn( array $args, array $identity ) => $this->update( 'media_update', $args, $identity ), $patch + array( 'id' => $int ), array( 'id' ), true, true );
		$registry->add( 'media_trash', 'انتقال رسانه به زباله‌دان', 'media', fn( array $args, array $identity ) => $this->update( 'media_trash', $args, $identity ), array( 'id' => $int ), array( 'id' ), true, true );
		$registry->add( 'image_audit', 'ممیزی تصاویر', 'read', fn( array $args ) => $this->listing( $args, true ), $list );
	}

	private function readable( WP_Post $post ): bool {
		if ( current_user_can( 'edit_post', $post->ID ) ) {
			return true;
		}
		$parent = $post->post_parent ? get_post( $post->post_parent ) : null;
		return 'inherit' === $post->post_status && ( ! $parent || ( 'publish' === $parent->post_status && '' === $parent->post_password ) );
	}

	/** @return array<string, mixed> */
	private function row( WP_Post $post ): array {
		$meta  = wp_get_attachment_metadata( $post->ID );
		$meta  = is_array( $meta ) ? $meta : array();
		$sizes = array();
		foreach ( $meta['sizes'] ?? array() as $size => $item ) {
			$sizes[ $size ] = array_intersect_key( $item, array_flip( array( 'width', 'height', 'mime-type', 'filesize' ) ) );
		}
		return array(
			'id'     => $post->ID,
			'title'  => $post->post_title,
			'url'    => wp_get_attachment_url( $post->ID ),
			'mime'   => $post->post_mime_type,
			'bytes'  => (int) ( $meta['filesize'] ?? 0 ),
			'width'  => (int) ( $meta['width'] ?? 0 ),
			'height' => (int) ( $meta['height'] ?? 0 ),
			'alt'    => (string) get_post_meta( $post->ID, '_wp_attachment_image_alt', true ),
			'parent' => $post->post_parent,
			'sizes'  => $sizes,
		);
	}

	/**
	 * @param array<string, mixed> $args Attachment filters.
	 * @return array<string, mixed>
	 */
	public function listing( array $args, bool $audit = false ): array {
		$page    = max( 1, (int) ( $args['cursor'] ?? 1 ) );
		$filters = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 25,
			'paged'          => $page,
			's'              => $args['search'] ?? '',
			'post_mime_type' => $audit ? 'image' : ( $args['mime'] ?? '' ),
		);
		if ( ! empty( $args['unattached'] ) ) {
			$filters['post_parent'] = 0;
		}
		$query = new WP_Query( $filters );
		$rows  = array();
		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof WP_Post || ! $this->readable( $post ) ) {
				continue;
			}
			$row = $this->row( $post );
			if ( ( ! empty( $args['no_alt'] ) && '' !== $row['alt'] ) || $row['bytes'] < ( $args['min_kb'] ?? 0 ) * KB_IN_BYTES ) {
				continue;
			}
			if ( $audit ) {
				$row['issues'] = array_values(
					array_filter(
						array(
							'' === $row['alt'] ? 'missing_alt' : '',
							$row['bytes'] > 500 * KB_IN_BYTES ? 'large_file' : '',
							max( $row['width'], $row['height'] ) > 2560 ? 'large_dimensions' : '',
							'image/webp' !== $row['mime'] && ! in_array( 'image/webp', array_column( $row['sizes'], 'mime-type' ), true ) ? 'missing_webp' : '',
						)
					)
				);
			}
			$rows[] = $row;
		}
		return array(
			'items'       => $rows,
			'next_cursor' => $page < $query->max_num_pages ? $page + 1 : null,
		);
	}

	/**
	 * @param array<string, mixed> $args Attachment selector.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get( array $args ): array|WP_Error {
		$post = get_post( $args['id'] );
		if ( ! $post || 'attachment' !== $post->post_type || ! $this->readable( $post ) ) {
			return new WP_Error( 'not_found', 'رسانه در دسترس نیست.' );
		}
		$row                = $this->row( $post );
		$uses               = get_posts(
			array(
				'post_type'      => Content::TYPES,
				'posts_per_page' => 25,
				'meta_key'       => '_thumbnail_id',
				'meta_value'     => (string) $post->ID,
			)
		);
		$row['featured_in'] = array_values( array_map( static fn( WP_Post $item ): int => $item->ID, array_filter( $uses, array( Content::class, 'readable' ) ) ) );
		return $row + array(
			'caption'     => $post->post_excerpt,
			'description' => $post->post_content,
		);
	}

	private function limit(): int {
		return max( 1, min( 10, (int) get_option( 'appgpt_mcp_upload_mb', 10 ) ) ) * MB_IN_BYTES;
	}

	/** @param array<string, mixed> $args Upload request. */
	private function validate( array $args ): ?WP_Error {
		if ( ! current_user_can( 'upload_files' ) || ( ! empty( $args['attach_to'] ) && ! current_user_can( 'edit_post', $args['attach_to'] ) ) ) {
			return new WP_Error( 'forbidden', 'اجازهٔ بارگذاری رسانه وجود ندارد.' );
		}
		if ( ! preg_match( '/\p{Arabic}/u', sanitize_text_field( $args['alt'] ) ) ) {
			return new WP_Error( 'invalid_alt', 'متن جایگزین فارسی لازم است.' );
		}
		return null;
	}

	/**
	 * @param array<string, mixed> $args Base64 upload.
	 * @return array<string, mixed>|WP_Error
	 */
	public function upload( array $args ): array|WP_Error {
		if ( strlen( $args['data_base64'] ) > (int) ceil( $this->limit() / 3 ) * 4 ) {
			return new WP_Error( 'upload_limit', 'فایل بیش از حد بزرگ است.' );
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decode media bytes for MIME validation.
		$data = base64_decode( $args['data_base64'], true );
		return false === $data ? new WP_Error( 'invalid_base64', 'دادهٔ فایل معتبر نیست.' ) : $this->save( $args, $data );
	}

	/**
	 * @param array<string, mixed> $args Remote upload.
	 * @return array<string, mixed>|WP_Error
	 */
	public function from_url( array $args ): array|WP_Error {
		$error = $this->validate( $args );
		if ( $error ) {
			return $error;
		}
		$source = (string) $args['url'];
		$url    = wp_parse_url( $source );
		if ( ! get_option( 'appgpt_mcp_remote_upload' ) || ! $url || 'https' !== ( $url['scheme'] ?? '' ) || isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['port'] ) ||
			! in_array( strtolower( $url['host'] ?? '' ), (array) get_option( 'appgpt_mcp_media_hosts', array() ), true ) || ! wp_http_validate_url( $source ) ) {
			return new WP_Error( 'remote_upload_disabled', 'این میزبان برای بارگذاری مجاز نیست.' );
		}
		if ( ! empty( $args['dry_run'] ) ) {
			return array(
				'applied' => false,
				'diff'    => array(
					'upload' => $args['filename'],
					'host'   => $url['host'],
				),
			);
		}
		$response = wp_safe_remote_get(
			$source,
			array(
				'timeout'             => 5,
				'redirection'         => 0,
				'limit_response_size' => $this->limit() + 1,
			)
		);
		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'remote_upload_failed', 'دریافت فایل انجام نشد.' );
		}
		return $this->save( $args, wp_remote_retrieve_body( $response ) );
	}

	/**
	 * @param array<string, mixed> $args Attachment metadata.
	 * @return array<string, mixed>|WP_Error
	 */
	private function save( array $args, string $data ): array|WP_Error {
		$error = $this->validate( $args );
		if ( $error ) {
			return $error;
		}
		if ( '' === $data || strlen( $data ) > $this->limit() || ! class_exists( \finfo::class ) ) {
			return new WP_Error( 'upload_limit', 'فایل خالی یا بیش از حد بزرگ است یا تشخیص نوع در دسترس نیست.' );
		}
		$file     = sanitize_file_name( $args['filename'] );
		$ext      = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
		$stem     = sanitize_title( pathinfo( $file, PATHINFO_FILENAME ) );
		$stem     = trim( (string) preg_replace( '/[^a-z0-9-]+/', '', remove_accents( $stem ) ), '-' );
		$basename = 'media-' . ( '' !== $stem ? $stem : substr( hash( 'sha256', $file ), 0, 12 ) );
		$name     = $basename . '.' . $ext;
		$expected = wp_check_filetype( $name, self::MIMES );
		$finfo    = new \finfo( FILEINFO_MIME_TYPE );
		$actual   = $finfo->buffer( $data );
		if ( ! $expected['type'] || $actual !== $expected['type'] || ! in_array( $actual, get_allowed_mime_types(), true ) ) {
			return new WP_Error( 'invalid_mime', 'نوع واقعی فایل مجاز نیست.' );
		}
		if ( str_starts_with( $actual, 'image/' ) ) {
			$image = @getimagesizefromstring( $data ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Untrusted image may be malformed.
			if ( ! $image || $actual !== $image['mime'] || $image[0] * $image[1] > 40000000 ) {
				return new WP_Error( 'invalid_image', 'تصویر خراب است یا ابعاد آن بیش از حد بزرگ است.' );
			}
		}
		if ( ! empty( $args['dry_run'] ) ) {
			return array(
				'applied' => false,
				'diff'    => array(
					'filename' => $name,
					'mime'     => $actual,
					'bytes'    => strlen( $data ),
				),
			);
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$tmp = wp_tempnam( $name );
		if ( ! $tmp ) {
			return new WP_Error( 'upload_failed', 'فایل موقت ساخته نشد.' );
		}
		try {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- This is a private temporary file.
			if ( strlen( $data ) !== file_put_contents( $tmp, $data ) ) {
				return new WP_Error( 'upload_failed', 'فایل موقت ذخیره نشد.' );
			}
			$type = wp_check_filetype_and_ext( $tmp, $name, self::MIMES );
			if ( $type['type'] !== $actual || ! empty( $type['proper_filename'] ) ) {
				return new WP_Error( 'invalid_mime', 'پسوند فایل با نوع واقعی سازگار نیست.' );
			}
			if ( ! empty( $args['convert_webp'] ) && in_array( $actual, array( 'image/jpeg', 'image/png' ), true ) ) {
				$editor = wp_get_image_editor( $tmp );
				if ( is_wp_error( $editor ) ) {
					return $editor;
				}
				$webp = $editor->save( $tmp . '.webp', 'image/webp' );
				if ( is_wp_error( $webp ) ) {
					return $webp;
				}
				wp_delete_file( $tmp );
				$tmp  = $webp['path'];
				$name = $basename . '.webp';
			}
			$id = media_handle_sideload(
				array(
					'name'     => $name,
					'tmp_name' => $tmp,
				),
				(int) ( $args['attach_to'] ?? 0 ),
				null,
				array(
					'post_title'   => sanitize_text_field( $args['title'] ?? pathinfo( $name, PATHINFO_FILENAME ) ),
					'post_excerpt' => wp_kses_post( $args['caption'] ?? '' ),
					'post_content' => wp_kses_post( $args['description'] ?? '' ),
					'post_name'    => pathinfo( $name, PATHINFO_FILENAME ),
				)
			);
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $args['alt'] ) );
			return array(
				'id'      => $id,
				'applied' => true,
				'url'     => wp_get_attachment_url( $id ),
			);
		} finally {
			if ( is_file( $tmp ) ) {
				wp_delete_file( $tmp );
			}
		}
	}

	/**
	 * @param array<string, mixed> $args Attachment update.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	private function update( string $name, array $args, array $identity ): array|WP_Error {
		$id = $args['id'];
		if ( $id < 1 ) {
			return new WP_Error( 'forbidden', 'ویرایش این رسانه مجاز نیست.' );
		}
		return Store::lock(
			'post_' . $id,
			function () use ( $id, $name, $args, $identity ) {
				$post = get_post( $id );
				if ( ! $post || 'attachment' !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( 'edit_post', $id ) ) {
					return new WP_Error( 'forbidden', 'ویرایش این رسانه مجاز نیست.' );
				}
				$trash = 'media_trash' === $name;
				if ( $trash && ( ! MEDIA_TRASH || ! EMPTY_TRASH_DAYS || ! current_user_can( 'delete_post', $id ) ) ) {
					return new WP_Error( 'trash_disabled', 'زباله‌دان رسانه فعال نیست یا مجوز وجود ندارد.' );
				}
				$before = array(
					'title'       => $post->post_title,
					'caption'     => $post->post_excerpt,
					'description' => $post->post_content,
					'alt'         => get_post_meta( $id, '_wp_attachment_image_alt', true ),
				);
				$after  = array_intersect_key( $args, $before );
				$check  = $this->confirmations->check(
					$identity,
					$name,
					$args,
					array(
						'id'         => $id,
						'summary_fa' => $trash ? 'رسانه به زباله‌دان می‌رود.' : 'مشخصات رسانه تغییر می‌کند.',
						'diff'       => array(
							'before' => array_intersect_key( $before, $after ),
							'after'  => $after,
						),
					),
					hash( 'sha256', (string) wp_json_encode( array( $post->post_status, $before ) ) )
				);
				if ( true !== $check ) {
					return $check;
				}
				$patch = array( 'ID' => $id );
				foreach ( array(
					'title'       => 'post_title',
					'caption'     => 'post_excerpt',
					'description' => 'post_content',
				) as $key => $field ) {
					if ( isset( $args[ $key ] ) ) {
						$patch[ $field ] = 'title' === $key ? sanitize_text_field( $args[ $key ] ) : wp_kses_post( $args[ $key ] );
					}
				}
				$result = $trash ? wp_trash_post( $id ) : wp_update_post( wp_slash( $patch ), true );
				if ( is_wp_error( $result ) || ! $result ) {
					return is_wp_error( $result ) ? $result : new WP_Error( 'write_failed', 'تغییر رسانه انجام نشد.' );
				}
				if ( ! $trash && isset( $args['alt'] ) ) {
					update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $args['alt'] ) );
				}
				return array(
					'id'      => $id,
					'applied' => true,
				);
			}
		);
	}
}
