<?php

namespace AppGPT\Core\Pages;

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Plugin;
use AppGPT\Core\Seo\Crumbs;
use WP_HTML_Tag_Processor;
use WP_Post;

final class Landing {
	private const ASSETS = 'assets/landings/';

	private const DOORS = array(
		'/ai-photo-editor/'   => '/chat?mode=image',
		'/remove-background/' => '/chat?mode=image',
		'/ask-ai/'            => '/chat?mode=chat',
		'/assistants/'        => '/chat',
		'/pricing/'           => '/chat/pricing',
		'/models/'            => '/chat',
		'/ai-assistants/'     => '/chat/assistants',
		'/yaraneh/'           => '/chat/assistants',
		'/bazneshastegi/'     => '/chat/assistants',
		'/sana/'              => '/chat/assistants',
		'/tabir-khab/'        => '/chat/assistants',
		'/vam-ezdevaj/'       => '/chat/assistants',
	);

	public function __construct( private string $file, private Manager $pages, private View $view ) {}

	public function register(): void {
		add_filter( 'appgpt_core_render_content', array( $this, 'render' ), 10, 2 );
		add_filter( 'body_class', array( $this, 'body' ) );
		add_action( 'wp_head', array( $this, 'preload' ), 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 99 );
	}

	public function look( WP_Post $post ): string {
		$look = (string) ( $this->pages->active_definition( $post )['look'] ?? '' );
		return '' !== $look && str_contains( $post->post_content, 'appgpt-wrap' ) ? $look : '';
	}

	public function body( array $classes ): array {
		if ( '' !== $this->current() ) {
			$classes[] = 'appgpt-has-landing';
		}
		return $classes;
	}

	public function preload(): void {
		if ( '' !== $this->current() ) {
			$this->font();
		}
	}

	public function font(): void {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>', esc_url( $this->view->asset( 'assets/fonts/Estedad.woff2' ) ) );
	}

	public function assets(): void {
		$look = $this->current();
		if ( '' !== $look ) {
			$this->load( $look, $this->parts() );
		}
	}

	public function load( string $look, array $parts ): void {
		$this->enqueue( 'landing', array() );
		$needs = array( 'appgpt-landing' );
		foreach ( array( ...$parts, $look ) as $name ) {
			$this->enqueue( $name, $needs );
			$needs = array( 'appgpt-' . $name, ...$needs );
		}
	}

	public function render( string $content, WP_Post $post ): string {
		$look = $this->look( $post );
		if ( '' === $look || post_password_required( $post ) ) {
			return $content;
		}
		return $this->dress( $this->latest( $this->crumbs( $content ) ), $look, (string) ( $this->pages->active_definition( $post )['tone'] ?? '' ) );
	}

	public function dress( string $content, string $look, string $tone = '' ): string {
		$content = $this->links( $this->fill( $content ) );
		$style   = '' !== $tone ? ' style="' . esc_attr( "--tone:$tone;--tone-deep:color-mix(in srgb,$tone 93%,#14161c)" ) . '"' : '';
		return $this->sprite( $content ) . sprintf( '<div class="appgpt-landing appgpt-%1$s" data-look="%1$s" data-sample="0"%2$s>%3$s</div>', esc_attr( $look ), $style, $content );
	}

	public static function questions( string $html ): array {
		$items = array();
		preg_match_all( '#<section[^>]*\b(?:appgpt|data)-faq\b.*?</section>#s', $html, $sections );
		foreach ( $sections[0] as $section ) {
			preg_match_all( '#<details[^>]*>\s*<summary[^>]*>(.*?)</summary>(.*?)</details>#s', $section, $rows, PREG_SET_ORDER );
			foreach ( $rows as list( , $summary, $body ) ) {
				$question = self::plain( $summary );
				$answer   = trim( (string) preg_replace( '/\s+/u', ' ', wp_kses( $body, array( 'a' => array( 'href' => array() ) ) ) ) );
				if ( '' !== $question && '' !== $answer ) {
					$items[] = compact( 'question', 'answer' );
				}
			}
		}
		return $items;
	}

	public static function titles( string $html ): array {
		preg_match_all( '#<h1\b[^>]*>(.*?)</h1>#s', $html, $titles );
		return array_map( array( self::class, 'plain' ), $titles[1] );
	}

	public function tools( string $html ): array {
		$tools = array();
		if ( ! preg_match( '#<section[^>]*\bid="tools".*?</section>#s', $html, $section ) ) {
			return $tools;
		}
		preg_match_all( '#<a\b[^>]*href="(/[a-z-]+/)"[^>]*>(.*?)</a>#s', $section[0], $links, PREG_SET_ORDER );
		foreach ( $links as list( , $href, $body ) ) {
			$name = preg_match( '#<(b|h3|strong)\b[^>]*>(.*?)</\1>#s', $body, $title ) ? self::plain( $title[2] ) : self::plain( $body );
			if ( '' !== $name && '' !== $this->view->link( $href ) ) {
				$tools[ $name ] = $href;
			}
		}
		return $tools;
	}

	private function enqueue( string $name, array $needs ): void {
		$handle = 'appgpt-' . $name;
		if ( is_readable( $this->path( $name . '.css' ) ) ) {
			wp_enqueue_style( $handle, $this->view->asset( self::ASSETS . $name . '.css' ), array_filter( $needs, 'wp_style_is' ), Plugin::VERSION );
		}
		if ( is_readable( $this->path( $name . '.js' ) ) ) {
			wp_enqueue_script(
				$handle,
				$this->view->asset( self::ASSETS . $name . '.js' ),
				array_filter( $needs, 'wp_script_is' ),
				Plugin::VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	private static function plain( string $html ): string {
		return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	private function current(): string {
		$post = get_queried_object();
		return $post instanceof WP_Post ? $this->look( $post ) : '';
	}

	private function parts(): array {
		$post = get_queried_object();
		return $post instanceof WP_Post ? $this->pages->active_definition( $post )['parts'] ?? array() : array();
	}

	private function path( string $name ): string {
		return plugin_dir_path( $this->file ) . self::ASSETS . $name;
	}

	private function fill( string $content ): string {
		$content = (string) preg_replace_callback(
			'#<(section|p)\b[^>]*\bdata-needs="([a-z_.]+)".*?</\1>#s',
			fn ( array $section ): string => '' !== $this->view->value( array( 'text' => '{{' . $section[2] . '}}' ), 'text' ) ? $section[0] : '',
			$content
		);
		$content = str_replace( '%img%', $this->view->asset( self::ASSETS . 'img' ), $content );
		$content = (string) preg_replace_callback( '/\{\{total ([a-z0-9* ]+)\}\}/', fn ( array $token ): string => esc_html( $this->total( $token[1] ) ), $content );
		return (string) preg_replace_callback(
			'/\{\{(?:prices|brand|policy)\.[a-z_]+\}\}/',
			fn ( array $token ): string => esc_html( $this->view->value( array( 'text' => $token[0] ), 'text' ) ),
			$content
		);
	}

	private function total( string $parts ): string {
		$prices = $this->view->settings->get( 'prices' );
		$sum    = 0;
		foreach ( explode( ' ', $parts ) as $part ) {
			list( $name, $count ) = explode( '*', $part );
			$sum                 += (int) ( $prices[ $name ] ?? 0 ) * (int) $count;
		}
		return $this->view->number( $sum );
	}

	private function crumbs( string $content ): string {
		$crumbs = new Crumbs( $this->view->seo->breadcrumbs() );
		if ( ! $crumbs->links || '' === $crumbs->current ) {
			return $content;
		}
		$trail = '';
		foreach ( $crumbs->links as $link ) {
			$icon   = $link['home'] ? '<svg class="appgpt-icon" width="16" height="16" aria-hidden="true"><use href="#appgpt-icon-home" /></svg>' : '';
			$trail .= sprintf( '<a href="%s">%s%s</a><span aria-hidden="true">‹</span>', esc_url( $link['href'] ), $icon, esc_html( $link['label'] ) );
		}
		$trail .= '<b class="breadcrumb_last" aria-current="page">' . esc_html( $crumbs->current ) . '</b>';
		return (string) preg_replace_callback( '#(<nav\b[^>]*aria-label="مسیر صفحه"[^>]*>).*?</nav>#s', static fn ( array $nav ): string => $nav[1] . $trail . '</nav>', $content, 1 );
	}

	private function latest( string $content ): string {
		$queues = array();
		return (string) preg_replace_callback(
			'#<a href="[^"]*" data-latest="(post|agm_news)"(.*?<h3\b[^>]*>).*?</h3>#s',
			static function ( array $card ) use ( &$queues ): string {
				$queues[ $card[1] ] ??= get_posts(
					array(
						'post_type'   => $card[1],
						'numberposts' => 4,
					)
				);
				$post                 = array_shift( $queues[ $card[1] ] );
				if ( ! $post ) {
					return $card[0];
				}
				$photo = get_the_post_thumbnail(
					$post,
					'medium_large',
					array(
						'alt'     => '',
						'loading' => 'lazy',
					)
				);
				$body  = '' !== $photo ? (string) preg_replace( '#<span class="appgpt-khane-post-cover\b[^>]*>#', '$0' . addcslashes( $photo, '\\$' ), $card[2], 1 ) : $card[2];
				return sprintf( '<a href="%s"%s%s</h3>', esc_url( get_permalink( $post ) ), $body, esc_html( get_the_title( $post ) ) );
			},
			$content
		);
	}

	private function links( string $content ): string {
		$brand = $this->view->settings->get( 'brand' );
		$shops = array(
			'https://cafebazaar.ir/app/chat.appgpt' => (string) $brand['bazaar_url'],
			'https://myket.ir/app/chat.appgpt'      => (string) $brand['myket_url'],
			'/downloads/appgpt.apk'                 => (string) $brand['apk_url'],
		);
		$html  = new WP_HTML_Tag_Processor( $content );
		while ( $html->next_tag( array( 'tag_name' => 'A' ) ) ) {
			$href = $html->get_attribute( 'href' );
			if ( ! is_string( $href ) ) {
				continue;
			}
			if ( isset( $shops[ $href ] ) ) {
				if ( '' !== $shops[ $href ] ) {
					$html->set_attribute( 'href', $shops[ $href ] );
				} else {
					$html->remove_attribute( 'href' );
					$html->set_attribute( 'aria-disabled', 'true' );
				}
			} elseif ( str_starts_with( $href, '/' ) && '' === $this->view->link( $href ) ) {
				isset( self::DOORS[ $href ] ) ? $html->set_attribute( 'href', self::DOORS[ $href ] ) : $html->remove_attribute( 'href' );
			}
		}
		return $html->get_updated_html();
	}

	private function sprite( string $content ): string {
		preg_match_all( '/#(appgpt-icon-[a-z-]+)/', $content, $used );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		preg_match_all( '#<symbol id="([^"]+)".*?</symbol>#s', (string) file_get_contents( $this->path( 'icons.svg' ) ), $symbols );
		$icons = array_intersect_key( array_combine( $symbols[1], $symbols[0] ), array_flip( $used[1] ) );
		return $icons ? '<svg class="appgpt-icons" width="0" height="0" aria-hidden="true" focusable="false">' . implode( '', $icons ) . '</svg>' : '';
	}
}
