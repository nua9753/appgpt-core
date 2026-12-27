<?php

namespace AppGPT\Core\Pages;

use AppGPT\Core\Blocks\View;
use WP_Error;
use WP_HTML_Tag_Processor;

final class Pictures {
	public const EVERYWHERE = '*';
	public const MAGAZINE   = 'magazine';

	private const OPTION  = 'appgpt_core_pictures';
	private const DRAWING = '#<svg\b([^>]*)>(.*?)</svg\s*>#s';
	private const PHOTO   = '#<img\b[^>]*\bsrc="%img%/([a-z0-9-]+)\.webp"[^>]*>#';
	private const SYMBOL  = '#<symbol id="appgpt-icon-([^"]+)"([^>]*)>(.*?)</symbol>#s';
	private const COLORS  = array(
		'var(--accent)'        => '#14161c',
		'var(--panel)'         => '#ffffff',
		'var(--swatch-second)' => '#8fb4ff',
		'var(--swatch-third)'  => '#aab1c0',
		'var(--swatch-fourth)' => '#dfe3ea',
	);

	private ?array $stored = null;

	public function __construct( private string $file, private Manager $pages, private View $view ) {}

	public function apply( string $content, string $page ): string {
		if ( ! $this->stored() ) {
			return $content;
		}
		$content = preg_replace_callback( self::PHOTO, fn ( array $photo ): string => $this->photo( $photo[0], $this->pick( 'photo:' . $photo[1], $page ) ), $content ) ?? $content;
		return preg_replace_callback(
			self::DRAWING,
			fn ( array $drawing ): string => str_contains( $drawing[2], '<use' ) ? $drawing[0] : $this->drawing( $drawing, $this->pick( $this->mark( $drawing[2] ), $page ) ),
			$content
		) ?? $content;
	}

	public function sprite( array $names, string $page ): string {
		$symbols = '';
		$removed = array();
		foreach ( array_intersect_key( $this->symbols(), array_flip( $names ) ) as $name => $symbol ) {
			$pick = $this->pick( 'icon:' . $name, $page );
			if ( 0 === $pick ) {
				$removed[] = '.appgpt-landing svg:has(>[href="#appgpt-icon-' . $name . '"])';
				continue;
			}
			$image    = $this->image( $pick, 'medium', $symbol['attributes'], 'meet' );
			$symbols .= sprintf( '<symbol id="appgpt-icon-%s"%s>%s</symbol>', $name, $symbol['attributes'], '' !== $image ? $image : $symbol['shape'] );
		}
		return ( '' !== $symbols ? '<svg class="appgpt-icons" width="0" height="0" aria-hidden="true" focusable="false">' . $symbols . '</svg>' : '' )
			. ( $removed ? '<style>' . implode( ',', $removed ) . '{display:none}</style>' : '' );
	}

	public function menu( string $path, string $original ): string {
		$pick = $this->pick( 'menu:' . $path, self::EVERYWHERE );
		if ( 0 === $pick ) {
			return '';
		}
		$url = $pick ? (string) wp_get_attachment_image_url( $pick, 'thumbnail' ) : '';
		return '' === $url && '' !== $original ? $this->view->asset( 'assets/menu/' . $original . '.webp' ) : $url;
	}

	public function all( array $menu ): array {
		$pages = array();
		$items = array();
		foreach ( $menu as $path => $entry ) {
			$items[ 'menu:' . $path ] = array(
				'group'   => 'menu',
				'label'   => $entry['label'],
				'note'    => $entry['parent'],
				'preview' => '' !== $entry['original'] ? $this->view->asset( 'assets/menu/' . $entry['original'] . '.webp' ) : '',
				'pages'   => array(),
			);
		}
		$symbols = $this->symbols();
		foreach ( $this->sources() as $key => $source ) {
			$pages[] = array(
				'key'   => $key,
				'label' => $source['label'],
				'view'  => $source['view'],
			);
			foreach ( $this->scan( $source['content'], $symbols ) as $id => $item ) {
				$items[ $id ]                ??= $item + array( 'pages' => array() );
				$items[ $id ]['pages'][ $key ] = $item['count'];
			}
		}
		foreach ( $items as $id => &$item ) {
			unset( $item['count'] );
			$item['key']    = $id;
			$item['pages']  = (object) $item['pages'];
			$item['chosen'] = $this->chosen( $id );
		}
		return array(
			'pages' => $pages,
			'items' => array_values( $items ),
		);
	}

	public function save( string $key, array $picks, array $menu ): array|WP_Error {
		$known = array_column( $this->all( $menu )['items'], 'pages', 'key' );
		if ( ! isset( $known[ $key ] ) ) {
			return new WP_Error( 'appgpt_pictures', 'این تصویر دیگر در سایت نیست. صفحه را تازه کنید.', array( 'status' => 404 ) );
		}
		$clean = array();
		foreach ( $picks as $scope => $image ) {
			$fits = self::EVERYWHERE === $scope || isset( $known[ $key ]->$scope );
			if ( ! $fits || ! is_int( $image ) || ( 0 !== $image && ! wp_attachment_is_image( $image ) ) ) {
				return new WP_Error( 'appgpt_pictures', 'تصویر انتخاب‌شده معتبر نیست.', array( 'status' => 400 ) );
			}
			$clean[ $scope ] = $image;
		}
		$stored         = $this->stored();
		$stored[ $key ] = $clean;
		$stored         = array_filter( $stored );
		update_option( self::OPTION, $stored );
		$this->stored = null;
		if ( $stored !== $this->stored() ) {
			return new WP_Error( 'appgpt_pictures_write', 'ذخیره‌ی تصویر انجام نشد.', array( 'status' => 500 ) );
		}
		return array( 'chosen' => $this->chosen( $key ) );
	}

	private function pick( string $key, string $page ): ?int {
		$picks = $this->stored()[ $key ] ?? array();
		return $picks[ $page ] ?? $picks[ self::EVERYWHERE ] ?? null;
	}

	private function chosen( string $key ): object {
		$chosen = array();
		foreach ( $this->stored()[ $key ] ?? array() as $scope => $image ) {
			$chosen[ $scope ] = array(
				'image' => $image,
				'url'   => $image ? (string) wp_get_attachment_image_url( $image, 'medium' ) : '',
			);
		}
		return (object) $chosen;
	}

	private function stored(): array {
		if ( null === $this->stored ) {
			$stored       = get_option( self::OPTION, array() );
			$this->stored = is_array( $stored ) ? $stored : array();
		}
		return $this->stored;
	}

	private function photo( string $tag, ?int $pick ): string {
		$url = $pick ? (string) wp_get_attachment_image_url( $pick, 'large' ) : '';
		if ( 0 !== $pick && '' === $url ) {
			return $tag;
		}
		$html = new WP_HTML_Tag_Processor( $tag );
		$html->next_tag();
		if ( 0 === $pick ) {
			$html->set_attribute( 'style', ltrim( rtrim( (string) $html->get_attribute( 'style' ), '; ' ) . ';display:none!important', ';' ) );
			return $html->get_updated_html();
		}
		$html->set_attribute( 'src', $url );
		$alt = trim( (string) get_post_meta( (int) $pick, '_wp_attachment_image_alt', true ) );
		if ( '' !== $alt && '' !== (string) $html->get_attribute( 'alt' ) ) {
			$html->set_attribute( 'alt', $alt );
		}
		return $html->get_updated_html();
	}

	private function drawing( array $drawing, ?int $pick ): string {
		if ( 0 === $pick ) {
			return '<svg' . $drawing[1] . ' hidden></svg>';
		}
		$image = $this->image( $pick, 'large', $drawing[1], 'slice' );
		return '' !== $image ? '<svg' . $drawing[1] . '>' . $image . '</svg>' : $drawing[0];
	}

	private function image( ?int $pick, string $size, string $attributes, string $fit ): string {
		$url = $pick ? (string) wp_get_attachment_image_url( $pick, $size ) : '';
		if ( '' === $url || ! preg_match( '/\bviewBox="([\d.-]+) ([\d.-]+) ([\d.]+) ([\d.]+)"/', $attributes, $box ) ) {
			return '';
		}
		return sprintf( '<image href="%s" x="%s" y="%s" width="%s" height="%s" preserveAspectRatio="xMidYMid %s" />', esc_url( $url ), $box[1], $box[2], $box[3], $box[4], $fit );
	}

	private function symbols(): array {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		preg_match_all( self::SYMBOL, (string) file_get_contents( plugin_dir_path( $this->file ) . 'assets/landings/icons.svg' ), $found, PREG_SET_ORDER );
		$symbols = array();
		foreach ( $found as list( , $name, $attributes, $shape ) ) {
			$symbols[ $name ] = array(
				'attributes' => $attributes,
				'shape'      => (string) preg_replace( '#<metadata>.*?</metadata>#s', '', $shape ),
			);
		}
		return $symbols;
	}

	private function sources(): array {
		$sources = array();
		foreach ( $this->pages->rows() as $row ) {
			$post = $row['active'] ? $this->pages->find( $row['key'] ) : null;
			if ( $post && str_contains( $post->post_content, 'appgpt-wrap' ) ) {
				$sources[ $row['key'] ] = array(
					'label'   => $row['label'],
					'view'    => $row['view'],
					'content' => $post->post_content,
				);
			}
		}
		$magazine = '';
		foreach ( (array) glob( plugin_dir_path( $this->file ) . 'templates/magazine/*.php' ) as $part ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$magazine .= (string) file_get_contents( (string) $part );
		}
		$sources[ self::MAGAZINE ] = array(
			'label'   => 'بلاگ و اخبار',
			'view'    => (string) get_post_type_archive_link( 'post' ),
			'content' => (string) preg_replace( array( "/(?:->icon\(|=> array\()\s*'([a-z-]+)'/", '/->avatar\(/' ), array( '#appgpt-icon-$1', '#appgpt-icon-logo' ), $magazine ),
		);
		return $sources;
	}

	private function scan( string $content, array $symbols ): array {
		static $names = null;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$names ??= json_decode( (string) file_get_contents( __DIR__ . '/icons.json' ), true, 512, JSON_THROW_ON_ERROR );
		$items   = array();
		preg_match_all( '/#appgpt-icon-([a-z-]+)/', $content, $used );
		foreach ( array_count_values( $used[1] ) as $name => $count ) {
			if ( isset( $symbols[ $name ] ) ) {
				$items[ 'icon:' . $name ] = array(
					'group'   => 'icons',
					'label'   => $names[ $name ] ?? $name,
					'note'    => '',
					'preview' => $this->preview( $symbols[ $name ]['attributes'], $symbols[ $name ]['shape'] ),
					'count'   => $count,
				);
			}
		}
		preg_match_all( self::PHOTO, $content, $photos, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		foreach ( $photos as list( $tag, $name ) ) {
			$alt = preg_match( '/\balt="([^"]+)"/', $tag[0], $text ) ? html_entity_decode( $text[1], ENT_QUOTES, 'UTF-8' ) : '';
			$this->count(
				$items,
				'photo:' . $name[0],
				array(
					'group'   => 'photos',
					'label'   => '' !== $alt ? $alt : 'عکس ' . $name[0],
					'note'    => $this->heading( $content, $tag[1] ),
					'preview' => $this->view->asset( 'assets/landings/img/' . $name[0] . '.webp' ),
				)
			);
		}
		preg_match_all( self::DRAWING, $content, $drawings, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		foreach ( $drawings as list( $tag, $attributes, $shape ) ) {
			if ( ! str_contains( $attributes[0], 'viewBox=' ) || str_contains( $shape[0], '<use' ) ) {
				continue;
			}
			$small = str_contains( $attributes[0], 'viewBox="0 0 24 24"' );
			$this->count(
				$items,
				$this->mark( $shape[0] ),
				array(
					'group'   => $small ? 'icons' : 'drawings',
					'label'   => $small ? 'آیکون' : 'نقاشی',
					'note'    => $this->heading( $content, $tag[1] ),
					'preview' => $this->preview( $attributes[0], $shape[0] ),
				)
			);
		}
		return $items;
	}

	private function count( array &$items, string $key, array $item ): void {
		$items[ $key ]         ??= $item + array( 'count' => 0 );
		$items[ $key ]['count'] += 1;
	}

	private function heading( string $content, int $offset ): string {
		$before = substr( $content, 0, $offset );
		$start  = max( (int) strrpos( $before, '<h1' ), (int) strrpos( $before, '<h2' ), (int) strrpos( $before, '<h3' ) );
		return $start && preg_match( '#<(h[1-3])\b[^>]*>(.*?)</\1\s*>#s', $content, $title, 0, $start ) ? trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $title[2] ), ENT_QUOTES, 'UTF-8' ) ) ) : '';
	}

	private function preview( string $attributes, string $shape ): string {
		preg_match_all( '/\b(viewBox|fill|stroke|stroke-width|stroke-linecap|stroke-linejoin)="[^"]*"/', $attributes, $kept );
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" color="#14161c" ' . implode( ' ', $kept[0] ) . '>' . strtr( $shape, self::COLORS ) . '</svg>';
		return 'data:image/svg+xml,' . rawurlencode( (string) preg_replace( '/\s+/', ' ', $svg ) );
	}

	private function mark( string $shape ): string {
		return 'drawing:' . substr( md5( (string) preg_replace( '/\s+/', '', $shape ) ), 0, 12 );
	}
}
