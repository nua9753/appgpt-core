<?php
/**
 * Literal Rank Math metadata and optional values.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Seo\RankMathAdapter;
use PHPUnit\Framework\TestCase;

final class RankMathTest extends TestCase {
	public function test_literal_metadata_and_self_referencing_canonical(): void {
		$url   = 'https://example.test/pricing';
		$image = 'https://example.test/uploads/pricing.webp';
		$meta  = ( new RankMathAdapter() )->metadata(
			array(
				'title'       => 'خرید اشتراک هوش مصنوعی | قیمت بسته‌ی دلخواه - اپ جی‌پی‌تی',
				'description' => 'متن توضیحات',
				'keywords'    => array( 'خرید اشتراک هوش مصنوعی', 'اشتراک هوش مصنوعی' ),
				'canonical'   => $url,
			),
			$url,
			$image
		);
		self::assertSame( 'خرید اشتراک هوش مصنوعی | قیمت بسته‌ی دلخواه - اپ جی‌پی‌تی', $meta['rank_math_title'] );
		self::assertSame( $meta['rank_math_title'], $meta['rank_math_facebook_title'] );
		self::assertSame( 'متن توضیحات', $meta['rank_math_facebook_description'] );
		self::assertSame( 'خرید اشتراک هوش مصنوعی, اشتراک هوش مصنوعی', $meta['rank_math_focus_keyword'] );
		self::assertSame( array( 'index', 'follow' ), $meta['rank_math_robots'] );
		self::assertSame( '', $meta['rank_math_canonical_url'] );
		self::assertSame( $image, $meta['rank_math_facebook_image'] );
	}

	public function test_missing_optional_values_do_not_replace_existing_meta(): void {
		$meta = ( new RankMathAdapter() )->metadata(
			array(
				'title'       => 'صفحه',
				'description' => '',
				'keywords'    => array(),
				'robots'      => array( 'noindex', 'follow' ),
				'canonical'   => 'https://example.test/canonical',
			),
			'https://example.test/page',
			''
		);
		self::assertSame( 'https://example.test/canonical', $meta['rank_math_canonical_url'] );
		self::assertSame( array( 'noindex', 'follow' ), $meta['rank_math_robots'] );
		self::assertArrayNotHasKey( 'rank_math_description', $meta );
		self::assertArrayNotHasKey( 'rank_math_facebook_description', $meta );
		self::assertArrayNotHasKey( 'rank_math_focus_keyword', $meta );
		self::assertArrayNotHasKey( 'rank_math_facebook_image', $meta );
	}
}
