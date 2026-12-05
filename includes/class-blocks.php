<?php
/**
 * Gutenberg block registration (dynamic, server-rendered).
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the seven blocks from build/blocks and renders them through the renderer.
 */
final class Blocks {

	/**
	 * Block folder => renderer method.
	 */
	private const BLOCKS = [
		'photo-gallery'      => 'photo_gallery',
		'album-grid'         => 'album_grid',
		'featured-album'     => 'featured_album',
		'video-gallery'      => 'video_gallery',
		'featured-video'     => 'featured_video',
		'media-carousel'     => 'media_carousel',
		'gallery-categories' => 'gallery_categories',
	];

	/**
	 * Constructor.
	 *
	 * @param Gallery_Renderer $renderer Renderer.
	 */
	public function __construct( private Gallery_Renderer $renderer ) {}

	/**
	 * Hooks.
	 */
	public function register_hooks(): void {
		add_action( 'init', [ $this, 'register' ] );
		add_filter( 'block_categories_all', [ $this, 'category' ] );
	}

	/**
	 * Registers blocks from compiled metadata.
	 */
	public function register(): void {
		foreach ( self::BLOCKS as $folder => $method ) {
			$dir = ADVERCIO_MEDIA_GALLERY_DIR . 'build/blocks/' . $folder;

			if ( ! is_readable( $dir . '/block.json' ) ) {
				continue;
			}

			register_block_type(
				$dir,
				[
					'render_callback' => function ( array $attributes ) use ( $method ): string {
						$html = $this->renderer->{$method}( self::map_attributes( $attributes ) );

						if ( '' === $html ) {
							return '';
						}

						return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
					},
				]
			);
		}
	}

	/**
	 * Adds an "Advercio Media" block category.
	 *
	 * @param array<int, array<string, string>> $categories Categories.
	 * @return array<int, array<string, string>>
	 */
	public function category( array $categories ): array {
		array_unshift(
			$categories,
			[
				'slug'  => 'advercio-media',
				'title' => __( 'Advercio Media', 'advercio-media-gallery' ),
				'icon'  => 'format-gallery',
			]
		);

		return $categories;
	}

	/**
	 * Converts camelCase block attributes to renderer args.
	 *
	 * Tri-state toggles use '' (global default), 'show' or 'hide'.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return array<string, mixed>
	 */
	public static function map_attributes( array $attributes ): array {
		$args = [];

		foreach ( $attributes as $key => $value ) {
			if ( in_array( $key, [ 'className', 'align', 'style', 'lock', 'metadata' ], true ) ) {
				continue;
			}

			$snake = strtolower( (string) preg_replace( '/(?<!^)[A-Z]/', '_$0', (string) $key ) );

			if ( in_array( $snake, [ 'album_id', 'video_id' ], true ) ) {
				$snake = 'id';
			}

			if ( is_bool( $value ) ) {
				$value = $value ? 'yes' : 'no';
			}

			if ( null === $value || '' === $value ) {
				continue;
			}

			$args[ $snake ] = $value;
		}

		return $args;
	}
}
