<?php
/**
 * Tests for query argument building.
 *
 * @package Advercio\MediaGallery\Tests
 */

namespace Advercio\MediaGallery\Tests\Unit;

use Advercio\MediaGallery\Albums;
use Advercio\MediaGallery\Categories;
use Advercio\MediaGallery\Query;
use Advercio\MediaGallery\Videos;

/**
 * @covers \Advercio\MediaGallery\Query
 */
final class QueryTest extends TestCase {

	public function test_album_defaults_are_public_and_paginated(): void {
		$args = Query::album_query_args( [] );

		$this->assertSame( Albums::POST_TYPE, $args['post_type'] );
		$this->assertSame( 'publish', $args['post_status'] );
		$this->assertFalse( $args['has_password'] );
		$this->assertSame( 12, $args['posts_per_page'] );
		$this->assertSame( 1, $args['paged'] );
		$this->assertSame( 'date', $args['orderby'] );
		$this->assertSame( 'DESC', $args['order'] );
		$this->assertArrayNotHasKey( 'tax_query', $args );
		$this->assertArrayNotHasKey( 'meta_query', $args );
	}

	public function test_album_filters(): void {
		$args = Query::album_query_args(
			[
				'categories'   => 'karyakram,vishesh-aayojan',
				'search'       => ' Holi <b>2025</b> ',
				'photographer' => 'Ravi Kumar',
				'year'         => '2025',
				'per_page'     => 1000,
				'page'         => 3,
				'orderby'      => 'title',
			]
		);

		$this->assertSame( 'Holi 2025', $args['s'] );
		$this->assertSame( 100, $args['posts_per_page'], 'per_page is capped.' );
		$this->assertSame( 3, $args['paged'] );
		$this->assertSame( 'title', $args['orderby'] );
		$this->assertSame( 'ASC', $args['order'] );
		$this->assertSame( Categories::TAXONOMY, $args['tax_query'][0]['taxonomy'] );
		$this->assertSame( 'slug', $args['tax_query'][0]['field'] );
		$this->assertSame( [ 'karyakram', 'vishesh-aayojan' ], $args['tax_query'][0]['terms'] );
		$this->assertSame( 'AND', $args['meta_query']['relation'] );
		$this->assertSame( Albums::META_PHOTOGRAPHER, $args['meta_query'][0]['key'] );
		$this->assertSame( [ '2025-01-01', '2025-12-31' ], $args['meta_query'][1]['value'] );
		$this->assertSame( 'BETWEEN', $args['meta_query'][1]['compare'] );
		$this->assertSame( 'CHAR', $args['meta_query'][1]['type'], 'Y-m-d strings compare portably without CAST AS DATE.' );
	}

	public function test_numeric_terms_use_term_ids(): void {
		$args = Query::album_query_args( [ 'categories' => [ 5, '9' ] ] );

		$this->assertSame( 'term_id', $args['tax_query'][0]['field'] );
		$this->assertSame( [ 5, 9 ], $args['tax_query'][0]['terms'] );
	}

	public function test_ids_keep_manual_order(): void {
		$args = Query::album_query_args( [ 'ids' => '9,3,5' ] );

		$this->assertSame( [ 9, 3, 5 ], $args['post__in'] );
		$this->assertSame( 'post__in', $args['orderby'] );
	}

	public function test_event_date_sort_keeps_albums_without_dates(): void {
		$args = Query::album_query_args( [ 'orderby' => 'event_date' ] );

		$this->assertSame( 'OR', $args['meta_query']['amg_event']['relation'] );
		$this->assertSame( 'DESC', $args['orderby']['amg_event_value'] );
	}

	public function test_invalid_dates_are_ignored(): void {
		$args = Query::album_query_args( [ 'date_from' => "2025-01-01' OR 1=1 --" ] );

		$this->assertArrayNotHasKey( 'meta_query', $args );
	}

	public function test_video_featured_and_collections(): void {
		$args = Query::video_query_args(
			[
				'featured'    => 'yes',
				'collections' => 'interviews',
				'categories'  => [ 4 ],
				'orderby'     => 'menu_order',
			]
		);

		$this->assertSame( Videos::POST_TYPE, $args['post_type'] );
		$this->assertSame( Videos::META_FEATURED, $args['meta_query'][0]['key'] );
		$this->assertSame( 'AND', $args['tax_query']['relation'] );
		$this->assertSame( Videos::COLLECTION_TAXONOMY, $args['tax_query'][1]['taxonomy'] );
		$this->assertSame(
			[
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			],
			$args['orderby']
		);
	}

	public function test_video_not_featured_when_flag_false(): void {
		$args = Query::video_query_args( [ 'featured' => 'no' ] );

		$this->assertArrayNotHasKey( 'meta_query', $args );
	}
}
