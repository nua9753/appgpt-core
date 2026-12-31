<?php

namespace AppGPT\Core\Magazine;

use DOMDocument;
use DOMElement;
use DOMNode;
use WP_Post;

final class Article {
	private const NOISE = array( 'ask-ai-wrap' );

	public string $lead = '';

	public string $digest = '';

	public string $intro = '';

	public array $sections = array();

	private DOMDocument $page;

	public function __construct( WP_Post $post ) {
		$content = (string) apply_filters( 'the_content', $post->post_content );
		$content = (string) preg_replace_callback(
			'#<section class="ag-sum".*?</section>#s',
			function ( array $found ): string {
				$this->digest = preg_match( '#<ul>.*?</ul>#s', $found[0], $list ) ? $list[0] : '';
				return '';
			},
			$content
		);
		$content = (string) preg_replace( array( '#<h1\b[^>]*>(?:\s|&nbsp;|<br\s*/?>)*</h1>#i', '#<(/?)h1\b#i' ), array( '', '<$1h2' ), $content );
		$this->split( $this->nodes( $content ) );
		if ( '' === $this->lead ) {
			$this->lead = esc_html( wp_strip_all_tags( get_the_excerpt( $post ) ) );
		}
	}

	private function nodes( string $content ): array {
		$this->page = new DOMDocument();
		$quiet      = libxml_use_internal_errors( true );
		$this->page->loadHTML( '<?xml encoding="utf-8"?><html><body>' . $content . '</body></html>', LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $quiet );
		$body = $this->page->getElementsByTagName( 'body' )->item( 0 );
		return $body ? array_values( array_filter( iterator_to_array( $body->childNodes ), array( $this, 'keep' ) ) ) : array();
	}

	private function keep( DOMNode $node ): bool {
		if ( ! $node instanceof DOMElement ) {
			return '' !== trim( $node->textContent ) && XML_COMMENT_NODE !== $node->nodeType;
		}
		return 'style' !== $node->tagName && ! array_intersect( self::NOISE, explode( ' ', $node->getAttribute( 'class' ) ) );
	}

	private function split( array $nodes ): void {
		$first = $nodes[0] ?? null;
		if ( $first instanceof DOMElement && 'p' === $first->tagName && mb_strlen( trim( $first->textContent ) ) > 40 ) {
			$this->lead = $this->inner( $first );
			array_shift( $nodes );
		}
		$level = $this->level( $nodes );
		$html  = '';
		$now   = null;
		foreach ( $nodes as $node ) {
			if ( $node instanceof DOMElement && $level === $node->tagName ) {
				$this->close( $now, $html );
				$html = '';
				$id   = $node->getAttribute( 'id' );
				$now  = array(
					'id'    => '' !== $id ? $id : 'bakhsh-' . ( count( $this->sections ) + 1 ),
					'tag'   => $level,
					'title' => $this->inner( $node ),
					'name'  => trim( $node->textContent ),
				);
				continue;
			}
			if ( $node instanceof DOMElement && str_contains( $node->getAttribute( 'class' ), 'wp-block-table' ) ) {
				$node->setAttribute( 'tabindex', '0' );
				$this->label( $node );
			}
			$html .= $this->page->saveHTML( $node );
		}
		$this->close( $now, $html );
	}

	private function label( DOMElement $table ): void {
		$names = array();
		$head  = $table->getElementsByTagName( 'thead' )->item( 0 );
		foreach ( $head ? $head->getElementsByTagName( 'th' ) : array() as $cell ) {
			$names[] = trim( $cell->textContent );
		}
		if ( ! $names || $table->getElementsByTagName( 'td' )->length % count( $names ) ) {
			return;
		}
		$table->setAttribute( 'class', $table->getAttribute( 'class' ) . ' is-labelled' );
		foreach ( $table->getElementsByTagName( 'td' ) as $index => $cell ) {
			$cell->setAttribute( 'data-label', $names[ $index % count( $names ) ] );
		}
	}

	private function level( array $nodes ): string {
		$tags = array_count_values( array_map( static fn ( DOMNode $node ): string => $node->nodeName, $nodes ) );
		return ( $tags['h2'] ?? 0 ) > 1 || ! isset( $tags['h3'] ) ? 'h2' : 'h3';
	}

	private function close( ?array $section, string $html ): void {
		if ( null === $section ) {
			$this->intro = $html;
			return;
		}
		$this->sections[] = array(
			...$section,
			'html' => $html,
		);
	}

	private function inner( DOMElement $element ): string {
		return implode( '', array_map( fn ( DOMNode $node ): string => (string) $this->page->saveHTML( $node ), iterator_to_array( $element->childNodes ) ) );
	}
}
