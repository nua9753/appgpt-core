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

	/** Prepares today's private folder; false when it cannot be made safely. */
	private function prepare( string $day_directory ): bool {
		$directory = $this->directory();
		if ( is_link( dirname( untrailingslashit( $directory ) ) ) || is_link( untrailingslashit( $directory ) ) ||
			is_link( $day_directory ) || ! wp_mkdir_p( $day_directory ) ) {
			return false;
		}
		// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Denial files on the local filesystem.
		return ! is_link( $directory . '.htaccess' ) && ! is_link( $directory . 'index.php' ) &&
			( file_exists( $directory . '.htaccess' ) || false !== file_put_contents( $directory . '.htaccess', "Require all denied\n", LOCK_EX ) ) &&
			( file_exists( $directory . 'index.php' ) || false !== file_put_contents( $directory . 'index.php', "<?php\n", LOCK_EX ) );
		// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	/** Moves a new file whose health check failed into the backup folder, as an inert copy, instead of deleting it. */
	public function quarantine( string $relative, string $file, string $contents, string $reason ): string|WP_Error {
		$id            = Store::token();
		$day           = gmdate( 'Y-m-d' );
		$day_directory = $this->directory() . $day;
		$target        = $day_directory . '/' . $id . '.rolledback';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Move within the local filesystem; nothing is deleted.
		if ( ! $this->prepare( $day_directory ) || is_link( $file ) || ! rename( $file, $target ) ) {
			return new WP_Error( 'backup_failed', 'فایل ردشده به پوشهٔ پشتیبان منتقل نشد.' );
		}
		$this->record( $id, $day, $relative, $reason, $contents, 'rolledback' );
		return $id;
	}

	private function record( string $id, string $day, string $relative, string $reason, string $contents, string $kind ): void {
		Store::change(
			self::OPTION,
			static function ( array &$rows ) use ( $id, $day, $relative, $reason, $contents, $kind ): void {
				$rows[ $id ] = array(
					'path'    => $relative,
					'date'    => $day,
					'created' => time(),
					'reason'  => sanitize_text_field( $reason ),
					'sha256'  => hash( 'sha256', $contents ),
					'kind'    => $kind,
				);
			}
		);
		$this->cleanup();
	}

	public function create( string $relative, string $contents, string $reason ): string|WP_Error {
		$id            = Store::token();
		$day           = gmdate( 'Y-m-d' );
		$day_directory = $this->directory() . $day;
		$blob          = SecretBox::seal( $contents, 'backup:' . $id );
		if ( false === $blob || ! $this->prepare( $day_directory ) ) {
			return new WP_Error( 'backup_failed', 'محل امن نسخهٔ پشتیبان در دسترس نیست.' );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Private encrypted data on the local filesystem.
		if ( strlen( $blob ) !== file_put_contents( $day_directory . '/' . $id . '.backup', $blob, LOCK_EX ) ) {
			return new WP_Error( 'backup_failed', 'نسخهٔ پشتیبان ذخیره نشد.' );
		}
		$this->record( $id, $day, $relative, $reason, $contents, 'backup' );
		return $id;
	}

	/** @return array<string, mixed>|WP_Error */
	public function load( string $id ): array|WP_Error {
		$row  = Store::read( self::OPTION )[ $id ] ?? null;
		$path = $row && 'rolledback' !== ( $row['kind'] ?? '' ) ? $this->path( $id, $row['date'] ) : '';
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

	private function path( string $id, string $day, string $extension = 'backup' ): string {
		if ( ! preg_match( '/^[a-f0-9]{64}$/D', $id ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $day ) ) {
			return '';
		}
		$directory = $this->directory();
		return is_link( untrailingslashit( $directory ) ) || is_link( $directory . $day ) ? '' : $directory . $day . '/' . $id . '.' . $extension;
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
				'kind'      => $row['kind'] ?? 'backup',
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
					$path = $this->path( (string) $id, $row['date'], (string) ( $row['kind'] ?? 'backup' ) ); // The kind doubles as the file extension.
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
