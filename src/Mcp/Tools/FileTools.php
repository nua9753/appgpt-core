<?php
/** Scoped file inspection and protected edits.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Tools;

use AppGPT\Core\Mcp\Module;
use AppGPT\Core\Mcp\Safety\Backups;
use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\FileLint;
use AppGPT\Core\Mcp\Safety\PathPolicy;
use AppGPT\Core\Mcp\Safety\Redaction;
use AppGPT\Core\Mcp\Safety\Store;
use WP_Error;

final class FileTools {
	private const LIMIT = 524288;

	public function __construct( private Confirmations $confirmations, private PathPolicy $paths, private Backups $backups ) {}

	public function register( Registry $registry ): void {
		$string = Registry::field( 'string' );
		$int    = Registry::field( 'integer' );
		$path   = array( 'path' => $string );
		$walk   = $path + array(
			'depth'  => array(
				'type'    => 'integer',
				'minimum' => 0,
				'maximum' => 3,
			),
			'glob'   => $string,
			'cursor' => $int,
		);
		$registry->add( 'files_list', 'فهرست فایل‌ها', 'files_read', array( $this, 'listing' ), $walk, array( 'path' ) );
		$registry->add(
			'file_read',
			'خواندن فایل',
			'files_read',
			array( $this, 'read' ),
			$path + array(
				'offset' => $int,
				'length' => $int,
			),
			array( 'path' )
		);
		$registry->add(
			'files_search',
			'جست‌وجوی متن فایل‌ها',
			'files_read',
			array( $this, 'search' ),
			$walk + array(
				'query' => array(
					'type'      => 'string',
					'minLength' => 2,
					'maxLength' => 200,
				),
			),
			array( 'path', 'query' )
		);
		$registry->add( 'backups_list', 'نسخه‌های پشتیبان فایل', 'files_read', array( $this, 'list_backups' ), array( 'cursor' => $int ) );
		$registry->add(
			'logs_tail',
			'انتهای گزارش‌ها',
			'files_read',
			array( $this, 'logs' ),
			array(
				'source' => array(
					'type' => 'string',
					'enum' => array( 'wp_debug', 'php', 'mcp' ),
				),
				'lines'  => array(
					'type'    => 'integer',
					'minimum' => 1,
					'maximum' => 500,
				),
				'grep'   => $string,
			),
			array( 'source' )
		);
		$registry->add( 'theme_info', 'مشخصات قالب', 'read', array( $this, 'theme_info' ) );
		$registry->add(
			'file_write',
			'ویرایش یا ساخت فایل با پشتیبان و بررسی',
			'code_admin',
			fn ( array $args, array $identity ) => $this->write( $args, $identity, false ),
			$path + array(
				'content'         => $string,
				'old_string'      => $string,
				'new_string'      => $string,
				'expected_sha256' => $string,
			),
			array( 'path' ),
			true,
			true
		);
		$registry->add(
			'file_rollback',
			'بازگرداندن نسخهٔ فایل',
			'code_admin',
			fn ( array $args, array $identity ) => $this->write( $args, $identity, true ),
			array(
				'backup_id'       => $string,
				'expected_sha256' => $string,
			),
			array( 'backup_id' ),
			true,
			true
		);
	}

	private function denied(): WP_Error {
		return new WP_Error( 'forbidden', 'مجوز فایل یا گزارش وجود ندارد.' );
	}

	private function relative( string $absolute ): string {
		return substr( wp_normalize_path( $absolute ), strlen( trailingslashit( wp_normalize_path( (string) realpath( ABSPATH ) ) ) ) );
	}

	/**
	 * @param array<string, mixed> $args Listing controls.
	 * @return list<array<string, mixed>>|WP_Error
	 */
	private function scan( array $args ): array|WP_Error {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->denied();
		}
		$base = $this->paths->resolve( $args['path'], 'list' );
		if ( is_wp_error( $base ) || ! is_dir( $base ) || ! is_readable( $base ) ) {
			return $this->denied();
		}
		$glob = $args['glob'] ?? '*';
		if ( strlen( $glob ) > 160 || str_contains( $glob, '/' ) || str_contains( $glob, '\\' ) ) {
			return new WP_Error( 'invalid_glob', 'الگوی فایل معتبر نیست.' );
		}
		$depth   = (int) ( $args['depth'] ?? 2 );
		$queue   = array( array( $base, 0 ) );
		$rows    = array();
		$visited = 0;
		while ( $queue && $visited < 4000 ) {
			[$directory, $level] = array_shift( $queue );
			foreach ( new \FilesystemIterator( $directory, \FilesystemIterator::SKIP_DOTS ) as $entry ) {
				++$visited;
				$relative = $this->relative( $entry->getPathname() );
				if ( $entry->isLink() || is_wp_error( $this->paths->resolve( $relative, 'list' ) ) ) {
					continue;
				}
				if ( $entry->isDir() && $level < $depth && $entry->isReadable() ) {
					$queue[] = array( $entry->getPathname(), $level + 1 );
				}
				if ( fnmatch( $glob, $entry->getFilename() ) ) {
					$rows[] = array(
						'path'  => $relative,
						'type'  => $entry->isDir() ? 'directory' : 'file',
						'bytes' => $entry->isFile() ? $entry->getSize() : 0,
					);
				}
				if ( $visited >= 4000 ) {
					break;
				}
			}
		}
		return $rows;
	}

	/**
	 * @param array<string, mixed> $args Listing controls.
	 * @return array<string, mixed>|WP_Error
	 */
	public function listing( array $args ): array|WP_Error {
		$rows = $this->scan( $args );
		if ( is_wp_error( $rows ) ) {
			return $rows;
		}
		$page = max( 0, (int) ( $args['cursor'] ?? 0 ) );
		return array(
			'items'       => array_slice( $rows, $page, 100 ),
			'next_cursor' => count( $rows ) > $page + 100 ? $page + 100 : null,
		);
	}

	private function contents( string $file, int $limit = self::LIMIT ): string|WP_Error {
		if ( ! is_file( $file ) || ! is_readable( $file ) || wp_filesize( $file ) > $limit ) {
			return new WP_Error( 'file_limit', 'فایل قابل خواندن نیست یا از سقف اندازه بیشتر است.' );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bounded local read of a resolved path.
		$text = file_get_contents( $file, false, null, 0, $limit + 1 );
		if ( false === $text || strlen( $text ) > $limit || str_contains( $text, "\0" ) || ! preg_match( '//u', $text ) ) {
			return new WP_Error( 'invalid_file', 'فایل متنی UTF-8 معتبر نیست.' );
		}
		return $text;
	}

	/**
	 * @param array<string, mixed> $args File and byte window.
	 * @return array<string, mixed>|WP_Error
	 */
	public function read( array $args ): array|WP_Error {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->denied();
		}
		$file = $this->paths->resolve( $args['path'], 'read' );
		if ( is_wp_error( $file ) ) {
			return $file;
		}
		$text = $this->contents( $file, 4194304 );
		if ( is_wp_error( $text ) ) {
			return $text;
		}
		$redacted = Redaction::code( $text );
		$offset   = max( 0, (int) ( $args['offset'] ?? 0 ) );
		$length   = max( 1, min( 16384, (int) ( $args['length'] ?? 16384 ) ) );
		$next     = $offset + $length;
		return array(
			'path'           => $args['path'],
			'content'        => substr( $redacted, $offset, $length ),
			'redacted'       => $redacted !== $text,
			'redacted_lines' => array_slice( Redaction::code_lines( $text ), 0, 200 ),
			'sha256'         => hash( 'sha256', $text ),
			'modified'       => gmdate( DATE_ATOM, (int) filemtime( $file ) ),
			'next_offset'    => $next < strlen( $redacted ) ? $next : null,
			'truncated'      => $next < strlen( $redacted ),
		);
	}

	/**
	 * @param array<string, mixed> $args Scope and literal match.
	 * @return array<string, mixed>|WP_Error
	 */
	public function search( array $args ): array|WP_Error {
		$rows = $this->scan( $args );
		if ( is_wp_error( $rows ) ) {
			return $rows;
		}
		$matches = array();
		$cursor  = max( 0, (int) ( $args['cursor'] ?? 0 ) );
		foreach ( array_slice( $rows, $cursor, 100 ) as $row ) {
			$file = $this->paths->resolve( $row['path'], 'read' );
			if ( is_wp_error( $file ) ) {
				continue;
			}
			$text = $this->contents( $file );
			if ( is_wp_error( $text ) ) {
				continue;
			}
			foreach ( explode( "\n", Redaction::code( $text ) ) as $number => $line ) {
				if ( str_contains( $line, $args['query'] ) ) {
					$matches[] = array(
						'path' => $row['path'],
						'line' => $number + 1,
						'text' => substr( $line, 0, 300 ),
					);
					if ( count( $matches ) >= 200 ) {
						return array(
							'items'     => $matches,
							'truncated' => true,
						);
					}
				}
			}
		}
		return array(
			'items'       => $matches,
			'next_cursor' => count( $rows ) > $cursor + 100 ? $cursor + 100 : null,
		);
	}

	/**
	 * @param array<string, mixed> $args Pagination.
	 * @return array<string, mixed>|WP_Error
	 */
	public function list_backups( array $args ): array|WP_Error {
		return current_user_can( 'manage_options' ) ? $this->backups->listing( max( 0, (int) ( $args['cursor'] ?? 0 ) ) ) : $this->denied();
	}

	/** @return array<string, mixed> */
	public function theme_info(): array {
		$theme = wp_get_theme();
		return array(
			'name'       => $theme->get( 'Name' ),
			'version'    => $theme->get( 'Version' ),
			'stylesheet' => get_stylesheet(),
			'template'   => get_template(),
			'child'      => is_child_theme(),
			'templates'  => array_keys( $theme->get_page_templates() ),
			'theme_json' => is_file( get_stylesheet_directory() . '/theme.json' ),
		);
	}

	/**
	 * @param array<string, mixed> $args Log controls.
	 * @return array<string, mixed>|WP_Error
	 */
	public function logs( array $args ): array|WP_Error {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->denied();
		}
		$count = (int) ( $args['lines'] ?? 100 );
		$lines = array();
		if ( 'mcp' === $args['source'] ) {
			$audit = new \AppGPT\Core\Mcp\Safety\AuditLog();
			$pages = (int) ceil( $count / 25 );
			for ( $page = 1; $page <= $pages; ++$page ) {
				$rows = $audit->rows( $page );
				foreach ( $rows as $row ) {
					$lines[] = (string) wp_json_encode( array_intersect_key( $row, array_flip( array( 't', 'tool', 'result', 'reason', 'ms' ) ) ) );
				}
				if ( count( $rows ) < 25 ) {
					break;
				}
			}
		} else {
			$log = $this->log_path( $args['source'] );
			if ( '' === $log ) {
				return new WP_Error( 'log_unavailable', 'گزارش محلی در دسترس نیست.' );
			}
			$offset = max( 0, wp_filesize( $log ) - self::LIMIT );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read only the bounded tail of the configured local log.
			$text = file_get_contents( $log, false, null, $offset, self::LIMIT );
			if ( false === $text ) {
				return new WP_Error( 'log_unavailable', 'گزارش قابل خواندن نیست.' );
			}
			if ( $offset ) {
				$newline = strpos( $text, "\n" );
				$text    = false === $newline ? '' : substr( $text, $newline + 1 );
			}
			$lines = array_reverse( explode( "\n", rtrim( Redaction::text( $text, true ) ) ) );
		}
		$lines = array_map( static fn ( string $line ): string => substr( Redaction::text( $line, true ), 0, 500 ), $lines );
		$grep  = $args['grep'] ?? '';
		if ( '' !== $grep ) {
			$lines = array_filter( $lines, static fn ( string $line ): bool => str_contains( $line, $grep ) );
		}
		return array(
			'lines'     => array_reverse( array_slice( $lines, 0, min( $count, 120 ) ) ),
			'truncated' => count( $lines ) > min( $count, 120 ),
		);
	}

	private function log_path( string $source ): string {
		$debug = defined( 'WP_DEBUG_LOG' ) ? WP_DEBUG_LOG : false;
		if ( 'wp_debug' === $source && ( ! WP_DEBUG || ! $debug ) ) {
			return '';
		}
		$file = 'php' === $source ? (string) ini_get( 'error_log' ) : ( is_string( $debug ) ? $debug : WP_CONTENT_DIR . '/debug.log' );
		$root = realpath( ABSPATH );
		$log  = '' !== $file && ! is_link( $file ) ? realpath( $file ) : false;
		if ( ! $root || ! $log || ! is_file( $log ) || ! is_readable( $log ) ||
			! str_starts_with( wp_normalize_path( $log ), trailingslashit( wp_normalize_path( $root ) ) ) ||
			! in_array( basename( $log ), array( 'debug.log', 'error.log', 'error_log', 'php-error.log' ), true ) ) {
			return '';
		}
		return $log;
	}

	/**
	 * @param array<string, mixed> $args File input or backup.
	 * @param array<string, mixed> $identity Active credential.
	 * @return array<string, mixed>|WP_Error
	 */
	private function write( array $args, array $identity, bool $restore ): array|WP_Error {
		if ( ! PathPolicy::enabled() || ! current_user_can( 'manage_options' ) ) {
			return $this->denied();
		}
		$backup = $restore ? $this->backups->load( $args['backup_id'] ) : array();
		if ( is_wp_error( $backup ) ) {
			return $backup;
		}
		$relative = $restore ? $backup['path'] : $args['path'];
		$file     = $this->target( $relative, $restore );
		$cap      = str_starts_with( $relative, 'wp-content/mu-plugins/' ) ? 'edit_plugins' : 'edit_themes';
		if ( is_wp_error( $file ) ) {
			return $this->denied();
		}
		if ( ! current_user_can( $cap ) ) {
			return ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) || ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ) ? $this->edit_disabled() : $this->denied();
		}
		return Store::lock(
			'file_' . $file,
			function () use ( $args, $identity, $restore, $relative, $backup ) {
				$file = $this->target( $relative, $restore );
				if ( is_wp_error( $file ) ) {
					return $file;
				}
				$created = ! file_exists( $file );
				$before  = $created ? '' : $this->contents( $file );
				if ( is_wp_error( $before ) ) {
					return $before;
				}
				$hash = hash( 'sha256', $before );
				if ( ! $restore && ! $created && ! isset( $args['expected_sha256'] ) ) {
					return new WP_Error( 'hash_required', 'sha256 فایل را از file_read بگیرید و در expected_sha256 بفرستید.' );
				}
				if ( isset( $args['expected_sha256'] ) && ! hash_equals( $hash, $args['expected_sha256'] ) ) {
					return new WP_Error( 'file_conflict', 'فایل از زمان آخرین خواندن تغییر کرده است.' );
				}
				$after = $restore ? $backup['contents'] : $this->replacement( $args, $before );
				if ( is_wp_error( $after ) ) {
					return $after;
				}
				if ( strlen( $after ) > self::LIMIT || str_contains( $after, "\0" ) || ! preg_match( '//u', $after ) ) {
					return new WP_Error( 'file_limit', 'فایل متنی باید حداکثر ۵۱۲ کیلوبایت باشد.' );
				}
				$preview = array(
					'summary_fa' => $created ? 'فایل جدید پس از بررسی ساخته می‌شود.' : 'فایل پس از بررسی و ساخت پشتیبان جایگزین می‌شود.',
					'path'       => $relative,
					'diff'       => array(
						'before' => $hash,
						'after'  => hash( 'sha256', $after ),
					),
				);
				$check   = $this->confirmations->check( $identity, $restore ? 'file_rollback' : 'file_write', $args, $preview, $hash );
				if ( true !== $check ) {
					return $check;
				}
				return $this->replace( $relative, $file, $created ? null : $before, $after, $args['reason'] );
			}
		);
	}

	/** Existing files resolve for writing; a missing allowed file resolves for creation. */
	private function target( string $relative, bool $restore ): string|WP_Error {
		$file = $this->paths->resolve( $relative, 'write' );
		return is_wp_error( $file ) && ! $restore ? $this->paths->resolve( $relative, 'create' ) : $file;
	}

	private function edit_disabled(): WP_Error {
		return new WP_Error( 'file_edit_disabled', 'ویرایش فایل در وردپرس غیرفعال است.', 'DISALLOW_FILE_EDIT یا DISALLOW_FILE_MODS را در wp-config.php بردارید یا فایل را دستی تغییر دهید.' );
	}

	/** @param array<string, mixed> $args Proposed contents. */
	private function replacement( array $args, string $before ): string|WP_Error {
		$masked = static fn ( mixed $text ): bool => is_string( $text ) && ( str_contains( $text, '***' ) || str_contains( $text, '[redacted' ) );
		if ( isset( $args['content'] ) && ! isset( $args['old_string'] ) && ! isset( $args['new_string'] ) ) {
			if ( Redaction::code( $before ) !== $before ) {
				return new WP_Error( 'redacted_file', 'متن این فایل هنگام خواندن ماسک می‌شود و جایگزینی کامل آن رازها را خراب می‌کند. از old_string/new_string استفاده کن.', 'از old_string/new_string استفاده کن.' );
			}
			if ( str_contains( $args['content'], '[redacted' ) ) {
				return new WP_Error( 'redacted_text', 'متن شامل نشانهٔ ماسک است و نباید روی فایل نوشته شود.', 'مقدار واقعی را بنویس، نه متن ماسک‌شده.' );
			}
			return $args['content'];
		}
		if ( $masked( $args['old_string'] ?? null ) || $masked( $args['new_string'] ?? null ) ) {
			return new WP_Error( 'redacted_text', 'old_string یا new_string شامل متن ماسک‌شده (*** یا [redacted) است و نوشته نمی‌شود.', 'بخش ماسک‌نشدهٔ خط دیگری را برای ویرایش انتخاب کن.' );
		}
		if ( empty( $args['old_string'] ) || ! isset( $args['new_string'] ) || 1 !== substr_count( $before, $args['old_string'] ) ) {
			return new WP_Error( 'match_count', 'متن قبلی باید دقیقاً یک‌بار در فایل وجود داشته باشد.' );
		}
		return str_replace( $args['old_string'], $args['new_string'], $before );
	}

	/**
	 * @param string|null $before Current contents, or null when the file is being created.
	 * @return array<string, mixed>|WP_Error
	 */
	private function replace( string $relative, string $file, ?string $before, string $after, string $reason ): array|WP_Error {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$created   = null === $before;
		$directory = trailingslashit( dirname( $file ) );
		if ( $created && ! wp_mkdir_p( $directory ) ) {
			return new WP_Error( 'write_failed', 'پوشهٔ فایل ساخته نشد.' );
		}
		$staged   = wp_tempnam( basename( $file ), $directory );
		$recovery = $created ? '' : wp_tempnam( basename( $file ), $directory );
		if ( ! $staged || ( ! $created && ! $recovery ) ) {
			foreach ( array_filter( array( $staged, $recovery ) ) as $temporary ) {
				wp_delete_file( $temporary );
			}
			return new WP_Error( 'write_failed', 'فایل موقت ساخته نشد.' );
		}
		try {
			// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.WP.AlternativeFunctions.file_system_operations_chmod, WordPress.WP.AlternativeFunctions.rename_rename -- Stage and atomically replace within the resolved local directory.
			if ( wp_normalize_path( dirname( $staged ) ) !== wp_normalize_path( dirname( $file ) ) ||
				strlen( $after ) !== file_put_contents( $staged, $after, LOCK_EX ) ||
				( null !== $before && ( dirname( $staged ) !== dirname( $recovery ) || strlen( $before ) !== file_put_contents( $recovery, $before, LOCK_EX ) ) ) ) {
				return new WP_Error( 'write_failed', 'آماده‌سازی فایل موقت انجام نشد.' );
			}
			$error    = ( new FileLint() )->check( $staged, strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ), $after );
			$fallback = $error && 'lint_unavailable' === $error->get_error_code() && get_option( 'appgpt_mcp_allow_without_lint', false );
			if ( $error && ! $fallback ) {
				return $error;
			}
			if ( $fallback ) {
				try {
					if ( array() === token_get_all( $after, TOKEN_PARSE ) && '' !== $after ) {
						return new WP_Error( 'lint_failed', 'فایل در بررسی نحوی PHP رد شد.' );
					}
				} catch ( \ParseError ) {
					return new WP_Error( 'lint_failed', 'فایل در بررسی نحوی PHP رد شد.' );
				}
			}
			// Only a file that passed the syntax check earns a recovery copy, so failed attempts leave no backups behind.
			$backup = null === $before ? null : $this->backups->create( $relative, $before, $reason );
			if ( is_wp_error( $backup ) ) {
				return $backup;
			}
			$permissions = $created ? 0644 : fileperms( $file );
			$mode        = (int) $permissions & 0777;
			$unchanged   = null === $before ? ! file_exists( $file ) : hash_equals( hash( 'sha256', $before ), (string) hash_file( 'sha256', $file ) );
			if ( false === $permissions || ! chmod( $staged, $mode ) || ( ! $created && ! chmod( $recovery, $mode ) ) ||
				$file !== $this->paths->resolve( $relative, $created ? 'create' : 'write' ) || ! $unchanged || ! rename( $staged, $file ) ) {
				return new WP_Error( 'file_conflict', 'جایگزینی امن فایل ممکن نشد.' );
			}
			$this->invalidate( $file );
			try {
				$healthy = $this->healthy();
			} catch ( \Throwable ) {
				$healthy = false;
			}
			if ( ! $healthy ) {
				// A new file is moved into the backup folder rather than deleted; an edited file gets its previous contents back.
				$restored = $created ? $this->backups->quarantine( $relative, $file, $after, $reason ) : ( rename( $recovery, $file ) ? $backup : false );
				if ( false === $restored || is_wp_error( $restored ) ) {
					return new WP_Error( 'rollback_failed', 'بازگردانی خودکار انجام نشد.', (string) $backup );
				}
				$this->invalidate( $file );
				return array(
					'applied'     => false,
					'rolled_back' => true,
					'backup_id'   => $restored,
				);
			}
			return array(
				'applied'       => true,
				'path'          => $relative,
				'created'       => $created,
				'backup_id'     => $backup,
				'sha256'        => hash( 'sha256', $after ),
				'lint_fallback' => (bool) $fallback,
			);
		} finally {
			foreach ( array( $staged, $recovery ) as $temporary ) {
				if ( '' !== $temporary && is_file( $temporary ) ) {
					wp_delete_file( $temporary );
				}
			}
			// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.WP.AlternativeFunctions.file_system_operations_chmod, WordPress.WP.AlternativeFunctions.rename_rename
		}
	}

	private function invalidate( string $path ): void {
		clearstatcache( true, $path );
		if ( function_exists( 'opcache_invalidate' ) ) {
			opcache_invalidate( $path, true );
		}
	}

	private function healthy(): bool {
		foreach ( array( home_url( '/' ), Module::url() ) as $url ) {
			$result = wp_safe_remote_get(
				add_query_arg( 'appgpt_mcp_health', substr( Store::token(), 0, 16 ), $url ),
				array(
					'timeout'             => 10,
					'redirection'         => 0,
					'limit_response_size' => 32768,
					'headers'             => array( 'Cache-Control' => 'no-cache' ),
				)
			);
			$code   = wp_remote_retrieve_response_code( $result );
			if ( ! $code || $code >= 500 || str_contains( strtolower( wp_remote_retrieve_body( $result ) ), 'critical error' ) ) {
				return false;
			}
			if ( Module::url() === $url && 405 !== $code ) {
				return false;
			}
		}
		return true;
	}
}
