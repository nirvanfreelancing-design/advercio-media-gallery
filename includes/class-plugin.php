<?php
/**
 * Main plugin bootstrap.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Wires every plugin component together.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Settings component.
	 *
	 * @var Settings
	 */
	public Settings $settings;

	/**
	 * Frontend renderer.
	 *
	 * @var Gallery_Renderer
	 */
	public Gallery_Renderer $renderer;

	/**
	 * Returns (and boots on first call) the plugin instance.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}

		return self::$instance;
	}

	/**
	 * Private constructor: use Plugin::instance().
	 */
	private function __construct() {}

	/**
	 * Registers all hooks.
	 */
	private function boot(): void {
		load_plugin_textdomain( 'advercio-media-gallery', false, dirname( plugin_basename( ADVERCIO_MEDIA_GALLERY_FILE ) ) . '/languages' );

		Installer::maybe_upgrade();

		$this->settings = new Settings();
		$this->renderer = new Gallery_Renderer( $this->settings );

		( new Categories() )->register_hooks();
		( new Albums() )->register_hooks();
		( new Videos() )->register_hooks();
		( new Frontend( $this->settings, $this->renderer ) )->register_hooks();
		( new Shortcodes( $this->renderer ) )->register_hooks();
		( new Blocks( $this->renderer ) )->register_hooks();
		( new Rest_Api( $this->settings, $this->renderer ) )->register_hooks();
		( new Updater() )->register_hooks();

		if ( is_admin() ) {
			$this->settings->register_hooks();
			( new Admin( $this->settings ) )->register_hooks();
			( new Dashboard() )->register_hooks();
			( new Media_Library() )->register_hooks();
		}
	}
}
