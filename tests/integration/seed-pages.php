<?php
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
wp_set_current_user( 1 );
$ids = get_option( 'amg_itest_ids' );
$a = $ids['album'];
// A bigger album so load-more pagination is exercised (per_page 4 -> several pages).
require_once ABSPATH . 'wp-admin/includes/image.php';
$items = [];
for ( $n = 1; $n <= 10; $n++ ) {
	$im = imagecreatetruecolor( 1200, 800 ); imagefill( $im, 0, 0, imagecolorallocate( $im, 20 * $n, 90, 160 ) );
	ob_start(); imagejpeg( $im ); $up = wp_upload_bits( "big-$n.jpg", null, ob_get_clean() );
	$id = wp_insert_attachment( [ 'post_mime_type' => 'image/jpeg', 'post_title' => "Big $n", 'post_status' => 'inherit', 'post_excerpt' => "Caption $n" ], $up['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	$items[] = [ 'id' => $id, 'caption' => "Caption $n", 'credit' => "Credit $n" ];
}
$big = wp_insert_post( [ 'post_type' => 'advercio_album', 'post_status' => 'publish', 'post_title' => 'Big album' ] );
Advercio\MediaGallery\Albums::update_items( $big, $items );
set_post_thumbnail( $big, $items[0]['id'] );
$sc = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Shortcodes', 'post_content' =>
	"[advercio_photo_gallery id=\"$big\" per_page=\"4\" pagination=\"load_more\"]\n\n[advercio_album_grid show_filters=\"yes\"]\n\n[advercio_featured_video]\n\n[advercio_video_gallery]\n\n[advercio_media_carousel source=\"albums\"]\n\n[advercio_gallery_categories show_count=\"yes\"]\n\n[advercio_featured_album id=\"$big\"]" ] );
$plain = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Plain page', 'post_content' => 'Nothing here.' ] );
update_option( 'amg_browser_ids', [ 'big' => $big, 'shortcodes' => $sc, 'plain' => $plain, 'album' => $a, 'video' => $ids['video'] ] );
echo wp_json_encode( get_option( 'amg_browser_ids' ) ), "\n";
