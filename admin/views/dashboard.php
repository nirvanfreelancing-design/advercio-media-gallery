<?php
/**
 * Media dashboard view.
 *
 * @package Advercio\MediaGallery
 *
 * @var array<string, int>   $stats
 * @var array<int, WP_Post>  $albums
 * @var array<int, WP_Post>  $media
 * @var array<int, WP_Post>  $activity
 * @var array<int, WP_Post>  $most_viewed
 * @var bool                 $tracking
 */

use Advercio\MediaGallery\Albums;
use Advercio\MediaGallery\Categories;
use Advercio\MediaGallery\Media_Library;
use Advercio\MediaGallery\Settings;
use Advercio\MediaGallery\Videos;

defined( 'ABSPATH' ) || exit;

$amg_cards = [
	[
		'label' => __( 'Photo albums', 'advercio-media-gallery' ),
		'value' => $stats['albums'],
		/* translators: 1: published count, 2: draft count. */
		'meta'  => sprintf( __( '%1$s published · %2$s drafts', 'advercio-media-gallery' ), number_format_i18n( $stats['albums_published'] ), number_format_i18n( $stats['albums_draft'] ) ),
		'icon'  => 'format-gallery',
		'url'   => admin_url( 'edit.php?post_type=' . Albums::POST_TYPE ),
	],
	[
		'label' => __( 'Images in albums', 'advercio-media-gallery' ),
		'value' => $stats['images'],
		'meta'  => __( 'Distinct Media Library images', 'advercio-media-gallery' ),
		'icon'  => 'format-image',
		'url'   => admin_url( 'admin.php?page=' . Media_Library::PAGE . '&amg_usage=used' ),
	],
	[
		'label' => __( 'Video collections', 'advercio-media-gallery' ),
		'value' => $stats['collections'],
		/* translators: %s: number of categories. */
		'meta'  => sprintf( __( '%s gallery categories', 'advercio-media-gallery' ), number_format_i18n( $stats['categories'] ) ),
		'icon'  => 'playlist-video',
		'url'   => admin_url( 'edit-tags.php?taxonomy=' . Videos::COLLECTION_TAXONOMY . '&post_type=' . Videos::POST_TYPE ),
	],
	[
		'label' => __( 'Videos', 'advercio-media-gallery' ),
		'value' => $stats['videos'],
		/* translators: %s: published count. */
		'meta'  => sprintf( __( '%s published', 'advercio-media-gallery' ), number_format_i18n( $stats['videos_published'] ) ),
		'icon'  => 'video-alt3',
		'url'   => admin_url( 'edit.php?post_type=' . Videos::POST_TYPE ),
	],
];
?>
<div class="wrap amg-wrap">
	<header class="amg-header">
		<div class="amg-header__brand">
			<span class="amg-logo" aria-hidden="true">A</span>
			<div>
				<h1 class="amg-header__title"><?php esc_html_e( 'Media Gallery', 'advercio-media-gallery' ); ?></h1>
				<p class="amg-header__subtitle"><?php esc_html_e( 'Albums, event galleries and video collections', 'advercio-media-gallery' ); ?></p>
			</div>
		</div>
		<form class="amg-search" method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" role="search">
			<input type="hidden" name="post_type" value="<?php echo esc_attr( Albums::POST_TYPE ); ?>" />
			<label class="screen-reader-text" for="amg-dashboard-search"><?php esc_html_e( 'Search albums', 'advercio-media-gallery' ); ?></label>
			<input type="search" id="amg-dashboard-search" name="s" placeholder="<?php esc_attr_e( 'Search albums…', 'advercio-media-gallery' ); ?>" />
			<button type="submit" class="button"><?php esc_html_e( 'Search', 'advercio-media-gallery' ); ?></button>
		</form>
	</header>
	<hr class="wp-header-end" />

	<section class="amg-stats" aria-label="<?php esc_attr_e( 'Statistics', 'advercio-media-gallery' ); ?>">
		<?php foreach ( $amg_cards as $amg_card ) : ?>
			<a class="amg-stat" href="<?php echo esc_url( $amg_card['url'] ); ?>">
				<span class="amg-stat__icon dashicons dashicons-<?php echo esc_attr( $amg_card['icon'] ); ?>" aria-hidden="true"></span>
				<span class="amg-stat__value"><?php echo esc_html( number_format_i18n( (int) $amg_card['value'] ) ); ?></span>
				<span class="amg-stat__label"><?php echo esc_html( $amg_card['label'] ); ?></span>
				<span class="amg-stat__meta"><?php echo esc_html( $amg_card['meta'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</section>

	<section class="amg-quick" aria-label="<?php esc_attr_e( 'Quick actions', 'advercio-media-gallery' ); ?>">
		<?php if ( current_user_can( 'edit_posts' ) ) : ?>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . Albums::POST_TYPE ) ); ?>"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e( 'New photo album', 'advercio-media-gallery' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . Videos::POST_TYPE ) ); ?>"><span class="dashicons dashicons-video-alt3" aria-hidden="true"></span> <?php esc_html_e( 'Add video', 'advercio-media-gallery' ); ?></a>
		<?php endif; ?>
		<?php if ( current_user_can( 'upload_files' ) ) : ?>
			<a class="button" href="<?php echo esc_url( admin_url( 'media-new.php' ) ); ?>"><span class="dashicons dashicons-upload" aria-hidden="true"></span> <?php esc_html_e( 'Upload media', 'advercio-media-gallery' ); ?></a>
		<?php endif; ?>
		<?php if ( current_user_can( 'manage_categories' ) ) : ?>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . Categories::TAXONOMY . '&post_type=' . Albums::POST_TYPE ) ); ?>"><span class="dashicons dashicons-category" aria-hidden="true"></span> <?php esc_html_e( 'Manage categories', 'advercio-media-gallery' ); ?></a>
		<?php endif; ?>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . Settings::PAGE ) ); ?>"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span> <?php esc_html_e( 'Display settings', 'advercio-media-gallery' ); ?></a>
		<?php endif; ?>
	</section>

	<div class="amg-columns">
		<section class="amg-panel amg-panel--wide">
			<header class="amg-panel__header">
				<h2><?php esc_html_e( 'Recently created albums', 'advercio-media-gallery' ); ?></h2>
				<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . Albums::POST_TYPE ) ); ?>"><?php esc_html_e( 'All albums', 'advercio-media-gallery' ); ?></a>
			</header>
			<?php if ( $albums ) : ?>
				<ul class="amg-album-cards">
					<?php
					foreach ( $albums as $amg_album ) :
						$amg_cover = Albums::get_cover_id( $amg_album->ID );
						$amg_count = (int) get_post_meta( $amg_album->ID, Albums::META_COUNT, true );
						$amg_edit  = get_edit_post_link( $amg_album->ID );
						?>
						<li class="amg-album-card">
							<a href="<?php echo esc_url( (string) $amg_edit ); ?>">
								<span class="amg-album-card__media">
									<?php echo $amg_cover ? wp_get_attachment_image( $amg_cover, 'medium', false, [ 'alt' => '' ] ) : '<span class="amg-album-card__placeholder dashicons dashicons-format-gallery" aria-hidden="true"></span>'; ?>
									<span class="amg-album-card__count">
										<?php
										/* translators: %s: number of images. */
										echo esc_html( sprintf( _n( '%s image', '%s images', $amg_count, 'advercio-media-gallery' ), number_format_i18n( $amg_count ) ) );
										?>
									</span>
								</span>
								<span class="amg-album-card__title"><?php echo esc_html( get_the_title( $amg_album ) ? get_the_title( $amg_album ) : __( '(no title)', 'advercio-media-gallery' ) ); ?></span>
								<span class="amg-album-card__meta">
									<span class="amg-status amg-status--<?php echo esc_attr( $amg_album->post_status ); ?>"><?php echo esc_html( (string) get_post_status_object( $amg_album->post_status )?->label ); ?></span>
									<?php echo esc_html( get_the_date( '', $amg_album ) ); ?>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<div class="amg-empty-state">
					<span class="dashicons dashicons-format-gallery" aria-hidden="true"></span>
					<p><strong><?php esc_html_e( 'No albums yet', 'advercio-media-gallery' ); ?></strong></p>
					<p><?php esc_html_e( 'Create your first event album and add photos from the Media Library.', 'advercio-media-gallery' ); ?></p>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . Albums::POST_TYPE ) ); ?>"><?php esc_html_e( 'Create album', 'advercio-media-gallery' ); ?></a>
				</div>
			<?php endif; ?>
		</section>

		<section class="amg-panel">
			<header class="amg-panel__header">
				<h2><?php esc_html_e( 'Recent activity', 'advercio-media-gallery' ); ?></h2>
			</header>
			<?php if ( $activity ) : ?>
				<ul class="amg-activity">
					<?php foreach ( $activity as $amg_item ) : ?>
						<li>
							<span class="dashicons dashicons-<?php echo Albums::POST_TYPE === $amg_item->post_type ? 'format-gallery' : 'video-alt3'; ?>" aria-hidden="true"></span>
							<div>
								<a href="<?php echo esc_url( (string) get_edit_post_link( $amg_item->ID ) ); ?>"><?php echo esc_html( get_the_title( $amg_item ) ? get_the_title( $amg_item ) : __( '(no title)', 'advercio-media-gallery' ) ); ?></a>
								<span class="amg-muted">
									<?php
									printf(
										/* translators: 1: author name, 2: human time diff. */
										esc_html__( 'Updated by %1$s, %2$s ago', 'advercio-media-gallery' ),
										esc_html( (string) get_the_author_meta( 'display_name', (int) $amg_item->post_author ) ),
										esc_html( human_time_diff( (int) get_post_modified_time( 'U', true, $amg_item ) ) )
									);
									?>
								</span>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="amg-muted"><?php esc_html_e( 'Nothing has changed yet.', 'advercio-media-gallery' ); ?></p>
			<?php endif; ?>
		</section>
	</div>

	<div class="amg-columns">
		<section class="amg-panel amg-panel--wide">
			<header class="amg-panel__header">
				<h2><?php esc_html_e( 'Recently uploaded media', 'advercio-media-gallery' ); ?></h2>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Media_Library::PAGE ) ); ?>"><?php esc_html_e( 'Gallery media library', 'advercio-media-gallery' ); ?></a>
			</header>
			<?php if ( $media ) : ?>
				<ul class="amg-media-strip">
					<?php foreach ( $media as $amg_att ) : ?>
						<li>
							<a href="<?php echo esc_url( (string) get_edit_post_link( $amg_att->ID ) ); ?>" title="<?php echo esc_attr( get_the_title( $amg_att ) ); ?>">
								<?php if ( wp_attachment_is_image( $amg_att->ID ) ) : ?>
									<?php echo wp_get_attachment_image( $amg_att->ID, 'thumbnail', false, [ 'alt' => '' ] ); ?>
								<?php else : ?>
									<span class="amg-media-strip__video dashicons dashicons-media-video" aria-hidden="true"></span>
								<?php endif; ?>
								<span class="screen-reader-text"><?php echo esc_html( get_the_title( $amg_att ) ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="amg-muted"><?php esc_html_e( 'No images or videos in the Media Library yet.', 'advercio-media-gallery' ); ?></p>
			<?php endif; ?>
		</section>

		<section class="amg-panel">
			<header class="amg-panel__header">
				<h2><?php esc_html_e( 'Most viewed', 'advercio-media-gallery' ); ?></h2>
			</header>
			<?php if ( ! $tracking ) : ?>
				<p class="amg-muted">
					<?php esc_html_e( 'View tracking is off.', 'advercio-media-gallery' ); ?>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Settings::PAGE ) ); ?>"><?php esc_html_e( 'Enable it in Settings', 'advercio-media-gallery' ); ?></a>
					<?php endif; ?>
				</p>
			<?php elseif ( $most_viewed ) : ?>
				<ol class="amg-ranking">
					<?php foreach ( $most_viewed as $amg_item ) : ?>
						<li>
							<a href="<?php echo esc_url( (string) get_edit_post_link( $amg_item->ID ) ); ?>"><?php echo esc_html( get_the_title( $amg_item ) ); ?></a>
							<span class="amg-muted">
								<?php
								$amg_views = (int) get_post_meta( $amg_item->ID, Albums::META_VIEWS, true );
								/* translators: %s: number of views. */
								echo esc_html( sprintf( _n( '%s view', '%s views', $amg_views, 'advercio-media-gallery' ), number_format_i18n( $amg_views ) ) );
								?>
							</span>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php else : ?>
				<p class="amg-muted"><?php esc_html_e( 'No views recorded yet.', 'advercio-media-gallery' ); ?></p>
			<?php endif; ?>
		</section>
	</div>
</div>
