<?php namespace geminorum\gNetwork\WordPress;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork\Core;

class Comment extends Core\Base
{
	/**
	 * Retrieves comment data given a comment ID or comment object.
	 * NOTE: simplified version of `get_comment()`
	 *
	 * @param mixed $comment
	 * @param string $output
	 * @return null|false|object
	 */
	public static function get( mixed $comment = NULL, string $output = OBJECT ): null|false|object
	{
		if ( FALSE === $comment )
			return $comment;

		if ( $comment instanceof \WP_Comment )
			return $comment;

		if ( $_comment = get_comment( $comment, $output ) )
			return $_comment;

		if ( is_null( $comment ) && is_admin() && ( $query = self::req( 'c' ) ) )
			return get_comment( $query, $output );

		return NULL;
	}

	/**
	 * Retrieves comment type given a comment ID or comment object.
	 *
	 * @param mixed $comment
	 * @return false|string
	 */
	public static function type( mixed $comment = NULL ): false|string
	{
		if ( $comment = self::get( $comment ) )
			return $comment->comment_type;

		return FALSE;
	}

	#[\Deprecated( 'USE `WordPress\CommentMeta::all()`' )]
	public static function getMeta( mixed $comment, false|array $keys = FALSE, bool $single = TRUE ): false|array
	{
		return CommentMeta::all( $comment, $keys, $single );
	}

	/**
	 * Retrieves comment rest route given a comment ID or comment object.
	 *
	 * @param mixed $comment
	 * @return false|string
	 */
	public static function getRestRoute( mixed $comment = NULL ): false|string
	{
		if ( ! $comment = self::get( $comment ) )
			return FALSE;

		return sprintf( '/wp/v2/comments/%d',
			$comment->comment_ID,
		);
	}

	public static function setKarma( int|string $karma, mixed $comment = NULL ): false|int
	{
		global $wpdb;

		if ( ! $comment = self::get( $comment ) )
			return FALSE;

		$result = $wpdb->update(
			$wpdb->comments,
			[ 'comment_karma' => $karma               ],
			[ 'comment_ID'    => $comment->comment_ID ],
		);

		if ( FALSE === $result )
			return FALSE;

		clean_comment_cache( $comment->comment_ID );

		return $comment->comment_ID;
	}
}
