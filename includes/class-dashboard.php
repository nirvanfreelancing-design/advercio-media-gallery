<?php
/**
 * Media dashboard with live statistics.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Collects real statistics from the database (cached briefly) and renders the dashboard.
 */
final class Dashboard {

	private const CACHE_KEY = 'amg_dashboard_stats';

	/**
	 * Shared instance used as the menu callback.
	 *
	 * @var Dashboard|null
	 */
	private static ?Dashboard $page = null;

	/**
	 * Hooks.
	 */
	public function register_hooks(): void {
		self::$page = $this;
		add_action( 'add_attachment', [ self::class, 'flush_cache' ] );
		add_action( 'transition_post_status', [ $this, 'on_status_change' ], 10, 3 );
	}

	/**
	 * Returns the page instance.
	 *
	 * @return Dashboard
	 */
	public static function instance_page(): Dashboard {
		if ( null === self::$page ) {
			self::$page = new self();
		}

		return self::$page;
	}

	/**
	 * Flushes caches on album / video status changes.
	 *
	 * @param string   $new_status New.
	 * @param string   $old_status Old.
	 * @param \WP_Post $post       Post.
	 */
	public function on_status_change( $new_status, $old_status, $post ): void {
		if ( $post instanceof \WP_Post && in_array( $post->post_type, [ Albums::POST_TYPE, Videos::POST_TYPE ], true ) && $new_status !== $old_status ) {
			self::flush_cache();
		}
	}

	/**
	 * Clears cached statistics.
	 */
	public static function flush_cache(): void {
		delete_transient( self::CACHE_KEY );
		delete_transient( 'amg_event_years' );
	}

	/**
	 * Real statistics.
	 *
	 * @return array<string, int>
	 */
	public static function stats(): array {
		$cached = get_transient( self::CACHE_KEY );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;

		$albums = wp_count_posts( Albums::POST_TYPE );
		$videos = wp_count_posts( Videos::POST_TYPE );

		// Distinct images used in at least one album (reverse index), excluding trashed albums.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- aggregated, cached for 10 minutes.
		$images = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT pm.post_id) FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} a ON a.ID = pm.meta_value
				WHERE pm.meta_key = %s AND a.post_type = %s AND a.post_status NOT IN ('trash', 'auto-draft')",
				Albums::META_IN_ALBUM,
				Albums::POST_TYPE
			)
		);

		$collections = wp_count_terms(
			[
				'taxonomy'   => Videos::COLLECTION_TAXONOMY,
				'hide_empty' => false,
			]
		);
		$categories  = wp_count_terms(
			[
				'taxonomy'   => Categories::TAXONOMY,
				'hide_empty' => false,
			]
		);

		$stats = [
			'albums'           => (int) ( $albums->publish ?? 0 ) + (int) ( $albums->draft ?? 0 ) + (int) ( $albums->private ?? 0 ) + (int) ( $albums->future ?? 0 ) + (int) ( $albums->pending ?? 0 ),
			'albums_published' => (int) ( $albums->publish ?? 0 ),
			'albums_draft'     => (int) ( $albums->draft ?? 0 ),
			'images'           => $images,
			'videos'           => (int) ( $videos->publish ?? 0 ) + (int) ( $videos->draft ?? 0 ) + (int) ( $videos->private ?? 0 ) + (int) ( $videos->future ?? 0 ) + (int) ( $videos->pending ?? 0 ),
			'videos_published' => (int) ( $videos->publish ?? 0 ),
			'collections'      => is_wp_error( $collections ) ? 0 : (int) $collections,
			'categories'       => is_wp_error( $categories ) ? 0 : (int) $categories,
		];

		set_transient( self::CACHE_KEY, $stats, 10 * MINUTE_IN_SECONDS );

		return $stats;
	}

	/**
	 * Recent albums.
	 *
	 * @param int $limit Limit.
	 * @return array<int, \WP_Post>
	 */
	public static function recent_albums( int $limit = 6 ): array {
		return get_posts(
			[
				'post_type'      => Albums::POST_TYPE,
				'post_status'    => [ 'publish', 'draft', 'pending', 'future', 'private' ],
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			]
		);
	}

	/**
	 * Recently uploaded image and video attachments.
	 *
	 * @param int $limit Limit.
	 * @return array<int, \WP_Post>
	 */
	public static function recent_media( int $limit = 12 ): array {
		return get_posts(
			[
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => [ 'image', 'video' ],
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			]
		);
	}

	/**
	 * Most viewed albums and videos.
	 *
	 * @param int $limit Limit.
	 * @return array<int, \WP_Post>
	 */
	public static function most_viewed( int $limit = 5 ): array {
		return get_posts(
			[
				'post_type'      => [ Albums::POST_TYPE, Videos::POST_TYPE ],
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'meta_key'       => Albums::META_VIEWS, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- same key for albums and videos.
				'orderby'        => 'meta_value_num',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			]
		);
	}

	/**
	 * Recent activity: recently modified albums and videos.
	 *
	 * @param int $limit Limit.
	 * @return array<int, \WP_Post>
	 */
	public static function recent_activity( int $limit = 8 ): array {
		return get_posts(
			[
				'post_type'      => [ Albums::POST_TYPE, Videos::POST_TYPE ],
				'post_status'    => [ 'publish', 'draft', 'pending', 'future', 'private' ],
				'posts_per_page' => $limit,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			]
		);
	}

	/**
	 * Renders the dashboard.
	 */
	public function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'advercio-media-gallery' ) );
		}

		$stats       = self::stats();
		$albums      = self::recent_albums();
		$media       = self::recent_media();
		$activity    = self::recent_activity();
		$tracking    = (bool) Plugin::instance()->settings->get( 'view_tracking' );
		$most_viewed = $tracking ? self::most_viewed() : [];

		include ADVERCIO_MEDIA_GALLERY_DIR . 'admin/views/dashboard.php';
	}
}
