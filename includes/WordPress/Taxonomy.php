<?php namespace geminorum\gNetwork\WordPress;

defined( 'ABSPATH' ) || die( header( 'HTTP/1.0 403 Forbidden' ) );

use geminorum\gNetwork\Core;

class Taxonomy extends Core\Base
{

	const NAME_INPUT_PATTERN = '[-a-zA-Z0-9_]{3,32}';

	public static function object( mixed $data ): false|object
	{
		if ( ! $data )
			return FALSE;

		if ( $data instanceof \WP_Term )
			return get_taxonomy( $data->taxonomy ) ?: FALSE;

		if ( $data instanceof \WP_Taxonomy )
			return $data;

		return get_taxonomy( $data ) ?: FALSE;
	}

	/**
	 * Determines whether a taxonomy is registered.
	 * @source `taxonomy_exists()`
	 *
	 * @param mixed $taxonomy_or_term
	 * @return bool
	 */
	public static function exists( mixed $taxonomy_or_term ): bool
	{
		return (bool) self::object( $taxonomy_or_term );
	}

	/**
	 * Determines whether a taxonomy is considered “viewable”.
	 *
	 * @param mixed $taxonomy
	 * @return bool
	 */
	public static function viewable( mixed $taxonomy ): bool
	{
		if ( ! $object = self::object( $taxonomy ) )
			return FALSE;

		return is_taxonomy_viewable( $object );
	}

	public static function queryVar( mixed $taxonomy ): false|string
	{
		if ( ! $object = self::object( $taxonomy ) )
			return FALSE;

		return empty( $object->query_var )
			? $object->name
			: $object->query_var;
	}

	public static function types( mixed $taxonomy ): array
	{
		if ( ! $object = self::object( $taxonomy ) )
			return [];

		return (array) $object->object_type;
	}

	/**
	 * Determines whether the taxonomy object is hierarchical.
	 * Also accepts taxonomy object.
	 *
	 * @source `is_taxonomy_hierarchical()`
	 *
	 * @param mixed $taxonomy
	 * @return bool
	 */
	public static function hierarchical( mixed $taxonomy ): bool
	{
		if ( $object = self::object( $taxonomy ) )
			return (bool) $object->hierarchical;

		return FALSE;
	}

	/**
	 * Checks for taxonomy capability.
	 * NOTE: caches the results
	 *
	 * @param mixed $taxonomy
	 * @param string $capability
	 * @param int|object $user_id
	 * @param bool $fallback
	 * @return bool
	 */
	public static function can(
		mixed   $taxonomy,
		?string $capability = 'manage_terms',
		?int    $user_id    = NULL,
		bool    $fallback   = FALSE,
	): bool {

		static $cache = [];

		if ( is_null( $capability ) )
			return TRUE;

		else if ( ! $capability )
			return $fallback;

		if ( ! $object = self::object( $taxonomy ) )
			return $fallback;

		if ( ! isset( $object->cap->{$capability} ) )
			return $fallback;

		if ( is_null( $user_id ) )
			$user_id = get_current_user_id();

		else if ( is_object( $user_id ) )
			$user_id = $user_id->ID;

		if ( ! $user_id )
			return user_can( $user_id, $object->cap->{$capability} );

		if ( isset( $cache[$user_id][$object->name][$capability] ) )
			return $cache[$user_id][$object->name][$capability];

		$can = user_can( $user_id, $object->cap->{$capability} );

		return $cache[$user_id][$object->name][$capability] = $can;
	}

	/**
	 * Retrieves the capability assigned to the taxonomy.
	 *
	 * @param mixed $taxonomy
	 * @param null|string $capability
	 * @param null|bool|string $fallback
	 * @return bool|string
	 */
	public static function cap( mixed $taxonomy, ?string $capability = 'manage_terms', null|bool|string $fallback = NULL ): null|bool|string
	{
		if ( is_null( $capability ) )
			return TRUE;

		else if ( ! $capability )
			return $fallback;

		if ( ! $object = self::object( $taxonomy ) )
			return $fallback;

		if ( isset( $object->cap->{$capability} ) )
			return $object->cap->{$capability};

		return $fallback ?? $object->cap->manage_terms; // WTF?!
	}

	/**
	 * Retrieves the list of taxonomies.
	 *
	 * Parameter `$args` is an array of key -> value arguments to match against
	 * the taxonomies. Only taxonomies having attributes that match all
	 * arguments are returned:
	 * `name`
	 * `object_type` (array)
	 * `label`
	 * `singular_label`
	 * `show_ui`
	 * `show_tagcloud`
	 * `show_in_rest`
	 * `public`
	 * `update_count_callback`
	 * `rewrite`
	 * `query_var`
	 * `manage_cap`
	 * `edit_cap`
	 * `delete_cap`
	 * `assign_cap`
	 * `_builtin`
	 *
	 * @param int $mod
	 * @param array $arguments
	 * @param false|string|array $object
	 * @param null|string $capability
	 * @param null|int $user_id
	 * @return array
	 */
	public static function get(
		int                $mod        = 0,
		array              $arguments  = [],
		false|string|array $object     = FALSE,
		?string            $capability = NULL,
		?int               $user_id    = NULL,
	): array {

		$list = [];

		if ( FALSE === $object || 'any' === $object )
			$objects = get_taxonomies( $arguments, 'objects' );
		else
			$objects = Core\Arraay::filter( get_object_taxonomies( $object, 'objects' ), $arguments );

		foreach ( $objects as $taxonomy => $taxonomy_obj ) {

			if ( ! self::can( $taxonomy_obj, $capability, $user_id ) )
				continue;

			// just the name!
			if ( -1 === $mod )
				$list[] = $taxonomy_obj->name;

			// label
			else if ( 0 === $mod )
				$list[$taxonomy] = $taxonomy_obj->label ? $taxonomy_obj->label : $taxonomy_obj->name;

			// plural
			else if ( 1 === $mod )
				$list[$taxonomy] = $taxonomy_obj->labels->name;

			// singular
			else if ( 2 === $mod )
				$list[$taxonomy] = $taxonomy_obj->labels->singular_name;

			// nooped
			else if ( 3 === $mod )
				$list[$taxonomy] = [
					0          => $taxonomy_obj->labels->singular_name,
					1          => $taxonomy_obj->labels->name,
					'singular' => $taxonomy_obj->labels->singular_name,
					'plural'   => $taxonomy_obj->labels->name,
					'context'  => NULL,
					'domain'   => NULL,
				];

			// object
			else if ( 4 === $mod )
				$list[$taxonomy] = $taxonomy_obj;

			// with object_type
			else if ( 5 === $mod )
				$list[$taxonomy] = $taxonomy_obj->labels->name.Core\HTML::joined( (array) $taxonomy_obj->object_type, ' [', ']' );

			// with name
			else if ( 6 === $mod )
				$list[$taxonomy] = $taxonomy_obj->labels->menu_name.' ('.$taxonomy_obj->name.')';

			// list of object types
			else if ( 7 === $mod )
				$list[$taxonomy] = (array) $taxonomy_obj->object_type;
		}

		return $list;
	}

	/**
	 * Retrieves taxonomy archive link.
	 *
	 * @param mixed $taxonomy
	 * @param mixed $fallback
	 * @return mixed
	 */
	public static function link( mixed $taxonomy, mixed $fallback = NULL ): mixed
	{
		if ( ! $object = self::object( $taxonomy ) )
			return $fallback;

		$link = $fallback ?: FALSE; // WTF: WordPress does not support archives for terms!

		return apply_filters( 'nucleus_taxonomy_archive_link',
			$link,
			$object->name,
			$fallback,
		);
	}

	/**
	 * Retrieves the URL for editing a given taxonomy.
	 * @old `WordPress::getEditTaxLink()`
	 *
	 * @param string|object $taxonomy
	 * @param array $extra
	 * @param mixed $fallback
	 * @param string $capability
	 * @return mixed
	 */
	public static function edit( string|object $taxonomy, array $extra = [], mixed $fallback = FALSE, ?string $capability = NULL ): mixed
	{
		return self::can( $taxonomy, $capability ?? 'manage_terms' )
			? URL::editTaxonomy( $taxonomy, $extra )
			: $fallback;
	}

	public static function getDefaultTermID( string|object $taxonomy, mixed $fallback = FALSE )
	{
		return get_option( self::getDefaultTermOptionKey( $taxonomy ), $fallback );
	}

	public static function getDefaultTermOptionKey( string $taxonomy )
	{
		if ( 'category' === $taxonomy )
			return 'default_category'; // WordPress

		if ( $taxonomy === WooCommerce::PROCUCT_CATEGORY && WooCommerce::isActive() )
			return 'default_product_cat'; // WooCommerce

		return self::und( 'default', 'term', $taxonomy );
	}

	/**
	 * Counts posts with no terms assigned given taxonomy and post-types.
	 *
	 * @also: `Database::countPostsByNotTaxonomy()`
	 * @ref: `https://core.trac.wordpress.org/ticket/29181`
	 *
	 * @param string $taxonomy
	 * @param string|array $posttypes
	 * @param string|object $extra_term
	 * @param null|false|array $exclude_statuses
	 * @return int
	 */
	public static function countPostsWithoutTerms( string $taxonomy, string|array $posttypes, false|int|object $extra_term = FALSE, null|false|array $exclude_statuses = FALSE )
	{
		if ( ! $taxonomy || empty( $posttypes ) )
			return 0;

		$args = [
			'orderby'        => 'none',
			'fields'         => 'ids',
			'post_status'    => Status::acceptable( $posttypes ),
			'post_type'      => $posttypes,
			'posts_per_page' => -1,

			'tax_query' => [ [
				'taxonomy' => $taxonomy,
				'operator' => 'NOT EXISTS',
			] ],

			'no_found_rows'          => TRUE,
			'suppress_filters'       => TRUE,
			'update_post_meta_cache' => FALSE,
			'update_post_term_cache' => FALSE,
			'lazy_load_term_meta'    => FALSE,
		];

		if ( is_null( $exclude_statuses ) || $exclude_statuses )
			$args['post_status'] = Status::acceptable( $posttypes, 'counts', Database::getExcludeStatuses( $exclude_statuses ) );

		if ( $term = Term::get( $extra_term ) ) {
			$args['tax_query']['relation'] = 'AND';
			$args['tax_query'][] = [
				'taxonomy' => $term->taxonomy,
				'terms'    => $term->term_id,
				'field'    => 'term_id',
			];
		}

		$query = new \WP_Query();
		$posts = $query->query( $args );

		return $posts ? count( $posts ) : 0;
	}

	// NOTE: results are compatible with `WordPress\Database::countPostsByTaxonomy()`
	// -> `$counts[$term_slug][$posttype] = $term_count;`
	public static function countPostsDoubleTerms( int|object $the_term, string|array $second_taxonomy, array $posttypes, null|false|array $exclude_statuses = NULL )
	{
		$counts = [];
		$totals = array_fill_keys( $posttypes, 0 );

		if ( ! $the_term = Term::get( $the_term ) )
			return $counts;

		$terms = is_array( $second_taxonomy )
			? $second_taxonomy
			: get_terms( [ 'taxonomy' => $second_taxonomy ] );

		foreach ( $terms as $term ) {

			$counts[$term->slug] = $totals;

			foreach ( $posttypes as $posttype ) {

				$args = [
					'orderby'        => 'none',
					'fields'         => 'ids',
					'post_status'    => Status::acceptable( $posttype, 'counts', Database::getExcludeStatuses( $exclude_statuses ) ),
					'post_type'      => $posttype,
					'posts_per_page' => -1,

					'tax_query' => [
						'relation' => 'AND',
						[
							'taxonomy' => $the_term->taxonomy,
							'terms'    => $the_term->term_id,
							'field'    => 'term_id',
						],
						[
							'taxonomy' => $term->taxonomy,
							'terms'    => $term->term_id,
							'field'    => 'term_id',
						]
					],

					'no_found_rows'          => TRUE,
					'suppress_filters'       => TRUE,
					'update_post_meta_cache' => FALSE,
					'update_post_term_cache' => FALSE,
					'lazy_load_term_meta'    => FALSE,
				];

				$query = new \WP_Query();
				$posts = $query->query( $args );

				$counts[$term->slug][$posttype] = $posts ? count( $posts ) : 0;
			}
		}

		return $counts;
	}

	// @REF: `wp_count_terms()`
	public static function hasTerms( string|array $taxonomy, false|int|array $object_id = FALSE, bool $empty = TRUE, array $extra = [] )
	{
		$args = [
			'taxonomy'   => $taxonomy,
			'hide_empty' => ! $empty,

			'fields'  => 'count',
			'orderby' => 'none',

			'suppress_filter'        => TRUE,
			'update_term_meta_cache' => FALSE,
		];

		if ( $object_id )
			$args['object_ids'] = (array) $object_id;

		$query = new \WP_Term_Query();
		return $query->query( array_merge( $args, $extra ) );
	}

	#[\Deprecated( 'USE `WordPress\Term::taxonomy()`' )]
	public static function getTermTaxonomy( int|object $term_or_id, mixed $fallback = FALSE )
	{
		return Term::taxonomy( $term_or_id ) ?: $fallback;
	}

	#[\Deprecated( 'USE `WordPress\Term::get()`' )]
	public static function getTerm( int|object $term_or_id, string $taxonomy = '' )
	{
		return Term::get( $term_or_id, $taxonomy );
	}

	public static function getTheTermRows( string $taxonomy, mixed $post = NULL ): string
	{
		if ( ! $post = Post::get( $post ) )
			return '';

		if ( ! $terms = self::getPostTerms( $taxonomy, $post ) )
			return '';

		$rows = [];

		foreach ( $terms as $term )
			$rows[] = Core\HTML::tag( 'a', [
				'href'  => get_term_link( $term, $taxonomy ),
				'class' => '-term',
			], sanitize_term_field( 'name', $term->name, $term->term_id, $taxonomy, 'display' ) );

		return Core\HTML::rows( $rows, '-rows-'.$taxonomy, [ 'taxonomy' => $taxonomy ] );
	}

	// @REF: `get_the_term_list()`
	public static function getTheTermList( string $taxonomy, mixed $post = NULL, string $before = '', string $after = '' )
	{
		if ( ! $post = Post::get( $post ) )
			return [];

		if ( ! $terms = self::getPostTerms( $taxonomy, $post ) )
			return [];

		$list = [];

		foreach ( $terms as $term )
			$list[] = $before.Term::htmlLink( $term ).$after;

		return apply_filters( 'term_links-'.$taxonomy, $list );
	}

	// FIXME: rewrite this!
	public static function getTerms( string $taxonomy, false|int|object $object_id = FALSE, bool $object = FALSE, string $key = 'term_id', array $extra = [], bool $post_object = TRUE )
	{
		if ( FALSE === $object_id ) {

			$id = FALSE;

		} else if ( $post_object && ( $post = get_post( $object_id ) ) ) {

			$id = $post->ID;

		} else {

			$id = (int) $object_id;
		}

		if ( $id ) {

			// NOTE: use `Taxonomy::getPostTerms()` instead!

			// Using cached terms, only for posts, when no extra arguments provided
			// @REF: https://developer.wordpress.org/reference/functions/wp_get_object_terms/#comment-1582
			$terms = $post_object && empty( $extra )
				? get_the_terms( $id, $taxonomy )
				: wp_get_object_terms( $id, $taxonomy, $extra );

		} else {

			// TODO: use WP_Term_Query directly

			$terms = get_terms( array_merge( [
				'taxonomy'   => $taxonomy,
				'hide_empty' => FALSE,
				// 'order'      => 'ASC',
				'order'      => 'DESC',
				// 'orderby'    => 'meta_value_num',
				'orderby'    => 'order_clause',
				'meta_query' => [
					// @REF: https://core.trac.wordpress.org/ticket/34996
					// @SEE: https://wordpress.stackexchange.com/a/246206
					// @SEE: https://wordpress.stackexchange.com/a/277755
					'relation' => 'OR',
					'order_clause' => [
						'key'     => 'order',
						// 'value'   => 0,
						// 'compare' => '>=',
						'type'    => 'NUMERIC'
					],
					[
						'key'     => 'order',
						'compare' => 'NOT EXISTS'
					],
				],
				'update_term_meta_cache' => FALSE,
			], $extra ) );
		}

		if ( ! $terms || is_wp_error( $terms ) )
			return [];

		$list = Core\Arraay::pluck( $terms, $key );

		return $object ? array_combine( $list, $terms ) : $list;
	}

	public static function prepTerms( string|array $taxonomy, array $extra = [], ?array $terms = NULL, string $key = 'term_id', bool $object = TRUE )
	{
		$new_terms = [];

		if ( is_null( $terms ) ) {
			$terms = get_terms( array_merge( [
				'taxonomy'               => $taxonomy,
				'hide_empty'             => FALSE,
				'orderby'                => 'name',
				'order'                  => 'ASC',
				'update_term_meta_cache' => FALSE,
			], $extra ) );
		}

		if ( is_wp_error( $terms ) || FALSE === $terms )
			return $new_terms;

		foreach ( $terms as $term ) {

			/**
			 * WP_Term Object
			 * (
			 *     [term_id] =>
			 *     [name] =>
			 *     [slug] =>
			 *     [term_group] =>
			 *     [term_taxonomy_id] =>
			 *     [taxonomy] =>
			 *     [description] =>
			 *     [parent] =>
			 *     [count] =>
			 *     [filter] =>
			 * )
			 */
			$new = [
				'name'        => $term->name,
				// 'name'        => sanitize_term_field( 'name', $term->name, $term->term_id, $term->taxonomy, 'display' ),
				'description' => $term->description,
				'link'        => get_term_link( $term ),
				'count'       => $term->count,
				'parent'      => $term->parent,
				'slug'        => $term->slug,
				'id'          => $term->term_id,
			];

			$new_terms[$term->{$key}] = $object ? (object) $new : $new;
		}

		return $new_terms;
	}

	/**
	 * Tries to reorder list of terms given meta-key or order list.
	 *
	 * @param array $terms
	 * @param string|array $reference
	 * @param string $fields
	 * @return array
	 */
	public static function reorderTermsByMeta( array $terms, string|array $reference = 'order', string $fields = 'all' )
	{
		if ( empty( $terms ) || count( $terms ) === 1 || 'count' === $fields )
			return $terms;

		$type = 'object';
		$prop = '_order';
		$list = [];

		if ( in_array( $fields, [ 'ids', 'tt_ids' ], TRUE ) )
			$type = 'array';

		else if ( $fields && Core\Text::starts( $fields, 'id=>' ) )
			$type = 'assoc';

		foreach ( $terms as $index => $data ) {

			if ( 'array' == $type )
				$term_id = $data;

			else if ( 'assoc' == $type )
				$term_id = $index;

			else if ( isset( $data->term_id ) )
				$term_id = $data->term_id;

			else
				continue;

			if ( is_array( $reference ) )
				$order = isset( $reference[$term_id] ) ? intval( $reference[$term_id] ) : 0;

			else if ( $meta = get_term_meta( $term_id, $reference, TRUE ) )
				$order = (int) $meta;

			else
				$order = 0;

			if ( 'array' == $type ) {

				$list[] = [
					'term_id' => $data,
					$prop     => $order,
				];

			} else if ( 'assoc' == $type ) {

				$list[] = [
					'term_id' => $index,
					'data'    => $data,
					$prop     => $order,
				];

			} else if ( 'object' == $type ) {

				$data->{$prop} = $order;
				$list[] = $data;
			}
		}

		// Bailing if cannot determine the term ids
		if ( empty( $list ) )
			return $terms;

		if ( 'array' == $type )
			return array_column( Core\Arraay::sortByPriority( $list, $prop ), 'term_id' );

		if ( 'assoc' == $type )
			return array_column( Core\Arraay::sortByPriority( $list, $prop ), 'data', 'term_id' );

		return Core\Arraay::sortObjectByPriority( $list, $prop );
	}

	// EXPERIMENTAL: parsing: 'category:12,11|post_tag:3|people:58'
	public static function parseTerms( string $input )
	{
		if ( empty( $input ) || ! $input )
			return FALSE;

		$taxonomies = [];

		foreach ( explode( '|', $input ) as $taxonomy ) {

			list( $tax, $terms ) = explode( ':', $taxonomy );

			$terms = explode( ',', $terms );
			$terms = array_map( 'intval', $terms );

			$taxonomies[$tax] = array_unique( $terms );
		}

		return $taxonomies;
	}

	// NOTE: hits cached terms for the post
	public static function theTerm( string $taxonomy, mixed $post = NULL, bool $object = FALSE )
	{
		if ( ! $post = Post::get( $post ) )
			return '0';

		$terms = get_the_terms( $post, $taxonomy );

		if ( $terms && ! is_wp_error( $terms ) )
			foreach ( $terms as $term )
				return $object ? $term : $term->term_id;

		return '0';
	}

	// NOTE: hits cached terms for the post
	public static function theTermCount( string $taxonomy, mixed $post = NULL )
	{
		if ( empty( $taxonomy ) )
			return 0;

		if ( ! $post = Post::get( $post ) )
			return 0;

		$terms = get_the_terms( $post, $taxonomy );

		if ( ! $terms || is_wp_error( $terms ) )
			return 0;

		return count( $terms );
	}

	#[\Deprecated( 'USE `WordPress\Term::add()`' )]
	public static function addTerm( mixed $term, mixed $taxonomy, bool $sanitize = TRUE )
	{
		return Term::add( $term, $taxonomy, $sanitize );
	}

	// @REF: `wp_update_term_count_now()`
	// NOTE: without taxonomy
	public static function updateTermCount( mixed $term_ids )
	{
		$list = [];

		foreach ( self::getTermTaxonomies( $term_ids ) as $term_id => $taxonomy ) {

			if ( ! $object = self::object( $taxonomy ) )
				continue;

			if ( ! $callback = self::updateCountCallback( $object ) )
				continue;

			call_user_func( $callback, [ $term_id ], $object );

			$list[] = $term_id;
		}

		clean_term_cache( $list, '', FALSE );

		return count( $list );
	}

	public static function getTermTaxonomies( mixed $term_ids )
	{
		global $wpdb;

		if ( empty( $term_ids ) )
			return [];

		$list = $wpdb->get_results( "
			SELECT term_id, taxonomy
			FROM {$wpdb->term_taxonomy}
			WHERE term_id IN ( ".implode( ", ", esc_sql( $term_ids ) )." )
		", ARRAY_A );

		return count( $list ) ? Core\Arraay::pluck( $list, 'taxonomy', 'term_id' ) : [];
	}

	public static function updateCountCallback( string|object $taxonomy )
	{
		static $callbacks = [];

		if ( ! $object = self::object( $taxonomy ) )
			return FALSE;

		if ( ! empty( $callbacks[$object->name] ) )
			return $callbacks[$object->name];

		if ( ! empty( $object->update_count_callback ) ) {

			$callback = $object->update_count_callback;

		} else {

			$types = (array) $object->object_type;

			foreach ( $types as &$type )
				if ( Core\Text::starts( $type, 'attachment:' ) )
					list( $type ) = explode( ':', $type );

			if ( array_filter( $types, 'post_type_exists' ) == $types )
				// Only post types are attached to this taxonomy.
				$callback = '_update_post_term_count';

			else
				// Default count updater.
				$callback = '_update_generic_term_count';
		}

		return $callbacks[$object->name] = $callback;
	}

	public static function getIDbyMeta( string $key, mixed $value, bool $single = TRUE )
	{
		global $wpdb, $NucleusTermIDbyMeta;

		if ( empty( $key ) || empty( $value ) )
			return FALSE;

		if ( empty( $NucleusTermIDbyMeta ) )
			$NucleusTermIDbyMeta = [];

		$group = $single ? 'single' : 'all';

		if ( isset( $NucleusTermIDbyMeta[$key][$group][$value] ) )
			return $NucleusTermIDbyMeta[$key][$group][$value];

		$query = $wpdb->prepare( "
			SELECT term_id
			FROM {$wpdb->termmeta}
			WHERE meta_key = %s
			AND meta_value = %s
		", $key, $value );

		$results = $single
			? $wpdb->get_var( $query )
			: $wpdb->get_col( $query );

		return $NucleusTermIDbyMeta[$key][$group][$value] = $results;
	}

	public static function invalidateIDbyMeta( string $meta, mixed $value = FALSE )
	{
		global $NucleusTermIDbyMeta;

		if ( empty( $meta ) )
			return TRUE;

		if ( empty( $NucleusTermIDbyMeta ) )
			return TRUE;

		if ( FALSE === $value ) {

			// clear all meta by key
			foreach ( (array) $meta as $key ) {
				unset( $NucleusTermIDbyMeta[$key]['all'] );
				unset( $NucleusTermIDbyMeta[$key]['single'] );
			}

		} else {

			foreach ( (array) $meta as $key ) {
				unset( $NucleusTermIDbyMeta[$key]['all'][$value] );
				unset( $NucleusTermIDbyMeta[$key]['single'][$value] );
			}
		}

		return TRUE;
	}

	/**
	 * Retrieves the list of parents by term ID.
	 *
	 * @param array $terms
	 * @return array
	 */
	public static function getParentsList( array $terms )
	{
		$list = [];

		foreach ( (array) $terms as $data )
			if ( $term = Term::get( $data ) )
				$list[$term->term_id] = $term->parent;

		return array_filter( $list );
	}

	public static function appendParentTermIDs( int|array $term_ids, string|object $taxonomy )
	{
		if ( ! self::object( $taxonomy )->hierarchical )
			return $term_ids;

		$terms = [];

		foreach ( (array) $term_ids as $term_id )
			$terms = array_merge( $terms, self::getTermParents( $term_id, $taxonomy ) );

		return Core\Arraay::prepNumeral( $term_ids, $terms );
	}

	public static function getTermParents( int $term_id, string $taxonomy )
	{
		static $data = [];

		if ( isset( $data[$taxonomy][$term_id] ) )
			return $data[$taxonomy][$term_id];

		$current = $term_id;
		$parents = [];
		$parent  = TRUE;

		while ( $parent ) {

			$term = get_term( (int) $current, $taxonomy );

			if ( $term->parent )
				$parents[] = (int) $term->parent;

			else
				$parent = FALSE;

			$current = $term->parent;
		}

		return $data[$taxonomy][$term_id] = $parents;
	}

	// TODO: must support different parents
	public static function getTargetTerm( int|string $target, string $taxonomy, array $args = [], array $meta = [] )
	{
		if ( is_numeric( $target ) ) {

			if ( $term = term_exists( (int) $target, $taxonomy ) )
				return get_term( $term['term_id'], $taxonomy );

			else
				return FALSE; // Avoids inserting numbers as new terms!

		} else if ( $term = term_exists( Core\Text::trim( $target ), $taxonomy ) ) {

			return get_term( $term['term_id'], $taxonomy );

		} else if ( $term = term_exists( apply_filters( 'string_format_i18n', Core\Text::trim( $target ) ), $taxonomy ) ) {

			return get_term( $term['term_id'], $taxonomy );

		} else if ( $term = term_exists( Core\Text::nameFamilyFirst( $target ), $taxonomy ) ) {

			return get_term( $term['term_id'], $taxonomy );

		} else if ( $term = term_exists( Core\Text::nameFamilyLast( $target ), $taxonomy ) ) {

			return get_term( $term['term_id'], $taxonomy );

		} else if ( $filtred = apply_filters( 'nucleus_taxonomy_target_term', NULL, $target, $taxonomy, $args ) ) {

			return Term::get( $filtred, $taxonomy );
		}

		// avoid filtering the new term
		$term = wp_insert_term( Core\Text::trim( $target ), $taxonomy, $args );

		if ( self::isError( $term ) )
			return FALSE;

		foreach ( $meta as $meta_key => $meta_value )
			add_term_meta( $term['term_id'], $meta_key, $meta_value, TRUE );

		return get_term( $term['term_id'], $taxonomy );
	}

	public static function getObjectTerms( string $taxonomy, int $object_id, string $fields = 'ids', array $extra = [] ): array
	{
		$args = array_merge( [
			'taxonomy'   => $taxonomy,
			'object_ids' => $object_id,
			'hide_empty' => FALSE,

			'fields'  => $fields,
			'orderby' => 'none',

			'suppress_filter'        => TRUE,
			'update_term_meta_cache' => FALSE,
		], $extra );

		$query = new \WP_Term_Query();

		return (array) $query->query( $args );
	}

	/**
	 * Determines whether a taxonomy term exists.
	 * Formerly `is_term()`, Introduced in WP 2.3.0.
	 *
	 * NOTE: THE OLD VERSION OF `term_exists()`
	 * @SEE: https://make.wordpress.org/core/2022/04/28/taxonomy-performance-improvements-in-wordpress-6-0/
	 *
	 * @global object $wpdb WordPress database abstraction object.
	 *
	 * @param int|string $term: The term to check. Accepts term ID, slug, or name.
	 * @param string $taxonomy: Optional. The taxonomy name to use.
	 * @param int $parent: Optional. ID of parent term under which to confine the `exists` search.
	 * @return mixed Returns null if the term does not exist.
	 *               Returns the term ID if no taxonomy is specified and the term ID exists.
	 *               Returns an array of the term ID and the term taxonomy ID if the taxonomy is specified and the pairing exists.
	 *               Returns 0 if term ID 0 is passed to the function.
	 */
	public static function termExists( int|string $term, string $taxonomy = '', ?int $parent = NULL )
	{
		global $wpdb;

		if ( NULL === $term )
			return NULL;

		$select     = "SELECT term_id FROM {$wpdb->terms} as t WHERE ";
		$tax_select = "SELECT tt.term_id, tt.term_taxonomy_id FROM {$wpdb->terms} AS t INNER JOIN {$wpdb->term_taxonomy} as tt ON tt.term_id = t.term_id WHERE ";

		if ( is_int( $term ) ) {

			if ( 0 === $term )
				return 0;

			$where = 't.term_id = %d';

			if ( ! empty( $taxonomy ) ) {

				// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
				return $wpdb->get_row( $wpdb->prepare( $tax_select.$where.' AND tt.taxonomy = %s', $term, $taxonomy ), ARRAY_A );

			} else {

				return $wpdb->get_var( $wpdb->prepare( $select.$where, $term ) );
			}
		}

		$term = trim( wp_unslash( $term ) );
		$slug = sanitize_title( $term );

		$where             = 't.slug = %s';
		$else_where        = 't.name = %s';
		$where_fields      = [ $slug ];
		$else_where_fields = [ $term ];
		$orderby           = 'ORDER BY t.term_id ASC';
		$limit             = 'LIMIT 1';

		if ( ! empty( $taxonomy ) ) {
			if ( is_numeric( $parent ) ) {
				$parent              = (int) $parent;
				$where_fields[]      = $parent;
				$else_where_fields[] = $parent;
				$where              .= ' AND tt.parent = %d';
				$else_where         .= ' AND tt.parent = %d';
			}

			$where_fields[]      = $taxonomy;
			$else_where_fields[] = $taxonomy;

			if ( $result = $wpdb->get_row( $wpdb->prepare( "SELECT tt.term_id, tt.term_taxonomy_id FROM {$wpdb->terms} AS t INNER JOIN {$wpdb->term_taxonomy} as tt ON tt.term_id = t.term_id WHERE $where AND tt.taxonomy = %s $orderby $limit", $where_fields ), ARRAY_A ) )
				return $result;

			return $wpdb->get_row( $wpdb->prepare( "SELECT tt.term_id, tt.term_taxonomy_id FROM {$wpdb->terms} AS t INNER JOIN {$wpdb->term_taxonomy} as tt ON tt.term_id = t.term_id WHERE $else_where AND tt.taxonomy = %s $orderby $limit", $else_where_fields ), ARRAY_A );
		}

		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$result = $wpdb->get_var( $wpdb->prepare( "SELECT term_id FROM {$wpdb->terms} as t WHERE $where $orderby $limit", $where_fields ) );

		if ( $result )
			return $result;

		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		return $wpdb->get_var( $wpdb->prepare( "SELECT term_id FROM {$wpdb->terms} as t WHERE $else_where $orderby $limit", $else_where_fields ) );
	}

	/**
	 * Inserts set of terms into a taxonomy.
	 *
	 * `$update_terms` accepts: `not_name_desc`, `not_name`
	 *
	 * @param string|object $taxonomy
	 * @param array $terms
	 * @param bool|string $update_terms
	 * @param int $force_parent
	 * @return array
	 */
	public static function insertDefaultTerms( string|object $taxonomy, array $terms, bool|string $update_terms = TRUE, int $force_parent = 0 )
	{
		if ( ! $object = self::object( $taxonomy ) )
			return FALSE;

		$count = [];

		foreach ( $terms as $slug => $term ) {

			$name   = $term;
			$meta   = $children = [];
			$args   = [ 'slug' => $slug, 'name' => $term ];
			$update = $update_terms;

			if ( is_array( $term ) ) {

				if ( ! empty( $term['name'] ) )
					$name = $args['name'] = $term['name'];
				else
					$name = $slug;

				if ( ! empty( $term['description'] ) )
					$args['description'] = $term['description'];

				if ( ! empty( $term['slug'] ) )
					$args['slug'] = $term['slug'];

				if ( ! empty( $term['children'] ) )
					$children = $term['children'];

				if ( $force_parent ) {

					if ( is_numeric( $force_parent ) )
						$args['parent'] = $force_parent;

					else if ( $parent = term_exists( $force_parent, $object->name ) )
						$args['parent'] = $parent['term_id'];

				} else if ( ! empty( $term['parent'] ) ) {

					if ( is_numeric( $term['parent'] ) )
						$args['parent'] = $term['parent'];

					else if ( $parent = term_exists( $term['parent'], $object->name ) )
						$args['parent'] = $parent['term_id'];
				}

				if ( ! empty( $term['meta'] ) && is_array( $term['meta'] ) )
					foreach ( $term['meta'] as $term_meta_key => $term_meta_value )
						$meta[$term_meta_key] = $term_meta_value;

				if ( array_key_exists( 'update', $term ) )
					$update = $term['update'];
			}

			if ( $existed = term_exists( $args['slug'], $object->name ) ) {

				if ( 'not_name_desc' === $update )
					wp_update_term( $existed['term_id'], $object->name,
						Core\Arraay::stripByKeys( $args, [ 'name', 'description' ] ) );

				else if ( 'not_name' === $update )
					wp_update_term( $existed['term_id'], $object->name,
						Core\Arraay::stripByKeys( $args, [ 'name' ] ) );

				else if ( $update )
					wp_update_term( $existed['term_id'], $object->name, $args );

			} else {

				$existed = wp_insert_term( $name, $object->name, $args );
			}

			if ( ! is_wp_error( $existed ) ) {

				foreach ( $meta as $meta_key => $meta_value ) {

					if ( $update )
						update_term_meta( $existed['term_id'], $meta_key, $meta_value );
					else
						// will bail if an entry with the same key is found
						add_term_meta( $existed['term_id'], $meta_key, $meta_value, TRUE );
				}

				if ( count( $children ) )
					self::insertDefaultTerms( $object->name, $children, $update_terms, $existed['term_id'] );

				$count[] = $existed;
			}
		}

		return $count;
	}

	// `get_objects_in_term()` without cache updating
	// @SOURCE: `wp_delete_term()`
	public static function getTermObjects( int $term_taxonomy_id )
	{
		global $wpdb;

		if ( empty( $term_taxonomy_id ) )
			return [];

		$query = $wpdb->prepare( "
			SELECT object_id
			FROM {$wpdb->term_relationships}
			WHERE term_taxonomy_id = %d
		", $term_taxonomy_id );

		$objects = $wpdb->get_col( $query );

		return $objects ? (array) $objects : [];
	}

	// @SOURCE: `wp_remove_object_terms()`
	public static function removeTermObjects( int|string $term, string $taxonomy )
	{
		global $wpdb;

		if ( ! $exists = term_exists( $term, $taxonomy ) )
			return FALSE;

		$tt_id = $exists['term_taxonomy_id'];
		$count = 0;

		foreach ( self::getTermObjects( $tt_id ) as $object_id ) {

			do_action( 'delete_term_relationships', $object_id, $tt_id, $taxonomy );

			$query = $wpdb->prepare( "
				DELETE FROM {$wpdb->term_relationships}
				WHERE object_id = %d
				AND term_taxonomy_id = %d
			", $object_id, $tt_id );

			if ( $wpdb->query( $query ) )
				++$count;

			wp_cache_delete( $object_id, $taxonomy.'_relationships' );
			do_action( 'deleted_term_relationships', $object_id, $tt_id, $taxonomy );
		}

		wp_cache_delete( 'last_changed', 'terms' );
		wp_update_term_count( $tt_id, $taxonomy );

		return $count;
	}

	// @SOURCE: `wp_set_object_terms()`
	public static function setTermObjects( array $objects, int|string $term, string $taxonomy )
	{
		global $wpdb;

		if ( ! $exists = term_exists( $term, $taxonomy ) )
			return FALSE;

		$tt_id = $exists['term_taxonomy_id'];
		$count = 0;

		foreach ( $objects as $object_id ) {

			$query = $wpdb->prepare( "
				SELECT term_taxonomy_id
				FROM {$wpdb->term_relationships}
				WHERE object_id = %d
				AND term_taxonomy_id = %d
			", $object_id, $tt_id );

			// already inserted
			if ( $wpdb->get_var( $query ) )
				continue;

			do_action( 'add_term_relationship', $object_id, $tt_id, $taxonomy );

			$wpdb->insert( $wpdb->term_relationships, [
				'object_id'        => $object_id,
				'term_taxonomy_id' => $tt_id,
			] );

			wp_cache_delete( $object_id, $taxonomy.'_relationships' );
			do_action( 'added_term_relationship', $object_id, $tt_id, $taxonomy );

			++$count;
		}

		wp_cache_delete( 'last_changed', 'terms' );
		wp_update_term_count( $tt_id, $taxonomy );

		return $count;
	}

	// @REF: `_update_generic_term_count()`
	public static function countTermObjects( int|string $term, string $taxonomy )
	{
		global $wpdb;

		if ( ! $exists = term_exists( $term, $taxonomy ) )
			return FALSE;

		$query = $wpdb->prepare( "
			SELECT COUNT(*)
			FROM {$wpdb->term_relationships}
			WHERE term_taxonomy_id = %d
		", $exists['term_taxonomy_id'] );

		return $wpdb->get_var( $query );
	}

	/**
	 * Retrieves children of taxonomy as term IDs,
	 * without option save and accepts taxonomy object.
	 *
	 * @source `_get_term_hierarchy()`
	 *
	 * @param string|object $taxonomy
	 * @return array
	 */
	public static function getHierarchy( string|object $taxonomy )
	{
		if ( ! self::hierarchical( $taxonomy ) )
			return [];

		$children = [];
		$terms    = get_terms( [
			'taxonomy'   => self::object( $taxonomy )->name,
			'get'        => 'all',
			'orderby'    => 'id',
			'fields'     => 'id=>parent',
			'hide_empty' => FALSE, // FIXME: WTF?!

			'update_term_meta_cache' => FALSE,
		] );

		foreach ( $terms as $term_id => $parent )
			if ( $parent > 0 )
				$children[$parent][] = $term_id;

		return $children;
	}

	public static function getEmptyTermIDs( string|array $taxonomy, bool $check_description = FALSE, int $max = 0, int $min = 0 )
	{
		global $wpdb;

		$query = $wpdb->prepare( "
			SELECT t.term_id
			FROM {$wpdb->terms} AS t
			INNER JOIN {$wpdb->term_taxonomy} AS tt
			ON t.term_id = tt.term_id
			WHERE tt.taxonomy IN ( '".implode( "', '", esc_sql( (array) $taxonomy ) )."' )
			AND tt.count < %d
			AND tt.count > %d
		", ( ( (int) $max ) + 1 ), ( ( (int) $min ) - 1 ) );

		if ( $check_description )
			$query.= " AND (TRIM(COALESCE(tt.description, '')) = '') ";

		return $wpdb->get_col( $query );
	}

	/**
	 * Retrieves terms with no children.
	 *
	 * @param string|object $taxonomy
	 * @param array $extra
	 * @return array
	 */
	public static function listChildLessTerms( string|object $taxonomy, ?string $fields = NULL, array $extra = [] )
	{
		if ( ! $object = self::object( $taxonomy ) )
			return FALSE;

		$args = array_merge( [
			'taxonomy'   => $object->name,
			'hide_empty' => FALSE,

			'fields'  => $fields ?? 'id=>name',
			'orderby' => 'none',

			'suppress_filter'        => TRUE,
			'update_term_meta_cache' => FALSE,
		], $extra );

		if ( $hierarchy = self::getHierarchy( $object ) )
			$args['exclude'] = implode( ', ', array_keys( $hierarchy ) );

		$query = new \WP_Term_Query();
		return $query->query( $args );
	}

	/**
	 * Retrieves the terms of the taxonomy that are attached to the post.
	 * NOTE: hits cached terms for the post.
	 *
	 * @param string $taxonomy
	 * @param mixed $post
	 * @param bool $object
	 * @param false|string $key
	 * @param null|string $index_key
	 * @return array
	 */
	public static function getPostTerms( string $taxonomy, mixed $post = NULL, bool $object = TRUE, false|string $key = FALSE, ?string $index_key = NULL ): array
	{
		if ( ! $post = Post::get( $post ) )
			return [];

		$terms = get_the_terms( $post, $taxonomy );

		if ( empty( $terms ) || is_wp_error( $terms ) )
			return [];

		if ( ! $object )
			return Core\Arraay::pluck( $terms, $key ?: 'term_id', $index_key );

		if ( $key )
			return Core\Arraay::reKey( $terms, $key );

		return $terms;
	}

	// FIXME: check and exclude terms with `trashed` meta
	// @REF: https://developer.wordpress.org/?p=22286
	public static function listTerms( string|array $taxonomy, ?string $fields = NULL, array $extra = [], bool $ordering = TRUE )
	{
		$args = [
			'taxonomy'   => (array) $taxonomy,
			'fields'     => $fields ?? 'id=>name',
			'hide_empty' => FALSE,
		];

		if ( $ordering )
			$args = array_merge( $args, [
				'order'      => 'ASC',
				'orderby'    => 'meta_value_num, name', // 'name',
				'meta_query' => [
					// @REF: https://core.trac.wordpress.org/ticket/34996
					// FIXME: drop order here: see Terms: `apply_ordering`
					'relation' => 'OR',
					[
						'key'     => 'order',
						'compare' => 'NOT EXISTS'
					],
					[
						'key'     => 'order',
						'compare' => '>=',
						'value'   => 0,
					],
				],
			] );

		$query = new \WP_Term_Query( array_merge( $args, $extra ) );

		if ( empty( $query->terms ) )
			return [];

		return $query->terms;
	}

	public static function listTermsJS( string $taxonomy, ?array $fields = NULL, array $extra = [] )
	{
		$fields ??= [
			'term_id',
			'name',
		];

		return array_map( function ( $term ) use ( $fields ) {
			return Core\Arraay::keepByKeys( get_object_vars( $term ), $fields );
		}, self::listTerms( $taxonomy, 'all', $extra ) );
	}

	#[\Deprecated( 'USE `WordPress\TermMeta::all()`' )]
	public static function getTermMeta( mixed $term, false|array $keys = FALSE, bool $single = TRUE ): false|array
	{
		return TermMeta::all( $term, $keys, $single );
	}

	public static function addSupport( string $taxonomy, string|array $features ): void
	{
		global $NucleusTaxonomyFeatures;

		foreach ( (array) $features as $feature )

			if ( 2 == func_num_args() )
				$NucleusTaxonomyFeatures[$taxonomy][$feature] = TRUE;

			else
				$NucleusTaxonomyFeatures[$taxonomy][$feature] = array_slice( func_get_args(), 2 );
	}

	public static function removeSupport( string $taxonomy, string $feature ): void
	{
		global $NucleusTaxonomyFeatures;

		unset( $NucleusTaxonomyFeatures[$taxonomy][$feature] );
	}

	public static function getAllSupports( string $taxonomy )
	{
		global $NucleusTaxonomyFeatures;

		if ( isset( $NucleusTaxonomyFeatures[$taxonomy] ) )
			return $NucleusTaxonomyFeatures[$taxonomy];

		return [];
	}

	public static function supports( string $taxonomy, string $feature )
	{
		$all = self::getAllSupports( $taxonomy );

		if ( isset( $all[$feature][0] ) && is_array( $all[$feature][0] ) )
			return $all[$feature][0];

		return [];
	}

	public static function getBySupport( string|array $feature, string $operator = 'and' )
	{
		global $NucleusTaxonomyFeatures;

		$features = array_fill_keys( (array) $feature, TRUE );

		return array_keys( wp_filter_object_list( $NucleusTaxonomyFeatures, $features, $operator ) );
	}

	public static function isThumbnail( int $attachment_id, ?string $meta_key = NULL )
	{
		if ( ! $attachment_id )
			return FALSE;

		$query = new \WP_Term_Query( [
			// `'taxonomy'   => (array) $taxonomy,`
			'orderby'     => 'none',
			'meta_query'  => [ [
				'value'   => $attachment_id,
				'key'     => $meta_key ?? 'image',
				'compare' => '=',
			] ],
			'fields'     => 'ids',
			'hide_empty' => FALSE,
		] );

		return empty( $query->terms ) ? [] : $query->terms;
	}

	// NOTE: must add `add_thickbox()` for thick-box
	// @SEE: `Scripts::enqueueThickBox()`
	public static function htmlFeaturedImage(
		int               $term_id,
		null|string|array $size     = NULL,
		bool              $link     = TRUE,
		?string           $meta_key = NULL
	): string {

		$size ??= Media::getAttachmentImageDefaultSize( NULL, Term::taxonomy( $term_id ) ?: NULL );

		return Media::htmlAttachmentImage(
			self::getThumbnailID( $term_id, $meta_key ),
			$size,
			$link,
			[
				'term' => $term_id,
			],
			'-featured',
		);
	}

	public static function getThumbnailID( int $term_id, ?string $metakey = NULL )
	{
		// NOTE: this is **NOT** a core filter @since WP 7.0.0
		// @old `geditorial_get_term_thumbnail_id`
		return apply_filters( 'term_thumbnail_id',
			( (int) get_term_meta( $term_id, $metakey ?? 'image', TRUE ) ) ?: FALSE,
			get_term( $term_id ),
		);
	}

	#[\Deprecated( 'USE `WordPress\Taxonomy::link()`' )]
	public static function getArchiveLink( string $taxonomy )
	{
		return self::link( $taxonomy );
	}

	#[\Deprecated( 'USE `WordPress\Term::title()`' )]
	public static function getTermTitle( int $term, mixed $fallback = NULL, bool $filter = TRUE )
	{
		return Term::title( $term, $fallback, $filter );
	}

	/**
	 * Retrieves taxonomy rest route given taxonomy name or object.
	 *
	 * @param string|object $taxonomy
	 * @return false|string
	 */
	public static function getRestRoute( string|object $taxonomy ): false|string
	{
		if ( ! $object = self::object( $taxonomy ) )
			return FALSE;

		if ( ! $object->show_in_rest )
			return FALSE;

		return sprintf( '/%s/%s',
			$object->rest_namespace,
			$object->rest_base,
		);
	}

	public static function disableTermCounting()
	{
		wp_defer_term_counting( TRUE );

		// Also avoids query for post terms.
		remove_action( 'transition_post_status', '_update_term_count_on_transition_post_status', 10 );

		// WooCommerce
		add_filter( 'woocommerce_product_recount_terms', '__return_false' );
	}

	public static function sortByName( array $terms )
	{
		usort( $terms, function ( $a, $b ) {

			$aLast = explode( ' ', $a->name );
			$bLast = explode( ' ', $b->name );

			return strcasecmp( end( $aLast ), end( $bLast ) );
		} );

		return $terms;
	}

	public static function wipeOut( string $taxonomy ): int
	{
		global $wpdb;

		// phpcs:ignore: WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$terms = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT t.*, tt.* FROM {$wpdb->terms} AS t " .
				"INNER JOIN {$wpdb->term_taxonomy} AS tt ON t.term_id = tt.term_id " .
				'WHERE tt.taxonomy IN (%s) ' .
				'ORDER BY t.name ASC',
				$taxonomy
			)
		);

		if ( ! empty( $terms ) ) {
			foreach ( $terms as $term ) {

				// phpcs:ignore: WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->delete( $wpdb->term_taxonomy, [ 'term_taxonomy_id' => $term->term_taxonomy_id ] );

				// phpcs:ignore: WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->delete( $wpdb->term_relationships, [ 'term_taxonomy_id' => $term->term_taxonomy_id ] );

				// phpcs:ignore: WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->delete( $wpdb->terms, [ 'term_id' => $term->term_id ] );
			}
		}

		// phpcs:ignore: WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( $wpdb->term_taxonomy, [ 'taxonomy' => $taxonomy ], [ '%s' ] );

		// `flush_rewrite_rules();`

		return count( $terms );
	}
}
