<?php
/**
 * Picks the key sentences of a Persian article without any outside service.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Blog;

final class Digest {
	public const LINES = 3;

	private const MIN = 45;
	private const MAX = 230;

	/** Common words that say nothing about the subject. */
	private const STOP = 'از به با در را و یا که این آن برای تا هم هر می نمی شود شده شد است هست نیست بود باشد باشید کند کنند کنید کنیم کرد کردن شما ما من او خود خودتان خودش یک دو سه چند چه اگر اما ولی پس نیز دیگر بر بی های ها ای تان شان مان دارد دارند دارید داشته دهد دهند دهید همه همین همان آنها اینکه چون روی بین بعد قبل حتی فقط خیلی بیشتر بهتر توانید تواند توان باید شاید مثل مانند طور';

	/**
	 * Article text in reading order, one entry per heading section.
	 *
	 * @return list<string>
	 */
	public static function sections( string $html ): array {
		$html     = (string) preg_replace( '#<(script|style|table|figure|pre|form|nav|aside|blockquote)\b.*?</\1>#is', ' ', $html );
		$html     = (string) preg_replace( '#<!--.*?-->#s', ' ', $html );
		$sections = array();
		foreach ( (array) preg_split( '#<h[1-6]\b.*?</h[1-6]>#is', $html ) as $part ) {
			preg_match_all( '#<p\b[^>]*>(.*?)</p>#is', (string) $part, $found );
			$lines = array_filter( array_map( array( self::class, 'plain' ), $found[1] ) );
			if ( $lines ) {
				$sections[] = implode( "\n", $lines );
			}
		}
		return $sections;
	}

	public static function plain( string $html ): string {
		$text = html_entity_decode( wp_strip_all_tags( (string) preg_replace( '#<br\s*/?>#i', ' ', $html ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $text ) );
	}

	/**
	 * The most telling sentences, at most one per section, in reading order.
	 *
	 * @return list<string>
	 */
	public static function lines( string $title, string $html ): array {
		$sentences = array();
		$words     = array();
		foreach ( self::sections( $html ) as $section => $text ) {
			$place = 0;
			foreach ( (array) preg_split( '/(?<=[.!؟?])\s+|\n+/u', $text ) as $sentence ) {
				$sentence = trim( (string) $sentence );
				$terms    = self::terms( $sentence );
				foreach ( $terms as $term ) {
					$words[ $term ] = ( $words[ $term ] ?? 0 ) + 1;
				}
				$length = mb_strlen( $sentence );
				// Questions and lead-ins to a list mean nothing on their own.
				if ( $length >= self::MIN && $length <= self::MAX && $terms && ! preg_match( '/[؟?:：]$/u', $sentence ) ) {
					$sentences[] = compact( 'sentence', 'terms', 'section', 'place' );
				}
				++$place;
			}
		}
		$subject = array_flip( self::terms( $title ) );
		$best    = array();
		foreach ( $sentences as $order => $item ) {
			$score = 0.0;
			foreach ( $item['terms'] as $term ) {
				$score += log( 1 + $words[ $term ] ) + ( isset( $subject[ $term ] ) ? 2 : 0 );
			}
			$score /= sqrt( count( $item['terms'] ) );
			// Writers put the answer in the first sentence of a section.
			$score *= 0 === $item['place'] ? 1.3 : 1;
			$other  = $best[ $item['section'] ] ?? null;
			if ( ! $other || $score > $other['score'] ) {
				$best[ $item['section'] ] = array(
					'score' => $score,
					'order' => $order,
					'text'  => $item['sentence'],
				);
			}
		}
		usort( $best, static fn ( array $a, array $b ): int => $b['score'] <=> $a['score'] );
		$best = array_slice( $best, 0, self::LINES );
		usort( $best, static fn ( array $a, array $b ): int => $a['order'] <=> $b['order'] );
		return count( $best ) > 1 ? array_column( $best, 'text' ) : array();
	}

	/** @return list<string> */
	private static function terms( string $text ): array {
		static $stop = null;
		$stop      ??= array_flip( explode( ' ', self::STOP ) );
		$text        = str_replace( array( 'ي', 'ك', "\u{200C}" ), array( 'ی', 'ک', ' ' ), mb_strtolower( $text ) );
		preg_match_all( '/[\p{L}\p{N}]{2,}/u', $text, $found );
		return array_values( array_unique( array_filter( $found[0], static fn ( string $word ): bool => ! isset( $stop[ $word ] ) ) ) );
	}
}
