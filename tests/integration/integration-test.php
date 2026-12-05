<?php
/**
 * Integration tests that run inside a real WordPress install.
 * Run with: php itest.php <site-dir>
 */
use Advercio\MediaGallery\{Albums, Videos, Categories, Settings, Installer, Dashboard, Plugin, Utils};

$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/'; $_SERVER['REMOTE_ADDR'] = '203.0.113.7'; $_SERVER['HTTP_USER_AGENT'] = 'itest';
require $argv[1] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$pass = 0; $fail = 0;
function check( string $label, bool $ok, string $detail = '' ): void {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? '  ok   ' : '  FAIL ' ) . $label . ( $ok || '' === $detail ? '' : " -- $detail" ) . "\n";
}
function section( string $s ): void { echo "\n# $s\n"; }

function make_image( string $name, int $w, int $h ): int {
	$im = imagecreatetruecolor( $w, $h );
	imagefill( $im, 0, 0, imagecolorallocate( $im, wp_rand( 0, 255 ), 120, 80 ) );
	ob_start(); imagejpeg( $im ); $data = ob_get_clean();
	$up = wp_upload_bits( $name . '.jpg', null, $data );
	$id = wp_insert_attachment( [ 'post_mime_type' => 'image/jpeg', 'post_title' => $name, 'post_status' => 'inherit', 'post_excerpt' => "Library caption $name" ], $up['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	return $id;
}

/** Saves an album exactly as the classic editor form does (nonce + $_POST + wp_insert/update_post). */
function save_album( array $post, array $form ): int {
	$_POST = $form + [ 'amg_album_nonce' => wp_create_nonce( 'amg_save_album' ) ];
	$id = isset( $post['ID'] ) ? wp_update_post( $post ) : wp_insert_post( $post + [ 'post_type' => Albums::POST_TYPE ] );
	$_POST = [];
	return (int) $id;
}
function save_video( array $post, array $form ): int {
	$_POST = $form + [ 'amg_video_nonce' => wp_create_nonce( 'amg_save_video' ) ];
	$id = isset( $post['ID'] ) ? wp_update_post( $post ) : wp_insert_post( $post + [ 'post_type' => Videos::POST_TYPE ] );
	$_POST = [];
	return (int) $id;
}
function rest( string $method, string $route, array $params = [] ): WP_REST_Response {
	$req = new WP_REST_Request( $method, '/advercio-media-gallery/v1' . $route );
	foreach ( $params as $k => $v ) { $req->set_param( $k, $v ); }
	return rest_ensure_response( rest_do_request( $req ) );
}

echo 'WordPress ' . get_bloginfo( 'version' ) . ' / PHP ' . PHP_VERSION . ' / DB ' . ( defined( 'DB_ENGINE' ) ? DB_ENGINE : 'mysql' ) . "\n";

section( 'Activation and registration' );
check( 'plugin is active', is_plugin_active( 'advercio-media-gallery/advercio-media-gallery.php' ) );
check( 'version option stored', ADVERCIO_MEDIA_GALLERY_VERSION === get_option( Installer::VERSION_OPTION ) );
check( 'default settings stored', is_array( get_option( Settings::OPTION ) ) && 'grid' === get_option( Settings::OPTION )['layout'] );
foreach ( [ Albums::POST_TYPE, Videos::POST_TYPE ] as $pt ) { check( "post type $pt registered", post_type_exists( $pt ) ); }
foreach ( [ Categories::TAXONOMY, Albums::TAG_TAXONOMY, Videos::COLLECTION_TAXONOMY ] as $tx ) { check( "taxonomy $tx registered", taxonomy_exists( $tx ) ); }
$terms = get_terms( [ 'taxonomy' => Categories::TAXONOMY, 'hide_empty' => false ] );
check( '7 default Hindi categories seeded', 7 === count( $terms ), count( $terms ) . ' terms' );
$karyakram = get_term_by( 'slug', 'karyakram', Categories::TAXONOMY );
check( 'karyakram term has Hindi name', $karyakram && 'कार्यक्रम' === $karyakram->name );
check( 'classic editor used for albums', ! use_block_editor_for_post_type( Albums::POST_TYPE ) );
check( 'PUC update checker loaded', class_exists( 'YahnisElsts\PluginUpdateChecker\v5\PucFactory' ) );

section( 'Album save (classic editor form path)' );
wp_set_current_user( 1 );
$img = [];
foreach ( range( 1, 6 ) as $n ) { $img[ $n ] = make_image( "photo-$n", 1200 + $n * 10, 800 ); }
check( '6 test images uploaded with generated sizes', ! empty( wp_get_attachment_metadata( $img[1] )['sizes'] ) );

$album = save_album(
	[ 'post_title' => 'वार्षिक समारोह 2026', 'post_status' => 'publish', 'post_content' => 'Album intro text.' ],
	[
		'amg_items' => [
			[ 'id' => $img[3], 'caption' => 'Third first', 'credit' => 'Ravi' ],
			[ 'id' => $img[1], 'caption' => '<script>alert(1)</script>Stage', 'credit' => '' ],
			[ 'id' => $img[2], 'caption' => '', 'credit' => '' ],
			[ 'id' => $img[1], 'caption' => 'duplicate', 'credit' => '' ],
			[ 'id' => 999999, 'caption' => 'missing', 'credit' => '' ],
			[ 'id' => $img[4], 'caption' => '', 'credit' => '' ],
			[ 'id' => $img[5], 'caption' => '', 'credit' => '' ],
		],
		'amg_cover_id'       => $img[2],
		'amg_event_date'     => '2026-11-14',
		'amg_event_location' => 'Jaipur',
		'amg_photographer'   => 'Ravi Kumar',
	]
);
wp_set_object_terms( $album, [ 'karyakram' ], Categories::TAXONOMY );
$items = Albums::get_items( $album );
check( 'items saved in submitted order', [ $img[3], $img[1], $img[2], $img[4], $img[5] ] === array_map( 'intval', array_column( $items, 'id' ) ), wp_json_encode( array_column( $items, 'id' ) ) );
check( 'duplicate and non-existent attachments dropped', 5 === count( $items ) );
check( 'caption HTML stripped', ! str_contains( $items[1]['caption'], '<script' ), $items[1]['caption'] );
check( 'credit saved', 'Ravi' === $items[0]['credit'] );
check( 'cover becomes featured image', $img[2] === (int) get_post_thumbnail_id( $album ) );
check( 'image count meta = 5', 5 === (int) get_post_meta( $album, Albums::META_COUNT, true ) );
check( 'event date / location / photographer', '2026-11-14' === get_post_meta( $album, Albums::META_EVENT_DATE, true ) && 'Jaipur' === get_post_meta( $album, Albums::META_LOCATION, true ) && 'Ravi Kumar' === get_post_meta( $album, Albums::META_PHOTOGRAPHER, true ) );
check( 'reverse index set on attachment', in_array( (string) $album, get_post_meta( $img[3], Albums::META_IN_ALBUM, false ), true ) );
check( 'image 6 not in reverse index', ! get_post_meta( $img[6], Albums::META_IN_ALBUM, false ) );

// Re-save removing image 5: reverse index must follow.
save_album( [ 'ID' => $album, 'post_title' => 'वार्षिक समारोह 2026' ], [ 'amg_items' => array_map( fn( $i ) => [ 'id' => $i['id'], 'caption' => $i['caption'], 'credit' => $i['credit'] ], array_slice( $items, 0, 4 ) ), 'amg_cover_id' => $img[2], 'amg_event_date' => '2026-11-14', 'amg_event_location' => 'Jaipur', 'amg_photographer' => 'Ravi Kumar' ] );
check( 're-save: count updated to 4', 4 === (int) get_post_meta( $album, Albums::META_COUNT, true ) );
check( 're-save: removed image dropped from reverse index', ! get_post_meta( $img[5], Albums::META_IN_ALBUM, false ) );

// Bad nonce must not change anything.
$_POST = [ 'amg_album_nonce' => 'bad', 'amg_items' => [ [ 'id' => $img[6] ] ] ];
wp_update_post( [ 'ID' => $album, 'post_title' => 'वार्षिक समारोह 2026' ] );
$_POST = [];
check( 'invalid nonce: items unchanged', 4 === count( Albums::get_items( $album ) ) );

// A subscriber cannot write album data even with a valid nonce of their own.
$sub = wp_insert_user( [ 'user_login' => 'sub', 'user_pass' => 'x-test-pass', 'role' => 'subscriber', 'user_email' => 'sub@example.test' ] );
wp_set_current_user( $sub );
$_POST = [ 'amg_album_nonce' => wp_create_nonce( 'amg_save_album' ), 'amg_items' => [ [ 'id' => $img[6] ] ] ];
do_action( 'save_post_' . Albums::POST_TYPE, $album, get_post( $album ), true );
$_POST = [];
check( 'subscriber cannot change album items', 4 === count( Albums::get_items( $album ) ) );
wp_set_current_user( 1 );

$draft = save_album( [ 'post_title' => 'Draft album', 'post_status' => 'draft' ], [ 'amg_items' => [ [ 'id' => $img[6] ] ] ] );
$album2 = save_album( [ 'post_title' => 'Second album', 'post_status' => 'publish' ], [ 'amg_items' => [ [ 'id' => $img[6] ], [ 'id' => $img[1] ] ], 'amg_photographer' => 'Sita' ] );
check( 'photographers list collects names', [ 'Ravi Kumar', 'Sita' ] === array_values( array_intersect( [ 'Ravi Kumar', 'Sita' ], Albums::get_photographers() ) ) );

section( 'Videos' );
$v_yt = save_video( [ 'post_title' => 'Interview', 'post_status' => 'publish' ], [ 'amg_video_source' => 'youtube', 'amg_video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'amg_duration' => '4:05', 'amg_featured' => '1' ] );
check( 'YouTube watch URL -> ID', 'dQw4w9WgXcQ' === get_post_meta( $v_yt, Videos::META_YOUTUBE_ID, true ) );
check( 'duration and featured saved', '4:05' === get_post_meta( $v_yt, Videos::META_DURATION, true ) && '1' === (string) get_post_meta( $v_yt, Videos::META_FEATURED, true ) );
$v_short = save_video( [ 'post_title' => 'Short', 'post_status' => 'publish' ], [ 'amg_video_source' => 'youtube', 'amg_video_url' => 'https://youtube.com/shorts/aBcDeFgHiJk' ] );
check( 'Shorts URL -> ID', 'aBcDeFgHiJk' === get_post_meta( $v_short, Videos::META_YOUTUBE_ID, true ) );
$v_bad = save_video( [ 'post_title' => 'Bad', 'post_status' => 'draft' ], [ 'amg_video_source' => 'youtube', 'amg_video_url' => 'https://vimeo.com/123' ] );
check( 'invalid YouTube URL rejected with error', '' === get_post_meta( $v_bad, Videos::META_YOUTUBE_ID, true ) && false !== get_transient( 'amg_video_error_1' ) );
$v_js = save_video( [ 'post_title' => 'JS', 'post_status' => 'draft' ], [ 'amg_video_source' => 'url', 'amg_video_url' => 'javascript:alert(1)//x.mp4' ] );
check( 'javascript: URL not stored', '' === get_post_meta( $v_js, Videos::META_URL, true ) );
$v_mp4 = save_video( [ 'post_title' => 'Self hosted', 'post_status' => 'publish' ], [ 'amg_video_source' => 'url', 'amg_video_url' => 'https://cdn.example.test/clip.mp4' ] );
check( 'mp4 URL stored', 'https://cdn.example.test/clip.mp4' === get_post_meta( $v_mp4, Videos::META_URL, true ) );
$v_att = save_video( [ 'post_title' => 'Not a video', 'post_status' => 'draft' ], [ 'amg_video_source' => 'attachment', 'amg_video_attachment_id' => $img[1] ] );
check( 'image attachment rejected as video source', '' === get_post_meta( $v_att, Videos::META_ATTACHMENT, true ) );
$embed = Videos::embed_url( Videos::get_video( $v_yt ), true );
check( 'privacy embed uses youtube-nocookie.com', str_contains( $embed, 'youtube-nocookie.com/embed/dQw4w9WgXcQ' ), $embed );
wp_set_object_terms( $v_yt, [ 'interviews' ], Videos::COLLECTION_TAXONOMY );

section( 'Shortcodes (as a logged-out visitor)' );
wp_set_current_user( 0 );
$sc = [
	'advercio_photo_gallery'      => "[advercio_photo_gallery id=\"$album\" layout=\"masonry\"]",
	'advercio_album_grid'         => '[advercio_album_grid show_filters="yes"]',
	'advercio_featured_album'     => "[advercio_featured_album id=\"$album\"]",
	'advercio_video_gallery'      => '[advercio_video_gallery]',
	'advercio_featured_video'     => '[advercio_featured_video]',
	'advercio_media_carousel'     => "[advercio_media_carousel source=\"images\" id=\"$album\"]",
	'advercio_gallery_categories' => '[advercio_gallery_categories show_count="yes"]',
];
$out = [];
foreach ( $sc as $tag => $code ) {
	$out[ $tag ] = do_shortcode( $code );
	check( "$tag renders output", strlen( trim( wp_strip_all_tags( $out[ $tag ], false ) ) ) > 0 || str_contains( $out[ $tag ], '<img' ), substr( $out[ $tag ], 0, 120 ) );
}
check( 'photo gallery has 4 images', 4 === substr_count( $out['advercio_photo_gallery'], '<img' ), (string) substr_count( $out['advercio_photo_gallery'], '<img' ) );
check( 'photo gallery uses masonry layout', str_contains( $out['advercio_photo_gallery'], 'masonry' ) );
check( 'photo gallery has srcset + lazy loading', str_contains( $out['advercio_photo_gallery'], 'srcset=' ) && str_contains( $out['advercio_photo_gallery'], 'loading="lazy"' ) );
check( 'caption script tag not output', ! str_contains( $out['advercio_photo_gallery'], '<script>alert' ) );
check( 'credit shown', str_contains( $out['advercio_photo_gallery'], 'Ravi' ) );
check( 'album grid hides draft album', ! str_contains( $out['advercio_album_grid'], 'Draft album' ) );
check( 'album grid shows both published albums', str_contains( $out['advercio_album_grid'], 'Second album' ) && str_contains( $out['advercio_album_grid'], 'वार्षिक' ) );
check( 'album grid has filter form', str_contains( $out['advercio_album_grid'], 'amg_s' ) );
check( 'featured video uses facade (no iframe before click)', ! str_contains( $out['advercio_featured_video'], '<iframe' ) && str_contains( $out['advercio_featured_video'], 'dQw4w9WgXcQ' ) );
check( 'video gallery hides drafts', ! str_contains( $out['advercio_video_gallery'], '>Bad<' ) );
check( 'draft album renders nothing for visitors', '' === trim( do_shortcode( "[advercio_photo_gallery id=\"$draft\"]" ) ) );
check( 'invalid id renders nothing', '' === trim( do_shortcode( '[advercio_photo_gallery id="987654"]' ) ) );
$_GET = [ 'amg_ph' => 'Sita' ];
$filtered = do_shortcode( '[advercio_album_grid show_filters="yes"]' );
$plain    = do_shortcode( '[advercio_album_grid]' );
$_GET = [ 'amg_ph' => 'Nobody' ];
$none = do_shortcode( '[advercio_album_grid show_filters="yes"]' );
$_GET = [ 'amg_cat' => 'karyakram' ];
$bycat = do_shortcode( '[advercio_album_grid show_filters="yes"]' );
$_GET = [ 'amg_s' => 'Second' ];
$bysearch = do_shortcode( '[advercio_album_grid show_filters="yes"]' );
$_GET = [ 'amg_year' => '2026' ];
$byyear = do_shortcode( '[advercio_album_grid show_filters="yes"]' );
$_GET = [];
check( 'photographer filter narrows results', str_contains( $filtered, 'Second album' ) && ! str_contains( $filtered, 'वार्षिक' ) );
check( 'grid without filter form ignores URL filters', str_contains( $plain, 'Second album' ) && str_contains( $plain, 'वार्षिक' ) );
check( 'no match shows "No albums found."', str_contains( $none, 'No albums found.' ) );
check( 'category filter', str_contains( $bycat, 'वार्षिक' ) && ! str_contains( $bycat, 'Second album' ) );
check( 'keyword filter', str_contains( $bysearch, 'Second album' ) && ! str_contains( $bysearch, 'वार्षिक' ) );
check( 'event year filter', str_contains( $byyear, 'वार्षिक' ) && ! str_contains( $byyear, 'Second album' ) );
check( 'frontend assets enqueued after render', wp_style_is( 'advercio-media-gallery-frontend', 'enqueued' ) && wp_script_is( 'advercio-media-gallery-frontend', 'enqueued' ) );

section( 'Blocks' );
$registry = WP_Block_Type_Registry::get_instance();
$blocks = [ 'photo-gallery' => [ 'albumId' => $album ], 'album-grid' => [], 'featured-album' => [ 'albumId' => $album ], 'video-gallery' => [], 'featured-video' => [ 'videoId' => $v_yt ], 'media-carousel' => [ 'source' => 'albums' ], 'gallery-categories' => [] ];
foreach ( $blocks as $slug => $attrs ) {
	$type = $registry->get_registered( "advercio/$slug" );
	check( "block advercio/$slug registered", null !== $type );
	if ( $type ) {
		$html = render_block( [ 'blockName' => "advercio/$slug", 'attrs' => $attrs, 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => [] ] );
		check( "block advercio/$slug renders", '' !== trim( $html ), substr( $html, 0, 100 ) );
	}
}
$pg = render_block( [ 'blockName' => 'advercio/photo-gallery', 'attrs' => [ 'albumId' => $album, 'layout' => 'justified', 'showCaptions' => 'hide' ], 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => [] ] );
check( 'block attributes mapped (justified layout)', str_contains( $pg, 'justified' ) );
check( 'block showCaptions=hide hides captions', ! str_contains( $pg, 'caption-text' ) );

section( 'REST API' );
$r = rest( 'GET', "/gallery/$album/items", [ 'page' => 2, 'params' => wp_json_encode( [ 'per_page' => 2 ] ) ] );
$d = $r->get_data();
check( 'gallery items page 2 of 2', 200 === $r->get_status() && 2 === (int) ( $d['page'] ?? 0 ) && 2 === (int) ( $d['pages'] ?? 0 ) && false === ( $d['has_more'] ?? null ), wp_json_encode( array_diff_key( (array) $d, [ 'html' => 1 ] ) ) );
check( 'page 2 html has 2 images', 2 === substr_count( $d['html'] ?? '', '<img' ) );
$r = rest( 'GET', "/gallery/$draft/items" );
check( 'draft album items not exposed', 200 !== $r->get_status() || '' === trim( $r->get_data()['html'] ?? '' ), (string) $r->get_status() );
$r = rest( 'GET', '/albums', [ 'page' => 1 ] );
check( 'albums endpoint returns html', 200 === $r->get_status() && str_contains( $r->get_data()['html'] ?? '', 'Second album' ) );
$r = rest( 'GET', '/videos', [ 'page' => 1 ] );
check( 'videos endpoint returns html', 200 === $r->get_status() && str_contains( $r->get_data()['html'] ?? '', 'Interview' ) );
$r = rest( 'GET', '/albums', [ 'params' => str_repeat( 'x', 5000 ) ] );
check( 'oversized params rejected', 400 === $r->get_status(), (string) $r->get_status() );
$r = rest( 'POST', "/albums/$album/view" );
check( 'view tracking off by default -> 403', 403 === $r->get_status(), (string) $r->get_status() );
update_option( Settings::OPTION, array_merge( get_option( Settings::OPTION ), [ 'view_tracking' => true ] ) );
Plugin::instance()->settings->flush();
$r1 = rest( 'POST', "/albums/$album/view" ); $r2 = rest( 'POST', "/albums/$album/view" );
check( 'tracking on: first view counted', true === ( $r1->get_data()['counted'] ?? null ), wp_json_encode( $r1->get_data() ) );
check( 'tracking on: repeat view throttled', false === ( $r2->get_data()['counted'] ?? null ) && 1 === (int) get_post_meta( $album, Albums::META_VIEWS, true ) );
$r = rest( 'POST', "/albums/$draft/view" );
check( 'draft album view -> 404', 404 === $r->get_status() );
$r = rest( 'POST', "/videos/$album/view" );
check( 'type mismatch -> 404', 404 === $r->get_status() );

section( 'Dashboard statistics' );
Dashboard::flush_cache();
$s = Dashboard::stats();
check( 'albums = 3 (2 published + 1 draft)', 3 === $s['albums'] && 2 === $s['albums_published'], wp_json_encode( $s ) );
check( 'distinct images in albums = 5', 5 === $s['images'], (string) $s['images'] );
check( 'videos counted', 6 === $s['videos'] && 3 === $s['videos_published'], wp_json_encode( $s ) );
check( 'categories = 7, collections = 1', 7 === $s['categories'] && 1 === $s['collections'] );

section( 'Deletion integrity' );
wp_set_current_user( 1 );
wp_delete_attachment( $img[3], true );
$items = Albums::get_items( $album, false );
check( 'deleted attachment removed from album', ! in_array( $img[3], array_map( 'intval', array_column( $items, 'id' ) ), true ) && 3 === (int) get_post_meta( $album, Albums::META_COUNT, true ) );
wp_delete_post( $album2, true );
check( 'deleted album removed from reverse index', ! in_array( (string) $album2, get_post_meta( $img[6], Albums::META_IN_ALBUM, false ), true ) );
check( 'deleting album keeps attachments', null !== get_post( $img[6] ) );
wp_trash_post( $draft );
update_option( 'amg_itest_ids', [ 'album' => $album, 'trashed' => $draft, 'image' => $img[1], 'video' => $v_yt ] );

section( 'Front-end content filter' );
$GLOBALS['post'] = get_post( $album ); setup_postdata( $GLOBALS['post'] );
$GLOBALS['wp_query']->is_singular = true; $GLOBALS['wp_query']->is_single = true; $GLOBALS['wp_query']->queried_object = $GLOBALS['post']; $GLOBALS['wp_query']->queried_object_id = $album;
$GLOBALS['wp_query']->in_the_loop = true;
$content = apply_filters( 'the_content', get_post( $album )->post_content );
check( 'single album auto-displays gallery after content', str_contains( $content, 'Album intro text.' ) && substr_count( $content, '<img' ) >= 3, substr( wp_strip_all_tags( $content ), 0, 80 ) );

check( 'event years dropdown data', in_array( 2026, Advercio\MediaGallery\Query::event_years(), true ), wp_json_encode( Advercio\MediaGallery\Query::event_years() ) );
printf( "\n%d passed, %d failed\n", $pass, $fail );
exit( $fail ? 1 : 0 );
