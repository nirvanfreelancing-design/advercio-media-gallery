<?php
/**
 * Shortcodes.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Registers documented shortcodes mapped onto the renderer.
 */
final class Shortcodes {

	public const TAGS = [
		'advercio_photo_gallery',
		'advercio_album_grid',
		'advercio_featured_album',
		'advercio_video_gallery',
		'advercio_featured_video',
		'advercio_media_carousel',
		'advercio_gallery_categories',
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
	}

	/**
	 * Registers all shortcodes.
	 */
	public function register(): void {
		add_shortcode(
			'advercio_photo_gallery',
			fn( $atts ) => $this->renderer->photo_gallery(
				$this->atts(
					$atts,
					'advercio_photo_gallery',
					[
						'id'         => '',
						'show_title' => '',
					]
				)
			)
		);
		add_shortcode( 'advercio_album_grid', fn( $atts ) => $this->renderer->album_grid( $this->atts( $atts, 'advercio_album_grid', self::album_query_atts() + [ 'show_filters' => '' ] ) ) );
		add_shortcode(
			'advercio_featured_album',
			fn( $atts ) => $this->renderer->featured_album(
				$this->atts(
					$atts,
					'advercio_featured_album',
					[
						'id'         => '',
						'categories' => '',
						'orderby'    => '',
						'preview'    => '',
					]
				)
			)
		);
		add_shortcode(
			'advercio_video_gallery',
			fn( $atts ) => $this->renderer->video_gallery(
				$this->atts(
					$atts,
					'advercio_video_gallery',
					[
						'ids'          => '',
						'categories'   => '',
						'collections'  => '',
						'featured'     => '',
						'search'       => '',
						'orderby'      => '',
						'show_excerpt' => '',
					]
				)
			)
		);
		add_shortcode(
			'advercio_featured_video',
			fn( $atts ) => $this->renderer->featured_video(
				$this->atts(
					$atts,
					'advercio_featured_video',
					[
						'id'               => '',
						'categories'       => '',
						'collections'      => '',
						'show_title'       => '',
						'show_description' => '',
					]
				)
			)
		);
		add_shortcode(
			'advercio_media_carousel',
			fn( $atts ) => $this->renderer->media_carousel(
				$this->atts(
					$atts,
					'advercio_media_carousel',
					[
						'source'      => '',
						'id'          => '',
						'ids'         => '',
						'categories'  => '',
						'collections' => '',
						'featured'    => '',
						'orderby'     => '',
						'limit'       => '',
						'label'       => '',
					]
				)
			)
		);
		add_shortcode(
			'advercio_gallery_categories',
			fn( $atts ) => $this->renderer->gallery_categories(
				$this->atts(
					$atts,
					'advercio_gallery_categories',
					[
						'ids'        => '',
						'parent'     => '',
						'hide_empty' => '',
						'show_count' => '',
						'link_to'    => '',
						'filter_url' => '',
						'display'    => '',
					]
				)
			)
		);
	}

	/**
	 * Album query attributes.
	 *
	 * @return array<string, string>
	 */
	private static function album_query_atts(): array {
		return [
			'ids'          => '',
			'categories'   => '',
			'tags'         => '',
			'search'       => '',
			'photographer' => '',
			'year'         => '',
			'date_from'    => '',
			'date_to'      => '',
			'orderby'      => '',
			'exclude'      => '',
			'show_meta'    => '',
			'show_excerpt' => '',
			'show_count'   => '',
		];
	}

	/**
	 * Display attributes shared by all shortcodes (empty = global setting).
	 *
	 * @return array<string, string>
	 */
	public static function display_atts(): array {
		return [
			'layout'          => '',
			'columns'         => '',
			'columns_tablet'  => '',
			'columns_mobile'  => '',
			'aspect_ratio'    => '',
			'gap'             => '',
			'row_height'      => '',
			'show_captions'   => '',
			'show_credits'    => '',
			'lightbox'        => '',
			'lazy_load'       => '',
			'pagination'      => '',
			'per_page'        => '',
			'mobile_behavior' => '',
			'class'           => '',
		];
	}

	/**
	 * Parses attributes; unknown attributes are dropped.
	 *
	 * @param mixed                $atts     Raw attributes.
	 * @param string               $tag      Shortcode tag.
	 * @param array<string, mixed> $specific Shortcode-specific defaults.
	 * @return array<string, mixed>
	 */
	private function atts( $atts, string $tag, array $specific ): array {
		$parsed = shortcode_atts( array_merge( self::display_atts(), $specific ), is_array( $atts ) ? $atts : [], $tag );
		$parsed = array_map( static fn( $v ) => is_string( $v ) ? sanitize_text_field( $v ) : $v, $parsed );

		$parsed['class_name'] = $parsed['class'];
		unset( $parsed['class'] );

		// Accept "category" as an alias of "categories".
		if ( is_array( $atts ) && isset( $atts['category'] ) && '' === ( $parsed['categories'] ?? '' ) ) {
			$parsed['categories'] = sanitize_text_field( (string) $atts['category'] );
		}

		return array_filter( $parsed, static fn( $v ) => '' !== $v );
	}
}
