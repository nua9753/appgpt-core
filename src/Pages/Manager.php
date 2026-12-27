<?php

namespace AppGPT\Core\Pages;

use AppGPT\Core\Seo\Adapter;
use AppGPT\Core\Settings\Settings;
use WP_Error;
use WP_Post;

final class Manager {
	public const KEY       = '_appgpt_core_page';
	public const ACTIVE    = '_appgpt_core_active';
	private const REVISION = '_appgpt_core_saved_revision';

	private array $registry;

	public function __construct( private string $templates, private Adapter $seo, private Settings $settings ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bundled local registry.
		$registry       = json_decode( (string) file_get_contents( __DIR__ . '/registry.json' ), true, 512, JSON_THROW_ON_ERROR );
		$this->registry = $registry;
	}

	public function active_definition( WP_Post $post ): ?array {
		if ( 'page' !== $post->post_type || '1' !== get_post_meta( $post->ID, self::ACTIVE, true ) ) {
			return null;
		}
		$key = (string) get_post_meta( $post->ID, self::KEY, true );
		return $this->registry[ $key ] ?? null;
	}

	public function definition( string $key ): ?array {
		return $this->registry[ $key ] ?? null;
	}

	public function rows(): array {
		$rows = array();
		foreach ( $this->registry as $key => $page ) {
			$post    = $this->find( $key );
			$managed = $post && get_post_meta( $post->ID, self::KEY, true ) === $key;
			$active  = $post && $managed && null !== $this->active_definition( $post );
			$edit    = $post && current_user_can( 'edit_post', $post->ID );
			$status  = $post ? get_post_status_object( $post->post_status ) : null;
			$stored  = $post && $managed ? $this->seo->read( $post->ID )['title'] : '';
			$rows[]  = array(
				'key'         => $key,
				'label'       => $page['label'],
				'path'        => $page['path'],
				'title'       => '' !== $stored ? $stored : $page['title'],
				'status'      => $status->label ?? ( $post ? $post->post_status : '—' ),
				'updated'     => $post ? $this->modified_date( $post ) : '',
				'existing'    => (bool) $post,
				'managed'     => (bool) $managed,
				'active'      => (bool) $active,
				'published'   => $post && 'publish' === $post->post_status,
				'ready'       => $this->seo->available() && $this->template( $key ) !== '' && ( 'home' !== $key || $post ) && ( ! $post || $edit ),
				'publishable' => $active && current_user_can( 'publish_pages' ) && has_filter( 'appgpt_core_prepublish_errors' ),
				'editable'    => (bool) $edit,
				'edit'        => $edit ? get_edit_post_link( $post->ID, 'raw' ) : '',
				'view'        => $edit ? $this->view_link( $post ) : '',
			);
		}
		return $rows;
	}

	public function request( string $key, string $action, string $confirmation, ?callable $approval = null ): bool|WP_Error|array {
		if ( ! isset( $this->registry[ $key ] ) ) {
			return $this->error( 'appgpt_page', 'برگه پیدا نشد.', 404 );
		}
		global $wpdb;
		$lock = 'appgpt:' . substr( hash( 'sha256', DB_NAME . ':' . $wpdb->prefix . ':' . $key ), 0, 48 );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 3)', $lock ) ) ) {
			return $this->error( 'appgpt_busy', 'این برگه در حال تغییر است. دوباره امتحان کنید.' );
		}
		try {
			if ( null !== $approval ) {
				$approved = $approval( $this->find( $key ) );
				if ( true !== $approved ) {
					return $approved;
				}
			}
			$result = $this->change( $key, $action, $confirmation );
			if ( null !== $approval && is_array( $result ) ) {
				return $this->change( $key, $action, $result['confirmation'] );
			}
			return $result;
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	private function change( string $key, string $action, string $confirmation ): bool|WP_Error|array {
		$post    = $this->find( $key );
		$managed = $post && get_post_meta( $post->ID, self::KEY, true ) === $key;
		$active  = $managed && $this->active_definition( $post );
		$page    = $this->registry[ $key ];

		if ( $post ? ! current_user_can( 'edit_post', $post->ID ) : ! current_user_can( 'edit_pages' ) ) {
			return $this->error( 'appgpt_forbidden', 'اجازه‌ی ویرایش این برگه را ندارید.', 403 );
		}
		if ( 'publish' === $action ) {
			if ( ! $post || ! $active || ! current_user_can( 'publish_pages' ) ) {
				return $this->error( 'appgpt_publish', 'برای انتشار، ابتدا برگه را فعال کنید و اجازه‌ی انتشار داشته باشید.' );
			}
			$errors = $this->publish_errors( $post, $page );
			if ( $errors ) {
				return new WP_Error( 'appgpt_validation', implode( ' ', $errors ), array( 'status' => 422 ) );
			}
			return $this->set_status( $post, 'publish' );
		}
		if ( 'deactivate' === $action ) {
			if ( ! $post || ! $managed ) {
				return $this->error( 'appgpt_inactive', 'این برگه تحت مدیریت اپ جی‌پی‌تی نیست.' );
			}
			$confirmed = $this->confirm( $post, $action, $confirmation, sprintf( '«%s» به پیش‌نویس برمی‌گردد و از دسترس عمومی خارج می‌شود. ادامه می‌دهید؟', $page['label'] ) );
			if ( true !== $confirmed ) {
				return $confirmed;
			}
			$result = $this->set_status( $post, 'draft' );
			if ( true !== $result ) {
				return $result;
			}
			return $this->mark( $post->ID, self::ACTIVE, '0' );
		}
		if ( ! in_array( $action, array( 'activate', 'rebuild' ), true ) ) {
			return $this->error( 'appgpt_action', 'عملیات معتبر نیست.', 400 );
		}
		if ( ! $this->seo->available() ) {
			return $this->error( 'appgpt_seo_dependency', 'ابتدا افزونه‌ی سئوی پشتیبانی‌شده را فعال کنید.' );
		}
		$template = $this->template( $key );
		if ( '' === $template || ( 'home' === $key && ! $post ) ) {
			return $this->error( 'appgpt_template', 'قالب این برگه یا نشانی فعلی آن هنوز آماده نیست.' );
		}
		if ( ! $post ) {
			if ( '' !== $confirmation ) {
				return $this->error( 'appgpt_changed', 'برگه تغییر کرده است. عملیات را دوباره آغاز کنید.' );
			}
			return 'activate' === $action ? $this->create( $key, $page, $template ) : $this->error( 'appgpt_page', 'برگه پیدا نشد.', 404 );
		}
		if ( $managed && 'activate' === $action ) {
			if ( $active ) {
				return true;
			}
			return $this->apply( $post, $key, $page, null );
		}
		if ( ! $managed && 'rebuild' === $action ) {
			return $this->error( 'appgpt_inactive', 'این برگه تحت مدیریت اپ جی‌پی‌تی نیست.' );
		}
		$message   = sprintf( 'محتوای فعلی «%s» ابتدا در یک رونوشت وردپرس ذخیره می‌شود. سپس قالب جایگزین می‌شود و وضعیت انتشار فعلی برگه حفظ می‌شود. ادامه می‌دهید؟', $page['label'] );
		$confirmed = $this->confirm( $post, $action, $confirmation, $message );
		if ( true !== $confirmed ) {
			return $confirmed;
		}

		$revision = _wp_put_post_revision( $post );
		if ( is_wp_error( $revision ) || ! $revision ) {
			return $this->error( 'appgpt_revision', 'رونوشت محتوای فعلی ذخیره نشد. برگه تغییر نکرد.', 500 );
		}
		if ( ! self::protect_snapshot( $revision ) ) {
			return $this->error( 'appgpt_revision', 'محافظت از رونوشت انجام نشد. برگه تغییر نکرد.', 500 );
		}
		return $this->apply( $post, $key, $page, $template );
	}

	public static function protect_snapshot( int $revision ): bool {
		return (bool) add_metadata( 'post', $revision, self::REVISION, '1', true );
	}

	public function retain_snapshots( array $revisions ): array {
		return array_values(
			array_filter( $revisions, static fn ( WP_Post $revision ): bool => '1' !== get_post_meta( $revision->ID, self::REVISION, true ) )
		);
	}

	public function moved(): array {
		$moved = array();
		foreach ( $this->registry as $key => $page ) {
			if ( isset( $page['moved'] ) ) {
				$moved[ $page['moved'] ] = $key;
			}
		}
		return $moved;
	}

	private function place( array $page ): array|WP_Error {
		$path   = trim( $page['path'], '/' );
		$above  = dirname( $path );
		$parent = '.' === $above ? null : get_page_by_path( $above, OBJECT, array( 'page' ) );
		if ( '.' !== $above && ! $parent ) {
			return $this->error( 'appgpt_parent', sprintf( 'ابتدا برگه‌ی «/%s» را فعال کنید.', $above ) );
		}
		return array(
			'post_name'   => basename( $path ),
			'post_parent' => $parent ? $parent->ID : 0,
		);
	}

	private function create( string $key, array $page, string $template ): bool|WP_Error {
		$place = $this->place( $page );
		if ( is_wp_error( $place ) ) {
			return $place;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $page['heading'],
					'post_content' => $template,
					'meta_input'   => array( self::KEY => $key ),
				) + $place
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$post = get_post( $id );
		if ( ! $post || 'draft' !== $post->post_status || $place['post_name'] !== $post->post_name ) {
			return $this->error( 'appgpt_create', 'پیش‌نویس با نشانی مورد انتظار ذخیره نشد.', 500 );
		}
		return $this->apply( $post, $key, $page, null );
	}

	private function apply( WP_Post $post, string $key, array $page, ?string $template ): bool|WP_Error {
		if ( null !== $template && 'home' !== $key ) {
			$moved = $this->move( $post, $page );
			if ( is_wp_error( $moved ) ) {
				return $moved;
			}
			$post = $moved;
		}
		$brand     = $this->settings->get( 'brand' );
		$image     = get_the_post_thumbnail_url( $post, 'full' );
		$canonical = (string) get_permalink( $post );
		$meta      = $this->seo->metadata( $page, $canonical, false !== $image ? $image : (string) $brand['logo_light'] );
		$previous  = array();
		foreach ( array_keys( $meta ) as $field ) {
			$previous[ $field ] = get_post_meta( $post->ID, $field, false );
		}
		if ( ! $this->seo->write( $post->ID, $meta ) ) {
			$this->restore_meta( $post->ID, $previous );
			$this->seo->refresh( $post->ID );
			return $this->error( 'appgpt_seo_write', 'ذخیره‌ی تنظیمات سئو انجام نشد.', 500 );
		}
		if ( null !== $template ) {
			$updated = wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_content' => $template,
					)
				),
				true
			);
			if ( is_wp_error( $updated ) ) {
				$this->restore_meta( $post->ID, $previous );
				$this->seo->refresh( $post->ID );
				return $this->error( 'appgpt_update', 'ذخیره‌ی محتوای برگه انجام نشد.', 500 );
			}
		}
		$this->seo->refresh( $post->ID );
		$marked = $this->mark( $post->ID, self::KEY, $key );
		return true === $marked ? $this->mark( $post->ID, self::ACTIVE, '1' ) : $marked;
	}

	private function move( WP_Post $post, array $page ): WP_Post|WP_Error {
		$place = $this->place( $page );
		if ( is_wp_error( $place ) ) {
			return $place;
		}
		if ( $place['post_name'] === $post->post_name && $place['post_parent'] === $post->post_parent ) {
			return $post;
		}
		if ( wp_unique_post_slug( $place['post_name'], $post->ID, 'publish', 'page', $place['post_parent'] ) !== $place['post_name'] ) {
			return $this->error( 'appgpt_slug', 'نشانی این برگه در وردپرس به محتوای دیگری اختصاص دارد.' );
		}
		$id    = wp_update_post( array( 'ID' => $post->ID ) + $place, true );
		$moved = is_wp_error( $id ) ? $id : get_post( $id );
		return $moved ?? $this->error( 'appgpt_page', 'برگه پیدا نشد.', 404 );
	}

	private function restore_meta( int $id, array $previous ): void {
		foreach ( $previous as $key => $values ) {
			delete_post_meta( $id, $key );
			foreach ( $values as $value ) {
				add_post_meta( $id, $key, wp_slash( $value ) );
			}
		}
	}

	private function mark( int $id, string $meta, string $value ): bool|WP_Error {
		update_post_meta( $id, $meta, $value );
		return get_post_meta( $id, $meta, true ) === $value ? true : $this->error( 'appgpt_state', 'ذخیره‌ی وضعیت اپ جی‌پی‌تی انجام نشد.', 500 );
	}

	private function set_status( WP_Post $post, string $status ): bool|WP_Error {
		if ( 'publish' === $status && wp_unique_post_slug( $post->post_name, $post->ID, 'publish', 'page', $post->post_parent ) !== $post->post_name ) {
			return $this->error( 'appgpt_slug', 'نشانی این برگه در وردپرس به محتوای دیگری اختصاص دارد.' );
		}
		$result = wp_update_post(
			array(
				'ID'          => $post->ID,
				'post_status' => $status,
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( get_post_status( $post->ID ) !== $status ) {
			return $this->error( 'appgpt_status', 'ذخیره‌ی وضعیت انتشار انجام نشد.', 500 );
		}
		$this->seo->refresh( $post->ID );
		return true;
	}

	private function confirm( WP_Post $post, string $action, string $confirmation, string $message ): bool|WP_Error|array {
		$state = hash( 'sha256', (string) wp_json_encode( array( $post->post_content, $post->post_title, $post->post_excerpt, $post->post_status, $post->post_modified_gmt ) ) );
		$nonce = 'appgpt:' . $action . ':' . $post->ID . ':' . $state;
		if ( '' === $confirmation ) {
			return array(
				'confirmation' => wp_create_nonce( $nonce ),
				'message'      => $message,
			);
		}
		return wp_verify_nonce( $confirmation, $nonce ) ? true : $this->error( 'appgpt_changed', 'برگه تغییر کرده یا تأیید منقضی شده است. عملیات را دوباره آغاز کنید.' );
	}

	private function publish_errors( WP_Post $post, array $page ): array {
		$errors = array();
		$stored = $this->seo->read( $post->ID );
		if ( ! $this->seo->available() || '' === trim( $stored['title'] ) || '' === trim( $stored['description'] ) ) {
			$errors[] = 'عنوان و توضیحات سئو را بررسی کنید.';
		}
		if ( ! has_filter( 'appgpt_core_prepublish_errors' ) ) {
			$errors[] = 'بررسی محتوای این برگه هنوز آماده نیست.';
			return $errors;
		}
		return apply_filters( 'appgpt_core_prepublish_errors', $errors, $post, $page );
	}

	public function published_archive( string $key ): ?WP_Post {
		$post = $this->find( $key );
		return $post && 'publish' === $post->post_status && $this->active_definition( $post ) ? $post : null;
	}

	public function article_type( WP_Post $post ): string {
		if ( 'post' !== $post->post_type || 'publish' !== $post->post_status || ! is_singular( 'post' ) ) {
			return '';
		}
		$brand = $this->settings->get( 'brand' );
		$type  = $brand['news_category'] && has_category( (string) $brand['news_category'], $post ) ? 'news' : 'blog';
		return $this->published_archive( $type ) ? $type : '';
	}

	public function find( string $key ): ?WP_Post {
		if ( 'home' === $key ) {
			$id   = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
			$post = $id > 0 ? get_post( $id ) : null;
		} else {
			$path = trim( $this->registry[ $key ]['path'] ?? $key, '/' );
			$post = get_page_by_path( $path, OBJECT, array( 'page' ) );
			if ( ! $post && $path !== $key ) {
				$old  = get_page_by_path( $key, OBJECT, array( 'page' ) );
				$post = $old && get_post_meta( $old->ID, self::KEY, true ) === $key ? $old : null;
			}
		}
		return $post instanceof WP_Post && 'page' === $post->post_type && ! in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ? $post : null;
	}

	public function template( string $key ): string {
		if ( ! isset( $this->registry[ $key ] ) ) {
			return '';
		}
		$file = $this->templates . '/' . $key . '.html';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bundled local template.
		return is_readable( $file ) ? trim( (string) file_get_contents( $file ) ) : '';
	}

	private function view_link( WP_Post $post ): string {
		return (string) ( 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post ) );
	}

	private function modified_date( WP_Post $post ): string {
		$date = get_post_datetime( $post, 'modified' );
		if ( ! $date ) {
			return '';
		}
		if ( class_exists( \IntlDateFormatter::class ) ) {
			$formatter = new \IntlDateFormatter( 'fa_IR@calendar=persian', \IntlDateFormatter::MEDIUM, \IntlDateFormatter::SHORT, wp_timezone(), \IntlDateFormatter::TRADITIONAL );
			$formatted = $formatter->format( $date );
			if ( false !== $formatted ) {
				return $formatted;
			}
		}
		return $date->format( 'Y-m-d H:i' );
	}

	private function error( string $code, string $message, int $status = 409 ): WP_Error {
		return new WP_Error( $code, $message, array( 'status' => $status ) );
	}
}
