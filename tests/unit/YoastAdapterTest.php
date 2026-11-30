<?php
/**
 * Tests the metadata written for Yoast SEO Free.
 *
 * @package AppGPT\Core
 */

use AppGPT\Core\Seo\YoastAdapter;
use PHPUnit\Framework\TestCase;

final class YoastAdapterTest extends TestCase {
	public function test_literal_title_primary_keyword_robots_and_canonical(): void {
		$adapter = new YoastAdapter();
		$url     = 'https://example.test/pricing/';
		$meta    = $adapter->metadata(
			array(
				'title'       => '100% literal %%title%%',
				'description' => 'Description',
				'keywords'    => array( 'primary', 'secondary' ),
				'robots'      => array( 'noindex', 'nofollow' ),
				'canonical'   => $url,
			),
			$url,
			''
		);

		self::assertSame( '100&#37; literal &#37;&#37;title&#37;&#37;', $meta['_yoast_wpseo_title'] );
		self::assertSame( $meta['_yoast_wpseo_title'], $meta['_yoast_wpseo_opengraph-title'] );
		self::assertSame( 'Description', $meta['_yoast_wpseo_metadesc'] );
		self::assertSame( 'primary', $meta['_yoast_wpseo_focuskw'] );
		self::assertSame( '1', $meta['_yoast_wpseo_meta-robots-noindex'] );
		self::assertSame( '1', $meta['_yoast_wpseo_meta-robots-nofollow'] );
		self::assertSame( '', $meta['_yoast_wpseo_canonical'] );
	}
}
