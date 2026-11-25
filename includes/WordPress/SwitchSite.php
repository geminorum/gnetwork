<?php namespace geminorum\gNetwork\WordPress;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork\Core;

// TODO: merge into `WordPress\Site`
class SwitchSite extends Core\Base
{
	/**
	 * Wraps core function for `switch_to_blog()`
	 *
	 * @param int $site_id
	 * @return bool
	 */
	public static function to( int $site_id ): bool
	{
		return switch_to_blog( $site_id );
	}

	/**
	 * Wraps core function for `restore_current_blog()`
	 *
	 * @return bool
	 */
	public static function restore(): bool
	{
		return restore_current_blog();
	}

	// @REF: `ms_is_switched()`
	public static function is(): bool
	{
		return ! empty( $GLOBALS['_wp_switched_stack'] );
	}

	/**
	 * When calling `switch_to_blog()` repeatedly, either call `restore_current_blog()`
	 * each time, or save the original blog ID until the end and call `switch_to_blog()`
	 * with that and do this.
	 * @see https://wordpress.stackexchange.com/a/123516
	 *
	 * @return void
	 */
	public static function lap(): void
	{
		$GLOBALS['_wp_switched_stack'] = [];
		$GLOBALS['switched']           = FALSE;
	}
}
