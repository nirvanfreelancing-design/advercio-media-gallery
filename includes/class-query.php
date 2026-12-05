<?php
/**
 * Album and video query builder (search, filtering, sorting).
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Builds efficient WP_Query arguments shared by the renderer, REST API and blocks.
 */
final class Query {

	/**
	 * Frontend filter query-string keys.
	 */
	public const FILTER_KEYS = [
		'search'       => 'amg_s',
		'category'     => 'amg_cat',
		'photographer' => 'amg_ph',
		'year'         => 'amg_year',
		'orderby'      => 'amg_sort',
		'type'         => 'amg_type',
	];

	/**
	 * Builds WP_Query args for albums.
	 *
	 * Supported $args: ids, categories (slugs), tags (slugs), search, photographer,
	 * date_from, date_to, year, orderby, per_page, page, exclude.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return array<string, mixed>
	 */
	public static function album_query_args( array $args ): array {
		$ids        = Utils::parse_id_list( $args['ids'] ?? [] );
		$query_args = [
			'post_type'           => Albums::POST_TYPE,
			'post_status'         => 'publish',
			'posts_per_page'      => Utils::clamp_int( $args['per_page'] ?? '', 1, 100, 12 ),
			'paged'               => max( 1, (int) ( $args['page'] ?? 1 ) ),
			'ignore_sticky_posts' => true,
			'has_password'        => false,
		];

		if ( $ids ) {
			$query_args['post__in'] = $ids;
		}

		$exclude = Utils::parse_id_list( $args['exclude'] ?? [] );
		if ( $exclude ) {
			$query_args['post__not_in'] = $exclude; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
		}

		$search = isset( $args['search'] ) ? sanitize_text_field( (string) $args['search'] ) : '';
		if ( '' !== $search ) {
			$query_args['s']              = $search;
			$query_args['search_columns'] = [ 'post_title', 'post_excerpt', 'post_content' ];
		}

		$tax_query  = self::tax_query( Categories::TAXONOMY, $args['categories'] ?? [] );
		$tax_query  = array_merge( $tax_query, self::tax_query( Albums::TAG_TAXONOMY, $args['tags'] ?? [] ) );
		$meta_query = [];

		$photographer = isset( $args['photographer'] ) ? sanitize_text_field( (string) $args['photographer'] ) : '';
		if ( '' !== $photographer ) {
			$meta_query[] = [
				'key'   => Albums::META_PHOTOGRAPHER,
				'value' => $photographer,
			];
		}

		$from = Utils::sanitize_date( (string) ( $args['date_from'] ?? '' ) );
		$to   = Utils::sanitize_date( (string) ( $args['date_to'] ?? '' ) );
		$year = Utils::clamp_int( $args['year'] ?? '', 1900, 2200, 0 );

		if ( $year ) {
			$from = $year . '-01-01';
			$to   = $year . '-12-31';
		}

		if ( $from || $to ) {
			// Event dates are stored as normalised Y-m-d strings, so a string comparison is exact and
			// portable (CAST AS DATE is not, e.g. on the SQLite driver used by WordPress Playground).
			$meta_query[] = [
				'key'     => Albums::META_EVENT_DATE,
				'value'   => $from && $to ? [ $from, $to ] : ( $from ? $from : $to ),
				'compare' => $from && $to ? 'BETWEEN' : ( $from ? '>=' : '<=' ),
				'type'    => 'CHAR',
			];
		}

		$orderby = Utils::pick( $args['orderby'] ?? '', Utils::ALBUM_ORDERS, $ids ? 'menu_order' : 'newest' );

		switch ( $orderby ) {
			case 'oldest':
				$query_args['orderby'] = 'date';
				$query_args['order']   = 'ASC';
				break;
			case 'title':
				$query_args['orderby'] = 'title';
				$query_args['order']   = 'ASC';
				break;
			case 'event_date':
				$meta_query['amg_event'] = [
					'relation'        => 'OR',
					'amg_event_value' => [
						'key'     => Albums::META_EVENT_DATE,
						'compare' => 'EXISTS',
						'type'    => 'CHAR',
					],
					[
						'key'     => Albums::META_EVENT_DATE,
						'compare' => 'NOT EXISTS',
					],
				];
				$query_args['orderby']   = [
					'amg_event_value' => 'DESC',
					'date'            => 'DESC',
				];
				break;
			case 'views':
				$query_args['meta_key'] = Albums::META_VIEWS; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$query_args['orderby']  = [
					'meta_value_num' => 'DESC',
					'date'           => 'DESC',
				];
				break;
			case 'menu_order':
				$query_args['orderby'] = $ids ? 'post__in' : 'date';
				break;
			default:
				$query_args['orderby'] = 'date';
				$query_args['order']   = 'DESC';
		}

		if ( $tax_query ) {
			$query_args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		if ( $meta_query ) {
			$meta_query['relation']   = 'AND';
			$query_args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		/**
		 * Filters album query arguments.
		 *
		 * @param array<string, mixed> $query_args WP_Query args.
		 * @param array<string, mixed> $args       Input args.
		 */
		return (array) apply_filters( 'advercio_media_gallery_album_query_args', $query_args, $args );
	}

	/**
	 * Builds WP_Query args for videos.
	 *
	 * Supported $args: ids, categories, collections, featured, search, orderby, per_page, page, exclude.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return array<string, mixed>
	 */
	public static function video_query_args( array $args ): array {
		$ids        = Utils::parse_id_list( $args['ids'] ?? [] );
		$query_args = [
			'post_type'           => Videos::POST_TYPE,
			'post_status'         => 'publish',
			'posts_per_page'      => Utils::clamp_int( $args['per_page'] ?? '', 1, 100, 9 ),
			'paged'               => max( 1, (int) ( $args['page'] ?? 1 ) ),
			'ignore_sticky_posts' => true,
			'has_password'        => false,
		];

		if ( $ids ) {
			$query_args['post__in'] = $ids;
		}

		$exclude = Utils::parse_id_list( $args['exclude'] ?? [] );
		if ( $exclude ) {
			$query_args['post__not_in'] = $exclude; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
		}

		$search = isset( $args['search'] ) ? sanitize_text_field( (string) $args['search'] ) : '';
		if ( '' !== $search ) {
			$query_args['s'] = $search;
		}

		$tax_query = array_merge(
			self::tax_query( Categories::TAXONOMY, $args['categories'] ?? [] ),
			self::tax_query( Videos::COLLECTION_TAXONOMY, $args['collections'] ?? [] )
		);

		if ( count( $tax_query ) > 1 ) {
			$tax_query['relation'] = 'AND';
		}

		if ( $tax_query ) {
			$query_args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		if ( true === Utils::to_bool_or_null( $args['featured'] ?? '' ) ) {
			$query_args['meta_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'   => Videos::META_FEATURED,
					'value' => '1',
				],
			];
		}

		$orderby = Utils::pick( $args['orderby'] ?? '', Utils::ALBUM_ORDERS, $ids ? 'menu_order' : 'newest' );

		switch ( $orderby ) {
			case 'oldest':
				$query_args['orderby'] = 'date';
				$query_args['order']   = 'ASC';
				break;
			case 'title':
				$query_args['orderby'] = 'title';
				$query_args['order']   = 'ASC';
				break;
			case 'views':
				$query_args['meta_key'] = Videos::META_VIEWS; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$query_args['orderby']  = [
					'meta_value_num' => 'DESC',
					'date'           => 'DESC',
				];
				break;
			case 'menu_order':
				$query_args['orderby'] = $ids ? 'post__in' : [
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				];
				break;
			default:
				$query_args['orderby'] = 'date';
				$query_args['order']   = 'DESC';
		}

		/**
		 * Filters video query arguments.
		 *
		 * @param array<string, mixed> $query_args WP_Query args.
		 * @param array<string, mixed> $args       Input args.
		 */
		return (array) apply_filters( 'advercio_media_gallery_video_query_args', $query_args, $args );
	}

	/**
	 * Builds a tax_query clause for slugs or term IDs.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param mixed  $terms    Slugs / IDs (array or comma separated).
	 * @return array<int, array<string, mixed>>
	 */
	private static function tax_query( string $taxonomy, $terms ): array {
		$list = is_array( $terms ) ? $terms : explode( ',', (string) $terms );
		$list = array_filter( array_map( static fn( $t ) => trim( (string) $t ), $list ) );

		if ( ! $list ) {
			return [];
		}

		$numeric = array_filter( $list, 'is_numeric' );

		if ( count( $numeric ) === count( $list ) ) {
			return [
				[
					'taxonomy' => $taxonomy,
					'field'    => 'term_id',
					'terms'    => array_map( 'absint', $list ),
				],
			];
		}

		return [
			[
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', $list ),
			],
		];
	}

	/**
	 * Reads frontend filter values from the current request (read-only, GET form).
	 *
	 * @return array<string, string>
	 */
	public static function request_filters(): array {
		$filters = [];

		foreach ( self::FILTER_KEYS as $arg => $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read-only search form.
			$filters[ $arg ] = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
		}

		$filters['category'] = sanitize_title( $filters['category'] );
		$filters['orderby']  = Utils::pick( $filters['orderby'], [ 'newest', 'oldest', 'title', 'event_date' ], '' );
		$filters['year']     = (string) Utils::clamp_int( $filters['year'], 1900, 2200, 0 );
		$filters['type']     = Utils::pick( $filters['type'], [ 'photos', 'videos' ], '' );

		if ( '0' === $filters['year'] ) {
			$filters['year'] = '';
		}

		return $filters;
	}

	/**
	 * Years that have albums with event dates (for the filter dropdown).
	 *
	 * @return array<int, int>
	 */
	public static function event_years(): array {
		$cached = get_transient( 'amg_event_years' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cached below.
		$years = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT LEFT(pm.meta_value, 4) AS y FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status = 'publish' AND pm.meta_value <> ''
				ORDER BY y DESC LIMIT 100",
				Albums::META_EVENT_DATE,
				Albums::POST_TYPE
			)
		);

		$years = array_values( array_filter( array_map( 'intval', (array) $years ) ) );
		set_transient( 'amg_event_years', $years, DAY_IN_SECONDS );

		return $years;
	}
}
