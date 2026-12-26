<?php
/**
 * Uses the same FAQ data for visible markup and Rank Math's graph.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Blocks;

use AppGPT\Core\Pages\Landing;
use AppGPT\Core\Pages\Manager;
use WP_Post;

final class FaqSchema {
	public function __construct( private Manager $pages, private View $view ) {}

	/** @param array<string, mixed> $attributes FAQ block attributes.
	 * @return list<array{question: string, answer: string}>
	 */
	public static function entries( View $view, array $attributes ): array {
		$items = array();
		foreach ( $view->rows( $attributes, 'items' ) as $item ) {
			$question = trim( wp_strip_all_tags( $view->value( $item, 'q' ) ) );
			$answer   = $view->rich( $item, 'a' );
			if ( '' !== $question && '' !== trim( wp_strip_all_tags( $answer ) ) ) {
				$items[] = compact( 'question', 'answer' );
			}
		}
		return $items;
	}

	/** @param array<string, mixed> $graph Rank Math JSON-LD graph.
	 * @return array<string, mixed>
	 */
	public function graph( array $graph ): array {
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post || post_password_required( $post ) || ( null === $this->pages->active_definition( $post ) && '' === $this->pages->article_type( $post ) ) ) {
			return $graph;
		}
		$questions = array();
		foreach ( $this->visible( parse_blocks( $post->post_content ) ) as $item ) {
			$questions[ $item['question'] ] = array(
				'@type'          => 'Question',
				'name'           => $item['question'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $item['answer'],
				),
			);
		}
		if ( ! $questions ) {
			return $graph;
		}
		// Keep the managed page's base type alongside FAQPage in Rank Math's node.
		if ( isset( $graph['WebPage'] ) && is_array( $graph['WebPage'] ) ) {
			$types                          = (array) ( $graph['WebPage']['@type'] ?? 'WebPage' );
			$graph['WebPage']['@type']      = array_values( array_unique( array_merge( $types, array( 'FAQPage' ) ) ) );
			$existing                       = is_array( $graph['WebPage']['mainEntity'] ?? null ) ? $graph['WebPage']['mainEntity'] : array();
			$graph['WebPage']['mainEntity'] = array_merge( $existing, array_values( $questions ) );
			return $graph;
		}
		$graph['appgptFaq'] = array(
			'@type'      => 'FAQPage',
			'@id'        => get_permalink( $post ) . '#faq',
			'mainEntity' => array_values( $questions ),
		);
		return $graph;
	}

	/** @param array<array<string, mixed>> $blocks Parsed block tree.
	 * @param list<int> $refs References already followed on the current branch.
	 * @return list<array{question: string, answer: string}>
	 */
	private function visible( array $blocks, array $refs = array() ): array {
		$items = array();
		foreach ( $blocks as $block ) {
			$name  = $block['blockName'] ?? '';
			$attrs = is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();
			if ( ( 'appgpt/section' === $name && ! ( $attrs['enabled'] ?? true ) ) || ( 'appgpt/page-hero' === $name && '' === $this->view->value( $attrs, 'title' ) ) ) {
				continue;
			}
			if ( 'appgpt/faq' === $name ) {
				$items = array_merge( $items, self::entries( $this->view, $attrs ) );
			}
			if ( 'core/html' === $name ) {
				$items = array_merge( $items, Landing::questions( (string) ( $block['innerHTML'] ?? '' ) ) );
			}
			if ( 'core/block' === $name ) {
				$id        = (int) ( $attrs['ref'] ?? 0 );
				$reference = $id > 0 && ! in_array( $id, $refs, true ) ? get_post( $id ) : null;
				if ( $reference && 'wp_block' === $reference->post_type && 'publish' === $reference->post_status ) {
					$items = array_merge( $items, $this->visible( parse_blocks( $reference->post_content ), array_merge( $refs, array( $id ) ) ) );
				}
			}
			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$items = array_merge( $items, $this->visible( $block['innerBlocks'], $refs ) );
			}
		}
		return $items;
	}
}
