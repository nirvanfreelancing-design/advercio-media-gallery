<?php
/**
 * Tests for settings sanitisation.
 *
 * @package Advercio\MediaGallery\Tests
 */

namespace Advercio\MediaGallery\Tests\Unit;

use Advercio\MediaGallery\Settings;

/**
 * @covers \Advercio\MediaGallery\Settings
 */
final class SettingsTest extends TestCase {

	public function test_sanitize_empty_input_returns_safe_values(): void {
		$clean = Settings::sanitize( 'not-an-array' );

		$this->assertSame( array_keys( Settings::defaults() ), array_keys( $clean ) );
		$this->assertSame( 'grid', $clean['layout'] );
		$this->assertFalse( $clean['lightbox'], 'Unchecked checkboxes are stored as false.' );
		$this->assertFalse( $clean['delete_data_on_uninstall'] );
	}

	public function test_sanitize_clamps_and_whitelists(): void {
		$clean = Settings::sanitize(
			[
				'layout'                   => 'masonry',
				'columns'                  => '42',
				'columns_mobile'           => '0',
				'aspect_ratio'             => '<script>',
				'gap'                      => '-10',
				'pagination'               => 'numbers',
				'lightbox'                 => '1',
				'show_captions'            => '0',
				'thumbnail_size'           => 'large',
				'lightbox_image_size'      => 'evil-size',
				'per_page'                 => 'abc',
				'delete_data_on_uninstall' => '1',
				'unknown_key'              => 'dropped',
			]
		);

		$this->assertSame( 'masonry', $clean['layout'] );
		$this->assertSame( 8, $clean['columns'] );
		$this->assertSame( 1, $clean['columns_mobile'] );
		$this->assertSame( '4:3', $clean['aspect_ratio'] );
		$this->assertSame( 0, $clean['gap'] );
		$this->assertSame( 'numbers', $clean['pagination'] );
		$this->assertTrue( $clean['lightbox'] );
		$this->assertFalse( $clean['show_captions'] );
		$this->assertSame( 'large', $clean['thumbnail_size'] );
		$this->assertSame( 'large', $clean['lightbox_image_size'], 'Unknown sizes fall back to the default.' );
		$this->assertSame( 24, $clean['per_page'] );
		$this->assertTrue( $clean['delete_data_on_uninstall'] );
		$this->assertArrayNotHasKey( 'unknown_key', $clean );
	}

	public function test_defaults_preserve_data_on_uninstall(): void {
		$this->assertFalse( Settings::defaults()['delete_data_on_uninstall'] );
		$this->assertFalse( Settings::defaults()['view_tracking'], 'Tracking is opt-in.' );
		$this->assertTrue( Settings::defaults()['youtube_privacy'], 'Privacy-enhanced YouTube is on by default.' );
	}
}
