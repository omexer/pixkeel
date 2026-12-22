<?php
/**
 * WooCommerce events: ViewContent, AddToCart, InitiateCheckout, Purchase.
 * Loaded only when WooCommerce is active.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce event source.
 */
final class PixKeel_Woocommerce {

	/** Order meta set once the browser Purchase has been printed. */
	const PURCHASE_META = '_pixkeel_purchase_tracked';

	/**
	 * Hook in once WooCommerce has loaded.
	 */
	public static function register() {
		add_action( 'woocommerce_loaded', array( __CLASS__, 'boot' ) );
		if ( did_action( 'woocommerce_loaded' ) ) {
			self::boot();
		}
	}

	/**
	 * Wire WooCommerce hooks.
	 */
	public static function boot() {
		static $done = false;
		if ( $done || ! PixKeel::woocommerce_active() ) {
			return;
		}
		$done = true;

		add_action( 'pixkeel_collect_events', array( __CLASS__, 'collect' ), 10 );
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'loop_item' ), 50 );
		add_action( 'woocommerce_after_add_to_cart_button', array( __CLASS__, 'single_product' ) );
		add_filter( 'woocommerce_blocks_product_grid_item_html', array( __CLASS__, 'block_grid_item' ), 10, 3 );
		add_filter( 'render_block_woocommerce/product-button', array( __CLASS__, 'render_product_button' ), 10, 3 );
	}

	/**
	 * Whether a WooCommerce event is switched on.
	 *
	 * @param string $key Setting key.
	 * @return bool
	 */
	public static function enabled( $key ) {
		$enabled = (bool) pixkeel()->settings()->get( 'woocommerce', $key );

		/**
		 * Whether a WooCommerce event is switched on.
		 *
		 * @param bool   $enabled Enabled.
		 * @param string $key     view_content|add_to_cart|initiate_checkout|purchase.
		 */
		return (bool) apply_filters( 'pixkeel_woo_event_enabled', $enabled, $key );
	}

	/**
	 * Add the page events.
	 *
	 * @param PixKeel_Collector $collector Collector.
	 */
	public static function collect( PixKeel_Collector $collector ) {
		if ( ! did_action( 'wp' ) ) {
			return;
		}

		$order = self::received_order();
		if ( $order ) {
			if ( self::enabled( 'purchase' ) ) {
				$event = self::purchase_event( $order );
				if ( $event ) {
					$collector->add( $event );
				}
			}
			return;
		}

		if ( is_product() && self::enabled( 'view_content' ) ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product instanceof WC_Product ) {
				$collector->add( self::view_content_event( $product ) );
			}
		}

		if ( self::is_checkout() && self::enabled( 'initiate_checkout' ) ) {
			$event = self::initiate_checkout_event();
			if ( $event ) {
				$collector->add( $event );
			}
		}

		if ( self::enabled( 'add_to_cart' ) ) {
			$event = new PixKeel_Event( 'woo_add_to_cart', 'AddToCart', PixKeel_Event::KIND_DYNAMIC, 'woocommerce' );
			$event->with_trigger( array( 'type' => 'woo_add_to_cart' ) );
			// The payload per product comes from the catalog at click time; this
			// entry only tells the browser which integrations may receive it.
			$collector->add( $event );
		}
	}

	/**
	 * Checkout page (not the order-received or pay endpoints).
	 *
	 * @return bool
	 */
	public static function is_checkout() {
		return function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url();
	}

	/**
	 * The order of the order-received page, when the visitor may see it.
	 *
	 * @return WC_Order|null
	 */
	public static function received_order() {
		if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) {
			return null;
		}
		global $wp;
		$order_id = isset( $wp->query_vars['order-received'] ) ? absint( $wp->query_vars['order-received'] ) : 0;

		/**
		 * Filter the order ID of the order-received page.
		 *
		 * @param int $order_id Order ID.
		 */
		$order_id = (int) apply_filters( 'pixkeel_woo_received_order_id', $order_id );
		$order    = $order_id ? wc_get_order( $order_id ) : null;
		if ( ! $order instanceof WC_Order || $order instanceof WC_Order_Refund ) {
			return null;
		}
		// The page itself is protected by the order key; check it again.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, compared with hash_equals.
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		if ( '' !== $key && hash_equals( (string) $order->get_order_key(), $key ) ) {
			return $order;
		}
		$user = get_current_user_id();
		if ( $user && (int) $order->get_customer_id() === $user ) {
			return $order;
		}
		return null;
	}

	/**
	 * Purchase event (once per order).
	 *
	 * @param WC_Order $order Order.
	 * @return PixKeel_Event|null
	 */
	public static function purchase_event( WC_Order $order ) {
		if ( $order->has_status( array( 'failed', 'cancelled', 'refunded' ) ) ) {
			return null;
		}

		/**
		 * Fire the browser Purchase only once per order (reloads of the
		 * order-received page do not count twice).
		 *
		 * @param bool     $once  Once.
		 * @param WC_Order $order Order.
		 */
		$once = (bool) apply_filters( 'pixkeel_woo_purchase_once', true, $order );
		if ( $once && $order->get_meta( self::PURCHASE_META, true ) ) {
			return null;
		}

		$items = array();
		foreach ( $order->get_items() as $line ) {
			if ( ! $line instanceof WC_Order_Item_Product ) {
				continue;
			}
			$product = $line->get_product();
			$qty     = max( 1, (int) $line->get_quantity() );
			$inc_tax = 'incl' === get_option( 'woocommerce_tax_display_cart' );
			$price   = (float) $order->get_item_subtotal( $line, $inc_tax, false );
			$item    = $product instanceof WC_Product ? self::item( $product, $qty, $price ) : array(
				'product_id' => (string) $line->get_product_id(),
				'name'       => $line->get_name(),
				'price'      => $price,
				'quantity'   => $qty,
			);
			$items[] = $item;
		}

		$total = (float) $order->get_total();
		if ( 'subtotal' === pixkeel()->settings()->get( 'woocommerce', 'value_includes' ) ) {
			$total = $total - (float) $order->get_total_tax() - (float) $order->get_shipping_total();
		}

		$event = new PixKeel_Event( 'woo_purchase', 'Purchase', PixKeel_Event::KIND_STATIC, 'woocommerce' );
		$event->with_params( PixKeel_Collector::standard_params() );
		$event->with_commerce(
			array(
				'currency'       => $order->get_currency(),
				'value'          => max( 0, round( $total, wc_get_price_decimals() ) ),
				'transaction_id' => (string) $order->get_order_number(),
				'tax'            => (float) $order->get_total_tax(),
				'shipping'       => (float) $order->get_shipping_total(),
				'coupon'         => implode( ',', $order->get_coupon_codes() ),
				'items'          => $items,
			)
		);
		$event->with_args( array( 'order_id' => $order->get_id() ) );

		/**
		 * Filter (or drop, by returning null) the Purchase event.
		 *
		 * @param PixKeel_Event|null $event Event.
		 * @param WC_Order           $order Order.
		 */
		$event = apply_filters( 'pixkeel_woo_purchase_event', $event, $order );
		if ( ! $event instanceof PixKeel_Event ) {
			return null;
		}

		if ( $once ) {
			$order->update_meta_data( self::PURCHASE_META, time() );
			$order->save_meta_data();
		}
		return $event;
	}

	/**
	 * ViewContent event.
	 *
	 * @param WC_Product $product Product.
	 * @return PixKeel_Event
	 */
	public static function view_content_event( WC_Product $product ) {
		$event = new PixKeel_Event( 'woo_view_content', 'ViewContent', PixKeel_Event::KIND_STATIC, 'woocommerce' );
		$event->with_params( PixKeel_Collector::standard_params() );
		$item = self::item( $product, 1 );
		$event->with_commerce(
			array(
				'currency' => get_woocommerce_currency(),
				'value'    => (float) $item['price'],
				'items'    => array( $item ),
			)
		);
		return $event;
	}

	/**
	 * InitiateCheckout event from the cart.
	 *
	 * @return PixKeel_Event|null
	 */
	public static function initiate_checkout_event() {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return null;
		}
		$items = array();
		foreach ( WC()->cart->get_cart() as $line ) {
			$product = $line['data'] ?? null;
			if ( $product instanceof WC_Product ) {
				$items[] = self::item( $product, (int) $line['quantity'] );
			}
		}
		if ( ! $items ) {
			return null;
		}
		$event = new PixKeel_Event( 'woo_initiate_checkout', 'InitiateCheckout', PixKeel_Event::KIND_STATIC, 'woocommerce' );
		$event->with_params( PixKeel_Collector::standard_params() );
		$event->with_commerce(
			array(
				'currency' => get_woocommerce_currency(),
				'value'    => round( (float) WC()->cart->get_total( 'edit' ), wc_get_price_decimals() ),
				'coupon'   => implode( ',', WC()->cart->get_applied_coupons() ),
				'items'    => $items,
			)
		);
		return $event;
	}

	/**
	 * AddToCart event for one product (catalog entry).
	 *
	 * @param WC_Product $product Product.
	 * @return PixKeel_Event
	 */
	public static function add_to_cart_event( WC_Product $product ) {
		$event = new PixKeel_Event( 'woo_add_to_cart', 'AddToCart', PixKeel_Event::KIND_DYNAMIC, 'woocommerce' );
		$event->with_params( PixKeel_Collector::standard_params() );
		$item = self::item( $product, 1 );
		$event->with_commerce(
			array(
				'currency' => get_woocommerce_currency(),
				'value'    => (float) $item['price'],
				'items'    => array( $item ),
			)
		);
		return $event;
	}

	/**
	 * Normalized item.
	 *
	 * @param WC_Product $product  Product.
	 * @param int        $quantity Quantity.
	 * @param float|null $price    Unit price (defaults to the display price).
	 * @return array
	 */
	public static function item( WC_Product $product, $quantity = 1, $price = null ) {
		$parent_id = $product->get_parent_id();
		$cat_owner = $parent_id ? $parent_id : $product->get_id();
		$terms     = get_the_terms( $cat_owner, 'product_cat' );
		$cats      = is_array( $terms ) ? wp_list_pluck( $terms, 'name' ) : array();
		$parent    = $parent_id ? wc_get_product( $parent_id ) : null;
		$item      = array(
			'product_id' => (string) $product->get_id(),
			'parent_id'  => $parent_id ? (string) $parent_id : '',
			'sku'        => (string) $product->get_sku(),
			'name'       => $parent instanceof WC_Product ? $parent->get_name() : $product->get_name(),
			'price'      => null === $price ? round( (float) wc_get_price_to_display( $product ), wc_get_price_decimals() ) : round( (float) $price, wc_get_price_decimals() ),
			'quantity'   => max( 1, (int) $quantity ),
			'categories' => array_values( array_map( 'html_entity_decode', $cats ) ),
		);
		if ( $product->is_type( 'variation' ) ) {
			$item['variant'] = wc_get_formatted_variation( $product, true, false, false );
		}

		/**
		 * Filter a normalized WooCommerce item.
		 *
		 * @param array      $item    Item.
		 * @param WC_Product $product Product.
		 */
		return (array) apply_filters( 'pixkeel_woo_item', $item, $product );
	}

	/**
	 * Register AddToCart catalog entries for a product (and its variations).
	 *
	 * @param WC_Product $product Product.
	 */
	public static function register_product( WC_Product $product ) {
		if ( ! self::enabled( 'add_to_cart' ) || ! PixKeel_Frontend::should_track() ) {
			return;
		}
		$collector = PixKeel_Collector::instance();
		if ( $collector->has_catalog( 'woo_add_to_cart', (string) $product->get_id() ) ) {
			return;
		}
		$products = array( $product );
		if ( $product->is_type( 'variable' ) ) {
			/**
			 * Maximum number of variations registered per variable product.
			 *
			 * @param int $max Maximum.
			 */
			$max = (int) apply_filters( 'pixkeel_woo_max_variations', 50 );
			foreach ( array_slice( $product->get_children(), 0, max( 0, $max ) ) as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( $child instanceof WC_Product ) {
					$products[] = $child;
				}
			}
		}
		foreach ( $products as $p ) {
			$collector->add_catalog( 'woo_add_to_cart', (string) $p->get_id(), self::add_to_cart_event( $p ) );
		}
	}

	/**
	 * Shop loop item.
	 */
	public static function loop_item() {
		global $product;
		if ( $product instanceof WC_Product ) {
			self::register_product( $product );
		}
	}

	/**
	 * Single product page.
	 */
	public static function single_product() {
		global $product;
		if ( $product instanceof WC_Product ) {
			self::register_product( $product );
		}
	}

	/**
	 * Product grid blocks.
	 *
	 * @param string     $html    Item HTML.
	 * @param object     $data    Item data.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function block_grid_item( $html, $data, $product ) {
		if ( $product instanceof WC_Product ) {
			self::register_product( $product );
		}
		return $html;
	}

	/**
	 * Product button block (product collection, all products).
	 *
	 * @param string $content Block content.
	 * @param array  $block   Parsed block.
	 * @param object $instance Block instance.
	 * @return string
	 */
	public static function render_product_button( $content, $block, $instance = null ) {
		$id = 0;
		if ( is_object( $instance ) && isset( $instance->context['postId'] ) ) {
			$id = (int) $instance->context['postId'];
		}
		if ( ! $id ) {
			$id = (int) get_the_ID();
		}
		$product = $id ? wc_get_product( $id ) : null;
		if ( $product instanceof WC_Product ) {
			self::register_product( $product );
		}
		return $content;
	}
}
