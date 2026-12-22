<?php
/**
 * Google Ads tag with a purchase conversion.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Google Ads integration.
 */
class PixKeel_Google_Ads extends PixKeel_Integration {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'google_ads';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return __( 'Google Ads', 'pixkeel' );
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
	 * Conversion IDs.
	 *
	 * @return string[]
	 */
	public function ids() {
		$id = strtoupper( (string) $this->opt( 'conversion_id' ) );
		return preg_match( '/^AW-[0-9]{6,15}$/', $id ) ? array( $id ) : array();
	}

	/**
	 * Conversion labels ( AW-xxx/label ) for an event.
	 *
	 * @param PixKeel_Event $event Event.
	 * @return string[]
	 */
	public function labels( PixKeel_Event $event ) {
		$labels = array();
		$ids    = $this->ids();
		$label  = (string) $this->opt( 'purchase_label' );
		if ( 'Purchase' === $event->name && $ids && '' !== $label ) {
			$labels[] = $ids[0] . '/' . $label;
		}

		/**
		 * Filter the conversion labels (send_to values) of an event.
		 *
		 * @param string[]      $labels Labels like AW-123456789/AbCdEf.
		 * @param PixKeel_Event $event  Event.
		 */
		return array_values( (array) apply_filters( 'pixkeel_google_ads_labels', $labels, $event ) );
	}

	/**
	 * Event params. Only conversions with a label are sent.
	 *
	 * @param PixKeel_Event $event Event.
	 * @param string        $name  Name.
	 * @return array|null
	 */
	protected function params( PixKeel_Event $event, $name ) {
		if ( 'conversion' === $name && ! $this->labels( $event ) ) {
			return null;
		}
		$params = array();
		$c      = $event->commerce;
		if ( isset( $c['value'] ) ) {
			$params['value']    = round( (float) $c['value'], 2 );
			$params['currency'] = (string) ( $c['currency'] ?? '' );
		}
		if ( ! empty( $c['transaction_id'] ) ) {
			$params['transaction_id'] = (string) $c['transaction_id'];
		}
		return $params;
	}

	/**
	 * Conversion labels for the send_to value.
	 *
	 * @param PixKeel_Event $event Event.
	 * @param string        $name  Name.
	 * @return array
	 */
	protected function extra( PixKeel_Event $event, $name ) {
		return array( 'labels' => $this->labels( $event ) );
	}
}
