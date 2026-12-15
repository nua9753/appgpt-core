<?php
/** Encrypted recovery copies for MCP file edits.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Safety;

use WP_Error;

final class Backups {
	private const OPTION = 'file_backups';

	private function directory(): string {
		return trailingslashit( WP_CONTENT_DIR ) . 'uploads/appgpt-mcp-backups/';
	}

	public function create( string $relative, string $contents, string $reason ): string|WP_Error {
		$id            = Store::token();
		$day           = gmdate( 'Y-m-d' );
		$directory     = $this->directory();
		$day_directory = $directory . $day;
		$blob          = SecretBox::seal( $contents, 'backup:' . $id );
		if ( false === $blob || is_link( dirname( untrailingslashit( $directory ) ) ) || is_link( untrailingslashit( $directory ) ) ||
			is_link( $day_directory ) || ! wp_mkdir_p( $day_directory ) ) {
			return new WP_Error( 'backup_failed', 'محل امن نسخهٔ پشتیبان در دسترس نیست.' );
		}
		// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Private encrypted data and denial files on the local filesystem.
		if ( is_link( $directory . '.htaccess' ) || is_link( $directory . 'index.php' ) ||
			( ! file_exists( $directory . '.htaccess' ) && false === file_put_contents( $directory . '.htaccess', "Require all denied\n", LOCK_EX ) ) ||
			( ! file_exists( $directory . 'index.php' ) && false === file_put_contents( $directory . 'index.php', "<?php\n", LOCK_EX ) ) ||
			strlen( $blob ) !== file_put_contents( $day_directory . '/' . $id . '.backup', $blob, LOCK_EX ) ) {
			return new WP_Error( 'backup_failed', 'نسخهٔ پشتیبان ذخیره نشد.' );
		}
		// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		Store::change(
			self::OPTION,
			static function ( array &$rows ) use ( $id, $day, $relative, $reason, $contents ): void {
				$rows[ $id ] = array(
					'path'    => $relative,
					'date'    => $day,
					'created' => time(),
					'reason'  => sanitize_text_field( $reason ),
					'sha256'  => hash( 'sha256', $contents ),
				);
			}
		);
		$this->cleanup();
		return $id;
	}

	/** @return array<string, mixed>|WP_Error */
	public function load( string $id ): array|WP_Error {
		$row  = Store::read( self::OPTION )[ $id ] ?? null;
		$path = $row ? $this->path( $id, $row['date'] ) : '';
		if ( '' === $path || ! is_file( $path ) || is_link( $path ) || wp_filesize( $path ) > 800000 ) {
			return new WP_Error( 'backup_unavailable', 'نسخهٔ پشتیبان در دسترس نیست.' );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read a bounded encrypted backup owned by the module.
		$encrypted = file_get_contents( $path );
		$contents  = is_string( $encrypted ) ? SecretBox::open( $encrypted, 'backup:' . $id ) : false;
		if ( false === $contents || ! hash_equals( $row['sha256'], hash( 'sha256', $contents ) ) ) {
			return new WP_Error( 'backup_unavailable', 'اعتبار نسخهٔ پشتیبان تأیید نشد.' );
		}
		return $row + array( 'contents' => $contents );
	}

	private function path( string $id, string $day ): string {
		if ( ! preg_match( '/^[a-f0-9]{64}$/D', $id ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $day ) ) {
			return '';
		}
		$directory = $this->directory();
		return is_link( untrailingslashit( $directory ) ) || is_link( $directory . $day ) ? '' : $directory . $day . '/' . $id . '.backup';
	}

	/** @return array<string, mixed> */
	public function listing( int $cursor ): array {
		$rows  = Store::read( self::OPTION );
		$items = array();
		foreach ( array_slice( array_reverse( $rows, true ), $cursor, 25, true ) as $id => $row ) {
			$items[] = array(
				'backup_id' => $id,
				'path'      => $row['path'],
				'date'      => gmdate( DATE_ATOM, $row['created'] ),
				'sha256'    => $row['sha256'],
			);
		}
		return array(
			'items'       => $items,
			'next_cursor' => 25 === count( $items ) ? $cursor + 25 : null,
		);
	}

	public function cleanup(): void {
		Store::change(
			self::OPTION,
			function ( array &$rows ): void {
				$age    = time() - 30 * DAY_IN_SECONDS;
				$excess = max( 0, count( $rows ) - 200 );
				foreach ( $rows as $id => $row ) {
					if ( $row['created'] >= $age && 0 === $excess ) {
						break;
					}
					$path = $this->path( (string) $id, $row['date'] );
					if ( '' !== $path && ! is_link( $path ) && is_file( $path ) ) {
						wp_delete_file( $path );
					}
					unset( $rows[ $id ] );
					$excess = max( 0, $excess - 1 );
				}
			}
		);
	}
}
