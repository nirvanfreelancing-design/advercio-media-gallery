<?php
/**
 * Tests for video embed URLs.
 *
 * @package Advercio\MediaGallery\Tests
 */

namespace Advercio\MediaGallery\Tests\Unit;

use Advercio\MediaGallery\Videos;

/**
 * @covers \Advercio\MediaGallery\Videos::embed_url
 */
final class VideosTest extends TestCase {

	public function test_privacy_enhanced_embed(): void {
		$url = Videos::embed_url(
			[
				'source'     => 'youtube',
				'youtube_id' => 'dQw4w9WgXcQ',
			],
			true,
			true
		);

		$this->assertStringStartsWith( 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?', $url );
		$this->assertStringContainsString( 'rel=0', $url );
		$this->assertStringContainsString( 'autoplay=1', $url );
	}

	public function test_standard_embed_without_autoplay(): void {
		$url = Videos::embed_url(
			[
				'source'     => 'youtube',
				'youtube_id' => 'dQw4w9WgXcQ',
			],
			false,
			false
		);

		$this->assertStringStartsWith( 'https://www.youtube.com/embed/dQw4w9WgXcQ?', $url );
		$this->assertStringContainsString( 'autoplay=0', $url );
	}

	public function test_non_youtube_sources_have_no_embed(): void {
		$this->assertSame(
			'',
			Videos::embed_url(
				[
					'source'     => 'url',
					'youtube_id' => '',
				],
				true
			)
		);
	}
}
