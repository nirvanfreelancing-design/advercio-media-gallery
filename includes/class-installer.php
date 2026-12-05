<?php
/**
 * Activation, deactivation and upgrade routines.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Handles install and upgrade-safe data migrations.
 */
final class Installer {

	/**
	 * Option storing the installed data schema version.
	 */
	public const VERSION_OPTION = 'advercio_media_gallery_version';

	/**
	 * Option flag set once default categories were seeded.
	 */
	public const SEEDED_OPTION = 'advercio_media_gallery_seeded_terms';

	/**
	 * Plugin activation.
	 */
	public static function activate(): void {
		Categories::register_taxonomy();
		Albums::register_post_type();
		Videos::register_post_type();

		self::install();
		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation. Data is preserved.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Runs upgrade routines when the stored version differs from the code version.
	 */
	public static function maybe_upgrade(): void {
		if ( get_option( self::VERSION_OPTION ) === ADVERCIO_MEDIA_GALLERY_VERSION ) {
			return;
		}

		// Taxonomies must exist before seeding terms; they are registered on init.
		add_action( 'init', [ self::class, 'install' ], 20 );
		add_action( 'init', 'flush_rewrite_rules', 21 );
	}

	/**
	 * Idempotent install: default settings and default categories.
	 */
	public static function install(): void {
		if ( false === get_option( Settings::OPTION ) ) {
			add_option( Settings::OPTION, Settings::defaults() );
		}

		if ( ! get_option( self::SEEDED_OPTION ) && taxonomy_exists( Categories::TAXONOMY ) ) {
			Categories::seed_default_terms();
			update_option( self::SEEDED_OPTION, 1, false );
		}

		update_option( self::VERSION_OPTION, ADVERCIO_MEDIA_GALLERY_VERSION );
	}
}
