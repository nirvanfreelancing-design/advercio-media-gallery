<?php
/**
 * Tests for block attribute mapping.
 *
 * @package Advercio\MediaGallery\Tests
 */

namespace Advercio\MediaGallery\Tests\Unit;

use Advercio\MediaGallery\Blocks;

/**
 * @covers \Advercio\MediaGallery\Blocks::map_attributes
 */
final class BlocksTest extends TestCase {

	public function test_maps_camel_case_to_renderer_args(): void {
		$args = Blocks::map_attributes(
			[
				'albumId'        => 42,
				'columnsTablet'  => 2,
				'aspectRatio'    => '16:9',
				'showCaptions'   => 'hide',
				'showFilters'    => true,
				'showExcerpt'    => false,
				'perPage'        => 12,
				'gap'            => 0,
				'mobileBehavior' => '',
				'categories'     => [ 3, 4 ],
				'className'      => 'is-style-x',
				'align'          => 'wide',
			]
		);

		$this->assertSame(
			[
				'id'             => 42,
				'columns_tablet' => 2,
				'aspect_ratio'   => '16:9',
				'show_captions'  => 'hide',
				'show_filters'   => 'yes',
				'show_excerpt'   => 'no',
				'per_page'       => 12,
				'gap'            => 0,
				'categories'     => [ 3, 4 ],
			],
			$args
		);
	}

	public function test_video_id_maps_to_id(): void {
		$this->assertSame( [ 'id' => 7 ], Blocks::map_attributes( [ 'videoId' => 7 ] ) );
	}
}
