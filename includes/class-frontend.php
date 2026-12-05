<?php
/**
 * Frontend asset loading and single-page auto display.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Registers assets (loaded only where galleries render) and integrates with themes.
 */
final class Frontend {

	public const HANDLE = 'advercio-media-gallery-frontend';

	/**
	 * Constructor.
	 *
	 * @param Settings         $settings Settings.
	 * @param Gallery_Renderer $renderer Renderer.
	 */
	public function __construct( private Settings $settings, private Gallery_Renderer $renderer ) {}

	/**
	 * Hooks.
	 */
	public function register_hooks(): void {
		// Registered early so block.json "style"/"viewScript" handles resolve.
		add_action( 'init', [ $this, 'register_assets' ], 1 );
		add_action( 'wp_enqueue_scripts', [ $this, 'maybe_enqueue' ] );
		add_filter( 'the_content', [ $this, 'auto_display' ], 20 );
	}

	/**
	 * Registers the frontend stylesheet and script.
	 */
	public function register_assets(): void {
		$css_ver = $this->asset_version( 'assets/css/frontend.css' );
		$js_ver  = $this->asset_version( 'assets/js/frontend.js' );

		wp_register_style( self::HANDLE, ADVERCIO_MEDIA_GALLERY_URL . 'assets/css/frontend.css', [], $css_ver );
		wp_register_script(
			self::HANDLE,
			ADVERCIO_MEDIA_GALLERY_URL . 'assets/js/frontend.js',
			[],
			$js_ver,
			[
				'in_footer' => true,
				'strategy'  => 'defer',
			]
		);

		$config = [
			'restUrl' => esc_url_raw( rest_url( Rest_Api::NAMESPACE . '/' ) ),
			'zoom'    => (bool) $this->settings->get( 'lightbox_zoom' ),
			'counter' => (bool) $this->settings->get( 'lightbox_counter' ),
			'track'   => (bool) $this->settings->get( 'view_tracking' ),
			'i18n'    => [
				'close'    => __( 'Close viewer', 'advercio-media-gallery' ),
				'prev'     => __( 'Previous image', 'advercio-media-gallery' ),
				'next'     => __( 'Next image', 'advercio-media-gallery' ),
				'zoomIn'   => __( 'Zoom in', 'advercio-media-gallery' ),
				'zoomOut'  => __( 'Zoom out', 'advercio-media-gallery' ),
				'dialog'   => __( 'Image viewer', 'advercio-media-gallery' ),
				'video'    => __( 'Video player', 'advercio-media-gallery' ),
				/* translators: 1: current image number, 2: total number of images. */
				'counter'  => __( '%1$s of %2$s', 'advercio-media-gallery' ),
				'loading'  => __( 'Loading…', 'advercio-media-gallery' ),
				'loaded'   => __( 'More items loaded.', 'advercio-media-gallery' ),
				'error'    => __( 'Could not load more items. Please try again.', 'advercio-media-gallery' ),
				'loadMore' => __( 'Load more', 'advercio-media-gallery' ),
			],
		];

		wp_add_inline_script( self::HANDLE, 'window.advercioMediaGallery = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Version string: file modification time in development, plugin version otherwise.
	 *
	 * @param string $relative Relative path.
	 * @return string
	 */
	private function asset_version( string $relative ): string {
		$file = ADVERCIO_MEDIA_GALLERY_DIR . $relative;

		return ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG && is_readable( $file ) ) ? (string) filemtime( $file ) : ADVERCIO_MEDIA_GALLERY_VERSION;
	}

	/**
	 * Enqueues assets (safe to call during rendering; idempotent).
	 */
	public static function enqueue(): void {
		wp_enqueue_style( self::HANDLE );
		wp_enqueue_script( self::HANDLE );
	}

	/**
	 * Enqueues in <head> when the current page will need assets, avoiding late styles.
	 * Pages without galleries load nothing.
	 */
	public function maybe_enqueue(): void {
		if ( is_singular( [ Albums::POST_TYPE, Videos::POST_TYPE ] ) || is_post_type_archive( [ Albums::POST_TYPE, Videos::POST_TYPE ] ) || is_tax( [ Categories::TAXONOMY, Videos::COLLECTION_TAXONOMY, Albums::TAG_TAXONOMY ] ) ) {
			self::enqueue();
			return;
		}

		$post = get_post();
		if ( ! $post instanceof \WP_Post || ! is_singular() ) {
			return;
		}

		foreach ( Shortcodes::TAGS as $tag ) {
			if ( has_shortcode( $post->post_content, $tag ) ) {
				self::enqueue();
				return;
			}
		}
	}

	/**
	 * Appends the gallery / player to single album and video content.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function auto_display( $content ) {
		if ( ! $this->settings->get( 'auto_display' ) || ! is_singular( [ Albums::POST_TYPE, Videos::POST_TYPE ] ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post_id = (int) get_the_ID();

		if ( post_password_required( $post_id ) || get_queried_object_id() !== $post_id ) {
			return $content;
		}

		/**
		 * Allows themes to disable auto display for a specific post.
		 *
		 * @param bool $enabled Whether to auto display.
		 * @param int  $post_id Post ID.
		 */
		if ( ! apply_filters( 'advercio_media_gallery_auto_display', true, $post_id ) ) {
			return $content;
		}

		// Prevent recursion if a gallery shortcode is used inside the content.
		remove_filter( 'the_content', [ $this, 'auto_display' ], 20 );

		if ( Albums::POST_TYPE === get_post_type( $post_id ) ) {
			$output = $content . $this->renderer->single_album( $post_id );
		} else {
			$parts  = $this->renderer->single_video( $post_id );
			$output = $parts['before'] . $content . $parts['after'];
		}

		add_filter( 'the_content', [ $this, 'auto_display' ], 20 );

		return $output;
	}
}
