<?php namespace geminorum\gNetwork\WordPress;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork\Core;

class TermMeta extends ObjectMeta
{
	const META_TYPE       = 'term';
	const META_DB_TABLE   = 'termmeta';
	const OBJECT_ID_PROP  = 'term_id';
	const TABLE_ID_COLUMN = 'term_id';

	protected static function _getObject( mixed $object ): mixed
	{
		return Term::get( $object );
	}
}
