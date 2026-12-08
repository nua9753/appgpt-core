<?php
/**
 * WordPress article and archive rendering.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Pages;

use AppGPT\Core\Blocks\View;
use WP_Post;
use WP_Query;
use WP_Term;

final class Archive {
	public function __construct( private Manager $pages, private View $view ) {}

	public function register(): void {
		add_shortcode( 'appgpt_archive', array( $this, 'render' ) );
		add_filter( 'appgpt_core_render_content', array( $this, 'single' ), 10, 2 );
		add_filter( 'appgpt_core_schema', array( $this, 'schema' ), 28 );
		add_filter( 'appgpt_core_canonical', array( $this, 'canonical' ) );
		add_filter( 'request', array( $this, 'pagination' ) );
		add_filter( 'redirect_canonical', array( $this, 'redirect' ) );
		add_filter( 'query_vars', static fn( array $vars ): array => array_merge( $vars, array( 'appgpt_topic' ) ) );
		add_action( 'init', array( $this, 'fields' ) );
		add_filter( 'register_post_type_args', array( $this, 'free_news_path' ), 20, 2 );
		add_action( 'init', array( $this, 'news_rule' ) );
		add_action( 'init', array( $this, 'refresh_rules' ), 99 );
		add_filter( 'post_link', array( $this, 'news_link' ), 10, 2 );
		add_action( 'template_redirect', array( $this, 'news_redirect' ), 1 );
	}

	/** News posts live under /news/{slug}/, apart from blog posts. */
	public function news_rule(): void {
		add_rewrite_rule( '^news/(?!page/|feed/?$)([^/]+)/?$', 'index.php?name=$matches[1]', 'top' );
	}

	public function news_link( string $link, WP_Post $post ): string {
		return $this->is_news( $post ) && '' !== $post->post_name && 'publish' === $post->post_status ? home_url( '/news/' . $post->post_name . '/' ) : $link;
	}

	/** Old /blog/{slug}/ addresses of news posts (and the reverse) move permanently to the right section. */
	public function news_redirect(): void {
		global $wp;
		if ( ! is_singular( 'post' ) || is_preview() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
			return;
		}
		$request = (string) $wp->request;
		$news    = $this->is_news( $post );
		if ( ( $news && str_starts_with( $request, 'blog/' ) ) || ( ! $news && str_starts_with( $request, 'news/' ) ) ) {
			wp_safe_redirect( get_permalink( $post ), 301 );
			exit;
		}
	}

	private function is_news( WP_Post $post ): bool {
		$slug = (string) ( $this->view->settings->get( 'brand' )['news_category'] ?? '' );
		return '' !== $slug && 'post' === $post->post_type && has_category( $slug, $post );
	}

	/**
	 * The site theme registers an `agm_news` post type whose archive takes over /news.
	 * Move it out of the way so the managed news page answers that address.
	 *
	 * @param array<string, mixed> $args Post type arguments.
	 * @return array<string, mixed>
	 */
	public function free_news_path( array $args, string $type ): array {
		if ( 'agm_news' === $type ) {
			$args['has_archive'] = false;
			$args['rewrite']     = array(
				'slug'       => 'agm-news',
				'with_front' => false,
			);
		}
		return $args;
	}

	public function refresh_rules(): void {
		if ( get_option( 'appgpt_core_rules' ) !== \AppGPT\Core\Plugin::VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'appgpt_core_rules', \AppGPT\Core\Plugin::VERSION, false );
		}
	}

	public function fields(): void {
		foreach ( array( 'appgpt_post_prompt', 'appgpt_news_source' ) as $name ) {
			register_post_meta(
				'post',
				$name,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => static fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
				)
			);
		}
	}

	/** @param array<string, mixed> $query WordPress request.
	 * @return array<string, mixed>
	 */
	public function pagination( array $query ): array {
		global $wp;
		if ( preg_match( '#^(blog|news)/page/([1-9][0-9]*)/?$#D', (string) $wp->request, $parts ) ) {
			$archive = $this->pages->published_archive( $parts[1] );
			if ( $archive ) {
				unset( $query['error'], $query['name'], $query['pagename'], $query['page'] );
				$query['page_id'] = $archive->ID;
				$query['paged']   = (int) $parts[2];
			}
		}
		return $query;
	}

	public function canonical( string $url ): string {
		$paged = $this->paged_url();
		return '' !== $paged ? $paged : $url;
	}

	public function redirect( string|false $url ): string|false {
		return $this->paged_url() ? false : $url;
	}

	private function paged_url(): string {
		global $wp;
		$type = $this->archive_key();
		$page = (int) get_query_var( 'paged' );
		return $type && $page > 1 && str_starts_with( (string) $wp->request, $type . '/page/' ) ? home_url( '/' . $type . '/page/' . $page . '/' ) : '';
	}

	private function archive_key(): string {
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || ! $this->pages->active_definition( $post ) ) {
			return '';
		}
		$key = get_post_meta( $post->ID, Manager::KEY, true );
		return in_array( $key, array( 'blog', 'news' ), true ) ? $key : '';
	}

	private function posts( string $type, int $limit = 9, int $page = 1, int $except = 0 ): WP_Query {
		$brand = $this->view->settings->get( 'brand' );
		$news  = get_term_by( 'slug', (string) $brand['news_category'], 'category' );
		$args  = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'posts_per_page'      => $limit,
			'paged'               => $page,
			'has_password'        => false,
		);
		if ( 'news' === $type ) {
			if ( $news instanceof WP_Term ) {
				$args['category__in'] = array( $news->term_id );
			} else {
				$args['post__in'] = array( 0 );
			}
		} elseif ( $news instanceof WP_Term ) {
			$args['category__not_in'] = array( $news->term_id );
		}
		if ( $except > 0 ) {
			$args['post__not_in'] = array( $except );
		} else {
			$slug = sanitize_title( (string) get_query_var( 'appgpt_topic' ) );
			if ( '' !== $slug ) {
				$args[ 'news' === $type ? 'tag' : 'category_name' ] = $slug;
			}
		}
		return new WP_Query( $args );
	}

	/** @param list<WP_Post|int> $posts Published posts. */
	private function cards( array $posts, string $type, bool $featured = false ): string {
		$cards = '';
		foreach ( $posts as $item ) {
			$post = get_post( $item );
			if ( ! $post ) {
				continue;
			}
			$categories = get_the_category( $post->ID );
			$timestamp  = get_post_timestamp( $post );
			$date       = 'news' === $type && $timestamp ? $this->view->date( wp_date( 'Y-m-d', $timestamp ) ) . ' · ' . $this->view->digits( wp_date( 'H:i', $timestamp ) ) : '';
			$cards     .= $this->view->block(
				'post-card',
				array(
					'title'        => get_the_title( $post ),
					'alt'          => get_the_title( $post ),
					'excerpt'      => get_the_excerpt( $post ),
					'href'         => get_permalink( $post ),
					'attachmentId' => (int) get_post_thumbnail_id( $post ),
					'category'     => $categories[0]->name ?? '',
					'readTime'     => $date,
					'layout'       => $featured ? 'horizontal' : 'vertical',
				)
			);
		}
		return $cards;
	}

	public function render(): string {
		$type = $this->archive_key();
		if ( '' === $type ) {
			return '';
		}
		$page  = max( 1, (int) get_query_var( 'paged' ) );
		$query = $this->posts( $type, 9, $page );
		$terms = 'news' === $type ? get_tags( array( 'hide_empty' => true ) ) : get_categories(
			array(
				'hide_empty' => true,
				'number'     => 5,
			)
		);
		$base  = home_url( '/' . $type . '/' );
		$chips = '<a href="' . esc_url( $base ) . '">همه</a>';
		foreach ( $terms as $term ) {
			$chips .= '<a href="' . esc_url( add_query_arg( 'appgpt_topic', $term->slug, $base ) ) . '">' . esc_html( $term->name ) . '</a>';
		}
		$page_nav = '';
		$last     = min( $page + 2, $query->max_num_pages );
		for ( $i = max( 1, $page - 2 ); $i <= $last; ++$i ) {
			$link      = 1 === $i ? $base : $base . 'page/' . $i . '/';
			$topic     = sanitize_title( (string) get_query_var( 'appgpt_topic' ) );
			$link      = $topic ? add_query_arg( 'appgpt_topic', $topic, $link ) : $link;
			$page_nav .= '<a href="' . esc_url( $link ) . '"' . ( $i === $page ? ' aria-current="page"' : '' ) . '>' . esc_html( $this->view->number( $i ) ) . '</a>';
		}
		$posts    = $query->posts;
		$featured = 1 === $page && $posts ? $this->cards( array( array_shift( $posts ) ), $type, true ) : '';
		$body     = $this->cards( $posts, $type );
		return '<div class="ag-archive">' . $featured
			. '<nav aria-label="دسته‌بندی مطالب" class="ag-archive-nav">' . $chips . '</nav>'
			. ( $body ? '<div class="ag-page-grid">' . $body . '</div>' : ( $featured ? '' : '<p>هنوز مطلبی در این دسته منتشر نشده است.</p>' ) )
			. ( $query->max_num_pages > 1 ? '<nav aria-label="صفحه‌بندی" class="ag-archive-nav">' . $page_nav . '</nav>' : '' )
			. ( 'blog' === $type ? $this->related_tools() : '' ) . '</div>';
	}

	private function related_tools(): string {
		return $this->view->block(
			'related-tools',
			array(
				'title' => 'ابزارهای پرطرفدار',
				'items' => array(
					array(
						'title' => 'ساخت عکس با هوش مصنوعی',
						'href'  => '/ai-image',
						'icon'  => 'image',
					),
					array(
						'title' => 'ساخت ویدیو با هوش مصنوعی',
						'href'  => '/ai-video',
						'icon'  => 'video',
					),
					array(
						'title' => 'ساخت آهنگ با هوش مصنوعی',
						'href'  => '/ai-music',
						'icon'  => 'music',
					),
				),
			)
		);
	}

	public function single( string $body, WP_Post $post ): string {
		$type = $this->pages->article_type( $post );
		if ( '' === $type || post_password_required( $post ) ) {
			return $body;
		}
		$profile  = $this->view->block(
			'author-box',
			array(
				'name'      => (string) get_the_author_meta( 'display_name', (int) $post->post_author ),
				'published' => get_the_date( 'Y-m-d', $post ),
				'updated'   => get_the_modified_date( 'Y-m-d', $post ),
			)
		);
		$headings = array();
		$body     = (string) preg_replace_callback(
			'#<h([23])\b([^>]*)>(.*?)</h\1>#is',
			static function ( array $parts ) use ( &$headings ): string {
				$tag = new \WP_HTML_Tag_Processor( $parts[0] );
				$tag->next_tag();
				$id = $tag->get_attribute( 'id' );
				if ( ! is_string( $id ) || '' === $id ) {
					$id = 'appgpt-heading-' . ( count( $headings ) + 1 );
					$tag->set_attribute( 'id', $id );
				}
				$headings[] = array(
					'label' => trim( wp_strip_all_tags( $parts[3] ) ),
					'href'  => '#' . rawurlencode( $id ),
					'level' => (int) $parts[1],
				);
				return $tag->get_updated_html();
			},
			$body
		);
		$toc      = 'blog' === $type ? $this->view->block(
			'toc',
			array(
				'items'  => $headings,
				'sticky' => true,
			)
		) : '';
		$prompt   = (string) get_post_meta( $post->ID, 'appgpt_post_prompt', true );
		if ( 'blog' === $type && '' !== trim( $prompt ) && preg_match_all( '#</p>#i', $body, $paragraphs, PREG_OFFSET_CAPTURE ) >= 2 ) {
			$offset = $paragraphs[0][1][1] + 4;
			$body   = substr( $body, 0, $offset ) . '<h2>با هوش مصنوعی بساز</h2>' . $this->view->block( 'try-box', array( 'prompt' => $prompt ) ) . substr( $body, $offset );
		}
		$source  = esc_url( (string) get_post_meta( $post->ID, 'appgpt_news_source', true ), array( 'http', 'https' ) );
		$picture = $this->view->image(
			array(
				'attachmentId' => (int) get_post_thumbnail_id( $post ),
				'eager'        => true,
			),
			1280,
			720,
			'ag-article-image',
			'(max-width: 767px) 100vw, 720px'
		);
		$caption = get_the_post_thumbnail_caption( $post );
		$figure  = $picture ? '<figure>' . $picture . ( $caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : '' ) . '</figure>' : '';
		$related = $this->cards( $this->posts( $type, 3, 1, $post->ID )->posts, $type );
		return '<article class="ag-article">' . $this->view->block( 'breadcrumb' ) . '<h1>' . esc_html( get_the_title( $post ) ) . '</h1>' . $profile
			. $figure . '<div class="ag-article-layout"><aside>' . $toc . '</aside><div class="ag-article-copy">' . $body . '</div></div>'
			. ( 'news' === $type && $source ? '<p><a href="' . $source . '">منبع خبر</a></p>' : '' )
			. ( 'blog' === $type ? $this->related_tools() : '' )
			. ( $related ? '<h2>' . ( 'news' === $type ? 'خبرهای مرتبط' : 'مطالب مرتبط' ) . '</h2><div class="ag-page-grid">' . $related . '</div>' : '' )
			. $this->view->block(
				'cta-banner',
				array(
					'title' => 'با یک درخواست شروع کنید',
					'href'  => '/chat',
				)
			) . '</article>';
	}

	/** @param array<string, mixed> $graph Rank Math graph.
	 * @return array<string, mixed>
	 */
	public function schema( array $graph ): array {
		$type = $this->archive_key();
		$post = get_queried_object();
		if ( $type ) {
			$list = array();
			foreach ( $this->posts( $type, 9, max( 1, (int) get_query_var( 'paged' ) ) )->posts as $item ) {
				$list[] = array(
					'@type'    => 'ListItem',
					'position' => count( $list ) + 1,
					'url'      => get_permalink( $item ),
					'name'     => get_the_title( $item ),
				);
			}
			$graph['appgptArchive'] = array(
				'@type'           => 'ItemList',
				'itemListElement' => $list,
			);
			if ( 'blog' === $type && isset( $graph['WebPage'] ) && is_array( $graph['WebPage'] ) ) {
				$graph['WebPage']['@type'] = 'Blog';
			}
			return $graph;
		}
		if ( ! $post instanceof WP_Post ) {
			return $graph;
		}
		$type = $this->pages->article_type( $post );
		if ( '' === $type ) {
			return $graph;
		}
		$schema_type = 'news' === $type ? 'NewsArticle' : 'BlogPosting';
		foreach ( $graph as $key => $node ) {
			if ( is_array( $node ) && array_intersect( (array) ( $node['@type'] ?? array() ), array( 'Article', 'BlogPosting', 'NewsArticle' ) ) ) {
				$node['@type'] = $schema_type;
				$graph[ $key ] = $node;
				return $graph;
			}
		}
		$graph['appgptArticle'] = array(
			'@type'         => $schema_type,
			'headline'      => get_the_title( $post ),
			'url'           => get_permalink( $post ),
			'datePublished' => get_the_date( DATE_W3C, $post ),
			'dateModified'  => get_the_modified_date( DATE_W3C, $post ),
			'author'        => array(
				'@type' => 'Person',
				'name'  => (string) get_the_author_meta( 'display_name', (int) $post->post_author ),
			),
			'publisher'     => array(
				'@type' => 'Organization',
				'name'  => 'اپ جی‌پی‌تی',
				'logo'  => $this->view->asset( 'assets/logo/appgpt-mark-black.png' ),
			),
			'image'         => get_the_post_thumbnail_url( $post, 'full' ),
		);
		return $graph;
	}
}
