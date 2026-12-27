<?php

namespace AppGPT\Core\Site;

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Pages\Pictures;
use AppGPT\Core\Plugin;
use stdClass;
use WP_Post;

final class Menu {
	private const LOCATION = 'primary';

	private const PHOTOS = array(
		'/ai-image'          => 'couple',
		'/photo-to-anime'    => 'ghibli',
		'/photo-enhancer'    => 'brianne',
		'/ai-logo'           => 'bt2',
		'/ai-photo-editor'   => 'windhair',
		'/remove-background' => 'rl1',
		'/yalda'             => 'ykid',
		'/ai-animation'      => 'toon',
		'/animate-photo'     => 'moto',
		'/birthday-song'     => 'cakegirl',
	);

	public function __construct( private View $view, private Pictures $pictures ) {}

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

		$path  = $this->path( $href, (int) $item->ID );
		$photo = $this->pictures->menu( $path, self::PHOTOS[ $path ] ?? '' );
		return sprintf(
			'<a class="appgpt-menu-item" href="%1$s"%2$s>%3$s<span class="appgpt-menu-name">%4$s%5$s</span></a>',
			esc_url( $href ),
			! empty( $entry['current'] ) ? ' aria-current="page"' : '',
			'' !== $photo ? '<img class="appgpt-menu-photo" src="' . esc_url( $photo ) . '" alt="" width="48" height="48" decoding="async">' : '',
			esc_html( (string) ( $entry['title'] ?? '' ) ),
			'' !== $note ? '<small>' . esc_html( $note ) . '</small>' : ''
		);
	}

	public function entries(): array {
		$menu    = get_nav_menu_locations()[ self::LOCATION ] ?? 0;
		$rows    = $menu ? wp_get_nav_menu_items( $menu ) : array();
		$titles  = array();
		$entries = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$entry                  = get_object_vars( $row );
			$titles[ $entry['ID'] ] = (string) $entry['title'];
			$parent                 = (int) $entry['menu_item_parent'];
			if ( ! $parent ) {
				continue;
			}
			$path             = $this->path( (string) $entry['url'], (int) $entry['ID'] );
			$entries[ $path ] = array(
				'label'    => (string) $entry['title'],
				'parent'   => $titles[ $parent ] ?? '',
				'original' => self::PHOTOS[ $path ] ?? '',
			);
		}
		return $entries;
	}

	private function path( string $url, int $id ): string {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		$path = $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ? '' : untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
		return '' !== $path ? $path : 'item-' . $id;
	}
}
