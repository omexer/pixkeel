<?php
/**
 * Registry of integrations.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Integration registry.
 */
final class PixKeel_Registry {

	/**
	 * Integrations by slug.
	 *
	 * @var PixKeel_Integration[]
	 */
	private $items = array();

	/**
	 * Register (or replace) an integration.
	 *
	 * @param PixKeel_Integration $integration Integration.
	 */
	public function register( PixKeel_Integration $integration ) {
		$this->items[ $integration->slug() ] = $integration;
	}

	/**
	 * Remove an integration.
	 *
	 * @param string $slug Slug.
	 */
	public function unregister( $slug ) {
		unset( $this->items[ $slug ] );
	}

	/**
	 * One integration.
	 *
	 * @param string $slug Slug.
	 * @return PixKeel_Integration|null
	 */
	public function get( $slug ) {
		return $this->items[ $slug ] ?? null;
	}

	/**
	 * All integrations.
	 *
	 * @return PixKeel_Integration[]
	 */
	public function all() {
		return $this->items;
	}

	/**
	 * Integrations active on this request.
	 *
	 * @return PixKeel_Integration[]
	 */
	public function active() {
		return array_filter(
			$this->items,
			static function ( PixKeel_Integration $integration ) {
				return $integration->active();
			}
		);
	}
}
