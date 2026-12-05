<?php
/**
 * Tests for pure helpers.
 *
 * @package Advercio\MediaGallery\Tests
 */

namespace Advercio\MediaGallery\Tests\Unit;

use Advercio\MediaGallery\Utils;

/**
 * @covers \Advercio\MediaGallery\Utils
 */
final class UtilsTest extends TestCase {

	/**
	 * @dataProvider youtube_urls
	 *
	 * @param string $url      URL.
	 * @param string $expected Expected ID.
	 */
	public function test_parse_youtube_id( string $url, string $expected ): void {
		$this->assertSame( $expected, Utils::parse_youtube_id( $url ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function youtube_urls(): array {
		return [
			'watch'              => [ 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ' ],
			'watch extra params' => [ 'https://www.youtube.com/watch?feature=share&v=dQw4w9WgXcQ&t=42s', 'dQw4w9WgXcQ' ],
			'mobile'             => [ 'https://m.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ' ],
			'short link'         => [ 'https://youtu.be/dQw4w9WgXcQ?si=abc', 'dQw4w9WgXcQ' ],
			'shorts'             => [ 'https://www.youtube.com/shorts/abcDEF12345', 'abcDEF12345' ],
			'embed'              => [ 'https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0', 'dQw4w9WgXcQ' ],
			'nocookie'           => [ 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ' ],
			'live'               => [ 'https://www.youtube.com/live/dQw4w9WgXcQ', 'dQw4w9WgXcQ' ],
			'bare id'            => [ 'dQw4w9WgXcQ', 'dQw4w9WgXcQ' ],
			'other host'         => [ 'https://vimeo.com/123456', '' ],
			'lookalike host'     => [ 'https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ', '' ],
			'javascript scheme'  => [ 'javascript:alert(1)//youtube.com/watch?v=dQw4w9WgXcQ', '' ],
			'too short'          => [ 'https://youtu.be/abc', '' ],
			'injection attempt'  => [ 'https://youtu.be/dQw4w9WgXc"><script>', '' ],
			'empty'              => [ '', '' ],
		];
	}

	public function test_is_youtube_short(): void {
		$this->assertTrue( Utils::is_youtube_short( 'https://www.youtube.com/shorts/abcDEF12345' ) );
		$this->assertFalse( Utils::is_youtube_short( 'https://www.youtube.com/watch?v=abcDEF12345' ) );
	}

	public function test_allowed_video_urls(): void {
		$this->assertTrue( Utils::is_allowed_video_url( 'https://cdn.example.com/videos/event.mp4' ) );
		$this->assertTrue( Utils::is_allowed_video_url( 'http://example.com/a/b.WEBM?token=1' ) );
		$this->assertFalse( Utils::is_allowed_video_url( 'https://example.com/file.php' ) );
		$this->assertFalse( Utils::is_allowed_video_url( 'ftp://example.com/video.mp4' ) );
		$this->assertFalse( Utils::is_allowed_video_url( 'javascript:alert(1)//x.mp4' ) );
		$this->assertFalse( Utils::is_allowed_video_url( '/relative/video.mp4' ) );
	}

	/**
	 * @dataProvider durations
	 *
	 * @param string $input    Input.
	 * @param string $expected Normalised output.
	 * @param int    $seconds  Seconds.
	 */
	public function test_durations( string $input, string $expected, int $seconds ): void {
		$this->assertSame( $expected, Utils::sanitize_duration( $input ) );
		$this->assertSame( $seconds, Utils::duration_to_seconds( $input ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string, 2: int}>
	 */
	public static function durations(): array {
		return [
			'seconds only'  => [ '90', '1:30', 90 ],
			'm:ss'          => [ '4:05', '4:05', 245 ],
			'h:mm:ss'       => [ '1:02:03', '1:02:03', 3723 ],
			'iso 8601'      => [ 'PT1M30S', '1:30', 90 ],
			'iso hours'     => [ 'pt2h', '2:00:00', 7200 ],
			'invalid mins'  => [ '1:75', '', 0 ],
			'garbage'       => [ 'abc', '', 0 ],
			'empty'         => [ '', '', 0 ],
			'zero'          => [ '0:00', '', 0 ],
			'bare PT'       => [ 'PT', '', 0 ],
		];
	}

	public function test_iso_duration(): void {
		$this->assertSame( 'PT245S', Utils::iso_duration( '4:05' ) );
		$this->assertSame( '', Utils::iso_duration( 'nope' ) );
	}

	public function test_sanitize_items_dedupes_and_cleans(): void {
		$items = Utils::sanitize_items(
			[
				[
					'id'      => '12',
					'caption' => ' <b>Hello</b> ',
					'credit'  => "Ravi\nKumar",
				],
				[ 'id' => 12 ],
				[ 'id' => 0 ],
				[ 'id' => [ 'nested' ] ],
				'7',
				'not-an-item',
				[ 'caption' => 'missing id' ],
			]
		);

		$this->assertSame(
			[
				[
					'id'      => 12,
					'caption' => 'Hello',
					'credit'  => 'Ravi Kumar',
				],
				[
					'id'      => 7,
					'caption' => '',
					'credit'  => '',
				],
			],
			$items
		);
	}

	public function test_sanitize_items_non_array(): void {
		$this->assertSame( [], Utils::sanitize_items( '' ) );
		$this->assertSame( [], Utils::sanitize_items( null ) );
	}

	public function test_to_bool_or_null(): void {
		foreach ( [ true, 1, '1', 'yes', 'true', 'on', 'show', 'YES' ] as $value ) {
			$this->assertTrue( Utils::to_bool_or_null( $value ), var_export( $value, true ) );
		}
		foreach ( [ false, 0, '0', 'no', 'false', 'off', 'hide' ] as $value ) {
			$this->assertFalse( Utils::to_bool_or_null( $value ), var_export( $value, true ) );
		}
		$this->assertNull( Utils::to_bool_or_null( '' ) );
		$this->assertNull( Utils::to_bool_or_null( 'default' ) );
	}

	public function test_clamp_and_pick(): void {
		$this->assertSame( 8, Utils::clamp_int( '99', 1, 8, 3 ) );
		$this->assertSame( 1, Utils::clamp_int( -5, 1, 8, 3 ) );
		$this->assertSame( 3, Utils::clamp_int( '', 1, 8, 3 ) );
		$this->assertSame( 3, Utils::clamp_int( 'x', 1, 8, 3 ) );
		$this->assertSame( 'masonry', Utils::pick( ' Masonry ', Utils::LAYOUTS, 'grid' ) );
		$this->assertSame( 'grid', Utils::pick( '<script>', Utils::LAYOUTS, 'grid' ) );
		$this->assertSame( 'grid', Utils::pick( [ 'array' ], Utils::LAYOUTS, 'grid' ) );
	}

	public function test_normalize_display_args_inherits_and_overrides(): void {
		$defaults = [
			'layout'          => 'grid',
			'columns'         => 4,
			'columns_tablet'  => 3,
			'columns_mobile'  => 1,
			'aspect_ratio'    => '4:3',
			'gap'             => 12,
			'row_height'      => 220,
			'show_captions'   => true,
			'show_credits'    => false,
			'lightbox'        => true,
			'lazy_load'       => true,
			'pagination'      => 'load_more',
			'per_page'        => 24,
			'mobile_behavior' => 'stack',
		];

		$inherited = Utils::normalize_display_args( [], $defaults );
		$this->assertSame( 'grid', $inherited['layout'] );
		$this->assertSame( 4, $inherited['columns'] );
		$this->assertSame( 3, $inherited['columns_tablet'] );
		$this->assertTrue( $inherited['show_captions'] );
		$this->assertFalse( $inherited['show_credits'] );

		$custom = Utils::normalize_display_args(
			[
				'layout'        => 'justified',
				'columns'       => '2',
				'gap'           => '0',
				'show_captions' => 'hide',
				'show_credits'  => 'show',
				'lightbox'      => '',
				'pagination'    => 'bogus',
				'per_page'      => 500,
				'aspect_ratio'  => '16:9',
			],
			$defaults
		);

		$this->assertSame( 'justified', $custom['layout'] );
		$this->assertSame( 2, $custom['columns'] );
		$this->assertSame( 2, $custom['columns_tablet'], 'Tablet columns never exceed desktop columns by default.' );
		$this->assertSame( 0, $custom['gap'] );
		$this->assertFalse( $custom['show_captions'] );
		$this->assertTrue( $custom['show_credits'] );
		$this->assertTrue( $custom['lightbox'], 'Empty value inherits the global setting.' );
		$this->assertSame( 'load_more', $custom['pagination'] );
		$this->assertSame( 100, $custom['per_page'] );
		$this->assertSame( '16:9', $custom['aspect_ratio'] );
	}

	public function test_aspect_ratio_css(): void {
		$this->assertSame( '4 / 3', Utils::aspect_ratio_css( '4:3' ) );
		$this->assertSame( '16 / 9', Utils::aspect_ratio_css( '16:9' ) );
		$this->assertSame( 'auto', Utils::aspect_ratio_css( 'original' ) );
		$this->assertSame( 'auto', Utils::aspect_ratio_css( '4:0' ) );
		$this->assertSame( 'auto', Utils::aspect_ratio_css( 'calc(1)' ) );
	}

	public function test_justified_flex(): void {
		$this->assertSame(
			[
				'grow'  => 150.0,
				'basis' => 300,
				'ratio' => 1.5,
			],
			Utils::justified_flex( 1500, 1000, 200 )
		);

		// Missing dimensions fall back to 3:2; extreme panoramas are clamped.
		$this->assertSame( 1.5, Utils::justified_flex( 0, 0, 200 )['ratio'] );
		$this->assertSame( 4.0, Utils::justified_flex( 10000, 100, 200 )['ratio'] );
	}

	public function test_paginate(): void {
		$items = range( 1, 25 );

		$first = Utils::paginate( $items, 1, 10 );
		$this->assertSame( range( 1, 10 ), $first['items'] );
		$this->assertSame( 3, $first['pages'] );
		$this->assertTrue( $first['has_more'] );

		$last = Utils::paginate( $items, 3, 10 );
		$this->assertSame( range( 21, 25 ), $last['items'] );
		$this->assertFalse( $last['has_more'] );

		$beyond = Utils::paginate( $items, 99, 10 );
		$this->assertSame( 3, $beyond['page'], 'Out-of-range pages clamp to the last page.' );

		$all = Utils::paginate( $items, 2, 0 );
		$this->assertCount( 25, $all['items'] );
		$this->assertSame( 1, $all['pages'] );

		$empty = Utils::paginate( [], 1, 10 );
		$this->assertSame( 0, $empty['total'] );
		$this->assertFalse( $empty['has_more'] );
	}

	public function test_sanitize_date(): void {
		$this->assertSame( '2025-02-28', Utils::sanitize_date( '2025-02-28' ) );
		$this->assertSame( '', Utils::sanitize_date( '2025-02-30' ) );
		$this->assertSame( '', Utils::sanitize_date( '28/02/2025' ) );
		$this->assertSame( '', Utils::sanitize_date( "2025-02-28' OR 1=1" ) );
	}

	public function test_id_and_slug_lists(): void {
		$this->assertSame( [ 3, 5, 9 ], Utils::parse_id_list( '3, 5,abc,0,9,5' ) );
		$this->assertSame( [ 4, 2 ], Utils::parse_id_list( [ '4', 2, -2 ] ) );
		$this->assertSame( [], Utils::parse_id_list( null ) );
		$this->assertSame( [ 'karyakram', 'news-photos' ], Utils::parse_slug_list( 'karyakram, News Photos,,' ) );
	}
}
