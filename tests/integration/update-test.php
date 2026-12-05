<?php
/**
 * End-to-end update test: GitHub Releases -> Plugin Update Checker -> WordPress Plugin_Upgrader.
 *
 * GitHub is simulated with the pre_http_request filter (no network): the "latest release" API answers
 * with a v1.0.1 release whose advercio-media-gallery.zip asset is built from the real production ZIP
 * with the version bumped. Everything else (PUC parsing, the update_plugins transient, the download,
 * unpacking and replacing the plugin) is real WordPress and PUC code.
 *
 * Run with: php update-test.php <site-dir> <production-zip> <scenario>
 * Scenarios: draft, no-asset, none (must not be offered), published (must be offered and installed).
 * Each scenario runs in its own process: PUC remembers its last check time in memory.
 *
 * @package Advercio\MediaGallery\Tests
 */

define( 'FS_METHOD', 'direct' );
$_SERVER['HTTP_HOST']   = '127.0.0.1';
$_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/misc.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

const AMG_PLUGIN = 'advercio-media-gallery/advercio-media-gallery.php';
const AMG_ASSET  = 'https://github.com/nirvanfreelancing-design/advercio-media-gallery/releases/download/v1.0.1/advercio-media-gallery.zip';

$fail  = 0;
$check = function ( string $label, bool $ok, string $detail = '' ) use ( &$fail ) {
	echo ( $ok ? '  ok   ' : '  FAIL ' ) . $label . ( $ok || '' === $detail ? '' : " -- $detail" ) . "\n";
	$fail += $ok ? 0 : 1;
};

wp_set_current_user( 1 );
$scenario = $argv[3] ?? 'published';

// --- Build v1.0.1 from the production ZIP ---------------------------------------------------------
$new_zip = sys_get_temp_dir() . '/amg-update-' . getmypid() . '.zip';
copy( $argv[2], $new_zip );
$zip = new ZipArchive();
$zip->open( $new_zip );
$main = $zip->getFromName( 'advercio-media-gallery/advercio-media-gallery.php' );
$main = preg_replace( '/^ \* Version:(\s+)1\.0\.0$/m', ' * Version:${1}1.0.1', $main );
$main = str_replace( "'ADVERCIO_MEDIA_GALLERY_VERSION', '1.0.0'", "'ADVERCIO_MEDIA_GALLERY_VERSION', '1.0.1'", $main );
$zip->addFromString( 'advercio-media-gallery/advercio-media-gallery.php', $main );
$zip->addFromString( 'advercio-media-gallery/readme.txt', str_replace( 'Stable tag: 1.0.0', 'Stable tag: 1.0.1', $zip->getFromName( 'advercio-media-gallery/readme.txt' ) ) );
$zip->addFromString( 'advercio-media-gallery/amg-update-marker.txt', 'installed from v1.0.1 release asset' );
$zip->close();
$check( "[$scenario] test release ZIP built with version 1.0.1", str_contains( $main, "'ADVERCIO_MEDIA_GALLERY_VERSION', '1.0.1'" ) && str_contains( $main, 'Version:           1.0.1' ) );

// --- Simulated GitHub ------------------------------------------------------------------------------
$requests = [];
add_filter(
	'pre_http_request',
	function ( $pre, $args, $url ) use ( &$scenario, &$requests, $new_zip, $main ) {
		$requests[] = $url;
		$json       = static fn( $body, $code = 200 ) => [
			'headers'  => [ 'content-type' => 'application/json' ],
			'body'     => wp_json_encode( $body ),
			'response' => [ 'code' => $code, 'message' => 200 === $code ? 'OK' : 'Not Found' ],
			'cookies'  => [],
			'filename' => null,
		];

		if ( str_contains( $url, 'api.github.com/repos/nirvanfreelancing-design/advercio-media-gallery/releases/latest' ) ) {
			if ( 'none' === $scenario ) {
				return $json( [ 'message' => 'Not Found' ], 404 );
			}
			$assets = 'no-asset' === $scenario ? [] : [
				[
					'name'                 => 'advercio-media-gallery.zip',
					'url'                  => 'https://api.github.com/repos/nirvanfreelancing-design/advercio-media-gallery/releases/assets/1',
					'browser_download_url' => AMG_ASSET,
					'download_count'       => 0,
				],
			];
			return $json(
				[
					'tag_name'    => 'v1.0.1',
					'draft'       => 'draft' === $scenario,
					'prerelease'  => false,
					'created_at'  => '2026-12-05T10:00:00Z',
					'zipball_url' => 'https://api.github.com/repos/nirvanfreelancing-design/advercio-media-gallery/zipball/v1.0.1',
					'body'        => "### Fixed\n- Example fix.",
					'assets'      => $assets,
				]
			);
		}
		if ( str_contains( $url, 'api.github.com/repos/nirvanfreelancing-design/advercio-media-gallery/contents/' ) ) {
			$file = str_contains( $url, 'readme.txt' ) ? "=== Advercio Media Gallery ===\nRequires at least: 6.6\nTested up to: 7.1\nRequires PHP: 8.2\nStable tag: 1.0.1\n" : $main;
			return $json( [ 'content' => base64_encode( $file ), 'encoding' => 'base64' ] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- GitHub API format.
		}
		if ( str_contains( $url, 'api.github.com/' ) ) {
			return $json( [] );
		}
		if ( AMG_ASSET === $url ) {
			if ( ! empty( $args['filename'] ) ) {
				copy( $new_zip, $args['filename'] );
			}
			return [
				'headers'  => [ 'content-type' => 'application/zip' ],
				'body'     => '',
				'response' => [ 'code' => 200, 'message' => 'OK' ],
				'cookies'  => [],
				'filename' => $args['filename'] ?? null,
			];
		}
		return $pre;
	},
	10,
	3
);

$run_check = function () {
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'external_updates-advercio-media-gallery%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	wp_cache_flush();
	delete_site_transient( 'update_plugins' );
	do_action( 'puc_cron_check_updates-advercio-media-gallery' );
	$transient = get_site_transient( 'update_plugins' );
	return is_object( $transient ) && isset( $transient->response[ AMG_PLUGIN ] ) ? $transient->response[ AMG_PLUGIN ] : null;
};

$offer = $run_check();
$check( "[$scenario] the simulated GitHub releases API was queried", [] !== array_filter( $requests, static fn( $u ) => str_contains( $u, '/releases/latest' ) ), implode( ', ', $requests ) );
$check( "[$scenario] only github.com URLs were contacted", [] === array_filter( $requests, static fn( $u ) => ! str_contains( $u, 'github.com' ) ), implode( ', ', $requests ) );

if ( 'published' !== $scenario ) {
	$check( "[$scenario] no update is offered", null === $offer, $offer ? (string) $offer->new_version : '' );
	@unlink( $new_zip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	exit( $fail ? 1 : 0 );
}

// --- Published release ---------------------------------------------------------------------------
$check( 'published release is offered as an update', null !== $offer, implode( ', ', $requests ) );
$check( 'offered version is 1.0.1', $offer && '1.0.1' === $offer->new_version, $offer ? (string) $offer->new_version : '' );
$check( 'package is the release asset (not the source zipball)', $offer && AMG_ASSET === $offer->package, $offer ? (string) $offer->package : '' );

$album_count = (int) wp_count_posts( 'advercio_album' )->publish;
$settings    = get_option( 'advercio_media_gallery_settings' );

$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
// bulk_upgrade() is what the Plugins screen's "Update now" (AJAX) and background auto-updates use.
$results  = $upgrader->bulk_upgrade( [ AMG_PLUGIN ] );
$result   = $results[ AMG_PLUGIN ] ?? null;
$messages = implode( ' | ', array_map( 'wp_strip_all_tags', (array) $upgrader->skin->get_upgrade_messages() ) );
$check( 'Plugin_Upgrader installs the update', is_array( $result ) && ! is_wp_error( $result ), ( is_wp_error( $result ) ? $result->get_error_message() : var_export( $result, true ) ) . ' :: ' . $messages );

$dir = WP_PLUGIN_DIR . '/advercio-media-gallery';
$check( 'installed into the same folder', is_file( "$dir/advercio-media-gallery.php" ) && ! is_dir( WP_PLUGIN_DIR . '/advercio-media-gallery-1.0.1' ) );
$check( 'files on disk are version 1.0.1', '1.0.1' === get_file_data( "$dir/advercio-media-gallery.php", [ 'v' => 'Version' ] )['v'] && is_file( "$dir/amg-update-marker.txt" ) );
$check( 'bundled vendor and built blocks present after update', is_file( "$dir/vendor/autoload.php" ) && is_file( "$dir/build/blocks/photo-gallery/block.json" ) );
$check( 'plugin is still active', is_plugin_active( AMG_PLUGIN ) );
$check( 'albums and settings kept', (int) wp_count_posts( 'advercio_album' )->publish === $album_count && get_option( 'advercio_media_gallery_settings' ) === $settings );

@unlink( $new_zip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
exit( $fail ? 1 : 0 );
