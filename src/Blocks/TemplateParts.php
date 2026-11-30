<?php
/**
 * Supplies editable template parts without inserting WordPress content.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Blocks;

use WP_Block_Template;

final class TemplateParts {
	private const PARTS = array(
		'appgpt-core-header' => array( 'header', 'سربرگ اپ جی‌پی‌تی' ),
		'appgpt-core-footer' => array( 'footer', 'پابرگ اپ جی‌پی‌تی' ),
	);

	public function register(): void {
		add_filter( 'pre_get_block_file_template', array( $this, 'find' ), 10, 3 );
		add_filter( 'get_block_templates', array( $this, 'list' ), 10, 3 );
	}

	public function find( ?WP_Block_Template $template, string $id, string $type ): ?WP_Block_Template {
		$prefix = get_stylesheet() . '//';
		if ( $template || 'wp_template_part' !== $type || ! str_starts_with( $id, $prefix ) ) {
			return $template;
		}
		$slug = substr( $id, strlen( $prefix ) );
		if ( ! isset( self::PARTS[ $slug ] ) ) {
			return null;
		}
		list( $area, $title )     = self::PARTS[ $slug ];
		$template                 = new WP_Block_Template();
		$template->id             = $id;
		$template->slug           = $slug;
		$template->theme          = get_stylesheet();
		$template->title          = $title;
		$template->area           = $area;
		$template->content        = '<!-- wp:appgpt/site-' . $area . ' /-->';
		$template->source         = 'plugin';
		$template->origin         = 'plugin';
		$template->plugin         = 'appgpt-core';
		$template->type           = $type;
		$template->status         = 'publish';
		$template->has_theme_file = false;
		return $template;
	}

	/** @param list<WP_Block_Template> $templates Discovered template parts.
	 * @param array<string, mixed> $query WordPress template query.
	 * @return list<WP_Block_Template>
	 */
	public function list( array $templates, array $query, string $type ): array {
		if ( 'wp_template_part' !== $type || isset( $query['wp_id'] ) ) {
			return $templates;
		}
		$slugs = wp_list_pluck( $templates, 'slug' );
		foreach ( self::PARTS as $slug => $part ) {
			if ( in_array( $slug, $slugs, true ) || in_array( $slug, (array) ( $query['slug__not_in'] ?? array() ), true )
				|| ( isset( $query['slug__in'] ) && ! in_array( $slug, (array) $query['slug__in'], true ) )
				|| ( isset( $query['area'] ) && $query['area'] !== $part[0] ) ) {
				continue;
			}
			$template = $this->find( null, get_stylesheet() . '//' . $slug, $type );
			if ( $template ) {
				$templates[] = $template;
			}
		}
		return $templates;
	}
}
