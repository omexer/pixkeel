<?php
/**
 * Front-end output: the browser runtime, its configuration, verification
 * tags and <noscript> fallbacks.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end output.
 */
final class PixKeel_Frontend {

	/** Script handle. Extensions depend on it. */
	const HANDLE = 'pixkeel';

	/**
	 * Hooks.
	 */
	public static function register() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 2 );
		add_action( 'wp_footer', array( __CLASS__, 'attach_config' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'noscript' ), 25 );
	}

	/**
	 * Whether this request may be tracked.
	 *
	 * @return bool
	 */
	public static function should_track() {
		if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() || is_customize_preview() || is_preview() ) {
			return false;
		}
		if ( pixkeel()->settings()->get( 'general', 'exclude_admins' ) && is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			return false;
		}

		/**
		 * Whether PixKeel outputs tracking on this request.
		 *
		 * @param bool $track Track.
		 */
		return (bool) apply_filters( 'pixkeel_should_track', true );
	}

	/**
	 * Whether anything is to be output.
	 *
	 * @return bool
	 */
	private static function has_output() {
		return self::should_track() && count( pixkeel()->registry()->active() ) > 0;
	}

	/**
	 * Enqueue the runtime.
	 */
	public static function enqueue() {
		if ( ! self::has_output() ) {
			return;
		}
		wp_enqueue_script( self::HANDLE, PIXKEEL_URL . 'assets/js/pixkeel.js', array(), PIXKEEL_VERSION, array( 'in_footer' => true ) );
	}

	/**
	 * Attach the configuration (in the footer, so per-product data registered
	 * while the page body rendered is included).
	 */
	public static function attach_config() {
		if ( ! wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}
		$json = wp_json_encode( self::config(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );
		wp_add_inline_script( self::HANDLE, 'window.pixkeelConfig = ' . $json . ';', 'before' );
	}

	/**
	 * Browser configuration.
	 *
	 * @return array
	 */
	public static function config() {
		$settings  = pixkeel()->settings();
		$collector = PixKeel_Collector::instance();
		$events    = $collector->export();
		$catalog   = $collector->export_catalog();
		$platforms = array();
		foreach ( pixkeel()->registry()->active() as $slug => $integration ) {
			$platforms[ $slug ] = (object) $integration->filtered_browser_options();
		}

		$config = array(
			'version'   => PIXKEEL_VERSION,
			'debug'     => (bool) $settings->get( 'general', 'debug' ) && current_user_can( 'manage_options' ),
			'platforms' => (object) $platforms,
			'events'    => $events,
			'catalog'   => (object) $catalog,
			'consent'   => array(
				'required' => self::consent_required(),
			),
		);

		/**
		 * Filter the full browser configuration (window.pixkeelConfig).
		 *
		 * @param array $config Configuration.
		 */
		return (array) apply_filters( 'pixkeel_browser_config', $config );
	}

	/**
	 * Whether pixels wait for consent through the WP Consent API.
	 *
	 * @return bool
	 */
	public static function consent_required() {
		$mode     = (string) pixkeel()->settings()->get( 'general', 'consent' );
		$required = 'always' === $mode || ( 'auto' === $mode && function_exists( 'wp_has_consent' ) );

		/**
		 * Whether pixels wait for consent.
		 *
		 * @param bool   $required Required.
		 * @param string $mode     Setting: auto|always|none.
		 */
		return (bool) apply_filters( 'pixkeel_consent_required', $required, $mode );
	}

	/**
	 * Verification tags in <head>.
	 */
	public static function head() {
		if ( ! self::has_output() ) {
			return;
		}
		foreach ( pixkeel()->registry()->active() as $integration ) {
			echo $integration->head_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the integration.
		}
	}

	/**
	 * <noscript> fallbacks (not while consent is required).
	 */
	public static function noscript() {
		if ( ! wp_script_is( self::HANDLE, 'enqueued' ) || self::consent_required() ) {
			return;
		}
		$markup = '';
		foreach ( PixKeel_Collector::instance()->build() as $event ) {
			if ( PixKeel_Event::KIND_STATIC !== $event->kind ) {
				continue;
			}
			foreach ( pixkeel()->registry()->active() as $integration ) {
				$markup .= $integration->noscript( $event );
			}
		}
		if ( '' !== $markup ) {
			echo '<noscript>' . $markup . '</noscript>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the integrations.
		}
	}
}
