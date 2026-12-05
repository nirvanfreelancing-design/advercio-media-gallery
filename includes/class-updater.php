<?php
/**
 * Automatic updates from GitHub Releases via YahnisElsts Plugin Update Checker.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Connects WordPress update notifications to this plugin's GitHub releases.
 */
final class Updater {

	public const REPOSITORY = 'https://github.com/nirvanfreelancing-design/advercio-media-gallery/';

	public const SLUG = 'advercio-media-gallery';

	/**
	 * Release asset name pattern (the production ZIP attached by the release workflow).
	 */
	public const ASSET_PATTERN = '/^advercio-media-gallery\.zip$/i';

	/**
	 * Hooks.
	 */
	public function register_hooks(): void {
		add_action( 'init', [ $this, 'boot' ], 1 );
	}

	/**
	 * Builds the update checker when the library is bundled.
	 */
	public function boot(): void {
		$factory = '\\YahnisElsts\\PluginUpdateChecker\\v5\\PucFactory';

		if ( ! class_exists( $factory ) ) {
			return;
		}

		/**
		 * Filters the GitHub repository URL used for updates.
		 *
		 * @param string $repository Repository URL.
		 */
		$repository = (string) apply_filters( 'advercio_media_gallery_update_repository', self::REPOSITORY );

		if ( '' === $repository ) {
			return;
		}

		$checker = $factory::buildUpdateChecker( $repository, ADVERCIO_MEDIA_GALLERY_FILE, self::SLUG );

		$checker->setBranch( 'main' );

		$api = $checker->getVcsApi();
		if ( method_exists( $api, 'enableReleaseAssets' ) ) {
			// Only install the packaged ZIP (correct folder name, built assets, bundled vendor).
			$require = get_class( $api ) . '::REQUIRE_RELEASE_ASSETS';
			$api->enableReleaseAssets( self::ASSET_PATTERN, defined( $require ) ? constant( $require ) : 2 );
		}

		// Optional token for private repositories: define it in wp-config.php, never in the plugin.
		if ( defined( 'ADVERCIO_MEDIA_GALLERY_GITHUB_TOKEN' ) && is_string( ADVERCIO_MEDIA_GALLERY_GITHUB_TOKEN ) && '' !== ADVERCIO_MEDIA_GALLERY_GITHUB_TOKEN ) {
			$checker->setAuthentication( ADVERCIO_MEDIA_GALLERY_GITHUB_TOKEN );
		}
	}
}
