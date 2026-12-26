<?php

namespace AppGPT\Core\Seo;

final class Provider {
	public static function active(): Adapter {
		$yoast = new YoastAdapter();
		return $yoast->available() ? $yoast : new RankMathAdapter();
	}
}
