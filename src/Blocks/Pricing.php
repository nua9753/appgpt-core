<?php
/**
 * Shared calculation and display conventions for pricing blocks.
 *
 * @package AppGPT\Core
 */

namespace AppGPT\Core\Blocks;

final class Pricing {
	public const UNITS   = array(
		'message' => 'پیام',
		'image'   => 'تصویر',
		'video'   => 'ویدیوی ۸ ثانیه',
		'song'    => 'آهنگ',
	);
	public const BUNDLES = array(
		'zerang' => 'زرنگ',
		'zebel'  => 'زبل',
		'zirak'  => 'زیرک',
	);

	/** @param array<string, int> $quantities Selected quantities.
	 * @param array<string, bool|int|string> $settings Pricing settings.
	 * @return array{net: int, tax: int, total: int}
	 */
	public static function totals( array $quantities, array $settings ): array {
		$net = 0;
		foreach ( array_keys( self::UNITS ) as $unit ) {
			$net += ( $quantities[ $unit ] ?? 0 ) * (int) $settings[ $unit . '_price' ];
		}
		$tax = intdiv( $net * (int) $settings['vat'] + 50, 100 );
		return array(
			'net'   => $net,
			'tax'   => $tax,
			'total' => $net + $tax,
		);
	}

	public static function end_date( \DateTimeImmutable $start, int $months ): \DateTimeImmutable {
		if ( class_exists( \IntlCalendar::class ) ) {
			$calendar = \IntlCalendar::createInstance( $start->getTimezone(), 'fa_IR@calendar=persian' );
			if ( $calendar->setTime( (float) $start->getTimestamp() * 1000 ) && $calendar->add( \IntlCalendar::FIELD_MONTH, $months ) ) {
				$timestamp = $calendar->getTime();
				return $start->setTimestamp( (int) ( $timestamp / 1000 ) );
			}
		}
		$target = $start->modify( 'first day of this month' )->modify( '+' . $months . ' months' );
		return $target->setDate( (int) $target->format( 'Y' ), (int) $target->format( 'm' ), min( (int) $start->format( 'j' ), (int) $target->format( 't' ) ) );
	}
}
