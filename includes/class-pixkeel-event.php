<?php
/**
 * A tracking event before it is translated for each integration.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Generic event. Extensions may subclass it to carry extra data.
 */
class PixKeel_Event {

	/** Fires when the page loads. */
	const KIND_STATIC = 'static';

	/** Fires on a browser interaction bound by a trigger (see PixKeel.registerTrigger in JS). */
	const KIND_DYNAMIC = 'dynamic';

	/**
	 * Unique key of the rule that created the event (woo_purchase, page_view…).
	 *
	 * @var string
	 */
	public $key;

	/**
	 * Canonical name (PageView, ViewContent, AddToCart, InitiateCheckout, Purchase or a custom name).
	 *
	 * @var string
	 */
	public $name;

	/**
	 * Kind: static or dynamic.
	 *
	 * @var string
	 */
	public $kind;

	/**
	 * Source: core, woocommerce, or an extension's own source name.
	 *
	 * @var string
	 */
	public $source;

	/**
	 * Generic params shared by all integrations.
	 *
	 * @var array
	 */
	public $params = array();

	/**
	 * Normalized commerce data: currency, value, transaction_id, tax, shipping,
	 * coupon, items[] (product_id, parent_id, sku, name, price, quantity, categories[]).
	 *
	 * @var array
	 */
	public $commerce = array();

	/**
	 * Browser trigger for dynamic events: [ 'type' => 'woo_add_to_cart', ... ].
	 *
	 * @var array
	 */
	public $trigger = array();

	/**
	 * Free-form context for extensions.
	 *
	 * @var array
	 */
	public $args = array();

	/**
	 * Event ID shared by every integration (and by server copies sent by extensions).
	 *
	 * @var string
	 */
	public $event_id;

	/**
	 * Translated payloads: integration slug => [ name, params, ids, ... ].
	 *
	 * @var array
	 */
	public $platforms = array();

	/**
	 * Constructor.
	 *
	 * @param string $key    Rule key.
	 * @param string $name   Canonical name.
	 * @param string $kind   static|dynamic.
	 * @param string $source Source.
	 */
	public function __construct( $key, $name, $kind = self::KIND_STATIC, $source = 'core' ) {
		$this->key      = (string) $key;
		$this->name     = (string) $name;
		$this->kind     = (string) $kind;
		$this->source   = (string) $source;
		$this->event_id = wp_generate_uuid4();
	}

	/**
	 * Merge params.
	 *
	 * @param array $params Params.
	 * @return $this
	 */
	public function with_params( array $params ) {
		$this->params = array_merge( $this->params, $params );
		return $this;
	}

	/**
	 * Set commerce data.
	 *
	 * @param array $commerce Commerce data.
	 * @return $this
	 */
	public function with_commerce( array $commerce ) {
		$this->commerce = $commerce;
		return $this;
	}

	/**
	 * Set the browser trigger.
	 *
	 * @param array $trigger Trigger.
	 * @return $this
	 */
	public function with_trigger( array $trigger ) {
		$this->trigger = $trigger;
		return $this;
	}

	/**
	 * Merge args.
	 *
	 * @param array $args Args.
	 * @return $this
	 */
	public function with_args( array $args ) {
		$this->args = array_merge( $this->args, $args );
		return $this;
	}

	/**
	 * Read an arg.
	 *
	 * @param string $key     Key.
	 * @param mixed  $fallback Default.
	 * @return mixed
	 */
	public function arg( $key, $fallback = null ) {
		return array_key_exists( $key, $this->args ) ? $this->args[ $key ] : $fallback;
	}

	/**
	 * Browser representation.
	 *
	 * @return array
	 */
	public function to_array() {
		return array(
			'key'       => $this->key,
			'kind'      => $this->kind,
			'name'      => $this->name,
			'source'    => $this->source,
			'eventID'   => $this->event_id,
			'trigger'   => $this->trigger ? $this->trigger : (object) array(),
			'platforms' => $this->platforms,
		);
	}
}
