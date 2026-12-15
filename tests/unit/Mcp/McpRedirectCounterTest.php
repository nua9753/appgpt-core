<?php
/** Redirect hit counting without a persistent object cache.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Mcp\Safety\Confirmations;
use AppGPT\Core\Mcp\Safety\Store;
use AppGPT\Core\Mcp\Tools\RedirectTools;
use PHPUnit\Framework\TestCase;

final class McpRedirectCounterTest extends TestCase {
	public function test_hits_are_buffered_in_a_transient_and_saved_on_flush(): void {
		$load = getenv( 'APPGPT_TEST_WP_LOAD' );
		if ( ! $load ) {
			self::markTestSkipped( 'Set APPGPT_TEST_WP_LOAD to an isolated WordPress site.' );
		}
		require_once $load;
		self::assertTrue( defined( 'APPGPT_TEST_ENVIRONMENT' ) && APPGPT_TEST_ENVIRONMENT && 'local' === wp_get_environment_type() );
		if ( wp_using_ext_object_cache() || ( function_exists( 'apcu_enabled' ) && apcu_enabled() ) ) {
			self::markTestSkipped( 'A persistent counter backend is active.' );
		}
		$source = '/counter-fixture';
		update_option(
			RedirectTools::OPTION,
			array(
				$source => array(
					'source'      => $source,
					'status'      => 301,
					'match'       => 'exact',
					'destination' => '/',
					'external'    => false,
					'enabled'     => true,
					'force'       => false,
				),
			),
			false
		);
		delete_transient( 'appgpt_mcp_redirect_buffer' );
		$tools = new RedirectTools( new Confirmations() );
		try {
			$hit = new ReflectionMethod( $tools, 'record_hit' );
			for ( $count = 0; $count < 3; ++$count ) {
				$hit->invoke( $tools, $source );
			}
			$listing = $tools->listing( array() );
			self::assertSame( 'transient', $listing['counter_backend'] );
			self::assertSame( 3, $listing['items'][0]['activity']['hits'] );
			self::assertIsArray( get_transient( 'appgpt_mcp_redirect_buffer' ) );

			$tools->flush_activity();
			self::assertFalse( get_transient( 'appgpt_mcp_redirect_buffer' ) );
			self::assertSame( 3, Store::read( 'redirect_activity' )[ $source ]['hits'] );
			self::assertSame( 3, $tools->listing( array() )['items'][0]['activity']['hits'] );
		} finally {
			delete_option( RedirectTools::OPTION );
			delete_option( 'appgpt_mcp_redirect_activity' );
			delete_transient( 'appgpt_mcp_redirect_buffer' );
		}
	}
}
