<?php

use AppGPT\Core\Pages\Manager;
use AppGPT\Core\Pages\Moved;
use AppGPT\Core\Seo\Provider;
use AppGPT\Core\Settings\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageLifecycleTest extends TestCase {
	private string $templates;
	private array $posts           = array();
	private array $reading_options = array();

	protected function setUp(): void {
		$wp_load = getenv( 'APPGPT_TEST_WP_LOAD' );
		if ( ! $wp_load ) {
			self::markTestSkipped( 'Set APPGPT_TEST_WP_LOAD to an isolated WordPress installation.' );
		}
		require_once $wp_load;
		self::assertTrue( defined( 'APPGPT_TEST_ENVIRONMENT' ) && APPGPT_TEST_ENVIRONMENT && 'local' === wp_get_environment_type() );
		self::assertTrue( ( Provider::active() )->available(), 'Activate a Rank Math version that supports the installed WordPress version.' );
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		wp_set_current_user( (int) $admins[0] );
		$this->templates = sys_get_temp_dir() . '/appgpt-test-' . bin2hex( random_bytes( 8 ) );
		mkdir( $this->templates );
	}

	protected function tearDown(): void {
		if ( ! isset( $this->templates ) ) {
			return;
		}
		foreach ( $this->reading_options as $name => $value ) {
			update_option( $name, $value );
		}
		foreach ( $this->posts as $id ) {
			wp_delete_post( $id, true );
		}
		foreach ( (array) glob( $this->templates . '/*.html' ) as $file ) {
			unlink( $file );
		}
		rmdir( $this->templates );
	}

	public function test_draft_first_creation_and_explicit_publish_deactivate(): void {
		$pages = $this->manager();
		self::assertNull( get_page_by_path( 'pricing', OBJECT, 'page' ) );
		self::assertInstanceOf( WP_Error::class, $pages->request( 'pricing', 'activate', '' ) );
		self::assertNull( get_page_by_path( 'pricing', OBJECT, 'page' ) );

		file_put_contents( $this->templates . '/pricing.html', '<!-- wp:paragraph --><p>Fixture</p><!-- /wp:paragraph -->' );
		$result = $pages->request( 'pricing', 'activate', '' );
		$post   = get_page_by_path( 'pricing', OBJECT, 'page' );
		if ( $post instanceof WP_Post ) {
			$this->posts[] = $post->ID;
		}
		self::assertTrue( $result );
		self::assertInstanceOf( WP_Post::class, $post );
		self::assertSame( 'draft', $post->post_status );
		self::assertNotEmpty( Provider::active()->read( $post->ID )['description'] );
		self::assertInstanceOf( WP_Error::class, $pages->request( 'pricing', 'publish', '' ) );

		$content = file_get_contents( dirname( __DIR__, 2 ) . '/templates/pages/pricing.html' );
		self::assertIsString( $content );
		wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_content' => wp_slash( $content ),
			)
		);
		self::assertTrue( $pages->request( 'pricing', 'publish', '' ) );
		self::assertSame( 'publish', get_post_status( $post->ID ) );
		$confirmation = $pages->request( 'pricing', 'deactivate', '' );
		self::assertIsArray( $confirmation );
		self::assertSame( 'publish', get_post_status( $post->ID ) );
		self::assertTrue( $pages->request( 'pricing', 'deactivate', $confirmation['confirmation'] ) );
		self::assertSame( 'draft', get_post_status( $post->ID ) );
		self::assertNull( $pages->active_definition( get_post( $post->ID ) ) );
	}

	public function test_page_from_the_root_moves_under_its_parent_and_answers_the_old_address(): void {
		self::assertNull( get_page_by_path( 'ai-models', OBJECT, 'page' ) );
		$id            = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => 'claude',
				'post_title'   => 'Claude fixture',
				'post_content' => 'Old text',
				'meta_input'   => array(
					'_appgpt_core_page'   => 'claude',
					'_appgpt_core_active' => '1',
				),
			)
		);
		$this->posts[] = $id;
		$pages         = $this->manager();
		foreach ( array( 'models', 'claude' ) as $key ) {
			file_put_contents( $this->templates . '/' . $key . '.html', '<!-- wp:paragraph --><p>Fixture</p><!-- /wp:paragraph -->' );
		}
		self::assertSame( $id, $pages->find( 'claude' )?->ID );
		$confirmation = $pages->request( 'claude', 'rebuild', '' );
		self::assertIsArray( $confirmation );
		self::assertInstanceOf( WP_Error::class, $pages->request( 'claude', 'rebuild', $confirmation['confirmation'] ) );
		self::assertSame( 'Old text', get_post( $id )->post_content );

		self::assertTrue( $pages->request( 'models', 'activate', '' ) );
		$models = $pages->find( 'models' );
		self::assertInstanceOf( WP_Post::class, $models );
		$this->posts[] = $models->ID;
		self::assertSame( 'ai-models', $models->post_name );

		$confirmation = $pages->request( 'claude', 'rebuild', '' );
		self::assertIsArray( $confirmation );
		self::assertTrue( $pages->request( 'claude', 'rebuild', $confirmation['confirmation'] ) );
		self::assertSame( 'ai-models/claude', get_page_uri( $id ) );
		self::assertSame( 'publish', get_post_status( $id ) );
		self::assertSame( get_permalink( $id ) . '?utm_source=a', ( new Moved( $pages ) )->target( '/claude/?utm_source=a' ) );
		self::assertSame( '', ( new Moved( $pages ) )->target( '/something/' ) );
	}

	public static function existing_routes(): array {
		return array(
			'terms'   => array( 'terms', 'terms' ),
			'contact' => array( 'contact', 'contact' ),
			'home'    => array( 'home', 'existing-home' ),
		);
	}

	#[DataProvider( 'existing_routes' )]
	public function test_adoption_requires_fresh_confirmation_and_preserves_prior_content( string $key, string $slug ): void {
		self::assertNull( get_page_by_path( $slug, OBJECT, 'page' ) );
		$id            = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => 'Existing page',
				'post_content' => 'Existing text',
			)
		);
		$this->posts[] = $id;
		if ( 'home' === $key ) {
			foreach ( array(
				'show_on_front' => 'page',
				'page_on_front' => $id,
			) as $name => $value ) {
				$this->reading_options[ $name ] = get_option( $name );
				update_option( $name, $value );
			}
		}
		$url   = get_permalink( $id );
		$pages = $this->manager();
		file_put_contents( $this->templates . '/' . $key . '.html', '<!-- wp:paragraph --><p>Replacement</p><!-- /wp:paragraph -->' );

		$confirmation = $pages->request( $key, 'activate', '' );
		self::assertIsArray( $confirmation );
		self::assertSame( 'Existing text', get_post( $id )->post_content );
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => 'Edited before confirmation',
			)
		);
		self::assertInstanceOf( WP_Error::class, $pages->request( $key, 'activate', $confirmation['confirmation'] ) );
		self::assertSame( 'Edited before confirmation', get_post( $id )->post_content );

		$confirmation = $pages->request( $key, 'activate', '' );
		self::assertIsArray( $confirmation );
		self::assertTrue( $pages->request( $key, 'activate', $confirmation['confirmation'] ) );
		self::assertStringContainsString( 'Replacement', get_post( $id )->post_content );
		self::assertSame( 'publish', get_post_status( $id ) );
		self::assertSame( $slug, get_post( $id )->post_name );
		self::assertSame( $url, get_permalink( $id ) );
		$revisions = wp_get_post_revisions( $id, array( 'check_enabled' => false ) );
		$snapshots = array_filter( $revisions, static fn ( WP_Post $revision ): bool => '1' === get_post_meta( $revision->ID, '_appgpt_core_saved_revision', true ) );
		self::assertCount( 1, $snapshots );
		self::assertSame( 'Edited before confirmation', reset( $snapshots )->post_content );
	}

	public function test_provider_graph_changes_only_for_an_active_managed_page(): void {
		$id            = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Schema fixture',
			)
		);
		$this->posts[] = $id;

		global $wp_query;
		$previous_query = $wp_query;
		$wp_query       = new WP_Query( array( 'page_id' => $id ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Isolated request fixture.
		$yoast          = 'Yoast SEO' === Provider::active()->label();
		$graph          = array(
			'WebPage' => array(
				'@id'   => get_permalink( $id ) . '#webpage',
				'@type' => 'WebPage',
			),
		);
		try {
			// phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Rank Math hook name.
			$before = $yoast ? array( 'WebPage' => array_replace( $graph['WebPage'], array( '@type' => apply_filters( 'wpseo_schema_webpage_type', 'WebPage' ) ) ) ) : apply_filters( 'rank_math/json_ld', $graph );
			self::assertSame( $graph, $before );
			update_post_meta( $id, Manager::KEY, 'about' );
			update_post_meta( $id, Manager::ACTIVE, '1' );
			// phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- Rank Math hook name.
			$after = $yoast ? array( 'WebPage' => array_replace( $graph['WebPage'], array( '@type' => apply_filters( 'wpseo_schema_webpage_type', 'WebPage' ) ) ) ) : apply_filters( 'rank_math/json_ld', $graph );
			self::assertContains( 'AboutPage', (array) $after['WebPage']['@type'] );
			self::assertSame( $before['WebPage']['@id'], $after['WebPage']['@id'] );
		} finally {
			$wp_query = $previous_query; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restore the original query.
		}
	}

	private function manager(): Manager {
		return new Manager( $this->templates, Provider::active(), new Settings() );
	}
}
