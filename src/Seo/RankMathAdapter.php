<?php
/**
 * Writes page SEO and integrates with Rank Math's existing output.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Seo;

use AppGPT\Core\Pages\Manager;
use WP_Error;
use WP_Post;

final class RankMathAdapter extends PostMetaAdapter {
	public function label(): string {
		return 'Rank Math';
	}

	public function available(): bool {
		return defined( 'RANK_MATH_VERSION' ) && function_exists( 'rank_math_get_breadcrumbs' );
	}

	public function register( Manager $pages ): void {
		if ( ! $this->available() ) {
			return;
		}
		$current_page = static function () use ( $pages ) {
			$post = get_queried_object();
			return $post instanceof WP_Post ? $pages->active_definition( $post ) : null;
		};
		add_filter(
			'rank_math/schema/add_global_entities',
			static fn ( $allowed ) => $current_page() ? true : $allowed
		);
		add_filter(
			'rank_math/json_ld',
			static function ( array $graph ) use ( $current_page ): array {
				$page = $current_page();
				if ( ! $page || empty( $graph['WebPage'] ) || ! is_array( $graph['WebPage'] ) ) {
					return $graph;
				}
				$types                     = (array) ( $graph['WebPage']['@type'] ?? 'WebPage' );
				$types                     = array_diff( $types, array( 'WebPage', 'AboutPage', 'ContactPage', 'CollectionPage' ) );
				$graph['WebPage']['@type'] = $types ? array_values( array_unique( array_merge( array( $page['base'] ), $types ) ) ) : $page['base'];
				return $graph;
			},
			20
		);
		add_filter( 'rank_math/json_ld', static fn ( array $graph ): array => apply_filters( 'appgpt_core_schema', $graph, false ), 25 );
		add_filter( 'rank_math/frontend/canonical', static fn ( $url ) => apply_filters( 'appgpt_core_canonical', $url ) );
	}

	/**
	 * @param array{title: string, description: string, keywords: list<string>, canonical?: string, robots?: list<string>} $page Page SEO data.
	 * @return array<string, string|list<string>>
	 */
	public function metadata( array $page, string $permalink, string $image ): array {
		$meta = array(
			'rank_math_title'          => $page['title'],
			'rank_math_facebook_title' => $page['title'],
			'rank_math_robots'         => $page['robots'] ?? array( 'index', 'follow' ),
			'rank_math_canonical_url'  => isset( $page['canonical'] ) && $page['canonical'] !== $permalink ? $page['canonical'] : '',
		);
		if ( '' !== $page['description'] ) {
			$meta['rank_math_description']          = $page['description'];
			$meta['rank_math_facebook_description'] = $page['description'];
		}
		if ( $page['keywords'] ) {
			$meta['rank_math_focus_keyword'] = implode( ', ', $page['keywords'] );
		}
		if ( '' !== $image ) {
			$meta['rank_math_facebook_image'] = $image;
		}
		return $meta;
	}

	/** @return array{title: string, description: string} */
	public function read( int $id ): array {
		return array(
			'title'       => (string) get_post_meta( $id, 'rank_math_title', true ),
			'description' => (string) get_post_meta( $id, 'rank_math_description', true ),
		);
	}

	public function breadcrumbs(): string {
		return function_exists( 'rank_math_get_breadcrumbs' ) ? (string) rank_math_get_breadcrumbs() : '';
	}

	/**
	 * @param array<string, bool|int|string> $brand Saved Brand settings.
	 */
	public function sync_brand( array $brand ): bool|WP_Error {
		$stored = get_option( 'rank-math-options-titles' );
		if ( ! $this->available() || ! is_array( $stored ) ) {
			return new WP_Error( 'appgpt_rank_math', 'ابتدا راه‌اندازی رنک مث را کامل کنید.', array( 'status' => 409 ) );
		}
		$identity = array(
			'knowledgegraph_type'    => 'company',
			'knowledgegraph_name'    => 'اپ جی‌پی‌تی',
			'website_name'           => 'اپ جی‌پی‌تی',
			'website_alternate_name' => 'AppGPT, اپ جی پی تی',
			'local_business_type'    => 'Organization',
		);
		if ( ! empty( $brand['logo_light'] ) ) {
			$identity['knowledgegraph_logo']    = (string) $brand['logo_light'];
			$identity['knowledgegraph_logo_id'] = attachment_url_to_postid( (string) $brand['logo_light'] );
		}
		if ( ! empty( $brand['tagline'] ) ) {
			$identity['organization_description'] = (string) $brand['tagline'];
		}

		$updated = array_replace( $stored, $identity );
		if ( $updated !== $stored && ! update_option( 'rank-math-options-titles', $updated ) ) {
			return new WP_Error( 'appgpt_rank_math_write', 'ذخیره‌ی تنظیمات رنک مث انجام نشد.', array( 'status' => 500 ) );
		}
		return true;
	}
}
