<?php
/**
 * Plugin Name:       PixKeel
 * Plugin URI:        https://wordpress.org/plugins/pixkeel/
 * Description:       Meta Pixel, Google Analytics 4 and a Google Ads conversion tag, with the standard WooCommerce events (ViewContent, AddToCart, InitiateCheckout, Purchase).
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            PixKeel
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       pixkeel
 * Domain Path:       /languages
 *
 * WC requires at least: 7.0
 * WC tested up to:      11.3
 *
 * @package PixKeel
 */

/*
 * PixKeel is free software: you can redistribute it and/or modify it under the
 * terms of the GNU General Public License as published by the Free Software
 * Foundation, either version 2 of the License, or (at your option) any later
 * version.
 *
 * PixKeel is distributed in the hope that it will be useful, but WITHOUT ANY
 * WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR
 * A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'PIXKEEL_VERSION' ) ) {
	return; // Another copy is already loaded.
}

/**
 * Public version constant. Extensions (PixKeel Pro) compare against it.
 */
define( 'PIXKEEL_VERSION', '1.0.0' );
define( 'PIXKEEL_FILE', __FILE__ );
define( 'PIXKEEL_PATH', plugin_dir_path( __FILE__ ) );
define( 'PIXKEEL_URL', plugin_dir_url( __FILE__ ) );
define( 'PIXKEEL_BASENAME', plugin_basename( __FILE__ ) );

require_once PIXKEEL_PATH . 'includes/class-pixkeel-autoloader.php';
PixKeel_Autoloader::register();

register_activation_hook( __FILE__, array( 'PixKeel', 'activate' ) );

add_action( 'plugins_loaded', array( 'PixKeel', 'boot' ), 5 );

// Declare WooCommerce HPOS and cart/checkout blocks compatibility.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Main plugin instance.
 *
 * @return PixKeel
 */
function pixkeel() {
	return PixKeel::instance();
}
