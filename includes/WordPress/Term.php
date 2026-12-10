<?php namespace geminorum\gNetwork\WordPress;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork\Core;

class Term extends Core\Base
{

	// TODO: `Term::setParent()`

	/**
	 * Retrieves the term object given relative data.
	 *
	 * @param mixed $data
	 * @param string $taxonomy
	 * @return false|object
	 */
	public static function get( mixed $data = NULL, string $taxonomy = '' ): false|object
	{
		if ( FALSE === $data || 0 === $data )
			return FALSE;

		if ( $data instanceof \WP_Term )
			return $data;

		if ( is_wp_error( $data ) )
			return FALSE;

		if ( ! $data ) {

			if ( is_admin() ) {

				if ( is_null( $data ) && ( $query = self::req( 'tag_ID' ) ) )
					return self::get( (int) $query, $taxonomy );

				return FALSE;
			}

			if ( 'category' == $taxonomy && ! is_category() )
				return FALSE;

			if ( 'post_tag' == $taxonomy && ! is_tag() )
				return FALSE;

			if ( ! in_array( $taxonomy, [ 'category', 'post_tag' ] )
				&& ! is_tax( $taxonomy ) )
					return FALSE;

			if ( ! $data = get_queried_object_id() )
				return FALSE;
		}

		if ( is_numeric( $data ) )
			// $term = get_term_by( 'id', $data, $taxonomy );
			$term = get_term( (int) $data, $taxonomy ); // allows for empty taxonomy

		else if ( $taxonomy )
			$term = get_term_by( 'slug', $data, $taxonomy );

		else
			$term = get_term( $data, $taxonomy ); // allows for empty taxonomy

		if ( ! $term || is_wp_error( $term ) )
			return FALSE;

		return $term;
	}

	/**
	 * Retrieves the user capability for a given term.
	 * NOTE: caches the results
	 *
	 * @param mixed $term
	 * @param null|string $capability
	 * @param null|int $user_id
	 * @param bool $fallback
	 * @return bool
	 */
	public static function can( mixed $term, ?string $capability, ?int $user_id = NULL, bool $fallback = FALSE ): bool
	{
		static $cache = [];

		if ( is_null( $capability ) )
			return TRUE;

		else if ( ! $capability )
			return $fallback;

		if ( ! $term = self::get( $term ) )
			return $fallback;

		/**
		 * The taxonomy is not registered, so it may not be reliable
		 * to check the capability against an unregistered taxonomy.
		 */
		if ( ! Taxonomy::exists( $term ) )
			return $fallback;

		if ( is_null( $user_id ) )
			$user_id = get_current_user_id();

		else if ( is_object( $user_id ) )
			$user_id = $user_id->ID;

		if ( ! $user_id )
			return user_can( $user_id, $capability, $term->term_id );

		if ( isset( $cache[$user_id][$term->term_id][$capability] ) )
			return $cache[$user_id][$term->term_id][$capability];

		$can = user_can( $user_id, $capability, $term->term_id );

		return $cache[$user_id][$term->term_id][$capability] = $can;
	}

	/**
	 * Retrieves term title given a term ID or term object.
	 * @old `Taxonomy::getTermTitle()`
	 *
	 * @param mixed $term
	 * @param null|false|string $fallback
	 * @param bool $filter
	 * @return string
	 */
	public static function title( mixed $term, null|false|string $fallback = NULL, bool $filter = TRUE ): null|false|string
	{
		if ( ! $term = self::get( $term ) )
			return '';

		$title = $filter
			? sanitize_term_field( 'name', $term->name, $term->term_id, $term->taxonomy, 'display' )
			: $term->name;

		if ( ! empty( $title ) )
			return $title;

		if ( FALSE === $fallback )
			return '';

		if ( is_null( $fallback ) )
			return __( '(Untitled)' );

		return $fallback;
	}

	/**
	 * Retrieves term parent titles given a term ID or term object.
	 * NOTE: parent post-type can be different
	 *
	 * @param mixed $term
	 * @param string $suffix
	 * @param false|string $linked
	 * @param string $separator
	 * @return string
	 */
	public static function getParentTitles( mixed $term, string $suffix = '', false|string $linked = FALSE, ?string $separator = NULL ): string
	{
		if ( ! $term = self::get( $term ) )
			return $suffix;

		if ( ! $term->parent )
			return $suffix;

		if ( is_null( $separator ) )
			$separator = Core\L10n::rtl() ? ' &rsaquo; ' : ' &lsaquo; ';

		$current = $term->term_id;
		$parents = [];
		$parent  = TRUE;

		while ( $parent ) {

			$object = self::get( (int) $current );
			$edit   = self::edit( $object );
			$link   = ( $edit && 'edit' === $linked ) ? $edit : self::link( $object );

			if ( $object && $object->parent )
				$parents[] = $linked && $link
					? Core\Link::get( self::title( $object->parent ), $link )
					: self::title( $object->parent );

			else
				$parent = FALSE;

			if ( $object )
				$current = $object->parent;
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
	 * Retrieves term taxonomy given a term ID or term object.
	 *
	 * @param mixed $term
	 * @return false|string
	 */
	public static function taxonomy( mixed $term ): false|string
	{
		if ( $object = self::get( $term ) )
			return $object->taxonomy;

		return FALSE;
	}

	/**
	 * Retrieves term link given a term ID or term object.
	 *
	 * @param mixed $term
	 * @param null|false|string $fallback
	 * @return null|false|string
	 */
	public static function link( mixed $term, null|false|string $fallback = NULL ): null|false|string
	{
		if ( ! $term = self::get( $term ) )
			return $fallback;

		if ( ! $url = get_term_link( $term, $term->taxonomy ) )
			return $fallback;

		return $url;
	}

	/**
	 * Retrieves the URL for editing a given term.
	 * @ref `get_edit_term_link()`
	 * @old `WordPress::getEditTaxLink()`
	 *
	 * @param mixed $term
	 * @param array $extra
	 * @param null|false|string $fallback
	 * @return null|false|string
	 */
	public static function edit( mixed $term, array $extra = [], null|false|string $fallback = FALSE ): null|false|string
	{
		if ( ! $term = self::get( $term ) )
			return $fallback;

		if ( ! self::can( $term, 'edit_term' ) )
			return $fallback;

		$link = add_query_arg( array_merge( [
			'taxonomy' => $term->taxonomy,
			'tag_ID'   => $term->term_id,
		], $extra ), admin_url( 'term.php' ) );

		return apply_filters( 'get_edit_term_link',
			$link,
			$term->term_id,
			$term->taxonomy,
			'',
		);
	}

	/**
	 * Retrieves term short-link given a term ID or term object.
	 * OLD: `Core\WordPress::getTermShortLink()`
	 *
	 * @param mixed $term
	 * @param array $extra
	 * @param null|false|string $fallback
	 * @return null|false|string
	 */
	public static function shortlink( mixed $term, $extra = [], null|false|string $fallback = FALSE ): null|false|string
	{
		if ( ! $term = self::get( $term ) )
			return $fallback;

		return add_query_arg( array_merge( [
			't' => $term->term_id,
		], $extra ), get_bloginfo( 'url' ) );
	}

	public static function endpointURL( string $endpoint, mixed $term, ?string $data = NULL, array $extra = [], null|false|string $fallback = FALSE ): null|false|string
	{
		if ( ! $term = self::get( $term ) )
			return $fallback;

		if ( ! $link = get_term_link( $term, $term->taxonomy ) )
			return $fallback;

		if ( $GLOBALS['wp_rewrite']->using_permalinks() ) {

			$link = Core\URL::trail( $link ).$endpoint.( $data ? ( '/'.$data ) : '' );

			return $extra ? add_query_arg( $extra, $link ) : $link;
		}

		return add_query_arg( array_merge( $extra, [ $endpoint => $data ?? '' ] ), $link );
	}

	/**
	 * Retrieves a contextual link given a term id or term object.
	 *
	 * @param mixed $term
	 * @param null|string $context
	 * @return false|string
	 */
	public static function overview( mixed $term, ?string $context = NULL ): false|string
	{
		if ( ! $term = self::get( $term ) )
			return FALSE;

		$filtered = apply_filters( 'nucleus_term_overview_pre_link',
			NULL,
			$term,
			$context,
		);

		if ( ! is_null( $filtered ) )
			return $filtered;

		if ( is_admin() && ( $edit = self::edit( $term ) ) )
			return $edit;

		if ( Taxonomy::viewable( $term->taxonomy ) )
			return self::link( $term, FALSE );

		return FALSE;
	}

	/**
	 * Generates HTML link for given term.
	 *
	 * @param mixed $term
	 * @param null|false|string $title
	 * @param null|false|string $fallback
	 * @return null|false|string
	 */
	public static function htmlLink( mixed $term, null|false|string $title = NULL, null|false|string $fallback = FALSE ): null|false|string
	{
		if ( ! $term = self::get( $term ) )
			return $fallback;

		// NOTE: `get_term_link()` does not handle well if taxonomy no longer exists!
		if ( ! $url = get_term_link( $term, $term->taxonomy ) )
			return $fallback;

		if ( is_wp_error( $url ) )
			return $fallback;

		if ( FALSE === $title )
			return $url;

		return Core\HTML::tag( 'a', [
			'href'  => $url,
			'class' => [ '-term', '-term-link' ],
			'data'  => [
				'term_id'  => $term->term_id,
				'taxonomy' => $term->taxonomy,
			],
		], $title ?? sanitize_term_field(
			'name',
			$term->name,
			$term->term_id,
			$term->taxonomy,
			'display',
		) );
	}

	/**
	 * Retrieves a contextual summary given a term ID or term object.
	 *
	 * @param mixed $term
	 * @param null|string $context
	 * @return false|array
	 */
	public static function summary( mixed $term, ?string $context = NULL ): false|array
	{
		if ( ! $term = self::get( $term ) )
			return FALSE;

		$taxonomy  = Taxonomy::object( $term );
		$timestamp = Core\Date::timestamp( get_term_meta( $term->term_id, 'datetime', TRUE ) );
		$subtitle  = $taxonomy->taxonomyfields_tagline ?? 'tagline';

		return [
			'_id'         => $term->term_id,
			'_type'       => $term->taxonomy,
			'_rest'       => Taxonomy::getRestRoute( $taxonomy ),
			'_base'       => $taxonomy->rest_base,
			'type'        => $taxonomy->label,
			'viewable'    => Taxonomy::viewable( $term->taxonomy ),
			'author'      => User::getTitleRow( get_term_meta( $term->term_id, 'author', TRUE ) ),
			'title'       => self::title( $term ),
			'link'        => self::link( $term, FALSE ),
			'edit'        => self::edit( $term ),
			'date'        => wp_date( get_option( 'date_format' ), $timestamp ),
			'time'        => wp_date( get_option( 'time_format' ), $timestamp ),
			'ago'         => $timestamp ? human_time_diff( $timestamp ) : FALSE,
			'image'       => self::image( $term, $context ),
			'description' => wpautop( apply_filters( 'html_format_i18n', $term->description ) ),
			'subtitle'    => $subtitle ? get_term_meta( $term->term_id, $subtitle, TRUE ) : get_term_meta( $term->term_id, 'subtitle', TRUE ),
		];
	}

	/**
	 * Checks if a term exists and return term id only.
	 * @source `term_exists()`
	 *
	 * @param int|string $term
	 * @param string $taxonomy
	 * @param int $parent
	 * @return false|int
	 */
	public static function exists( int|string $term, string $taxonomy = '', ?int $parent = NULL ): false|int
	{
		if ( ! $term )
			return FALSE;

		if ( $exists = term_exists( $term, $taxonomy, $parent ) )
			return self::get( (int) $exists['term_id'] );

		return FALSE;
	}

	/**
	 * Checks if a term is publicly viewable.
	 * @source: `is_term_publicly_viewable()` @since WP 6.1.0
	 *
	 * @param mixed $term
	 * @return bool
	 */
	public static function viewable( mixed $term ): bool
	{
		if ( ! $term = self::get( $term ) )
			return FALSE;

		return Taxonomy::viewable( $term->taxonomy );
	}

	/**
	 * Updates the taxonomy for the term.
	 *
	 * Also accepts term and taxonomy objects
	 * and checks if it's a different taxonomy.
	 *
	 * @param mixed $term
	 * @param mixed $taxonomy
	 * @param bool $clean_taxonomy
	 * @return bool
	 */
	public static function setTaxonomy( mixed $term, mixed $taxonomy, bool $clean_taxonomy = TRUE ): bool
	{
		global $wpdb;

		if ( ! $taxonomy = Taxonomy::object( $taxonomy ) )
			return FALSE;

		if ( ! $term = self::get( $term ) )
			return FALSE;

		if ( $taxonomy->name === $term->taxonomy )
			return TRUE;

		$success = $wpdb->query( $wpdb->prepare( "
			UPDATE {$wpdb->term_taxonomy} SET taxonomy = %s WHERE term_taxonomy_id = %d
		", $taxonomy->name, absint( $term->term_taxonomy_id ) ) );

		clean_term_cache( $term->term_taxonomy_id, $term->taxonomy, $clean_taxonomy );
		clean_term_cache( $term->term_taxonomy_id, $taxonomy->name, $clean_taxonomy );

		return $success;
	}

	#[\Deprecated( 'USE `WordPress\TermMeta::all()`' )]
	public static function getMeta( mixed $term, false|array $keys = FALSE, bool $single = TRUE ): false|array
	{
		return TermMeta::all( $term, $keys, $single );
	}

	public static function add( mixed $term, string $taxonomy, mixed $sanitize = TRUE ): mixed
	{
		if ( ! Taxonomy::exists( $taxonomy ) )
			return FALSE;

		if ( self::get( $term, $taxonomy ) )
			return TRUE;

		if ( TRUE === $sanitize )
			$slug = sanitize_title( $term );
		else if ( ! $sanitize )
			$slug = $term;
		else
			$slug = $sanitize;

		return wp_insert_term( $term, $taxonomy, [ 'slug' => $slug ] );
	}

	public static function prop( mixed $term, string $prop = 'name', ?string $fallback = '' ): ?string
	{
		if ( ! $term = self::get( $term ) )
			return $fallback;

		if ( isset( $term->{$prop} ) )
			return $term->{$prop};

		return $fallback;
	}

	/**
	 * Retrieves a term object default properties.
	 *
	 * @return array
	 */
	public static function props()
	{
		return [
			'term_id'          => 0,
			'name'             => '',
			'slug'             => '',
			'term_group'       => '',
			'term_taxonomy_id' => 0,
			'taxonomy'         => '',
			'description'      => '',
			'parent'           => 0,
			'count'            => 0,
			'filter'           => 'raw',
		];
	}

	/**
	 * Retrieves term rest route given a term ID or term object.
	 *
	 * @param mixed $term
	 * @param null|string $taxonomy
	 * @param null|string $suffix
	 * @return false|string
	 */
	public static function getRestRoute( mixed $term, ?string $taxonomy = NULL, ?string $suffix = NULL ): false|string
	{
		if ( ! $term = self::get( $term, $taxonomy ?: '' ) )
			return FALSE;

		if ( ! $object = Taxonomy::object( $term ) )
			return FALSE;

		if ( ! $object->show_in_rest )
			return FALSE;

		return sprintf( '/%s/%s/%d%s',
			$object->rest_namespace,
			$object->rest_base ?: $object->name,
			$term->term_id,
			$suffix ? sprintf( '/%s', trim( $suffix, '/' ) ) : '',
		);
	}

	public static function image( mixed $term, ?string $context = NULL, mixed $size = NULL, ?int $thumbnail_id = NULL ): false|string
	{
		if ( ! $term = self::get( $term ) )
			return FALSE;

		$filtered = apply_filters( 'nucleus_term_image_pre_src',
			NULL,
			$term,
			$context,
			$size,
			$thumbnail_id,
		);

		if ( ! is_null( $filtered ) )
			return $filtered;

		if ( ! $thumbnail_id ??= Taxonomy::getThumbnailID( $term->term_id ) )
			return FALSE;

		$size ??= Media::getAttachmentImageDefaultSize( NULL, $term->taxonomy );

		if ( ! $image = image_downsize( $thumbnail_id, $size ) )
			return FALSE;

		if ( isset( $image[0] ) )
			return $image[0];

		return FALSE;
	}

	/**
	 * Returns default term information to use when populating the `New Term` form.
	 *
	 * @param string $taxonomy
	 * @return object
	 */
	public static function defaultToEdit( string $taxonomy ): object
	{
		$term           = new \stdClass();
		$term->taxonomy = $taxonomy;
		$term->term_id  = 0;
		$term->count    = 0;

		$term = new \WP_Term( $term );

		$term->parent      = (int)    esc_html( self::unslash( self::req( 'parent' ) ) );
		$term->name        = (string) esc_html( self::unslash( self::req( 'name'   ) ) );
		$term->slug        = (string) esc_html( self::unslash( self::req( 'slug'   ) ) );
		$term->description = (string) esc_html( self::unslash( self::req( 'desc'   ) ) );

		return $term;
	}

	/**
	 * Updates a term based on arguments provided.
	 * NOTE: wrapper for `wp_update_term()` with taxonomy change and meta support.
	 *
	 * @param mixed $term
	 * @param array $data
	 * @return false|int
	 */
	public static function update( mixed $term, array $data = [] ): false|int
	{
		if ( ! $term = self::get( $term ) )
			return FALSE;

		if ( ! empty( $data['taxonomy'] ) && $data['taxonomy'] !== $term->taxonomy ) {

			if ( ! $term = self::updateTaxonomy( $term, $data['taxonomy'] ) )
				return FALSE;
		}

		$args = self::parsed( [
			'alias_of'    => '',   // Slug of the term to make this term an alias of. Accepts a term slug.
			'description' => '',
			'parent'      => 0,
			'slug'        => '',
		], $data );

		if ( array_filter( $args ) ) {
			$updated = wp_update_term( $term->term_id, $term->taxonomy, $args );

			if ( self::isError( $updated ) )
				return self::_log( $data, $updated );
		}

		if ( empty( $data['meta'] ) )
			return $term->term_id;

		$override = ! empty( $data['meta_override'] );

		foreach ( $data['meta'] as $meta_key => $meta_value ) {

			if ( $override )
				update_term_meta( $term->term_id, $meta_key, $meta_value );
			else
				// will bail if an entry with the same key is found
				add_term_meta( $term->term_id, $meta_key, $meta_value, TRUE );
		}

		clean_term_cache( $term->term_id, $term->taxonomy );

		return $term->term_id;
	}

	/**
	 * Performs term count update immediately.
	 *
	 * @param mixed $term
	 * @param null|string $taxonomy
	 * @return bool
	 */
	public static function updateCount( mixed $term, ?string $taxonomy = NULL ): bool
	{
		if ( ! $term = self::get( $term, $taxonomy ?: '' ) )
			return FALSE;

		return wp_update_term_count_now( [ $term->term_id ], $term->taxonomy );
	}

	/**
	 * Changes the taxonomy of a term.
	 * @source https://wordpress.stackexchange.com/a/243693
	 *
	 * @param mixed $term
	 * @param string $target
	 * @return false|object
	 */
	public static function updateTaxonomy( mixed $term, string $target ): false|object
	{
		global $wpdb;

		if ( ! $term = self::get( $term ) )
			return FALSE;

		if ( $target === $term->taxonomy )
			return $term;

		$update = $wpdb->update(
			$wpdb->prefix.'term_taxonomy',
			[ 'taxonomy' => $target ],
			[ 'term_taxonomy_id' => $term->term_id ],
			[ '%s' ],
			[ '%d' ],
		);

		if ( ! $update )
			return FALSE;

		clean_term_cache( [ $term->term_id ], $term->taxonomy, FALSE );
		clean_term_cache( [ $term->term_id ], $target, FALSE );

		return self::get( $term->term_id );
	}
}
