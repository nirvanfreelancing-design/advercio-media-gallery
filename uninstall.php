<?php
/**
 * Uninstall routine.
 *
 * Data is preserved by default. Albums, videos, categories, collections and settings are removed only
 * when "Delete data on uninstall" was enabled in Settings. Media Library files are never deleted.
 *
 * @package Advercio\MediaGallery
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Removes plugin data for the current site when the administrator opted in.
 */
function advercio_media_gallery_uninstall_site(): void {
	$settings = get_option( 'advercio_media_gallery_settings', [] );

	if ( ! is_array( $settings ) || empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	$post_types = [ 'advercio_album', 'advercio_video' ];
	$taxonomies = [ 'advercio_gallery_category', 'advercio_gallery_tag', 'advercio_video_collection' ];

	// Taxonomies are not registered while uninstalling; register minimally so terms can be removed.
	foreach ( $taxonomies as $taxonomy ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			register_taxonomy( $taxonomy, $post_types );
		}
	}

	foreach ( $post_types as $post_type ) {
		do {
			$ids = get_posts(
				[
					'post_type'      => $post_type,
					// 'any' skips trash and auto-draft, so list every status explicitly.
					'post_status'    => array_keys( get_post_stati() ),
					'posts_per_page' => 100,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				]
			);

			foreach ( $ids as $id ) {
				// Deletes the album/video post and its meta only. Attachments are untouched.
				wp_delete_post( (int) $id, true );
			}
		} while ( $ids );
	}

	foreach ( $taxonomies as $taxonomy ) {
		$terms = get_terms(
			[
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'ids',
			]
		);

		if ( is_array( $terms ) ) {
			foreach ( $terms as $term_id ) {
				wp_delete_term( (int) $term_id, $taxonomy );
			}
		}
	}

	// Album usage index stored on attachments (the attachments themselves are kept).
	delete_post_meta_by_key( '_amg_in_album' );

	foreach ( [ 'advercio_media_gallery_settings', 'advercio_media_gallery_version', 'advercio_media_gallery_seeded_terms' ] as $option ) {
		delete_option( $option );
	}

	foreach ( [ 'amg_dashboard_stats', 'amg_photographers', 'amg_event_years' ] as $transient ) {
		delete_transient( $transient );
	}
}

if ( is_multisite() ) {
	$advercio_media_gallery_sites = get_sites(
		[
			'fields' => 'ids',
			'number' => 0,
		]
	);

	foreach ( $advercio_media_gallery_sites as $advercio_media_gallery_site ) {
		switch_to_blog( (int) $advercio_media_gallery_site );
		advercio_media_gallery_uninstall_site();
		restore_current_blog();
	}
} else {
	advercio_media_gallery_uninstall_site();
}
