<?php
/**
 * Gallery-aware view of the WordPress Media Library.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Lists image/video attachments with album usage, and adds selected images to albums.
 * Files are never copied or deleted here.
 */
final class Media_Library {

	public const PAGE = 'amg-media';

	private const PER_PAGE = 30;

	/**
	 * Shared instance used as the menu callback.
	 *
	 * @var Media_Library|null
	 */
	private static ?Media_Library $page = null;

	/**
	 * Hooks.
	 */
	public function register_hooks(): void {
		self::$page = $this;
		add_action( 'admin_post_amg_add_to_album', [ $this, 'handle_add_to_album' ] );
	}

	/**
	 * Page instance.
	 *
	 * @return Media_Library
	 */
	public static function instance_page(): Media_Library {
		if ( null === self::$page ) {
			self::$page = new self();
		}

		return self::$page;
	}

	/**
	 * Current filters from the request (read-only).
	 *
	 * @return array{type: string, usage: string, s: string, paged: int}
	 */
	private function filters(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filters.
		return [
			'type'  => Utils::pick( isset( $_GET['amg_type'] ) ? sanitize_key( wp_unslash( $_GET['amg_type'] ) ) : '', [ 'image', 'video', 'all' ], 'image' ),
			'usage' => Utils::pick( isset( $_GET['amg_usage'] ) ? sanitize_key( wp_unslash( $_GET['amg_usage'] ) ) : '', [ 'all', 'used', 'unused' ], 'all' ),
			's'     => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			'paged' => isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1,
		];
		// phpcs:enable
	}

	/**
	 * Runs the attachment query.
	 *
	 * @param array{type: string, usage: string, s: string, paged: int} $f Filters.
	 * @return \WP_Query
	 */
	private function query( array $f ): \WP_Query {
		$args = [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'all' === $f['type'] ? [ 'image', 'video' ] : $f['type'],
			'posts_per_page' => self::PER_PAGE,
			'paged'          => $f['paged'],
			'orderby'        => 'date',
			'order'          => 'DESC',
		];

		if ( '' !== $f['s'] ) {
			$args['s'] = $f['s'];
		}

		if ( 'used' === $f['usage'] ) {
			$args['meta_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'     => Albums::META_IN_ALBUM,
					'compare' => 'EXISTS',
				],
			];
		} elseif ( 'unused' === $f['usage'] ) {
			$args['meta_query'] = [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				[
					'key'     => Albums::META_IN_ALBUM,
					'compare' => 'NOT EXISTS',
				],
			];
		}

		return new \WP_Query( $args );
	}

	/**
	 * Albums the current user can add images to.
	 *
	 * @return array<int, \WP_Post>
	 */
	private function editable_albums(): array {
		$albums = get_posts(
			[
				'post_type'      => Albums::POST_TYPE,
				'post_status'    => [ 'publish', 'draft', 'pending', 'future', 'private' ],
				'posts_per_page' => 100,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			]
		);

		return array_values( array_filter( $albums, static fn( \WP_Post $album ): bool => current_user_can( 'edit_post', $album->ID ) ) );
	}

	/**
	 * Renders the page.
	 */
	public function render(): void {
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'You do not have permission to view the media library.', 'advercio-media-gallery' ) );
		}

		$filters = $this->filters();
		$query   = $this->query( $filters );
		$albums  = $this->editable_albums();

		include ADVERCIO_MEDIA_GALLERY_DIR . 'admin/views/media-library.php';
	}

	/**
	 * Adds selected images to an album (no files are duplicated).
	 */
	public function handle_add_to_album(): void {
		check_admin_referer( 'amg_add_to_album', 'amg_media_nonce' );

		$album_id = isset( $_POST['amg_album_id'] ) ? absint( $_POST['amg_album_id'] ) : 0;
		$ids      = isset( $_POST['amg_media'] ) ? Utils::parse_id_list( wp_unslash( (array) $_POST['amg_media'] ) ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- parse_id_list() casts to positive integers.
		$back     = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=' . self::PAGE );

		if ( ! $album_id || Albums::POST_TYPE !== get_post_type( $album_id ) || ! current_user_can( 'edit_post', $album_id ) ) {
			wp_die( esc_html__( 'You are not allowed to edit this album.', 'advercio-media-gallery' ), '', [ 'response' => 403 ] );
		}

		$items    = Albums::get_items( $album_id, false );
		$existing = array_flip( array_column( $items, 'id' ) );
		$added    = 0;

		foreach ( $ids as $id ) {
			if ( isset( $existing[ $id ] ) || ! wp_attachment_is_image( $id ) || ! current_user_can( 'read_post', $id ) ) {
				continue;
			}

			$items[] = [
				'id'      => $id,
				'caption' => '',
				'credit'  => '',
			];
			++$added;
		}

		Albums::update_items( $album_id, $items );

		if ( ! has_post_thumbnail( $album_id ) && $items ) {
			set_post_thumbnail( $album_id, $items[0]['id'] );
		}

		Dashboard::flush_cache();

		wp_safe_redirect(
			add_query_arg(
				[
					'amg_added' => $added,
					'amg_album' => $album_id,
				],
				$back
			)
		);
		exit;
	}
}
