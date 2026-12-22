<?php
/**
 * Meta Pixel (browser).
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta Pixel integration.
 */
class PixKeel_Meta extends PixKeel_Integration {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'meta';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return __( 'Meta Pixel', 'pixkeel' );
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
	 * Pixel IDs.
	 *
	 * @return string[]
	 */
	public function ids() {
		$id = (string) $this->opt( 'pixel_id' );
		return preg_match( '/^[0-9]{8,20}$/', $id ) ? array( $id ) : array();
	}

	/**
	 * Browser options.
	 *
	 * @return array
	 */
	public function browser_options() {
		return array_merge(
			parent::browser_options(),
			array(
				'userData' => (object) array(),
			)
		);
	}

	/**
	 * Event params.
	 *
	 * @param PixKeel_Event $event Event.
	 * @param string        $name  Meta event name.
	 * @return array|null
	 */
	protected function params( PixKeel_Event $event, $name ) {
		$params = array();
		$c      = $event->commerce;
		if ( ! empty( $c['items'] ) ) {
			$ids      = array();
			$contents = array();
			foreach ( $c['items'] as $item ) {
				$id = $this->item_id( $item );
				if ( '' === $id ) {
					continue;
				}
				$ids[] = $id;
				$row   = array(
					'id'       => $id,
					'quantity' => (int) ( $item['quantity'] ?? 1 ),
				);
				if ( isset( $item['price'] ) ) {
					$row['item_price'] = (float) $item['price'];
				}
				$contents[] = $row;
			}
			$params['content_type'] = 'product';
			$params['content_ids']  = array_values( array_unique( $ids ) );
			$params['contents']     = $contents;
			if ( 1 === count( $c['items'] ) ) {
				$params['content_name'] = (string) ( $c['items'][0]['name'] ?? '' );
			}
			$params['num_items'] = array_sum( array_map( 'intval', wp_list_pluck( $contents, 'quantity' ) ) );
		}
		if ( isset( $c['value'] ) ) {
			$params['value']    = round( (float) $c['value'], 2 );
			$params['currency'] = (string) ( $c['currency'] ?? '' );
		}
		if ( 'Purchase' === $name && ! empty( $c['transaction_id'] ) ) {
			$params['order_id'] = (string) $c['transaction_id'];
		}
		return $params;
	}

	/**
	 * Domain verification meta tag.
	 *
	 * @return string
	 */
	public function head_markup() {
		$code = (string) $this->opt( 'domain_code' );
		if ( '' === $code ) {
			return '';
		}
		return '<meta name="facebook-domain-verification" content="' . esc_attr( $code ) . '" />' . "\n";
	}

	/**
	 * <noscript> fallback for PageView.
	 *
	 * @param PixKeel_Event $event Event.
	 * @return string
	 */
	public function noscript( PixKeel_Event $event ) {
		if ( ! $this->opt( 'noscript' ) || 'PageView' !== $event->name || empty( $event->platforms['meta'] ) ) {
			return '';
		}
		$out = '';
		foreach ( $event->platforms['meta']['ids'] as $id ) {
			$url  = add_query_arg(
				array(
					'id'       => rawurlencode( $id ),
					'ev'       => 'PageView',
					'noscript' => 1,
				),
				'https://www.facebook.com/tr'
			);
			$out .= '<img height="1" width="1" style="display:none" alt="" src="' . esc_url( $url ) . '" />';
		}
		return $out;
	}
}
