<?php
// Run with: php uninstall.php <site-dir> <delete-data: 0|1>
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
wp_set_current_user( 1 );
$ids = get_option( 'amg_itest_ids' );
$o = get_option( 'advercio_media_gallery_settings' ); $o['delete_data_on_uninstall'] = (bool) $argv[2];
update_option( 'advercio_media_gallery_settings', $o );
deactivate_plugins( 'advercio-media-gallery/advercio-media-gallery.php' );
uninstall_plugin( 'advercio-media-gallery/advercio-media-gallery.php' ); // Runs uninstall.php, then (real WP behaviour) deletes nothing else.
wp_cache_flush();
$fail = 0;
$check = function ( $l, $ok ) use ( &$fail ) { echo ( $ok ? '  ok   ' : '  FAIL ' ) . $l . "\n"; $fail += $ok ? 0 : 1; };
$album = get_post( $ids['album'] ); $trashed = get_post( $ids['trashed'] );
if ( $argv[2] ) {
	$check( 'published album deleted', null === $album );
	$check( 'trashed album deleted', null === $trashed );
	$check( 'video deleted', null === get_post( $ids['video'] ) );
	$check( 'settings option deleted', false === get_option( 'advercio_media_gallery_settings' ) );
	$check( 'version option deleted', false === get_option( 'advercio_media_gallery_version' ) );
	global $wpdb;
	$check( 'category terms deleted', 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy LIKE 'advercio_%'" ) );
	$check( 'reverse-index meta deleted', 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_amg_in_album'" ) );
	$check( 'attachments kept', null !== get_post( $ids['image'] ) && file_exists( get_attached_file( $ids['image'] ) ) );
} else {
	$check( 'album kept', null !== $album );
	$check( 'trashed album kept', null !== $trashed );
	$check( 'settings kept', false !== get_option( 'advercio_media_gallery_settings' ) );
}
exit( $fail ? 1 : 0 );
