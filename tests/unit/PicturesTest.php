<?php

use AppGPT\Core\Blocks\View;
use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Pages\Pictures;
use AppGPT\Core\Seo\Provider;
use AppGPT\Core\Settings\Settings;
use PHPUnit\Framework\TestCase;

final class PicturesTest extends TestCase {
	private const OPTION = 'appgpt_core_pictures';
	private const PAGE   = '<img src="%img%/sky.webp" alt="آسمان" width="400"><svg class="a" viewBox="0 0 320 200"><path d="M0 0h9" /></svg><svg width="20"><use href="#appgpt-icon-home" /></svg>';
	private const MENU   = array(
		'/ai-image' => array(
			'label'    => 'ساخت عکس',
			'parent'   => '',
			'original' => 'couple',
		),
	);

	private int $image = 0;
	private mixed $before;

	protected function setUp(): void {
		$wp_load = getenv( 'APPGPT_TEST_WP_LOAD' );
		if ( ! $wp_load ) {
			self::markTestSkipped( 'Set APPGPT_TEST_WP_LOAD to an isolated WordPress installation.' );
		}
		require_once $wp_load;
		$this->before = get_option( self::OPTION );
		delete_option( self::OPTION );
		$this->image = (int) wp_insert_attachment(
			array(
				'post_mime_type' => 'image/webp',
				'post_title'     => 'Picture fixture',
			),
			'2026/12/fixture.webp'
		);
	}

	protected function tearDown(): void {
		if ( ! $this->image ) {
			return;
		}
		wp_delete_attachment( $this->image, true );
		delete_option( self::OPTION );
		if ( false !== $this->before ) {
			update_option( self::OPTION, $this->before );
		}
	}

	private function pictures( array $stored = array() ): Pictures {
		if ( $stored ) {
			update_option( self::OPTION, $stored );
		}
		$root     = dirname( __DIR__, 2 );
		$settings = new Settings();
		$seo      = Provider::active();
		return new Pictures( $root . '/appgpt-core.php', new Manager( $root . '/templates/pages', $seo, $settings ), new View( $root . '/appgpt-core.php', $settings, $seo ) );
	}

	private function drawing(): string {
		return 'drawing:' . substr( md5( '<pathd="M00h9"/>' ), 0, 12 );
	}

	public function test_untouched_page_stays_the_same(): void {
		self::assertSame( self::PAGE, $this->pictures()->apply( self::PAGE, 'tools' ) );
	}

	public function test_chosen_picture_takes_the_place_of_photo_and_drawing(): void {
		$html = $this->pictures(
			array(
				'photo:sky'      => array( '*' => $this->image ),
				$this->drawing() => array( 'tools' => $this->image ),
			)
		)->apply( self::PAGE, 'tools' );
		self::assertStringNotContainsString( '%img%', $html );
		self::assertStringContainsString( 'alt="آسمان"', $html );
		self::assertMatchesRegularExpression( '#<svg class="a" viewBox="0 0 320 200"><image href="[^"]+fixture\.webp" x="0" y="0" width="320" height="200"#', $html );
		self::assertStringContainsString( '#appgpt-icon-home', $html );
	}

	public function test_page_choice_wins_and_leaves_other_pages_alone(): void {
		$pictures = $this->pictures( array( 'photo:sky' => array( 'tools' => 0 ) ) );
		self::assertStringContainsString( 'display:none', $pictures->apply( self::PAGE, 'tools' ) );
		self::assertSame( self::PAGE, $pictures->apply( self::PAGE, 'home' ) );
	}

	public function test_deleted_file_brings_the_original_back(): void {
		self::assertSame( self::PAGE, $this->pictures( array( 'photo:sky' => array( '*' => PHP_INT_MAX ) ) )->apply( self::PAGE, 'tools' ) );
	}

	public function test_icons_are_replaced_or_removed(): void {
		$sprite = $this->pictures(
			array(
				'icon:home' => array( '*' => $this->image ),
				'icon:chat' => array( '*' => 0 ),
			)
		)->sprite( array( 'home', 'chat', 'image' ), 'tools' );
		self::assertMatchesRegularExpression( '#<symbol id="appgpt-icon-home"[^>]*><image #', $sprite );
		self::assertStringNotContainsString( 'id="appgpt-icon-chat"', $sprite );
		self::assertStringContainsString( '{display:none}', $sprite );
		self::assertMatchesRegularExpression( '#<symbol id="appgpt-icon-image"[^>]*>\s*<(?!image)#', $sprite );
	}

	public function test_saving_checks_the_picture_and_can_be_undone(): void {
		$pictures = $this->pictures();
		self::assertWPError( $pictures->save( 'menu:/unknown', array( '*' => $this->image ), self::MENU ) );
		self::assertWPError( $pictures->save( 'menu:/ai-image', array( '*' => PHP_INT_MAX ), self::MENU ) );
		self::assertWPError( $pictures->save( 'menu:/ai-image', array( 'tools' => $this->image ), self::MENU ) );
		self::assertIsArray( $pictures->save( 'menu:/ai-image', array( '*' => $this->image ), self::MENU ) );
		self::assertStringContainsString( 'fixture', $pictures->menu( '/ai-image', 'couple' ) );
		$pictures->save( 'menu:/ai-image', array( '*' => 0 ), self::MENU );
		self::assertSame( '', $pictures->menu( '/ai-image', 'couple' ) );
		$pictures->save( 'menu:/ai-image', array(), self::MENU );
		self::assertStringContainsString( 'couple.webp', $pictures->menu( '/ai-image', 'couple' ) );
		self::assertSame( array(), get_option( self::OPTION ) );
	}

	private static function assertWPError( mixed $value ): void {
		self::assertInstanceOf( WP_Error::class, $value );
	}
}
