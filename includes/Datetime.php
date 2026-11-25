<?php namespace geminorum\gNetwork;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

class Datetime extends WordPress\Main
{

	const BASE = 'gnetwork';

	public static function factory()
	{
		return gNetwork();
	}

	// NOTE: Here the signature is different: supporting the calendar-type and locale with using `Intl` methods.
	public static function htmlCurrent(
		?string      $format          = NULL,
		string|array $class           = '',
		false|string $title           = FALSE,
		?string      $calendar_type   = NULL,
		?string      $timezone_string = NULL,
		?string      $locale          = NULL,
	): string {

		$html = self::htmlDateTime(
			'now',
			$format ?? self::dateFormats( 'current' ),
			$title,
			$calendar_type,
			$timezone_string,
			$locale,
		);

		return $class ? Core\HTML::span( $html, $class ) : $html;
	}

	// NOTE: Here the signature is different: supporting the calendar-type and locale with using `Intl` methods.
	public static function htmlDateTime(
		mixed        $input           = NULL,
		?string      $format          = NULL,
		false|string $title           = FALSE,
		?string      $calendar_type   = NULL,
		?string      $timezone_string = NULL,
		?string      $locale          = NULL,
	): string {

		return Core\HTML::tag( 'time', [
			'datetime'       => Core\Date::getISO8601( $input, $timezone_string, FALSE ),
			'title'          => $title,
			'data-bs-toggle' => $title ? 'tooltip' : FALSE,
			'class'          => 'do-timeago', // @SEE: https://github.com/rmm5t/jquery-timeago
		], self::formatByCalendar(
			$format ?? self::dateFormats( 'daydate' ),
			$input,
			$calendar_type,
			$timezone_string,
			$locale,
		) );
	}

	// @REF: https://unicode-table.com/en/060D/
	// @SEE: https://www.compart.com/en/unicode/U+002F
	// @SEE: [Arabic Date Separator U-060D](https://github.com/rastikerdar/vazir-font/issues/81)
	public static function dateSeparator()
	{
		return _x( '/', 'Datetime: Date Separator', 'gnetwork' );
	}

	// FIXME: use regex!
	public static function stringFormat( string $input ): string
	{
		// FIXME: WTF: messes with the dates!
		// $input = str_replace( '/', self::dateSeparator(), $input );

		return Core\Text::trim( $input );
	}

	public static function isDateOnly( string $date_string ): bool
	{
		return Core\Text::ends( $date_string, '00:00:00' );
	}

	public static function dateFormat(
		mixed        $datetime,
		false|string $context         = 'default',
		?string      $timezone_string = NULL,
	): string {

		return Core\Date::get(
			self::dateFormats( $context ),
			$datetime,
			$timezone_string,
		);
	}

	// @SEE: http://www.phpformatdate.com/
	public static function dateFormats( false|string $context = 'default' ): string|array
	{
		static $formats;

		if ( empty( $formats ) )
			$formats = apply_filters( self::und( static::BASE, 'custom_date_formats' ), [
				'age'       => _x( 'm/d/Y', 'Date Format: `age`', 'gnetwork' ),
				'birthday'  => _x( 'm/d/Y', 'Date Format: `birthdate`', 'gnetwork' ),
				'current'   => _x( 'M j, Y @ G:i', 'Date Format: `current`', 'gnetwork' ),
				'dateonly'  => _x( 'F j, Y', 'Date Format: `dateonly`', 'gnetwork' ),
				'daydate'   => _x( 'l, F j, Y', 'Date Format: `daydate`', 'gnetwork' ),
				'datetime'  => _x( 'm/d/Y G:i', 'Date Format: `datetime`', 'gnetwork' ),
				'default'   => _x( 'm/d/Y', 'Date Format: `default`', 'gnetwork' ),
				'fulltime'  => _x( 'l, M j, Y @ H:i', 'Date Format: `fulltime`', 'gnetwork' ),
				'monthday'  => _x( 'n/j', 'Date Format: `monthday`', 'gnetwork' ),
				'printdate' => _x( 'j/n/Y', 'Date Format: `printdate`', 'gnetwork' ),
				'printtime' => _x( 'j/n/Y G:i', 'Date Format: `printtime`', 'gnetwork' ),
				'timeampm'  => _x( 'g:i a', 'Date Format: `timeampm`', 'gnetwork' ),
				'timedate'  => _x( 'H:i - F j, Y', 'Date Format: `timedate`', 'gnetwork' ),
				'timeonly'  => _x( 'H:i', 'Date Format: `timeonly`', 'gnetwork' ),
				'yearonly'  => _x( 'Y', 'Date Format: `yearonly`', 'gnetwork' ),

				'wordpress' => get_option( 'date_format' ),
			] );

		if ( FALSE === $context )
			return $formats;

		return empty( $formats[$context] )
			? $formats['default']
			: $formats[$context];
	}

	public static function postModified(
		mixed   $post   = NULL,
		bool    $attr   = FALSE,
		?string $format = NULL,
	): false|string {

		if ( ! $post = WordPress\Post::get( $post ) )
			return FALSE;

		return $attr
			? sprintf(
				/* translators: `%s`: date string */
				_x( 'Last Modified on %s', 'Datetime: Post Modified', 'gnetwork' ),
				Core\Date::get(
					$format ?? self::dateFormats( 'daydate' ),
					$post->post_modified,
				)
			)
			: Core\Date::htmlDateTime(
				$post->post_modified,
				$format ?? self::dateFormats( 'daydate' ),
				self::humanTimeDiffRound( $post->post_modified, FALSE ),
			);
	}

	public static function htmlHumanTime(
		mixed   $datetime,
		bool    $flip            = FALSE,
		?string $timezone_string = NULL
	): false|string {

		if ( ! $timestamp = Core\Date::timestamp( $datetime, $timezone_string, FALSE ) )
			return $timestamp;

		$now = Core\Date::timestamp( NULL, $timezone_string );

		if ( $flip )
			return '<span class="-date-diff" title="'
					.Core\HTML::escape( self::dateFormat( $timestamp, 'fulltime', $timezone_string ) ).'">'
					.self::humanTimeDiff( $timestamp, $now, $timezone_string )
				.'</span>';

		return '<span class="-time" title="'
			.Core\HTML::escape( self::humanTimeAgo( $timestamp, $now ) ).'">'
			.self::humanTimeDiffRound( $timestamp, NULL, self::dateFormats( 'default' ), $now, $timezone_string )
		.'</span>';
	}

	/**
	 * Determines the difference between two timestamps.
	 *
	 * @param mixed $from
	 * @param int $to
	 * @param string $timezone_string
	 * @return false|string
	 */
	public static function humanTimeAgo(
		mixed   $from,
		int     $to              = 0,
		?string $timezone_string = NULL,
	): false|string {

		if ( ! $timestamp = Core\Date::timestamp( $from, $timezone_string, FALSE ) )
			return $timestamp;

		return sprintf(
			/* translators: `%s`: time string */
			_x( '%s ago', 'Datetime: Human Time Ago', 'gnetwork' ),
			human_time_diff( $timestamp, (int) $to ),
		);
	}

	public static function humanTimeDiffRound(
		mixed          $datetime,
		int|false|null $round           = NULL,
		?string        $format          = NULL,
		?int           $now             = NULL,
		?string        $timezone_string = NULL,
	): string {

		$timestamp = Core\Date::timestamp( $datetime, $timezone_string );
		$right_now = $now ?? Core\Date::timestamp( NULL, $timezone_string );

		if ( FALSE === $round )
			return self::humanTimeAgo( $timestamp, $right_now );

		$round ??= Core\Date::DAY_IN_SECONDS;
		$diff  = $right_now - $timestamp;

		if ( $diff > 0 && $diff < $round )
			return self::humanTimeAgo( $timestamp, $right_now );

		return Core\Date::get(
			$format ?? self::dateFormats( 'default' ),
			$timestamp,
			$timezone_string,
		);
	}

	public static function humanTimeDiff(
		mixed   $datetime,
		int     $now             = 0,
		?string $timezone_string = NULL,
	): string {

		static $strings = NULL;

		if ( is_null( $strings ) )
			$strings = [
				'now'    => _x( 'Now', 'Datetime: Human Time Diff', 'gnetwork' ),
				/* translators: `%s`: time string */
				'_s_ago' => _x( '%s ago', 'Datetime: Human Time Diff', 'gnetwork' ),
				/* translators: `%s`: time string */
				'in__s'  => _x( 'in %s', 'Datetime: Human Time Diff', 'gnetwork' ),

				/* translators: `%s`: number of minutes */
				'noop_minutes' => _nx_noop( '%s min', '%s mins', 'Datetime: Human Time Diff: Noop', 'gnetwork' ),
				/* translators: `%s`: number of hours */
				'noop_hours'   => _nx_noop( '%s hour', '%s hours', 'Datetime: Human Time Diff: Noop', 'gnetwork' ),
				/* translators: `%s`: number of days */
				'noop_days'    => _nx_noop( '%s day', '%s days', 'Datetime: Human Time Diff: Noop', 'gnetwork' ),
				/* translators: `%s`: number of weeks */
				'noop_weeks'   => _nx_noop( '%s week', '%s weeks', 'Datetime: Human Time Diff: Noop', 'gnetwork' ),
				/* translators: `%s`: number of months */
				'noop_months'  => _nx_noop( '%s month', '%s months', 'Datetime: Human Time Diff: Noop', 'gnetwork' ),
				/* translators: `%s`: number of years */
				'noop_years'   => _nx_noop( '%s year', '%s years', 'Datetime: Human Time Diff: Noop', 'gnetwork' ),
			];

		return Core\Date::humanTimeDiff(
			$datetime,
			$now,
			$strings,
			$timezone_string,
		);
	}

	public static function htmlFromSeconds( int $seconds, int|false $round = FALSE ): string
	{
		static $strings = NULL;

		if ( is_null( $strings ) )
			$strings = [
				'sep' => Strings::separator(),

				/* translators: `%s`: number of seconds */
				'noop_seconds' => _nx_noop( '%s second', '%s seconds', 'Datetime: From Seconds: Noop', 'gnetwork' ),
				/* translators: `%s`: number of minutes */
				'noop_minutes' => _nx_noop( '%s min', '%s mins', 'Datetime: From Seconds: Noop', 'gnetwork' ),
				/* translators: `%s`: number of hours */
				'noop_hours'   => _nx_noop( '%s hour', '%s hours', 'Datetime: From Seconds: Noop', 'gnetwork' ),
				/* translators: `%s`: number of days */
				'noop_days'    => _nx_noop( '%s day', '%s days', 'Datetime: From Seconds: Noop', 'gnetwork' ),
			];

		return Core\Date::htmlFromSeconds( $seconds, $round, $strings );
	}

	// not used yet!
	public static function moment(
		mixed   $datetime,
		int     $now             = 0,
		?string $timezone_string = NULL,
	): string {

		static $strings = NULL;

		if ( is_null( $strings ) )
			$strings = [
				'now'            => _x( 'Now', 'Datetime: Date: Moment', 'gnetwork' ),
				'just_now'       => _x( 'Just now', 'Datetime: Date: Moment', 'gnetwork' ),
				'one_minute_ago' => _x( 'One minute ago', 'Datetime: Date: Moment', 'gnetwork' ),
				/* translators: `%s`: number of minutes */
				'_s_minutes_ago' => _x( '%s minutes ago', 'Datetime: Date: Moment', 'gnetwork' ),
				'one_hour_ago'   => _x( 'One hour ago', 'Datetime: Date: Moment', 'gnetwork' ),
				/* translators: `%s`: number of hours */
				'_s_hours_ago'   => _x( '%s hours ago', 'Datetime: Date: Moment', 'gnetwork' ),
				'yesterday'      => _x( 'Yesterday', 'Datetime: Date: Moment', 'gnetwork' ),
				/* translators: `%s`: number of days */
				'_s_days_ago'    => _x( '%s days ago', 'Datetime: Date: Moment', 'gnetwork' ),
				/* translators: `%s`: number of weeks */
				'_s_weeks_ago'   => _x( '%s weeks ago', 'Datetime: Date: Moment', 'gnetwork' ),
				'last_month'     => _x( 'Last month', 'Datetime: Date: Moment', 'gnetwork' ),
				'last_year'      => _x( 'Last year', 'Datetime: Date: Moment', 'gnetwork' ),
				'in_a_minute'    => _x( 'in a minute', 'Datetime: Date: Moment', 'gnetwork' ),
				/* translators: `%s`: number of minutes */
				'in__s_minutes'  => _x( 'in %s minutes', 'Datetime: Date: Moment', 'gnetwork' ),
				'in_an_hour'     => _x( 'in an hour', 'Datetime: Date: Moment', 'gnetwork' ),
				/* translators: `%s`: number of hours */
				'in__s_hours'    => _x( 'in %s hours', 'Datetime: Date: Moment', 'gnetwork' ),
				'tomorrow'       => _x( 'Tomorrow', 'Datetime: Date: Moment', 'gnetwork' ),
				'next_week'      => _x( 'next week', 'Datetime: Date: Moment', 'gnetwork' ),
				/* translators: `%s`: number of weeks */
				'in__s_weeks'    => _x( 'in %s weeks', 'Datetime: Date: Moment', 'gnetwork' ),
				'next_month'     => _x( 'next month', 'Datetime: Date: Moment', 'gnetwork' ),
				'format_l'       => _x( 'l', 'Datetime: Date: Moment', 'gnetwork' ),
				'format_f_y'     => _x( 'F Y', 'Datetime: Date: Moment', 'gnetwork' ),
			];

		return Core\Date::moment(
			$datetime,
			$now,
			$strings,
			$timezone_string,
		);
	}

	public static function getPostTypeMonths(
		?string $calendar_type = NULL,
		string  $posttype      = 'post',
		array   $args          = [],
		int     $user_id       = 0,
	): array {

		$callback      = [ WordPress\Database::class, 'getPostTypeMonths' ];
		$calendar_type ??= Core\L10n::calendar();

		if ( 'persian' === $calendar_type
			&& is_callable( [ 'gPersianDateWordPress', 'getPostTypeMonths' ] ) )
				$callback = [ 'gPersianDateWordPress', 'getPostTypeMonths' ];

		return call_user_func_array( $callback, [
			$posttype,
			$args,
			$user_id,
		] );
	}

	public static function monthFirstAndLast(
		int|string $year,
		int|string $month,
		?string    $format        = NULL,
		?string    $calendar_type = NULL,
	): array {

		$callback = [ Core\Date::class, 'monthFirstAndLast' ];

		if ( is_callable( [ 'gPersianDateDate', 'monthFirstAndLast' ] ) )
			$callback = [ 'gPersianDateDate', 'monthFirstAndLast' ];

		return call_user_func_array( $callback, [
			$year,
			$month,
			$format ?? Core\Date::MYSQL_FORMAT,
			$calendar_type ?? Core\L10n::calendar(),
		] );
	}

	// @REF: `cal_days_in_month()`
	// @SEE: `Datetime::getMonths()`
	public static function daysInMonth(
		int|string $month,
		int|string $year,
		?string    $calendar_type = NULL,
	): int {

		$callback = [ Core\Date::class, 'daysInMonth' ];

		if ( is_callable( [ 'gPersianDateDate', 'daysInMonth' ] ) )
			$callback = [ 'gPersianDateDate', 'daysInMonth' ];

		return call_user_func_array( $callback, [
			$month,
			$year,
			$calendar_type ?? Core\L10n::calendar(),
		] );
	}

	public static function makeFromInput(
		mixed   $input,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
		mixed   $fallback        = '',
	): mixed {

		$callback = [ Core\Date::class, 'makeFromInput' ];

		if ( is_callable( [ 'gPersianDateDate', 'makeFromInput' ] ) )
			$callback = [ 'gPersianDateDate', 'makeFromInput' ];

		return call_user_func_array( $callback, [
			$input,
			$calendar_type ?? Core\L10n::calendar(),
			$timezone_string,
			$fallback,
		] );
	}

	public static function makeMySQLFromArray(
		array   $array    = [],
		?string $format   = NULL,
		mixed   $fallback = '',
	): mixed {

		$callback = [ Core\Date::class, 'makeMySQLFromArray' ];

		if ( is_callable( [ 'gPersianDateDate', 'makeMySQLFromArray' ] ) )
			$callback = [ 'gPersianDateDate', 'makeMySQLFromArray' ];

		return call_user_func_array( $callback, [ $array, $format, $fallback ] );
	}

	public static function makeMySQLFromInput(
		mixed   $input,
		?string $format          = NULL,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
		mixed   $fallback        = NULL,
	): mixed {

		$callback = [ Core\Date::class, 'makeMySQLFromInput' ];

		if ( is_callable( [ 'gPersianDateDate', 'makeMySQLFromInput' ] ) )
			$callback = [ 'gPersianDateDate', 'makeMySQLFromInput' ];

		return call_user_func_array( $callback, [
			$input,
			$format,
			$calendar_type ?? Core\L10n::calendar(),
			$timezone_string,
			$fallback,
		] );
	}

	/**
	 * Retrieves the date, by given calendar in localized format.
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
	): mixed {

		$callback = [ Core\Date::class, 'formatByCalendar' ];

		if ( is_callable( [ 'gPersianDateDate', 'formatByCalendar' ] ) )
			$callback = [ 'gPersianDateDate', 'formatByCalendar' ];

		return call_user_func_array( $callback, [
			$format ?? self::dateFormats( 'default' ),
			$input,
			$calendar_type ?? Core\L10n::calendar( $locale ),
			$timezone_string,
			$locale,
		] );
	}

	public static function prepForInput(
		mixed   $data,
		?string $format          = NULL,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
	): string {

		if ( $year = self::prepYearOnly( $data, FALSE ) )
			return $year;

		return self::formatByCalendar(
			$format,
			$data,
			$calendar_type,
			$timezone_string,
		);
	}

	// NOTE: alternative to `Datetime::makeMySQLFromInput()` since the input only in year/mysql-format
	public static function prepForMySQL(
		mixed   $input,
		?string $format          = NULL,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
	): false|string {

		if ( ! $input )
			return FALSE;

		if ( ! $sanitized = Core\Number::translate( Core\Text::trim( $input ) ) )
			return FALSE;

		// NOTE: year-only data is stored in the targeted calendar!
		if ( 4 === strlen( $sanitized ) )
			$datetime = self::makeMySQLFromInput(
				sprintf( '%s-01-01', $sanitized ),
				$format,
				$calendar_type,
				$timezone_string,
				FALSE,
			);

		// NOTE: full-dates stored in Gregorian
		else if ( Core\Date::isInFormat( $sanitized, 'Y-m-d' ) )
			// $datetime = sprintf( '%s 23:59:59', $sanitized );
			$datetime = sprintf( '%s 00:00:00', $sanitized );

		else if ( Core\Date::isInFormat( $sanitized, $format ?? Core\Date::MYSQL_FORMAT ) )
			$datetime = $sanitized;

		else
			return FALSE;

		return $datetime;
	}

	public static function prepYearOnly(
		mixed $data,
		bool  $localize = TRUE,
		mixed $fallback = '',
	): mixed {

		if ( ! $data )
			return $fallback;

		if ( ! $sanitized = Core\Text::trim( Core\Number::translate( $data ) ) )
			return $fallback;

		if ( strlen( $sanitized ) > 4 )
			return $fallback;

		return $localize ? Core\Number::localize( $sanitized ) : $sanitized;
	}

	public static function prepForDisplay(
		string  $datetime_string,
		?string $format          = NULL,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
	): string {

		if ( $year = self::prepYearOnly( $datetime_string ) )
			return $year;

		if ( $datetime_string )
			return self::htmlDateTime(
				$datetime_string,
				$format ?? self::dateFormats( 'default' ),
				self::humanTimeDiffRound( $datetime_string, FALSE, NULL, NULL, $timezone_string ),
				$calendar_type,
				$timezone_string,
			);

		return $datetime_string ?: '';
	}

	public static function prepDateOfBirth(
		string  $input,
		?string $format          = NULL,
		bool    $reversed        = FALSE,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
	): string {

		if ( ! $input )
			return '';

		if ( 4 === strlen( $input ) ) {

			$datetime_string = self::makeMySQLFromInput(
				sprintf( '%s-01-01', $input ),
				NULL,
				$calendar_type,
				$timezone_string,
				FALSE,
			);

			// override format
			$format = self::dateFormats( 'yearonly' );

		} else {

			$datetime_string = $input;
		}

		$age = Core\Date::calculateAge( $datetime_string, $calendar_type, $timezone_string );

		if ( ! $age ) {

			$template = '<span class="%2$s">%4$s</span>';
			$datetime = '';

			$formatted = $title = Core\Number::localize( $input );

		} else {

			$template = '<span title="%1$s" class="%2$s" datetime="%3$s">%4$s</span>';
			$datetime = Core\Date::getISO8601( $datetime_string, $timezone_string, '' );
			$title    = sprintf(
				/* translators: `%s`: year number */
				_nx( '%s year old', '%s years old', $age['year'] ?? 0, 'Datetime: Age Title Attr', 'gnetwork' ),
				Core\Number::format( $age['year'] ?? 0 ),
			);

			$formatted = self::formatByCalendar(
				$format ?? self::dateFormats( 'birthday' ),
				$datetime_string,
				$calendar_type,
				$timezone_string,
			);
		}

		return $reversed
			? sprintf( $template, $formatted, 'date-of-birth', $datetime, $title )
			: sprintf( $template, $title, 'date-of-birth', $datetime, $formatted );
	}

	// NOTE: falls back on raw data: like `1362`
	// TODO: support other spans like: establish/abolish
	public static function prepBornDeadForDisplay(
		string  $born            = '',
		string  $dead            = '',
		?string $context         = NULL,
		?string $calendar_type   = NULL,
		?string $timezone_string = NULL,
	): string {

		if ( ! $born && ! $dead )
			return '';

		$template = Core\L10n::rtl()
			? '(<span class="-dead" title="%4$s">%2$s</span><span class="-sep">%5$s</span><span class="-born" title="%3$s">%1$s</span>)'
			: '(<span class="-born" title="%3$s">%1$s</span><span class="sep">%5$s</span><span class="-dead" title="%4$s">%2$s</span>)';

		return Core\Text::trim( vsprintf( $template, [
			self::prepForDisplay( $born, self::dateFormats( $context ?? 'yearonly' ), $calendar_type, $timezone_string ),
			self::prepForDisplay( $dead, self::dateFormats( $context ?? 'yearonly' ), $calendar_type, $timezone_string ),
			_x( 'Birthed', 'Datetime: Title Attribute', 'gnetwork' ),
			_x( 'Deceased', 'Datetime: Title Attribute', 'gnetwork' ),
			'&ndash;', // WordPress\Strings::separator(),
		] ) );
	}

	public static function getDecades(
		string  $from     = '-100 years',
		int     $count    = 10,
		bool    $prefixed = FALSE,
		?string $meta_key = NULL,
	): array {

		/* translators: `%s`: decade number */
		$name  = $prefixed ? _x( 'Decade %s', 'Datetime: Decade Prefix', 'gnetwork' ) : '%s';
		$slug  = $prefixed ? 'decade-%s' : '%s';
		$meta  = $meta_key ?? 'decade';
		$epoch = Core\Date::calculateDecade( $from );
		$list  = [];

		for ( $i = 1; $i <= $count; $i++ ) {

			$decade      = $epoch + ( $i * 10 );
			$decade_slug = sprintf( $slug, $decade );

			$list[$decade_slug] = [
				'slug' => $decade_slug,
				'name' => sprintf( $name, Core\Number::localize( $decade ) ),
				'meta' => [ $meta => $decade ],
			];
		}

		return $list;
	}

	public static function getYearsByDecades(
		string  $from     = '-100 years',
		int     $count    = 10,
		bool    $prefixed = TRUE,
		?string $meta_key = NULL,
	): array {

		/* translators: `%s`: year number */
		$name    = $prefixed ? _x( 'Year %s', 'Datetime: Year Prefix', 'gnetwork' ) : '%s';
		$slug    = $prefixed ? 'year-%s' : '%s';
		$key     = $meta_key ? 'children' : 'years';
		$meta    = $meta_key ?? 'decade';
		$decades = self::getDecades( $from, $count, $prefixed, $meta_key );
		$list    = [];

		foreach ( $decades as $decade_slug => $args ) {

			$years  = [];
			$decade = $args['meta'][$meta];

			for ( $i = 1; $i <= 10; $i++ ) {

				$year      = $decade + $i;
				$year_slug = sprintf( $slug, $year );

				$years[$year_slug] = [
					'slug' => $year_slug,
					'name' => sprintf( $name, Core\Number::localize( $year ) ),
					'meta' => [ $meta => $year ],
				];
			}

			$args[$key] = $years;
			$list[$decade_slug] = $args;
		}

		return $list;
	}

	public static function getYears( string $from = '-10 years' ): array
	{
		$list  = [];
		$start = Core\Number::translate( wp_date( 'Y', strtotime( $from ) ) );
		$end   = Core\Number::translate( wp_date( 'Y', strtotime( 'now' ) ) );

		if ( ! Core\Text::starts( $from, '-' ) ) {

			for ( $i = $start; $i > $end; $i-- )
				$list[$i-1] = Core\Number::localize( $i-1 );

			return array_reverse( $list );
		}

		for ( $i = $start; $i < $end; $i++ )
			$list[$i+1] = Core\Number::localize( $i+1 );

		return $list;
	}

	// FIXME: find a better way!
	// @SEE: `Datetime::daysInMonth()`
	public static function getMonths( ?string $calendar_type = NULL ): array
	{
		$calendar_type ??= Core\L10n::calendar();

		if ( is_callable( [ 'gPersianDateStrings', 'month' ] ) ) {

			$map = [
				'gregorian' => 'Gregorian',
				'persian'   => 'Jalali',
				'islamic'   => 'Hijri',
			];

			if ( ! array_key_exists( $calendar_type, $map ) )
				return [];

			return \gPersianDateStrings::month( NULL, TRUE, $map[$calendar_type] );
		}

		global $wp_locale;

		if ( 'gregorian' )
			return $wp_locale->month;

		return [];
	}

	public static function getCalendar( ?string $calendar_type = NULL, array $args = [] ): false|string
	{
		$calendar_type ??= Core\L10n::calendar();

		if ( is_callable( [ 'gPersianDateCalendar', 'build' ] ) ) {

			$map = [
				'gregorian' => 'Gregorian',
				'persian'   => 'Jalali',
				'islamic'   => 'Hijri',
			];

			if ( ! array_key_exists( $calendar_type, $map ) )
				return FALSE;

			$args['calendar'] = $map[$calendar_type];

			return \gPersianDateCalendar::build( $args );
		}

		return FALSE;
	}

	// - For post time, if the post is unpublished, the change sets the
	// publication timestamp.
	// - If the post was published or scheduled for the future, the change will
	// change the timestamp. `publish` posts will become scheduled if moved past
	// today and `future` posts will be published if moved before today.
	// @REF: `handle_ajax_drag_and_drop()`
	// @SEE: [Keep `post_date_gmt` in sync when dragging posts on the calendar](https://github.com/Automattic/edit-flow/pull/1009)
	// FIXME: NEEDS fallback
	public static function reSchedulePost(
		mixed   $post,
		array   $array,
		?string $default_calendar = NULL,
		bool    $set_timestamp    = TRUE,
	): bool {

		global $wpdb;

		if ( ! is_callable( 'gPersianDateDate', 'make' ) )
			return FALSE;

		if ( ! $post = get_post( $post ) )
			return FALSE;

		$the_day = self::parsed( [
			'cal'   => $default_calendar ?? Core\L10n::calendar(),
			'year'  => NULL,
			'month' => 1,
			'day'   => 1,
		], $array );

		// fallback to current year
		if ( is_null( $the_day['year'] ) && is_callable( 'gPersianDateDate', 'to' ) )
			$the_day['year'] = \gPersianDateDate::to( 'Y', NULL, 'UTC', FALSE, FALSE, $the_day['cal'] );

		if ( ! $the_day['cal'] || ! $the_day['year'] || ! $the_day['month'] || ! $the_day['day'] )
			return FALSE;

		// Persist the old `hourstamp` because we can't manipulate the exact time
		// on the calendar bump the last modified timestamps too.
		$old  = date( 'H:i:s', strtotime( $post->post_date ) );
		$time = explode( ':', $old );

		$timestamp = \gPersianDateDate::make(
			$time[0],
			$time[1],
			$time[2],
			$the_day['month'],
			$the_day['day'],
			$the_day['year'],
			$the_day['cal'],
			'UTC',
		);

		if ( ! $timestamp )
			return _x( 'Something is wrong with the new date.', 'Datetime: Re-Schedule Post', 'gnetwork' );

		$data = [
			'post_date'         => date( 'Y-m-d', $timestamp ).' '.$old,
			'post_modified'     => current_time( 'mysql' ),
			'post_modified_gmt' => current_time( 'mysql', 1 ),
		];

		/**
		 * - By default, changing a post on the calendar won't set the timestamp.
		 * - If the user desires that to be the behavior, they can set the result of this filter to `TRUE`.
		 * - With how WordPress works internally, setting `post_date_gmt` will set the timestamp.
		 */
		if ( apply_filters( self::und( static::BASE, 'reschedule_set_timestamp' ), $set_timestamp ) )
			$data['post_date_gmt'] = date( 'Y-m-d', $timestamp ).' '.date( 'H:i:s', strtotime( $post->post_date_gmt ) );

		// @SEE http://core.trac.wordpress.org/ticket/18362
		if ( ! $wpdb->update( $wpdb->posts, $data, [ 'ID' => $post->ID ] ) )
			return FALSE;

		clean_post_cache( $post->ID );

		return TRUE;
	}

	/**
	 * Retrieves the day array in given calendar
	 * @old: `::getTheDayFromToday()`
	 *
	 * @param mixed $input
	 * @param null|string $calendar_type
	 * @return array
	 */
	public static function getTheDay(
		mixed   $input         = NULL,
		?string $calendar_type = NULL,
	): array {

		$calendar_type ??= Core\L10n::calendar();
		$the_day       = [ 'cal' => $calendar_type ];

		$the_date = self::formatByCalendar(
			'Y-n-j',
			$input,
			$calendar_type,
			NULL,
			'',
		);

		if ( ! $the_date )
			return $the_day;

		list(
			$the_day['year'],
			$the_day['month'],
			$the_day['day'],
		) = explode( '-', Core\Number::translate( $the_date ) );

		return $the_day;
	}

	// TODO: check minimum/max for day/month
	// TODO: 4 digit year based on `$type`
	// OLD: `::parseTheFullDay()`
	public static function parseTheDay(
		mixed   $input,
		?string $calendar_type = NULL,
	): array {

		if ( WordPress\Strings::isEmpty( $input ) )
			return [];

		if ( ! $data = Core\Text::trim( Core\Number::translate( $input ) ) )
			return [];

		$data = trim( str_ireplace( [
			' ',
			'.',
			'-',
			'\\',
		], '/', $data ) );

		// NOTE: we can not determine 2 digits!
		if ( 4 === strlen( $data ) )
			return [
				'cal'   => $calendar_type,
				'year'  => $data,
				'month' => '',
				'day'   => '',
			];

		// $parts = explode( '/', $data );
		$parts = WordPress\Strings::getSeparated( $data, [
			'\\',
			'/',
			'-',
			'.',
			'|',
		] );

		if ( 4 === strlen( $parts[2] ) )
			$parts = array_reverse( $parts );

		return [
			'cal'   => $calendar_type,
			'year'  => $parts[0],
			'month' => Core\Number::zeroise( $parts[1], 2 ),
			'day'   => Core\Number::zeroise( $parts[2], 2 ),
		];
	}
}
