<?php
/** Bounded redirects for WordPress routes.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\Store;
use WP_Error;

final class RedirectTools {
	public const OPTION       = 'appgpt_redirects';
	private const CACHE       = 'appgpt_mcp_redirect_hits';
	private const BUFFER      = 'appgpt_mcp_redirect_buffer';
	private const FLUSH_EVERY = 300;

	public function __construct( private Confirmations $confirmations ) {}

	public function register( Registry $registry ): void {
		$string = Registry::field( 'string' );
		$source = array( 'source' => $string );
		$fields = $source + array(
			'destination' => $string,
			'status'      => Registry::field( 'integer' ),
			'match'       => $string,
			'force'       => Registry::field( 'boolean' ),
			'external'    => Registry::field( 'boolean' ),
		);
		$registry->add( 'redirects_list', 'فهرست تغییر مسیر', 'read', array( $this, 'listing' ), array( 'cursor' => Registry::field( 'integer' ) ) );
		foreach ( array( 'redirect_add', 'redirect_update', 'redirect_disable' ) as $tool ) {
			$registry->add( $tool, 'تنظیم تغییر مسیر', 'seo', fn ( array $args, array $identity ) => $this->change( $tool, $args, $identity ), $fields, array( 'source' ), true, true );
		}
		$csv = array(
			'csv' => array(
				'type'      => 'string',
				'maxLength' => 100000,
			),
		);
		$registry->add( 'redirects_import_preview', 'پیش‌نمایش ورود تغییر مسیر', 'read', fn ( array $args ) => $this->import( $args, array(), false ), $csv, array( 'csv' ) );
		$registry->add( 'redirects_import', 'ورود تغییر مسیر', 'seo', fn ( array $args, array $identity ) => $this->import( $args, $identity, true ), $csv, array( 'csv' ), true, true );
		add_action( 'template_redirect', array( $this, 'redirect' ), 1 );
		add_action( \AppGPT\Core\Mcp\Module::CRON, array( $this, 'flush_activity' ) );
	}

	private function path( string $value ): string {
		if ( ! str_starts_with( $value, '/' ) || str_starts_with( $value, '//' ) || preg_match( '~[\\\\\x00-\x20\x7f]|%(?:2f|5c|00|2e)~i', $value ) ) {
			return '';
		}
		$path = strtolower( untrailingslashit( rawurldecode( explode( '?', $value, 2 )[0] ) ) );
		if ( '' === $path || str_contains( $path, '//' ) || ! preg_match( '//u', $path ) || preg_match( '~(?:^|/)\.{1,2}(?:/|$)|[?#%\\\\\x00-\x20\x7f]~', $path ) ) {
			return '';
		}
		foreach ( array( '/wp-admin', '/wp-json', '/chat', '/wp-login.php', '/.well-known' ) as $reserved ) {
			if ( $path === $reserved || str_starts_with( $path, $reserved . '/' ) ) {
				return '';
			}
		}
		return $path;
	}

	/** @return array<string, mixed> */
	private function rules(): array {
		return (array) get_option( self::OPTION, array() );
	}

	/**
	 * @param array<string, mixed> $rules Stored rules.
	 * @return array<string, mixed>|null
	 */
	private function match( string $path, array $rules ): ?array {
		$exact = $rules[ $path ] ?? null;
		if ( $exact && $exact['enabled'] && 'exact' === $exact['match'] ) {
			return $exact;
		}
		$prefix = null;
		foreach ( $rules as $source => $rule ) {
			if ( $rule['enabled'] && 'prefix' === $rule['match'] &&
				( $path === $source || str_starts_with( $path, $source . '/' ) ) &&
				strlen( $source ) > strlen( $prefix['source'] ?? '' ) ) {
				$prefix = $rule;
			}
		}
		return $prefix;
	}

	/** @param array<string, mixed> $rule Current rule. */
	private function local_destination( array $rule ): string {
		if ( $rule['external'] || 410 === $rule['status'] ) {
			return '';
		}
		return $this->path( $rule['destination'] );
	}

	/**
	 * @param array<string, mixed> $args New fields.
	 * @param array<string, mixed> $before Existing rule.
	 * @return array<string, mixed>|WP_Error
	 */
	private function normalize( array $args, array $before = array() ): array|WP_Error {
		$source      = $this->path( $args['source'] );
		$status      = (int) ( $args['status'] ?? $before['status'] ?? 301 );
		$match       = $args['match'] ?? $before['match'] ?? 'exact';
		$destination = $args['destination'] ?? $before['destination'] ?? '';
		$external    = $args['external'] ?? $before['external'] ?? false;
		if ( '' === $source || ! in_array( $status, array( 301, 302, 410 ), true ) || ! in_array( $match, array( 'exact', 'prefix' ), true ) ) {
			return new WP_Error( 'invalid_redirect', 'مبدأ یا نوع تغییر مسیر معتبر نیست.' );
		}
		if ( 410 === $status ) {
			$destination = '';
			$external    = false;
		} elseif ( $external ) {
			$parts = wp_parse_url( $destination );
			$home  = wp_parse_url( home_url(), PHP_URL_HOST );
			if ( ! $parts || 'https' !== ( $parts['scheme'] ?? '' ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ||
				strtolower( $parts['host'] ) === $home || esc_url_raw( $destination, array( 'https' ) ) !== $destination ) {
				return new WP_Error( 'invalid_destination', 'نشانی خارجی HTTPS معتبر لازم است.' );
			}
		} elseif ( '/' !== $destination && ! $this->path( $destination ) ) {
			return new WP_Error( 'invalid_destination', 'مقصد داخلی مجاز لازم است.' );
		}
		return array(
			'source'      => $source,
			'status'      => $status,
			'match'       => $match,
			'destination' => $destination,
			'external'    => $external,
			'enabled'     => true,
			'force'       => $args['force'] ?? $before['force'] ?? false,
		);
	}

	/** @param array<string, mixed> $rules Candidate redirect graph. */
	private function validate( array $rules ): ?WP_Error {
		if ( count( $rules ) > 2000 ) {
			return new WP_Error( 'redirect_limit', 'سقف تعداد تغییر مسیرها پر شده است.' );
		}
		foreach ( $rules as $rule ) {
			if ( ! $rule['enabled'] ) {
				continue;
			}
			$seen        = array( $rule['source'] => true );
			$destination = $this->local_destination( $rule );
			while ( '' !== $destination ) {
				if ( isset( $seen[ $destination ] ) ) {
					return new WP_Error( 'redirect_loop', 'تغییر مسیر چرخه ایجاد می‌کند.' );
				}
				$seen[ $destination ] = true;
				$next                 = $this->match( $destination, $rules );
				$destination          = $next ? $this->local_destination( $next ) : '';
			}
		}
		return null;
	}

	/**
	 * @param array<string, mixed> $args Tool input.
	 * @return array<string, mixed>
	 */
	public function listing( array $args ): array {
		$offset = max( 0, (int) ( $args['cursor'] ?? 0 ) );
		$items  = array_slice( array_values( $this->rules() ), $offset, 50 );
		$saved  = Store::read( 'redirect_activity' );
		foreach ( $items as &$rule ) {
			$rule['activity'] = $this->activity( $rule['source'], $saved[ $rule['source'] ] ?? array() );
		}
		return array(
			'items'           => $items,
			'next_cursor'     => 50 === count( $items ) ? $offset + 50 : null,
			'counter_backend' => $this->backend(),
		);
	}

	/**
	 * @param array<string, mixed> $args Rule input.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	public function change( string $tool, array $args, array $identity ): array|WP_Error {
		$source = $this->path( $args['source'] );
		if ( ! $source || ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'forbidden', 'تغییر این مسیر مجاز نیست.' );
		}
		return Store::lock(
			self::OPTION,
			function () use ( $tool, $args, $identity, $source ) {
				$rules  = $this->rules();
				$before = $rules[ $source ] ?? array();
				if ( ( 'redirect_add' === $tool ) === (bool) $before ) {
					return new WP_Error( 'redirect_conflict', 'وضعیت فعلی قانون با این عملیات سازگار نیست.' );
				}
				$rule = 'redirect_disable' === $tool ? array_replace( $before, array( 'enabled' => false ) ) : $this->normalize( $args, $before );
				if ( is_wp_error( $rule ) ) {
					return $rule;
				}
				$rules[ $source ] = $rule;
				$error            = $this->validate( $rules );
				if ( $error ) {
					return $error;
				}
				$check = $this->confirmations->check(
					$identity,
					$tool,
					$args,
					array(
						'summary_fa' => 'قانون تغییر مسیر تغییر می‌کند.',
						'diff'       => array(
							'before' => $before,
							'after'  => $rule,
						),
					),
					hash( 'sha256', (string) wp_json_encode( $before ) )
				);
				if ( true !== $check ) {
					return $check;
				}
				return $this->save( $rules, array( 'rule' => $rule ) );
			}
		);
	}

	/**
	 * @param array<string, mixed> $args CSV and approval.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	public function import( array $args, array $identity, bool $write ): array|WP_Error {
		if ( $write && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'forbidden', 'مجوز ورود قوانین وجود ندارد.' );
		}
		$lines = preg_split( '/\R/', trim( $args['csv'] ) );
		if ( ! $lines || count( $lines ) > 201 ) {
			return new WP_Error( 'invalid_csv', 'حداکثر ۲۰۰ قانون بفرستید.' );
		}
		$incoming = array();
		foreach ( $lines as $index => $line ) {
			$columns = str_getcsv( $line, ',', '"', '' );
			if ( 0 === $index && 'source' === $columns[0] ) {
				continue;
			}
			if ( count( $columns ) < 2 || ! is_string( $columns[0] ) ) {
				return new WP_Error( 'invalid_csv', 'ستون‌های source,destination,status,match لازم‌اند.' );
			}
			$rule = $this->normalize(
				array(
					'source'      => $columns[0],
					'destination' => $columns[1],
					'status'      => $columns[2] ?? 301,
					'match'       => $columns[3] ?? 'exact',
				)
			);
			if ( is_wp_error( $rule ) ) {
				return $rule;
			}
			$incoming[ $rule['source'] ] = $rule;
		}
		return Store::lock(
			self::OPTION,
			function () use ( $incoming, $write, $args, $identity ) {
				$current = $this->rules();
				$rules   = array_replace( $current, $incoming );
				$error   = $this->validate( $rules );
				if ( $error ) {
					return $error;
				}
				$preview = array(
					'summary_fa' => 'قوانین CSV وارد می‌شوند.',
					'diff'       => array_values( $incoming ),
				);
				if ( ! $write ) {
					return $preview;
				}
				$check = $this->confirmations->check( $identity, 'redirects_import', $args, $preview, hash( 'sha256', (string) wp_json_encode( $current ) ) );
				return true === $check ? $this->save( $rules, array( 'count' => count( $incoming ) ) ) : $check;
			}
		);
	}

	/**
	 * @param array<string, mixed> $rules Candidate rules.
	 * @param array<string, mixed> $result Tool results.
	 * @return array<string, mixed>|WP_Error
	 */
	private function save( array $rules, array $result ): array|WP_Error {
		return $rules === $this->rules() || update_option( self::OPTION, $rules, false )
			? $result + array( 'applied' => true )
			: new WP_Error( 'write_failed', 'قوانین تغییر مسیر ذخیره نشدند.' );
	}

	private function counter( string $source ): string {
		return md5( home_url() . "\0" . $source );
	}

	/** Where hits are counted: a persistent object cache, APCu, or a short-lived transient buffer. */
	private function backend(): string {
		if ( wp_using_ext_object_cache() ) {
			return 'object_cache';
		}
		return function_exists( 'apcu_enabled' ) && apcu_enabled() ? 'apcu' : 'transient';
	}

	/** @return array<string, mixed> Keys hits, last (both source => value) and flushed (timestamp). */
	private function buffer(): array {
		$buffer = get_transient( self::BUFFER );
		return is_array( $buffer ) && isset( $buffer['hits'], $buffer['last'], $buffer['flushed'] ) ? $buffer : array(
			'hits'    => array(),
			'last'    => array(),
			'flushed' => time(),
		);
	}

	/** Moves buffered hits into the saved totals; concurrent requests may lose a few hits, which is acceptable for analytics. */
	private function persist_buffer(): void {
		$buffer = $this->buffer();
		delete_transient( self::BUFFER );
		if ( ! $buffer['hits'] ) {
			return;
		}
		Store::change(
			'redirect_activity',
			function ( array &$saved ) use ( $buffer ): void {
				foreach ( array_intersect_key( $buffer['hits'], $this->rules() ) as $source => $hits ) {
					$previous         = $saved[ $source ] ?? array();
					$saved[ $source ] = array(
						'hits'       => (int) ( $previous['hits'] ?? 0 ) + (int) $hits,
						'last'       => gmdate( DATE_ATOM, $buffer['last'][ $source ] ?? time() ),
						'checkpoint' => (int) ( $previous['checkpoint'] ?? 0 ),
					);
				}
			}
		);
	}

	private function record_hit( string $source ): void {
		$key = $this->counter( $source );
		if ( 'transient' === $this->backend() ) {
			$buffer         = $this->buffer();
			$buffer['hits'] = array_replace( $buffer['hits'], array( $source => (int) ( $buffer['hits'][ $source ] ?? 0 ) + 1 ) );
			$buffer['last'] = array_replace( $buffer['last'], array( $source => time() ) );
			if ( time() - $buffer['flushed'] >= self::FLUSH_EVERY ) {
				set_transient( self::BUFFER, $buffer, 7 * DAY_IN_SECONDS );
				$this->persist_buffer();
				return;
			}
			set_transient( self::BUFFER, $buffer, 7 * DAY_IN_SECONDS );
		} elseif ( wp_using_ext_object_cache() ) {
			wp_cache_add( $key, 0, self::CACHE );
			wp_cache_incr( $key, 1, self::CACHE );
			wp_cache_set( $key . ':last', time(), self::CACHE );
		} elseif ( function_exists( 'apcu_enabled' ) && apcu_enabled() ) {
			$key = self::CACHE . ':' . $key;
			apcu_add( $key, 0 );
			apcu_inc( $key );
			apcu_store( $key . ':last', time() );
		}
	}

	/**
	 * @param array<string, int|string> $saved Persisted counter checkpoint.
	 * @return array{hits:int,last:?string,checkpoint:int}
	 */
	private function activity( string $source, array $saved ): array {
		$key  = $this->counter( $source );
		$hits = false;
		$last = false;
		if ( wp_using_ext_object_cache() ) {
			$hits = wp_cache_get( $key, self::CACHE );
			$last = wp_cache_get( $key . ':last', self::CACHE );
		} elseif ( function_exists( 'apcu_enabled' ) && apcu_enabled() ) {
			$key  = self::CACHE . ':' . $key;
			$hits = apcu_fetch( $key );
			$last = apcu_fetch( $key . ':last' );
		}
		$old = (int) ( $saved['checkpoint'] ?? 0 );
		$now = false === $hits ? $old : (int) $hits;
		if ( 'transient' === $this->backend() ) {
			$buffer = $this->buffer();
			$hits   = $buffer['hits'][ $source ] ?? 0;
			$last   = $hits ? ( $buffer['last'][ $source ] ?? false ) : false;
			$now    = $old;
		} else {
			$hits = $now >= $old ? $now - $old : $now;
		}
		return array(
			'hits'       => (int) ( $saved['hits'] ?? 0 ) + (int) $hits,
			'last'       => $last ? gmdate( DATE_ATOM, (int) $last ) : ( isset( $saved['last'] ) ? (string) $saved['last'] : null ),
			'checkpoint' => $now,
		);
	}

	public function flush_activity(): void {
		if ( 'transient' === $this->backend() ) {
			$this->persist_buffer();
			return;
		}
		Store::change(
			'redirect_activity',
			function ( array &$saved ): void {
				$rules = $this->rules();
				$saved = array_intersect_key( $saved, $rules );
				foreach ( array_keys( $rules ) as $source ) {
					$previous = $saved[ $source ] ?? array();
					$activity = $this->activity( $source, $previous );
					if ( $activity['hits'] ) {
						$saved[ $source ] = $activity;
					}
				}
			}
		);
	}

	public function redirect(): void {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- The path is validated by path().
		$uri  = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
		$path = $this->path( $uri );
		$rule = '' !== $path ? $this->match( $path, $this->rules() ) : null;
		if ( ! $rule ) {
			$this->canonical_slash( $uri, $path );
			return;
		}
		if ( ! is_404() && ! $rule['force'] ) {
			return;
		}
		$this->record_hit( $rule['source'] );
		if ( 410 === $rule['status'] ) {
			status_header( 410 );
			nocache_headers();
			exit;
		}
		if ( $rule['external'] ) {
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Explicit HTTPS external destination validated in normalize().
			wp_redirect( $rule['destination'], $rule['status'], 'AppGPT MCP' );
		} else {
			wp_safe_redirect( home_url( $rule['destination'] ), $rule['status'], 'AppGPT MCP' );
		}
		exit;
	}

	private function canonical_slash( string $uri, string $path ): void {
		if ( '' === $path || ! get_option( 'appgpt_mcp_trailing_slash' ) || ! is_singular() ) {
			return;
		}
		$parts          = explode( '?', $uri, 2 );
		$canonical      = get_permalink( get_queried_object_id() );
		$canonical_path = $canonical ? (string) wp_parse_url( $canonical, PHP_URL_PATH ) : '';
		if ( ! str_ends_with( $parts[0], '/' ) && $parts[0] . '/' === $canonical_path ) {
			wp_safe_redirect( $canonical . ( isset( $parts[1] ) ? '?' . $parts[1] : '' ), 301, 'AppGPT MCP' );
			exit;
		}
	}
}
