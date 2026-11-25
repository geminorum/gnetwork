<?php namespace geminorum\gNetwork\Core;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

class Date extends Base
{

	// [Online Unix timestamp converter](https://coderstoolbox.net/unixtimestamp/)
	// [Carbon - A simple PHP API extension for DateTime.](http://carbon.nesbot.com/)
	// https://github.com/sinasalek/multi-calendar-date-time
	// [Easier Date/Time in Laravel and PHP with Carbon | Scotch](https://scotch.io/tutorials/easier-datetime-in-laravel-and-php-with-carbon)

	const MINUTE_IN_SECONDS = 60;       //                 60
	const   HOUR_IN_SECONDS = 3600;     //            60 * 60
	const    DAY_IN_SECONDS = 86400;    //       24 * 60 * 60
	const   WEEK_IN_SECONDS = 604800;   //   7 * 24 * 60 * 60
	const  MONTH_IN_SECONDS = 2592000;  //  30 * 24 * 60 * 60
	const   YEAR_IN_SECONDS = 31536000; // 365 * 24 * 60 * 60

	const MYSQL_FORMAT = 'Y-m-d H:i:s';
	const MYSQL_EMPTY  = '0000-00-00 00:00:00';
	const POT_EMPTY    = 'YEAR-MO-DA HO:MI+ZONE';

	/**
	 * Retrieves the date, in localized format.
	 * NOTE: wrapper for `wp_date()` with timezone string.
	 *
	 * This is a newer function, intended to replace `date_i18n()` without
	 * legacy quirks in it. Unlike `date_i18n()`, this function accepts a true
	 * `UNIX` timestamp, not summed with timezone offset.
	 *
	 * @see https://make.wordpress.org/core/2019/09/23/date-time-improvements-wp-5-3/
	 *
	 * @param string $format
	 * @param mixed $datetime
	 * @param string $timezone_string
	 * @return string
	 */
	public static function get(
		string  $format,
		mixed   $datetime        = NULL,
		?string $timezone_string = NULL,
	): string {

		return \wp_date(
			$format,
			self::timestamp( $datetime, $timezone_string, NULL ),
			$timezone_string ? new \DateTimeZone( $timezone_string ) : NULL,
		);
	}

	/**
	 * Retrieves the date in localized format, based on a sum of `UNIX`
	 * timestamp and timezone offset in seconds.
	 * NOTE: wrapper for `date_i18n()`
	 *
	 * @param string $format
	 * @param int|false $timestamp_with_offset
	 * @param bool $gmt
	 * @return string
	 */
	public static function get_Legacy(
		string    $format,
		int|false $timestamp_with_offset = FALSE,
		bool      $gmt                   = FALSE,
	): string {

		return \date_i18n(
			$format,
			$timestamp_with_offset,
			$gmt,
		);
	}

	/**
	 * Retrieves the date, by given calendar in localized format.
	 * NOTE: fallback in case `gPersianDate` not activated.
	 *
	 * @param string $format
	 * @param mixed $input
	 * @param string $calendar_type
	 * @param string $timezone_string
	 * @param string $locale
	 * @return false|string
	 */
	public static function formatByCalendar(
		?string $format          = NULL,
		mixed   $input           = NULL,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
		?string $locale          = NULL,
	): false|string {

		$format        ??= 'm/d/Y';
		$calendar_type ??= L10n::calendar( $locale );

		if ( 'gregorian' === $calendar_type ) {

			if ( is_a( $input, 'DateTimeInterface', TRUE ) )
				$datetime = $input;

			else
				$datetime = date_create(
					$input ?? 'now',
					new \DateTimeZone( $timezone_string ?? self::currentTimeZone() ),
				);

			return $datetime ? $datetime->format( $format ) : FALSE;
		}

		if ( ! extension_loaded( 'intl' ) )
			return self::get(
				$format,
				$input,
				$timezone_string,
			);

		return self::formatByIntl(
			self::convertFormatPHPtoISO( $format ),
			$input,
			$calendar_type,
			$timezone_string,
			$locale,
		);
	}

	/**
	 * Parses a time string according to a specified format.
	 * @ref https://www.php.net/manual/en/datetimeimmutable.createfromformat.php
	 *
	 * @param string $datetime_string
	 * @param string $format
	 * @param string $timezone_string
	 * @return false|object
	 */
	public static function getObject(
		string  $datetime_string,
		?string $format          = NULL,
		?string $timezone_string = NULL,
	): false|object {

		$timezone = new \DateTimeZone( $timezone_string ?? self::currentTimeZone() );

		if ( is_null( $datetime_string ) || 'now' === strtolower( trim( (string) $datetime_string ) ) )
			$datetime = new \DateTimeImmutable( 'now', $timezone );

		else
			$datetime = \date_create_immutable_from_format(
				$format ?? static::MYSQL_FORMAT,
				$datetime_string,
				$timezone,
			);

		if ( FALSE === $datetime )
			return FALSE;

		return $datetime->setTimezone( $timezone );
	}

	/**
	 * Retrieves the timezone of the site as a string.
	 * NOTE: returns PHP timezone name or a `±HH:MM` offset.
	 *
	 * @example
     *  - 'Europe/Rome'
     *  - 'America/North_Dakota/New_Salem'
     *  - 'UTC'
     *  - '-06:30'
     *  - '+00:00'
     *  - '+08:45'
	 *
	 * @return string
	 */
	public static function currentTimeZone(): string
	{
		if ( function_exists( 'wp_timezone_string' ) )
			return wp_timezone_string(); // @since WP 5.3

		if ( $timezone = get_option( 'timezone_string' ) )
			return $timezone;

		return self::fromOffset( get_option( 'gmt_offset', '0' ) );
	}

	/**
	 * Retrieves the timezone from offset as a string.
	 * @source `wp_timezone_string()`
	 *
	 * @param float $offset
	 * @return string
	 */
	public static function fromOffset( int|float $offset ): string
	{
		$offset  = (float) $offset;
		$hours   = (int) $offset;
		$minutes = ( $offset - $hours );

		$sign     = $offset < 0 ? '-' : '+';
		$abs_hour = abs( $hours );
		$abs_mins = abs( $minutes * 60 );

		return sprintf( '%s%02d:%02d', $sign, $abs_hour, $abs_mins );
	}

	// @REF: https://stackoverflow.com/a/2524710
	public static function isTimestamp( mixed $string ): bool
	{
		return is_numeric( $string ) && (int) $string == $string;
	}

	/**
	 * Checks if a string is a valid datetime.
	 * @source https://wpartisan.me/tutorials/php-validate-check-dates
	 *
	 * @param string $datetime_string
	 * @param string $target_format
	 * @param string $timezone_string
	 * @return bool
	 */
	public static function check(
		string  $datetime_string,
		string  $target_format   = 'Y-m-d',
		?string $timezone_string = NULL,
	): bool {

		if ( self::empty( $datetime_string ) )
			return FALSE;

		$datetime = \DateTime::createFromFormat(
			$target_format,
			$datetime_string,
			new \DateTimeZone( $timezone_string ?? self::currentTimeZone() )
		);

		return $datetime
			&& \DateTime::getLastErrors()['warning_count'] == 0
			&& \DateTime::getLastErrors()['error_count'] == 0;
	}

	/**
	 * Validates a string as a date in the format.
	 *
	 * @param string $datetime_string
	 * @param string $target_format
	 * @param string $timezone_string
	 * @return bool
	 */
	public static function isInFormat(
		string  $datetime_string,
		string  $target_format   = 'Y-m-d',
		?string $timezone_string = NULL,
	): bool {
		if ( self::empty( $datetime_string ) )
			return FALSE;

		$datetime = \DateTime::createFromFormat(
			$target_format,
			$datetime_string,
			new \DateTimeZone( $timezone_string ?? self::currentTimeZone() )
		);

		return $datetime
			&& $datetime->format( $target_format ) === $datetime_string;
	}

	// @REF: https://stackoverflow.com/a/19680778
	public static function secondsToTimeString( int $seconds ): string
	{
		$from = new \DateTime( '@0' );
		$to   = new \DateTime( "@$seconds" );

		return $from->diff( $to )->format( '%a days, %h hours, %i minutes and %s seconds' );
	}

	/**
	 * Calculates date Frequency.
	 * @source https://github.com/tkav/php-date-frequency/
	 * @example `Date::nextOccurrence( '08-05-2018', '3', 'months' )`
	 * @example `Date::nextOccurrence( '08-05-2018', '3', 'months', 'third wednesday' )`
	 *
	 * @param mixed $date
	 * @param int $times
	 * @param string $interval
	 * @param string $preference
	 * @param string $format
	 * @return string
	 */
	public static function nextOccurrence(
		mixed   $date,
		int     $times,
		string  $interval,
		string  $preference = 'none',
		?string $format     = NULL,
	): string {

		$datetime = new \DateTime( $date );
		$datetime->modify( '+ '.$times.' '.$interval );

		if ( $preference <> 'none' ) {
			$datetime->format( 'm' );
			$datetime->modify( $preference.' of this month' );
		}

		return $datetime->format( $format ?? static::MYSQL_FORMAT );
	}

	public static function monthFirstAndLast(
		int|string $year,
		int|string $month,
		?string $format        = NULL,
		?string $calendar_type = NULL,
	): array {

		$start = new \DateTime( $year.'-'.$month.'-01 00:00:00' );
		$end   = $start->modify( '+1 month -1 day -1 minute' );

		return [
			$start->format( $format ?? static::MYSQL_FORMAT ),
			$end->format( $format ?? static::MYSQL_FORMAT ),
		];
	}

	public static function daysInMonth(
		int|string $month,
		int|string $year,
		?string $calendar_type = NULL,
	): int {

		// @source: https://www.php.net/manual/en/function.cal-days-in-month.php#38666
		// return $month == 2 ? ( $year % 4 ? 28 : ( $year % 100 ? 29 : ( $year % 400 ? 28 : 29 ) ) ) : ( ( $month - 1 ) % 7 % 2 ? 30 : 31 );

		return cal_days_in_month( 0, (int) $month, (int) $year ); // `CAL_GREGORIAN`
	}

	/**
	 * Gets First and Last Day of Week by Week Number.
	 *
	 * The problem I've run into is that “first day of the week” is subjective.
	 * Some people believe the first day of the week is “Monday” while others
	 * believe the first day of the week is “Sunday”. `ISO-8601` specifies the
	 * first day of the week as “Monday”. Whereas, most western calendars
	 * display Sunday as the first day of the week and Saturday as the last
	 * day of the week.
	 *
	 * @source https://dev.to/jeremysawesome/php-get-first-and-last-day-of-week-by-week-number-3pcd
	 * @source https://jeremysawesome.com/2019/08/12/php-get-first-and-last-day-of-week-by-week-number/
	 *
	 * @param int $year
	 * @param int $week
	 * @param string $format
	 * @param string $calendar_type
	 * @return array
	 */
	public static function weekFirstAndLast(
		int     $year,
		int     $week,
		?string $format        = NULL,
		?string $calendar_type = NULL,
	): array {

		// We need to specify 'today' otherwise `datetime`
		// constructor uses 'now' which includes current time.
		$today = new \DateTime( 'today' );

		return [
			$today->setISODate( $year, $week, 0 )->format( $format ?? static::MYSQL_FORMAT ),
			$today->setISODate( $year, $week, 6 )->format( $format ?? static::MYSQL_FORMAT ),
		];
	}

	public static function makeFromInput(
		mixed   $input,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
		mixed   $fallback        = '',
	): string {

		if ( empty( $input ) )
			return $fallback;

		// FIXME: needs sanity checks
		$parts = explode( '/', Number::translate( (string) $input ) );

		return self::make(
			0,                      // hour
			0,                      // minute
			0,                      // second
			(int) $parts[1] ?? 0,   // month
			(int) $parts[2] ?? 0,   // day
			(int) $parts[0] ?? 0,   // year
			$calendar_type,
			$timezone_string,
		);
	}

	public static function makeMySQLFromArray(
		array   $input    = [],
		?string $format   = NULL,
		mixed   $fallback = '',
	): string {

		$parts = self::parsed( [
			'year'     => 1,
			'month'    => 1,
			'day'      => 1,
			'hour'     => 0,
			'minute'   => 0,
			'second'   => 0,
			'calendar' => NULL,
			'timezone' => NULL,
		], $input );

		$timestamp = self::make(
			(int) $parts['hour'],
			(int) $parts['minute'],
			(int) $parts['second'],
			(int) $parts['month'],
			(int) $parts['day'],
			(int) $parts['year'],
			$parts['calendar'],
			$parts['timezone'],
		);

		return $timestamp
			? date( $format ?? static::MYSQL_FORMAT, $timestamp )
			: $fallback;
	}

	public static function makeMySQLFromInput(
		string  $input,
		?string $format        = NULL,
		?string $calendar_type = NULL,
		?string $timezone      = NULL,
		mixed   $fallback      = '',
	) {
		if ( empty( $input ) )
			return $fallback;

		if ( ! $datetime = date( $format ?? static::MYSQL_FORMAT, self::makeFromInput( $input, $calendar_type, $timezone ) ) )
			return $fallback;

		return $datetime;
	}

	/**
	 * Calculates the decade of a given date.
	 * FIXME: apply `$calendar`
	 * FIXME: avoid using `wp_date()`
	 * @ref: https://stackoverflow.com/questions/15877971/calculating-the-end-of-a-decade
	 *
	 * @param mixed $datetime
	 * @param string $calendar_type
	 * @param string $timezone_string
	 * @param bool $extended
	 * @return string|array
	 */
	public static function calculateDecade( $datetime, $calendar_type = NULL, $timezone_string = NULL, $extended = FALSE )
	{
		if ( empty( $datetime ) )
			return FALSE;

		$year  = Number::translate( self::get( 'Y', $datetime, $timezone_string ) );
		$start = $year - ( $year % 10 ) - ( $year % 10 ? 0 : 10 );
		$end   = $year - ( $year % 10 ) + ( $year % 10 ? 10 : 0 );

		return $extended ? [
			'year'  => $year,
			'start' => $start,
			'end'   => $end,
		] : $start;
	}

	public static function calculateAge(
		mixed   $datetime_string,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
	): false|array {

		if ( empty( $datetime_string ) )
			return FALSE;

		$timezone = new \DateTimeZone( $timezone_string ?? self::currentTimeZone() );
		$birthday = new \DateTime( $datetime_string, $timezone );
		$now      = new \DateTime( 'now', $timezone );
		$diff     = $now->diff( $birthday );

		return [
			'month' => $diff->format( '%m' ),
			'day'   => $diff->format( '%d' ),
			'year'  => $diff->format( '%y' ),
		];
	}

	public static function isUnderAged(
		mixed   $datetime_string,
		int     $age_of_majority = 18,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
	): bool {

		if ( empty( $datetime_string ) )
			return FALSE;

		$timezone = new \DateTimeZone( $timezone_string ?? self::currentTimeZone() );
		$birthday = new \DateTime( $datetime_string, $timezone );
		$now      = new \DateTime( sprintf( '-%s years', $age_of_majority ), $timezone );
		$diff     = $now->diff( $birthday );

		return ! $diff->invert;
	}

	public static function make(
		int $hour,
		int $minute,
		int $second,
		int $month,
		int $day,
		int $year,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
	): false|string {

		$time = $year.'-'.sprintf( '%02d', $month ).'-'.sprintf( '%02d', $day ).' ';
		$time.= sprintf( '%02d', $hour ).':'.sprintf( '%02d', $minute ).':'.sprintf( '%02d', $second );

		try {

			$datetime = new \DateTime(
				$time,
				new \DateTimeZone( $timezone_string ?? self::currentTimeZone() )
			);

			return $datetime->format( 'U' );

		} catch ( \Exception $e ) {

			self::_log( 'Exception: `Date::make()` :: '.$e->getMessage() );

			return FALSE;
		}
	}

	/**
	 * Returns the timestamp from various data formats.
	 *
	 * @param mixed $datetime
	 * @param string $timezone_string
	 * @param string $fallback
	 * @return null|int|string
	 */
	public static function timestamp(
		mixed   $datetime        = NULL,
		?string $timezone_string = NULL,
		?string $fallback        = '',
	): null|int|string {

		if ( ! $datetime && ! is_null( $datetime ) )
			return $fallback;

		if ( is_a( $datetime, 'DateTimeInterface', TRUE ) )
			return $datetime->format( 'U' );

		if ( self::isTimestamp( $datetime ) )
			return (int) $datetime;

		try {

			$object = new \DateTime(
				$datetime ?? 'now',
				new \DateTimeZone( $timezone_string ?? self::currentTimeZone() )
			);

		} catch ( \Exception $e ) {

			self::_log( 'Exception: `Date::timestamp()` :: '.$e->getMessage() );

			return $fallback;
		}

		return $object->format( 'U' );
	}

	/**
	 * Returns an `ISO-8601` date from various data formats.
	 * @SEE: https://www.reddit.com/r/PHP/comments/hnd438/why_isnt_date_iso8601_deprecated/
	 *
	 * Date and time expressed according to ISO 8601:
	 * - Date in UTC: `2026-02-05`
	 * - Time in UTC: `18:13:14Z` / `T181314Z`
	 * - Date and time in UTC: `2026-02-05T18:13:14Z` / `20260205T181314Z`
	 * - Date and time with the offset:
	 * 		- `2026-02-05T06:13:14-12:00 UTC−12:00`
	 * 		- `2026-02-05T18:13:14+00:00 UTC+00:00`
	 * 		- `2026-02-06T06:13:14+12:00 UTC+12:00`
	 * - Week: `2026-W06`
	 * - Week with weekday: `2026-W06-4`
	 * - Ordinal date: `2026‐036`
	 *
	 * @source `bp_core_get_iso8601_date()`
	 * @example `2004-02-12T15:19:21+00:00`
	 * @example `2026-02-05T03:23:59+03:30`
	 *
	 * @param mixed $datetime
	 * @param string $timezone_string
	 * @param string $fallback
	 * @return string
	 */
	public static function getISO8601(
		mixed   $datetime        = NULL,
		?string $timezone_string = NULL,
		string  $fallback        = '',
	): string {

		if ( ! $datetime && ! is_null( $datetime ) )
			return $fallback;

		if ( is_a( $datetime, 'DateTimeInterface', TRUE ) )
			return $datetime->format( \DateTime::ATOM );

		if ( self::isTimestamp( $datetime ) )
			$datetime = sprintf( '@%d', $datetime );

		try {

			$object = new \DateTime(
				$datetime ?? 'now',
				new \DateTimeZone( $timezone_string ?? self::currentTimeZone() )
			);

		} catch ( \Exception $e ) {

			self::_log( 'Exception: `Date::getISO8601()` :: '.$e->getMessage() );

			return $fallback;
		}

		return $object->format( \DateTime::ATOM );
	}

	/**
	 * Converts UNIX timestamp to ISO 8601 compliant date string.
	 * @source `contributte/nusoap`/`timestamp_to_iso8601()`
	 * @link https://github.com/contributte/nusoap/pull/155
	 *
	 * @param int $timestamp Unix time stamp
	 * @param bool $utc Whether the timestamp is UTC or local
	 * @return false|string ISO 8601 date string or false
	 */
	public static function timestampToISO8601( int $timestamp, bool $utc = TRUE ): false|string
	{
		if ( $utc )
			// NOTE: the offset cannot just be replaced by `Z`, the time has to be converted!
			return gmdate( 'Y-m-d\TH:i:s\Z', $timestamp );

		$datestring = date( 'Y-m-d\TH:i:sO', $timestamp );

		if ( FALSE === ( $pos = strrpos( $datestring, '+' ) ) )
			$pos = strrpos( $datestring, '-' );

		if ( FALSE !== $pos && strlen( $datestring ) == $pos + 5 )
			$datestring = substr( $datestring, 0, $pos + 3 ).':'.substr( $datestring, -2 );

		return $datestring;
	}

	public static function parseISO8601( string $datestring ): false|array
	{
		$pattern = '/'.
			'([0-9]{4})-'                  .  // centuries & years `CCYY-`
			'([0-9]{2})-'                  .  // months `MM-`
			'([0-9]{2})'                   .  // days `DD`
			'T'                            .  // separator `T`
			'([0-9]{2}):'                  .  // hours `hh:`
			'([0-9]{2}):'                  .  // minutes `mm:`
			'([0-9]{2})(\.[0-9]*)?'        .  // seconds `ss.ss...`
			'(Z|[+\-][0-9]{2}:?[0-9]{2})?' .  // Z to indicate UTC, `-/+HH:MM:SS.SS...` for local timezones
		'/';

		if ( preg_match( $pattern, $datestring, $matches ) )
			return [
				'matched'     => $matches[0],
				'year'        => $matches[1],
				'month'       => $matches[2],
				'day'         => $matches[3],
				'hour'        => $matches[4],
				'minute'      => $matches[5],
				'second'      => $matches[6],
				'millisecond' => trim( $matches[7], '.' ),
				'timezone'    => $matches[8],
			];

		return FALSE;
	}

	// NOTE: Here the signature is different: not supporting the calendar-type and using WordPress core methods.
	public static function htmlCurrent( $format = NULL, $class = FALSE, $title = FALSE )
	{
		$html = self::htmlDateTime( NULL, $format, $title );
		return $class ? HTML::span( $html, $class ) : $html;
	}

	// NOTE: Here the signature is different: not supporting the calendar-type and using WordPress core methods.
	public static function htmlDateTime( $datetime, $format = NULL, $title = FALSE, $timezone_string = NULL )
	{
		return HTML::tag( 'time', [
			'datetime'       => self::getISO8601( $datetime, $timezone_string, FALSE ),
			'title'          => $title,
			'data-bs-toggle' => $title ? 'tooltip' : FALSE,
			'class'          => 'do-timeago', // @SEE: https://github.com/rmm5t/jquery-timeago
		], self::get(
			$format ?? 'l, F j, Y',
			$datetime,
			$timezone_string
		) );
	}

	// @REF: https://stackoverflow.com/a/43956977
	public static function htmlFromSeconds( $seconds, $round = 2, $atts = [] )
	{
		$args = self::parsed( [
			'sep' => ', ',

			'noop_seconds' => L10n::getNooped( '%s second', '%s seconds' ),
			'noop_minutes' => L10n::getNooped( '%s min', '%s mins' ),
			'noop_hours'   => L10n::getNooped( '%s hour', '%s hours' ),
			'noop_days'    => L10n::getNooped( '%s day', '%s days' ),
		], $atts );

		$i     = 0;
		$html  = '';
		$parts = [];

		$parts['days'] = (int) floor( $seconds / self::DAY_IN_SECONDS );

		$remains = $seconds % self::DAY_IN_SECONDS;
		$parts['hours'] = (int) floor( $remains / self::HOUR_IN_SECONDS );

		$remains = $remains % self::HOUR_IN_SECONDS;
		$parts['minutes'] = (int) floor( $remains / self::MINUTE_IN_SECONDS );

		$parts['seconds'] = (int) ceil( $remains % self::MINUTE_IN_SECONDS );

		foreach ( $parts as $part => $count ) {

			if ( ! $count )
				continue;

			++$i;

			if ( $round && $i > $round )
				break;

			$html.= L10n::sprintfNooped( $args['noop_'.$part], $count ).$args['sep'];
		}

		return trim( $html, $args['sep'] );
	}

	// @SOURCE: WP `human_time_diff()`
	public static function humanTimeDiff( mixed $datetime, $now = 0, $atts = [], $timezone_string = NULL ): string
	{
		$args = self::parsed( [
			'now'    => 'Now',
			'_s_ago' => '%s ago',
			'in__s'  => 'in %s',

			'noop_minutes' => L10n::getNooped( '%s min', '%s mins' ),
			'noop_hours'   => L10n::getNooped( '%s hour', '%s hours' ),
			'noop_days'    => L10n::getNooped( '%s day', '%s days' ),
			'noop_weeks'   => L10n::getNooped( '%s week', '%s weeks' ),
			'noop_months'  => L10n::getNooped( '%s month', '%s months' ),
			'noop_years'   => L10n::getNooped( '%s year', '%s years' ),
		], $atts );

		$timestamp = self::timestamp( $datetime, $timezone_string );

		if ( empty( $now ) )
			$now = time();

		$diff  = $now - $timestamp;
		$since = '';

		if ( 0 == $diff ) {
			return $args['now'];

		} else if ( $diff > 0 ) {

			if ( $diff < self::HOUR_IN_SECONDS ) {

				$mins = round( $diff / self::MINUTE_IN_SECONDS );

				if ( $mins <= 1 )
					$mins = 1;

				$since = L10n::sprintfNooped( $args['noop_minutes'], $mins );

			} else if ( $diff < self::DAY_IN_SECONDS && $diff >= self::HOUR_IN_SECONDS ) {

				$hours = round( $diff / self::HOUR_IN_SECONDS );

				if ( $hours <= 1 )
					$hours = 1;

				$since = L10n::sprintfNooped( $args['noop_hours'], $hours );

			} else if ( $diff < self::WEEK_IN_SECONDS && $diff >= self::DAY_IN_SECONDS ) {

				$days = round( $diff / self::DAY_IN_SECONDS );

				if ( $days <= 1 )
					$days = 1;

				$since = L10n::sprintfNooped( $args['noop_days'], $days );

			} else if ( $diff < self::MONTH_IN_SECONDS && $diff >= self::WEEK_IN_SECONDS ) {

				$weeks = round( $diff / self::WEEK_IN_SECONDS );

				if ( $weeks <= 1 )
					$weeks = 1;

				$since = L10n::sprintfNooped( $args['noop_weeks'], $weeks );

			} else if ( $diff < self::YEAR_IN_SECONDS && $diff >= self::MONTH_IN_SECONDS ) {

				$months = round( $diff / self::MONTH_IN_SECONDS );

				if ( $months <= 1 )
					$months = 1;

				$since = L10n::sprintfNooped( $args['noop_months'], $months );

			} else if ( $diff >= self::YEAR_IN_SECONDS ) {

				$years = round( $diff / self::YEAR_IN_SECONDS );
				if ( $years <= 1 )
					$years = 1;

				$since = L10n::sprintfNooped( $args['noop_years'], $years );
			}

			return sprintf( $args['_s_ago'], $since );

		} else {

			$diff = abs( $diff );

			if ( $diff < self::HOUR_IN_SECONDS ) {

				$mins = round( $diff / self::MINUTE_IN_SECONDS );

				if ( $mins <= 1 )
					$mins = 1;

				$since = L10n::sprintfNooped( $args['noop_minutes'], $mins );

			} else if ( $diff < self::DAY_IN_SECONDS && $diff >= self::HOUR_IN_SECONDS ) {

				$hours = round( $diff / self::HOUR_IN_SECONDS );

				if ( $hours <= 1 )
					$hours = 1;

				$since = L10n::sprintfNooped( $args['noop_hours'], $hours );

			} else if ( $diff < self::WEEK_IN_SECONDS && $diff >= self::DAY_IN_SECONDS ) {

				$days = round( $diff / self::DAY_IN_SECONDS );

				if ( $days <= 1 )
					$days = 1;

				$since = L10n::sprintfNooped( $args['noop_days'], $days );

			} else if ( $diff < self::MONTH_IN_SECONDS && $diff >= self::WEEK_IN_SECONDS ) {

				$weeks = round( $diff / self::WEEK_IN_SECONDS );

				if ( $weeks <= 1 )
					$weeks = 1;

				$since = L10n::sprintfNooped( $args['noop_weeks'], $weeks );

			} else if ( $diff < self::YEAR_IN_SECONDS && $diff >= self::MONTH_IN_SECONDS ) {

				$months = round( $diff / self::MONTH_IN_SECONDS );

				if ( $months <= 1 )
					$months = 1;

				$since = L10n::sprintfNooped( $args['noop_months'], $months );

			} else if ( $diff >= self::YEAR_IN_SECONDS ) {

				$years = round( $diff / self::YEAR_IN_SECONDS );
				if ( $years <= 1 )
					$years = 1;

				$since = L10n::sprintfNooped( $args['noop_years'], $years );
			}

			return sprintf( $args['in__s'], $since );
		}
	}

	public static function momentTest(): void
	{
		$format = static::MYSQL_FORMAT;
		$result = [];
		$spans  = [
			'minute',
			'hour',
			'day',
			'week',
			'month',
			'year',
		];

		$date = new \DateTime();

		$result[$date->format( $format )] = self::moment( $date->getTimestamp() );

		foreach ( $spans as $span ) {
			$date->modify( '-1 '.$span );
			$result[$date->format( $format )] = self::moment( $date->getTimestamp() ).' :: '.( time() - $date->getTimestamp() );
		}

		$date = new \DateTime();

		foreach ( $spans as $span ) {
			$date->modify( '+1 '.$span );
			$result[$date->format( $format )] = self::moment( $date->getTimestamp() ).' :: '.( time() - $date->getTimestamp() );
		}

		echo HTML::tableCode( $result, TRUE, 'Moment' );
	}

	// FIXME: correct last week : http://stackoverflow.com/a/7175802
	public static function moment( mixed $datetime, int $now = 0, array $atts = [], ?string $timezone_string = NULL ): string
	{
		$args = self::parsed( [
			'now'            => 'Now',
			'just_now'       => 'Just now',
			'one_minute_ago' => 'One minute ago',
			'_s_minutes_ago' => '%s minutes ago',
			'one_hour_ago'   => 'One hour ago',
			'_s_hours_ago'   => '%s hours ago',
			'yesterday'      => 'Yesterday',
			'_s_days_ago'    => '%s days ago',
			'_s_weeks_ago'   => '%s weeks ago',
			'last_month'     => 'Last month',
			'last_year'      => 'Last year',
			'in_a_minute'    => 'in a minute',
			'in__s_minutes'  => 'in %s minutes',
			'in_an_hour'     => 'in an hour',
			'in__s_hours'    => 'in %s hours',
			'tomorrow'       => 'Tomorrow',
			'next_week'      => 'next week',
			'in__s_weeks'    => 'in %s weeks',
			'next_month'     => 'next month',
			'format_l'       => 'l',
			'format_f_y'     => 'F Y',
		], $atts );

		$timestamp = self::timestamp( $datetime, $timezone_string );

		if ( empty( $now ) )
			$now = time();

		$diff = $now - $timestamp;

		if ( 0 == $diff ) {
			return $args['now'];

		} else if ( $diff > 0 ) {

			$day_diff = floor( $diff / self::DAY_IN_SECONDS );

			if ( 0 == $day_diff ) {

				if ( $diff < 60 )
					return $args['just_now'];

				if ( $diff < 60 + 60 )
					return $args['one_minute_ago'];

				if ( $diff < self::HOUR_IN_SECONDS )
					return sprintf( $args['_s_minutes_ago'], Number::format( floor( $diff / 60 ) ) );

				if ( $diff < 7200 )
					return $args['one_hour_ago'];

				if ( $diff < self::DAY_IN_SECONDS )
					return sprintf( $args['_s_hours_ago'], Number::format( floor( $diff / self::HOUR_IN_SECONDS ) ) );
			}

			if ( 1 == $day_diff )
				return $args['yesterday'];

			if ( $day_diff < 7 )
				return sprintf( $args['_s_days_ago'], Number::format( $day_diff ) );

			if ( $day_diff < 31 )
				return sprintf( $args['_s_weeks_ago'], Number::format( ceil( $day_diff / 7 ) ) );

			if ( $day_diff < 60 )
				return $args['last_month'];

			if ( $day_diff < 365 )
				return $args['last_year'];

		} else {

			$diff = abs( $diff );

			$day_diff = floor( $diff / self::DAY_IN_SECONDS );

			if ( 0 == $day_diff ) {

				if ( $diff < 60 + 60 )
					return $args['in_a_minute'];

				if ( $diff < self::HOUR_IN_SECONDS )
					return sprintf( $args['in__s_minutes'], Number::format( floor( $diff / 60 ) ) );

				if ( $diff < 7200 )
					return $args['in_an_hour'];

				if ( $diff < self::DAY_IN_SECONDS )
					return sprintf( $args['in__s_hours'], Number::format( floor( $diff / 3600 ) ) );
			}

			if ( 1 == $day_diff )
				return $args['tomorrow'];

			if ( $day_diff < 4 )
				return self::get( $args['format_l'], $timestamp );

			if ( $day_diff < 7 + ( 7 - date( 'w' ) ) )
				return $args['next_week'];

			if ( ceil( $day_diff / 7 ) < 4 )
				return sprintf( $args['in__s_weeks'], Number::format( ceil( $day_diff / 7 ) ) );

			if ( date( 'n', $timestamp ) == date( 'n' ) + 1 )
				return $args['next_month'];
		}

		return self::get( $args['format_f_y'], $timestamp );
	}

	public static function parts( $i18n = FALSE, $gmt = FALSE ): array
	{
		$now   = [];
		$parts = [ 'year', 'month', 'day', 'hour', 'minute', 'second' ];

		if ( $i18n )
			$time = Number::translate( self::get_Legacy( static::MYSQL_FORMAT, FALSE, $gmt ) );
		else
			$time = current_time( 'mysql', $gmt );

		foreach ( preg_split( '([^0-9])', $time ) as $offset => $part )
			$now[$parts[$offset]] = $part;

		return $now;
	}

	public static function examine(): void
	{
		echo "current_time( 'mysql' ) returns local site time: ".current_time( 'mysql' ).'<br />';
		echo "current_time( 'mysql', TRUE ) returns GMT: ".current_time( 'mysql', TRUE ).'<br />';
		echo "current_time( 'timestamp' ) returns local site time: ".date( static::MYSQL_FORMAT, current_time( 'timestamp' ) ).'<br />';
		echo "current_time( 'timestamp', TRUE ) returns GMT: ".date( static::MYSQL_FORMAT, current_time( 'timestamp', TRUE ) ).'<br />';
	}

	/**
	 * Retrieves today's midnight local time in time-stamp.
	 *
	 * @example `wp_schedule_event( Date::midnight() + 5 * MINUTES_IN_SECONDS, 'daily', $callback );`
	 * @source https://www.plumislandmedia.net/programming/php/midnight-local-time-in-wordpress-friendly-php/
	 *
	 * @param string $timezone_string
	 * @return int
	 */
	public static function midnight( ?string $timezone_string = NULL ): int
	{
		try {

			// Gets a `DateTimeZone` object for WordPress's instance timezone option.
			$timezone = new \DateTimeZone( $timezone_string ?? self::currentTimeZone() );

			// Gets a `DateTimeImmutable` object for 'today', meaning the midnight.
			$datetime = new \DateTimeImmutable( 'today', $timezone );

			// Convert it to a timestamp
			return $datetime->getTimestamp();

		} catch ( \Exception $e ) {

			self::_log( 'Exception: `Date::midnight()` :: '.$e->getMessage() );

			// If something went wrong with the above, return midnight `UTC`
			$time = time();

			return $time - ( $time % self::DAY_IN_SECONDS );
		}
	}

	/**
	 * Gets all days between the two end-points.
	 *
	 * @source http://stackoverflow.com/q/33543003/2908724
	 * @source https://3v4l.org/vrhsa
	 *
	 * @param \DateTime $begin
	 * @param \DateTime $end
	 * @return array
	 */
	public static function workDays( \DateTime $begin, \DateTime $end ): array
	{
		$workdays = [];
		$all_days = new \DatePeriod(
			$begin,
			new \DateInterval( 'P1D' ),
			$end->modify( '+1 day' )
		);

		foreach ( $all_days as $day ) {

			$dow = (int) $day->format( 'w' );
			$dom = (int) $day->format( 'j' );

			// FIXME: use mode for different weekends
			if ( 1 <= $dow && $dow <= 5 ) { // Mon - Fri

				$workdays[] = $day;

			} else if ( 6 == $dow && 0 == $dom % 2 ) { // Even Saturday

				$workdays[] = $day;
			}
		}

		return $workdays;
	}

	/**
	 * Compares the formatted values of the two dates.
	 * @source https://github.com/morilog/jalali/pull/199/files
	 *
	 * @param string|object $from
	 * @param string|object $to
	 * @param string $format
	 * @param string $timezone_string
	 * @return bool
	 */
	public static function isSameAs(
		null|string|object $from,
		null|string|object $to              = NULL,
		?string            $format          = NULL,
		?string            $timezone_string = NULL,
	): bool {

		if ( is_null( $from ) && is_null( $to ) )
			return TRUE;

		$datetime_from = is_a( $from, 'DateTimeInterface', TRUE )
			? $from
			: date_create(
				$from ?? 'now',
				new \DateTimeZone( $timezone_string ?? self::currentTimeZone() )
			);

		$datetime_to = is_a( $to, 'DateTimeInterface', TRUE )
			? $to
			: date_create(
				$to ?? 'now',
				new \DateTimeZone( $timezone_string ?? self::currentTimeZone() )
			);

		$format ??= 'Y-m-d';

		return $datetime_from->format( $format ) === $datetime_to->format( $format );
	}

	/**
	 * Compares the date/month values of the two dates.
	 *
	 * @param string|object $from
	 * @param string|object $to
	 * @return bool
	 */
	public function isBirthday(
		null|string|object $from,
		null|string|object $to = NULL,
	): bool {

		return self::isSameAs( $from, $to, 'md' );
	}

	/**
	 * Retrieves the date, by given calendar in localized format
	 * via `Intl` extension.
	 *
	 * NOTE: must check for `Intel` extension before.
	 *
	 * @param string $format
	 * @param mixed $datetime_string
	 * @param string $calendar_type
	 * @param string $timezone_string
	 * @param string $locale
	 * @return false|string
	 */
	public static function formatByIntl(
		string  $format,
		mixed   $datetime_string = NULL,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
		?string $locale          = NULL,
	): false|string {

		$locale   ??= L10n::locale( TRUE );
		$fallback = L10n::calendar( $locale );
		$timezone = new \DateTimeZone( $timezone_string ?? self::currentTimeZone() );
		$calendar = self::sanitizeCalendar( $calendar_type ?? $fallback, $fallback );

		if ( ! $intl = \IntlCalendar::createInstance( $timezone, sprintf( '%s@calendar=%s', $locale, $calendar ) ) )
			return FALSE;

		// `IntlCalendar` works with milliseconds so you need to
		// multiply the `timestamp` with `1000`.
		// @REF: https://www.php.net/manual/en/intlcalendar.fromdatetime.php#114461
		// `$intl->setTime( $object->getTimestamp() * 1000 );`

		// @REF: https://www.the-art-of-web.com/php/intl-date-formatter/
		$formatter = datefmt_create(
			$locale,
			\IntlDateFormatter::NONE,
			\IntlDateFormatter::NONE,
			$timezone,
			$intl,
			$format,
		);

		$datetime = is_a( $datetime_string, 'DateTimeInterface', TRUE )
			? $datetime_string
			: self::getObject( $datetime_string, NULL, $timezone_string );

		return datefmt_format( $formatter, $datetime );
	}

	// @REF: https://unicode-org.github.io/icu/userguide/format_parse/datetime/#date-field-symbol-table
	const FORMAT_PHP_TO_ISO = [
		'Y' => 'yyyy',   // A full numeric representation of a year, at least 4 digits, with `-` for years `B.C`: -0055, 0787, 1999, 2003, 10191
		'd' => 'dd',     // Day of the month, 2 digits with leading zeros: `01` to `31`
		'n' => 'M',      // Numeric representation of a month, without leading zeros: `1` through `12`
		'm' => 'MM',     // Numeric representation of a month, with leading zeros: `01` through `12`
		'F' => 'MMMM',   // A full textual representation of a month: `January` through `December`
		'l' => 'EEEE',   // A full textual representation of the day of the week: `Sunday` through `Saturday`
		'j' => 'd',      // Day of the month without leading zeros: `1` to `31`
		'G' => 'H',      // 24-hour format of an hour without leading zeros: `0` through `23`
		'H' => 'HH',     // 24-hour format of an hour with leading zeros: `00` through `23`
		'i' => 'mm',     // Minutes with leading zeros: `00` to `59`
		'a' => 'aa',     // Lowercase `Ante-meridiem` and `Post-meridiem`: `am` or `pm` // NOTE: not supported
		'A' => 'aa',     // Uppercase `Ante-meridiem` and `Post-meridiem`: `AM` or `PM`
		's' => 'ss',     // Seconds with leading zeros: `00` through `59`
	];

	public static function convertFormatPHPtoISO( string $pattern ): string
	{
		return str_replace(
			array_keys( static::FORMAT_PHP_TO_ISO ),
			array_values( static::FORMAT_PHP_TO_ISO ),
			$pattern,
		);
	}

	const INTL_CALENDARS = [
		'gregorian',
		'japanese',
		'buddhist',
		'chinese',
		'persian',
		'indian',
		'islamic',
		'islamic-civil',
		'coptic',
		'ethiopic',
	];

	/**
	 * Sanitizes given calendar type string.
	 * NOTE: it must be compatible with `Intl` extension.
	 * @old: `Datetime::sanitizeCalendar()`
	 * @old: `Services\Calendars::sanitize()`
	 *
	 * @param string $calendar_type
	 * @param mixed $fallback
	 * @param array $extra
	 * @return string
	 */
	public static function sanitizeCalendar(
		string $calendar_type,
		mixed  $fallback = NULL,
		array  $extra    = [],
	): string {

		$fallback  ??= L10n::calendar();
		$sanitized = $calendar_type;

		if ( ! $calendar_type )
			$sanitized = $fallback;

		else if ( in_array( $calendar_type, [ 'Jalali', 'jalali', 'Persian', 'persian' ] ) )
			$sanitized = 'persian';

		else if ( in_array( $calendar_type, [ 'Hijri', 'hijri', 'Islamic', 'islamic' ] ) )
			$sanitized = 'islamic';

		else if ( in_array( $calendar_type, [ 'Gregorian', 'gregorian' ] ) )
			$sanitized = 'gregorian';

		else if ( in_array( strtolower( $calendar_type ), static::INTL_CALENDARS ) )
			$sanitized = strtolower( $calendar_type );

		else if ( $extra && in_array( $calendar_type, array_keys( $extra ) ) )
			$sanitized = $calendar_type;

		else if ( $extra && ( $key = array_search( $calendar_type, $extra ) ) )
			$sanitized = $key;

		else
			$sanitized = $fallback;

		return $sanitized;
	}
}
