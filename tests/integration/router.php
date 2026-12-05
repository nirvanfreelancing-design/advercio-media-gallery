<?php
$path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if ( $path !== '/' && file_exists( __DIR__ . $path ) && ! is_dir( __DIR__ . $path ) ) { return false; }
if ( is_dir( __DIR__ . $path ) && file_exists( __DIR__ . rtrim( $path, '/' ) . '/index.php' ) ) { $_SERVER['SCRIPT_NAME'] = rtrim( $path, '/' ) . '/index.php'; require __DIR__ . rtrim( $path, '/' ) . '/index.php'; return; }
require __DIR__ . '/index.php';
