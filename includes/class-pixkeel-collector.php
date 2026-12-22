<?php
/**
 * Collects the events of the current page and translates them for every
 * active integration.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Event collector.
 */
final class PixKeel_Collector {

	/**
	 * Singleton.
	 *
	 * @var PixKeel_Collector|null
	 */
	private static $instance = null;

	/**
	 * Page events.
	 *
	 * @var PixKeel_Event[]
	 */
	private $events = array();

	/**
	 * Per-item events picked in the browser at interaction time:
	 * group => id => event (e.g. woo_add_to_cart => 42 => AddToCart).
	 *
	 * @var array
	 */
	private $catalog = array();

	/**
	 * Built flag.
	 *
	 * @var bool
	 */
	private $built = false;

	/**
	 * Instance accessor.
	 *
	 * @return PixKeel_Collector
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Reset (tests).
	 */
	public static function reset() {
		self::$instance = null;
	}

	/**
	 * Add a page event.
	 *
	 * @param PixKeel_Event $event Event.
	 */
	public function add( PixKeel_Event $event ) {
		$this->events[] = $event;
	}

	/**
	 * Remove page events by key (before build).
	 *
	 * @param string $key Event key.
	 */
	public function remove( $key ) {
		$this->events = array_values(
			array_filter(
				$this->events,
				static function ( PixKeel_Event $e ) use ( $key ) {
					return $e->key !== $key;
				}
			)
		);
	}

	/**
	 * Page events added so far (before build) or built (after).
	 *
	 * @return PixKeel_Event[]
	 */
	public function events() {
		return $this->events;
	}

	/**
	 * Page events by key.
	 *
	 * @param string $key Event key.
	 * @return PixKeel_Event[]
	 */
	public function find( $key ) {
		return array_values(
			array_filter(
				$this->events,
				static function ( PixKeel_Event $e ) use ( $key ) {
					return $e->key === $key;
				}
			)
		);
	}

	/**
	 * Register a per-item event.
	 *
	 * @param string        $group Group (trigger type).
	 * @param string        $id    Item id.
	 * @param PixKeel_Event $event Event.
	 */
	public function add_catalog( $group, $id, PixKeel_Event $event ) {
		$this->catalog[ (string) $group ][ (string) $id ] = $event;
	}

	/**
	 * Whether a per-item event exists.
	 *
	 * @param string $group Group.
	 * @param string $id    Item id.
	 * @return bool
	 */
	public function has_catalog( $group, $id ) {
		return isset( $this->catalog[ (string) $group ][ (string) $id ] );
	}

	/**
	 * Run the sources and translate the page events.
	 *
	 * @return PixKeel_Event[]
	 */
	public function build() {
		if ( $this->built ) {
			return $this->events;
		}
		$this->built = true;

		$this->add( self::page_view() );

		/**
		 * Event sources add their events here.
		 *
		 * @param PixKeel_Collector $collector Collector.
		 */
		do_action( 'pixkeel_collect_events', $this );

		$out = array();
		foreach ( $this->events as $event ) {
			$event = $this->prepare( $event );
			if ( $event ) {
				$out[] = $event;
			}
		}
		$this->events = $out;
		return $out;
	}

	/**
	 * Filter and translate one event.
	 *
	 * @param PixKeel_Event $event Event.
	 * @return PixKeel_Event|null Null when no integration accepted it.
	 */
	public function prepare( PixKeel_Event $event ) {
		/**
		 * Change or drop (return a non-event) an event before translation.
		 *
		 * @param PixKeel_Event $event Event.
		 */
		$event = apply_filters( 'pixkeel_event', $event );
		if ( ! $event instanceof PixKeel_Event ) {
			return null;
		}

		/**
		 * Filter the generic params of an event.
		 *
		 * @param array         $params Params.
		 * @param PixKeel_Event $event  Event.
		 */
		$event->params = (array) apply_filters( 'pixkeel_event_params', $event->params, $event );

		foreach ( pixkeel()->registry()->active() as $integration ) {
			$integration->translate( $event );
		}

		/**
		 * Fires after an event has been translated for every integration.
		 *
		 * @param PixKeel_Event $event Event.
		 */
		do_action( 'pixkeel_event_translated', $event );

		return $event->platforms ? $event : null;
	}

	/**
	 * Translated per-item events for the browser.
	 *
	 * @return array
	 */
	public function export_catalog() {
		$out = array();
		foreach ( $this->catalog as $group => $items ) {
			foreach ( $items as $id => $event ) {
				$event = $this->prepare( $event );
				if ( $event ) {
					$out[ $group ][ (string) $id ] = array(
						'key'       => $event->key,
						'name'      => $event->name,
						'platforms' => $event->platforms,
					);
				}
			}
		}
		return $out;
	}

	/**
	 * Page events for the browser.
	 *
	 * @return array
	 */
	public function export() {
		return array_map(
			static function ( PixKeel_Event $e ) {
				return $e->to_array();
			},
			$this->build()
		);
	}

	/**
	 * The PageView event.
	 *
	 * @return PixKeel_Event
	 */
	public static function page_view() {
		$event = new PixKeel_Event( 'page_view', 'PageView', PixKeel_Event::KIND_STATIC, 'core' );
		$event->with_params( self::standard_params() );
		return $event;
	}

	/**
	 * Params sent with every event.
	 *
	 * @return array
	 */
	public static function standard_params() {
		$params = array();
		if ( did_action( 'wp' ) && is_singular() ) {
			$params['post_type'] = (string) get_post_type();
			$params['post_id']   = (int) get_queried_object_id();
		}

		/**
		 * Params sent with every event.
		 *
		 * @param array $params Params.
		 */
		return (array) apply_filters( 'pixkeel_standard_params', $params );
	}
}
