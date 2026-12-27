<?php

namespace AppGPT\Core\Magazine;

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Pages\Landing;
use WP_Post;
use WP_Query;
use WP_Term;
use WP_User;

final class Magazine {
	private const NEWS  = 'agm_news';
	private const TONES = array( '#68d6a4', '#ff9fbd', '#8fb4ff', '#ffcb5c', '#c9b3ff', '#ffae74' );
	private const PACE  = 200;

	public function __construct( private string $file, private View $view, private Landing $landing ) {}

	public function register(): void {
		add_filter( 'template_include', array( $this, 'template' ), 100 );
		add_filter( 'body_class', array( $this, 'body' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 99 );
		add_action( 'wp_head', array( $this, 'preload' ), 1 );
		add_filter( 'appgpt_core_magazine', array( $this, 'render' ) );
	}

	public function look(): string {
		if ( true !== $this->view->settings->get( 'magazine' )['enabled'] || is_feed() || is_embed() ) {
			return '';
		}
		return match ( true ) {
			is_404()                             => 'gomshode',
			is_search()                          => 'jostojo',
			is_singular( 'post' )                => 'maghale',
			is_singular( self::NEWS )            => 'khabar',
			is_post_type_archive( self::NEWS )   => 'akhbar',
			is_home()                            => 'blog',
			is_category()                        => 'daste',
			is_tag()                             => 'barchasb',
			is_author()                          => 'nevisande',
			default                              => '',
		};
	}

	public function template( string $template ): string {
		return '' !== $this->look() ? __DIR__ . '/shell.php' : $template;
	}

	public function body( array $classes ): array {
		if ( '' !== $this->look() ) {
			$classes[] = 'appgpt-has-landing';
		}
		return $classes;
	}

	public function preload(): void {
		if ( '' !== $this->look() ) {
			$this->landing->font();
		}
	}

	public function assets(): void {
		$look = $this->look();
		if ( '' !== $look ) {
			$this->landing->load( $look, array( 'majale' ) );
		}
	}

	public function render(): string {
		$look = $this->look();
		return '' !== $look ? $this->landing->dress( $this->part( $look ), $look, $this->tone() ) : '';
	}

	public function part( string $name, array $data = array() ): string {
		$magazine = $this;
		ob_start();
		include plugin_dir_path( $this->file ) . 'templates/magazine/' . $name . '.php';
		return (string) ob_get_clean();
	}

	public function icon( string $name, int $size = 20 ): string {
		return sprintf( '<svg class="appgpt-icon" width="%1$d" height="%1$d" aria-hidden="true"><use href="#appgpt-icon-%2$s" /></svg>', $size, esc_attr( $name ) );
	}

	public function avatar( int $size = 17, string $extra = '' ): string {
		return sprintf( '<span class="%s" aria-hidden="true">%s</span>', esc_attr( trim( 'appgpt-avatar ' . $extra ) ), $this->icon( 'logo', $size ) );
	}

	public function chat( string $text = '' ): string {
		return '' !== $text ? '/chat?q=' . rawurlencode( $text ) : '/chat';
	}

	public function number( int $value ): string {
		return $this->view->number( $value );
	}

	public function date( WP_Post $post, string $pattern = 'd MMMM y' ): string {
		return $this->view->date( (string) get_the_date( 'Y-m-d', $post ), $pattern );
	}

	public function time( WP_Post $post ): string {
		return $this->view->digits( (string) get_the_time( 'H:i', $post ) );
	}

	public function minutes( WP_Post $post ): int {
		$words = preg_split( '/\s+/u', wp_strip_all_tags( $post->post_content ), -1, PREG_SPLIT_NO_EMPTY );
		return max( 1, (int) ceil( count( (array) $words ) / self::PACE ) );
	}

	public function excerpt( WP_Post $post, int $words = 26 ): string {
		$about = 'page' === $post->post_type ? (string) get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true ) : '';
		return wp_trim_words( wp_strip_all_tags( '' !== $about ? $about : get_the_excerpt( $post ) ), $words, '…' );
	}

	public function author( WP_Post $post ): WP_User {
		return new WP_User( (int) $post->post_author );
	}

	public function initial( string $name ): string {
		return mb_substr( trim( $name ), 0, 1 );
	}

	public function blog(): string {
		return $this->archive( 'post', '/blog/' );
	}

	public function news(): string {
		return $this->archive( self::NEWS, '/news/' );
	}

	public function category( WP_Post $post ): ?WP_Term {
		$plain = (int) get_option( 'default_category' );
		$terms = array_filter( get_the_category( $post->ID ), static fn ( WP_Term $term ): bool => $term->term_id !== $plain );
		return array_values( $terms )[0] ?? null;
	}

	public function categories(): array {
		$terms = get_categories(
			array(
				'hide_empty' => true,
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);
		$plain = (int) get_option( 'default_category' );
		return array_values( array_filter( $terms, static fn ( WP_Term $term ): bool => $term->term_id !== $plain ) );
	}

	public function article( WP_Post $post ): Article {
		return new Article( $post );
	}

	public function related( WP_Post $post, int $limit ): array {
		$news  = self::NEWS === $post->post_type;
		$query = array(
			'post_type'           => $post->post_type,
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'post__not_in'        => array( $post->ID ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'has_password'        => false,
		);
		$same  = $news ? array() : get_posts( $query + array( 'category__in' => wp_get_post_categories( $post->ID ) ) );
		if ( count( $same ) < $limit ) {
			$query['post__not_in']   = array( $post->ID, ...wp_list_pluck( $same, 'ID' ) );
			$query['posts_per_page'] = $limit - count( $same );
			$same                    = array( ...$same, ...get_posts( $query ) );
		}
		return $same;
	}

	public function posts(): array {
		global $wp_query;
		return array_values( array_filter( $wp_query->posts ?? array(), static fn ( mixed $post ): bool => $post instanceof WP_Post ) );
	}

	public function total(): int {
		global $wp_query;
		return (int) $wp_query->found_posts;
	}

	public function days(): array {
		$days = array();
		foreach ( $this->posts() as $post ) {
			$days[ $this->date( $post, 'EEEE d MMMM' ) ][] = $post;
		}
		return $days;
	}

	public function matches( string $type ): int {
		$query = new WP_Query(
			array(
				's'              => get_search_query( false ),
				'post_type'      => $type,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		return $query->found_posts;
	}

	public function mark( string $text, string $word ): string {
		$safe = esc_html( $text );
		$word = esc_html( trim( $word ) );
		return '' !== $word ? (string) preg_replace( '/' . preg_quote( $word, '/' ) . '/iu', '<mark>$0</mark>', $safe, 1 ) : $safe;
	}

	public function pages(): string {
		$links = paginate_links(
			array(
				'type'      => 'array',
				'mid_size'  => 1,
				'prev_text' => 'تازه‌تر',
				'next_text' => 'قدیمی‌تر',
			)
		);
		if ( ! $links ) {
			return '';
		}
		return '<nav class="appgpt-wrap appgpt-majale-pages" aria-label="صفحه‌بندی">' . (string) preg_replace_callback( '/>(\d+)</', fn ( array $page ): string => '>' . $this->view->digits( $page[1] ) . '<', implode( '', $links ) ) . '</nav>';
	}

	public function questions( string $title ): array {
		$lines = preg_split( '/\R+/u', (string) $this->view->settings->get( 'magazine' )['questions'], -1, PREG_SPLIT_NO_EMPTY );
		$items = array();
		foreach ( array_slice( (array) $lines, 0, 4 ) as $line ) {
			$items[ $line ] = $this->chat( $line . ' موضوع: ' . $title );
		}
		return $items;
	}

	private function archive( string $type, string $path ): string {
		$link = get_post_type_archive_link( $type );
		return is_string( $link ) && '' !== $link ? $link : home_url( $path );
	}

	private function tone(): string {
		$object = get_queried_object();
		$term   = $object instanceof WP_Post ? $this->category( $object ) : $object;
		return $term instanceof WP_Term && 'category' === $term->taxonomy ? self::TONES[ $term->term_id % count( self::TONES ) ] : '';
	}
}
