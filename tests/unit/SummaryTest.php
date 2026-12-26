<?php
/**
 * Post summaries against a disposable WordPress installation.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Blog\Digest;
use AppGPT\Core\Blog\Summary;
use PHPUnit\Framework\TestCase;

final class SummaryTest extends TestCase {
	private const KEY = 'test-key-1234567890';

	/** @var list<int> */
	private array $posts = array();
	private mixed $before;

	/** @var list<array{url: string, args: array<string, mixed>}> */
	private array $requests = array();
	private int $status     = 200;
	private string $reply   = "- جمله‌ی یک درباره‌ی ساخت عکس.\n- جمله‌ی دو درباره‌ی پرامپت.\n- جمله‌ی سه درباره‌ی کیفیت.";

	protected function setUp(): void {
		$wp_load = getenv( 'APPGPT_TEST_WP_LOAD' );
		if ( ! $wp_load ) {
			self::markTestSkipped( 'Set APPGPT_TEST_WP_LOAD to an isolated WordPress installation.' );
		}
		require_once $wp_load;
		self::assertTrue( defined( 'APPGPT_TEST_ENVIRONMENT' ) && APPGPT_TEST_ENVIRONMENT && 'local' === wp_get_environment_type() );
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		wp_set_current_user( (int) $admins[0] );
		$this->before = get_option( Summary::OPTION );
		delete_option( Summary::OPTION );
		add_filter( 'pre_http_request', array( $this, 'answer' ), 10, 3 );
	}

	protected function tearDown(): void {
		if ( ! function_exists( 'remove_filter' ) ) {
			return;
		}
		remove_filter( 'pre_http_request', array( $this, 'answer' ) );
		$_POST = array();
		foreach ( $this->posts as $id ) {
			wp_clear_scheduled_hook( Summary::HOOK, array( $id ) );
			wp_delete_post( $id, true );
		}
		delete_option( Summary::OPTION );
		if ( false !== $this->before ) {
			update_option( Summary::OPTION, $this->before, false );
		}
	}

	/** Stands in for the AI service. */
	public function answer( mixed $response, array $args, string $url ): array {
		$this->requests[] = compact( 'url', 'args' );
		return array(
			'headers'  => array(),
			'body'     => 200 === $this->status ? (string) wp_json_encode( array( 'choices' => array( array( 'message' => array( 'content' => $this->reply ) ) ) ) ) : 'bad key ' . self::KEY,
			'response' => array(
				'code'    => $this->status,
				'message' => '',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	public function test_key_is_encrypted_hidden_and_bound_to_its_address(): void {
		$summary = new Summary();
		$saved   = $this->connect( $summary );
		self::assertTrue( $saved['has_key'] );
		self::assertStringNotContainsString( self::KEY, (string) wp_json_encode( array( $saved, get_option( Summary::OPTION ) ) ) );
		self::assertTrue( $this->connect( $summary, array( 'key' => '' ) )['has_key'], 'An empty field keeps the stored key.' );
		self::assertFalse(
			$this->connect(
				$summary,
				array(
					'key'      => '',
					'endpoint' => 'https://other.example.com/v1',
				)
			)['has_key']
		);
		self::assertInstanceOf( WP_Error::class, $summary->save_settings( array( 'endpoint' => 'http://api.example.com/v1' ) ) );
		self::assertInstanceOf( WP_Error::class, $summary->save_settings( array( 'model' => 'bad model"' ) ) );
	}

	public function test_without_a_key_the_article_summarises_itself(): void {
		$summary = new Summary();
		$post    = $this->article();
		self::assertSame( '', $summary->build( $post ) );
		self::assertSame( array(), $this->requests );
		self::assertSame( 'text', get_post_meta( $post->ID, Summary::SOURCE, true ) );
		$lines = explode( "\n", get_post_meta( $post->ID, Summary::TEXT, true ) );
		self::assertCount( Digest::LINES, $lines );
		foreach ( $lines as $line ) {
			self::assertStringContainsString( $line, Digest::plain( $post->post_content ) );
			self::assertStringEndsNotWith( '؟', $line );
		}
	}

	public function test_ai_summary_is_cleaned_stored_and_kept_during_an_outage(): void {
		$summary = new Summary();
		$post    = $this->article();
		$this->connect( $summary );
		self::assertSame( '', $summary->build( $post ) );
		self::assertSame( 'https://api.example.com/v1/chat/completions', $this->requests[0]['url'] );
		self::assertSame( 'Bearer ' . self::KEY, $this->requests[0]['args']['headers']['Authorization'] );
		self::assertSame( 0, $this->requests[0]['args']['redirection'] );
		$text = get_post_meta( $post->ID, Summary::TEXT, true );
		self::assertStringStartsWith( 'جمله‌ی یک', $text );
		self::assertSame( 'ai', get_post_meta( $post->ID, Summary::SOURCE, true ) );

		$this->status = 401;
		$note         = $summary->build( $post );
		self::assertIsString( $note );
		self::assertStringContainsString( '401', $note );
		self::assertStringNotContainsString( self::KEY, $note );
		self::assertSame( $text, get_post_meta( $post->ID, Summary::TEXT, true ) );

		$other = $this->article();
		self::assertStringContainsString( '401', (string) $summary->build( $other ) );
		self::assertSame( 'text', get_post_meta( $other->ID, Summary::SOURCE, true ) );
	}

	public function test_only_published_changed_posts_are_queued_and_manual_text_stays(): void {
		$summary = new Summary();
		$post    = $this->article();
		$summary->queue( $post->ID, $post );
		self::assertFalse( wp_next_scheduled( Summary::HOOK, array( $post->ID ) ), 'Off by default.' );

		$this->connect( $summary );
		$summary->queue( $post->ID, $post );
		self::assertIsInt( wp_next_scheduled( Summary::HOOK, array( $post->ID ) ) );
		self::assertSame( array(), $this->requests, 'Saving never waits for the service.' );
		$summary->refresh( $post->ID );
		$summary->refresh( $post->ID );
		self::assertCount( 1, $this->requests, 'An unchanged post is not sent again.' );

		$was   = get_post_meta( $post->ID, Summary::TEXT, true );
		$_POST = wp_slash(
			array(
				'appgpt_summary_nonce' => wp_create_nonce( 'appgpt_summary_' . $post->ID ),
				'appgpt_summary_was'   => $was,
				'appgpt_summary'       => $was,
			)
		);
		$summary->save_box( $post->ID, $post );
		self::assertSame( 'ai', get_post_meta( $post->ID, Summary::SOURCE, true ) );
		$_POST['appgpt_summary'] = 'خلاصه‌ی <b>من</b>';
		$summary->save_box( $post->ID, $post );
		self::assertSame( 'خلاصه‌ی من', get_post_meta( $post->ID, Summary::TEXT, true ) );
		$_POST = array();
		wp_update_post(
			array(
				'ID'         => $post->ID,
				'post_title' => 'تیتر تازه',
			)
		);
		$summary->refresh( $post->ID );
		self::assertCount( 1, $this->requests );

		$draft = $this->article( 'draft' );
		$summary->queue( $draft->ID, $draft );
		self::assertFalse( wp_next_scheduled( Summary::HOOK, array( $draft->ID ) ) );
	}

	public function test_block_shows_only_on_its_own_article_when_switched_on(): void {
		global $wp_query, $wp_the_query;
		$summary     = new Summary();
		$post        = $this->article();
		$this->reply = "یک <script>alert(1)</script> جمله‌ی امن.\nجمله‌ی دوم.";
		$this->connect( $summary );
		$summary->build( $post );
		$keep         = array( $wp_query, $wp_the_query );
		$wp_the_query = new WP_Query( array( 'p' => $post->ID ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
		$wp_query     = $wp_the_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
		self::assertSame( 'x', $summary->content( 'x' ), 'Outside the loop nothing is added.' );
		the_post();
		$html = $summary->content( 'x' );
		self::assertSame( 1, substr_count( $html, 'class="ag-sum"' ) );
		self::assertStringEndsWith( 'x', $html );
		self::assertStringNotContainsString( '<script', $html );
		self::assertStringNotContainsString( '<h', $html );
		self::assertStringNotContainsString( 'خلاصه در', get_the_excerpt( $post ) );
		$this->connect( $summary, array( 'enabled' => false ) );
		self::assertSame( 'x', $summary->content( 'x' ) );
		list( $wp_query, $wp_the_query ) = $keep; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restores the test globals.
		wp_reset_postdata();
	}

	public function test_short_posts_and_visitors_are_refused(): void {
		$summary       = new Summary();
		$id            = wp_insert_post(
			array(
				'post_status'  => 'publish',
				'post_title'   => 'کوتاه',
				'post_content' => '<p>یک خبر کوتاه.</p>',
			)
		);
		$this->posts[] = $id;
		self::assertInstanceOf( WP_Error::class, $summary->build( get_post( $id ) ) );
		wp_set_current_user( 0 );
		do_action( 'rest_api_init', rest_get_server() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		self::assertSame( 403, rest_do_request( new WP_REST_Request( 'GET', '/appgpt/v1/summaries' ) )->get_status() );
		self::assertSame( 403, rest_do_request( new WP_REST_Request( 'POST', '/appgpt/v1/summaries/' . $id ) )->get_status() );
	}

	/** @param array<string, mixed> $values Changed settings. */
	private function connect( Summary $summary, array $values = array() ): array {
		$saved = $summary->save_settings(
			$values + array(
				'enabled'  => true,
				'endpoint' => 'https://api.example.com/v1/',
				'model'    => 'vendor/model-1',
				'key'      => self::KEY,
			)
		);
		self::assertIsArray( $saved );
		return $saved;
	}

	private function article( string $status = 'publish' ): WP_Post {
		$content = '';
		foreach ( array( 'ساخت عکس', 'پرامپت', 'کیفیت تصویر', 'ویرایش عکس' ) as $subject ) {
			$content .= '<!-- wp:heading --><h2>' . $subject . ' چیست؟</h2><!-- /wp:heading --><!-- wp:paragraph --><p>برای ' . $subject . ' با هوش مصنوعی کافی است خواسته‌ی خود را با جزئیات روشن بنویسید و سبک تصویر را مشخص کنید. '
				. 'آیا ' . $subject . ' برای همه‌ی کاربران فارسی زبان ساده و در دسترس است؟ در این مرحله نور، زاویه، رنگ و اندازه‌ی خروجی را هم بگویید تا نتیجه به آنچه می‌خواهید نزدیک‌تر شود.</p><!-- /wp:paragraph -->';
		}
		$id = wp_insert_post(
			array(
				'post_status'  => $status,
				'post_title'   => 'ساخت عکس با هوش مصنوعی',
				'post_content' => $content,
			)
		);
		self::assertGreaterThan( 0, $id );
		$this->posts[] = $id;
		return get_post( $id );
	}
}
