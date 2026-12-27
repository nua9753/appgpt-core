<?php

namespace AppGPT\Core\Pages;

final class Moved {
	public function __construct( private Manager $pages ) {}

	public function register(): void {
		add_action( 'template_redirect', array( $this, 'redirect' ), 0 );
	}

	public function redirect(): void {
		$target = is_404() ? $this->target( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' ) : '';
		if ( '' !== $target && wp_safe_redirect( $target, 301, 'AppGPT' ) ) {
			exit;
		}
	}

	public function target( string $uri ): string {
		$path = untrailingslashit( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
		$key  = $this->pages->moved()[ $path ] ?? null;
		$post = $key ? $this->pages->published_archive( $key ) : null;
		if ( ! $post ) {
			return '';
		}
		$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
		return get_permalink( $post ) . ( '' !== $query ? '?' . $query : '' );
	}
}
