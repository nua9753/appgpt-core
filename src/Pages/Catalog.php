<?php
/**
 * Catalog views and schema, based on published WordPress pages.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Pages;

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Plugin;
use WP_Post;

final class Catalog {
	private const TOOLS  = array(
		'image'     => array(
			'هوش مصنوعی عکس',
			'image',
			array(
				'ai-image'           => 'ساخت عکس با هوش مصنوعی',
				'ai-profile-picture' => 'هوش مصنوعی عکس پروفایل',
			),
		),
		'video'     => array(
			'ساخت ویدیو با هوش مصنوعی',
			'video',
			array(
				'ai-video'       => 'ساخت ویدیو با هوش مصنوعی',
				'image-to-video' => 'هوش مصنوعی تبدیل عکس به ویدیو',
			),
		),
		'music'     => array( 'ساخت آهنگ با هوش مصنوعی', 'music', array( 'ai-music' => 'ساخت آهنگ با هوش مصنوعی' ) ),
		'face'      => array(
			'هوش مصنوعی چهره',
			'image',
			array(
				'ai-face'    => 'هوش مصنوعی چهره',
				'face-aging' => 'عکس پیری خود را ببینید',
			),
		),
		'edit'      => array(
			'ادیت عکس با هوش مصنوعی',
			'image',
			array(
				'photo-editor'      => 'ادیت عکس با هوش مصنوعی',
				'remove-background' => 'حذف بک گراند عکس',
			),
		),
		'writing'   => array(
			'هوش مصنوعی تولید محتوا رایگان',
			'list',
			array(
				'ai-writer'        => 'هوش مصنوعی تولید محتوا رایگان',
				'ai-study-planner' => 'هوش مصنوعی برنامه ریزی درسی',
			),
		),
		'design'    => array(
			'طراحی داخلی با هوش مصنوعی رایگان',
			'image',
			array(
				'ai-interior-design' => 'طراحی داخلی با هوش مصنوعی رایگان',
				'ai-fashion-design'  => 'طراحی لباس با هوش مصنوعی',
			),
		),
		'translate' => array(
			'ترجمه فایل pdf انگلیسی به فارسی',
			'list',
			array(
				'translate-pdf'   => 'ترجمه فایل pdf انگلیسی به فارسی',
				'translate-image' => 'ترجمه عکس انگلیسی به فارسی',
			),
		),
	);
	private const MODELS = array(
		'text'  => array(
			'متن و چت',
			'',
			array(
				'models/chatgpt'  => 'چت جی بی تی',
				'models/claude'   => 'کلود',
				'models/gemini'   => 'جمینای',
				'models/deepseek' => 'هوش مصنوعی دیپ سیک',
			),
		),
		'image' => array(
			'عکس',
			'',
			array(
				'models/nano-banana' => 'نانو بنانا',
				'models/midjourney'  => 'میدجرنی',
				'models/flux'        => 'هوش مصنوعی فلاکس',
			),
		),
		'video' => array(
			'ویدیو',
			'',
			array(
				'models/kling'  => 'Kling ai هوش مصنوعی',
				'models/runway' => 'هوش مصنوعی Runway',
				'models/veo'    => 'خرید اکانت veo 3',
			),
		),
		'audio' => array(
			'صدا و موسیقی',
			'',
			array(
				'models/suno'       => 'سونو',
				'models/elevenlabs' => 'ElevenLabs هوش مصنوعی',
			),
		),
	);

	/** @var array<string, array<string, list<array<string, mixed>>>> */
	private array $cache = array();

	public function __construct( private View $view, private Manager $pages ) {}

	public function register(): void {
		add_action( 'init', array( $this, 'fields' ) );
		add_shortcode( 'appgpt_catalog', array( $this, 'render' ) );
		add_filter( 'appgpt_core_schema', array( $this, 'schema' ), 27 );
	}

	public function fields(): void {
		foreach ( array( 'appgpt_tool_group', 'appgpt_model_group', 'appgpt_catalog_keyword', 'appgpt_catalog_icon' ) as $meta ) {
			register_post_meta(
				'page',
				$meta,
				array(
					'single'            => true,
					'type'              => 'string',
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => static fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
				)
			);
		}
	}

	/** @return array<string, list<array<string, mixed>>> */
	private function groups( string $type ): array {
		if ( isset( $this->cache[ $type ] ) ) {
			return $this->cache[ $type ];
		}
		$groups = 'tools' === $type ? self::TOOLS : self::MODELS;
		$lists  = array_fill_keys( array_keys( $groups ), array() );
		$ids    = array();
		foreach ( $groups as $key => list( , $icon, $paths ) ) {
			foreach ( $paths as $path => $keyword ) {
				$post = get_page_by_path( $path, OBJECT, array( 'page' ) );
				if ( $post instanceof WP_Post && 'publish' === $post->post_status ) {
					$lists[ $key ][]  = $this->card( $post, $keyword, $icon );
					$ids[ $post->ID ] = true;
				}
			}
		}
		$meta      = 'tools' === $type ? 'appgpt_tool_group' : 'appgpt_model_group';
		$published = get_pages(
			array(
				'post_status' => 'publish',
				'sort_column' => 'menu_order,post_title',
			)
		);
		foreach ( is_array( $published ) ? $published : array() as $post ) {
			$key   = (string) get_post_meta( $post->ID, $meta, true );
			$title = (string) get_post_meta( $post->ID, 'appgpt_catalog_keyword', true );
			if ( isset( $lists[ $key ] ) && ! isset( $ids[ $post->ID ] ) && '' !== $title ) {
				$lists[ $key ][] = $this->card( $post, $title, (string) get_post_meta( $post->ID, 'appgpt_catalog_icon', true ) );
			}
		}
		$this->cache[ $type ] = $lists;
		return $lists;
	}

	/** @return array<string, mixed> */
	private function card( WP_Post $post, string $keyword, string $icon ): array {
		return array(
			'title'       => $keyword,
			'name'        => $keyword,
			'description' => $post->post_excerpt,
			'icon'        => $icon,
			'href'        => (string) get_permalink( $post ),
		);
	}

	private function key(): string {
		$post = get_queried_object();
		return $post instanceof WP_Post && $this->pages->active_definition( $post ) ? (string) get_post_meta( $post->ID, Manager::KEY, true ) : '';
	}

	/** @param array<string, mixed>|string $attrs Catalog control attributes. */
	public function render( array|string $attrs ): string {
		$type = $this->key();
		if ( ! in_array( $type, array( 'tools', 'models' ), true ) ) {
			return '';
		}
		$lists = $this->groups( $type );
		if ( is_array( $attrs ) && 'count' === ( $attrs['part'] ?? '' ) ) {
			return '<p class="ag-hero-lead">' . esc_html( $this->view->number( array_sum( array_map( 'count', $lists ) ) ) ) . ' ابزار منتشرشده</p>';
		}
		$groups   = 'tools' === $type ? self::TOOLS : self::MODELS;
		$block    = 'tools' === $type ? 'tool-card' : 'model-card';
		$nav      = '<a href="#appgpt-catalog" aria-current="location">همه</a>';
		$sections = '';
		foreach ( $lists as $key => $cards ) {
			$title  = esc_html( $groups[ $key ][0] );
			$anchor = 'appgpt-list-' . esc_attr( $key );
			$nav   .= '<a href="#' . $anchor . '">' . $title . '</a>';
			$items  = '';
			foreach ( $cards as $card ) {
				$items .= $this->view->block( $block, $card );
			}
			$sections .= '<section id="' . $anchor . '" data-ag-catalog-group><h2>' . $title . '</h2>'
				. ( $items ? '<div class="ag-page-grid">' . $items . '</div>' : '<p>به‌زودی</p>' ) . '</section>';
		}
		if ( 'tools' === $type ) {
			wp_enqueue_script( 'appgpt-catalog', $this->view->asset( 'assets/js/catalog.js' ), array(), Plugin::VERSION, true );
		}
		return '<div id="appgpt-catalog" class="ag-catalog">'
			. ( 'tools' === $type ? '<nav aria-label="گروه‌های ابزار">' . $nav . '</nav>' : '' ) . $sections . '</div>';
	}

	/** @param array<string, mixed> $graph Rank Math graph.
	 * @return array<string, mixed>
	 */
	public function schema( array $graph ): array {
		$type = $this->key();
		if ( ! in_array( $type, array( 'tools', 'models' ), true ) ) {
			return $graph;
		}
		$elements = array();
		foreach ( $this->groups( $type ) as $cards ) {
			foreach ( $cards as $card ) {
				$elements[] = array(
					'@type'    => 'ListItem',
					'position' => count( $elements ) + 1,
					'url'      => $card['href'],
					'name'     => $card['title'],
				);
			}
		}
		$graph['appgptCatalog'] = array(
			'@type'           => 'ItemList',
			'numberOfItems'   => count( $elements ),
			'itemListElement' => $elements,
		);
		return $graph;
	}
}
