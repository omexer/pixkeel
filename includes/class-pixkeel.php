<?php
/**
 * Main plugin class. Extensions check `class_exists( 'PixKeel' )` and
 * `PIXKEEL_VERSION`, then hook into the actions and filters documented in
 * docs/HOOKS.md.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * PixKeel bootstrap and service container.
 */
final class PixKeel {

	/**
	 * Singleton.
	 *
	 * @var PixKeel|null
	 */
	private static $instance = null;

	/**
	 * Settings store.
	 *
	 * @var PixKeel_Settings
	 */
	private $settings;

	/**
	 * Integration registry.
	 *
	 * @var PixKeel_Registry
	 */
	private $registry;

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Instance accessor.
	 *
	 * @return PixKeel
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->settings = new PixKeel_Settings();
		$this->registry = new PixKeel_Registry();
	}

	/**
	 * Hooked on plugins_loaded.
	 */
	public static function boot() {
		self::instance()->run();
	}

	/**
	 * Activation: store the first-install version. Nothing is tracked until
	 * an ID is entered on the settings page.
	 */
	public static function activate() {
		if ( false === get_option( PixKeel_Settings::OPTION, false ) ) {
			add_option( PixKeel_Settings::OPTION, array(), '', true );
		}
		update_option( 'pixkeel_version', PIXKEEL_VERSION, false );
	}

	/**
	 * Wire hooks.
	 */
	private function run() {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		add_action( 'init', array( $this, 'init' ), 0 );

		PixKeel_Frontend::register();
		PixKeel_Woocommerce::register();
		if ( is_admin() ) {
			PixKeel_Admin::register();
		}

		/**
		 * Fires once PixKeel has registered its hooks. Extensions start here.
		 *
		 * @param PixKeel $plugin Main instance.
		 */
		do_action( 'pixkeel_loaded', $this );
	}

	/**
	 * Register the built-in integrations, then let extensions add theirs.
	 */
	public function init() {
		$this->registry->register( new PixKeel_Meta() );
		$this->registry->register( new PixKeel_Ga4() );
		$this->registry->register( new PixKeel_Google_Ads() );

		/**
		 * Register or replace integrations.
		 *
		 * @param PixKeel_Registry $registry Registry; call ->register( PixKeel_Integration ).
		 */
		do_action( 'pixkeel_register_integrations', $this->registry );

		$this->settings->hook_sanitize();
	}

	/**
	 * Settings store.
	 *
	 * @return PixKeel_Settings
	 */
	public function settings() {
		return $this->settings;
	}

	/**
	 * Integration registry.
	 *
	 * @return PixKeel_Registry
	 */
	public function registry() {
		return $this->registry;
	}

	/**
	 * Event collector for the current request.
	 *
	 * @return PixKeel_Collector
	 */
	public function collector() {
		return PixKeel_Collector::instance();
	}

	/**
	 * Whether WooCommerce is active.
	 *
	 * @return bool
	 */
	public static function woocommerce_active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
	}
}
