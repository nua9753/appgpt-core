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

	/** @return list<string> */
	private function scopes(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Mutations verify the nonce in process().
		$scopes = isset( $_POST['scopes'] ) && is_array( $_POST['scopes'] ) ? array_map( 'sanitize_text_field', array_filter( wp_unslash( $_POST['scopes'] ), 'is_string' ) ) : array();
		return Scopes::parse( implode( ' ', $scopes ) );
	}

	private function toggle( string $name, string $label, bool $on, string $help = '' ): void {
		?>
		<label class="appgpt-switch">
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $on ); ?>>
			<span><?php echo esc_html( $label ); ?>
			<?php
			if ( '' !== $help ) :
				?>
				<small><?php echo esc_html( $help ); ?></small><?php endif; ?></span>
		</label>
		<?php
	}

	/** @param list<string> $lines Saved lines. */
	private function textarea( string $name, string $label, array $lines, string $help = '' ): void {
		?>
		<label class="appgpt-field is-wide">
			<span class="appgpt-label"><?php echo esc_html( $label ); ?></span>
			<textarea rows="3" dir="ltr" name="<?php echo esc_attr( $name ); ?>"><?php echo esc_textarea( implode( "\n", $lines ) ); ?></textarea>
			<?php if ( '' !== $help ) : ?>
				<small><?php echo esc_html( $help ); ?></small>
			<?php endif; ?>
		</label>
		<?php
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
					$key = ( new ApiKeys() )->create( $this->input( 'label' ), (int) $this->input( 'owner' ), $this->scopes(), (int) $this->input( 'days' ) );
					return array( 'key' => $key );
				} catch ( \InvalidArgumentException | \OverflowException $error ) {
					return array( 'notice' => 'کاربر، مجوزها، انقضا یا ظرفیت کلیدها را بررسی کنید.' );
				}

			case 'kill':
				Guard::revoke_all();
				return array( 'notice' => 'همه‌ی اتصال‌ها و کلیدها باطل شدند.' );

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
		$health = array(
			'REST'          => 'رابط وردپرس',
			'Authorization' => 'هدر ورود',
			'Well-known'    => 'نشانی شناسایی',
			'PHP'           => 'نسخه‌ی PHP',
			'PHP lint'      => 'بررسی کد',
			'Loopback'      => 'درخواست به خود سایت',
			'File edit'     => 'ویرایش فایل',
			'Backup disk'   => 'فضای پشتیبان',
		);
		$zone   = (string) ( ( (array) get_option( 'appgpt_mcp_cloudflare', array() ) )['zone'] ?? '' );
		?>
		<h1 class="screen-reader-text">اتصال Claude (MCP)</h1>
		<div class="appgpt-mcp">
			<?php if ( isset( $result['notice'] ) ) : ?>
				<div class="notice notice-info"><p><?php echo esc_html( $result['notice'] ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $result['key'] ) ) : ?>
				<div class="notice notice-warning"><p>کلید فقط همین بار نمایش داده می‌شود. <code dir="ltr"><?php echo esc_html( $result['key'] ); ?></code></p></div>
			<?php endif; ?>
			<section class="appgpt-card">
				<h2><label for="appgpt-mcp-url">نشانی اتصال</label></h2>
				<p class="appgpt-note">این نشانی را در تنظیمات اتصال‌های Claude بچسبانید.</p>
				<div class="appgpt-copy">
					<input id="appgpt-mcp-url" readonly dir="ltr" value="<?php echo esc_attr( Module::url() ); ?>">
					<button type="button" class="button button-primary" id="appgpt-mcp-copy">کپی نشانی</button>
				</div>
				<p class="appgpt-note" id="appgpt-mcp-copied" role="status"></p>
			</section>
			<form method="post" id="appgpt-mcp-health" hidden><?php wp_nonce_field( 'appgpt_mcp_admin', '_wpnonce', false ); ?></form>
			<form method="post" id="appgpt-mcp-settings">
				<?php wp_nonce_field( 'appgpt_mcp_admin', '_wpnonce', false ); ?>
				<div class="appgpt-pair">
					<section class="appgpt-card">
						<h2>دسترسی‌ها</h2>
						<?php
						$this->toggle( 'enabled', 'فعال‌سازی اتصال', (bool) get_option( 'appgpt_mcp_enabled' ) );
						$this->toggle( 'read_only', 'فقط خواندنی', (bool) get_option( 'appgpt_mcp_read_only' ), 'Claude می‌بیند ولی چیزی را تغییر نمی‌دهد.' );
						$this->toggle( 'remote_upload', 'اجازه‌ی دریافت رسانه از میزبان‌های مجاز', (bool) get_option( 'appgpt_mcp_remote_upload' ) );
						$this->toggle( 'auto_purge', 'پاک‌سازی کش هنگام انتشار', (bool) get_option( 'appgpt_mcp_auto_purge', true ) );
						$this->toggle( 'trailing_slash', 'یکسان‌سازی اسلش انتهایی بر اساس پیوند وردپرس', (bool) get_option( 'appgpt_mcp_trailing_slash' ) );
						?>
					</section>
					<section class="appgpt-card">
						<div class="appgpt-card-head">
							<h2>سلامت اتصال</h2>
							<button class="button" form="appgpt-mcp-health" name="mcp_action" value="health">تست سلامت</button>
						</div>
						<dl class="appgpt-health">
							<?php foreach ( $health as $name => $label ) : ?>
								<div><dt><?php echo esc_html( $label ); ?> <bdi><?php echo esc_html( $name ); ?></bdi></dt><dd><?php echo esc_html( $result['health'][ $name ] ?? 'تست نشده' ); ?></dd></div>
							<?php endforeach; ?>
						</dl>
						<?php if ( isset( $result['health'] ) ) : ?>
							<?php if ( 'غیرفعال' === $result['health']['File edit'] ) : ?>
								<p class="appgpt-warning">ویرایش فایل با DISALLOW_FILE_EDIT یا DISALLOW_FILE_MODS بسته شده است؛ ابزار file_write خطای file_edit_disabled می‌دهد. برای ویرایش، آن ثابت را از wp-config.php بردارید.</p>
							<?php endif; ?>
							<?php if ( 'در دسترس نیست' === $result['health']['Loopback'] ) : ?>
								<p class="appgpt-warning">سرور به نشانی خودش درخواست نمی‌فرستد؛ تا این مسیر باز نشود، هر ویرایش فایل خودکار برگردانده می‌شود.</p>
							<?php endif; ?>
							<?php if ( 'دریافت نشد' === $result['health']['Authorization'] ) : ?>
								<p class="appgpt-warning">در Apache انتقال هدر را بررسی کنید. <code dir="ltr">SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1</code></p>
							<?php endif; ?>
						<?php endif; ?>
						<p class="appgpt-note">اگر دسترسی Claude محدود است، بازه‌ی خروجی روز Anthropic را برای مسیرهای اتصال و OAuth در فایروال بررسی کنید.</p>
					</section>
				</div>
				<details class="appgpt-card" id="appgpt-mcp-advanced">
					<summary>تنظیمات پیشرفته <small>Cloudflare، فایل‌ها، بارگذاری و قوانین سایت</small></summary>
					<div class="appgpt-fields">
						<label class="appgpt-field"><span class="appgpt-label">شناسه‌ی Cloudflare Zone</span><input type="text" name="cloudflare_zone" dir="ltr" value="<?php echo esc_attr( $zone ); ?>"></label>
						<label class="appgpt-field"><span class="appgpt-label">توکن Cache Purge</span><input name="cloudflare_token" type="password" dir="ltr" autocomplete="new-password"></label>
						<label class="appgpt-field"><span class="appgpt-label">سقف بارگذاری (مگابایت)</span><input type="number" min="1" max="10" name="upload_mb" value="<?php echo esc_attr( (string) get_option( 'appgpt_mcp_upload_mb', 10 ) ); ?>"></label>
						<div class="appgpt-field is-wide">
							<?php
							$this->toggle( 'cloudflare_clear', 'حذف تنظیم Cloudflare', false, 'با ذخیره، شناسه و توکن ذخیره‌شده پاک می‌شود.' );
							$this->toggle( 'code_admin', 'اجازه‌ی ویرایش فایل برای اتصال دارای مجوز code_admin', PathPolicy::enabled() );
							$this->toggle( 'allow_without_lint', 'اجازه‌ی بررسی درون PHP هنگام در دسترس نبودن PHP CLI', (bool) get_option( 'appgpt_mcp_allow_without_lint' ) );
							?>
						</div>
						<?php
						$this->textarea( 'write_roots', 'مسیرهای مجاز نوشتن', (array) get_option( 'appgpt_mcp_write_roots', PathPolicy::WRITE_ROOTS ), 'هر مسیر در یک خط' );
						$this->textarea( 'media_hosts', 'میزبان‌های بارگذاری', (array) get_option( 'appgpt_mcp_media_hosts', array() ), 'هر میزبان در یک خط' );
						$this->textarea( 'redirect_uris', 'نشانی‌های بازگشت HTTPS اضافی', (array) get_option( 'appgpt_mcp_redirect_uris', array() ), 'هر نشانی در یک خط' );
						?>
						<label class="appgpt-field is-wide"><span class="appgpt-label">قوانین سایت</span><textarea rows="5" name="guidelines"><?php echo esc_textarea( SiteTools::guidelines() ); ?></textarea></label>
					</div>
				</details>
				<div class="appgpt-savebar">
					<button class="button button-primary" name="mcp_action" value="save">ذخیره‌ی تنظیمات</button>
					<span>دسترسی‌ها و تنظیمات پیشرفته با هم ذخیره می‌شوند.</span>
				</div>
			</form>
			<?php $this->connections(); ?>
			<?php $this->audit(); ?>
		</div>
		<script>
			( () => {
				const url = document.getElementById( 'appgpt-mcp-url' );
				const status = document.getElementById( 'appgpt-mcp-copied' );
				document.getElementById( 'appgpt-mcp-copy' ).addEventListener( 'click', async () => {
					url.select();
					try {
						await navigator.clipboard.writeText( url.value );
						status.textContent = 'نشانی کپی شد.';
					} catch {
						status.textContent = 'نشانی انتخاب شد. برای کپی Ctrl+C بزنید.';
					}
				} );
				// A closed section would hide the field that stops the form from saving.
				const advanced = document.getElementById( 'appgpt-mcp-advanced' );
				advanced.addEventListener( 'invalid', () => { advanced.open = true; }, true );
				document.querySelectorAll( '.appgpt-mcp form[data-confirm]' ).forEach( ( form ) => form.addEventListener( 'submit', ( event ) => {
					if ( ! window.confirm( form.dataset.confirm ) ) {
						event.preventDefault();
					}
				} ) );
			} )();
		</script>
		<?php
	}

	private function connections(): void {
		$rows = array();
		foreach ( array( 'grants', 'keys' ) as $bucket ) {
			foreach ( Store::read( $bucket ) as $id => $row ) {
				$rows[] = array( $bucket, (string) $id, $row );
			}
		}
		?>
		<section class="appgpt-card">
			<h2>اتصال‌ها و کلیدها</h2>
			<details class="appgpt-newkey">
				<summary class="button">کلید API تازه</summary>
				<form method="post">
					<?php wp_nonce_field( 'appgpt_mcp_admin', '_wpnonce', false ); ?>
					<div class="appgpt-fields">
						<label class="appgpt-field"><span class="appgpt-label">نام</span><input type="text" name="label" required maxlength="100"></label>
						<label class="appgpt-field"><span class="appgpt-label">انقضا (روز)</span><input name="days" type="number" min="1" max="365" value="90" required></label>
						<label class="appgpt-field"><span class="appgpt-label">شناسه‌ی کاربر وردپرس</span><input name="owner" type="number" min="1" required value="<?php echo esc_attr( (string) get_current_user_id() ); ?>"></label>
						<fieldset class="appgpt-field is-wide">
							<legend class="appgpt-label">مجوزها</legend>
							<div class="appgpt-scopes">
								<?php foreach ( Scopes::ALL as $scope ) : ?>
									<label><input type="checkbox" name="scopes[]" value="<?php echo esc_attr( $scope ); ?>" <?php checked( 'read', $scope ); ?>> <bdi><?php echo esc_html( $scope ); ?></bdi></label>
								<?php endforeach; ?>
							</div>
						</fieldset>
					</div>
					<button class="button button-primary" name="mcp_action" value="create">ساخت کلید</button>
					<span class="appgpt-note">کلید فقط یک بار نمایش داده می‌شود.</span>
				</form>
			</details>
			<?php if ( $rows ) : ?>
				<div class="appgpt-scroll">
					<table class="appgpt-table">
						<thead><tr><th scope="col">نام</th><th scope="col">نوع</th><th scope="col">کاربر</th><th scope="col">مجوزها</th><th scope="col">IP</th><th scope="col">آخرین استفاده</th><th scope="col"><span class="screen-reader-text">کارها</span></th></tr></thead>
						<tbody>
						<?php foreach ( $rows as list( $bucket, $id, $row ) ) : ?>
							<tr>
								<th scope="row"><bdi><?php echo esc_html( $row['label'] ); ?></bdi></th>
								<td><?php echo 'keys' === $bucket ? 'کلید API' : 'OAuth'; ?></td>
								<td><bdi>#<?php echo esc_html( (string) $row['user'] ); ?></bdi></td>
								<td><bdi><?php echo esc_html( implode( ' ', $row['scopes'] ) ); ?></bdi></td>
								<td><bdi><?php echo esc_html( $row['ip'] ?? '—' ); ?></bdi></td>
								<td><bdi><?php echo esc_html( isset( $row['last'] ) ? gmdate( 'Y-m-d H:i', $row['last'] ) . ' UTC' : '—' ); ?></bdi></td>
								<td>
									<form method="post" data-confirm="این اتصال باطل شود؟">
										<?php wp_nonce_field( 'appgpt_mcp_admin', '_wpnonce', false ); ?>
										<input type="hidden" name="bucket" value="<?php echo esc_attr( $bucket ); ?>">
										<input type="hidden" name="credential_id" value="<?php echo esc_attr( $id ); ?>">
										<button class="button is-danger" name="mcp_action" value="revoke">ابطال</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php else : ?>
				<p class="appgpt-empty">هنوز اتصال یا کلیدی ساخته نشده است.</p>
			<?php endif; ?>
			<form method="post" class="appgpt-kill" data-confirm="همه‌ی اتصال‌ها و کلیدها همین حالا باطل شوند؟">
				<?php wp_nonce_field( 'appgpt_mcp_admin', '_wpnonce', false ); ?>
				<span class="appgpt-note">در وضعیت اضطراری، همه‌ی اتصال‌ها و کلیدها با هم باطل می‌شوند.</span>
				<button class="button is-danger" name="mcp_action" value="kill">قطع فوری همه‌ی اتصال‌ها</button>
			</form>
		</section>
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
		<section class="appgpt-card">
			<h2>گزارش عملیات</h2>
			<div class="appgpt-audit-tools">
				<form method="get">
					<input type="hidden" name="page" value="appgpt-core">
					<input type="hidden" name="appgpt_tab" value="mcp">
					<input type="search" name="mcp_search" aria-label="ابزار یا نتیجه" placeholder="ابزار یا نتیجه" value="<?php echo esc_attr( $search ); ?>">
					<button class="button">فیلتر</button>
				</form>
				<a class="button" href="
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
				">دریافت CSV</a>
			</div>
			<div class="appgpt-scroll">
			<table class="appgpt-table">
				<thead><tr><th scope="col">زمان</th><th scope="col">ابزار</th><th scope="col">کاربر</th><th scope="col">نتیجه</th><th scope="col">دلیل</th></tr></thead>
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
			</div>
			<?php if ( ! $rows ) : ?>
				<p class="appgpt-empty">عملیاتی ثبت نشده است.</p>
			<?php endif; ?>
			<?php if ( 25 === count( $rows ) ) : ?>
				<p><a class="button" href="<?php echo esc_url( add_query_arg( 'mcp_page', $page + 1 ) ); ?>">صفحه‌ی بعد</a></p>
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
