<?php
/**
 * Album images meta box.
 *
 * @package Advercio\MediaGallery
 *
 * @var array<int, array{id:int, caption:string, credit:string}> $items
 * @var int $cover_id
 */

use Advercio\MediaGallery\Albums;

defined( 'ABSPATH' ) || exit;

$amg_can_upload = current_user_can( 'upload_files' );
?>
<div class="amg-album-editor" data-amg-album-editor>
	<input type="hidden" name="amg_cover_id" value="<?php echo esc_attr( (string) $cover_id ); ?>" data-amg-cover-input />

	<div class="amg-toolbar">
		<div class="amg-toolbar__group">
			<?php if ( $amg_can_upload ) : ?>
				<button type="button" class="button button-primary" data-amg-add-images>
					<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
					<?php esc_html_e( 'Add images', 'advercio-media-gallery' ); ?>
				</button>
			<?php else : ?>
				<span class="amg-muted"><?php esc_html_e( 'You do not have permission to upload or select media.', 'advercio-media-gallery' ); ?></span>
			<?php endif; ?>
			<span class="amg-count" data-amg-count aria-live="polite"></span>
		</div>
		<div class="amg-toolbar__group">
			<label class="amg-check-all"><input type="checkbox" data-amg-select-all /> <?php esc_html_e( 'Select all', 'advercio-media-gallery' ); ?></label>
			<button type="button" class="button" data-amg-remove-selected disabled><?php esc_html_e( 'Remove selected', 'advercio-media-gallery' ); ?></button>
			<button type="button" class="button" data-amg-toggle-details aria-pressed="false"><?php esc_html_e( 'Show captions & credits', 'advercio-media-gallery' ); ?></button>
		</div>
	</div>

	<p class="description amg-help">
		<?php esc_html_e( 'Drag images to reorder. Click the star to choose the album cover. Removing an image only removes it from this album — the file stays in the Media Library. Empty captions and credits fall back to the Media Library values.', 'advercio-media-gallery' ); ?>
	</p>

	<ul class="amg-tiles" data-amg-tiles aria-label="<?php esc_attr_e( 'Album images', 'advercio-media-gallery' ); ?>">
		<?php
		foreach ( $items as $amg_index => $amg_item ) :
			$amg_id = (int) $amg_item['id'];
			if ( 'attachment' !== get_post_type( $amg_id ) ) {
				continue;
			}
			$amg_thumb = wp_get_attachment_image_url( $amg_id, 'medium' );
			$amg_title = get_the_title( $amg_id );
			?>
			<li class="amg-tile<?php echo $amg_id === $cover_id ? ' is-cover' : ''; ?>" data-amg-tile data-id="<?php echo esc_attr( (string) $amg_id ); ?>">
				<input type="hidden" name="amg_items[<?php echo esc_attr( (string) $amg_index ); ?>][id]" value="<?php echo esc_attr( (string) $amg_id ); ?>" data-amg-field="id" />
				<div class="amg-tile__media">
					<?php if ( $amg_thumb ) : ?>
						<img src="<?php echo esc_url( $amg_thumb ); ?>" alt="" loading="lazy" />
					<?php endif; ?>
					<span class="amg-tile__handle dashicons dashicons-move" aria-hidden="true"></span>
					<label class="amg-tile__select">
						<input type="checkbox" data-amg-tile-check />
						<span class="screen-reader-text">
							<?php
							/* translators: %s: image title. */
							echo esc_html( sprintf( __( 'Select %s', 'advercio-media-gallery' ), $amg_title ) );
							?>
						</span>
					</label>
					<button type="button" class="amg-tile__cover" data-amg-set-cover aria-pressed="<?php echo $amg_id === $cover_id ? 'true' : 'false'; ?>" title="<?php esc_attr_e( 'Set as album cover', 'advercio-media-gallery' ); ?>">
						<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Set as album cover', 'advercio-media-gallery' ); ?></span>
					</button>
					<button type="button" class="amg-tile__remove" data-amg-remove title="<?php esc_attr_e( 'Remove from album', 'advercio-media-gallery' ); ?>">
						<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Remove from album', 'advercio-media-gallery' ); ?></span>
					</button>
					<span class="amg-tile__badge"><?php esc_html_e( 'Cover', 'advercio-media-gallery' ); ?></span>
				</div>
				<div class="amg-tile__details">
					<label>
						<span><?php esc_html_e( 'Caption', 'advercio-media-gallery' ); ?></span>
						<textarea rows="2" name="amg_items[<?php echo esc_attr( (string) $amg_index ); ?>][caption]" data-amg-field="caption" placeholder="<?php echo esc_attr( (string) wp_get_attachment_caption( $amg_id ) ); ?>"><?php echo esc_textarea( $amg_item['caption'] ); ?></textarea>
					</label>
					<label>
						<span><?php esc_html_e( 'Credit', 'advercio-media-gallery' ); ?></span>
						<input type="text" name="amg_items[<?php echo esc_attr( (string) $amg_index ); ?>][credit]" data-amg-field="credit" value="<?php echo esc_attr( $amg_item['credit'] ); ?>" placeholder="<?php echo esc_attr( (string) get_post_meta( $amg_id, Albums::META_CREDIT, true ) ); ?>" />
					</label>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>

	<div class="amg-empty-state" data-amg-empty <?php echo $items ? 'hidden' : ''; ?>>
		<span class="dashicons dashicons-format-gallery" aria-hidden="true"></span>
		<p><strong><?php esc_html_e( 'This album has no images yet.', 'advercio-media-gallery' ); ?></strong></p>
		<p><?php esc_html_e( 'Upload new photos or pick existing ones from the Media Library. You can select many images at once.', 'advercio-media-gallery' ); ?></p>
		<?php if ( $amg_can_upload ) : ?>
			<button type="button" class="button button-primary button-hero" data-amg-add-images><?php esc_html_e( 'Add images', 'advercio-media-gallery' ); ?></button>
		<?php endif; ?>
	</div>

	<template data-amg-tile-template>
		<li class="amg-tile" data-amg-tile data-id="">
			<input type="hidden" value="" data-amg-field="id" />
			<div class="amg-tile__media">
				<img src="" alt="" loading="lazy" />
				<span class="amg-tile__handle dashicons dashicons-move" aria-hidden="true"></span>
				<label class="amg-tile__select"><input type="checkbox" data-amg-tile-check /><span class="screen-reader-text"><?php esc_html_e( 'Select image', 'advercio-media-gallery' ); ?></span></label>
				<button type="button" class="amg-tile__cover" data-amg-set-cover aria-pressed="false" title="<?php esc_attr_e( 'Set as album cover', 'advercio-media-gallery' ); ?>"><span class="dashicons dashicons-star-filled" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Set as album cover', 'advercio-media-gallery' ); ?></span></button>
				<button type="button" class="amg-tile__remove" data-amg-remove title="<?php esc_attr_e( 'Remove from album', 'advercio-media-gallery' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Remove from album', 'advercio-media-gallery' ); ?></span></button>
				<span class="amg-tile__badge"><?php esc_html_e( 'Cover', 'advercio-media-gallery' ); ?></span>
			</div>
			<div class="amg-tile__details">
				<label><span><?php esc_html_e( 'Caption', 'advercio-media-gallery' ); ?></span><textarea rows="2" data-amg-field="caption"></textarea></label>
				<label><span><?php esc_html_e( 'Credit', 'advercio-media-gallery' ); ?></span><input type="text" value="" data-amg-field="credit" /></label>
			</div>
		</li>
	</template>
</div>
