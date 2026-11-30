<?php
/**
 * Renders the AppGPT latest-posts block.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\View;

return static function ( View $view, array $attributes ): string {
	$category = sanitize_title( $view->value( $attributes, 'category' ) );
	$feed     = $view->value( $attributes, 'feed' );
	$brand    = $view->settings->get( 'brand' );
	$news     = get_term_by( 'slug', (string) $brand['news_category'], 'category' );
	if ( 'news' === $feed && ! $news ) {
		return '';
	}
	$count = max( 1, min( 12, (int) ( $attributes['count'] ?? 4 ) ) );
	$args  = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => $count,
		'has_password'        => false,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( '' !== $category ) {
		$args['category_name'] = $category;
	}
	if ( $news && in_array( $feed, array( 'blog', 'news' ), true ) ) {
		$args[ 'news' === $feed ? 'category__in' : 'category__not_in' ] = array( $news->term_id );
	}
	$cards = '';
	foreach ( get_posts( $args ) as $post ) {
		$title      = get_the_title( $post );
		$image      = wp_get_attachment_image_src( (int) get_post_thumbnail_id( $post ), 'large' );
		$categories = get_the_category( $post->ID );
		$cards     .= $view->part(
			'post-card',
			array(
				'title'        => $title,
				'alt'          => $title,
				'href'         => get_permalink( $post ),
				'excerpt'      => get_the_excerpt( $post ),
				'category'     => $categories[0]->name ?? '',
				'src'          => $image[0] ?? '',
				'attachmentId' => (int) get_post_thumbnail_id( $post ),
				'width'        => $image[1] ?? 0,
				'height'       => $image[2] ?? 0,
			)
		);
	}
	$title = $view->text( $attributes, 'title' );
	return $cards ? '<section class="ag-latest">' . ( $title ? '<h2 class="ag-sec-title">' . $title . '</h2>' : '' ) . '<div class="ag-latest-grid">' . $cards . '</div></section>' : '';
};
