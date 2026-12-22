<?php
/**
 * Registers the dynamic blocks, editor, managed template, and front-end assets.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Blocks;

use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Pages\Templates;
use AppGPT\Core\Plugin;
use WP_Block;
use WP_Post;

final class Library {
	/** @var array<string, array<string, mixed>> */
	private array $blocks = array();

	private const STYLES = array(
		'site-header'        => array( 'logo', 'button' ),
		'site-footer'        => array( 'logo' ),
		'try-box'            => array( 'button' ),
		'example-gallery'    => array( 'button' ),
		'art'                => array( 'button' ),
		'trend'              => array( 'art' ),
		'tool-card'          => array( 'badge' ),
		'related-tools'      => array( 'tool-card' ),
		'model-card'         => array( 'badge' ),
		'cta-banner'         => array( 'button' ),
		'price-card'         => array( 'button', 'badge' ),
		'legal-document'     => array( 'toc' ),
		'download-cards'     => array( 'button', 'step-list' ),
		'pricing-calculator' => array( 'button', 'comparison-table' ),
		'latest-posts'       => array( 'post-card' ),
	);

	public function __construct( private string $file, private Manager $pages, private View $view, private Templates $templates ) {}

	public function register(): void {
		( new TemplateParts() )->register();
		add_action( 'init', array( $this, 'blocks' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor' ) );
		add_action( 'enqueue_block_assets', array( $this, 'editor_canvas' ) );
		add_action( 'wp_head', array( $this, 'head' ), 0 );
		add_filter( 'language_attributes', array( $this, 'language' ) );
		add_filter( 'body_class', array( $this, 'body' ) );
		add_filter( 'block_categories_all', array( $this, 'category' ) );
		add_filter( 'pre_render_block', array( $this, 'skip_hidden_section' ), 10, 2 );
		add_filter( 'appgpt_core_schema', array( new FaqSchema( $this->pages, $this->view ), 'graph' ), 30 );
	}

	public function blocks(): void {
		$paths = glob( __DIR__ . '/*/block.json' );
		foreach ( is_array( $paths ) ? $paths : array() as $path ) {
			$name     = basename( dirname( $path ) );
			$metadata = wp_json_file_decode( $path, array( 'associative' => true ) );
			if ( ! is_array( $metadata ) ) {
				continue;
			}
			$this->blocks[ $name ] = $metadata;
			register_block_type( $path, array( 'render_callback' => array( $this, 'render' ) ) );
		}

		register_nav_menus(
			array(
				'appgpt-primary'        => 'اپ جی‌پی‌تی · منوی اصلی',
				'appgpt-footer-tools'   => 'اپ جی‌پی‌تی · ابزارها',
				'appgpt-footer-company' => 'اپ جی‌پی‌تی · اپ جی‌پی‌تی',
				'appgpt-footer-support' => 'اپ جی‌پی‌تی · پشتیبانی',
			)
		);
		register_block_template(
			'appgpt-core//managed-page',
			array(
				'title'      => 'برگه‌ی اپ جی‌پی‌تی',
				'post_types' => array( 'page' ),
				'content'    => '<!-- wp:template-part {"slug":"appgpt-core-header","area":"header","tagName":"div"} /--><!-- wp:group {"tagName":"main","anchor":"main","layout":{"type":"default"}} --><main id="main" class="wp-block-group"><!-- wp:post-content /--></main><!-- /wp:group --><!-- wp:template-part {"slug":"appgpt-core-footer","area":"footer","tagName":"div"} /-->',
			)
		);
	}

	/** @param array<string, mixed> $attributes Normalized block attributes. */
	public function render( array $attributes, string $content, WP_Block $block ): string {
		$name    = substr( (string) $block->name, strlen( 'appgpt/' ) );
		$managed = $this->managed();
		if ( ! isset( $this->blocks[ $name ] ) || ( ! $managed && ! ( wp_is_serving_rest_request() && current_user_can( 'edit_posts' ) ) ) ) {
			return '';
		}
		$post = get_queried_object();
		if ( 'art' === $name && $post instanceof WP_Post ) {
			$attributes = $this->templates->apply( $post, $attributes );
		}
		$html = $this->view->part( $name, $attributes, $content );
		if ( $managed && '' !== $html ) {
			$this->assets( $name );
		}
		return $html;
	}

	/** @param array<string, mixed> $block Parsed block. */
	public function skip_hidden_section( ?string $rendered, array $block ): ?string {
		return 'appgpt/section' === ( $block['blockName'] ?? '' ) && false === ( $block['attrs']['enabled'] ?? true ) ? '' : $rendered;
	}

	private function managed(): bool {
		$post = get_queried_object();
		return $post instanceof WP_Post && ( null !== $this->pages->active_definition( $post ) || '' !== $this->pages->article_type( $post ) );
	}

	public function language( string $attributes ): string {
		return $this->managed() ? 'lang="fa-IR" dir="rtl"' : $attributes;
	}

	/** @param list<string> $classes Existing body classes.
	 * @return list<string>
	 */
	public function body( array $classes ): array {
		if ( $this->managed() ) {
			$classes[] = 'appgpt-managed';
		}
		return $classes;
	}

	public function head(): void {
		if ( $this->managed() ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>', esc_url( $this->view->asset( 'assets/fonts/Vazirmatn.woff2' ) ) );
			// A classic theme sets data-theme itself; a second source would mix light and dark on one page.
			if ( ! wp_is_block_theme() ) {
				return;
			}
			wp_print_inline_script_tag( "let t='';try{t=localStorage.getItem('appgpt-theme')}catch{}document.documentElement.dataset.theme=t==='light'||t==='dark'?t:matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'" );
		}
	}

	/** @param array<array<string, mixed>> $categories Existing block categories.
	 * @return array<array<string, mixed>>
	 */
	public function category( array $categories ): array {
		$categories[] = array(
			'slug'  => 'appgpt',
			'title' => 'اپ جی‌پی‌تی',
		);
		return $categories;
	}

	public function editor(): void {
		foreach ( array_keys( $this->blocks ) as $name ) {
			$this->styles( $name );
		}
		$script = is_readable( plugin_dir_path( $this->file ) . 'build/editor.js' ) ? 'build/editor.js' : 'src/Blocks/editor.js';
		$handle = 'appgpt-block-editor';
		wp_enqueue_script( $handle, $this->view->asset( $script ), array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-server-side-render' ), Plugin::VERSION, true );
		wp_add_inline_script( $handle, 'window.appgptBlocks = ' . wp_json_encode( array_values( $this->blocks ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
	}

	public function editor_canvas(): void {
		if ( is_admin() && get_current_screen()?->is_block_editor() ) {
			foreach ( array_keys( $this->blocks ) as $name ) {
				$this->styles( $name );
			}
		}
	}

	private function assets( string $name ): void {
		$this->styles( $name );
		if ( in_array( $name, array( 'marquee-columns', 'category-strip', 'art' ), true ) ) {
			wp_enqueue_script( 'appgpt-marquee', $this->view->asset( 'assets/js/marquee.js' ), array(), Plugin::VERSION, true );
		}
		$path = 'src/Blocks/' . $name . '/view.js';
		if ( is_readable( plugin_dir_path( $this->file ) . $path ) ) {
			wp_enqueue_script( 'appgpt-block-' . $name, $this->view->asset( $path ), array(), Plugin::VERSION, true );
		}
	}

	private function styles( string $name ): void {
		wp_register_style( 'appgpt-tokens', $this->view->asset( 'assets/css/tokens.css' ), array(), Plugin::VERSION );
		wp_register_style( 'appgpt-block-base', $this->view->asset( 'assets/css/blocks.css' ), array( 'appgpt-tokens' ), Plugin::VERSION );
		$dependencies = array( 'appgpt-block-base' );
		foreach ( self::STYLES[ $name ] ?? array() as $dependency ) {
			$this->styles( $dependency );
			$dependencies[] = 'appgpt-block-' . $dependency;
		}
		$path = 'src/Blocks/' . $name . '/style.css';
		if ( is_readable( plugin_dir_path( $this->file ) . $path ) ) {
			wp_enqueue_style( 'appgpt-block-' . $name, $this->view->asset( $path ), $dependencies, Plugin::VERSION );
		} else {
			wp_enqueue_style( 'appgpt-block-base' );
		}
	}
}
