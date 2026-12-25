<?php
/**
 * AppGPT block registration, rendering, settings safety, and calculations.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blocks\Pricing;
use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Pages\Templates;
use AppGPT\Core\Pages\Wheel;
use AppGPT\Core\Seo\Provider;
use AppGPT\Core\Settings\Enamad;
use AppGPT\Core\Settings\Settings;
use PHPUnit\Framework\TestCase;

final class BlocksTest extends TestCase {
	private function load_wordpress(): void {
		$wp_load = getenv( 'APPGPT_TEST_WP_LOAD' );
		if ( ! $wp_load ) {
			self::markTestSkipped( 'Set APPGPT_TEST_WP_LOAD to an isolated WordPress installation.' );
		}
		require_once $wp_load;
		self::assertTrue( defined( 'APPGPT_TEST_ENVIRONMENT' ) && APPGPT_TEST_ENVIRONMENT && 'local' === wp_get_environment_type() );
	}

	public function test_library_and_template_parts_are_registered(): void {
		$this->load_wordpress();
		$blocks = WP_Block_Type_Registry::get_instance()->get_all_registered();
		$appgpt = array_filter( $blocks, static fn ( WP_Block_Type $block ): bool => str_starts_with( $block->name, 'appgpt/' ) );
		self::assertCount( 37, $appgpt );
		foreach ( $appgpt as $block ) {
			self::assertTrue( $block->is_dynamic() );
		}
		$header = get_block_file_template( get_stylesheet() . '//appgpt-core-header', 'wp_template_part' );
		$footer = get_block_file_template( get_stylesheet() . '//appgpt-core-footer', 'wp_template_part' );
		self::assertSame( 'header', $header->area );
		self::assertSame( 'footer', $footer->area );
		self::assertSame( 'plugin', get_block_template( get_stylesheet() . '//managed-page' )->source );
	}

	public function test_visible_content_schema_and_asset_gating(): void {
		$this->load_wordpress();
		$content = '<!-- wp:appgpt/page-hero {"title":"برگه آزمایشی"} --><!-- /wp:appgpt/page-hero -->'
			. '<!-- wp:appgpt/faq {"items":[{"q":"پرسش پیدا","a":"پاسخ پیدا"}]} /-->'
			. '<!-- wp:appgpt/section {"enabled":false} --><!-- wp:appgpt/faq {"items":[{"q":"پرسش پنهان","a":"پاسخ پنهان"}]} /--><!-- wp:appgpt/pricing-calculator /--><!-- /wp:appgpt/section -->';
		$draft   = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => 'Draft fixture',
				'post_name'   => 'appgpt-hidden-fixture',
			)
		);
		$id      = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => 'AppGPT block fixture',
					'post_content' => $content,
				)
			)
		);
		global $wp_query;
		$previous_query = $wp_query;
		$wp_query       = new WP_Query( array( 'page_id' => $id ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Isolated request fixture.
		try {
			self::assertSame( '', do_blocks( $content ) );
			update_post_meta( $id, Manager::KEY, 'pricing' );
			update_post_meta( $id, Manager::ACTIVE, '1' );
			$rendered = do_blocks( $content );
			self::assertStringContainsString( '<h1 class="ag-hero-title">برگه آزمایشی</h1>', $rendered );
			self::assertStringContainsString( 'پاسخ پیدا', $rendered );
			self::assertStringNotContainsString( 'پاسخ پنهان', $rendered );
			self::assertFalse( wp_script_is( 'appgpt-block-pricing-calculator', 'enqueued' ) );
			$card = '<!-- wp:appgpt/tool-card {"title":"کارت","href":"/appgpt-hidden-fixture"} /-->';
			self::assertStringContainsString( 'کارت', do_blocks( $card ) );
			self::assertStringNotContainsString( 'href=', do_blocks( $card ) );
			// phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Rank Math hook name.
			$graph = apply_filters( 'appgpt_core_schema', array(), false );
			self::assertSame( 'پرسش پیدا', $graph['appgptFaq']['mainEntity'][0]['name'] );
			self::assertCount( 1, $graph['appgptFaq']['mainEntity'] );
		} finally {
			$wp_query = $previous_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restore original query.
			wp_delete_post( $id, true );
			wp_delete_post( $draft, true );
		}
	}

	public function test_embed_keeps_only_safe_enamad_markup(): void {
		$this->load_wordpress();
		// phpcs:disable WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Raw HTML fixtures exercise the allowlist.
		$input = '<a href="https://trustseal.enamad.ir/?id=1&amp;Code=x" onclick="run()">اعتماد</a>'
			. '<img src="https://trustseal.enamad.ir/logo.aspx?id=1" code="x" onerror="run()" alt="اینماد">'
			. '<script src="https://trustseal.enamad.ir/embed.js" onload="run()">inlineCode()</script>'
			. '<script src="https://trustseal.enamad.ir.example.test/embed.js"></script>'
			. '<script src="https://trustseal.enamad.ir@invalid/embed.js"></script>'
			. '<script src="http://trustseal.enamad.ir/embed.js"></script>'
			. '<script>alert(1)</script><iframe src="https://example.test"></iframe>';
		// phpcs:enable WordPress.WP.EnqueuedResources.NonEnqueuedScript
		$result = Enamad::sanitize( $input );
		self::assertStringContainsString( 'code="x"', $result );
		self::assertStringContainsString( 'https://trustseal.enamad.ir/embed.js', $result );
		self::assertSame( 1, substr_count( $result, '<script' ) );
		self::assertStringNotContainsString( 'example.test', $result );
		self::assertStringNotContainsString( 'inlineCode', $result );
		self::assertStringNotContainsString( 'alert(1)', $result );
		self::assertStringNotContainsString( 'onclick', $result );
		self::assertStringNotContainsString( 'onerror', $result );
		self::assertStringNotContainsString( 'onload', $result );
		self::assertStringNotContainsString( '<iframe', $result );
		self::assertSame( $result, Enamad::sanitize( $result ) );
		$settings = new Settings();
		$old      = get_option( 'appgpt_core_brand', null );
		try {
			$saved = $settings->save( 'brand', array( 'enamad' => $input ) );
			self::assertSame( $result, $saved['enamad'] );
			self::assertSame( $result, $settings->get( 'brand' )['enamad'] );
		} finally {
			if ( null === $old ) {
				delete_option( 'appgpt_core_brand' );
			} else {
				update_option( 'appgpt_core_brand', $old );
			}
		}
	}

	public function test_pricing_uses_integer_vat_and_jalali_months(): void {
		$this->load_wordpress();
		$values = ( new Settings() )->get( 'pricing' );
		self::assertSame(
			array(
				'net'   => 21600,
				'tax'   => 2160,
				'total' => 23760,
			),
			Pricing::totals(
				array(
					'message' => 1,
					'image'   => 1,
				),
				$values
			)
		);
		self::assertTrue( class_exists( IntlCalendar::class ) );
		$start = new DateTimeImmutable( '2024-03-20 10:00:00', new DateTimeZone( 'Asia/Tehran' ) );
		self::assertSame( '2024-04-20 10:00:00', Pricing::end_date( $start, 1 )->format( 'Y-m-d H:i:s' ) );
	}

	public function test_announcement_settings_are_off_and_validated(): void {
		$this->load_wordpress();
		$settings = new Settings();
		$previous = get_option( 'appgpt_core_announce' );
		delete_option( 'appgpt_core_announce' );
		try {
			self::assertFalse( $settings->get( 'announce' )['enabled'] );
			self::assertSame( '', $settings->get( 'announce' )['text'] );
			foreach ( array(
				array( 'tone' => 'pink' ),
				array( 'where' => '' ),
				array( 'href' => 'javascript:alert(1)' ),
				array( 'href' => '//example.com' ),
				array(
					'start' => '2027-02-14',
					'end'   => '2027-02-07',
				),
			) as $input ) {
				self::assertInstanceOf( WP_Error::class, $settings->save( 'announce', $input ) );
			}
			$saved = $settings->save(
				'announce',
				array(
					'enabled' => true,
					'text'    => 'اعلان <b>آزمایشی</b>',
					'href'    => '/chat?tpl=tpl-image-a',
					'start'   => '2027-02-07',
					'end'     => '2027-02-07',
				)
			);
			self::assertSame( 'اعلان آزمایشی', $saved['text'] );
			self::assertSame( '/chat?tpl=tpl-image-a', $saved['href'] );
		} finally {
			false === $previous ? delete_option( 'appgpt_core_announce' ) : update_option( 'appgpt_core_announce', $previous );
		}
	}

	public function test_wheel_hands_out_one_prize_per_visitor_within_limits(): void {
		$this->load_wordpress();
		$settings = new Settings();
		$wheel    = new Wheel( $settings );
		$previous = array( get_option( 'appgpt_core_wheel' ), get_option( 'appgpt_core_wheel_counts' ) );
		delete_option( 'appgpt_core_wheel' );
		$wheel->reset();
		try {
			self::assertInstanceOf( WP_Error::class, $settings->save( 'wheel', array( 'enabled' => true ) ) );
			self::assertInstanceOf( WP_Error::class, $settings->save( 'wheel', array( 'p1_icon' => 'car' ) ) );
			self::assertFalse( $wheel->open() );
			$settings->save(
				'wheel',
				array(
					'enabled'   => true,
					'p1_code'   => 'ONE',
					'p5_chance' => 0,
					'p1_chance' => 1,
					'p4_code'   => 'TWENTY',
					'p4_chance' => 1000000,
					'p4_limit'  => 2,
				)
			);
			self::assertSame( array( 'p1', 'p4' ), array_keys( $wheel->prizes() ) );
			$won = array();
			for ( $i = 0; $i < 30; $i++ ) {
				$result = $wheel->spin( array( 'p1', 'p4' ) );
				self::assertIsArray( $result );
				$won[] = $result['code'];
			}
			self::assertSame( 2, array_count_values( $won )['TWENTY'] );
			self::assertSame( 30, array_sum( $wheel->counts() ) );
			self::assertInstanceOf( WP_Error::class, $wheel->spin( array( 'p2' ) ) );

			$until = time() + 60;
			$again = $wheel->spin( array( 'p1' ), $wheel->ticket( 'p4', $until ) );
			self::assertSame( array( 'TWENTY', false ), array( $again['code'], $again['new'] ) );
			self::assertSame( 'ONE', $wheel->spin( array( 'p1' ), 'p4.' . $until . '.forged' )['code'] );
			self::assertSame( 'ONE', $wheel->spin( array( 'p1' ), $wheel->ticket( 'p4', time() - 1 ) )['code'] );

			$settings->save( 'wheel', array( 'p5_chance' => 1 ) );
			$blank = $wheel->spin( array( 'p5' ) );
			self::assertSame( array( 'p5', 'none', '' ), array( $blank['key'], $blank['icon'], $blank['code'] ) );
			self::assertLessThan( time() + 2 * DAY_IN_SECONDS, $blank['until'] );
			$settings->save( 'wheel', array( 'p1_code' => '' ) );
			self::assertTrue( 2 === count( $wheel->prizes() ) && ! $wheel->open(), 'Only blanks are left once the limit is reached.' );
			$settings->save(
				'wheel',
				array(
					'p1_code' => 'ONE',
					'end'     => '2020-01-01',
				)
			);
			self::assertFalse( $wheel->open() );
			self::assertInstanceOf( WP_Error::class, $wheel->spin( array( 'p1' ) ) );
		} finally {
			foreach ( array( 'appgpt_core_wheel', 'appgpt_core_wheel_counts' ) as $index => $option ) {
				false === $previous[ $index ] ? delete_option( $option ) : update_option( $option, $previous[ $index ], false );
			}
		}
	}

	public function test_template_choices_survive_a_content_change(): void {
		$this->load_wordpress();
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		wp_set_current_user( (int) $admins[0] );
		$items   = static fn ( string ...$slugs ): array => array_map(
			static fn ( string $slug ): array => array(
				'label' => 'کارت ' . $slug,
				'ratio' => '3 / 4',
				'href'  => '/chat?tpl=' . $slug,
			),
			$slugs
		);
		$content = static fn ( array $cards ): string => serialize_block(
			array(
				'blockName'    => 'appgpt/art',
				'attrs'        => array(
					'variant' => 'cards',
					'items'   => $cards,
				),
				'innerContent' => array(),
			)
		);
		$found   = get_page_by_path( 'ai-logo', OBJECT, 'page' );
		self::assertNull( $found );
		$id       = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => 'Templates fixture',
					'post_name'    => 'ai-logo',
					'post_content' => $content( $items( 'a', 'b' ) ),
					'meta_input'   => array(
						Manager::KEY    => 'ai-logo',
						Manager::ACTIVE => '1',
					),
				)
			)
		);
		$previous = get_option( 'appgpt_core_templates' );
		$pages    = new Manager( sys_get_temp_dir(), Provider::active(), new Settings() );
		$apply    = static fn ( array $cards ): array => ( new Templates( $pages ) )->apply(
			get_post( $id ),
			array(
				'variant' => 'cards',
				'items'   => $cards,
			)
		)['items'];
		try {
			$templates = new Templates( $pages );
			self::assertSame( $items( 'a', 'b' ), $apply( $items( 'a', 'b' ) ) );
			self::assertInstanceOf(
				WP_Error::class,
				$templates->save(
					'ai-logo',
					array(
						'cards' => array(
							array(
								'slug'  => '../x',
								'label' => 'بد',
							),
						),
					)
				)
			);
			self::assertInstanceOf( WP_Error::class, $templates->save( 'ai-logo', array( 'examples' => array() ) ) );
			self::assertIsArray(
				$templates->save(
					'ai-logo',
					array(
						'cards' => array(
							array(
								'slug'  => 'c',
								'label' => 'تازه',
							),
							array(
								'slug'  => 'a',
								'label' => 'کوتاه',
							),
						),
					)
				)
			);

			$rebuilt = $items( 'd', 'e', 'f' );
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $id,
						'post_content' => $content( $rebuilt ),
					)
				)
			);
			$cards = $apply( $rebuilt );
			self::assertSame( array( 'تازه', 'کوتاه' ), array_column( $cards, 'label' ) );
			self::assertSame( '/chat?tpl=c', $cards[0]['href'] );
			self::assertSame( '3 / 4', $cards[0]['ratio'] );
			$other = array( array( 'label' => 'کارت دیگر' ) );
			self::assertSame( $other, $apply( $other ) );

			( new Templates( $pages ) )->save( 'ai-logo', array( 'cards' => array() ) );
			self::assertSame( $rebuilt, $apply( $rebuilt ) );
		} finally {
			false === $previous ? delete_option( 'appgpt_core_templates' ) : update_option( 'appgpt_core_templates', $previous );
			wp_delete_post( $id, true );
		}
	}
}
