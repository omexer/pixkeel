<?php
/**
 * Class autoloader: PixKeel_Foo_Bar => includes/.../class-pixkeel-foo-bar.php.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads PixKeel classes on demand.
 */
final class PixKeel_Autoloader {

	/**
	 * Folders searched, relative to includes/.
	 *
	 * @var string[]
	 */
	private static $dirs = array( '', 'integrations/', 'woocommerce/', 'admin/' );

	/**
	 * Register with spl_autoload_register().
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load a class file.
	 *
	 * @param string $class_name Class name.
	 */
	public static function load( $class_name ) {
		if ( 'PixKeel' !== $class_name && 0 !== strpos( $class_name, 'PixKeel_' ) ) {
			return;
		}
		if ( 0 === strpos( $class_name, 'PixKeel_Pro' ) ) {
			return; // Pro has its own loader.
		}
		$file = 'class-' . str_replace( '_', '-', strtolower( $class_name ) ) . '.php';
		foreach ( self::$dirs as $dir ) {
			$path = PIXKEEL_PATH . 'includes/' . $dir . $file;
			if ( is_readable( $path ) ) {
				require_once $path;
				return;
			}
		}
	}
}
