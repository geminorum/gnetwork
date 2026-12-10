<?php namespace geminorum\gNetwork\WordPress;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork\Core;

class Attachment extends Core\Base
{
	/**
	 * Retrieves attachments for a parent post given mime-type.
	 * @old `Media::getAttachments()`
	 * @old `Attachment::get()`
	 *
	 * @param mixed $parent
	 * @param null|string $mime_type
	 * @param null|array $fallback
	 * @return null|array
	 */
	public static function list(
		mixed             $parent    = NULL,
		null|string|array $mime_type = NULL,
		?array            $fallback  = [],
	): ?array {

		if ( ! $post = Post::get( $parent ) )
			return $fallback;

		return get_children( [
			'post_mime_type' => $mime_type ?? 'image',
			'post_parent'    => $post->ID,
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'numberposts'    => -1,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		] );
	}

	// `public static function viewable( $attachment ) {}`
	// `public static function link( $attachment ) {}`
	// `public static function shortlink( $attachment ) {}`
	// `public static function summary( $attachment, $context = NULL ) {}`
	// `public static function select( $mime = NULL, $context = NULL ) {} // Media::selectAttachment();`

	/**
	 * Retrieves the user capability for a given attachment.
	 * NOTE: caches the result
	 *
	 * @param mixed $attachment
	 * @param string $capability
	 * @param int|object $user_id
	 * @param bool $fallback
	 * @return bool
	 */
	public static function can(
		mixed   $attachment,
		?string $capability,
		?int    $user_id  = NULL,
		bool    $fallback = FALSE,
	): bool {

		return Post::can( $attachment, $capability, $user_id, $fallback );
	}

	/**
	 * Retrieves the URL for editing a given attachment.
	 *
	 * @param mixed $attachment
	 * @param array $extra
	 * @param false|string $fallback
	 * @return false|string
	 */
	public static function edit( mixed $attachment, array $extra = [], false|string $fallback = FALSE ): false|string
	{
		return Post::edit( $attachment, $extra, $fallback );
	}

	/**
	 * Retrieves mime type given an attachment ID or attachment object.
	 *
	 * @param mixed $attachment
	 * @param false|string $fallback
	 * @return false|string
	 */
	public static function type( mixed $attachment = NULL, false|string $fallback = FALSE ): false|string
	{
		if ( $post = Post::get( $attachment ) )
			return $post->post_mime_type;

		return $fallback;
	}

	/**
	 * Retrieves attachment title given an attachment ID or attachment object.
	 *
	 * @param mixed $attachment
	 * @param null|false|string $fallback
	 * @param bool $filter
	 * @return null|false|string
	 */
	public static function title(
		mixed             $attachment = NULL,
		null|false|string $fallback   = NULL,
		bool              $filter     = TRUE,
	): null|false|string {

		return Post::title( $attachment, $fallback, $filter );
	}

	public static function caption( mixed $attachment = NULL, false|string $fallback = FALSE ): false|string
	{
		if ( $post = Post::get( $attachment ) )
			return wp_get_attachment_caption( $post->ID );

		return $fallback;
	}

	/**
	 * Retrieves attachment rest route given an attachment ID or attachment object.
	 *
	 * @param mixed $post
	 * @param null|string $suffix
	 * @return false|string $route
	 */
	public static function getRestRoute( mixed $post = NULL, ?string $suffix = NULL ): false|string
	{
		return Post::getRestRoute( $post, $suffix );
	}

	// old: `->get_attachment_urls()`
	public static function getURLs(
		mixed   $parent    = NULL,
		?string $mime_type = 'image',
		?array  $wpupload  = NULL,
	): array {

		$wpupload ??= wp_get_upload_dir();
		$list     = [];

		foreach ( self::list( $parent, $mime_type ) as $attachment ) {

			if ( ! $file = get_post_meta( $attachment->ID, '_wp_attached_file', TRUE ) )
				continue;

			if ( Core\Text::has( $file, $wpupload['basedir'] ) )
				$url = str_replace( $wpupload['basedir'], $wpupload['baseurl'], $file );

			else
				$url = $wpupload['baseurl']."/$file";

			$list[] = [
				'ID'   => $attachment->ID,
				'file' => $file,
				'url'  => apply_filters( 'wp_get_attachment_url', $url, $attachment->ID ),
			];
		}

		return $list;
	}
}
