<?php
/**
 * Documentation view.
 *
 * @package Advercio\MediaGallery
 */

defined( 'ABSPATH' ) || exit;

$amg_display_attrs = [
	'layout'          => __( 'grid, masonry, justified or horizontal', 'advercio-media-gallery' ),
	'columns'         => __( 'Desktop columns (1–8)', 'advercio-media-gallery' ),
	'columns_tablet'  => __( 'Tablet columns (1–6)', 'advercio-media-gallery' ),
	'columns_mobile'  => __( 'Mobile columns (1–4)', 'advercio-media-gallery' ),
	'aspect_ratio'    => __( 'original, 1:1, 4:3, 3:2, 16:9, 3:4 or 2:3', 'advercio-media-gallery' ),
	'gap'             => __( 'Spacing between images in px (0–64)', 'advercio-media-gallery' ),
	'row_height'      => __( 'Justified row height in px (80–600)', 'advercio-media-gallery' ),
	'show_captions'   => __( 'yes / no', 'advercio-media-gallery' ),
	'show_credits'    => __( 'yes / no', 'advercio-media-gallery' ),
	'lightbox'        => __( 'yes / no', 'advercio-media-gallery' ),
	'lazy_load'       => __( 'yes / no', 'advercio-media-gallery' ),
	'pagination'      => __( 'none, numbers or load_more', 'advercio-media-gallery' ),
	'per_page'        => __( 'Items per page (1–100)', 'advercio-media-gallery' ),
	'mobile_behavior' => __( 'stack or swipe', 'advercio-media-gallery' ),
	'class'           => __( 'Extra CSS class', 'advercio-media-gallery' ),
];

$amg_shortcodes = [
	[
		'tag'     => 'advercio_photo_gallery',
		'desc'    => __( 'Photo gallery of one album with lightbox.', 'advercio-media-gallery' ),
		'example' => '[advercio_photo_gallery id="123" layout="masonry" columns="4"]',
		'attrs'   => [
			'id'         => __( 'Album ID (required)', 'advercio-media-gallery' ),
			'show_title' => __( 'yes / no — show the album title above the gallery', 'advercio-media-gallery' ),
		],
	],
	[
		'tag'     => 'advercio_album_grid',
		'desc'    => __( 'Grid of album cover cards with optional search and filters.', 'advercio-media-gallery' ),
		'example' => '[advercio_album_grid categories="karyakram" show_filters="yes" pagination="load_more"]',
		'attrs'   => [
			'ids'          => __( 'Comma-separated album IDs', 'advercio-media-gallery' ),
			'categories'   => __( 'Category slugs or IDs', 'advercio-media-gallery' ),
			'tags'         => __( 'Album tag slugs or IDs', 'advercio-media-gallery' ),
			'photographer' => __( 'Exact photographer name', 'advercio-media-gallery' ),
			'year'         => __( 'Event year, e.g. 2025', 'advercio-media-gallery' ),
			'date_from'    => __( 'Event date from (YYYY-MM-DD)', 'advercio-media-gallery' ),
			'date_to'      => __( 'Event date to (YYYY-MM-DD)', 'advercio-media-gallery' ),
			'orderby'      => __( 'newest, oldest, title, event_date or views', 'advercio-media-gallery' ),
			'show_filters' => __( 'yes / no — search, category, year, photographer and sort controls', 'advercio-media-gallery' ),
			'show_meta'    => __( 'yes / no — category, date and location', 'advercio-media-gallery' ),
			'show_excerpt' => __( 'yes / no', 'advercio-media-gallery' ),
			'show_count'   => __( 'yes / no — photo count badge', 'advercio-media-gallery' ),
		],
	],
	[
		'tag'     => 'advercio_featured_album',
		'desc'    => __( 'Large album cover with description and a preview strip.', 'advercio-media-gallery' ),
		'example' => '[advercio_featured_album id="123" preview="6"]',
		'attrs'   => [
			'id'         => __( 'Album ID (default: newest album)', 'advercio-media-gallery' ),
			'categories' => __( 'Pick the newest album from these categories when no ID is given', 'advercio-media-gallery' ),
			'orderby'    => __( 'newest, event_date or views (when no ID is given)', 'advercio-media-gallery' ),
			'preview'    => __( 'Number of preview images (0–12)', 'advercio-media-gallery' ),
		],
	],
	[
		'tag'     => 'advercio_video_gallery',
		'desc'    => __( 'Grid of video cards; plays in a fullscreen player.', 'advercio-media-gallery' ),
		'example' => '[advercio_video_gallery collections="interviews" columns="3"]',
		'attrs'   => [
			'ids'          => __( 'Comma-separated video IDs', 'advercio-media-gallery' ),
			'collections'  => __( 'Video collection slugs or IDs', 'advercio-media-gallery' ),
			'categories'   => __( 'Category slugs or IDs', 'advercio-media-gallery' ),
			'featured'     => __( 'yes — featured videos only', 'advercio-media-gallery' ),
			'orderby'      => __( 'newest, oldest, title, menu_order or views', 'advercio-media-gallery' ),
			'show_excerpt' => __( 'yes / no', 'advercio-media-gallery' ),
		],
	],
	[
		'tag'     => 'advercio_featured_video',
		'desc'    => __( 'One responsive video player with title, duration and description.', 'advercio-media-gallery' ),
		'example' => '[advercio_featured_video id="456"]',
		'attrs'   => [
			'id'               => __( 'Video ID (default: newest featured video)', 'advercio-media-gallery' ),
			'collections'      => __( 'Limit the automatic choice to collections', 'advercio-media-gallery' ),
			'show_title'       => __( 'yes / no', 'advercio-media-gallery' ),
			'show_description' => __( 'yes / no', 'advercio-media-gallery' ),
		],
	],
	[
		'tag'     => 'advercio_media_carousel',
		'desc'    => __( 'Horizontal, swipeable carousel of images, albums or videos.', 'advercio-media-gallery' ),
		'example' => '[advercio_media_carousel source="images" id="123" columns="4"]',
		'attrs'   => [
			'source'      => __( 'images (from one album), albums or videos', 'advercio-media-gallery' ),
			'id'          => __( 'Album ID when source="images"', 'advercio-media-gallery' ),
			'ids'         => __( 'Album or video IDs', 'advercio-media-gallery' ),
			'categories'  => __( 'Category slugs or IDs', 'advercio-media-gallery' ),
			'collections' => __( 'Video collections (videos only)', 'advercio-media-gallery' ),
			'limit'       => __( 'Number of slides (1–50)', 'advercio-media-gallery' ),
			'label'       => __( 'Accessible name for the carousel', 'advercio-media-gallery' ),
		],
	],
	[
		'tag'     => 'advercio_gallery_categories',
		'desc'    => __( 'Category cards with cover images and item counts.', 'advercio-media-gallery' ),
		'example' => '[advercio_gallery_categories link_to="filter" filter_url="/photo-gallery/"]',
		'attrs'   => [
			'ids'        => __( 'Category IDs to show', 'advercio-media-gallery' ),
			'parent'     => __( 'Only children of this category ID', 'advercio-media-gallery' ),
			'hide_empty' => __( 'yes / no', 'advercio-media-gallery' ),
			'show_count' => __( 'yes / no', 'advercio-media-gallery' ),
			'display'    => __( 'cards or list', 'advercio-media-gallery' ),
			'link_to'    => __( 'archive (category page) or filter (an Album Grid page)', 'advercio-media-gallery' ),
			'filter_url' => __( 'URL of a page containing an Album Grid with filters', 'advercio-media-gallery' ),
		],
	],
];

$amg_blocks = [
	__( 'Advercio Photo Gallery', 'advercio-media-gallery' ),
	__( 'Advercio Album Grid', 'advercio-media-gallery' ),
	__( 'Advercio Featured Album', 'advercio-media-gallery' ),
	__( 'Advercio Video Gallery', 'advercio-media-gallery' ),
	__( 'Advercio Featured Video', 'advercio-media-gallery' ),
	__( 'Advercio Media Carousel', 'advercio-media-gallery' ),
	__( 'Advercio Gallery Categories', 'advercio-media-gallery' ),
];
?>
<div class="wrap amg-wrap amg-docs">
	<header class="amg-header">
		<div class="amg-header__brand">
			<span class="amg-logo" aria-hidden="true">A</span>
			<div>
				<h1 class="amg-header__title"><?php esc_html_e( 'Documentation', 'advercio-media-gallery' ); ?></h1>
				<p class="amg-header__subtitle">
					<?php
					/* translators: %s: plugin version. */
					echo esc_html( sprintf( __( 'Advercio Media Gallery %s', 'advercio-media-gallery' ), ADVERCIO_MEDIA_GALLERY_VERSION ) );
					?>
				</p>
			</div>
		</div>
	</header>
	<hr class="wp-header-end" />

	<nav class="amg-docs__toc" aria-label="<?php esc_attr_e( 'Contents', 'advercio-media-gallery' ); ?>">
		<a href="#amg-start"><?php esc_html_e( 'Getting started', 'advercio-media-gallery' ); ?></a>
		<a href="#amg-blocks"><?php esc_html_e( 'Blocks', 'advercio-media-gallery' ); ?></a>
		<a href="#amg-shortcodes"><?php esc_html_e( 'Shortcodes', 'advercio-media-gallery' ); ?></a>
		<a href="#amg-display"><?php esc_html_e( 'Display attributes', 'advercio-media-gallery' ); ?></a>
		<a href="#amg-developers"><?php esc_html_e( 'Developers', 'advercio-media-gallery' ); ?></a>
	</nav>

	<section class="amg-panel" id="amg-start">
		<header class="amg-panel__header"><h2><?php esc_html_e( 'Getting started', 'advercio-media-gallery' ); ?></h2></header>
		<ol class="amg-steps">
			<li><?php esc_html_e( 'Create a photo album under Media Gallery → Add New Album. Add the title, description, event date, location and photographer.', 'advercio-media-gallery' ); ?></li>
			<li><?php esc_html_e( 'Click "Add images" to upload photos or select existing ones from the Media Library (multiple selection supported). Drag to reorder, click the star to choose the cover, and add per-album captions and credits.', 'advercio-media-gallery' ); ?></li>
			<li><?php esc_html_e( 'Assign categories and tags, then publish. The album page shows its gallery automatically.', 'advercio-media-gallery' ); ?></li>
			<li><?php esc_html_e( 'Add videos under Media Gallery → Videos using a YouTube link, a Media Library video or a self-hosted video URL. Group them into Video Collections.', 'advercio-media-gallery' ); ?></li>
			<li><?php esc_html_e( 'Place galleries anywhere with the Advercio blocks (category "Advercio Media") or the shortcodes below.', 'advercio-media-gallery' ); ?></li>
		</ol>
		<p class="amg-muted"><?php esc_html_e( 'Images are never duplicated: albums reference Media Library attachments. Removing an image from an album, or deleting an album, never deletes the file.', 'advercio-media-gallery' ); ?></p>
	</section>

	<section class="amg-panel" id="amg-blocks">
		<header class="amg-panel__header"><h2><?php esc_html_e( 'Gutenberg blocks', 'advercio-media-gallery' ); ?></h2></header>
		<p><?php esc_html_e( 'All blocks are rendered on the server, so they always show current content. Every block has settings for albums or categories, columns for desktop, tablet and mobile, aspect ratio, spacing, captions, credits, pagination or load more, and the lightbox. Leave a setting on "Default" to use the global Settings value.', 'advercio-media-gallery' ); ?></p>
		<ul class="amg-pill-list">
			<?php foreach ( $amg_blocks as $amg_block ) : ?>
				<li><?php echo esc_html( $amg_block ); ?></li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="amg-panel" id="amg-shortcodes">
		<header class="amg-panel__header"><h2><?php esc_html_e( 'Shortcodes', 'advercio-media-gallery' ); ?></h2></header>
		<?php foreach ( $amg_shortcodes as $amg_sc ) : ?>
			<div class="amg-doc-item">
				<h3><code>[<?php echo esc_html( $amg_sc['tag'] ); ?>]</code></h3>
				<p><?php echo esc_html( $amg_sc['desc'] ); ?></p>
				<p><input type="text" class="large-text code amg-copy" readonly value="<?php echo esc_attr( $amg_sc['example'] ); ?>" aria-label="<?php esc_attr_e( 'Example shortcode', 'advercio-media-gallery' ); ?>" /></p>
				<table class="widefat striped amg-attr-table">
					<thead><tr><th scope="col"><?php esc_html_e( 'Attribute', 'advercio-media-gallery' ); ?></th><th scope="col"><?php esc_html_e( 'Description', 'advercio-media-gallery' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $amg_sc['attrs'] as $amg_attr => $amg_desc ) : ?>
							<tr><td><code><?php echo esc_html( $amg_attr ); ?></code></td><td><?php echo esc_html( $amg_desc ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endforeach; ?>
	</section>

	<section class="amg-panel" id="amg-display">
		<header class="amg-panel__header"><h2><?php esc_html_e( 'Display attributes (all shortcodes)', 'advercio-media-gallery' ); ?></h2></header>
		<p><?php esc_html_e( 'Omit an attribute to use the global setting.', 'advercio-media-gallery' ); ?></p>
		<table class="widefat striped amg-attr-table">
			<tbody>
				<?php foreach ( $amg_display_attrs as $amg_attr => $amg_desc ) : ?>
					<tr><td><code><?php echo esc_html( $amg_attr ); ?></code></td><td><?php echo esc_html( $amg_desc ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>

	<section class="amg-panel" id="amg-developers">
		<header class="amg-panel__header"><h2><?php esc_html_e( 'Developers', 'advercio-media-gallery' ); ?></h2></header>
		<ul class="amg-dev-list">
			<li><code>advercio_album</code>, <code>advercio_video</code> — <?php esc_html_e( 'post types (REST: wp/v2/advercio-albums, wp/v2/advercio-videos)', 'advercio-media-gallery' ); ?></li>
			<li><code>advercio_gallery_category</code>, <code>advercio_gallery_tag</code>, <code>advercio_video_collection</code> — <?php esc_html_e( 'taxonomies', 'advercio-media-gallery' ); ?></li>
			<li><code>advercio_media_gallery_album_query_args</code>, <code>advercio_media_gallery_video_query_args</code> — <?php esc_html_e( 'filter query arguments', 'advercio-media-gallery' ); ?></li>
			<li><code>advercio_media_gallery_auto_display</code> — <?php esc_html_e( 'return false to stop automatic gallery output on single pages', 'advercio-media-gallery' ); ?></li>
			<li><code>advercio_media_gallery_default_categories</code> — <?php esc_html_e( 'change the categories created on first activation', 'advercio-media-gallery' ); ?></li>
			<li><code>advercio_media_gallery_update_repository</code> — <?php esc_html_e( 'change or disable (empty string) the GitHub update source', 'advercio-media-gallery' ); ?></li>
			<li><code>ADVERCIO_MEDIA_GALLERY_GITHUB_TOKEN</code> — <?php esc_html_e( 'optional wp-config.php constant for a private update repository', 'advercio-media-gallery' ); ?></li>
		</ul>
	</section>
</div>
