<?php
/** Registers the optional MCP module.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Mcp;

use AppGPT\Core\Mcp\Auth\Guard;
use AppGPT\Core\Mcp\Auth\OAuthServer;
use AppGPT\Core\Mcp\Http\Endpoint;
use AppGPT\Core\Mcp\Http\WellKnown;
use AppGPT\Core\Mcp\Protocol\Server;
use AppGPT\Core\Mcp\Safety\AuditLog;
use AppGPT\Core\Mcp\Safety\Backups;
use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\PathPolicy;
use AppGPT\Core\Mcp\Safety\Store;
use AppGPT\Core\Mcp\Tools\BulkEditTools;
use AppGPT\Core\Mcp\Tools\ContentTools;
use AppGPT\Core\Mcp\Tools\FileTools;
use AppGPT\Core\Mcp\Tools\ImageOptimizer;
use AppGPT\Core\Mcp\Tools\ManagedTools;
use AppGPT\Core\Mcp\Tools\MediaTools;
use AppGPT\Core\Mcp\Tools\OperationsTools;
use AppGPT\Core\Mcp\Tools\RedirectTools;
use AppGPT\Core\Mcp\Tools\Registry;
use AppGPT\Core\Mcp\Tools\SeoTools;
use AppGPT\Core\Mcp\Tools\SiteTools;
use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Seo\Adapter;
use AppGPT\Core\Settings\Settings;

final class Module {
	public const CRON = 'appgpt_mcp_cleanup';

	public function __construct( private Manager $pages, private Adapter $seo, private Settings $settings, private string $root ) {}

	public static function url(): string {
		return rest_url( 'appgpt/v1/mcp' );
	}

	public static function enabled(): bool {
		return (bool) get_option( 'appgpt_mcp_enabled', false ) && ! ( defined( 'APPGPT_MCP_DISABLED' ) && APPGPT_MCP_DISABLED );
	}

	public function register(): void {
		if ( ! self::enabled() ) {
			return;
		}
		$audit         = new AuditLog();
		$confirmations = new Confirmations();
		$registry      = new Registry( $audit );
		$oauth         = new OAuthServer();
		$site          = new SiteTools( $this->pages, $this->seo, $audit, $this->root );
		$seo           = new SeoTools( $this->seo, $this->pages, $confirmations );
		$endpoint      = new Endpoint( new Guard(), new Server( $registry, $site ) );
		$site->register( $registry );
		$seo->register( $registry );
		( new ContentTools( $this->seo, $confirmations, $seo ) )->register( $registry );
		( new ManagedTools( $this->pages, $this->settings, $this->seo, $confirmations ) )->register( $registry );
		( new MediaTools( $confirmations ) )->register( $registry );
		( new RedirectTools( $confirmations ) )->register( $registry );
		( new OperationsTools( $confirmations ) )->register( $registry );
		( new BulkEditTools( $confirmations ) )->register( $registry );
		( new ImageOptimizer( $confirmations ) )->register( $registry );
		( new FileTools( $confirmations, new PathPolicy(), new Backups() ) )->register( $registry );

		add_action( 'init', array( $audit, 'register' ) );
		add_action( 'init', array( new WellKnown(), 'rewrite' ) );
		add_action( 'init', array( $this, 'schedule' ) );
		add_action( 'rest_api_init', array( $endpoint, 'routes' ) );
		add_action( 'rest_api_init', array( $oauth, 'routes' ) );
		add_filter( 'rest_pre_dispatch', array( $endpoint, 'dispatch' ), 10, 3 );
		add_filter( 'rest_pre_serve_request', array( $endpoint, 'serve' ), 20, 3 );
		add_filter( 'wpseo_indexable_excluded_post_types', static fn( array $types ): array => array_merge( $types, array( AuditLog::TYPE ) ) );
		add_filter( 'wpseo_sitemap_exclude_post_type', static fn( bool $exclude, string $type ): bool => $exclude || AuditLog::TYPE === $type, 10, 2 );
		add_action( self::CRON, array( $this, 'cleanup' ) );
	}

	public function schedule(): void {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	public function cleanup(): void {
		( new AuditLog() )->cleanup();
		( new Backups() )->cleanup();
		foreach ( array( 'keys', 'grants', 'codes', 'confirmations' ) as $bucket ) {
			Store::change(
				$bucket,
				static function ( array &$rows ): void {
					$rows = array_filter( $rows, static fn( array $row ): bool => max( $row['expires'], $row['refresh_expires'] ?? 0 ) > time() );
				}
			);
		}
	}
}
