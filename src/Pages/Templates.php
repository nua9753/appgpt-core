<?php
/**
 * App templates chosen for the cards of a landing, stored apart from its content.
 *
 * A rebuild replaces the page content; choices kept here survive it.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Pages;

use WP_Error;
use WP_Post;

final class Templates {
	private const OPTION = 'appgpt_core_templates';
	private const LIMIT  = 12;
	private const PLACES = array(
		'examples' => 'نمونه‌ها',
		'cards'    => 'قالب‌های آماده',
	);

	/** @var array<int, array<string, array{title: string, items: list<array<string, mixed>>}>> */
	private array $parsed = array();

	public function __construct( private Manager $pages ) {}

	/** Whether an active page has cards that open an app template. */
	public function available( WP_Post $post ): bool {
		return null !== $this->pages->active_definition( $post ) && array() !== $this->places( $post );
	}

	/**
	 * Current cards of every place on one page.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public function get( string $key ): array|WP_Error {
		$post = $this->page( $key );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$places = array();
		foreach ( $this->places( $post ) as $id => $place ) {
			$places[] = array(
				'id'       => $id,
				'title'    => $place['title'],
				'examples' => str_starts_with( $id, 'examples' ),
				'items'    => $this->chosen( $key, $id ) ?? $this->originals( $place['items'] ),
				'original' => $this->originals( $place['items'] ),
			);
		}
		return array(
			'label'  => $this->pages->definition( $key )['label'] ?? $key,
			'path'   => $this->pages->definition( $key )['path'] ?? '',
			'view'   => 'publish' === $post->post_status ? (string) get_permalink( $post ) : (string) get_preview_post_link( $post ),
			'limit'  => self::LIMIT,
			'places' => $places,
		);
	}

	/**
	 * @param array<string, mixed> $input Cards by place.
	 * @return array<string, mixed>|WP_Error
	 */
	public function save( string $key, array $input ): array|WP_Error {
		$post = $this->page( $key );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$places = $this->places( $post );
		$stored = $this->stored();
		$page   = is_array( $stored[ $key ] ?? null ) ? $stored[ $key ] : array();
		foreach ( $input as $id => $items ) {
			$clean = is_array( $items ) ? $this->sanitize( $items ) : null;
			if ( null === $clean || ! isset( $places[ $id ] ) ) {
				return new WP_Error( 'appgpt_templates', 'فهرست قالب‌ها معتبر نیست.', array( 'status' => 400 ) );
			}
			// No choice, or the page's own cards: later template updates keep reaching the page.
			if ( ! $clean || $clean === $this->originals( $places[ $id ]['items'] ) ) {
				unset( $page[ $id ] );
			} else {
				$page[ $id ] = $clean;
			}
		}
		$stored[ $key ] = $page;
		$stored         = array_filter( $stored );
		if ( ! update_option( self::OPTION, $stored, false ) && $stored !== $this->stored() ) {
			return new WP_Error( 'appgpt_templates_write', 'ذخیره‌ی قالب‌ها انجام نشد.', array( 'status' => 500 ) );
		}
		return $this->get( $key );
	}

	/**
	 * Swap the items of an art block for the ones chosen in the dashboard.
	 *
	 * @param array<string, mixed> $attributes Art block attributes.
	 * @return array<string, mixed>
	 */
	public function apply( WP_Post $post, array $attributes ): array {
		if ( ! isset( self::PLACES[ $attributes['variant'] ?? '' ] ) || ! $this->pages->active_definition( $post ) ) {
			return $attributes;
		}
		$key = (string) get_post_meta( $post->ID, Manager::KEY, true );
		foreach ( $this->places( $post ) as $id => $place ) {
			if ( ! str_starts_with( $id, $attributes['variant'] ) || ( $attributes['items'] ?? null ) !== $place['items'] ) {
				continue;
			}
			$chosen = $this->chosen( $key, $id );
			if ( null !== $chosen ) {
				$attributes['items'] = $this->cards( $chosen, $place['items'] );
			}
			break;
		}
		return $attributes;
	}

	public static function link( string $slug ): string {
		return '/chat?tpl=' . $slug;
	}

	/** The template behind a cover address, or an empty string for any other image. */
	public static function slug_from_cover( string $url ): string {
		return preg_match( '#/api/public/template-gallery/([A-Za-z0-9_-]+)/cover(?:\?|$)#D', $url, $match ) ? $match[1] : '';
	}

	/**
	 * @param list<array{slug: string, label: string}> $chosen    Chosen templates.
	 * @param list<array<string, mixed>>               $originals Items written in the page.
	 * @return list<array<string, mixed>>
	 */
	private function cards( array $chosen, array $originals ): array {
		$known = array();
		foreach ( $originals as $item ) {
			$known[ $this->slug( $item ) ] = $item;
		}
		$cards = array();
		foreach ( $chosen as $pick ) {
			$base    = $known[ $pick['slug'] ] ?? array_intersect_key( $originals[0], array_flip( array( 'from', 'to', 'ratio' ) ) );
			$cards[] = array(
				'label'  => $pick['label'],
				'alt'    => $pick['label'],
				'href'   => self::link( $pick['slug'] ),
				'image'  => '/api/public/template-gallery/' . $pick['slug'] . '/cover?format=webp',
				'picked' => true,
			) + $base;
		}
		return $cards;
	}

	/** @return array<string, array{title: string, items: list<array<string, mixed>>}> */
	private function places( WP_Post $post ): array {
		if ( ! isset( $this->parsed[ $post->ID ] ) ) {
			$places = array();
			$counts = array();
			$blocks = str_contains( $post->post_content, '?tpl=' ) ? parse_blocks( $post->post_content ) : array();
			while ( $blocks ) {
				$block   = array_shift( $blocks );
				$blocks  = array_merge( $block['innerBlocks'], $blocks );
				$variant = (string) ( $block['attrs']['variant'] ?? '' );
				$items   = 'appgpt/art' === $block['blockName'] && isset( self::PLACES[ $variant ] ) ? $this->template_items( $block['attrs']['items'] ?? null ) : array();
				if ( ! $items ) {
					continue;
				}
				$counts[ $variant ] = ( $counts[ $variant ] ?? 0 ) + 1;
				$more               = $counts[ $variant ] > 1;
				$places[ $variant . ( $more ? '-' . $counts[ $variant ] : '' ) ] = array(
					'title' => self::PLACES[ $variant ] . ( $more ? ' ' . number_format_i18n( $counts[ $variant ] ) : '' ),
					'items' => $items,
				);
			}
			$this->parsed[ $post->ID ] = $places;
		}
		return $this->parsed[ $post->ID ];
	}

	/**
	 * Items of a block made of app templates alone, so a choice never drops another kind of card.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function template_items( mixed $items ): array {
		$found = array();
		foreach ( is_array( $items ) ? $items : array() as $item ) {
			if ( ! is_array( $item ) || '' === $this->slug( $item ) ) {
				return array();
			}
			$found[] = $item;
		}
		return $found;
	}

	/** @param array<string, mixed> $item Card item. */
	private function slug( array $item ): string {
		return is_string( $item['href'] ?? null ) && preg_match( '#/chat\?tpl=([A-Za-z0-9_-]+)$#D', $item['href'], $match ) ? $match[1] : '';
	}

	/**
	 * @param list<array<string, mixed>> $items Items written in the page.
	 * @return list<array{slug: string, label: string}>
	 */
	private function originals( array $items ): array {
		return array_map(
			fn ( array $item ): array => array(
				'slug'  => $this->slug( $item ),
				'label' => (string) ( $item['label'] ?? '' ),
			),
			$items
		);
	}

	/**
	 * @param array<mixed> $items Submitted cards.
	 * @return list<array{slug: string, label: string}>|null
	 */
	private function sanitize( array $items ): ?array {
		if ( count( $items ) > self::LIMIT ) {
			return null;
		}
		$clean = array();
		foreach ( $items as $item ) {
			$slug  = is_array( $item ) && is_string( $item['slug'] ?? null ) ? $item['slug'] : '';
			$label = is_array( $item ) && is_string( $item['label'] ?? null ) ? sanitize_text_field( $item['label'] ) : '';
			if ( ! preg_match( '/^[A-Za-z0-9_-]{1,120}$/D', $slug ) || '' === $label || isset( $clean[ $slug ] ) ) {
				return null;
			}
			$clean[ $slug ] = compact( 'slug', 'label' );
		}
		return array_values( $clean );
	}

	/** @return list<array{slug: string, label: string}>|null */
	private function chosen( string $key, string $place ): ?array {
		$items = $this->stored()[ $key ][ $place ] ?? null;
		$items = is_array( $items ) ? $this->sanitize( $items ) : null;
		return $items ? $items : null;
	}

	/** @return array<string, mixed> */
	private function stored(): array {
		$stored = get_option( self::OPTION, array() );
		return is_array( $stored ) ? $stored : array();
	}

	private function page( string $key ): WP_Post|WP_Error {
		$post = $this->pages->find( $key );
		if ( ! $post || get_post_meta( $post->ID, Manager::KEY, true ) !== $key || ! $this->available( $post ) ) {
			return new WP_Error( 'appgpt_templates', 'این برگه کارت قالب ندارد یا فعال نیست.', array( 'status' => 404 ) );
		}
		return current_user_can( 'edit_post', $post->ID ) ? $post : new WP_Error( 'appgpt_forbidden', 'اجازه‌ی ویرایش این برگه را ندارید.', array( 'status' => 403 ) );
	}
}
