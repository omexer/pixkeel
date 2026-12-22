<?php
/**
 * Base class for integrations (tracking platforms).
 *
 * An integration turns a generic PixKeel_Event into its browser payload
 * ( name, params, ids ) and exports the options its browser script needs.
 * The browser side registers a matching platform with
 * `PixKeel.registerPlatform( slug, { load, fire } )`.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Integration base.
 */
abstract class PixKeel_Integration {

	/**
	 * Unique slug (meta, ga4, google_ads…).
	 *
	 * @return string
	 */
	abstract public function slug();

	/**
	 * Human-readable name.
	 *
	 * @return string
	 */
	abstract public function label();

	/**
	 * Whether the integration is switched on.
	 *
	 * @return bool
	 */
	abstract public function enabled();

	/**
	 * Configured IDs (pixel IDs, measurement IDs…).
	 *
	 * @return string[]
	 */
	abstract public function ids();

	/**
	 * Platform params for an event, or null to skip it.
	 *
	 * @param PixKeel_Event $event Event.
	 * @param string        $name  Platform event name.
	 * @return array|null
	 */
	abstract protected function params( PixKeel_Event $event, $name );

	/**
	 * Settings section that holds this integration's options.
	 *
	 * @return string
	 */
	public function section() {
		return $this->slug();
	}

	/**
	 * Read one of this integration's settings.
	 *
	 * @param string $key Field key.
	 * @return mixed
	 */
	public function opt( $key ) {
		return pixkeel()->settings()->get( $this->section(), $key );
	}

	/**
	 * IDs after the `pixkeel_{slug}_ids` filter.
	 *
	 * @return string[]
	 */
	public function all_ids() {
		/**
		 * Filter an integration's IDs (extensions add extra IDs here).
		 *
		 * @param string[]            $ids         IDs.
		 * @param PixKeel_Integration $integration Integration.
		 */
		$ids = (array) apply_filters( 'pixkeel_' . $this->slug() . '_ids', $this->ids(), $this );
		return array_values( array_unique( array_filter( array_map( 'strval', $ids ), 'strlen' ) ) );
	}

	/**
	 * Configured and switched on.
	 *
	 * @return bool
	 */
	public function active() {
		$active = $this->enabled() && count( $this->all_ids() ) > 0;

		/**
		 * Whether an integration outputs anything on this request.
		 *
		 * @param bool                $active      Active.
		 * @param PixKeel_Integration $integration Integration.
		 */
		return (bool) apply_filters( 'pixkeel_integration_active', $active, $this );
	}

	/**
	 * Consent category needed by the WP Consent API (marketing, statistics…).
	 *
	 * @return string
	 */
	public function consent_category() {
		return 'marketing';
	}

	/**
	 * Options exported to the browser.
	 *
	 * @return array
	 */
	public function browser_options() {
		return array(
			'ids'             => $this->all_ids(),
			'consentCategory' => $this->consent_category(),
		);
	}

	/**
	 * Browser options after the `pixkeel_integration_browser_options` filter.
	 *
	 * @return array
	 */
	public function filtered_browser_options() {
		/**
		 * Filter the options an integration passes to the browser.
		 *
		 * @param array               $options     Options.
		 * @param PixKeel_Integration $integration Integration.
		 */
		return (array) apply_filters( 'pixkeel_integration_browser_options', $this->browser_options(), $this );
	}

	/**
	 * Whether the event may be sent by this integration.
	 *
	 * @param PixKeel_Event $event Event.
	 * @return bool
	 */
	public function allows( PixKeel_Event $event ) {
		/**
		 * Per-integration event gate.
		 *
		 * @param bool                $allowed     Allowed.
		 * @param PixKeel_Event       $event       Event.
		 * @param PixKeel_Integration $integration Integration.
		 */
		return (bool) apply_filters( 'pixkeel_integration_allows_event', true, $event, $this );
	}

	/**
	 * Translate the event into $event->platforms[ slug ].
	 *
	 * @param PixKeel_Event $event Event.
	 * @return bool Whether a payload was added.
	 */
	public function translate( PixKeel_Event $event ) {
		if ( ! $this->allows( $event ) ) {
			return false;
		}
		$names = (array) $event->arg( 'names', array() );
		$name  = array_key_exists( $this->slug(), $names ) ? $names[ $this->slug() ] : PixKeel_Event_Names::name_for( $event->name, $this->slug() );
		if ( null === $name || false === $name || '' === $name ) {
			return false;
		}
		$params = $this->params( $event, (string) $name );
		if ( null === $params ) {
			return false;
		}
		$ids = $this->all_ids();
		if ( ! $ids ) {
			return false;
		}
		$payload = array_merge(
			array(
				'name'   => (string) $name,
				'params' => (object) $params,
				'ids'    => $ids,
			),
			$this->extra( $event, (string) $name )
		);

		/**
		 * Filter the final browser payload of an event for one integration.
		 * Return a non-array to drop the event for this integration.
		 *
		 * @param array               $payload     Payload ( name, params, ids, … ).
		 * @param PixKeel_Event       $event       Event.
		 * @param PixKeel_Integration $integration Integration.
		 */
		$payload = apply_filters( 'pixkeel_event_payload', $payload, $event, $this );
		if ( ! is_array( $payload ) ) {
			return false;
		}
		$event->platforms[ $this->slug() ] = $payload;
		return true;
	}

	/**
	 * Extra payload keys.
	 *
	 * @param PixKeel_Event $event Event.
	 * @param string        $name  Platform name.
	 * @return array
	 */
	protected function extra( PixKeel_Event $event, $name ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- overridden by integrations.
		return array();
	}

	/**
	 * Markup printed in wp_head (verification tags…). Must be escaped.
	 *
	 * @return string
	 */
	public function head_markup() {
		return '';
	}

	/**
	 * <noscript> markup for static events. Must be escaped.
	 *
	 * @param PixKeel_Event $event Event.
	 * @return string
	 */
	public function noscript( PixKeel_Event $event ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- overridden by integrations.
		return '';
	}

	/**
	 * Content ID of a normalized item.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	public function item_id( array $item ) {
		$id = (string) ( $item['product_id'] ?? '' );
		if ( 'sku' === pixkeel()->settings()->get( 'woocommerce', 'content_id' ) && ! empty( $item['sku'] ) ) {
			$id = (string) $item['sku'];
		}

		/**
		 * Filter the content ID of an item for one integration.
		 *
		 * @param string              $id          Content ID.
		 * @param array               $item        Normalized item.
		 * @param PixKeel_Integration $integration Integration.
		 */
		return (string) apply_filters( 'pixkeel_item_id', $id, $item, $this );
	}
}
