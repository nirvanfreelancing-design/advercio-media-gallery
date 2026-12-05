<?php
/**
 * Video source meta box.
 *
 * @package Advercio\MediaGallery
 *
 * @var array<string, mixed> $video
 */

defined( 'ABSPATH' ) || exit;

$amg_att_url  = $video['attachment_id'] ? (string) wp_get_attachment_url( (int) $video['attachment_id'] ) : '';
$amg_att_name = $video['attachment_id'] ? get_the_title( (int) $video['attachment_id'] ) : '';
?>
<div class="amg-video-editor" data-amg-video-editor>
	<fieldset class="amg-source-choice">
		<legend class="screen-reader-text"><?php esc_html_e( 'Video source', 'advercio-media-gallery' ); ?></legend>
		<label><input type="radio" name="amg_video_source" value="youtube" <?php checked( $video['source'], 'youtube' ); ?> /> <span class="dashicons dashicons-youtube" aria-hidden="true"></span> <?php esc_html_e( 'YouTube', 'advercio-media-gallery' ); ?></label>
		<label><input type="radio" name="amg_video_source" value="attachment" <?php checked( $video['source'], 'attachment' ); ?> /> <span class="dashicons dashicons-admin-media" aria-hidden="true"></span> <?php esc_html_e( 'Media Library', 'advercio-media-gallery' ); ?></label>
		<label><input type="radio" name="amg_video_source" value="url" <?php checked( $video['source'], 'url' ); ?> /> <span class="dashicons dashicons-admin-links" aria-hidden="true"></span> <?php esc_html_e( 'Self-hosted URL', 'advercio-media-gallery' ); ?></label>
	</fieldset>

	<div class="amg-source-panel" data-amg-panel="youtube url">
		<label for="amg-video-url"><strong data-amg-url-label-youtube><?php esc_html_e( 'YouTube URL', 'advercio-media-gallery' ); ?></strong><strong data-amg-url-label-url hidden><?php esc_html_e( 'Video file URL', 'advercio-media-gallery' ); ?></strong></label>
		<input type="url" id="amg-video-url" name="amg_video_url" class="widefat code" value="<?php echo esc_attr( (string) $video['url'] ); ?>" placeholder="https://www.youtube.com/watch?v=…" inputmode="url" />
		<p class="amg-feedback" data-amg-url-feedback aria-live="polite"></p>
		<p class="description" data-amg-help-youtube><?php esc_html_e( 'Supports youtube.com/watch, youtu.be, youtube.com/shorts and embed links. The video is embedded from YouTube — nothing is downloaded or copied.', 'advercio-media-gallery' ); ?></p>
		<p class="description" data-amg-help-url hidden><?php esc_html_e( 'A direct https link to a video file you are allowed to publish (MP4, M4V, WebM, OGV, MOV). External files are not imported.', 'advercio-media-gallery' ); ?></p>
	</div>

	<div class="amg-source-panel" data-amg-panel="attachment">
		<input type="hidden" name="amg_video_attachment_id" value="<?php echo esc_attr( (string) $video['attachment_id'] ); ?>" data-amg-video-id />
		<div class="amg-video-file" data-amg-video-file <?php echo $amg_att_url ? '' : 'hidden'; ?>>
			<span class="dashicons dashicons-media-video" aria-hidden="true"></span>
			<span data-amg-video-name><?php echo esc_html( $amg_att_name ); ?></span>
		</div>
		<?php if ( current_user_can( 'upload_files' ) ) : ?>
			<button type="button" class="button" data-amg-select-video><?php esc_html_e( 'Select or upload video', 'advercio-media-gallery' ); ?></button>
		<?php endif; ?>
		<button type="button" class="button-link amg-link-danger" data-amg-clear-video <?php echo $amg_att_url ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'advercio-media-gallery' ); ?></button>
	</div>

	<div class="amg-preview" data-amg-preview hidden></div>

	<div class="amg-grid-2">
		<p>
			<label for="amg-duration"><strong><?php esc_html_e( 'Duration', 'advercio-media-gallery' ); ?></strong></label><br />
			<input type="text" id="amg-duration" name="amg_duration" value="<?php echo esc_attr( (string) $video['duration'] ); ?>" placeholder="4:35" pattern="^(\d{1,6}(:\d{1,2}){0,2}|PT.*)$" class="regular-text" />
			<span class="description"><?php esc_html_e( 'M:SS or H:MM:SS. Filled automatically for Media Library videos.', 'advercio-media-gallery' ); ?></span>
		</p>
		<p>
			<label><input type="checkbox" name="amg_featured" value="1" <?php checked( (bool) $video['featured'] ); ?> /> <strong><?php esc_html_e( 'Featured video', 'advercio-media-gallery' ); ?></strong></label><br />
			<span class="description"><?php esc_html_e( 'Featured videos are preferred by the Featured Video block.', 'advercio-media-gallery' ); ?></span>
		</p>
	</div>
	<p class="description"><?php esc_html_e( 'Thumbnail: set a "Video thumbnail" in the sidebar. YouTube videos fall back to YouTube\'s own thumbnail. Use the Description editor above for the video description and "Order" (Attributes box) to control manual ordering.', 'advercio-media-gallery' ); ?></p>
</div>
