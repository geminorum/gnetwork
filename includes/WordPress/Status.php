<?php namespace geminorum\gNetwork\WordPress;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork\Core;

class Status extends Core\Base
{

	/**
	 * Gets a list of post statuses.
	 *
	 * @source `get_post_stati()`
	 *
	 * - `publish`: a published post or page
	 * - `pending`: post is pending review
	 * - `draft`: a post in draft status
	 * - `auto-draft`: a newly created post, with no content
	 * - `future`: a post to publish in the future
	 * - `private`: not visible to users who are not logged in
	 * - `inherit`: a revision. @see `get_children()`.
	 * - `trash`: post is in trash-bin. Added @since WP 2.9
	 *
	 * @param int $mod
	 * @param null|array $arguments
	 * @param null|string $capability
	 * @param null|int $user_id
	 * @return array
	 */
	public static function get( int $mod = 0, ?array $arguments = NULL, ?string $capability = NULL, ?int $user_id = NULL )
	{
		$list = [];

		foreach ( get_post_stati( $arguments, 'objects' ) as $object ) {

			// just the name!
			if ( -1 === $mod )
				$list[] = $object->name;

			// label
			else if ( 0 === $mod )
				$list[$object->name] = $object->label ?: $object->name;

			// object
			else if ( 4 === $mod )
				$list[$object->name] = $object;
		}

		return $list;
	}

	/**
	 * Retrieves available post statuses for given post-type.
	 * TODO: https://developer.wordpress.org/apis/transients/
	 *
	 * @param string|array $posttypes
	 * @param array $excludes
	 * @return array
	 */
	public static function available( string|array $posttypes, ?array $excludes = NULL ): array
	{
		$excludes ??= [
			'trash',
			'private',
			'auto-draft',
		];

		$statuses = [];

		if ( IsIt::advancedCache() )
			foreach ( (array) $posttypes as $posttype )
				$statuses = array_merge( $statuses, get_available_post_statuses( $posttype ) );

		else
			$statuses = [
				'publish',
				'future',
			];

		return array_diff_key( Core\Arraay::prepString( $statuses ), (array) $excludes );
	}

	/**
	 * Determines whether a post status is considered “viewable”.
	 *
	 * @param string|object $status
	 * @return bool
	 */
	public static function viewable( $status )
	{
		if ( ! $status )
			return FALSE;

		return is_post_status_viewable( $status );
	}

	/**
	 * Retrieves filtered post statuses for given post-types.
	 *
	 * @param string|array $posttypes
	 * @param string $context
	 * @param array $excludes
	 * @return array
	 */
	public static function acceptable( string|array $posttypes = 'any', ?string $context = 'query', ?array $excludes = NULL ): array
	{
		$available = [
			'publish',
			'future',
			'pending',
			'draft',
		];

		// @SEE: `WordPress\Database::getExcludeStatuses()`
		$excludes ??= is_admin() ? [] : [
			'pending',
			'draft',
		];

		return apply_filters( 'nucleus_status_acceptable',
			array_diff( $available, (array) $excludes ),
			(array) $posttypes,
			$context,
			$excludes,
		);
	}
}
