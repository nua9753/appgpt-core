<?php
/**
 * Brand, pricing, and policy settings.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Settings;

use AppGPT\Core\Pages\Wheel;
use WP_Error;

final class Settings {
	public const GROUPS = array( 'pricing', 'prices', 'brand', 'policy', 'trend', 'announce', 'wheel', 'magazine' );

	/**
	 * Return the editable field definitions.
	 *
	 * @return array<string, array{label: string, type: string, default: bool|int|string}>
	 */
	public function fields( string $group ): array {
		$fields = array();
		foreach ( $this->definitions( $group ) as $key => list( $label, $type, $default ) ) {
			$fields[ $key ] = compact( 'label', 'type', 'default' );
		}
		return $fields;
	}

	/** @return array<string, bool|int|string> */
	public function get( string $group ): array {
		$defaults = array_map( static fn ( array $field ): bool|int|string => $field['default'], $this->fields( $group ) );
		$stored   = get_option( 'appgpt_core_' . $group, array() );
		return is_array( $stored ) ? array_replace( $defaults, array_intersect_key( $stored, $defaults ) ) : $defaults;
	}

	/**
	 * @param array<string, mixed> $input Submitted field values.
	 * @return array<string, bool|int|string>|WP_Error
	 */
	public function save( string $group, array $input ): array|WP_Error {
		$fields = $this->fields( $group );
		if ( ! $fields || array_diff_key( $input, $fields ) ) {
			return new WP_Error( 'appgpt_settings', 'فیلد تنظیمات معتبر نیست.', array( 'status' => 400 ) );
		}

		$values = $this->get( $group );
		foreach ( $input as $key => $raw ) {
			$field = $fields[ $key ];
			$value = $this->sanitize( $raw, $field['type'] );
			if ( null === $value ) {
				return new WP_Error( 'appgpt_value', sprintf( 'مقدار «%s» معتبر نیست.', $field['label'] ), array( 'status' => 400 ) );
			}
			$values[ $key ] = $value;
		}

		if ( 'pricing' === $group ) {
			foreach ( array( 'message', 'image', 'video', 'song', 'months' ) as $unit ) {
				if ( $values[ $unit . '_min' ] > $values[ $unit . '_max' ] ) {
					return new WP_Error( 'appgpt_range', 'حداقل بازه باید کوچک‌تر یا مساوی حداکثر باشد.', array( 'status' => 400 ) );
				}
			}
			$maximum = 0;
			foreach ( array( 'message', 'image', 'video', 'song' ) as $unit ) {
				$maximum += (int) $values[ $unit . '_max' ] * (int) $values[ $unit . '_price' ];
			}
			if ( (int) $values['months_max'] > 120 || $maximum > 90000000000000 ) {
				return new WP_Error( 'appgpt_range', 'بازه‌ی مدت یا مجموع قیمت‌ها بیش از حد مجاز است.', array( 'status' => 400 ) );
			}
		}
		if ( 'announce' === $group && '' !== $values['start'] && '' !== $values['end'] && $values['start'] > $values['end'] ) {
			return new WP_Error( 'appgpt_range', 'تاریخ پایان باید بعد از شروع باشد.', array( 'status' => 400 ) );
		}
		if ( 'wheel' === $group && true === $values['enabled'] ) {
			$ready = 0;
			for ( $slot = 1; $slot <= Wheel::SLOTS; $slot++ ) {
				$ready += '' !== $values[ "p{$slot}_name" ] && '' !== $values[ "p{$slot}_code" ] && Wheel::BLANK !== $values[ "p{$slot}_icon" ] && $values[ "p{$slot}_chance" ] > 0 ? 1 : 0;
			}
			if ( $ready < 1 ) {
				return new WP_Error( 'appgpt_wheel', 'برای روشن کردن گردونه، دست‌کم یک جایزه باید نام، کد و شانس داشته باشد.', array( 'status' => 400 ) );
			}
		}
		$option = 'appgpt_core_' . $group;
		if ( ! update_option( $option, $values, false ) && $values !== $this->get( $group ) ) {
			return new WP_Error( 'appgpt_settings_write', 'ذخیره‌ی تنظیمات انجام نشد.', array( 'status' => 500 ) );
		}
		return $values;
	}

	private function sanitize( mixed $raw, string $type ): bool|int|string|null {
		if ( 'switch' === $type ) {
			return is_bool( $raw ) ? $raw : null;
		}
		if ( ! is_string( $raw ) && ! is_int( $raw ) ) {
			return null;
		}
		$text = trim( (string) $raw );
		if ( in_array( $type, array( 'number', 'positive', 'percent', 'optional-number' ), true ) ) {
			if ( '' === $text && 'optional-number' === $type ) {
				return '';
			}
			$digits = preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY );
			$text   = is_array( $digits ) ? strtr( $text, array_combine( $digits, str_split( '01234567890123456789' ) ) ) : $text;
			// Keep numeric options in a range that is safe for storage and calculation.
			if ( ! preg_match( '/^\d{1,9}$/D', $text ) ) {
				return null;
			}
			$value = (int) $text;
			return ( 'percent' === $type && $value > 100 ) || ( 'positive' === $type && 0 === $value ) ? null : $value;
		}
		if ( '' === $text ) {
			return in_array( $type, array( 'tone', 'where', 'prize' ), true ) ? null : '';
		}
		switch ( $type ) {
			case 'url':
				$url = esc_url_raw( $text, array( 'http', 'https' ) );
				return $url && in_array( wp_parse_url( $url, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) && wp_parse_url( $url, PHP_URL_HOST ) ? $url : null;
			case 'path':
				return preg_match( '#^/(?!/)[^\\\\\s<>]*$#D', $text ) ? $text : null;
			case 'email':
				return is_email( $text ) ? sanitize_email( $text ) : null;
			case 'date':
				$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $text );
				return $date && $date->format( 'Y-m-d' ) === $text ? $text : null;
			case 'textarea':
			case 'cards':
				return sanitize_textarea_field( $text );
			case 'color':
				$color = sanitize_hex_color( $text );
				return is_string( $color ) && '' !== $color ? strtolower( $color ) : null;
			case 'art':
				return in_array( $text, array( 'portrait', 'couple', 'yalda', 'product' ), true ) ? $text : null;
			case 'link':
				return $this->sanitize( $text, str_starts_with( $text, '/' ) ? 'path' : 'url' );
			case 'tone':
				return in_array( $text, array( 'ink', 'red', 'teal', 'yellow' ), true ) ? $text : null;
			case 'where':
				return in_array( $text, array( 'all', 'landings', 'blog' ), true ) ? $text : null;
			case 'prize':
				return in_array( $text, Wheel::ICONS, true ) ? $text : null;
			case 'enamad':
				return Enamad::sanitize( $text );
			default:
				return sanitize_text_field( $text );
		}
	}

	/** @return array<string, array{string, string, bool|int|string}> */
	private function definitions( string $group ): array {
		if ( 'pricing' === $group ) {
			$fields = array();
			foreach ( array(
				'message' => array( 'پیام', 2700, 3000 ),
				'image'   => array( 'تصویر', 18900, 500 ),
				'video'   => array( 'ویدیوی ۸ ثانیه', 162000, 10 ),
				'song'    => array( 'آهنگ', 27000, 20 ),
			) as $key => list( $label, $price, $max ) ) {
				$fields[ $key . '_price' ] = array( "قیمت هر $label (تومان)", 'number', $price );
				$fields[ $key . '_min' ]   = array( "حداقل $label", 'number', 0 );
				$fields[ $key . '_max' ]   = array( "حداکثر $label", 'number', $max );
			}
			$fields['vat']        = array( 'مالیات بر ارزش افزوده (درصد)', 'percent', 10 );
			$fields['months_min'] = array( 'حداقل مدت (ماه)', 'positive', 1 );
			$fields['months_max'] = array( 'حداکثر مدت (ماه)', 'positive', 6 );
			foreach ( array(
				'zerang' => array( 'زرنگ', 10, 1215000, false ),
				'zebel'  => array( 'زبل', 15, 2317500, true ),
				'zirak'  => array( 'زیرک', 20, 4752000, false ),
			) as $key => list( $label, $discount, $price, $featured ) ) {
				$fields[ $key . '_price' ]    = array( "قیمت بسته‌ی $label (تومان)", 'number', $price );
				$fields[ $key . '_discount' ] = array( "تخفیف بسته‌ی $label (درصد)", 'percent', $discount );
				$fields[ $key . '_days' ]     = array( "اعتبار بسته‌ی $label (روز)", 'positive', 30 );
				$fields[ $key . '_contents' ] = array( "محتوای بسته‌ی $label", 'textarea', 'zirak' === $key ? '۲۰۰ تصویر، ۵ ویدیو، ۳۰ آهنگ، ۲۰۰ پیام' : '' );
				$fields[ $key . '_featured' ] = array( "بسته‌ی پیشنهادی $label", 'switch', $featured );
			}
			$fields['checkout_custom'] = array( 'الگوی نشانی پرداخت بسته‌ی دلخواه', 'path', '' );
			$fields['checkout_bundle'] = array( 'الگوی نشانی پرداخت بسته‌ی آماده', 'path', '' );
			$fields['payment_abroad']  = array( 'پاسخ پرداخت از خارج ایران', 'textarea', '' );
			return $fields;
		}
		if ( 'prices' === $group ) {
			return array(
				'message' => array( 'هر پیام (تومان)', 'positive', 608 ),
				'image'   => array( 'هر عکس (تومان)', 'positive', 10307 ),
				'video'   => array( 'هر ویدیوی ۸ ثانیه‌ای (تومان)', 'positive', 462000 ),
				'song'    => array( 'هر آهنگ (تومان)', 'positive', 46200 ),
				'podcast' => array( 'هر دقیقه پادکست (تومان)', 'positive', 2426 ),
			);
		}
		if ( 'magazine' === $group ) {
			return array(
				'enabled'   => array( 'طرح تازه‌ی بلاگ و اخبار روشن باشد', 'switch', false ),
				'questions' => array( 'سؤال‌های آماده‌ی پایان مقاله (هر سؤال یک خط)', 'textarea', "این مطلب را ساده‌تر توضیح بده.\nیک نمونه‌ی واقعی و قدم به قدم بگو.\nاز کجا شروع کنم؟" ),
			);
		}
		if ( 'brand' === $group ) {
			return array(
				'logo_light'          => array( 'نشانی لوگوی تم روشن', 'url', '' ),
				'logo_dark'           => array( 'نشانی لوگوی تم تیره', 'url', '' ),
				'tagline'             => array( 'شعار برند', 'text', '' ),
				'legal_name'          => array( 'نام حقوقی', 'text', '' ),
				'national_id'         => array( 'شناسه‌ی ملی', 'text', '' ),
				'address'             => array( 'آدرس', 'textarea', '' ),
				'map_url'             => array( 'پیوند نقشه', 'url', '' ),
				'enamad'              => array( 'کد HTML اینماد', 'enamad', '' ),
				'support_in_app'      => array( 'مسیر پشتیبانی داخل اپ', 'path', '' ),
				'support_email'       => array( 'ایمیل پشتیبانی', 'email', '' ),
				'support_phone'       => array( 'تلفن پشتیبانی', 'text', '' ),
				'telegram'            => array( 'تلگرام', 'url', '' ),
				'bale'                => array( 'بله', 'url', '' ),
				'eitaa'               => array( 'ایتا', 'url', '' ),
				'support_hours'       => array( 'ساعت کاری پشتیبانی', 'text', '' ),
				'response_time'       => array( 'نمایش جمله‌ی «معمولاً کمتر از یک ساعت جواب می‌دهیم»', 'switch', false ),
				'bazaar_url'          => array( 'پیوند کافه‌بازار', 'url', '' ),
				'bazaar_rating'       => array( 'امتیاز تأییدشده‌ی کافه‌بازار (۱ تا ۵)', 'text', '' ),
				'bazaar_rating_count' => array( 'تعداد امتیازهای تأییدشده‌ی کافه‌بازار', 'optional-number', '' ),
				'myket_url'           => array( 'پیوند مایکت', 'url', '' ),
				'apk_url'             => array( 'پیوند فایل APK', 'url', '' ),
				'apk_version'         => array( 'نسخه‌ی APK', 'text', '' ),
				'apk_size'            => array( 'حجم APK', 'text', '' ),
				'apk_date'            => array( 'تاریخ APK (YYYY-MM-DD)', 'date', '' ),
				'social_profiles'     => array( 'شبکه‌های اجتماعی (هر نشانی یک خط)', 'textarea', '' ),
				'teaser_url'          => array( 'نشانی ویدیوی تیزر', 'url', '' ),
				'teaser_poster'       => array( 'نشانی کاور تیزر', 'url', '' ),
				'teaser_date'         => array( 'تاریخ انتشار تیزر (YYYY-MM-DD)', 'date', '' ),
				'home_examples'       => array( 'نمونه‌های صفحه‌ی اصلی، هر خط نشانی تصویر | متن جایگزین | عنوان | پرامپت', 'textarea', '' ),
				'screenshot_url'      => array( 'نشانی تصویر واقعی اپ', 'url', '' ),
				'free_chat'           => array( 'تعریف و سقف چت رایگان', 'textarea', '' ),
				'story'               => array( 'داستان و مأموریت', 'textarea', '' ),
				'team'                => array( 'معرفی تیم', 'textarea', '' ),
				'founding_date'       => array( 'تاریخ شروع (YYYY-MM-DD)', 'date', '' ),
				'template_count'      => array( 'تعداد قالب‌ها', 'optional-number', 1513 ),
				'analytics'           => array( 'ابزارهای آمار و کوکی فعال', 'textarea', '' ),
				'data_retention'      => array( 'مدت نگهداری داده‌ها', 'textarea', '' ),
				'privacy_security'    => array( 'توضیح تأییدشده‌ی امنیت و نگهداری داده‌ها', 'textarea', '' ),
				'privacy_contact'     => array( 'ایمیل حریم خصوصی', 'email', '' ),
				'news_category'       => array( 'نامک دسته‌ی خبر در وردپرس', 'text', '' ),
			);
		}
		if ( 'policy' === $group ) {
			return array(
				'system_error'  => array( 'خطای سیستم', 'textarea', 'اگر درخواستی به‌خاطر خطا یا قطعی سمت ما نیمه‌کاره ماند یا نتیجه‌ای نداشت، اعتبارش خودکار یا با یک پیام به پشتیبانی برمی‌گردد. ناراضی بودن از کیفیت یک خروجی سالم، خطای سیستم حساب نمی‌شود.' ),
				'unused_credit' => array( 'اعتبار استفاده‌نشده', 'textarea', 'اگر از خرید پشیمان شدید یا سرویس مشکلی داشت که حل نشد، می‌توانید درخواست بازپرداخت بدهید. فقط اعتبار مصرف‌نشده برمی‌گردد و مبلغ به همان کارتی واریز می‌شود که با آن پرداخت کرده‌اید.' ),
				'app_stores'    => array( 'خرید از کافه‌بازار و مایکت', 'textarea', 'بازپرداخت طبق قوانین همان فروشگاه و به کیف پول همان‌جا انجام می‌شود.' ),
				'abuse'         => array( 'سوءاستفاده', 'textarea', 'اگر درخواستی را سوءاستفاده یا تلاش برای دور زدن این قوانین تشخیص دهیم، می‌توانیم آن را نپذیریم.' ),
				'refund_window' => array( 'مهلت درخواست بازپرداخت', 'text', '' ),
				'payout_time'   => array( 'زمان واریز', 'text', '' ),
			);
		}
		if ( 'trend' === $group ) {
			// The seasonal box on /ai-image. Defaults reproduce the approved Yalda design.
			return array(
				'enabled'    => array( 'نمایش باکس ترند', 'switch', true ),
				'chip'       => array( 'برچسب ترند در بالای صفحه', 'text', 'عکس یلدایی' ),
				'title'      => array( 'تیتر باکس (H2)', 'text', 'عکس یلدایی با هوش مصنوعی' ),
				'text'       => array( 'متن باکس', 'textarea', 'عکس خودتان را بدهید و کنار انار و هندوانه و کرسی، عکس شب یلدا بگیرید؛ برای خودتان، بچه‌ها یا کل خانواده.' ),
				'date'       => array( 'تاریخ مناسبت', 'date', '2026-12-21' ),
				'date_note'  => array( 'متن کنار شمارش معکوس', 'text', 'روز تا شب یلدا، ۳۰ آذر' ),
				'date_today' => array( 'متن روز مناسبت', 'text', 'شب یلداست' ),
				'hide_after' => array( 'پنهان شدن باکس بعد از تاریخ', 'switch', false ),
				'bg'         => array( 'رنگ زمینه', 'color', '#b3122e' ),
				'bg_to'      => array( 'رنگ دوم زمینه (گرادیان)', 'color', '#b3122e' ),
				'color'      => array( 'رنگ متن', 'color', '#ffffff' ),
				'accent'     => array( 'رنگ تأکید (شمارنده و پیکان‌ها)', 'color', '#ffffff' ),
				'image'      => array( 'تصویر زمینه', 'url', '' ),
				'art'        => array( 'تصویرسازی پیش‌فرض کارت‌ها', 'art', 'yalda' ),
				'cards'      => array(
					'کارت‌ها',
					'cards',
					"کودک کنار سفره‌ی یلدا | کودک با لباس قرمز کنار سفره‌ی یلدا با انار و فانوس، نور گرم |  | #f6d2a2 | #b3122e | yalda\n"
					. "زوج زیر کرسی | زوج خندان زیر کرسی شب یلدا با هندوانه و انار، نور گرم شمع |  | #f2c48d | #7a0f22 | couple\n"
					. "پرتره با انار و شمع | پرتره‌ی من با انار و شمع روشن، رنگ‌های گرم، نمای نزدیک |  | #fbe6c4 | #9c2a1c | portrait\n"
					. 'عکس خانوادگی یلدا | عکس خانوادگی کنار سفره‌ی یلدا با دیوان حافظ، نور گرم |  | #f9dcb8 | #5c1020 | yalda',
				),
			);
		}
		if ( 'announce' === $group ) {
			return array(
				'enabled' => array( 'نمایش اعلان', 'switch', false ),
				'text'    => array( 'متن اعلان', 'text', '' ),
				'button'  => array( 'متن دکمه', 'text', '' ),
				'href'    => array( 'لینک دکمه', 'link', '' ),
				'tone'    => array( 'رنگ', 'tone', 'ink' ),
				'start'   => array( 'شروع', 'date', '' ),
				'end'     => array( 'پایان', 'date', '' ),
				'timer'   => array( 'نمایش روزهای باقی‌مانده تا پایان', 'switch', false ),
				'where'   => array( 'کجا نشان داده شود', 'where', 'all' ),
			);
		}
		if ( 'wheel' === $group ) {
			$fields = array(
				'enabled' => array( 'گردونه روشن', 'switch', false ),
				'end'     => array( 'پایان کمپین', 'date', '' ),
				'days'    => array( 'هر نفر بعد از چند روز دوباره بچرخاند', 'positive', 30 ),
				'retry'   => array( 'بعد از پوچ، چند روز بعد دوباره بچرخاند', 'positive', 1 ),
				'href'    => array( 'لینک دکمه‌ی «استفاده از جایزه»', 'link', '/chat/pricing' ),
				'howto'   => array( 'راهنمای استفاده از کد', 'textarea', 'کد را در صفحه شارژ کیف پول، بخش «کد تخفیف دارید؟» بزنید.' ),
				'rules'   => array( 'قانون‌ها', 'textarea', '' ),
			);
			// Codes start empty: a prize shows on the wheel only after its code is set.
			foreach ( array(
				array( '1 عکس', 'photo', 40 ),
				array( 'شارژ کیف پول', 'wallet', 8 ),
				array( '5 عکس', 'photos', 10 ),
				array( '20 عکس', 'album', 2 ),
				array( 'پوچ', 'none', 40 ),
				array( '', 'photo', 0 ),
			) as $index => list( $name, $icon, $chance ) ) {
				$slot                        = $index + 1;
				$fields[ "p{$slot}_name" ]   = array( "نام جایزه‌ی $slot", 'text', $name );
				$fields[ "p{$slot}_icon" ]   = array( "شکل جایزه‌ی $slot", 'prize', $icon );
				$fields[ "p{$slot}_code" ]   = array( "کد تخفیف جایزه‌ی $slot", 'text', '' );
				$fields[ "p{$slot}_chance" ] = array( "شانس جایزه‌ی $slot", 'number', $chance );
				$fields[ "p{$slot}_limit" ]  = array( "سقف جایزه‌ی $slot", 'optional-number', '' );
			}
			return $fields;
		}
		return array();
	}
}
