<?php
/**
 * Video custom post type, collections and editor.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Video post type with YouTube, external URL and Media Library sources.
 */
final class Videos {

	public const POST_TYPE = 'advercio_video';

	public const COLLECTION_TAXONOMY = 'advercio_video_collection';

	public const META_SOURCE = '_amg_video_source';

	public const META_URL = '_amg_video_url';

	public const META_YOUTUBE_ID = '_amg_youtube_id';

	public const META_ATTACHMENT = '_amg_video_attachment_id';

	public const META_DURATION = '_amg_duration';

	public const META_FEATURED = '_amg_featured';

	public const META_VIEWS = '_amg_views';

	/**
	 * Hooks.
	 */
	public function register_hooks(): void {
		add_action( 'init', [ self::class, 'register_post_type' ], 6 );
		add_filter( 'use_block_editor_for_post_type', [ $this, 'disable_block_editor' ], 10, 2 );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, [ $this, 'add_meta_boxes' ] );
		add_action( 'save_post_' . self::POST_TYPE, [ $this, 'save' ] );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', [ $this, 'columns' ] );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', [ $this, 'column_content' ], 10, 2 );
		add_filter( 'manage_edit-' . self::POST_TYPE . '_sortable_columns', [ $this, 'sortable_columns' ] );
		add_action( 'restrict_manage_posts', [ $this, 'list_filters' ] );
		add_action( 'pre_get_posts', [ $this, 'admin_query' ] );
		add_filter( 'bulk_actions-edit-' . self::POST_TYPE, [ $this, 'bulk_actions' ] );
		add_filter( 'handle_bulk_actions-edit-' . self::POST_TYPE, [ $this, 'handle_bulk_actions' ], 10, 3 );
	}

	/**
	 * Registers the post type and the collection taxonomy.
	 */
	public static function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			[
				'labels'          => [
					'name'               => __( 'Videos', 'advercio-media-gallery' ),
					'singular_name'      => __( 'Video', 'advercio-media-gallery' ),
					'add_new'            => __( 'Add New Video', 'advercio-media-gallery' ),
					'add_new_item'       => __( 'Add New Video', 'advercio-media-gallery' ),
					'edit_item'          => __( 'Edit Video', 'advercio-media-gallery' ),
					'new_item'           => __( 'New Video', 'advercio-media-gallery' ),
					'view_item'          => __( 'View Video', 'advercio-media-gallery' ),
					'view_items'         => __( 'View Videos', 'advercio-media-gallery' ),
					'search_items'       => __( 'Search Videos', 'advercio-media-gallery' ),
					'not_found'          => __( 'No videos found.', 'advercio-media-gallery' ),
					'not_found_in_trash' => __( 'No videos found in Trash.', 'advercio-media-gallery' ),
					'all_items'          => __( 'Videos', 'advercio-media-gallery' ),
					'featured_image'     => __( 'Video thumbnail', 'advercio-media-gallery' ),
					'set_featured_image' => __( 'Set video thumbnail', 'advercio-media-gallery' ),
				],
				'public'          => true,
				'show_ui'         => true,
				'show_in_menu'    => false,
				'show_in_rest'    => true,
				'rest_base'       => 'advercio-videos',
				'has_archive'     => true,
				'rewrite'         => [ 'slug' => 'videos' ],
				'supports'        => [ 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'page-attributes', 'revisions' ],
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			]
		);

		register_taxonomy(
			self::COLLECTION_TAXONOMY,
			[ self::POST_TYPE ],
			[
				'labels'            => [
					'name'          => __( 'Video Collections', 'advercio-media-gallery' ),
					'singular_name' => __( 'Video Collection', 'advercio-media-gallery' ),
					'add_new_item'  => __( 'Add New Collection', 'advercio-media-gallery' ),
					'edit_item'     => __( 'Edit Collection', 'advercio-media-gallery' ),
					'search_items'  => __( 'Search Collections', 'advercio-media-gallery' ),
					'all_items'     => __( 'All Collections', 'advercio-media-gallery' ),
					'menu_name'     => __( 'Video Collections', 'advercio-media-gallery' ),
					'not_found'     => __( 'No collections found.', 'advercio-media-gallery' ),
				],
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_in_menu'      => false,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => [ 'slug' => 'video-collection' ],
			]
		);

		$auth = static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', (int) $post_id );

		register_post_meta(
			self::POST_TYPE,
			self::META_DURATION,
			[
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => [ Utils::class, 'sanitize_duration' ],
				'auth_callback'     => $auth,
			]
		);

		register_post_meta(
			self::POST_TYPE,
			self::META_FEATURED,
			[
				'type'          => 'boolean',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => $auth,
			]
		);
	}

	/**
	 * Videos use the classic edit screen.
	 *
	 * @param bool   $use_block_editor Current value.
	 * @param string $post_type        Post type.
	 * @return bool
	 */
	public function disable_block_editor( $use_block_editor, $post_type ) {
		return self::POST_TYPE === $post_type ? false : $use_block_editor;
	}

	/**
	 * Meta boxes.
	 */
	public function add_meta_boxes(): void {
		add_meta_box( 'amg-video-source', __( 'Video Source', 'advercio-media-gallery' ), [ $this, 'render_source_box' ], self::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Source meta box.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function render_source_box( \WP_Post $post ): void {
		wp_nonce_field( 'amg_save_video', 'amg_video_nonce' );

		$video = self::get_video( $post->ID );

		include ADVERCIO_MEDIA_GALLERY_DIR . 'admin/views/video-source.php';
	}

	/**
	 * Saves video meta after strict validation.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save( int $post_id ): void {
		if ( ! isset( $_POST['amg_video_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['amg_video_nonce'] ) ), 'amg_save_video' ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$source        = Utils::pick( isset( $_POST['amg_video_source'] ) ? sanitize_key( wp_unslash( $_POST['amg_video_source'] ) ) : '', Utils::VIDEO_SOURCES, 'youtube' );
		$url           = isset( $_POST['amg_video_url'] ) ? trim( esc_url_raw( wp_unslash( $_POST['amg_video_url'] ), [ 'http', 'https' ] ) ) : '';
		$attachment_id = isset( $_POST['amg_video_attachment_id'] ) ? absint( $_POST['amg_video_attachment_id'] ) : 0;
		$duration      = isset( $_POST['amg_duration'] ) ? Utils::sanitize_duration( sanitize_text_field( wp_unslash( $_POST['amg_duration'] ) ) ) : '';
		$error         = '';

		delete_post_meta( $post_id, self::META_YOUTUBE_ID );

		switch ( $source ) {
			case 'youtube':
				$youtube_id = Utils::parse_youtube_id( $url );
				if ( $youtube_id ) {
					update_post_meta( $post_id, self::META_YOUTUBE_ID, $youtube_id );
				} elseif ( '' !== $url ) {
					$error = __( 'The YouTube URL could not be recognised. Use a youtube.com/watch, youtu.be or youtube.com/shorts link.', 'advercio-media-gallery' );
					$url   = '';
				}
				$attachment_id = 0;
				break;

			case 'url':
				if ( '' !== $url && ! Utils::is_allowed_video_url( $url ) ) {
					$error = __( 'Video URLs must use http(s) and point to an MP4, M4V, WebM, OGV or MOV file.', 'advercio-media-gallery' );
					$url   = '';
				}
				$attachment_id = 0;
				break;

			case 'attachment':
				if ( $attachment_id && ! wp_attachment_is( 'video', $attachment_id ) ) {
					$error         = __( 'The selected Media Library file is not a video.', 'advercio-media-gallery' );
					$attachment_id = 0;
				}
				$url = '';

				if ( $attachment_id && '' === $duration ) {
					$meta     = wp_get_attachment_metadata( $attachment_id );
					$duration = is_array( $meta ) && ! empty( $meta['length'] ) ? Utils::format_duration( (int) $meta['length'] ) : '';
				}
				break;
		}

		update_post_meta( $post_id, self::META_SOURCE, $source );
		$this->update_or_delete( $post_id, self::META_URL, $url );
		$this->update_or_delete( $post_id, self::META_ATTACHMENT, $attachment_id ? (string) $attachment_id : '' );
		$this->update_or_delete( $post_id, self::META_DURATION, $duration );

		if ( ! empty( $_POST['amg_featured'] ) ) {
			update_post_meta( $post_id, self::META_FEATURED, 1 );
		} else {
			delete_post_meta( $post_id, self::META_FEATURED );
		}

		if ( $error ) {
			set_transient( 'amg_video_error_' . get_current_user_id(), $error, 60 );
			add_filter( 'redirect_post_location', static fn( $location ) => add_query_arg( 'amg_video_error', 1, $location ) );
		}

		Dashboard::flush_cache();
	}

	/**
	 * Updates a meta value, or deletes it when empty.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param string $value   Value.
	 */
	private function update_or_delete( int $post_id, string $key, string $value ): void {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}

	/**
	 * Returns normalised video data.
	 *
	 * @param int $post_id Video post ID.
	 * @return array{source: string, url: string, youtube_id: string, attachment_id: int, duration: string, featured: bool, is_short: bool, src: string, mime: string}
	 */
	public static function get_video( int $post_id ): array {
		$source        = Utils::pick( get_post_meta( $post_id, self::META_SOURCE, true ), Utils::VIDEO_SOURCES, 'youtube' );
		$url           = (string) get_post_meta( $post_id, self::META_URL, true );
		$attachment_id = (int) get_post_meta( $post_id, self::META_ATTACHMENT, true );
		$src           = '';
		$mime          = '';

		if ( 'attachment' === $source && $attachment_id ) {
			$src  = (string) wp_get_attachment_url( $attachment_id );
			$mime = (string) get_post_mime_type( $attachment_id );
		} elseif ( 'url' === $source && $url ) {
			$src      = $url;
			$filetype = wp_check_filetype( (string) wp_parse_url( $url, PHP_URL_PATH ) );
			$mime     = (string) ( $filetype['type'] ?? '' );
		}

		return [
			'source'        => $source,
			'url'           => $url,
			'youtube_id'    => (string) get_post_meta( $post_id, self::META_YOUTUBE_ID, true ),
			'attachment_id' => $attachment_id,
			'duration'      => (string) get_post_meta( $post_id, self::META_DURATION, true ),
			'featured'      => (bool) get_post_meta( $post_id, self::META_FEATURED, true ),
			'is_short'      => 'youtube' === $source && Utils::is_youtube_short( $url ),
			'src'           => $src,
			'mime'          => $mime,
		];
	}

	/**
	 * Thumbnail URL: featured image, otherwise YouTube's public thumbnail (hotlinked, never downloaded).
	 *
	 * @param int    $post_id Video post ID.
	 * @param string $size    Image size.
	 * @return string
	 */
	public static function get_thumbnail_url( int $post_id, string $size = 'medium_large' ): string {
		$thumb = get_the_post_thumbnail_url( $post_id, $size );
		if ( $thumb ) {
			return (string) $thumb;
		}

		$youtube_id = (string) get_post_meta( $post_id, self::META_YOUTUBE_ID, true );

		return $youtube_id ? 'https://i.ytimg.com/vi/' . rawurlencode( $youtube_id ) . '/hqdefault.jpg' : '';
	}

	/**
	 * Builds the embeddable player source for a video.
	 *
	 * @param array<string, mixed> $video          Data from get_video().
	 * @param bool                 $privacy        Use youtube-nocookie.com.
	 * @param bool                 $autoplay       Autoplay after a user click.
	 * @return string
	 */
	public static function embed_url( array $video, bool $privacy, bool $autoplay = true ): string {
		if ( 'youtube' !== $video['source'] || empty( $video['youtube_id'] ) ) {
			return '';
		}

		$base = $privacy ? 'https://www.youtube-nocookie.com/embed/' : 'https://www.youtube.com/embed/';

		return add_query_arg(
			[
				'rel'            => 0,
				'modestbranding' => 1,
				'playsinline'    => 1,
				'autoplay'       => $autoplay ? 1 : 0,
			],
			$base . rawurlencode( (string) $video['youtube_id'] )
		);
	}

	/**
	 * Displays a validation error after redirect.
	 */
	public static function render_error_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( empty( $_GET['amg_video_error'] ) ) {
			return;
		}

		$key   = 'amg_video_error_' . get_current_user_id();
		$error = get_transient( $key );
		if ( $error ) {
			delete_transient( $key );
			printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( (string) $error ) );
		}
	}

	/**
	 * List columns.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function columns( array $columns ): array {
		$new = [];
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$new['amg_thumb'] = '<span class="screen-reader-text">' . esc_html__( 'Thumbnail', 'advercio-media-gallery' ) . '</span>';
			}
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['amg_source']   = esc_html__( 'Source', 'advercio-media-gallery' );
				$new['amg_duration'] = esc_html__( 'Duration', 'advercio-media-gallery' );
				$new['amg_featured'] = '<span class="dashicons dashicons-star-filled" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Featured', 'advercio-media-gallery' ) . '</span>';
			}
		}

		if ( Plugin::instance()->settings->get( 'view_tracking' ) ) {
			$new['amg_views'] = esc_html__( 'Views', 'advercio-media-gallery' );
		}

		return $new;
	}

	/**
	 * Column content.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 */
	public function column_content( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'amg_thumb':
				$url = self::get_thumbnail_url( $post_id, 'thumbnail' );
				echo $url ? '<img class="amg-list-thumb amg-list-thumb--video" src="' . esc_url( $url ) . '" alt="" loading="lazy" />' : '<span class="amg-list-thumb amg-list-thumb--empty" aria-hidden="true"></span>';
				break;
			case 'amg_source':
				$labels = [
					'youtube'    => __( 'YouTube', 'advercio-media-gallery' ),
					'url'        => __( 'Video URL', 'advercio-media-gallery' ),
					'attachment' => __( 'Media Library', 'advercio-media-gallery' ),
				];
				$video  = self::get_video( $post_id );
				echo esc_html( $labels[ $video['source'] ] . ( $video['is_short'] ? ' · Shorts' : '' ) );
				break;
			case 'amg_duration':
				$duration = (string) get_post_meta( $post_id, self::META_DURATION, true );
				echo $duration ? esc_html( $duration ) : '&mdash;';
				break;
			case 'amg_featured':
				echo get_post_meta( $post_id, self::META_FEATURED, true )
					? '<span class="dashicons dashicons-star-filled amg-star" aria-label="' . esc_attr__( 'Featured', 'advercio-media-gallery' ) . '"></span>'
					: '<span class="dashicons dashicons-star-empty amg-star amg-star--off" aria-label="' . esc_attr__( 'Not featured', 'advercio-media-gallery' ) . '"></span>';
				break;
			case 'amg_views':
				echo esc_html( number_format_i18n( (int) get_post_meta( $post_id, self::META_VIEWS, true ) ) );
				break;
		}
	}

	/**
	 * Sortable columns.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function sortable_columns( array $columns ): array {
		$columns['amg_views'] = 'amg_views';

		return $columns;
	}

	/**
	 * Collection / category / featured filters.
	 *
	 * @param string $post_type Post type.
	 */
	public function list_filters( $post_type ): void {
		if ( self::POST_TYPE !== $post_type ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$collection = isset( $_GET[ self::COLLECTION_TAXONOMY ] ) ? sanitize_title( wp_unslash( $_GET[ self::COLLECTION_TAXONOMY ] ) ) : '';
		$category   = isset( $_GET[ Categories::TAXONOMY ] ) ? sanitize_title( wp_unslash( $_GET[ Categories::TAXONOMY ] ) ) : '';
		$featured   = isset( $_GET['amg_featured'] ) ? sanitize_key( wp_unslash( $_GET['amg_featured'] ) ) : '';
		// phpcs:enable

		wp_dropdown_categories(
			[
				'taxonomy'        => self::COLLECTION_TAXONOMY,
				'name'            => self::COLLECTION_TAXONOMY,
				'value_field'     => 'slug',
				'selected'        => $collection,
				'show_option_all' => __( 'All collections', 'advercio-media-gallery' ),
				'hide_empty'      => false,
				'hierarchical'    => true,
			]
		);

		wp_dropdown_categories(
			[
				'taxonomy'        => Categories::TAXONOMY,
				'name'            => Categories::TAXONOMY,
				'value_field'     => 'slug',
				'selected'        => $category,
				'show_option_all' => __( 'All categories', 'advercio-media-gallery' ),
				'hide_empty'      => false,
				'hierarchical'    => true,
			]
		);
		?>
		<label class="screen-reader-text" for="amg-filter-featured"><?php esc_html_e( 'Filter featured', 'advercio-media-gallery' ); ?></label>
		<select name="amg_featured" id="amg-filter-featured">
			<option value=""><?php esc_html_e( 'All videos', 'advercio-media-gallery' ); ?></option>
			<option value="1" <?php selected( $featured, '1' ); ?>><?php esc_html_e( 'Featured only', 'advercio-media-gallery' ); ?></option>
		</select>
		<?php
	}

	/**
	 * Applies admin filters and default ordering.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function admin_query( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || self::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
		if ( ! empty( $_GET['amg_featured'] ) ) {
			$query->set(
				'meta_query',
				[
					[
						'key'   => self::META_FEATURED,
						'value' => '1',
					],
				]
			);
		}

		if ( 'amg_views' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', self::META_VIEWS );
			$query->set( 'orderby', 'meta_value_num' );
		}
	}

	/**
	 * Bulk featured actions.
	 *
	 * @param array<string, string> $actions Actions.
	 * @return array<string, string>
	 */
	public function bulk_actions( array $actions ): array {
		$actions['amg_feature']   = __( 'Mark as featured', 'advercio-media-gallery' );
		$actions['amg_unfeature'] = __( 'Remove from featured', 'advercio-media-gallery' );
		$actions['amg_publish']   = __( 'Publish', 'advercio-media-gallery' );
		$actions['amg_draft']     = __( 'Move to draft', 'advercio-media-gallery' );

		return $actions;
	}

	/**
	 * Handles bulk actions (core verifies the bulk-posts nonce).
	 *
	 * @param string          $redirect Redirect.
	 * @param string          $action   Action.
	 * @param array<int, int> $ids      IDs.
	 * @return string
	 */
	public function handle_bulk_actions( $redirect, $action, $ids ) {
		$map = [
			'amg_feature'   => 'featured',
			'amg_unfeature' => 'unfeatured',
			'amg_publish'   => 'publish',
			'amg_draft'     => 'draft',
		];

		if ( ! isset( $map[ $action ] ) ) {
			return $redirect;
		}

		$changed = 0;
		foreach ( array_map( 'intval', (array) $ids ) as $id ) {
			if ( self::POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}

			switch ( $action ) {
				case 'amg_feature':
					update_post_meta( $id, self::META_FEATURED, 1 );
					++$changed;
					break;
				case 'amg_unfeature':
					delete_post_meta( $id, self::META_FEATURED );
					++$changed;
					break;
				default:
					$status = 'amg_publish' === $action ? 'publish' : 'draft';
					if ( 'publish' === $status && ! current_user_can( 'publish_post', $id ) ) {
						break;
					}
					if ( ! is_wp_error(
						wp_update_post(
							[
								'ID'          => $id,
								'post_status' => $status,
							],
							true
						)
					) ) {
						++$changed;
					}
			}
		}

		Dashboard::flush_cache();

		return add_query_arg(
			[
				'amg_bulk'    => $map[ $action ],
				'amg_changed' => $changed,
			],
			$redirect
		);
	}
}
