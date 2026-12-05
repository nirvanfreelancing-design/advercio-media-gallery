<?php
/**
 * Plugin Name:       Advercio Media Gallery
 * Plugin URI:        https://github.com/nirvanfreelancing-design/advercio-media-gallery
 * Description:       Professional photo album, event gallery and video collection management for news portals, publishers and media websites.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      8.2
 * Author:            Advercio
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       advercio-media-gallery
 * Domain Path:       /languages
 *
 * @package Advercio\MediaGallery
 */

defined( 'ABSPATH' ) || exit;

define( 'ADVERCIO_MEDIA_GALLERY_VERSION', '1.0.0' );
define( 'ADVERCIO_MEDIA_GALLERY_FILE', __FILE__ );
define( 'ADVERCIO_MEDIA_GALLERY_DIR', plugin_dir_path( __FILE__ ) );
define( 'ADVERCIO_MEDIA_GALLERY_URL', plugin_dir_url( __FILE__ ) );
define( 'ADVERCIO_MEDIA_GALLERY_MIN_PHP', '8.2' );

if ( version_compare( PHP_VERSION, ADVERCIO_MEDIA_GALLERY_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: required PHP version, 2: current PHP version. */
						__( 'Advercio Media Gallery requires PHP %1$s or newer. Your server is running PHP %2$s.', 'advercio-media-gallery' ),
						ADVERCIO_MEDIA_GALLERY_MIN_PHP,
						PHP_VERSION
					)
				)
			);
		}
	);
	return;
}

// Composer dependencies (Plugin Update Checker). Present in production ZIPs.
if ( is_readable( ADVERCIO_MEDIA_GALLERY_DIR . 'vendor/autoload.php' ) ) {
	require_once ADVERCIO_MEDIA_GALLERY_DIR . 'vendor/autoload.php';
}

require_once ADVERCIO_MEDIA_GALLERY_DIR . 'includes/autoload.php';

register_activation_hook( __FILE__, [ \Advercio\MediaGallery\Installer::class, 'activate' ] );
register_deactivation_hook( __FILE__, [ \Advercio\MediaGallery\Installer::class, 'deactivate' ] );

add_action( 'plugins_loaded', [ \Advercio\MediaGallery\Plugin::class, 'instance' ] );
