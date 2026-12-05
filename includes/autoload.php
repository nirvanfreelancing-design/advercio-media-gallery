<?php
/**
 * Class autoloader for the Advercio\MediaGallery namespace.
 *
 * Maps Advercio\MediaGallery\Gallery_Renderer to includes/class-gallery-renderer.php.
 *
 * @package Advercio\MediaGallery
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'Advercio\\MediaGallery\\';

		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( $prefix ) );

		if ( str_contains( $relative, '\\' ) ) {
			return;
		}

		$file = __DIR__ . '/class-' . strtolower( str_replace( '_', '-', $relative ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);
