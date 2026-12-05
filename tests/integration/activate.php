<?php
// Run with: php activate.php <site-dir>
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
wp_set_current_user( 1 );
$r = activate_plugin( 'advercio-media-gallery/advercio-media-gallery.php', '', false, false );
echo is_wp_error( $r ) ? 'ACTIVATION FAILED: ' . $r->get_error_message() . "\n" : "activated\n";
