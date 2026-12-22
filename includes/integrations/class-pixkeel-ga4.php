<?php
/**
 * Google Analytics 4 through gtag.js.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * GA4 integration.
 */
class PixKeel_Ga4 extends PixKeel_Integration {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'ga4';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return __( 'Google Analytics 4', 'pixkeel' );
	}

	/**
	 * Enabled.
	 *
	 * @return bool
	 */
	public function enabled() {
		return (bool) $this->opt( 'enabled' );
	}

	/**
	 * Measurement IDs.
	 *
	 * @return string[]
	 */
	public function ids() {
		$id = strtoupper( (string) $this->opt( 'measurement_id' ) );
		return preg_match( '/^G-[A-Z0-9]{4,20}$/', $id ) ? array( $id ) : array();
	}

	/**
	 * Consent category.
	 *
	 * @return string
	 */
	public function consent_category() {
		return 'statistics';
	}

	/**
	 * Browser options: per-ID gtag config.
	 *
	 * @return array
	 */
	public function browser_options() {
		$config = array();
		foreach ( $this->all_ids() as $id ) {
			$config[ $id ] = (object) array();
		}
		return array_merge(
			parent::browser_options(),
			array(
				'config' => (object) $config,
			)
		);
	}

	/**
	 * Event params.
	 *
	 * @param PixKeel_Event $event Event.
	 * @param string        $name  GA4 event name.
	 * @return array|null
	 */
	protected function params( PixKeel_Event $event, $name ) {
		$params = array();
		$c      = $event->commerce;
		if ( isset( $c['value'] ) ) {
			$params['value']    = round( (float) $c['value'], 2 );
			$params['currency'] = (string) ( $c['currency'] ?? '' );
		}
		foreach ( array( 'transaction_id', 'tax', 'shipping', 'coupon' ) as $key ) {
			if ( isset( $c[ $key ] ) && '' !== $c[ $key ] ) {
				$params[ $key ] = $c[ $key ];
			}
		}
		if ( ! empty( $c['items'] ) ) {
			$params['items'] = $this->items( $c['items'] );
		}
		return $params;
	}

	/**
	 * GA4 items array.
	 *
	 * @param array $items Normalized items.
	 * @return array
	 */
	protected function items( array $items ) {
		$out = array();
		foreach ( array_values( $items ) as $index => $item ) {
			$row  = array(
				'item_id'   => $this->item_id( $item ),
				'item_name' => (string) ( $item['name'] ?? '' ),
				'quantity'  => (int) ( $item['quantity'] ?? 1 ),
				'price'     => round( (float) ( $item['price'] ?? 0 ), 2 ),
				'index'     => $index,
			);
			$cats = array_values( (array) ( $item['categories'] ?? array() ) );
			foreach ( array_slice( $cats, 0, 5 ) as $i => $cat ) {
				$row[ 0 === $i ? 'item_category' : 'item_category' . ( $i + 1 ) ] = (string) $cat;
			}
			if ( ! empty( $item['variant'] ) ) {
				$row['item_variant'] = (string) $item['variant'];
			}
			$out[] = $row;
		}
		return $out;
	}

	/**
	 * The page_view is sent by gtag('config'); the PageView event only configures.
	 *
	 * @param PixKeel_Event $event Event.
	 * @param string        $name  Name.
	 * @return array
	 */
	protected function extra( PixKeel_Event $event, $name ) {
		return 'page_view' === $name ? array( 'configOnly' => true ) : array();
	}
}
