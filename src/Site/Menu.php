<?php

namespace AppGPT\Core\Site;

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Plugin;
use stdClass;
use WP_Post;

final class Menu {
	private const LOCATION = 'primary';

	private const SIGNS = array(
		'/ai-image'          => array( 'aks', 'image' ),
		'/photo-to-anime'    => array( 'anime', 'star' ),
		'/photo-enhancer'    => array( 'keyfiat', 'zoom' ),
		'/ai-logo'           => array( 'logo', 'edit' ),
		'/ai-photo-editor'   => array( 'edit', 'edit' ),
		'/remove-background' => array( 'background', 'image' ),
		'/ask-ai'            => array( 'porsesh', 'chat' ),
		'/claude'            => array( 'claude', 'claude' ),
		'/ai-assistants'     => array( 'dastyaran', 'people' ),
		'/yaraneh'           => array( 'yaraneh', 'calendar' ),
		'/bazneshastegi'     => array( 'bazneshastegi', 'people' ),
		'/sana'              => array( 'sana', 'file' ),
		'/tabir-khab'        => array( 'tabir', 'star' ),
		'/vam-ezdevaj'       => array( 'vam', 'heart' ),
		'/yalda'             => array( 'yalda', 'heart' ),
		'/ai-video'          => array( 'video', 'video' ),
		'/ai-animation'      => array( 'animation', 'spark' ),
		'/animate-photo'     => array( 'motaharek', 'play' ),
		'/ai-music'          => array( 'ahang', 'music' ),
		'/birthday-song'     => array( 'tavalod', 'gift' ),
		'/tools'             => array( 'abzar', 'sliders' ),
		'/iranian-ai'        => array( 'irani', 'chat' ),
		'/download'          => array( 'danlod', 'download' ),
		'/blog'              => array( 'majale', 'book' ),
		'/news'              => array( 'akhbar', 'calendar' ),
		'/about'             => array( 'khane', 'people' ),
	);

	private array $symbols = array();

	public function __construct( private string $file, private View $view ) {}

	public function register(): void {
		add_filter( 'wp_nav_menu_args', array( $this, 'deepen' ) );
		add_filter( 'walker_nav_menu_start_el', array( $this, 'item' ), 10, 4 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function deepen( array $args ): array {
		if ( self::LOCATION === ( $args['theme_location'] ?? '' ) ) {
			$args['depth'] = 2;
		}
		return $args;
	}

	public function assets(): void {
		if ( has_nav_menu( self::LOCATION ) ) {
			wp_enqueue_style( 'appgpt-menu', $this->view->asset( 'assets/css/menu.css' ), array(), Plugin::VERSION );
		}
	}

	public function item( string $html, WP_Post $item, int $depth, stdClass $args ): string {
		if ( 0 === $depth || self::LOCATION !== ( $args->theme_location ?? '' ) ) {
			return $html;
		}
		$entry = get_object_vars( $item );
		$href  = (string) ( $entry['url'] ?? '' );
		$note  = trim( (string) ( $entry['description'] ?? '' ) );

		list( $name, $icon ) = self::SIGNS[ $this->path( $href ) ] ?? array( 'khane', 'arrow' );
		return sprintf(
			'<a class="appgpt-menu-item appgpt-menu-%1$s" href="%2$s"%3$s><span class="appgpt-menu-sign">%4$s</span><span class="appgpt-menu-name">%5$s%6$s</span></a>',
			esc_attr( $name ),
			esc_url( $href ),
			! empty( $entry['current'] ) ? ' aria-current="page"' : '',
			$this->icon( $icon ),
			esc_html( (string) ( $entry['title'] ?? '' ) ),
			'' !== $note ? '<small>' . esc_html( $note ) . '</small>' : ''
		);
	}

	private function path( string $url ): string {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) {
			return '';
		}
		return untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	}

	private function icon( string $name ): string {
		if ( ! $this->symbols ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$source = (string) file_get_contents( plugin_dir_path( $this->file ) . 'assets/landings/icons.svg' );
			preg_match_all( '#<symbol id="appgpt-icon-([^"]+)"([^>]*)>(.*?)</symbol>#s', $source, $found, PREG_SET_ORDER );
			foreach ( $found as list( , $id, $attributes, $shape ) ) {
				$this->symbols[ $id ] = '<svg width="20" height="20" aria-hidden="true"' . $attributes . '>' . preg_replace( '#<metadata>.*?</metadata>#s', '', $shape ) . '</svg>';
			}
		}
		return $this->symbols[ $name ] ?? '';
	}
}
