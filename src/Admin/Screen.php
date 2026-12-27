<?php

namespace AppGPT\Core\Admin;

use AppGPT\Core\Blog\Summary;
use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Pages\Pictures;
use AppGPT\Core\Pages\Templates;
use AppGPT\Core\Pages\Wheel;
use AppGPT\Core\Mcp\Admin\Tab;
use AppGPT\Core\Plugin;
use AppGPT\Core\Seo\Adapter;
use AppGPT\Core\Settings\Settings;
use AppGPT\Core\Site\Menu;
use WP_Error;
use WP_REST_Request;

final class Screen {
	private const CAPABILITY = 'manage_options';
	private const TABS       = array(
		'pages'    => 'برگه‌ها',
		'pictures' => 'تصویرها',
		'prices'   => 'قیمت‌ها',
		'magazine' => 'بلاگ و اخبار',
		'brand'    => 'برند و تماس',
		'policy'   => 'ضمانت بازگشت وجه',
		'trend'    => 'باکس ترند',
		'announce' => 'اعلان',
		'wheel'    => 'گردونه شانس',
		'summary'  => 'خلاصه‌ی مطالب',
		'mcp'      => 'اتصال Claude',
	);
	private string $hook     = '';

	public function __construct( private string $file, private Manager $pages, private Settings $settings, private Adapter $seo, private Templates $templates, private Wheel $wheel, private Summary $summary, private Pictures $pictures, private Menu $menu ) {}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_notices', array( $this, 'dependency_notice' ) );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_action( 'admin_post_appgpt_mcp_audit_csv', array( new Tab(), 'csv' ) );
		add_filter( 'manage_pages_columns', array( $this, 'columns' ) );
		add_action( 'manage_pages_custom_column', array( $this, 'column' ), 10, 2 );
		add_filter( 'wp_save_post_revision_revisions_before_deletion', array( $this->pages, 'retain_snapshots' ) );
	}

	public function menu(): void {
		$this->hook = add_menu_page( 'اپ جی‌پی‌تی', 'اپ جی‌پی‌تی', self::CAPABILITY, 'appgpt-core', array( $this, 'render' ), 'dashicons-admin-page' );
	}

	public function assets( string $hook ): void {
		if ( $hook !== $this->hook ) {
			return;
		}
		wp_enqueue_style( 'wp-components' );
		wp_enqueue_media();
		wp_enqueue_style( 'appgpt-admin-tokens', plugins_url( 'assets/css/tokens.css', $this->file ), array(), Plugin::VERSION );
		wp_enqueue_style( 'appgpt-admin', plugins_url( 'src/Admin/screen.css', $this->file ), array( 'wp-components', 'appgpt-admin-tokens' ), Plugin::VERSION );
		if ( Tab::selected() ) {
			return;
		}
		$script = is_readable( plugin_dir_path( $this->file ) . 'build/screen.js' ) ? 'build/screen.js' : 'src/Admin/screen.js';
		wp_enqueue_script( 'appgpt-admin', plugins_url( $script, $this->file ), array( 'wp-api-fetch', 'wp-components', 'wp-element' ), Plugin::VERSION, true );
		wp_add_inline_script( 'appgpt-admin', 'window.appgptCore = ' . wp_json_encode( array( 'nonce' => wp_create_nonce( 'wp_rest' ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
	}

	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$tab = $this->tab();
		echo '<div class="wrap appgpt-admin" lang="fa-IR" dir="rtl">';
		$this->header( $tab );
		if ( Tab::selected() ) {
			( new Tab() )->render();
		} else {
			echo '<h1 class="screen-reader-text">' . esc_html( self::TABS[ $tab ] ) . '</h1>';
			echo '<div id="appgpt-core" data-tab="' . esc_attr( $tab ) . '"><noscript>برای مدیریت برگه‌های اپ جی‌پی‌تی، جاوااسکریپت را فعال کنید.</noscript></div>';
		}
		echo '</div>';
	}

	private function tab(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection.
		$tab = isset( $_GET['appgpt_tab'] ) && is_string( $_GET['appgpt_tab'] ) ? sanitize_key( $_GET['appgpt_tab'] ) : '';
		return isset( self::TABS[ $tab ] ) ? $tab : 'pages';
	}

	private function header( string $current ): void {
		$url = admin_url( 'admin.php?page=appgpt-core' );
		?>
		<header class="appgpt-head">
			<div class="appgpt-brand">
				<img src="<?php echo esc_url( plugins_url( 'assets/logo/appgpt-star.svg', $this->file ) ); ?>" alt="" width="44" height="44">
				<strong>اپ جی‌پی‌تی</strong>
				<span id="appgpt-core-version"><bdi>v<?php echo esc_html( Plugin::VERSION ); ?></bdi></span>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">دیدن سایت</a>
			</div>
			<nav class="appgpt-nav" aria-label="بخش‌های اپ جی‌پی‌تی">
				<?php foreach ( self::TABS as $key => $label ) : ?>
					<a href="<?php echo esc_url( 'pages' === $key ? $url : add_query_arg( 'appgpt_tab', $key, $url ) ); ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
		</header>
		<script>document.querySelector( '.appgpt-nav [aria-current]' ).scrollIntoView( { block: 'nearest', inline: 'center' } );</script>
		<hr class="wp-header-end">
		<?php
	}

	public function dependency_notice(): void {
		if ( current_user_can( self::CAPABILITY ) && ! $this->seo->available() ) {
			echo '<div class="notice notice-warning"><p>برای فعال‌سازی و انتشار برگه‌های اپ جی‌پی‌تی، افزونه‌ی Yoast SEO یا Rank Math را فعال کنید.</p></div>';
		}
	}

	public function columns( array $columns ): array {
		$columns['appgpt_core'] = 'اپ جی‌پی‌تی';
		return $columns;
	}

	public function column( string $column, int $id ): void {
		if ( 'appgpt_core' === $column && metadata_exists( 'post', $id, Manager::KEY ) ) {
			echo 'اپ جی‌پی‌تی';
		}
	}

	public function routes(): void {
		$permission = array( $this, 'authorize' );
		$this->summary->routes( $permission );
		register_rest_route(
			'appgpt/v1',
			'/pages',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'page_rows' ),
				'permission_callback' => $permission,
			)
		);
		register_rest_route(
			'appgpt/v1',
			'/pages/(?P<key>[a-z-]+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'change_page' ),
				'permission_callback' => $permission,
				'args'                => array(
					'action'  => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'activate', 'publish', 'deactivate', 'rebuild' ),
					),
					'confirm' => array(
						'type'      => 'string',
						'default'   => '',
						'maxLength' => 32,
					),
				),
			)
		);
		register_rest_route(
			'appgpt/v1',
			'/pages/(?P<key>[a-z-]+)/templates',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => fn ( WP_REST_Request $request ): array|WP_Error => $this->templates->get( (string) $request->get_url_params()['key'] ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => 'POST',
					'callback'            => fn ( WP_REST_Request $request ): array|WP_Error => $this->templates->save( (string) $request->get_url_params()['key'], (array) $request['places'] ),
					'permission_callback' => $permission,
					'args'                => array(
						'places' => array(
							'type'     => 'object',
							'required' => true,
						),
					),
				),
			)
		);
		register_rest_route(
			'appgpt/v1',
			'/pictures',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => fn (): array => $this->pictures->all( $this->menu->entries() ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => 'POST',
					'callback'            => fn ( WP_REST_Request $request ): array|WP_Error => $this->pictures->save( (string) $request['key'], (array) $request['picks'], $this->menu->entries() ),
					'permission_callback' => $permission,
					'args'                => array(
						'key'   => array(
							'type'     => 'string',
							'required' => true,
						),
						'picks' => array(
							'type'                 => 'object',
							'required'             => true,
							'additionalProperties' => array( 'type' => 'integer' ),
						),
					),
				),
			)
		);
		register_rest_route(
			'appgpt/v1',
			'/settings/(?P<group>prices|brand|policy|trend|announce|wheel|magazine)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => $permission,
					'args'                => array(
						'values' => array(
							'type'     => 'object',
							'required' => true,
						),
					),
				),
			)
		);
		register_rest_route(
			'appgpt/v1',
			'/wheel/counts',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => fn (): array => array( 'counts' => (object) $this->wheel->counts() ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => 'POST',
					'callback'            => function (): array {
						$this->wheel->reset();
						return array( 'counts' => (object) $this->wheel->counts() );
					},
					'permission_callback' => $permission,
				),
			)
		);
		register_rest_route(
			'appgpt/v1',
			'/seo/identity',
			array(
				'methods'             => 'POST',
				'callback'            => fn (): bool|WP_Error => $this->seo->sync_brand( $this->settings->get( 'brand' ) ),
				'permission_callback' => $permission,
			)
		);
	}

	public function page_rows(): array {
		return array_map(
			function ( array $row ): array {
				$post = $row['active'] && $row['editable'] ? $this->pages->find( $row['key'] ) : null;
				return $row + array( 'templates' => $post && $this->templates->available( $post ) );
			},
			$this->pages->rows()
		);
	}

	public function authorize( WP_REST_Request $request ): bool|WP_Error {
		if ( ! current_user_can( self::CAPABILITY ) || ! wp_verify_nonce( $request->get_header( 'X-WP-Nonce' ) ?? '', 'wp_rest' ) ) {
			return new WP_Error( 'appgpt_forbidden', 'اجازه‌ی دسترسی ندارید یا نشست منقضی شده است.', array( 'status' => 403 ) );
		}
		return true;
	}

	public function change_page( WP_REST_Request $request ): array|WP_Error {
		$route  = $request->get_url_params();
		$result = $this->pages->request( (string) $route['key'], (string) $request['action'], (string) $request['confirm'] );
		return true === $result ? array( 'pages' => $this->page_rows() ) : $result;
	}

	public function get_settings( WP_REST_Request $request ): array {
		$group = (string) $request->get_url_params()['group'];
		return array(
			'fields' => $this->settings->fields( $group ),
			'values' => $this->settings->get( $group ),
			'seo'    => $this->seo->available() ? $this->seo->label() : '',
		);
	}

	public function save_settings( WP_REST_Request $request ): array|WP_Error {
		return $this->settings->save( (string) $request->get_url_params()['group'], (array) $request['values'] );
	}
}
