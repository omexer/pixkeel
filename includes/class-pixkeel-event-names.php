<?php
/**
 * Canonical event name => name on each integration.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Event name catalog.
 */
final class PixKeel_Event_Names {

	/**
	 * Built-in names. `false` means "not sent to this integration"; a missing
	 * entry means the canonical name is used unchanged.
	 *
	 * @return array
	 */
	private static function builtin() {
		return array(
			'PageView'         => array(
				'meta'       => 'PageView',
				'ga4'        => 'page_view',
				'google_ads' => false,
			),
			'ViewContent'      => array(
				'meta'       => 'ViewContent',
				'ga4'        => 'view_item',
				'google_ads' => false,
			),
			'AddToCart'        => array(
				'meta'       => 'AddToCart',
				'ga4'        => 'add_to_cart',
				'google_ads' => false,
			),
			'InitiateCheckout' => array(
				'meta'       => 'InitiateCheckout',
				'ga4'        => 'begin_checkout',
				'google_ads' => false,
			),
			'Purchase'         => array(
				'meta'       => 'Purchase',
				'ga4'        => 'purchase',
				'google_ads' => 'conversion',
			),
		);
	}

	/**
	 * Name of a canonical event on an integration.
	 *
	 * @param string $canonical Canonical name.
	 * @param string $slug      Integration slug.
	 * @return string|null Null when the event is not sent there.
	 */
	public static function name_for( $canonical, $slug ) {
		static $names = null;
		if ( null === $names || ! did_action( 'init' ) ) {
			/**
			 * Canonical => [ integration slug => name|false ].
			 *
			 * @param array $names Name table.
			 */
			$names = (array) apply_filters( 'pixkeel_event_names', self::builtin() );
		}
		if ( isset( $names[ $canonical ] ) && is_array( $names[ $canonical ] ) && array_key_exists( $slug, $names[ $canonical ] ) ) {
			$name = $names[ $canonical ][ $slug ];
			return false === $name || null === $name ? null : (string) $name;
		}
		return (string) $canonical;
	}
}
