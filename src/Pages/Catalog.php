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
	/**
	 * Tool groups: title, icon, app mode, intro, and slug => [keyword, description, prompt].
	 * A published page under the slug becomes the card link; otherwise the card opens
	 * the same task in the app, so the catalog never links to an unpublished page.
	 */
	private const TOOLS  = array(
		'image'     => array(
			'ساخت عکس با هوش مصنوعی',
			'image',
			'image',
			'از یک جمله‌ی فارسی یا از روی عکس خودتان تصویر تازه بسازید.',
			array(
				'ai-image'           => array( 'ساخت عکس با هوش مصنوعی', 'عکس از متن فارسی یا از روی عکس خودتان؛ بیش از ۱٬۵۰۰ قالب آماده.', 'یک پرتره‌ی سینمایی با نور گرم غروب' ),
				'ai-profile-picture' => array( 'ساخت عکس پروفایل با هوش مصنوعی', 'عکس پروفایل حرفه‌ای برای اینستاگرام، لینکدین و تلگرام.', 'از عکس من یک عکس پروفایل حرفه‌ای با پس‌زمینه‌ی ساده بساز' ),
				'photo-to-anime'     => array( 'تبدیل عکس به انیمه', 'عکس خودتان را به سبک انیمه‌ی ژاپنی ببینید.', 'عکس من را به سبک انیمه تبدیل کن' ),
				'photo-to-painting'  => array( 'تبدیل عکس به نقاشی', 'رنگ روغن، آبرنگ یا طراحی مدادی از عکس شما.', 'عکس من را به نقاشی رنگ روغن تبدیل کن' ),
				'photo-to-cartoon'   => array( 'تبدیل عکس به کارتون', 'کارتون و کاریکاتور بامزه از چهره‌ی شما.', 'از عکس من یک کاریکاتور بامزه بساز' ),
			),
		),
		'edit'      => array(
			'ادیت عکس با هوش مصنوعی',
			'square-pen',
			'image',
			'عکسی که دارید را با یک جمله ویرایش کنید؛ بقیه‌ی عکس دست نمی‌خورد.',
			array(
				'photo-editor'      => array( 'ادیت عکس با هوش مصنوعی', 'ویرایش عکس با یک جمله‌ی فارسی؛ بدون فتوشاپ.', 'در این عکس آسمان را غروب کن' ),
				'photo-enhancer'    => array( 'افزایش کیفیت عکس', 'عکس تار و کم‌کیفیت را واضح‌تر کنید.', 'کیفیت این عکس را بالا ببر و واضح‌ترش کن' ),
				'remove-background' => array( 'حذف پس زمینه عکس', 'پس‌زمینه را بردارید یا با رنگ و تصویر دیگر عوض کنید.', 'پس‌زمینه‌ی این عکس را سفید کن' ),
				'colorize-photo'    => array( 'رنگی کردن عکس', 'عکس سیاه‌وسفید قدیمی را رنگی کنید.', 'این عکس سیاه‌وسفید قدیمی را طبیعی رنگی کن' ),
			),
		),
		'video'     => array(
			'ساخت ویدیو با هوش مصنوعی',
			'video',
			'video',
			'صحنه را توصیف کنید یا به یک عکس جان بدهید.',
			array(
				'ai-video'      => array( 'ساخت ویدیو با هوش مصنوعی', 'ویدیوی کوتاه از روی متن فارسی؛ برای ریلز، تبلیغ و استوری.', 'ویدیوی کوتاه از قایق روی دریای آرام هنگام غروب' ),
				'animate-photo' => array( 'متحرک سازی عکس', 'عکس ثابت را به ویدیوی کوتاه متحرک تبدیل کنید.', 'این عکس را متحرک کن؛ موها در باد تکان بخورند' ),
			),
		),
		'music'     => array(
			'ساخت آهنگ با هوش مصنوعی',
			'music',
			'music',
			'آهنگ فارسی کامل با ملودی و خواننده، از یک جمله یا شعر خودتان.',
			array(
				'ai-music' => array( 'ساخت آهنگ با هوش مصنوعی', 'آهنگ فارسی برای تولد، سالگرد، ریلز یا شعر خودتان.', 'یک آهنگ پاپ شاد فارسی برای تولد مامان' ),
			),
		),
		'chat'      => array(
			'چت با هوش مصنوعی',
			'message-square',
			'chat',
			'به فارسی سؤال بپرسید، فایل بدهید و جواب بگیرید؛ رایگان.',
			array(
				'ask-ai'    => array( 'سوال از هوش مصنوعی', 'هر سؤالی را به فارسی بپرسید؛ با متن یا با صدا.', 'فرق وام قرض‌الحسنه و وام بانکی را ساده توضیح بده' ),
				'ai-writer' => array( 'تولید محتوا با هوش مصنوعی', 'کپشن، متن تبلیغ، مقاله و ایمیل به فارسی روان.', 'یک کپشن کوتاه و جذاب برای معرفی کافه‌ام بنویس' ),
			),
		),
		'translate' => array(
			'ترجمه با هوش مصنوعی',
			'list',
			'chat',
			'متن، فایل PDF و عکس صفحه را ترجمه یا خلاصه کنید.',
			array(
				'translate-pdf'   => array( 'ترجمه فایل pdf انگلیسی به فارسی', 'فایل را پیوست کنید؛ ترجمه‌ی کامل یا خلاصه بگیرید.', 'این فایل PDF را به فارسی روان ترجمه کن' ),
				'translate-image' => array( 'ترجمه عکس انگلیسی به فارسی', 'از متن داخل عکس یا اسکرین‌شات ترجمه بگیرید.', 'متن این عکس را به فارسی ترجمه کن' ),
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
		$lists = array_fill_keys( array_keys( 'tools' === $type ? self::TOOLS : self::MODELS ), array() );
		$ids   = array();
		foreach ( $this->definitions( $type ) as $key => list( $icon, $paths ) ) {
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

	/**
	 * Icon and slug => keyword pairs per group, for both catalogs.
	 *
	 * @return array<string, array{string, array<string, string>}>
	 */
	private function definitions( string $type ): array {
		$out = array();
		if ( 'tools' === $type ) {
			foreach ( self::TOOLS as $key => list( , $icon, , , $items ) ) {
				$out[ $key ] = array( $icon, array_map( static fn( array $item ): string => $item[0], $items ) );
			}
			return $out;
		}
		foreach ( self::MODELS as $key => list( , $icon, $paths ) ) {
			$out[ $key ] = array( $icon, $paths );
		}
		return $out;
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
		if ( 'tools' === $type ) {
			return $this->tools( $lists, is_array( $attrs ) ? (string) ( $attrs['part'] ?? '' ) : '' );
		}
		if ( is_array( $attrs ) && 'count' === ( $attrs['part'] ?? '' ) ) {
			return '<p class="ag-hero-lead">' . esc_html( $this->view->number( array_sum( array_map( 'count', $lists ) ) ) ) . ' مدل منتشرشده</p>';
		}
		$sections = '';
		foreach ( $lists as $key => $cards ) {
			$items = '';
			foreach ( $cards as $card ) {
				$items .= $this->view->block( 'model-card', $card );
			}
			$sections .= '<section id="appgpt-list-' . esc_attr( $key ) . '" data-ag-catalog-group><h2>' . esc_html( self::MODELS[ $key ][0] ) . '</h2>'
				. ( $items ? '<div class="ag-page-grid">' . $items . '</div>' : '<p>به‌زودی</p>' ) . '</section>';
		}
		return '<div id="appgpt-catalog" class="ag-catalog">' . $sections . '</div>';
	}

	/**
	 * The tools hub: every planned tool, linked to its page once published and to the app before that.
	 *
	 * @param array<string, list<array<string, mixed>>> $lists Published cards per group.
	 */
	private function tools( array $lists, string $part ): string {
		$total = array_sum( array_map( static fn( array $group ): int => count( $group[4] ), self::TOOLS ) );
		if ( 'count' === $part ) {
			return '<ul class="agt-stats"><li><strong>' . esc_html( $this->view->number( $total ) ) . '</strong>ابزار</li><li><strong>'
				. esc_html( $this->view->number( count( self::TOOLS ) ) ) . '</strong>گروه کاری</li><li><strong>۱</strong>حساب برای همه</li></ul>';
		}
		$nav      = '';
		$sections = '';
		foreach ( self::TOOLS as $key => list( $title, $icon, $mode, $intro, $items ) ) {
			$anchor    = 'appgpt-list-' . $key;
			$published = array();
			foreach ( $lists[ $key ] as $card ) {
				$published[ (string) $card['title'] ] = (string) $card['href'];
			}
			$cards = '';
			foreach ( $items as list( $keyword, $description, $prompt ) ) {
				$page   = $published[ $keyword ] ?? '';
				$cards .= $this->view->block(
					'tool-card',
					array(
						'title'       => $keyword,
						'description' => $description,
						'icon'        => $icon,
						'href'        => '' !== $page ? $page : '/chat?mode=' . $mode . '&q=' . rawurlencode( $prompt ),
						'badge'       => '' !== $page ? 'راهنما' : 'در اپ',
					)
				);
				unset( $published[ $keyword ] );
			}
			foreach ( $published as $keyword => $href ) {
				$cards .= $this->view->block(
					'tool-card',
					array(
						'title' => $keyword,
						'icon'  => $icon,
						'href'  => $href,
						'badge' => 'راهنما',
					)
				);
			}
			$nav      .= '<a href="#' . esc_attr( $anchor ) . '">' . $this->view->icon( $icon, 16 ) . esc_html( $title ) . '</a>';
			$sections .= '<section id="' . esc_attr( $anchor ) . '" class="agt-group" data-ag-catalog-group><header class="agt-group-head"><span class="agt-group-ic">'
				. $this->view->icon( $icon, 22 ) . '</span><div><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( $intro ) . '</p></div></header>'
				. '<div class="agt-grid">' . $cards . '</div></section>';
		}
		wp_enqueue_script( 'appgpt-catalog', $this->view->asset( 'assets/js/catalog.js' ), array(), Plugin::VERSION, true );
		return '<div id="appgpt-catalog" class="ag-catalog agt-catalog"><nav aria-label="گروه‌های ابزار"><a href="#appgpt-catalog" aria-current="location">همه</a>'
			. $nav . '</nav>' . $sections . '</div>';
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
