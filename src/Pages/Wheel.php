<?php
/**
 * The lucky wheel: picks a prize on the server and hands out its discount code.
 *
 * Codes never reach the page source; the browser gets one only as the answer to a spin.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Pages;

use AppGPT\Core\Settings\Settings;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * @phpstan-type Prize array{name: string, icon: string, code: string, chance: int, limit: int, won: int}
 */
final class Wheel {
	public const SLOTS = 6;
	public const ICONS = array( 'photo', 'photos', 'album', 'wallet', 'none' );

	/** The shape of a slice that wins nothing and needs no code. */
	public const BLANK = 'none';

	private const COUNTS = 'appgpt_core_wheel_counts';
	private const COOKIE = 'appgpt_wheel';

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes(): void {
		register_rest_route(
			'appgpt/v1',
			'/wheel/spin',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'answer' ),
				// Open to every visitor. No nonce: the page may come from a cache that outlives one.
				'permission_callback' => '__return_true',
				'args'                => array(
					'prizes' => array(
						'type'     => 'array',
						'required' => true,
						'maxItems' => self::SLOTS,
						'items'    => array( 'type' => 'string' ),
					),
				),
			)
		);
	}

	/** Slices that have a name, a chance and, unless blank, a code, keyed by slot.
	 *
	 * @return array<string, Prize>
	 */
	public function prizes(): array {
		$values = $this->settings->get( 'wheel' );
		$counts = $this->counts();
		$prizes = array();
		for ( $slot = 1; $slot <= self::SLOTS; $slot++ ) {
			$key   = 'p' . $slot;
			$blank = self::BLANK === $values[ $key . '_icon' ];
			if ( '' === $values[ $key . '_name' ] || ( ! $blank && '' === $values[ $key . '_code' ] ) || (int) $values[ $key . '_chance' ] < 1 ) {
				continue;
			}
			$prizes[ $key ] = array(
				'name'   => (string) $values[ $key . '_name' ],
				'icon'   => (string) $values[ $key . '_icon' ],
				'code'   => $blank ? '' : (string) $values[ $key . '_code' ],
				'chance' => (int) $values[ $key . '_chance' ],
				'limit'  => (int) $values[ $key . '_limit' ],
				'won'    => $counts[ $key ] ?? 0,
			);
		}
		return $prizes;
	}

	/** Prizes that can still be won.
	 *
	 * @return array<string, Prize>
	 */
	public function available(): array {
		return array_filter( $this->prizes(), static fn ( array $prize ): bool => 0 === $prize['limit'] || $prize['won'] < $prize['limit'] );
	}

	/** A wheel needs two different slices, and something to win on one of them. */
	public function open(): bool {
		$values = $this->settings->get( 'wheel' );
		$end    = \DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $values['end'], wp_timezone() );
		return true === $values['enabled'] && count( $this->prizes() ) > 1 && array_filter( array_column( $this->available(), 'code' ) ) && ( ! $end || time() < $end->modify( '+1 day' )->getTimestamp() );
	}

	/** @return array<string, int> */
	public function counts(): array {
		$counts = get_option( self::COUNTS, array() );
		return is_array( $counts ) ? array_map( 'intval', $counts ) : array();
	}

	public function reset(): void {
		update_option( self::COUNTS, array(), false );
	}

	/** @param WP_REST_Request<array<string, mixed>> $request Prizes drawn on the visitor's wheel. */
	public function answer( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$cookie = isset( $_COOKIE[ self::COOKIE ] ) && is_string( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		$result = $this->spin( (array) $request['prizes'], $cookie );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( $result['new'] ) {
			setcookie(
				self::COOKIE,
				$this->ticket( $result['key'], $result['until'] ),
				array(
					'expires'  => $result['until'],
					'path'     => '/',
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
		}
		$response = new WP_REST_Response( $result );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * @param array<mixed> $shown Prize keys drawn on the visitor's wheel.
	 * @return array{key: string, name: string, icon: string, code: string, until: int, new: bool}|WP_Error
	 */
	public function spin( array $shown, string $cookie = '' ): array|WP_Error {
		$known = $this->redeem( $cookie );
		if ( $known ) {
			return $known;
		}
		if ( ! $this->open() ) {
			return new WP_Error( 'appgpt_wheel_closed', 'گردونه فعلا بسته است.', array( 'status' => 409 ) );
		}
		global $wpdb;
		$lock = 'appgpt:' . substr( hash( 'sha256', DB_NAME . ':' . $wpdb->prefix . ':wheel' ), 0, 48 );
		// One spin at a time, so a prize never goes past its limit.
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) {
			return new WP_Error( 'appgpt_wheel_busy', 'گردونه شلوغ است. چند ثانیه دیگر دوباره بچرخانید.', array( 'status' => 503 ) );
		}
		try {
			wp_cache_delete( self::COUNTS, 'options' );
			wp_cache_delete( 'notoptions', 'options' );
			$prizes = array_intersect_key( $this->available(), array_flip( array_filter( $shown, 'is_string' ) ) );
			if ( ! $prizes ) {
				return new WP_Error( 'appgpt_wheel_changed', 'جایزه ها عوض شده اند. صفحه را تازه کنید.', array( 'status' => 409 ) );
			}
			$key            = $this->draw( $prizes );
			$counts         = $this->counts();
			$counts[ $key ] = ( $counts[ $key ] ?? 0 ) + 1;
			if ( ! update_option( self::COUNTS, $counts, false ) ) {
				return new WP_Error( 'appgpt_wheel_write', 'چرخش ثبت نشد. دوباره بچرخانید.', array( 'status' => 500 ) );
			}
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
		$days = $this->settings->get( 'wheel' )[ self::BLANK === $prizes[ $key ]['icon'] ? 'retry' : 'days' ];
		return $this->result( $key, $prizes[ $key ], time() + (int) $days * DAY_IN_SECONDS, true );
	}

	/** Signed note of what a visitor won, so a second spin gives the same prize. */
	public function ticket( string $key, int $until ): string {
		return $key . '.' . $until . '.' . wp_hash( 'appgpt-wheel|' . $key . '|' . $until );
	}

	/** @param non-empty-array<string, Prize> $prizes Prizes to draw from. */
	private function draw( array $prizes ): string {
		$ticket = random_int( 1, array_sum( array_column( $prizes, 'chance' ) ) );
		foreach ( $prizes as $key => $prize ) {
			$ticket -= $prize['chance'];
			if ( $ticket <= 0 ) {
				return $key;
			}
		}
		return array_key_last( $prizes );
	}

	/** @return array{key: string, name: string, icon: string, code: string, until: int, new: bool}|null */
	private function redeem( string $cookie ): ?array {
		$parts = explode( '.', $cookie );
		if ( 3 !== count( $parts ) || (int) $parts[1] < time() || ! hash_equals( $this->ticket( $parts[0], (int) $parts[1] ), $cookie ) ) {
			return null;
		}
		$prize = $this->prizes()[ $parts[0] ] ?? null;
		return $prize ? $this->result( $parts[0], $prize, (int) $parts[1], false ) : null;
	}

	/**
	 * @param Prize $prize Prize of the slot.
	 * @return array{key: string, name: string, icon: string, code: string, until: int, new: bool}
	 */
	private function result( string $key, array $prize, int $until, bool $fresh ): array {
		return array(
			'key'   => $key,
			'name'  => $prize['name'],
			'icon'  => $prize['icon'],
			'code'  => $prize['code'],
			'until' => $until,
			'new'   => $fresh,
		);
	}
}
