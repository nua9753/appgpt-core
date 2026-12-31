<?php

use AppGPT\Core\Magazine\Article;
use AppGPT\Core\Pages\Landing;
use AppGPT\Core\Seo\Crumbs;
use PHPUnit\Framework\TestCase;

final class MagazineTest extends TestCase {
	protected function setUp(): void {
		$wp_load = getenv( 'APPGPT_TEST_WP_LOAD' );
		if ( ! $wp_load ) {
			self::markTestSkipped( 'Set APPGPT_TEST_WP_LOAD to an isolated WordPress installation.' );
		}
		require_once $wp_load;
	}

	private function article( string $content ): Article {
		$id = wp_insert_post(
			array(
				'post_status'  => 'publish',
				'post_title'   => 'Article fixture',
				'post_content' => $content,
			)
		);
		self::assertIsInt( $id );
		try {
			return new Article( get_post( $id ) );
		} finally {
			wp_delete_post( $id, true );
		}
	}

	public function test_article_is_split_at_its_own_headings(): void {
		$article = $this->article( '<p>شروع</p><h2>نور</h2><p>کنار پنجره</p><h3>شب</h3><p>چراغ</p><h2>لباس</h2><figure class="wp-block-table"><table><tbody><tr><td>کت</td></tr></tbody></table></figure>' );
		self::assertStringContainsString( 'شروع', $article->intro );
		self::assertSame( array( 'نور', 'لباس' ), array_column( $article->sections, 'name' ) );
		self::assertStringContainsString( '<h3>شب</h3>', $article->sections[0]['html'] );
		self::assertStringContainsString( 'tabindex="0"', $article->sections[1]['html'] );
	}

	public function test_table_cells_carry_their_column_name(): void {
		$head    = '<thead><tr><th>برنامه</th><th>زبان</th></tr></thead>';
		$article = $this->article( '<h2>جدول</h2><figure class="wp-block-table"><table>' . $head . '<tbody><tr><td>بدن فیت</td><td>فارسی</td></tr></tbody></table></figure><figure class="wp-block-table"><table>' . $head . '<tbody><tr><td colspan="2">یک خانه</td></tr></tbody></table></figure>' );
		self::assertStringContainsString( '<td data-label="زبان">فارسی</td>', $article->sections[0]['html'] );
		self::assertSame( 1, substr_count( $article->sections[0]['html'], 'is-labelled' ) );
	}

	public function test_article_without_second_level_uses_the_third(): void {
		$article = $this->article( '<p>شروع</p><h3>اول</h3><p>یک</p><h3>دوم</h3><p>دو</p>' );
		self::assertSame( array( 'h3', 'h3' ), array_column( $article->sections, 'tag' ) );
	}

	public function test_crumbs_keep_the_provider_order(): void {
		$home   = home_url( '/' );
		$crumbs = new Crumbs( '<span><span><a href="' . $home . '">خانه</a></span> » <span><a href="' . $home . 'tools/">ابزارها</a></span> » <span class="breadcrumb_last" aria-current="page">ساخت لوگو</span></span>' );
		self::assertSame( array( Crumbs::HOME, 'ابزارها' ), array_column( $crumbs->links, 'label' ) );
		self::assertSame( 'ساخت لوگو', $crumbs->current );
	}

	public function test_visible_questions_are_read_from_a_landing(): void {
		$html = (string) file_get_contents( dirname( __DIR__, 2 ) . '/templates/pages/ai-image.html' );
		self::assertGreaterThan( 5, count( Landing::questions( $html ) ) );
	}
}
