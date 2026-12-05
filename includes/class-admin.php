<?php
/**
 * Administration menu, assets and shared admin screens.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the "Media Gallery" admin menu and loads admin assets on plugin screens only.
 */
final class Admin {

	public const MENU_SLUG = 'advercio-media-gallery';

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 */
	public function __construct( private Settings $settings ) {}

	/**
	 * Hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', [ $this, 'menu' ] );
		add_filter( 'parent_file', [ $this, 'parent_file' ] );
		add_filter( 'submenu_file', [ $this, 'submenu_file' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );
		add_action( 'admin_notices', [ $this, 'notices' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( ADVERCIO_MEDIA_GALLERY_FILE ), [ $this, 'action_links' ] );
		add_filter( 'admin_body_class', [ $this, 'body_class' ] );
		add_filter( 'enter_title_here', [ $this, 'title_placeholder' ], 10, 2 );
	}

	/**
	 * Registers menu pages.
	 */
	public function menu(): void {
		$dashboard = Dashboard::instance_page();

		add_menu_page(
			__( 'Advercio Media Gallery', 'advercio-media-gallery' ),
			__( 'Media Gallery', 'advercio-media-gallery' ),
			'edit_posts',
			self::MENU_SLUG,
			[ $dashboard, 'render' ],
			'dashicons-format-gallery',
			11
		);

		add_submenu_page( self::MENU_SLUG, __( 'Dashboard', 'advercio-media-gallery' ), __( 'Dashboard', 'advercio-media-gallery' ), 'edit_posts', self::MENU_SLUG, [ $dashboard, 'render' ] );
		add_submenu_page( self::MENU_SLUG, __( 'Photo Albums', 'advercio-media-gallery' ), __( 'Photo Albums', 'advercio-media-gallery' ), 'edit_posts', 'edit.php?post_type=' . Albums::POST_TYPE );
		add_submenu_page( self::MENU_SLUG, __( 'Add New Album', 'advercio-media-gallery' ), __( 'Add New Album', 'advercio-media-gallery' ), 'edit_posts', 'post-new.php?post_type=' . Albums::POST_TYPE );
		add_submenu_page( self::MENU_SLUG, __( 'Videos', 'advercio-media-gallery' ), __( 'Videos', 'advercio-media-gallery' ), 'edit_posts', 'edit.php?post_type=' . Videos::POST_TYPE );
		add_submenu_page( self::MENU_SLUG, __( 'Video Collections', 'advercio-media-gallery' ), __( 'Video Collections', 'advercio-media-gallery' ), 'manage_categories', 'edit-tags.php?taxonomy=' . Videos::COLLECTION_TAXONOMY . '&post_type=' . Videos::POST_TYPE );
		add_submenu_page( self::MENU_SLUG, __( 'Categories', 'advercio-media-gallery' ), __( 'Categories', 'advercio-media-gallery' ), 'manage_categories', 'edit-tags.php?taxonomy=' . Categories::TAXONOMY . '&post_type=' . Albums::POST_TYPE );
		add_submenu_page( self::MENU_SLUG, __( 'Album Tags', 'advercio-media-gallery' ), __( 'Album Tags', 'advercio-media-gallery' ), 'manage_categories', 'edit-tags.php?taxonomy=' . Albums::TAG_TAXONOMY . '&post_type=' . Albums::POST_TYPE );
		add_submenu_page( self::MENU_SLUG, __( 'Gallery Media Library', 'advercio-media-gallery' ), __( 'Media Library', 'advercio-media-gallery' ), 'upload_files', Media_Library::PAGE, [ Media_Library::instance_page(), 'render' ] );
		add_submenu_page( self::MENU_SLUG, __( 'Gallery Settings', 'advercio-media-gallery' ), __( 'Settings', 'advercio-media-gallery' ), 'manage_options', Settings::PAGE, [ $this, 'render_settings' ] );
		add_submenu_page( self::MENU_SLUG, __( 'Documentation', 'advercio-media-gallery' ), __( 'Documentation', 'advercio-media-gallery' ), 'edit_posts', 'amg-docs', [ $this, 'render_docs' ] );
	}

	/**
	 * Keeps the Media Gallery menu open on CPT / taxonomy screens.
	 *
	 * @param string $parent_file Parent file.
	 * @return string
	 */
	public function parent_file( $parent_file ) {
		$screen = get_current_screen();

		if ( $screen && ( in_array( $screen->post_type, [ Albums::POST_TYPE, Videos::POST_TYPE ], true ) || in_array( $screen->taxonomy, [ Categories::TAXONOMY, Videos::COLLECTION_TAXONOMY, Albums::TAG_TAXONOMY ], true ) ) ) {
			return self::MENU_SLUG;
		}

		return $parent_file;
	}

	/**
	 * Highlights the correct submenu item.
	 *
	 * @param string|null $submenu_file Submenu file.
	 * @return string|null
	 */
	public function submenu_file( $submenu_file ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return $submenu_file;
		}

		if ( $screen->taxonomy ) {
			$map = [
				Categories::TAXONOMY        => 'edit-tags.php?taxonomy=' . Categories::TAXONOMY . '&post_type=' . Albums::POST_TYPE,
				Videos::COLLECTION_TAXONOMY => 'edit-tags.php?taxonomy=' . Videos::COLLECTION_TAXONOMY . '&post_type=' . Videos::POST_TYPE,
				Albums::TAG_TAXONOMY        => 'edit-tags.php?taxonomy=' . Albums::TAG_TAXONOMY . '&post_type=' . Albums::POST_TYPE,
			];
			return $map[ $screen->taxonomy ] ?? $submenu_file;
		}

		if ( Albums::POST_TYPE === $screen->post_type ) {
			return 'add' === $screen->action ? 'post-new.php?post_type=' . Albums::POST_TYPE : 'edit.php?post_type=' . Albums::POST_TYPE;
		}

		if ( Videos::POST_TYPE === $screen->post_type ) {
			return 'edit.php?post_type=' . Videos::POST_TYPE;
		}

		return $submenu_file;
	}

	/**
	 * Whether the current screen belongs to the plugin.
	 *
	 * @return bool
	 */
	public static function is_plugin_screen(): bool {
		$screen = get_current_screen();

		if ( ! $screen ) {
			return false;
		}

		return in_array( $screen->post_type, [ Albums::POST_TYPE, Videos::POST_TYPE ], true )
			|| in_array( $screen->taxonomy, [ Categories::TAXONOMY, Videos::COLLECTION_TAXONOMY, Albums::TAG_TAXONOMY ], true )
			|| str_contains( (string) $screen->id, self::MENU_SLUG )
			|| str_contains( (string) $screen->id, 'amg-' );
	}

	/**
	 * Admin assets, loaded on plugin screens only.
	 */
	public function assets(): void {
		if ( ! self::is_plugin_screen() ) {
			return;
		}

		$screen = get_current_screen();
		$ver    = ADVERCIO_MEDIA_GALLERY_VERSION;

		wp_enqueue_style( 'amg-admin', ADVERCIO_MEDIA_GALLERY_URL . 'admin/css/admin.css', [], $ver );
		wp_enqueue_script( 'amg-admin', ADVERCIO_MEDIA_GALLERY_URL . 'admin/js/admin.js', [ 'jquery' ], $ver, true );
		wp_localize_script(
			'amg-admin',
			'amgAdmin',
			[
				'i18n' => [
					'selectImage'    => __( 'Select image', 'advercio-media-gallery' ),
					'useImage'       => __( 'Use this image', 'advercio-media-gallery' ),
					'confirmTrash'   => __( 'Move the selected items to the Trash?', 'advercio-media-gallery' ),
					'confirmDelete'  => __( 'Permanently delete the selected items? This cannot be undone. Media Library files are not deleted.', 'advercio-media-gallery' ),
					'confirmRemove'  => __( 'Remove the selected images from this album? The files stay in the Media Library.', 'advercio-media-gallery' ),
					'confirmRemove1' => __( 'Remove this image from the album? The file stays in the Media Library.', 'advercio-media-gallery' ),
				],
			]
		);

		if ( $screen && in_array( $screen->base, [ 'post', 'edit-tags', 'term' ], true ) && current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
		}

		if ( $screen && 'post' === $screen->base && Albums::POST_TYPE === $screen->post_type ) {
			wp_enqueue_script( 'amg-album-editor', ADVERCIO_MEDIA_GALLERY_URL . 'admin/js/album-editor.js', [ 'jquery', 'jquery-ui-sortable', 'amg-admin' ], $ver, true );
			wp_localize_script(
				'amg-album-editor',
				'amgAlbumEditor',
				[
					'i18n' => [
						'frameTitle'  => __( 'Add images to album', 'advercio-media-gallery' ),
						'frameButton' => __( 'Add to album', 'advercio-media-gallery' ),
						/* translators: %d: number of images. */
						'count'       => __( '%d images', 'advercio-media-gallery' ),
						'countOne'    => __( '1 image', 'advercio-media-gallery' ),
						'cover'       => __( 'Cover', 'advercio-media-gallery' ),
						'setCover'    => __( 'Set as album cover', 'advercio-media-gallery' ),
						'remove'      => __( 'Remove from album', 'advercio-media-gallery' ),
						'caption'     => __( 'Caption', 'advercio-media-gallery' ),
						'credit'      => __( 'Credit', 'advercio-media-gallery' ),
						'select'      => __( 'Select image', 'advercio-media-gallery' ),
						'duplicates'  => __( 'Images already in the album were skipped.', 'advercio-media-gallery' ),
						'moved'       => __( 'Image moved.', 'advercio-media-gallery' ),
					],
				]
			);
		}

		if ( $screen && 'post' === $screen->base && Videos::POST_TYPE === $screen->post_type ) {
			wp_enqueue_script( 'amg-video-editor', ADVERCIO_MEDIA_GALLERY_URL . 'admin/js/video-editor.js', [ 'jquery', 'amg-admin' ], $ver, true );
			wp_localize_script(
				'amg-video-editor',
				'amgVideoEditor',
				[
					'i18n' => [
						'frameTitle'  => __( 'Select a video', 'advercio-media-gallery' ),
						'frameButton' => __( 'Use this video', 'advercio-media-gallery' ),
						'detected'    => __( 'YouTube video detected:', 'advercio-media-gallery' ),
						'shorts'      => __( 'YouTube Shorts detected:', 'advercio-media-gallery' ),
						'invalid'     => __( 'This does not look like a YouTube link.', 'advercio-media-gallery' ),
						'badUrl'      => __( 'Use an http(s) link to an MP4, M4V, WebM, OGV or MOV file.', 'advercio-media-gallery' ),
						'okUrl'       => __( 'Video file URL looks valid.', 'advercio-media-gallery' ),
					],
				]
			);
		}
	}

	/**
	 * Admin notices on plugin screens.
	 */
	public function notices(): void {
		if ( ! self::is_plugin_screen() ) {
			return;
		}

		Videos::render_error_notice();

		$screen = get_current_screen();

		if ( $screen && 'edit' === $screen->base && Albums::POST_TYPE === $screen->post_type && current_user_can( 'edit_posts' ) && Dashboard::stats()['albums'] < 3 ) {
			printf(
				'<div class="notice notice-info amg-notice is-dismissible"><p>%s</p></div>',
				wp_kses(
					sprintf(
						/* translators: %s: shortcode example. */
						__( 'Tip: display any album on a page with the <strong>Advercio Photo Gallery</strong> block or the %s shortcode. Album pages also show their gallery automatically.', 'advercio-media-gallery' ),
						'<code>[advercio_photo_gallery id="123"]</code>'
					),
					[
						'strong' => [],
						'code'   => [],
					]
				)
			);
		}
	}

	/**
	 * Plugin list links.
	 *
	 * @param array<int|string, string> $links Links.
	 * @return array<int|string, string>
	 */
	public function action_links( array $links ): array {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . Settings::PAGE ) ) . '">' . esc_html__( 'Settings', 'advercio-media-gallery' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '">' . esc_html__( 'Dashboard', 'advercio-media-gallery' ) . '</a>'
		);

		return $links;
	}

	/**
	 * Adds a body class on plugin screens for scoped styling.
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		return self::is_plugin_screen() ? $classes . ' amg-admin-screen' : $classes;
	}

	/**
	 * Title placeholders.
	 *
	 * @param string   $text Placeholder.
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public function title_placeholder( $text, $post ) {
		if ( Albums::POST_TYPE === $post->post_type ) {
			return __( 'Album title', 'advercio-media-gallery' );
		}
		if ( Videos::POST_TYPE === $post->post_type ) {
			return __( 'Video title', 'advercio-media-gallery' );
		}
		return $text;
	}

	/**
	 * Settings screen.
	 */
	public function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'advercio-media-gallery' ) );
		}

		$values = $this->settings->all();
		$fields = Settings::fields();

		include ADVERCIO_MEDIA_GALLERY_DIR . 'admin/views/settings.php';
	}

	/**
	 * Documentation screen.
	 */
	public function render_docs(): void {
		include ADVERCIO_MEDIA_GALLERY_DIR . 'admin/views/documentation.php';
	}
}
