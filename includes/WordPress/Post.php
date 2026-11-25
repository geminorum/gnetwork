<?php namespace geminorum\gNetwork\WordPress;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork\Core;

class Post extends Core\Base
{
	/**
	 * Retrieves the post object given relative data.
	 *
	 * @param mixed $data
	 * @return false|object
	 */
	public static function get( mixed $data = NULL ): false|object
	{
		if ( FALSE === $data || 0 === $data )
			return FALSE;

		if ( $data instanceof \WP_Post )
			return $data;

		if ( is_wp_error( $data ) )
			return FALSE;

		// handling dummy posts!
		if ( '-9999' == $data )
			$data = NULL;

		if ( $post = get_post( $data ) )
			return $post;

		if ( is_null( $data ) && is_admin() && ( $query = (int) self::req( 'post' ) ) )
			return get_post( $query );

		return FALSE;
	}

	/**
	 * Retrieves post type given a post ID or post object.
	 *
	 * @source `get_post_type()`
	 *
	 * @param mixed $post
	 * @return false|string
	 */
	public static function type( mixed $post = NULL ): false|string
	{
		if ( $post = self::get( $post ) )
			return $post->post_type;

		return FALSE;
	}

	/**
	 * Determines whether a post is publicly viewable.
	 * @source `is_post_publicly_viewable()` @since WP 5.7.0
	 *
	 * @param mixed $post
	 * @return bool
	 */
	public static function viewable( mixed $post = NULL ): bool
	{
		if ( ! $post = self::get( $post ) )
			return FALSE;

		return PostType::viewable( $post->post_type )
			&& Status::viewable( get_post_status( $post ) );
	}

	/**
	 * Retrieves the user capability for a given post.
	 * NOTE: caches the result
	 *
	 * @param mixed $post
	 * @param string $capability
	 * @param null|int|object $user_id
	 * @param bool $fallback
	 * @return bool
	 */
	public static function can(
		mixed           $post,
		?string         $capability,
		null|int|object $user_id  = NULL,
		bool            $fallback = FALSE,
	): bool {

		static $cache = [];

		if ( is_null( $capability ) )
			return TRUE;

		else if ( ! $capability )
			return $fallback;

		if ( ! $post = self::get( $post ) )
			return $fallback;

		// handling dummy posts!
		if ( '-9999' == $post->ID )
			return $fallback;

		/**
		 * The post-type is not registered, so it may not be reliable
		 * to check the capability against an unregistered post-type.
		 */
		if ( ! PostType::exists( $post ) )
			return $fallback;

		if ( is_null( $user_id ) )
			$user_id = get_current_user_id();

		else if ( is_object( $user_id ) )
			$user_id = $user_id->ID;

		if ( ! $user_id )
			return user_can( $user_id, $capability, $post->ID );

		if ( isset( $cache[$user_id][$post->ID][$capability] ) )
			return $cache[$user_id][$post->ID][$capability];

		$can = user_can( $user_id, $capability, $post->ID );

		return $cache[$user_id][$post->ID][$capability] = $can;
	}

	/**
	 * Retrieves post title given a post ID or post object.
	 *
	 * @old `PostType::getPostTitle()`
	 *
	 * @param mixed $post
	 * @param false|string $fallback
	 * @param bool $filter
	 * @return string
	 */
	public static function title(
		mixed             $post     = NULL,
		null|false|string $fallback = NULL,
		bool              $filter   = TRUE,
	): string {

		if ( ! $post = self::get( $post ) )
			return '';

		$title = $filter ? apply_filters( 'the_title', $post->post_title, $post->ID ) : $post->post_title;

		if ( ! empty( $title ) )
			return $title;

		if ( FALSE === $fallback )
			return '';

		if ( is_null( $fallback ) )
			return __( '(Untitled)' );

		return $fallback;
	}

	/**
	 * Retrieves post link given a post ID or post object.
	 *
	 * @old `PostType::getPostLink()`
	 *
	 * @param mixed $post
	 * @param false|string $fallback
	 * @param string|array $statuses
	 * @return false|string
	 */
	public static function link(
		mixed             $post     = NULL,
		false|string      $fallback = FALSE,
		null|string|array $statuses = NULL,
	): false|string {

		if ( ! $post = self::get( $post ) )
			return FALSE;

		$status = get_post_status( $post );

		if ( is_null( $statuses ) && ! Status::viewable( $status ) )
			return $fallback;

		if ( $statuses && ! in_array( $status, (array) $statuses, TRUE ) )
			return $fallback;

		return apply_filters( 'the_permalink', get_permalink( $post ), $post );
	}

	/**
	 * Retrieves the URL for editing a given post.
	 * @ref `get_edit_post_link()`
	 * @old `WordPress::getPostEditLink()`
	 *
	 * @param int|object $post
	 * @param array $extra
	 * @param false|string $fallback
	 * @return false|string
	 */
	public static function edit( $post, $extra = [], $fallback = FALSE ): false|string
	{
		if ( ! $post = self::get( $post ) )
			return $fallback;

		if ( ! $object = PostType::object( $post ) )
			return $fallback;

		if ( ! self::can( $post, 'edit_post' ) )
			return $fallback;

		if ( empty( $extra['action'] ) && ! \in_array( $post->post_type, [ 'revision' ], TRUE ) )
			$extra['action'] = 'edit';

		$link = $fallback;

		// NOTE: default is `post.php?post=%d`
		if ( ! empty( $object->_edit_link ) )
			$link = add_query_arg( $extra, admin_url( sprintf( $object->_edit_link, $post->ID ) ) );

		return apply_filters( 'get_edit_post_link', $link, $post->ID, 'display' );
	}

	/**
	 * Generates HTML link for given post.
	 *
	 * @param null|int|string|object $post
	 * @param null|false|string $title
	 * @param bool|string $fallback
	 * @return false|string
	 */
	public static function htmlLink( $post, $title = NULL, $fallback = FALSE ): false|string
	{
		if ( ! $post = self::get( $post ) )
			return $fallback;

		if ( ! $url = self::link( $post, FALSE ) )
			return $fallback;

		if ( FALSE === $title )
			return $url;

		if ( is_null( $title ) )
			$title = self::title( $post );

		return Core\HTML::tag( 'a', [
			'href'  => $url,
			'class' => [ '-post', '-post-link' ],
			'data'  => [
				'post_id'  => $post->ID,
				'posttype' => $post->post_type,
			],
		], $title );
	}

	/**
	 * Retrieves post short-link given a post ID or post object.
	 * OLD: `Core\WordPress::getPostShortLink()`
	 *
	 * @param int|object $post
	 * @param array $extra
	 * @param false|string $fallback
	 * @return false|string
	 */
	public static function shortlink( $post, $extra = [], $fallback = FALSE ): false|string
	{
		if ( ! $post = self::get( $post ) )
			return $fallback;

		// Filters whether to preempt generating a short-link for the given post.
		$filtered = apply_filters( 'pre_get_shortlink', FALSE, $post->ID, 'post', TRUE );

		if ( FALSE !== $filtered )
			return $extra ? add_query_arg( $extra, $filtered ) : $filtered;

		return add_query_arg( array_merge( [ 'p' => $post->ID ], $extra ), get_bloginfo( 'url' ) );
	}

	/**
	 * Retrieves Media Administration Screen URL for given post.
	 * NOTE: `upload.php` needs `upload_files` capability!
	 * @OLD: `Core\WordPress::getPostAttachmentsLink()`
	 * @OLD: `WordPress\Post::mediaLink()`
	 *
	 * @param mixed $post
	 * @param array $extra
	 * @param false|string $fallback
	 * @return false|string
	 */
	public static function mediaURL( mixed $post, array $extra = [], false|string $fallback = FALSE ): false|string
	{
		if ( ! current_user_can( 'upload_files' ) )
			return $fallback;

		if ( ! $post = self::get( $post ) )
			return $fallback;

		return add_query_arg( array_merge( [ 'post_parent' => $post->ID ], $extra ), admin_url( 'upload.php' ) );
	}

	/**
	 * Retrieves Add New Media Administration Screen URL for given post.
	 * NOTE: `media-new.php` needs `upload_files` capability!
	 *
	 * @param int|object $post
	 * @param array $extra
	 * @param false|string $fallback
	 * @return false|string
	 */
	public static function mediaUploadURL( $post, $extra = [], $fallback = FALSE ): false|string
	{
		if ( ! current_user_can( 'upload_files' ) )
			return $fallback;

		if ( ! $post = self::get( $post ) )
			return $fallback;

		return add_query_arg( array_merge( [ 'post_id' => $post->ID ], $extra ), admin_url( 'media-new.php' ) );
	}

	#[\Deprecated( 'USE `WordPress\Post::mediaURL()`')]
	public static function mediaLink( mixed $post, array $extra = [], false|string $fallback = FALSE ): false|string
	{
		return self::mediaURL( $post, $extra = [], $fallback = FALSE );
	}

	public static function endpointURL( string $endpoint, mixed $post, ?string $data = NULL, array $extra = [], false|string $fallback = FALSE ): false|string
	{
		if ( ! $post = self::get( $post ) )
			return $fallback;

		if ( ! $link = get_permalink( $post ) )
			return $fallback;

		if ( $GLOBALS['wp_rewrite']->using_permalinks()
			&& ! in_array( $post->post_status, [ 'draft', 'pending', 'auto-draft', 'future' ] ) ) {

			$link = Core\URL::trail( $link ).$endpoint.( $data ? ( '/'.$data ) : '' );

			return $extra ? add_query_arg( $extra, $link ) : $link;
		}

		return add_query_arg( array_merge( $extra, [ $endpoint => $data ?? '' ] ), $link );
	}

	/**
	 * Retrieves a contextual link given a post ID or post object.
	 *
	 * @param mixed $post
	 * @param string $context
	 * @return false|string
	 */
	public static function overview( mixed $post, ?string $context = NULL ): false|string
	{
		if ( ! $post = self::get( $post ) )
			return FALSE;

		$filtered = apply_filters( 'nucleus_post_overview_pre_link', NULL, $post, $context );

		if ( ! is_null( $filtered ) )
			return $filtered;

		if ( is_admin() && ( $edit = self::edit( $post ) ) )
			return $edit;

		if ( PostType::viewable( $post->post_type ) )
			return self::link( $post, FALSE );

		return FALSE;
	}

	/**
	 * Retrieves a contextual summary given a post ID or post object.
	 *
	 * @param mixed $post
	 * @param string $context
	 * @return false|array
	 */
	public static function summary( mixed $post, ?string $context = NULL ): false|array
	{
		if ( ! $post = self::get( $post ) )
			return FALSE;

		$posttype  = PostType::object( $post );
		$timestamp = get_post_timestamp( $post );

		return [
			'_id'         => $post->ID,
			'_type'       => $post->post_type,
			'_rest'       => PostType::getRestRoute( $posttype ),
			'_base'       => $posttype->rest_base,
			'type'        => $posttype->label,
			'viewable'    => PostType::viewable( $post->post_type ),
			'author'      => User::getTitleRow( $post->post_author ),
			'title'       => self::fullTitle( $post ),
			'link'        => self::overview( $post, $context ),
			'date'        => wp_date( get_option( 'date_format' ), $timestamp ),
			'time'        => wp_date( get_option( 'time_format' ), $timestamp ),
			'ago'         => $timestamp ? human_time_diff( $timestamp ) : FALSE,
			'image'       => self::image( $post, $context ),
			'description' => wpautop( apply_filters( 'html_format_i18n', $post->post_excerpt ) ),
		];
	}

	/**
	 * Retrieves a post given its title.
	 *
	 * @see `get_page_by_title()`
	 * @source https://make.wordpress.org/core/2023/03/06/get_page_by_title-deprecated/
	 *
	 * @param string $title
	 * @param string|array $posttype
	 * @param string $fields
	 * @param string|array $status
	 * @return array
	 */
	public static function getByTitle(
		string            $title,
		null|string|array $posttype = NULL,
		?string           $fields   = NULL,
		null|string|array $status   = NULL,
	): array {

		if ( ! $title = trim( $title ) )
			return [];

		$args = [
			'title'          => $title,
			'fields'         => $fields ?? 'ids',
			'post_type'      => $posttype ?? 'any',
			'post_status'    => $status ?? 'all',
			'orderby'        => 'post_date ID',
			'order'          => 'ASC',
			'posts_per_page' => -1,

			'no_found_rows'          => TRUE,
			'ignore_sticky_posts'    => TRUE,
			'update_post_term_cache' => FALSE,
			'update_post_meta_cache' => FALSE,
		];

		$query = new \WP_Query();
		return $query->query( $args );
	}

	// @old: `WordPress\PostType::getIDbySlug()`
	public static function getIDbyURL( mixed $url, string $posttype = 'post' ): false|int
	{
		if ( ! $url = Core\Text::force( $url ) )
			return FALSE;

		$encoded   = rawurlencode( urldecode( $url ) );
		$sanitized = sanitize_title( basename( $encoded ) );

		return self::getIDbySlug( $sanitized, $posttype );
	}

	// @old: `WordPress\PostType::getIDbySlug()`
	public static function getIDbySlug( string $slug, string $posttype = 'post' ): false|int
	{
		static $cache = [];

		if ( ! $slug = Core\Text::force( $slug ) )
			return FALSE;

		if ( isset( $cache[$posttype] ) && array_key_exists( $slug, $cache[$posttype] ) )
			return $cache[$posttype][$slug];

		global $wpdb;

		$id = $wpdb->get_var( $wpdb->prepare( "
			SELECT ID
			FROM {$wpdb->posts}
			WHERE post_name = %s
			AND post_type = %s
		", $slug, $posttype ) );

		return $cache[$posttype][$slug] = $id ?: FALSE;
	}

	// @old: `WordPress\PostType::getLastRevisionID()`
	public static function getLastRevisionID( mixed $post ): false|int
	{
		if ( ! $post = self::get( $post ) )
			return FALSE;

		global $wpdb;

		$id = $wpdb->get_var(
			$wpdb->prepare( "
				SELECT ID
				FROM {$wpdb->posts}
				WHERE post_parent = %s
				AND post_type = 'revision'
				AND post_status = 'inherit'
				ORDER BY post_date DESC
			", $post->ID )
		);

		return $id ?: FALSE;
	}

	/**
	 * Updates the post-type for the given post.
	 * Also accepts post and post-type objects
	 * and checks if it's a different post-type
	 *
	 * @source `set_post_type()`
	 *
	 * @param mixed $post
	 * @param string|object $posttype
	 * @return bool
	 */
	public static function setPostType( mixed $post, string|object $posttype ): bool
	{
		global $wpdb;

		if ( ! $posttype = PostType::object( $posttype ) )
			return FALSE;

		if ( ! $post = self::get( $post ) )
			return FALSE;

		if ( $posttype->name === $post->post_type )
			return TRUE;

		$success = $wpdb->update( $wpdb->posts,
			[ 'post_type' => sanitize_post_field( 'post_type', $posttype->name, $post->ID, 'db' ) ],
			[ 'ID'        => $post->ID ]
		);

		clean_post_cache( $post );

		return (bool) $success;
	}

	/**
	 * Retrieves a post object default properties.
	 *
	 * @return array
	 */
	public static function props(): array
	{
		return [
			'ID'                    => NULL,
			'post_author'           => 0,
			'post_date'             => '0000-00-00 00:00:00',
			'post_date_gmt'         => '0000-00-00 00:00:00',
			'post_content'          => '',
			'post_title'            => '',
			'post_excerpt'          => '',
			'post_status'           => 'publish',
			'comment_status'        => 'open',
			'ping_status'           => 'open',
			'post_password'         => '',
			'post_name'             => '',
			'to_ping'               => '',
			'pinged'                => '',
			'post_modified'         => '0000-00-00 00:00:00',
			'post_modified_gmt'     => '0000-00-00 00:00:00',
			'post_content_filtered' => '',
			'post_parent'           => 0,
			'guid'                  => '',
			'menu_order'            => 0,
			'post_type'             => 'post',
			'post_mime_type'        => '',
			'comment_count'         => 0,
		];
	}

	/**
	 * Retrieves post rest route given a post ID or post object.
	 *
	 * @param mixed $post
	 * @return false|string
	 */
	public static function getRestRoute( mixed $post = NULL ): false|string
	{
		if ( ! $post = self::get( $post ) )
			return FALSE;

		if ( ! $object = PostType::object( $post ) )
			return FALSE;

		if ( ! $object->show_in_rest )
			return FALSE;

		return sprintf( '/%s/%s/%d',
			$object->rest_namespace,
			$object->rest_base ?: $object->name,
			$post->ID,
		);
	}

	/**
	 * Retrieves post full title given a post ID or post object.
	 *
	 * @param mixed $post
	 * @param bool|string $linked
	 * @param string $separator
	 * @return string
	 */
	public static function fullTitle( mixed $post, bool|string $linked = FALSE, ?string $separator = NULL ): string
	{
		if ( ! $post = self::get( $post ) )
			return '';

		$title = self::title( $post );

		if ( 'overview' === $linked )
			$title = Core\HTML::tag( 'a', [
				'href'  => self::overview( $post, 'overview' ),
				'class' => [ '-overview', 'do-colorbox-iframe' ],
			], $title );

		else if ( 'edit' === $linked )
			$title = Core\Link::get( $title, get_edit_post_link( $post, 'edit' ) );

		else if ( $linked )
			$title = Core\Link::get( $title, self::link( $post ) );

		return self::getParentTitles( $post, $title, $linked, $separator );
	}

	/**
	 * Retrieves post parent titles given a post ID or post object.
	 * NOTE: parent post type can be different
	 *
	 * @param mixed $post
	 * @param string $suffix
	 * @param false|string $linked
	 * @param string $separator
	 * @return string
	 */
	public static function getParentTitles( mixed $post, string $suffix = '', false|string $linked = FALSE, ?string $separator = NULL ): string
	{
		if ( ! $post = self::get( $post ) )
			return $suffix;

		if ( ! $post->post_parent )
			return $suffix;

		if ( is_null( $separator ) )
			$separator = Core\L10n::rtl() ? ' &rsaquo; ' : ' &lsaquo; ';

		$current = $post->ID;
		$parents = [];
		$parent  = TRUE;

		while ( $parent ) {

			$object = self::get( (int) $current );

			if ( 'edit' === $linked )
				$link = get_edit_post_link( $object, 'edit' );

			else if ( 'overview' === $linked )
				$link = self::overview( $object, 'overview' );

			else
				$link = self::link( $object );

			if ( $object && $object->post_parent )
				$parents[] = $linked && $link
					? Core\Link::get( self::title( $object->post_parent ), $link )
					: self::title( $object->post_parent );

			else
				$parent = FALSE;

			if ( $object )
				$current = $object->post_parent;
		}

		if ( empty( $parents ) )
			return $suffix;

		return Strings::getJoined(
			array_reverse( $parents ),
			'',
			$suffix ? ( $separator.$suffix ) : '',
			'',
			$separator,
		);
	}

	/**
	 * Retrieves meta-data for a given post.
	 * TODO: migrate to `WordPress\ObjectMeta`
	 *
	 * @param mixed $post
	 * @param bool|array $keys `false` for all meta
	 * @param bool $single
	 * @return false|array
	 */
	public static function getMeta( mixed $post, false|array $keys = FALSE, bool $single = TRUE ): false|array
	{
		if ( ! $post = self::get( $post ) )
			return FALSE;

		$list = [];

		if ( FALSE === $keys ) {

			if ( $single ) {

				foreach ( (array) get_metadata( 'post', $post->ID ) as $key => $meta )
					$list[$key] = maybe_unserialize( $meta[0] );

			} else {

				foreach ( (array) get_metadata( 'post', $post->ID ) as $key => $meta )
					foreach ( $meta as $offset => $value )
						$list[$key][$offset] = maybe_unserialize( $value );
			}

		} else {

			foreach ( $keys as $key => $default )
				$list[$key] = get_metadata( 'post', $post->ID, $key, $single ) ?: $default;
		}

		return $list;
	}

	/**
	 * Retrieves post meta field for a post, by Regular Expression match on the key.
	 * @source https://gist.github.com/rmpel/8b103a5dd360a5000e4d4f9aa22e2787
	 * TODO: migrate to `WordPress\ObjectMeta`
	 *
	 * @param int $post_id
	 * @param string $regexp The regexp to match the meta key against. One capture-group allowed for key-ing the results. Full meta_key is used if no capture-groups in the expression.
	 * @param bool $single Optional. Whether to return an array of single values. Default false.
	 * @return \WP_Error|array Will be an array with either scalars or arrays based on `$single`. Contains the individual meta_value results of get_post_meta. Will be WP_Error in case the regular expression fails to validate.
	 */
	public static function getMetaByRegexp( int $post_id, string $regexp, bool $single = FALSE ): array|object
	{
		global $wpdb;

		if ( FALSE === preg_match( $regexp, '' ) )
			return new \WP_Error( 'regexp_invalid', 'Please supply a valid regexp, the current expression is missing boundaries', [ $regexp ] );

		$start   = substr( $regexp, 0, 1 );
		$end     = strrpos( $regexp, $start );      // position of closing boundary
		$options = substr( $regexp, $end + 1 );     // the part between the boundaries
		$trimmed = substr( $regexp, 1, $end - 1 );  // the part between the boundaries

		// MY-SQL regexp is always case insensitive, so in case of no `/i` flag, MY-SQL might report too many rows, these are then filtered by PHP,
		// Flags `m` and `s` are for multiline matching. `meta_keys` are never multiline, do, we can ignore those.
		// Flag `x` modified the way whitespace is handled, single `meta_keys` cannot have whitespace, we ignore those too.
		// Flag `e` (eval) makes no sense whatsoever in this context, do we ignore that as well.
		$options = FALSE !== strpos( $options, 'i' ) ? 'i' : '';
		$regexp  = $start.$trimmed.$start.$options;

		$meta = [];
		$keys = $wpdb->get_col( $wpdb->prepare( "
			SELECT meta_key
			FROM {$wpdb->postmeta}
			WHERE meta_key REGEXP %s
			AND post_id = %d
		", $trimmed, $post_id ) );

		foreach ( $keys as $key )
			if ( preg_match( $regexp, $key, $m ) )
				$meta[isset( $m[1] ) ? $m[1] : $m[0]] = get_post_meta( $post_id, $m[0], $single );

		return $meta;
	}

	// @old: `WordPress\PostType::getParentPostID()`
	public static function getParent( mixed $post = NULL, bool $object = TRUE ): false|int
	{
		if ( ! $post = self::get( $post ) )
			return FALSE;

		if ( empty( $post->post_parent ) )
			return FALSE;

		if ( $object )
			return self::get( $post->post_parent );

		return (int) $post->post_parent;
	}

	/**
	 * Updates the parent for the given post.
	 * NOTE: directly updates db to avoid `wp_update_post()`
	 *
	 * @param int $post_id
	 * @param int $parent_id
	 * @param bool $checks
	 * @return bool
	 */
	public static function setParent( int $post_id, int $parent_id, bool $checks = TRUE ): bool
	{
		global $wpdb;

		if ( $checks ) {

			if ( ! $post = self::get( $post_id ) )
				return FALSE;

			if ( ! $parent = self::get( $parent_id ) )
				return FALSE;

			$post_id   = $post->ID;
			$parent_id = $parent->ID;
		}

		if ( ! $wpdb->update( $wpdb->posts, [ 'post_parent' => $parent_id ], [ 'ID' => $post_id ] ) )
			return FALSE;

		clean_post_cache( $post_id );

		return TRUE;
	}

	// @old: `WordPress\PostType::newPostFromTerm()`
	public static function newByTerm( mixed $term, ?string $taxonomy = NULL, string $posttype = 'post', ?int $user_id = NULL ): int|object
	{
		if ( ! $term = Term::get( $term, $taxonomy ?: '' ) )
			return FALSE;

		$new_post = [
			'post_title'   => $term->name,
			'post_name'    => $term->slug,
			'post_content' => $term->description,
			'post_status'  => 'pending',
			'post_author'  => $user_id ?? get_current_user_id(),
			'post_type'    => $posttype,
		];

		return wp_insert_post( $new_post );
	}

	public static function image(
		mixed   $post,
		?string $context      = NULL,
		mixed   $size         = NULL,
		?int    $thumbnail_id = NULL,
	): false|string {

		if ( ! $post = self::get( $post ) )
			return FALSE;

		$filtered = apply_filters( 'nucleus_post_image_pre_src',
			NULL,
			$post,
			$context,
			$size,
			$thumbnail_id,
		);

		if ( ! is_null( $filtered ) )
			return $filtered;

		if ( ! $thumbnail_id ??= PostType::getThumbnailID( $post->ID ) )
			return FALSE;

		$size ??= Media::getAttachmentImageDefaultSize( $post->post_type );

		if ( ! $image = image_downsize( $thumbnail_id, $size ) )
			return FALSE;

		if ( isset( $image[0] ) )
			return $image[0];

		return FALSE;
	}

	/**
	 * Returns default post information to use when populating the “Write Post” form.
	 * @source `get_default_post_to_edit()`
	 *
	 * @param string $posttype
	 * @return object
	 */
	public static function defaultToEdit( string $posttype ): object
	{
		$post                 = new \stdClass();
		$post->ID             = 0;
		$post->post_author    = '';
		$post->post_date      = '';
		$post->post_date_gmt  = '';
		$post->post_password  = '';
		$post->post_name      = '';
		$post->post_type      = $posttype;
		$post->post_status    = 'draft';
		$post->to_ping        = '';
		$post->pinged         = '';
		$post->comment_status = get_default_comment_status( $posttype );
		$post->ping_status    = get_default_comment_status( $posttype, 'pingback' );
		$post->post_pingback  = get_option( 'default_pingback_flag' );
		$post->post_category  = 0; // get_option( 'default_category' );
		$post->page_template  = 'default';
		$post->post_parent    = 0;
		$post->menu_order     = 0;
		$post                 = new \WP_Post( $post );

		$post->post_title   = (string) apply_filters( 'default_title', esc_html( self::unslash( self::req( 'post_title' ) ) ), $post );
		$post->post_content = (string) apply_filters( 'default_content', esc_html( self::unslash( self::req( 'content' ) ) ), $post );
		$post->post_excerpt = (string) apply_filters( 'default_excerpt', esc_html( self::unslash( self::req( 'excerpt' ) ) ), $post );

		return $post;
	}

	// OLD: `WordPress\PostType::supportBlocksByPost()`
	public static function supportBlocks( mixed $post ): bool
	{
		if ( ! function_exists( 'use_block_editor_for_post' ) )
			return FALSE;

		if ( ! $post = self::get( $post ) )
			return FALSE;

		return use_block_editor_for_post( $post );
	}

	public static function publishedInLast( mixed $post, int $in, ?int $modulus = NULL ): bool
	{
		if ( ! $post = self::get( $post ) )
			return FALSE;

		if ( ! $in )
			return FALSE;

		$publish  = strtotime( $post->post_date_gmt );
		$modified = strtotime( $post->post_modified_gmt );

		return ( $modified < $publish + ( absint( $in ) * ( $modulus ?? MINUTE_IN_SECONDS ) ) );
	}
}
