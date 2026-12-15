<?php
/** Admin controls for the optional Claude integration.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp\Admin;

use AppGPT\Core\Mcp\Auth\ApiKeys;
use AppGPT\Core\Mcp\Auth\Guard;
use AppGPT\Core\Mcp\Auth\Scopes;
use AppGPT\Core\Mcp\Http\WellKnown;
use AppGPT\Core\Mcp\Module;
use AppGPT\Core\Mcp\Safety\AuditLog;
use AppGPT\Core\Mcp\Safety\PathPolicy;
use AppGPT\Core\Mcp\Safety\Store;
use AppGPT\Core\Mcp\Tools\SiteTools;
use AppGPT\Core\Mcp\Tools\Cloudflare;

final class Tab {
	public static function selected(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection.
		return isset( $_GET['appgpt_tab'] ) && 'mcp' === $_GET['appgpt_tab'];
	}

	public static function navigation(): void {
		$url = admin_url( 'admin.php?page=appgpt-core' );
		?>
		<nav class="nav-tab-wrapper" dir="rtl" aria-label="بخش‌های اپ جی‌پی‌تی">
			<a class="nav-tab <?php echo self::selected() ? '' : 'nav-tab-active'; ?>" href="<?php echo esc_url( $url ); ?>">برگه‌ها و تنظیمات</a>
			<a class="nav-tab <?php echo self::selected() ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'appgpt_tab', 'mcp', $url ) ); ?>">اتصال Claude (MCP)</a>
		</nav>
		<?php
	}

	private function input( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Mutations verify the nonce in process().
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	private function area( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Mutations verify the nonce in process().
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/** @return list<string> */
	private function lines( string $key ): array {
		$lines = preg_split( '/\R/u', $this->area( $key ), -1, PREG_SPLIT_NO_EMPTY );
		return is_array( $lines ) ? array_values( array_unique( array_map( 'trim', $lines ) ) ) : array();
	}

	/** True when WordPress itself forbids editing theme and plugin files. */
	private static function file_edit_blocked(): bool {
		return ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) || ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS );
	}

	/** @return array<string, string> */
	private function health(): array {
		$probe = 'appgpt_probe_' . Store::token();
		$reply = wp_safe_remote_post(
			Module::url(),
			array(
				'timeout'     => 3,
				'redirection' => 0,
				'headers'     => array(
					'Authorization'      => 'Bearer ' . $probe,
					'X-AppGPT-MCP-Probe' => hash( 'sha256', $probe ),
					'Content-Type'       => 'application/json',
				),
				'body'        => '{}',
			)
		);
		$meta  = wp_safe_remote_get(
			home_url( '/.well-known/oauth-authorization-server' ),
			array(
				'timeout'             => 3,
				'redirection'         => 0,
				'limit_response_size' => 16384,
			)
		);
		$doc   = json_decode( wp_remote_retrieve_body( $meta ), true );
		$home  = wp_safe_remote_get(
			home_url( '/' ),
			array(
				'timeout'             => 3,
				'redirection'         => 0,
				'limit_response_size' => 4096,
			)
		);
		$code  = (int) wp_remote_retrieve_response_code( $home );
		return array(
			'REST'          => 401 === wp_remote_retrieve_response_code( $reply ) ? 'در دسترس' : 'در دسترس نیست',
			'Authorization' => 'received' === wp_remote_retrieve_header( $reply, 'x-appgpt-mcp-probe' ) ? 'دریافت شد' : 'دریافت نشد',
			'Well-known'    => 200 === wp_remote_retrieve_response_code( $meta ) && isset( $doc['issuer'] ) ? 'در دسترس' : 'در دسترس نیست',
			'PHP'           => PHP_VERSION,
			'PHP lint'      => function_exists( 'proc_open' ) ? 'در دسترس' : 'در دسترس نیست',
			'Loopback'      => $code > 0 && $code < 500 ? 'در دسترس' : 'در دسترس نیست',
			'File edit'     => self::file_edit_blocked() ? 'غیرفعال' : 'مجاز',
			'Backup disk'   => size_format( (int) disk_free_space( WP_CONTENT_DIR ) ),
		);
	}

	/** @return array<string, mixed> */
	private function process(): array {
		$action = $this->input( 'mcp_action' );
		if ( '' === $action || ! current_user_can( 'manage_options' ) ) {
			return array();
		}
		check_admin_referer( 'appgpt_mcp_admin' );
		switch ( $action ) {
			case 'save':
				$before = Module::enabled();
				if ( ! Cloudflare::configure( $this->input( 'cloudflare_zone' ), $this->input( 'cloudflare_token' ), '1' === $this->input( 'cloudflare_clear' ) ) ) {
					return array( 'notice' => 'شناسه یا توکن Cloudflare ذخیره نشد.' );
				}
				update_option( 'appgpt_mcp_auto_purge', '1' === $this->input( 'auto_purge' ), false );
				update_option( 'appgpt_mcp_trailing_slash', '1' === $this->input( 'trailing_slash' ), false );
				update_option( 'appgpt_mcp_code_admin', '1' === $this->input( 'code_admin' ), false );
				update_option( 'appgpt_mcp_allow_without_lint', '1' === $this->input( 'allow_without_lint' ), false );
				$roots = array_values( array_filter( $this->lines( 'write_roots' ), static fn ( string $root ): bool => (bool) preg_match( '~^[a-z0-9._/-]+$~D', $root ) ) );
				update_option( 'appgpt_mcp_write_roots', $roots, false );
				update_option( 'appgpt_mcp_enabled', '1' === $this->input( 'enabled' ), false );
				update_option( 'appgpt_mcp_read_only', '1' === $this->input( 'read_only' ), false );
				update_option( 'appgpt_mcp_guidelines', $this->area( 'guidelines' ), false );
				update_option( 'appgpt_mcp_upload_mb', max( 1, min( 10, (int) $this->input( 'upload_mb' ) ) ), false );
				update_option( 'appgpt_mcp_remote_upload', '1' === $this->input( 'remote_upload' ), false );
				$hosts = array_filter( array_map( 'strtolower', $this->lines( 'media_hosts' ) ), static fn( string $host ): bool => (bool) preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/D', $host ) );
				$uris  = array_filter( $this->lines( 'redirect_uris' ), static fn( string $uri ): bool => str_starts_with( $uri, 'https://' ) && (bool) wp_http_validate_url( $uri ) && null === wp_parse_url( $uri, PHP_URL_FRAGMENT ) );
				update_option( 'appgpt_mcp_media_hosts', array_values( $hosts ), false );
				update_option( 'appgpt_mcp_redirect_uris', array_values( $uris ), false );
				if ( Module::enabled() !== $before ) {
					if ( Module::enabled() ) {
						( new WellKnown() )->rewrite();
					} else {
						global $wp_rewrite;
						foreach ( array_keys( $wp_rewrite->extra_rules_top ) as $rule ) {
							if ( str_starts_with( $rule, '^\.well-known/oauth-' ) && str_contains( $wp_rewrite->extra_rules_top[ $rule ], 'appgpt/v1/oauth/' ) ) {
								unset( $wp_rewrite->extra_rules_top[ $rule ] );
							}
						}
						wp_clear_scheduled_hook( Module::CRON );
					}
					flush_rewrite_rules( false );
				}
				return array( 'notice' => 'تنظیمات ذخیره شد.' );

			case 'health':
				return array( 'health' => $this->health() );

			case 'create':
				try {
					$key = ( new ApiKeys() )->create( $this->input( 'label' ), (int) $this->input( 'owner' ), Scopes::parse( $this->input( 'scopes' ) ), (int) $this->input( 'days' ) );
					return array( 'key' => $key );
				} catch ( \InvalidArgumentException | \OverflowException $error ) {
					return array( 'notice' => 'کاربر، مجوزها، انقضا یا ظرفیت کلیدها را بررسی کنید.' );
				}

			case 'kill':
				Guard::revoke_all();
				return array( 'notice' => 'همهٔ اتصال‌ها و کلیدها باطل شدند.' );

			case 'revoke':
				$bucket = 'grants' === $this->input( 'bucket' ) ? 'grants' : 'keys';
				$id     = $this->input( 'credential_id' );
				Store::change(
					$bucket,
					static function ( array &$rows ) use ( $id ): void {
						unset( $rows[ $id ] );
					}
				);
				return array( 'notice' => 'اتصال باطل شد.' );
		}
		return array();
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$result = $this->process();
		$config = array(
			'enabled'       => 'فعال‌سازی اتصال',
			'read_only'     => 'فقط خواندنی',
			'remote_upload' => 'اجازهٔ دریافت رسانه از میزبان‌های مجاز',
		);
		?>
		<div class="wrap" lang="fa" dir="rtl">
			<h1>اتصال Claude (MCP)</h1>
			<?php if ( isset( $result['notice'] ) ) : ?>
				<div class="notice notice-info"><p><?php echo esc_html( $result['notice'] ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $result['key'] ) ) : ?>
				<div class="notice notice-warning"><p>کلید فقط همین بار نمایش داده می‌شود. <code dir="ltr"><?php echo esc_html( $result['key'] ); ?></code></p></div>
			<?php endif; ?>
			<section class="card">
				<h2>نشانی اتصال</h2>
				<p><input id="appgpt-mcp-url" class="large-text" readonly dir="ltr" value="<?php echo esc_attr( Module::url() ); ?>"></p>
				<p><button type="button" class="button" id="appgpt-mcp-copy">کپی نشانی</button> <span id="appgpt-mcp-copied" role="status"></span></p>
				<script>
					document.getElementById('appgpt-mcp-copy').addEventListener('click', async () => {
						const url = document.getElementById('appgpt-mcp-url');
						url.select();
						try {
							await navigator.clipboard.writeText(url.value);
							document.getElementById('appgpt-mcp-copied').textContent = 'نشانی کپی شد.';
						} catch {
							document.getElementById('appgpt-mcp-copied').textContent = 'نشانی انتخاب شد. برای کپی Ctrl+C بزنید.';
						}
					});
				</script>
				<form method="post">
					<?php wp_nonce_field( 'appgpt_mcp_admin' ); ?>
					<button class="button" name="mcp_action" value="health">تست سلامت</button>
				</form>
				<?php if ( isset( $result['health'] ) ) : ?>
					<ul>
					<?php foreach ( $result['health'] as $name => $value ) : ?>
						<li><bdi><?php echo esc_html( $name ); ?></bdi> — <?php echo esc_html( $value ); ?></li>
					<?php endforeach; ?>
					</ul>
					<?php if ( 'غیرفعال' === $result['health']['File edit'] ) : ?>
						<p>ویرایش فایل با DISALLOW_FILE_EDIT یا DISALLOW_FILE_MODS بسته شده است؛ ابزار file_write خطای file_edit_disabled می‌دهد. برای ویرایش، آن ثابت را از wp-config.php بردارید.</p>
					<?php endif; ?>
					<?php if ( 'در دسترس نیست' === $result['health']['Loopback'] ) : ?>
						<p>سرور به نشانی خودش درخواست نمی‌فرستد؛ تا این مسیر باز نشود، هر ویرایش فایل خودکار برگردانده می‌شود.</p>
					<?php endif; ?>
					<?php if ( 'دریافت نشد' === $result['health']['Authorization'] ) : ?>
						<p>در Apache انتقال هدر را بررسی کنید.</p>
						<code dir="ltr">SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1</code>
					<?php endif; ?>
				<?php endif; ?>
				<p>اگر دسترسی Claude محدود است، بازهٔ خروجی روز Anthropic را برای مسیرهای اتصال و OAuth در فایروال بررسی کنید.</p>
			</section>
			<section class="card">
				<h2>تنظیمات اتصال</h2>
				<form method="post">
					<?php wp_nonce_field( 'appgpt_mcp_admin' ); ?>
					<?php foreach ( $config as $key => $label ) : ?>
						<p><label><input type="checkbox" name="<?php echo esc_attr( $key ); ?>" value="1" <?php checked( (bool) get_option( 'appgpt_mcp_' . $key ) ); ?>> <?php echo esc_html( $label ); ?></label></p>
					<?php endforeach; ?>
					<p><label><input type="checkbox" name="auto_purge" value="1" <?php checked( (bool) get_option( 'appgpt_mcp_auto_purge', true ) ); ?>> پاک‌سازی کش هنگام انتشار</label></p>
					<p><label><input type="checkbox" name="trailing_slash" value="1" <?php checked( (bool) get_option( 'appgpt_mcp_trailing_slash' ) ); ?>> یکسان‌سازی اسلش انتهایی بر اساس پیوند وردپرس</label></p>
					<p><label>شناسهٔ Cloudflare Zone <input name="cloudflare_zone" dir="ltr" value="<?php echo esc_attr( (string) ( ( (array) get_option( 'appgpt_mcp_cloudflare', array() ) )['zone'] ?? '' ) ); ?>"></label></p>
					<p><label>توکن Cache Purge <input name="cloudflare_token" type="password" dir="ltr" autocomplete="new-password"></label></p>
					<p><label><input type="checkbox" name="cloudflare_clear" value="1"> حذف تنظیم Cloudflare</label></p>
					<p><label><input type="checkbox" name="code_admin" value="1" <?php checked( PathPolicy::enabled() ); ?>> اجازهٔ ویرایش فایل برای اتصال دارای مجوز code_admin</label></p>
					<p><label><input type="checkbox" name="allow_without_lint" value="1" <?php checked( (bool) get_option( 'appgpt_mcp_allow_without_lint' ) ); ?>> اجازهٔ بررسی درون PHP هنگام در دسترس نبودن PHP CLI</label></p>
					<p><label>مسیرهای مجاز نوشتن، هر مسیر در یک خط<textarea class="large-text" name="write_roots" dir="ltr" rows="3"><?php echo esc_textarea( implode( "\n", (array) get_option( 'appgpt_mcp_write_roots', PathPolicy::WRITE_ROOTS ) ) ); ?></textarea></label></p>
					<p><label>سقف بارگذاری (مگابایت) <input type="number" min="1" max="10" name="upload_mb" value="<?php echo esc_attr( (string) get_option( 'appgpt_mcp_upload_mb', 10 ) ); ?>"></label></p>
					<p><label>میزبان‌های بارگذاری، هر میزبان در یک خط<textarea class="large-text" rows="3" dir="ltr" name="media_hosts"><?php echo esc_textarea( implode( "\n", (array) get_option( 'appgpt_mcp_media_hosts', array() ) ) ); ?></textarea></label></p>
					<p><label>نشانی‌های بازگشت HTTPS اضافی<textarea class="large-text" rows="3" dir="ltr" name="redirect_uris"><?php echo esc_textarea( implode( "\n", (array) get_option( 'appgpt_mcp_redirect_uris', array() ) ) ); ?></textarea></label></p>
					<p><label>قوانین سایت<textarea class="large-text" rows="5" name="guidelines"><?php echo esc_textarea( SiteTools::guidelines() ); ?></textarea></label></p>
					<button class="button button-primary" name="mcp_action" value="save">ذخیرهٔ تنظیمات</button>
				</form>
			</section>
			<section class="card">
				<h2>کلید API</h2>
				<form method="post">
					<?php wp_nonce_field( 'appgpt_mcp_admin' ); ?>
					<p><label>نام <input name="label" required maxlength="100"></label></p>
					<p><label>شناسهٔ کاربر وردپرس <input name="owner" type="number" min="1" required value="<?php echo esc_attr( (string) get_current_user_id() ); ?>"></label></p>
					<p><label>انقضا (روز) <input name="days" type="number" min="1" max="365" value="90" required></label></p>
					<p><label>مجوزها با فاصله <input name="scopes" dir="ltr" value="read" required></label></p>
					<p><code dir="ltr"><?php echo esc_html( implode( ' ', Scopes::ALL ) ); ?></code></p>
					<button class="button button-primary" name="mcp_action" value="create">ساخت کلید</button>
				</form>
			</section>
			<section class="card">
				<h2>اتصال‌های OAuth و کلیدها</h2>
				<?php foreach ( array( 'grants', 'keys' ) as $bucket ) : ?>
					<?php foreach ( Store::read( $bucket ) as $id => $row ) : ?>
						<form method="post">
							<?php wp_nonce_field( 'appgpt_mcp_admin' ); ?>
							<p><bdi><?php echo esc_html( $row['label'] . ' · ' . $row['type'] . ' · #' . $row['user'] . ' · ' . implode( ' ', $row['scopes'] ) . ' · ' . ( $row['ip'] ?? '—' ) . ' · ' . ( isset( $row['last'] ) ? gmdate( DATE_ATOM, $row['last'] ) : '—' ) ); ?></bdi>
								<input type="hidden" name="bucket" value="<?php echo esc_attr( $bucket ); ?>">
								<input type="hidden" name="credential_id" value="<?php echo esc_attr( $id ); ?>">
								<button class="button" name="mcp_action" value="revoke">ابطال</button>
							</p>
						</form>
					<?php endforeach; ?>
				<?php endforeach; ?>
				<form method="post">
					<?php wp_nonce_field( 'appgpt_mcp_admin' ); ?>
					<button class="button" name="mcp_action" value="kill">قطع فوری همهٔ اتصال‌ها</button>
				</form>
			</section>
			<?php $this->audit(); ?>
		</div>
		<?php
	}

	private function audit(): void {
		if ( ! Module::enabled() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only audit filters.
		$search = isset( $_GET['mcp_search'] ) && is_string( $_GET['mcp_search'] ) ? sanitize_text_field( wp_unslash( $_GET['mcp_search'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only audit pagination.
		$page = isset( $_GET['mcp_page'] ) ? max( 1, absint( $_GET['mcp_page'] ) ) : 1;
		$rows = ( new AuditLog() )->rows( $page, 0, $search );
		?>
		<section class="card" style="max-width:70rem">
			<h2>گزارش عملیات</h2>
			<form method="get">
				<input type="hidden" name="page" value="appgpt-core">
				<input type="hidden" name="appgpt_tab" value="mcp">
				<label>ابزار یا نتیجه <input name="mcp_search" value="<?php echo esc_attr( $search ); ?>"></label>
				<button class="button">فیلتر</button>
			</form>
			<p><a href="
			<?php
			echo esc_url(
				wp_nonce_url(
					add_query_arg(
						array(
							'action'     => 'appgpt_mcp_audit_csv',
							'mcp_search' => $search,
						),
						admin_url( 'admin-post.php' )
					),
					'appgpt_mcp_csv'
				)
			);
			?>
						">دریافت CSV</a></p>
			<table class="widefat striped">
				<thead><tr><th>زمان</th><th>ابزار</th><th>کاربر</th><th>نتیجه</th><th>دلیل</th></tr></thead>
				<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
					<?php foreach ( array( 't', 'tool', 'user', 'result', 'reason' ) as $key ) : ?>
						<td><bdi><?php echo esc_html( (string) ( $row[ $key ] ?? '' ) ); ?></bdi></td>
					<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( 25 === count( $rows ) ) : ?>
				<p><a href="<?php echo esc_url( add_query_arg( 'mcp_page', $page + 1 ) ); ?>">صفحهٔ بعد</a></p>
			<?php endif; ?>
		</section>
		<?php
	}

	public function csv(): void {
		if ( ! current_user_can( 'manage_options' ) || ! Module::enabled() ) {
			wp_die( esc_html( 'دسترسی مجاز نیست.' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'appgpt_mcp_csv' );
		$search = isset( $_GET['mcp_search'] ) && is_string( $_GET['mcp_search'] ) ? sanitize_text_field( wp_unslash( $_GET['mcp_search'] ) ) : '';
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="appgpt-mcp-audit.csv"' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- HTTP response stream.
		$stream = fopen( 'php://output', 'w' );
		if ( false === $stream ) {
			return;
		}
		$cols = array( 't', 'tool', 'user', 'client', 'result', 'reason', 'ip', 'ms' );
		fputcsv( $stream, $cols, ',', '"', '' );
		$audit = new AuditLog();
		for ( $page = 1; $page <= 800; ++$page ) {
			$rows = $audit->rows( $page, 0, $search );
			foreach ( $rows as $row ) {
				$line = array_map(
					static function ( string $name ) use ( $row ): string {
						$value = (string) ( $row[ $name ] ?? '' );
						return preg_match( '/^\s*[=+@-]/', $value ) ? "'" . $value : $value;
					},
					$cols
				);
				fputcsv( $stream, $line, ',', '"', '' );
			}
			if ( count( $rows ) < 25 ) {
				break;
			}
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- HTTP response stream.
		fclose( $stream );
	}
}
