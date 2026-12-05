<?php
/**
 * Base test case with common WordPress function stubs.
 *
 * @package Advercio\MediaGallery\Tests
 */

namespace Advercio\MediaGallery\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

/**
 * Sets up Brain Monkey and lightweight implementations of WP sanitizers.
 */
abstract class TestCase extends PHPUnitTestCase {

	/**
	 * Set up.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();

		Functions\stubs(
			[
				'absint'                  => static fn( $value ) => abs( (int) $value ),
				'wp_parse_url'            => static fn( $url, $component = -1 ) => parse_url( $url, $component ), // phpcs:ignore
				'sanitize_text_field'     => static fn( $value ) => trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $value ) ) ),
				'sanitize_textarea_field' => static fn( $value ) => trim( strip_tags( (string) $value ) ),
				'sanitize_key'            => static fn( $value ) => preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ),
				'sanitize_title'          => static fn( $value ) => trim( preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( (string) $value ) ), '-' ),
				'sanitize_html_class'     => static fn( $value ) => preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $value ),
				'esc_url_raw'             => static fn( $value ) => (string) $value,
				'get_intermediate_image_sizes' => static fn() => [ 'thumbnail', 'medium', 'medium_large', 'large' ],
				'add_query_arg'           => static function ( array $args, string $url ): string {
					return $url . ( str_contains( $url, '?' ) ? '&' : '?' ) . http_build_query( $args );
				},
			]
		);
	}

	/**
	 * Tear down.
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}
}
