<?php
/**
 * Gallery media library view.
 *
 * @package Advercio\MediaGallery
 *
 * @var array{type: string, usage: string, s: string, paged: int} $filters
 * @var WP_Query $query
 * @var array<int, WP_Post> $albums
 */

use Advercio\MediaGallery\Albums;
use Advercio\MediaGallery\Media_Library;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only result notice.
$amg_added = isset( $_GET['amg_added'] ) ? absint( $_GET['amg_added'] ) : null;
$amg_album = isset( $_GET['amg_album'] ) ? absint( $_GET['amg_album'] ) : 0;
// phpcs:enable

$amg_base = admin_url( 'admin.php?page=' . Media_Library::PAGE );
?>
<div class="wrap amg-wrap">
	<header class="amg-header">
		<div class="amg-header__brand">
			<span class="amg-logo" aria-hidden="true">A</span>
			<div>
				<h1 class="amg-header__title"><?php esc_html_e( 'Gallery Media Library', 'advercio-media-gallery' ); ?></h1>
				<p class="amg-header__subtitle"><?php esc_html_e( 'Your WordPress Media Library, showing where each file is used in albums.', 'advercio-media-gallery' ); ?></p>
			</div>
		</div>
		<a class="button button-primary" href="<?php echo esc_url( admin_url( 'media-new.php' ) ); ?>"><?php esc_html_e( 'Upload new media', 'advercio-media-gallery' ); ?></a>
	</header>
	<hr class="wp-header-end" />

	<?php if ( null !== $amg_added && $amg_album ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				printf(
					/* translators: 1: number of images, 2: album title link. */
					esc_html__( '%1$s image(s) added to %2$s. Images already in the album were skipped.', 'advercio-media-gallery' ),
					esc_html( number_format_i18n( $amg_added ) ),
					'<a href="' . esc_url( (string) get_edit_post_link( $amg_album ) ) . '">' . esc_html( get_the_title( $amg_album ) ) . '</a>'
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<form method="get" class="amg-filterbar">
		<input type="hidden" name="page" value="<?php echo esc_attr( Media_Library::PAGE ); ?>" />
		<label class="screen-reader-text" for="amg-ml-type"><?php esc_html_e( 'Media type', 'advercio-media-gallery' ); ?></label>
		<select name="amg_type" id="amg-ml-type">
			<option value="image" <?php selected( $filters['type'], 'image' ); ?>><?php esc_html_e( 'Images', 'advercio-media-gallery' ); ?></option>
			<option value="video" <?php selected( $filters['type'], 'video' ); ?>><?php esc_html_e( 'Videos', 'advercio-media-gallery' ); ?></option>
			<option value="all" <?php selected( $filters['type'], 'all' ); ?>><?php esc_html_e( 'Images and videos', 'advercio-media-gallery' ); ?></option>
		</select>
		<label class="screen-reader-text" for="amg-ml-usage"><?php esc_html_e( 'Usage', 'advercio-media-gallery' ); ?></label>
		<select name="amg_usage" id="amg-ml-usage">
			<option value="all" <?php selected( $filters['usage'], 'all' ); ?>><?php esc_html_e( 'All media', 'advercio-media-gallery' ); ?></option>
			<option value="used" <?php selected( $filters['usage'], 'used' ); ?>><?php esc_html_e( 'Used in albums', 'advercio-media-gallery' ); ?></option>
			<option value="unused" <?php selected( $filters['usage'], 'unused' ); ?>><?php esc_html_e( 'Not in any album', 'advercio-media-gallery' ); ?></option>
		</select>
		<label class="screen-reader-text" for="amg-ml-search"><?php esc_html_e( 'Search media', 'advercio-media-gallery' ); ?></label>
		<input type="search" id="amg-ml-search" name="s" value="<?php echo esc_attr( $filters['s'] ); ?>" placeholder="<?php esc_attr_e( 'Search by title or caption…', 'advercio-media-gallery' ); ?>" />
		<button type="submit" class="button"><?php esc_html_e( 'Filter', 'advercio-media-gallery' ); ?></button>
	</form>

	<?php if ( ! $query->have_posts() ) : ?>
		<div class="amg-panel amg-empty-state">
			<span class="dashicons dashicons-admin-media" aria-hidden="true"></span>
			<p><strong><?php esc_html_e( 'No media found', 'advercio-media-gallery' ); ?></strong></p>
			<p><?php esc_html_e( 'Try different filters or upload new media.', 'advercio-media-gallery' ); ?></p>
		</div>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-amg-media-form>
			<input type="hidden" name="action" value="amg_add_to_album" />
			<?php wp_nonce_field( 'amg_add_to_album', 'amg_media_nonce' ); ?>

			<?php if ( $albums && 'video' !== $filters['type'] ) : ?>
				<div class="amg-bulkbar">
					<label for="amg-ml-album"><?php esc_html_e( 'Add selected images to:', 'advercio-media-gallery' ); ?></label>
					<select name="amg_album_id" id="amg-ml-album" required>
						<option value=""><?php esc_html_e( 'Choose an album…', 'advercio-media-gallery' ); ?></option>
						<?php foreach ( $albums as $amg_a ) : ?>
							<option value="<?php echo esc_attr( (string) $amg_a->ID ); ?>"><?php echo esc_html( get_the_title( $amg_a ) ? get_the_title( $amg_a ) : __( '(no title)', 'advercio-media-gallery' ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="submit" class="button button-primary" data-amg-media-submit disabled><?php esc_html_e( 'Add to album', 'advercio-media-gallery' ); ?></button>
					<span class="amg-muted" data-amg-media-count aria-live="polite"></span>
				</div>
			<?php endif; ?>

			<table class="wp-list-table widefat fixed striped amg-media-table">
				<thead>
					<tr>
						<td class="manage-column check-column"><label class="screen-reader-text" for="amg-ml-all"><?php esc_html_e( 'Select all', 'advercio-media-gallery' ); ?></label><input type="checkbox" id="amg-ml-all" data-amg-media-all /></td>
						<th scope="col" class="column-thumb"><span class="screen-reader-text"><?php esc_html_e( 'Preview', 'advercio-media-gallery' ); ?></span></th>
						<th scope="col"><?php esc_html_e( 'File', 'advercio-media-gallery' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Credit', 'advercio-media-gallery' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Used in albums', 'advercio-media-gallery' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Uploaded', 'advercio-media-gallery' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php
				foreach ( $query->posts as $amg_att ) :
					$amg_is_image = wp_attachment_is_image( $amg_att->ID );
					$amg_in       = array_unique( array_map( 'intval', (array) get_post_meta( $amg_att->ID, Albums::META_IN_ALBUM, false ) ) );
					$amg_meta     = wp_get_attachment_metadata( $amg_att->ID );
					?>
					<tr>
						<th scope="row" class="check-column">
							<?php if ( $amg_is_image ) : ?>
								<label class="screen-reader-text" for="amg-ml-<?php echo esc_attr( (string) $amg_att->ID ); ?>"><?php echo esc_html( get_the_title( $amg_att ) ); ?></label>
								<input type="checkbox" id="amg-ml-<?php echo esc_attr( (string) $amg_att->ID ); ?>" name="amg_media[]" value="<?php echo esc_attr( (string) $amg_att->ID ); ?>" data-amg-media-check />
							<?php endif; ?>
						</th>
						<td class="column-thumb">
							<?php if ( $amg_is_image ) : ?>
								<?php echo wp_get_attachment_image( $amg_att->ID, [ 60, 60 ], false, [ 'alt' => '' ] ); ?>
							<?php else : ?>
								<span class="dashicons dashicons-media-video amg-ml-video" aria-hidden="true"></span>
							<?php endif; ?>
						</td>
						<td>
							<strong><a href="<?php echo esc_url( (string) get_edit_post_link( $amg_att->ID ) ); ?>"><?php echo esc_html( get_the_title( $amg_att ) ); ?></a></strong>
							<div class="amg-muted">
								<?php echo esc_html( (string) get_post_mime_type( $amg_att ) ); ?>
								<?php if ( is_array( $amg_meta ) && ! empty( $amg_meta['width'] ) ) : ?>
									· <?php echo esc_html( (int) $amg_meta['width'] . '×' . (int) ( $amg_meta['height'] ?? 0 ) ); ?>
								<?php endif; ?>
							</div>
						</td>
						<td><?php echo esc_html( (string) get_post_meta( $amg_att->ID, Albums::META_CREDIT, true ) ); ?></td>
						<td>
							<?php
							if ( $amg_in ) {
								$amg_links = [];
								foreach ( array_slice( $amg_in, 0, 5 ) as $amg_album_id ) {
									if ( Albums::POST_TYPE === get_post_type( $amg_album_id ) ) {
										$amg_links[] = '<a href="' . esc_url( (string) get_edit_post_link( $amg_album_id ) ) . '">' . esc_html( get_the_title( $amg_album_id ) ) . '</a>';
									}
								}
								echo wp_kses_post( implode( ', ', $amg_links ) );
								if ( count( $amg_in ) > 5 ) {
									/* translators: %d: number of additional albums. */
									echo ' ' . esc_html( sprintf( __( '+%d more', 'advercio-media-gallery' ), count( $amg_in ) - 5 ) );
								}
							} else {
								echo '<span class="amg-muted">&mdash;</span>';
							}
							?>
						</td>
						<td><?php echo esc_html( get_the_date( '', $amg_att ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</form>

		<?php
		$amg_links = paginate_links(
			[
				'base'    => add_query_arg( 'paged', '%#%' ),
				'format'  => '',
				'current' => $filters['paged'],
				'total'   => (int) $query->max_num_pages,
				'type'    => 'plain',
			]
		);
		if ( $amg_links ) :
			?>
			<div class="tablenav bottom"><div class="tablenav-pages amg-pages"><?php echo wp_kses_post( $amg_links ); ?></div></div>
		<?php endif; ?>
	<?php endif; ?>
</div>
