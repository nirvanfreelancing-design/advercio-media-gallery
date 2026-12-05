<?php
/**
 * Global display settings.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Stores, sanitises and renders the global settings screen.
 */
final class Settings {

	public const OPTION = 'advercio_media_gallery_settings';

	public const PAGE = 'amg-settings';

	/**
	 * Cached settings.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $cache = null;

	/**
	 * Default values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return [
			'layout'                   => 'grid',
			'columns'                  => 3,
			'columns_tablet'           => 2,
			'columns_mobile'           => 1,
			'aspect_ratio'             => '4:3',
			'gap'                      => 12,
			'row_height'               => 220,
			'show_captions'            => true,
			'show_credits'             => true,
			'lightbox'                 => true,
			'lightbox_zoom'            => true,
			'lightbox_counter'         => true,
			'lightbox_image_size'      => 'large',
			'thumbnail_size'           => 'medium_large',
			'pagination'               => 'load_more',
			'per_page'                 => 24,
			'albums_per_page'          => 12,
			'videos_per_page'          => 9,
			'mobile_behavior'          => 'stack',
			'lazy_load'                => true,
			'youtube_privacy'          => true,
			'auto_display'             => true,
			'related_videos'           => 3,
			'view_tracking'            => false,
			'delete_data_on_uninstall' => false,
		];
	}

	/**
	 * Hooks (admin only).
	 */
	public function register_hooks(): void {
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	/**
	 * Returns all settings merged over defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		if ( null === $this->cache ) {
			$stored      = get_option( self::OPTION, [] );
			$this->cache = array_merge( self::defaults(), is_array( $stored ) ? $stored : [] );
		}

		return $this->cache;
	}

	/**
	 * Returns one setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public function get( string $key ) {
		$all = $this->all();

		return $all[ $key ] ?? null;
	}

	/**
	 * Clears the in-memory cache (after updates).
	 */
	public function flush(): void {
		$this->cache = null;
	}

	/**
	 * Sanitises the whole settings array.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$input    = is_array( $input ) ? $input : [];
		$defaults = self::defaults();
		$sizes    = function_exists( 'get_intermediate_image_sizes' ) ? array_merge( get_intermediate_image_sizes(), [ 'full' ] ) : [ 'thumbnail', 'medium', 'medium_large', 'large', 'full' ];
		$bool     = static fn( string $key ): bool => ! empty( $input[ $key ] ) && '0' !== $input[ $key ];

		return [
			'layout'                   => Utils::pick( $input['layout'] ?? '', Utils::LAYOUTS, $defaults['layout'] ),
			'columns'                  => Utils::clamp_int( $input['columns'] ?? '', 1, 8, $defaults['columns'] ),
			'columns_tablet'           => Utils::clamp_int( $input['columns_tablet'] ?? '', 1, 6, $defaults['columns_tablet'] ),
			'columns_mobile'           => Utils::clamp_int( $input['columns_mobile'] ?? '', 1, 4, $defaults['columns_mobile'] ),
			'aspect_ratio'             => Utils::pick( $input['aspect_ratio'] ?? '', Utils::ASPECT_RATIOS, $defaults['aspect_ratio'] ),
			'gap'                      => Utils::clamp_int( $input['gap'] ?? '', 0, 64, $defaults['gap'] ),
			'row_height'               => Utils::clamp_int( $input['row_height'] ?? '', 80, 600, $defaults['row_height'] ),
			'show_captions'            => $bool( 'show_captions' ),
			'show_credits'             => $bool( 'show_credits' ),
			'lightbox'                 => $bool( 'lightbox' ),
			'lightbox_zoom'            => $bool( 'lightbox_zoom' ),
			'lightbox_counter'         => $bool( 'lightbox_counter' ),
			'lightbox_image_size'      => Utils::pick( $input['lightbox_image_size'] ?? '', $sizes, $defaults['lightbox_image_size'] ),
			'thumbnail_size'           => Utils::pick( $input['thumbnail_size'] ?? '', $sizes, $defaults['thumbnail_size'] ),
			'pagination'               => Utils::pick( $input['pagination'] ?? '', Utils::PAGINATION_MODES, $defaults['pagination'] ),
			'per_page'                 => Utils::clamp_int( $input['per_page'] ?? '', 1, 100, $defaults['per_page'] ),
			'albums_per_page'          => Utils::clamp_int( $input['albums_per_page'] ?? '', 1, 60, $defaults['albums_per_page'] ),
			'videos_per_page'          => Utils::clamp_int( $input['videos_per_page'] ?? '', 1, 60, $defaults['videos_per_page'] ),
			'mobile_behavior'          => Utils::pick( $input['mobile_behavior'] ?? '', Utils::MOBILE_BEHAVIOURS, $defaults['mobile_behavior'] ),
			'lazy_load'                => $bool( 'lazy_load' ),
			'youtube_privacy'          => $bool( 'youtube_privacy' ),
			'auto_display'             => $bool( 'auto_display' ),
			'related_videos'           => Utils::clamp_int( $input['related_videos'] ?? '', 0, 12, $defaults['related_videos'] ),
			'view_tracking'            => $bool( 'view_tracking' ),
			'delete_data_on_uninstall' => $bool( 'delete_data_on_uninstall' ),
		];
	}

	/**
	 * Registers the option with the Settings API.
	 */
	public function register_settings(): void {
		register_setting(
			'amg_settings_group',
			self::OPTION,
			[
				'type'              => 'array',
				'sanitize_callback' => [ self::class, 'sanitize' ],
				'default'           => self::defaults(),
			]
		);

		add_action( 'update_option_' . self::OPTION, [ $this, 'flush' ] );
	}

	/**
	 * Settings field definitions, grouped by section (used by the settings view).
	 *
	 * @return array<string, array{title: string, fields: array<string, array<string, mixed>>}>
	 */
	public static function fields(): array {
		$layouts = [
			'grid'       => __( 'Grid', 'advercio-media-gallery' ),
			'masonry'    => __( 'Masonry', 'advercio-media-gallery' ),
			'justified'  => __( 'Justified', 'advercio-media-gallery' ),
			'horizontal' => __( 'Horizontal strip', 'advercio-media-gallery' ),
		];

		$ratios = [
			'original' => __( 'Original', 'advercio-media-gallery' ),
			'1:1'      => __( 'Square (1:1)', 'advercio-media-gallery' ),
			'4:3'      => __( 'Standard (4:3)', 'advercio-media-gallery' ),
			'3:2'      => __( 'Classic (3:2)', 'advercio-media-gallery' ),
			'16:9'     => __( 'Wide (16:9)', 'advercio-media-gallery' ),
			'3:4'      => __( 'Portrait (3:4)', 'advercio-media-gallery' ),
			'2:3'      => __( 'Tall (2:3)', 'advercio-media-gallery' ),
		];

		$sizes = [];
		foreach ( array_merge( get_intermediate_image_sizes(), [ 'full' ] ) as $size ) {
			$sizes[ $size ] = $size;
		}

		return [
			'layout'     => [
				'title'  => __( 'Gallery layout', 'advercio-media-gallery' ),
				'fields' => [
					'layout'          => [
						'label'   => __( 'Default layout', 'advercio-media-gallery' ),
						'type'    => 'select',
						'options' => $layouts,
					],
					'columns'         => [
						'label' => __( 'Desktop columns', 'advercio-media-gallery' ),
						'type'  => 'number',
						'min'   => 1,
						'max'   => 8,
					],
					'columns_tablet'  => [
						'label' => __( 'Tablet columns', 'advercio-media-gallery' ),
						'type'  => 'number',
						'min'   => 1,
						'max'   => 6,
					],
					'columns_mobile'  => [
						'label' => __( 'Mobile columns', 'advercio-media-gallery' ),
						'type'  => 'number',
						'min'   => 1,
						'max'   => 4,
					],
					'aspect_ratio'    => [
						'label'   => __( 'Image aspect ratio', 'advercio-media-gallery' ),
						'type'    => 'select',
						'options' => $ratios,
						'help'    => __( 'Applies to grid and horizontal layouts. Masonry and justified layouts keep original proportions.', 'advercio-media-gallery' ),
					],
					'gap'             => [
						'label' => __( 'Image spacing (px)', 'advercio-media-gallery' ),
						'type'  => 'number',
						'min'   => 0,
						'max'   => 64,
					],
					'row_height'      => [
						'label' => __( 'Justified row height (px)', 'advercio-media-gallery' ),
						'type'  => 'number',
						'min'   => 80,
						'max'   => 600,
					],
					'thumbnail_size'  => [
						'label'   => __( 'Gallery image size', 'advercio-media-gallery' ),
						'type'    => 'select',
						'options' => $sizes,
						'help'    => __( 'Responsive srcset is always generated by WordPress.', 'advercio-media-gallery' ),
					],
					'mobile_behavior' => [
						'label'   => __( 'Mobile behaviour', 'advercio-media-gallery' ),
						'type'    => 'select',
						'options' => [
							'stack' => __( 'Stack into mobile columns', 'advercio-media-gallery' ),
							'swipe' => __( 'Horizontal swipe strip', 'advercio-media-gallery' ),
						],
					],
				],
			],
			'lightbox'   => [
				'title'  => __( 'Lightbox', 'advercio-media-gallery' ),
				'fields' => [
					'lightbox'            => [
						'label' => __( 'Open images in the fullscreen lightbox', 'advercio-media-gallery' ),
						'type'  => 'checkbox',
					],
					'lightbox_zoom'       => [
						'label' => __( 'Enable zoom', 'advercio-media-gallery' ),
						'type'  => 'checkbox',
					],
					'lightbox_counter'    => [
						'label' => __( 'Show image counter', 'advercio-media-gallery' ),
						'type'  => 'checkbox',
					],
					'lightbox_image_size' => [
						'label'   => __( 'Lightbox image size', 'advercio-media-gallery' ),
						'type'    => 'select',
						'options' => $sizes,
					],
				],
			],
			'captions'   => [
				'title'  => __( 'Captions and credits', 'advercio-media-gallery' ),
				'fields' => [
					'show_captions' => [
						'label' => __( 'Show captions', 'advercio-media-gallery' ),
						'type'  => 'checkbox',
					],
					'show_credits'  => [
						'label' => __( 'Show image credits', 'advercio-media-gallery' ),
						'type'  => 'checkbox',
					],
				],
			],
			'pagination' => [
				'title'  => __( 'Pagination and performance', 'advercio-media-gallery' ),
				'fields' => [
					'pagination'      => [
						'label'   => __( 'Pagination', 'advercio-media-gallery' ),
						'type'    => 'select',
						'options' => [
							'load_more' => __( 'Load more button', 'advercio-media-gallery' ),
							'numbers'   => __( 'Numbered pages', 'advercio-media-gallery' ),
							'none'      => __( 'None (show all)', 'advercio-media-gallery' ),
						],
					],
					'per_page'        => [
						'label' => __( 'Images per page', 'advercio-media-gallery' ),
						'type'  => 'number',
						'min'   => 1,
						'max'   => 100,
					],
					'albums_per_page' => [
						'label' => __( 'Albums per page', 'advercio-media-gallery' ),
						'type'  => 'number',
						'min'   => 1,
						'max'   => 60,
					],
					'videos_per_page' => [
						'label' => __( 'Videos per page', 'advercio-media-gallery' ),
						'type'  => 'number',
						'min'   => 1,
						'max'   => 60,
					],
					'lazy_load'       => [
						'label' => __( 'Lazy-load images', 'advercio-media-gallery' ),
						'type'  => 'checkbox',
					],
				],
			],
			'video'      => [
				'title'  => __( 'Video', 'advercio-media-gallery' ),
				'fields' => [
					'youtube_privacy' => [
						'label' => __( 'Privacy-enhanced YouTube (youtube-nocookie.com, load player only on click)', 'advercio-media-gallery' ),
						'type'  => 'checkbox',
					],
					'related_videos'  => [
						'label' => __( 'Related videos on single video pages', 'advercio-media-gallery' ),
						'type'  => 'number',
						'min'   => 0,
						'max'   => 12,
					],
				],
			],
			'advanced'   => [
				'title'  => __( 'Advanced', 'advercio-media-gallery' ),
				'fields' => [
					'auto_display'             => [
						'label' => __( 'Automatically show the gallery / player on single album and video pages', 'advercio-media-gallery' ),
						'type'  => 'checkbox',
					],
					'view_tracking'            => [
						'label' => __( 'Track gallery views (anonymous counter, no personal data stored)', 'advercio-media-gallery' ),
						'type'  => 'checkbox',
					],
					'delete_data_on_uninstall' => [
						'label' => __( 'Delete albums, videos, categories and settings when the plugin is deleted. Media Library files are never deleted.', 'advercio-media-gallery' ),
						'type'  => 'checkbox',
					],
				],
			],
		];
	}
}
