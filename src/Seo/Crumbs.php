<?php

namespace AppGPT\Core\Seo;

final class Crumbs {
	public const HOME = 'اپ جی‌پی‌تی';

	public array $links = array();

	public string $current = '';

	public function __construct( string $source ) {
		preg_match_all( '#<a\b[^>]*href=(["\'])(.*?)\1[^>]*>(.*?)</a>#is', $source, $links, PREG_SET_ORDER );
		foreach ( $links as $index => list( , , $href, $label ) ) {
			$href    = html_entity_decode( $href, ENT_QUOTES );
			$is_home = 0 === $index && untrailingslashit( $href ) === untrailingslashit( home_url( '/' ) );

			$this->links[] = array(
				'href'  => $href,
				'label' => $is_home ? self::HOME : trim( wp_strip_all_tags( $label ) ),
				'home'  => $is_home,
			);
		}
		if ( preg_match( '#<(span|li|strong)\b[^>]*(?:breadcrumb_last|aria-current|last)[^>]*>(.*?)</\1>#is', $source, $last ) ) {
			$this->current = trim( wp_strip_all_tags( $last[2] ) );
		}
	}
}
