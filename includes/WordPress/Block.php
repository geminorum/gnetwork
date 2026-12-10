<?php namespace geminorum\gNetwork\WordPress;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork\Core;

class Block extends Core\Base
{
	public static function registered( string $name ): bool
	{
		return \WP_Block_Type_Registry::get_instance()->is_registered( $name );
	}

	// https://stackoverflow.com/questions/71330845/determine-if-block-has-already-been-registered
	// @source https://stackoverflow.com/a/71351494
	public static function registeredVisRest( string $block_name ): bool
	{
		return 200 === Rest::getStatusInternal( sprintf(
			'/wp/v2/block-types/%s',
			$block_name,
		) );
	}

	// @source https://css-tricks.com/wordpress-php-block-registration/
	public static function renderedInEditor()
	{
		global $wp;

		if ( ! IsIt::restEndpoint() )
			return FALSE;

		if ( empty( $wp->query_vars['rest_route'] ) )
			return FALSE;

		if ( Core\Text::has( $wp->query_vars['rest_route'], [
			'v2/block-renderer/',
		] ) )
			return TRUE;

		return FALSE;
	}
}
