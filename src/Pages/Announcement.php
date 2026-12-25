<?php
/**
 * One thin announcement bar above the site header.
 *
 * The browser decides when to show it, so a cached page still follows the schedule.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Pages;

use AppGPT\Core\Blocks\View;
use WP_Post;

final class Announcement {
	/** Managed pages that are not landings. */
	private const OTHER = array( 'home', 'new-home', 'blog', 'news', 'about', 'contact', 'terms', 'privacy', 'money-back', 'lucky-wheel' );

	private const STYLE = '.appgpt-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:6px 14px;padding:6px 14px;font-size:14px;line-height:1.7;background:#15171c;color:#fff}'
		. '.appgpt-bar[hidden],.appgpt-bar [hidden]{display:none}.appgpt-bar.is-red{background:#b3122e}.appgpt-bar.is-teal{background:#0b5f5c}.appgpt-bar.is-yellow{background:#ffd84d;color:#15171c}'
		. '[data-theme=dark] .appgpt-bar.is-ink{box-shadow:inset 0 -1px #2a2d35}'
		. '.appgpt-bar p{margin:0;font:inherit;font-weight:600;color:inherit}.appgpt-bar span{white-space:nowrap}'
		. '.appgpt-bar a{display:inline-flex;align-items:center;min-height:32px;padding:0 14px;border-radius:7px;background:#fff;color:#15171c;font-weight:700;text-decoration:none;white-space:nowrap}.appgpt-bar.is-yellow a{background:#15171c;color:#fff}'
		. '.appgpt-bar button{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;margin:0;padding:0;border:0;border-radius:7px;background:none;color:inherit;cursor:pointer}'
		. '.appgpt-bar :is(a,button):focus-visible{outline:2px solid currentColor;outline-offset:2px}'
		. '@media(max-width:767px){.appgpt-bar{justify-content:flex-start}.appgpt-bar p{flex:1 1 calc(100% - 56px)}.appgpt-bar button{order:1}.appgpt-bar :is(span,a){order:2}.appgpt-bar a{margin-inline-start:auto}}';

	// Runs right after the bar, before the first paint, so nothing below it jumps.
	private const SCRIPT = "(function(){var b=document.getElementById('appgpt-bar'),d=b.dataset,k='appgpt-bar',n=Date.now()/1000,s='';try{s=localStorage.getItem(k)}catch(e){}"
		. 'if(s===d.id||n<+d.start||(+d.end&&n>=+d.end))return;'
		. "var c=b.querySelector('span');if(c){var l=Math.ceil((+d.end-n)/86400)-1;c.textContent=l>0?l.toLocaleString('fa-IR')+' روز مانده':'آخرین روز'}"
		. "b.hidden=false;b.querySelector('button').onclick=function(){b.hidden=true;try{localStorage.setItem(k,d.id)}catch(e){}}})()";

	public function __construct( private Manager $pages, private View $view ) {}

	public function register(): void {
		add_action( 'wp_head', array( $this, 'style' ) );
		add_action( 'wp_body_open', array( $this, 'render' ), 5 );
	}

	public function style(): void {
		if ( $this->visible() ) {
			echo '<style id="appgpt-bar-css">' . self::STYLE . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Constant CSS.
		}
	}

	public function render(): void {
		if ( ! $this->visible() ) {
			return;
		}
		$bar   = $this->view->settings->get( 'announce' );
		$href  = '' !== $bar['button'] ? $this->view->link( (string) $bar['href'] ) : '';
		$end   = $this->end( $bar );
		$start = $this->time( (string) $bar['start'] );
		$id    = substr( md5( $bar['text'] . '|' . $bar['button'] . '|' . $bar['href'] . '|' . $bar['start'] ), 0, 12 );
		printf(
			'<aside id="appgpt-bar" class="appgpt-bar is-%1$s" lang="fa" dir="rtl" aria-label="اعلان" data-nosnippet data-id="%2$s" data-start="%3$d" data-end="%4$d" hidden><p>%5$s</p>%6$s%7$s<button type="button" aria-label="بستن اعلان"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></aside>',
			esc_attr( (string) $bar['tone'] ),
			esc_attr( $id ),
			(int) $start,
			(int) $end,
			esc_html( (string) $bar['text'] ),
			true === $bar['timer'] && $end ? '<span></span>' : '',
			'' !== $href ? '<a href="' . esc_url( $href ) . '">' . esc_html( (string) $bar['button'] ) . '</a>' : ''
		);
		wp_print_inline_script_tag( self::SCRIPT );
	}

	private function visible(): bool {
		$bar = $this->view->settings->get( 'announce' );
		if ( true !== $bar['enabled'] || '' === $bar['text'] ) {
			return false;
		}
		$end = $this->end( $bar );
		if ( $end && time() >= $end ) {
			return false;
		}
		$post = get_queried_object();
		$key  = $post instanceof WP_Post && $this->pages->active_definition( $post ) ? (string) get_post_meta( $post->ID, Manager::KEY, true ) : '';
		return match ( $bar['where'] ) {
			'landings' => '' !== $key && ! in_array( $key, self::OTHER, true ),
			'blog'     => in_array( $key, array( 'blog', 'news' ), true ) || is_singular( 'post' ) || is_category() || is_tag() || is_author() || is_date() || ( is_home() && ! is_front_page() ),
			default    => true,
		};
	}

	/** @param array<string, bool|int|string> $bar Announcement settings. */
	private function end( array $bar ): int {
		return $this->time( (string) $bar['end'], '+1 day' );
	}

	private function time( string $date, string $shift = '+0 day' ): int {
		$day = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		return $day ? $day->modify( $shift )->getTimestamp() : 0;
	}
}
