<?php
/**
 * Persists WordPress metadata for either SEO provider.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Seo;

abstract class PostMetaAdapter implements Adapter {
	/**
	 * @param array<string, string|list<string>> $meta Rank Math metadata.
	 */
	public function write( int $id, array $meta ): bool {
		foreach ( $meta as $key => $value ) {
			if ( '' === $value ) {
				delete_post_meta( $id, $key );
				if ( metadata_exists( 'post', $id, $key ) ) {
					return false;
				}
			} else {
				update_post_meta( $id, $key, wp_slash( $value ) );
				if ( get_post_meta( $id, $key, true ) !== $value ) {
					return false;
				}
			}
		}
		return true;
	}

	public function refresh( int $id ): void {}
}
