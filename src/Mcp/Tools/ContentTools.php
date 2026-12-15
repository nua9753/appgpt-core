<?php
/** Draft-first editorial tools.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\Store;
use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Seo\Adapter;
use WP_Error;
use WP_Post;
use WP_Query;

final class ContentTools {
	public function __construct( private Adapter $seo, private Confirmations $confirmations, private SeoTools $metadata ) {}

	public function register( Registry $registry ): void {
		$string = Registry::field( 'string' );
		$int    = Registry::field( 'integer' );
		$list   = static fn( string $type ): array => array(
			'type'     => 'array',
			'items'    => Registry::field( $type ),
			'maxItems' => 100,
		);
		$select = Content::selector();
		$text   = array(
			'title'             => array(
				'type'      => 'string',
				'maxLength' => 200,
			),
			'content'           => $string,
			'excerpt'           => $string,
			'slug'              => array(
				'type'    => 'string',
				'pattern' => '^[a-z0-9-]+$',
			),
			'format'            => array(
				'type' => 'string',
				'enum' => array( 'blocks', 'markdown' ),
			),
			'parent'            => $int,
			'featured_media'    => $int,
			'terms'             => Registry::field( 'object' ),
			'meta'              => Registry::field( 'object' ),
			'seo'               => SeoTools::schema(),
			'expected_modified' => $string,
		);
		$page   = array(
			'cursor'   => $int,
			'per_page' => array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 100,
			),
		);
		$registry->add(
			'content_list',
			'فهرست محتوا',
			'read',
			array( $this, 'listing' ),
			$page + array(
				'post_type'      => $string,
				'status'         => $list( 'string' ),
				'search'         => $string,
				'modified_after' => $string,
				'orderby'        => $string,
				'taxonomy'       => Registry::field( 'object' ),
			)
		);
		$registry->add(
			'content_get',
			'جزئیات محتوا',
			'read',
			array( $this, 'get' ),
			$select + array(
				'include' => $list( 'string' ),
				'offset'  => $int,
			)
		);
		$registry->add(
			'content_create',
			'ساخت پیش‌نویس',
			'content',
			array( $this, 'create' ),
			$text + array(
				'post_type' => $string,
				'status'    => $string,
			),
			array( 'post_type', 'title', 'content' ),
			true
		);
		$registry->add(
			'news_create',
			'ساخت پیش‌نویس خبر',
			'content',
			array( $this, 'news' ),
			$text + array(
				'source_url'  => $string,
				'source_name' => $string,
				'topic'       => $int,
			),
			array( 'title', 'content', 'source_url', 'source_name' ),
			true
		);
		$registry->add( 'content_blocks_get', 'بلوک‌های محتوا', 'read', array( $this, 'blocks' ), $select + array( 'path' => $string ) );
		$writes = array(
			'content_update'        => array( 'ویرایش محتوا', 'content', $text, array() ),
			'content_str_replace'   => array(
				'جایگزینی متن',
				'content',
				array(
					'old_string'  => $string,
					'new_string'  => $string,
					'replace_all' => Registry::field( 'boolean' ),
				),
				array( 'old_string', 'new_string' ),
			),
			'content_blocks_update' => array(
				'جایگزینی بلوک',
				'content',
				array(
					'path'    => $string,
					'content' => $string,
				),
				array( 'path', 'content' ),
			),
			'content_publish'       => array( 'انتشار محتوا', 'publish', array( 'when' => $string ), array() ),
			'content_unpublish'     => array( 'بازگرداندن به پیش‌نویس', 'publish', array(), array() ),
			'content_trash'         => array( 'انتقال محتوا به زباله‌دان', 'publish', array(), array() ),
			'content_restore'       => array( 'بازیابی پیش‌نویس', 'content', array(), array() ),
			'revision_restore'      => array( 'بازیابی رونوشت', 'content', array( 'revision_id' => $int ), array( 'revision_id' ) ),
			'terms_set'             => array( 'تغییر دسته‌های محتوا', 'content', array( 'terms' => Registry::field( 'object' ) ), array( 'terms' ) ),
		);
		foreach ( $writes as $name => $tool ) {
			$registry->add( $name, $tool[0], $tool[1], fn( array $args, array $identity ) => $this->update( $name, $args, $identity ), $tool[2] + $select + array( 'expected_modified' => $string ), $tool[3], true, true );
		}
		$registry->add( 'revisions_list', 'رونوشت‌های محتوا', 'read', array( $this, 'revisions' ), $select + $page );
		$registry->add( 'revision_diff', 'تغییرات رونوشت', 'read', array( $this, 'revision_diff' ), $select + array( 'revision_id' => $int ), array( 'revision_id' ) );
		$registry->add( 'terms_list', 'فهرست دسته‌ها', 'read', array( $this, 'terms' ), $page + array( 'taxonomy' => $string ), array( 'taxonomy' ) );
		$registry->add(
			'term_create',
			'ساخت دسته',
			'content',
			array( $this, 'create_term' ),
			array(
				'taxonomy' => $string,
				'name'     => $string,
				'slug'     => $string,
			),
			array( 'taxonomy', 'name' ),
			true
		);
		$registry->add( 'menus_get', 'فهرست منوها', 'read', array( $this, 'menus' ) );
		$registry->add(
			'menu_update',
			'ویرایش منو',
			'site_admin',
			array( $this, 'menu_update' ),
			array(
				'id'    => $int,
				'title' => $string,
			),
			array( 'id', 'title' ),
			true,
			true
		);
		$registry->add( 'internal_links_find', 'یافتن لینک‌های داخلی', 'read', array( $this, 'links' ), $page + array( 'url' => $string ), array( 'url' ) );
	}

	/**
	 * @param array<string, mixed> $args Query filters.
	 * @return array<string, mixed>
	 */
	public function listing( array $args ): array {
		$type  = $args['post_type'] ?? 'any';
		$types = 'any' === $type ? Content::TYPES : array_intersect( Content::TYPES, array( $type ) );
		if ( ! $types ) {
			return array(
				'items'       => array(),
				'next_cursor' => null,
			);
		}
		$page     = max( 1, (int) ( $args['cursor'] ?? 1 ) );
		$allowed  = array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' );
		$statuses = array_values( array_intersect( $args['status'] ?? array( 'publish' ), $allowed ) );
		if ( ! $statuses ) {
			return array(
				'items'       => array(),
				'next_cursor' => null,
			);
		}
		$query_args = array(
			'post_type'           => array_values( $types ),
			'post_status'         => $statuses,
			'posts_per_page'      => min( 100, max( 1, (int) ( $args['per_page'] ?? 20 ) ) ),
			'paged'               => $page,
			's'                   => $args['search'] ?? '',
			'ignore_sticky_posts' => true,
			'orderby'             => in_array( $args['orderby'] ?? '', array( 'date', 'modified', 'title', 'ID' ), true ) ? $args['orderby'] : 'modified',
		);
		if ( ! empty( $args['modified_after'] ) ) {
			$query_args['date_query'] = array(
				array(
					'after'  => $args['modified_after'],
					'column' => 'post_modified_gmt',
				),
			);
		}
		foreach ( (array) ( $args['taxonomy'] ?? array() ) as $tax => $ids ) {
			if ( in_array( $tax, array( 'category', 'agm_news_topic' ), true ) && is_array( $ids ) ) {
				$query_args['tax_query'][] = array(
					'taxonomy' => $tax,
					'field'    => 'term_id',
					'terms'    => array_map( 'absint', array_filter( $ids, 'is_int' ) ),
				);
			}
		}
		$query = new WP_Query( $query_args );
		$items = array();
		foreach ( $query->posts as $post ) {
			if ( $post instanceof WP_Post && Content::readable( $post ) ) {
				$items[] = Content::row( $post ) + array(
					'seo'     => $this->seo->read( $post->ID ),
					'focuskw' => get_post_meta( $post->ID, '_yoast_wpseo_focuskw', true ),
					'noindex' => '1' === get_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex', true ),
				);
			}
		}
		return array(
			'items'       => $items,
			'next_cursor' => $page < $query->max_num_pages ? $page + 1 : null,
		);
	}

	/**
	 * @param array<string, mixed> $args Post selector and projections.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get( array $args ): array|WP_Error {
		$post = Content::post( $args );
		if ( ! $post || ! Content::readable( $post ) ) {
			return $this->missing();
		}
		$out     = Content::row( $post );
		$include = $args['include'] ?? array( 'raw', 'seo' );
		$html    = array_intersect( $include, array( 'rendered_text', 'headings', 'links', 'images' ) ) ? do_blocks( $post->post_content ) : '';
		$info    = Content::inspect( $html );
		foreach ( $include as $field ) {
			switch ( $field ) {
				case 'raw':
				case 'rendered_text':
					$text          = 'raw' === $field ? $post->post_content : wp_strip_all_tags( $html );
					$offset        = max( 0, (int) ( $args['offset'] ?? 0 ) );
					$out[ $field ] = substr( $text, $offset, 16000 );
					if ( strlen( $text ) > $offset + 16000 ) {
						$out['truncated']   = true;
						$out['next_offset'] = $offset + 16000;
					}
					break;
				case 'headings':
				case 'links':
				case 'images':
					$out[ $field ] = array_slice( $info[ $field ], 0, 100 );
					break;
				case 'seo':
					$out['seo'] = $this->seo->read( $post->ID );
					break;
				case 'meta':
					$out['meta'] = array(
						'managed_key'    => $out['managed_key'],
						'featured_media' => $out['featured_media'],
					);
					break;
				case 'blocks':
					$out['blocks'] = parse_blocks( $post->post_content );
					break;
				case 'terms':
					$out['terms'] = wp_get_object_terms( $post->ID, array_intersect( get_object_taxonomies( $post ), array( 'category', 'agm_news_topic' ) ) );
					break;
				case 'revisions':
					if ( current_user_can( 'edit_post', $post->ID ) ) {
						$out['revisions'] = $this->revisions( array( 'id' => $post->ID ) );
					}
					break;
			}
		}
		return $out;
	}

	private function missing(): WP_Error {
		return new WP_Error( 'not_found', 'محتوا در دسترس نیست.' );
	}

	/**
	 * @param array<string, mixed> $args Draft fields.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	public function create( array $args, array $identity ): array|WP_Error {
		$type = $args['post_type'];
		$kind = in_array( $type, Content::TYPES, true ) ? get_post_type_object( $type ) : null;
		if ( ! $kind || ! current_user_can( $kind->cap->create_posts ) ) {
			return new WP_Error( 'forbidden', 'اجازهٔ ساخت این نوع محتوا وجود ندارد.' );
		}
		$input  = $this->patch( $args );
		$checks = $this->validate_related( $args, $identity, $type );
		if ( is_wp_error( $checks ) ) {
			return $checks;
		}
		if ( ! empty( $args['dry_run'] ) ) {
			return array(
				'applied' => false,
				'status'  => 'draft',
				'diff'    => $this->diff( array(), $input ),
			);
		}
		$id = wp_insert_post(
			wp_slash(
				$input + array(
					'post_type'   => $type,
					'post_status' => 'draft',
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$related = $this->related( $id, $args );
		return array(
			'id'           => $id,
			'applied'      => true,
			'status'       => 'draft',
			'edit_link'    => get_edit_post_link( $id, 'raw' ),
			'preview_link' => get_preview_post_link( $id ),
			'warnings'     => array_merge( isset( $args['status'] ) && 'draft' !== $args['status'] ? array( 'وضعیت ورودی نادیده گرفته شد.' ) : array(), $related ),
		);
	}

	/**
	 * @param array<string, mixed> $args News draft fields.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	public function news( array $args, array $identity ): array|WP_Error {
		$url = esc_url_raw( $args['source_url'], array( 'http', 'https' ) );
		if ( ! $url || ! wp_parse_url( $url, PHP_URL_HOST ) ) {
			return new WP_Error( 'invalid_source', 'نشانی منبع معتبر نیست.' );
		}
		$args['post_type'] = 'agm_news';
		if ( isset( $args['topic'] ) ) {
			$args['terms'] = array( 'agm_news_topic' => array( $args['topic'] ) );
		}
		$args['content'] = $this->html( $args['content'], $args['format'] ?? 'blocks' ) . "\n<!-- wp:paragraph --><p>منبع: <a href=\"" . esc_url( $url ) . '">' . esc_html( $args['source_name'] ) . '</a></p><!-- /wp:paragraph -->';
		$args['format']  = 'blocks';
		return $this->create( $args, $identity );
	}

	private function html( string $text, string $format ): string {
		if ( 'markdown' === $format ) {
			$blocks     = array();
			$paragraphs = preg_split( '/\R{2,}/u', trim( $text ) );
			foreach ( is_array( $paragraphs ) ? $paragraphs : array() as $paragraph ) {
				if ( preg_match( '/^(#{1,4}) (.+)$/uD', $paragraph, $match ) ) {
					$level    = strlen( $match[1] );
					$blocks[] = '<!-- wp:heading {"level":' . $level . '} --><h' . $level . '>' . esc_html( $match[2] ) . '</h' . $level . '><!-- /wp:heading -->';
				} else {
					$blocks[] = '<!-- wp:paragraph --><p>' . nl2br( esc_html( $paragraph ) ) . '</p><!-- /wp:paragraph -->';
				}
			}
			$text = implode( "\n\n", $blocks );
		}
		return wp_kses_post( $text );
	}

	/**
	 * @param array<string, mixed> $args Draft fields.
	 * @return array<string, mixed>
	 */
	private function patch( array $args ): array {
		$input = array();
		foreach ( array(
			'title'   => 'post_title',
			'slug'    => 'post_name',
			'excerpt' => 'post_excerpt',
		) as $from => $to ) {
			if ( isset( $args[ $from ] ) ) {
				$input[ $to ] = 'excerpt' === $from ? wp_kses_post( $args[ $from ] ) : sanitize_text_field( $args[ $from ] );
			}
		}
		if ( isset( $args['content'] ) ) {
			$input['post_content'] = $this->html( $args['content'], $args['format'] ?? 'blocks' );
		}
		if ( isset( $args['parent'] ) ) {
			$input['post_parent'] = absint( $args['parent'] );
		}
		return $input;
	}

	/**
	 * @param array<string, mixed> $args Additional draft fields.
	 * @param array<string, mixed> $identity Active credential.
	 */
	private function validate_related( array $args, array $identity, string $type ): bool|WP_Error {
		$type_object = get_post_type_object( $type );
		foreach ( (array) ( $args['terms'] ?? array() ) as $taxonomy => $ids ) {
			$tax = get_taxonomy( (string) $taxonomy );
			if ( ! in_array( $taxonomy, array( 'category', 'agm_news_topic' ), true ) || ! $tax || ! is_object_in_taxonomy( $type, $taxonomy ) || ! is_array( $ids ) || ! current_user_can( $tax->cap->assign_terms ) ) {
				return new WP_Error( 'invalid_terms', 'دسته یا مجوز انتخاب آن معتبر نیست.' );
			}
			foreach ( $ids as $id ) {
				if ( ! is_int( $id ) || ! term_exists( $id, $taxonomy ) ) {
					return new WP_Error( 'invalid_terms', 'شناسهٔ دسته معتبر نیست.' );
				}
			}
		}
		if ( ! empty( $args['parent'] ) && ( ! $type_object || ! $type_object->hierarchical || get_post_type( $args['parent'] ) !== $type || ! current_user_can( 'edit_post', $args['parent'] ) ) ) {
			return new WP_Error( 'invalid_parent', 'والد معتبر نیست.' );
		}
		if ( ! empty( $args['featured_media'] ) && ( ! wp_attachment_is_image( $args['featured_media'] ) || ! current_user_can( 'edit_post', $args['featured_media'] ) ) ) {
			return new WP_Error( 'invalid_media', 'تصویر شاخص معتبر نیست.' );
		}
		if ( ! empty( $args['meta'] ) && ( array_diff( array_keys( $args['meta'] ), array( '_wp_page_template' ) ) || ( isset( $args['meta']['_wp_page_template'] ) && 'default' !== $args['meta']['_wp_page_template'] ) ) ) {
			return new WP_Error( 'invalid_meta', 'این فیلد فراداده مجاز نیست.' );
		}
		if ( isset( $args['seo'] ) && ! in_array( 'seo', $identity['scopes'], true ) ) {
			return new WP_Error( 'insufficient_scope', 'مجوز seo لازم است.', 'seo' );
		}
		return true;
	}

	/**
	 * @param array<string, mixed> $args Additional draft fields.
	 * @return list<string>
	 */
	private function related( int $id, array $args ): array {
		$warnings = array();
		foreach ( (array) ( $args['terms'] ?? array() ) as $tax => $ids ) {
			$result = wp_set_object_terms( $id, $ids, $tax );
			if ( is_wp_error( $result ) ) {
				$warnings[] = $result->get_error_message();
			}
		}
		if ( isset( $args['featured_media'] ) ) {
			if ( $args['featured_media'] > 0 ) {
				set_post_thumbnail( $id, $args['featured_media'] );
			} else {
				delete_post_thumbnail( $id );
			}
		}
		if ( isset( $args['meta']['_wp_page_template'] ) ) {
			update_post_meta( $id, '_wp_page_template', 'default' );
		}
		if ( isset( $args['seo'] ) ) {
			$result = $this->metadata->write( $id, $args['seo'] );
			if ( is_wp_error( $result ) ) {
				$warnings[] = $result->get_error_message();
			}
		}
		return $warnings;
	}

	/**
	 * @param array<string, mixed> $args Mutation arguments.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	public function update( string $tool, array $args, array $identity ): array|WP_Error {
		$post = Content::post( $args );
		if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $this->missing();
		}
		return Store::lock(
			'post_' . $post->ID,
			function () use ( $post, $tool, $args, $identity ) {
				clean_post_cache( $post->ID );
				$current = get_post( $post->ID );
				if ( ! $current || ! current_user_can( 'edit_post', $current->ID ) ) {
					return $this->missing();
				}
				return $this->update_locked( $current, $tool, $args, $identity );
			}
		);
	}

	/**
	 * @param array<string, mixed> $args Mutation arguments.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	private function update_locked( WP_Post $post, string $tool, array $args, array $identity ): array|WP_Error {
		$id = $post->ID;
		if ( (int) get_option( 'page_on_front' ) === $id ) {
			return new WP_Error( 'front_page', 'تغییر صفحهٔ اصلی از مسیر مدیریت برگه انجام می‌شود.' );
		}
		$public      = in_array( $post->post_status, array( 'publish', 'future' ), true );
		$publication = in_array( $tool, array( 'content_publish', 'content_unpublish', 'content_trash' ), true );
		if ( $public || $publication ) {
			$kind = get_post_type_object( $post->post_type );
			if ( ! $kind || ! current_user_can( $kind->cap->publish_posts ) || ! in_array( 'publish', $identity['scopes'], true ) ) {
				return new WP_Error( 'insufficient_scope', 'مجوز انتشار لازم است.', 'publish' );
			}
		}
		if ( 'content_trash' === $tool && ( ! EMPTY_TRASH_DAYS || ! current_user_can( 'delete_post', $id ) ) ) {
			return new WP_Error( 'trash_disabled', 'انتقال به زباله‌دان مجاز نیست.' );
		}
		if ( isset( $args['expected_modified'] ) && ( Content::row( $post )['modified'] !== $args['expected_modified'] ) ) {
			return new WP_Error( 'conflict', 'محتوا پس از آخرین خواندن تغییر کرده است.' );
		}
		$valid = $this->validate_related( $args, $identity, $post->post_type );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
		$checks = array();
		$patch  = $this->patch( $args );
		if ( 'content_str_replace' === $tool ) {
			$old   = $args['old_string'];
			$count = '' !== $old ? substr_count( $post->post_content, $old ) : 0;
			if ( ! $count || ( 1 !== $count && empty( $args['replace_all'] ) ) ) {
				return new WP_Error( 'match_count', 'متن باید دقیقاً یک‌بار پیدا شود یا replace_all فعال باشد.' );
			}
			$patch = array( 'post_content' => str_replace( $old, $args['new_string'], $post->post_content ) );
		} elseif ( 'content_blocks_update' === $tool ) {
			$blocks = array_values( parse_blocks( $post->post_content ) );
			$path   = $this->path( $args['path'] );
			$new    = parse_blocks( $args['content'] );
			if ( ! $path || 1 !== count( $new ) || ! $this->replace_block( $blocks, $path, $new[0] ) ) {
				return new WP_Error( 'invalid_block', 'مسیر بلوک یا بلوک جایگزین معتبر نیست.' );
			}
			$patch = array( 'post_content' => serialize_blocks( $blocks ) );
		}
		if ( in_array( $tool, array( 'content_str_replace', 'content_blocks_update' ), true ) ) {
			$valid = Content::validate_markup_edit( $post->post_content, $patch['post_content'] );
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}
		}
		if ( 'content_publish' === $tool ) {
			$checks = Content::publish_checks( $post, $this->seo );
			if ( $checks['blocking'] ) {
				return new WP_Error( 'prepublish_failed', implode( ' ', $checks['blocking'] ) );
			}
			$when  = $args['when'] ?? 'now';
			$stamp = 'now' === $when ? time() : strtotime( $when );
			if ( false === $stamp || ( 'now' !== $when && $stamp <= time() + MINUTE_IN_SECONDS ) ) {
				return new WP_Error( 'invalid_date', 'زمان انتشار باید now یا زمانی در آینده باشد.' );
			}
			$patch = array(
				'post_status'   => 'now' === $when ? 'publish' : 'future',
				'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $stamp ),
				'post_date'     => wp_date( 'Y-m-d H:i:s', $stamp ),
			);
		} elseif ( in_array( $tool, array( 'content_unpublish', 'content_restore', 'content_trash' ), true ) ) {
			if ( ( 'content_restore' === $tool ) !== ( 'trash' === $post->post_status ) ) {
				return new WP_Error( 'invalid_status', 'وضعیت فعلی برای این عملیات معتبر نیست.' );
			}
			$patch = array( 'post_status' => 'content_trash' === $tool ? 'trash' : 'draft' );
		} elseif ( 'revision_restore' === $tool ) {
			$revision = get_post( $args['revision_id'] );
			if ( ! $revision || 'revision' !== $revision->post_type || $id !== $revision->post_parent ) {
				return $this->missing();
			}
			$patch = array(
				'post_title'   => $revision->post_title,
				'post_content' => $revision->post_content,
				'post_excerpt' => $revision->post_excerpt,
			);
		} elseif ( 'trash' === $post->post_status ) {
			return new WP_Error( 'invalid_status', 'محتوا ابتدا باید از زباله‌دان بازیابی شود.' );
		}

		$preview = array(
			'id'         => $id,
			'summary_fa' => 'تغییر «' . $post->post_title . '»',
			'diff'       => $this->diff( $post->to_array(), $patch ),
			'checks'     => $checks,
		);
		if ( $public || $publication || 'revision_restore' === $tool || ! empty( $args['dry_run'] ) ) {
			$confirmed = $this->confirmations->check( $identity, $tool, $args, $preview, hash( 'sha256', (string) wp_json_encode( $post->to_array() ) ) );
			if ( true !== $confirmed ) {
				return $confirmed;
			}
		}

		$revision_id = _wp_put_post_revision( $post );
		if ( is_wp_error( $revision_id ) || ! $revision_id || ! Manager::protect_snapshot( $revision_id ) ) {
			return new WP_Error( 'revision_failed', 'ثبت رونوشت انجام نشد.' );
		}
		add_metadata( 'post', $revision_id, '_appgpt_mcp_reason', sanitize_text_field( $args['reason'] ), true );
		if ( 'content_trash' === $tool ) {
			$result = wp_trash_post( $id );
		} elseif ( 'content_restore' === $tool ) {
			$draft = static fn(): string => 'draft';
			add_filter( 'wp_untrash_post_status', $draft );
			try {
				$result = wp_untrash_post( $id );
			} finally {
				remove_filter( 'wp_untrash_post_status', $draft );
			}
		} else {
			$result = wp_update_post( wp_slash( array( 'ID' => $id ) + $patch ), true );
		}
		if ( is_wp_error( $result ) || ! $result ) {
			return is_wp_error( $result ) ? $result : new WP_Error( 'write_failed', 'ثبت تغییر انجام نشد.' );
		}
		$warnings = array_merge( $checks['warnings'] ?? array(), $this->related( $id, $args ) );
		return array(
			'id'           => $id,
			'applied'      => true,
			'status'       => get_post_status( $id ),
			'revision_id'  => $revision_id,
			'warnings'     => $warnings,
			'url'          => get_permalink( $id ),
			'edit_link'    => get_edit_post_link( $id, 'raw' ),
			'preview_link' => get_preview_post_link( $id ),
		);
	}

	/**
	 * @param array<string, mixed> $old Existing values.
	 * @param array<string, mixed> $proposed Proposed values.
	 * @return array<string, mixed>
	 */
	private function diff( array $old, array $proposed ): array {
		$changes = array();
		foreach ( $proposed as $key => $value ) {
			$before = $old[ $key ] ?? '';
			if ( $before !== $value ) {
				$changes[ $key ] = array(
					'before' => substr( (string) $before, 0, 4000 ),
					'after'  => substr( (string) $value, 0, 4000 ),
				);
			}
		}
		return $changes;
	}

	/** @return list<int> */
	private function path( string $path ): array {
		return preg_match( '/^[0-9]+(?:\.[0-9]+){0,15}$/D', $path ) ? array_map( 'intval', explode( '.', $path ) ) : array();
	}

	/**
	 * @param array<int|string, array<string, mixed>> $blocks Gutenberg tree.
	 * @param list<int> $path Zero-based block path.
	 * @param array<string, mixed> $replacement Replacement block.
	 */
	private function replace_block( array &$blocks, array $path, array $replacement ): bool {
		$index = array_shift( $path );
		if ( ! isset( $blocks[ $index ] ) ) {
			return false;
		}
		if ( ! $path ) {
			$blocks[ $index ] = $replacement;
			return true;
		}
		return $this->replace_block( $blocks[ $index ]['innerBlocks'], $path, $replacement );
	}

	/**
	 * @param array<string, mixed> $args Block selector.
	 * @return array<string, mixed>|WP_Error
	 */
	public function blocks( array $args ): array|WP_Error {
		$post = Content::post( $args );
		if ( ! $post || ! Content::readable( $post ) ) {
			return $this->missing();
		}
		$blocks = parse_blocks( $post->post_content );
		$path   = $args['path'] ?? '';
		if ( '' === $path ) {
			return array( 'blocks' => $blocks );
		}
		$indexes = $this->path( $path );
		$block   = null;
		foreach ( $indexes as $index ) {
			if ( ! isset( $blocks[ $index ] ) ) {
				return $this->missing();
			}
			$block  = $blocks[ $index ];
			$blocks = $block['innerBlocks'];
		}
		return $block ? array(
			'path'  => $path,
			'block' => $block,
		) : $this->missing();
	}

	/**
	 * @param array<string, mixed> $args Post and pagination.
	 * @return array<string, mixed>|WP_Error
	 */
	public function revisions( array $args ): array|WP_Error {
		$post = Content::post( $args );
		if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $this->missing();
		}
		$page = max( 1, (int) ( $args['cursor'] ?? 1 ) );
		$size = (int) ( $args['per_page'] ?? 25 );
		$rows = array();
		foreach ( wp_get_post_revisions(
			$post->ID,
			array(
				'posts_per_page' => $size,
				'paged'          => $page,
			)
		) as $row ) {
			$rows[] = array(
				'id'     => $row->ID,
				'date'   => $row->post_date_gmt,
				'reason' => get_metadata( 'post', $row->ID, '_appgpt_mcp_reason', true ),
			);
		}
		return array(
			'revisions'   => $rows,
			'next_cursor' => count( $rows ) === $size ? $page + 1 : null,
		);
	}

	/**
	 * @param array<string, mixed> $args Post and revision selectors.
	 * @return array<string, mixed>|WP_Error
	 */
	public function revision_diff( array $args ): array|WP_Error {
		$post = Content::post( $args );
		$rev  = get_post( $args['revision_id'] );
		if ( ! $post || ! $rev || 'revision' !== $rev->post_type || $rev->post_parent !== $post->ID || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $this->missing();
		}
		return array(
			'id'          => $post->ID,
			'revision_id' => $rev->ID,
			'diff'        => wp_text_diff( substr( $rev->post_content, 0, 8000 ), substr( $post->post_content, 0, 8000 ) ),
		);
	}

	/**
	 * @param array<string, mixed> $args Term query.
	 * @return array<string, mixed>|WP_Error
	 */
	public function terms( array $args ): array|WP_Error {
		if ( ! in_array( $args['taxonomy'], array( 'category', 'agm_news_topic' ), true ) ) {
			return $this->missing();
		}
		$page = max( 1, (int) ( $args['cursor'] ?? 1 ) );
		$size = (int) ( $args['per_page'] ?? 25 );
		$rows = get_terms(
			array(
				'taxonomy'   => $args['taxonomy'],
				'hide_empty' => false,
				'number'     => $size,
				'offset'     => ( $page - 1 ) * $size,
			)
		);
		return is_wp_error( $rows ) ? $rows : array(
			'terms'       => $rows,
			'next_cursor' => count( $rows ) === $size ? $page + 1 : null,
		);
	}

	/**
	 * @param array<string, mixed> $args Proposed term.
	 * @return array<string, mixed>|WP_Error
	 */
	public function create_term( array $args ): array|WP_Error {
		$tax = get_taxonomy( $args['taxonomy'] );
		if ( ! $tax || ! in_array( $tax->name, array( 'category', 'agm_news_topic' ), true ) || ! current_user_can( $tax->cap->manage_terms ) ) {
			return new WP_Error( 'forbidden', 'ساخت این دسته مجاز نیست.' );
		}
		if ( ! empty( $args['dry_run'] ) ) {
			return array(
				'applied' => false,
				'diff'    => array( 'term' => $args['name'] ),
			);
		}
		$result = wp_insert_term( $args['name'], $tax->name, array( 'slug' => $args['slug'] ?? '' ) );
		return is_wp_error( $result ) ? $result : array(
			'applied' => true,
			'id'      => $result['term_id'],
		);
	}

	/** @return array<string, mixed> */
	public function menus(): array {
		$list = array();
		foreach ( wp_get_nav_menus() as $menu ) {
			$items  = wp_get_nav_menu_items( $menu->term_id );
			$items  = is_array( $items ) ? $items : array();
			$list[] = array(
				'id'    => $menu->term_id,
				'name'  => $menu->name,
				'items' => array_map(
					static fn( $item ): array => array(
						'id'     => $item->ID,
						'title'  => $item->title,
						'url'    => $item->url,
						'parent' => $item->menu_item_parent,
					),
					$items
				),
			);
		}
		return array( 'menus' => $list );
	}

	/**
	 * @param array<string, mixed> $args Menu mutation.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	public function menu_update( array $args, array $identity ): array|WP_Error {
		$menu = wp_get_nav_menu_object( $args['id'] );
		if ( ! $menu || ! current_user_can( 'edit_theme_options' ) ) {
			return $this->missing();
		}
		$title   = sanitize_text_field( $args['title'] );
		$confirm = $this->confirmations->check(
			$identity,
			'menu_update',
			$args,
			array(
				'summary_fa' => 'نام منو تغییر می‌کند.',
				'diff'       => array(
					'before' => $menu->name,
					'after'  => $title,
				),
			),
			$menu->name
		);
		if ( true !== $confirm ) {
			return $confirm;
		}
		$id = wp_update_nav_menu_object( $menu->term_id, array( 'menu-name' => $title ) );
		return is_wp_error( $id ) ? $id : array(
			'applied' => true,
			'id'      => $id,
		);
	}

	/**
	 * @param array<string, mixed> $args URL and pagination.
	 * @return array<string, mixed>
	 */
	public function links( array $args ): array {
		$page   = max( 1, (int) ( $args['cursor'] ?? 1 ) );
		$size   = (int) ( $args['per_page'] ?? 25 );
		$target = Content::url_id( $args['url'] );
		$query  = new WP_Query(
			array(
				'post_type'      => Content::TYPES,
				'post_status'    => 'publish',
				'posts_per_page' => $size,
				'paged'          => $page,
				'has_password'   => false,
			)
		);
		$items  = array();
		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			foreach ( Content::inspect( $post->post_content )['links'] as $link ) {
				if ( untrailingslashit( $link['url'] ) === untrailingslashit( $args['url'] ) || ( $target && Content::url_id( $link['url'] ) === $target ) ) {
					$items[] = array(
						'id'     => $post->ID,
						'source' => get_permalink( $post ),
						'anchor' => $link['anchor'],
					);
				}
			}
		}
		return array(
			'items'       => $items,
			'next_cursor' => $page < $query->max_num_pages ? $page + 1 : null,
		);
	}
}
