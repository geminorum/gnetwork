<?php namespace geminorum\gNetwork\WordPress;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork\Core;

class CommentMeta extends ObjectMeta
{
	const META_TYPE       = 'comment';
	const META_DB_TABLE   = 'commentmeta';
	const OBJECT_ID_PROP  = 'comment_ID';
	const TABLE_ID_COLUMN = 'comment_ID';

	protected static function _getObject( mixed $object ): mixed
	{
		return Comment::get( $object );
	}
}
