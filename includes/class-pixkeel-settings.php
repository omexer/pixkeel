<?php
/**
 * Settings: section/field definitions, storage and sanitization.
 *
 * Sections are grouped into admin tabs. Each section is stored under its own
 * key inside one option (default `pixkeel_settings`). Extensions add sections
 * with the `pixkeel_settings_sections` filter and may store them in their own
 * option by setting the section's `option` key.
 *
 * @package PixKeel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings store.
 */
final class PixKeel_Settings {

	/** Main option name. */
	const OPTION = 'pixkeel_settings';

	/**
	 * Cached section definitions.
	 *
	 * @var array|null
	 */
	private $sections = null;

	/**
	 * Cached option values, keyed by option name.
	 *
	 * @var array
	 */
	private $values = array();

	/**
	 * Built-in sections.
	 *
	 * @return array
	 */
	private function builtin() {
		$sections = array(
			'meta'        => array(
				'tab'    => 'general',
				'title'  => __( 'Meta Pixel', 'pixkeel' ),
				'fields' => array(
					'enabled'     => array(
						'type'    => 'bool',
						'default' => true,
						'label'   => __( 'Enable the Meta Pixel', 'pixkeel' ),
					),
					'pixel_id'    => array(
						'type'        => 'text',
						'default'     => '',
						'label'       => __( 'Pixel ID', 'pixkeel' ),
						'pattern'     => '/^[0-9]{8,20}$/',
						'placeholder' => '123456789012345',
						'description' => __( 'Numbers only. Found in Meta Events Manager → Data sources.', 'pixkeel' ),
					),
					'noscript'    => array(
						'type'        => 'bool',
						'default'     => true,
						'label'       => __( 'Add the <noscript> PageView fallback', 'pixkeel' ),
						'description' => __( 'For visitors without JavaScript. Not added while consent is required.', 'pixkeel' ),
					),
					'domain_code' => array(
						'type'        => 'text',
						'default'     => '',
						'label'       => __( 'Domain verification code', 'pixkeel' ),
						'pattern'     => '/^[A-Za-z0-9]{10,64}$/',
						'description' => __( 'Optional. The content of the facebook-domain-verification meta tag.', 'pixkeel' ),
					),
				),
			),
			'ga4'         => array(
				'tab'    => 'general',
				'title'  => __( 'Google Analytics 4', 'pixkeel' ),
				'fields' => array(
					'enabled'        => array(
						'type'    => 'bool',
						'default' => true,
						'label'   => __( 'Enable Google Analytics 4', 'pixkeel' ),
					),
					'measurement_id' => array(
						'type'        => 'text',
						'default'     => '',
						'label'       => __( 'Measurement ID', 'pixkeel' ),
						'pattern'     => '/^G-[A-Z0-9]{4,20}$/',
						'placeholder' => 'G-XXXXXXXXXX',
						'transform'   => 'upper',
					),
				),
			),
			'google_ads'  => array(
				'tab'    => 'general',
				'title'  => __( 'Google Ads', 'pixkeel' ),
				'fields' => array(
					'enabled'        => array(
						'type'    => 'bool',
						'default' => true,
						'label'   => __( 'Enable the Google Ads tag', 'pixkeel' ),
					),
					'conversion_id'  => array(
						'type'        => 'text',
						'default'     => '',
						'label'       => __( 'Conversion ID', 'pixkeel' ),
						'pattern'     => '/^AW-[0-9]{6,15}$/',
						'placeholder' => 'AW-123456789',
						'transform'   => 'upper',
					),
					'purchase_label' => array(
						'type'        => 'text',
						'default'     => '',
						'label'       => __( 'Purchase conversion label', 'pixkeel' ),
						'pattern'     => '/^[A-Za-z0-9_\-]{4,64}$/',
						'description' => __( 'The part after the slash in send_to (AW-123456789/AbC-dEfGhIj). Sent with WooCommerce purchases.', 'pixkeel' ),
					),
				),
			),
			'general'     => array(
				'tab'    => 'general',
				'title'  => __( 'Privacy and behaviour', 'pixkeel' ),
				'fields' => array(
					'exclude_admins' => array(
						'type'    => 'bool',
						'default' => true,
						'label'   => __( 'Do not track logged-in administrators', 'pixkeel' ),
					),
					'consent'        => array(
						'type'        => 'select',
						'default'     => 'auto',
						'label'       => __( 'Consent', 'pixkeel' ),
						'choices'     => array(
							'auto'   => __( 'Use the WP Consent API when a consent plugin provides it', 'pixkeel' ),
							'always' => __( 'Always wait for consent (WP Consent API)', 'pixkeel' ),
							'none'   => __( 'Do not wait for consent', 'pixkeel' ),
						),
						'description' => __( 'Meta and Google Ads need "marketing" consent, Google Analytics needs "statistics" consent.', 'pixkeel' ),
					),
					'debug'          => array(
						'type'        => 'bool',
						'default'     => false,
						'label'       => __( 'Log events to the browser console', 'pixkeel' ),
						'description' => __( 'Only for logged-in users who can manage options.', 'pixkeel' ),
					),
				),
			),
			'woocommerce' => array(
				'tab'    => 'woocommerce',
				'title'  => __( 'WooCommerce events', 'pixkeel' ),
				'fields' => array(
					'view_content'      => array(
						'type'    => 'bool',
						'default' => true,
						'label'   => __( 'ViewContent / view_item on product pages', 'pixkeel' ),
					),
					'add_to_cart'       => array(
						'type'    => 'bool',
						'default' => true,
						'label'   => __( 'AddToCart / add_to_cart on add-to-cart buttons', 'pixkeel' ),
					),
					'initiate_checkout' => array(
						'type'    => 'bool',
						'default' => true,
						'label'   => __( 'InitiateCheckout / begin_checkout on the checkout page', 'pixkeel' ),
					),
					'purchase'          => array(
						'type'    => 'bool',
						'default' => true,
						'label'   => __( 'Purchase / purchase on the order-received page', 'pixkeel' ),
					),
					'content_id'        => array(
						'type'    => 'select',
						'default' => 'id',
						'label'   => __( 'Product identifier', 'pixkeel' ),
						'choices' => array(
							'id'  => __( 'Product ID', 'pixkeel' ),
							'sku' => __( 'SKU (falls back to the ID)', 'pixkeel' ),
						),
					),
					'value_includes'    => array(
						'type'    => 'select',
						'default' => 'total',
						'label'   => __( 'Purchase value', 'pixkeel' ),
						'choices' => array(
							'total'    => __( 'Order total (with tax and shipping)', 'pixkeel' ),
							'subtotal' => __( 'Order total without tax and shipping', 'pixkeel' ),
						),
					),
				),
			),
		);
		return $sections;
	}

	/**
	 * All section definitions (built-in plus extensions).
	 *
	 * @return array
	 */
	public function sections() {
		if ( null === $this->sections ) {
			/**
			 * Add or change settings sections.
			 *
			 * Each section: tab, title, optional description, optional option
			 * (storage option name, default `pixkeel_settings`) and fields:
			 * key => [ type: bool|text|select|textarea, default, label,
			 * description, choices, pattern, placeholder, sanitize (callable) ].
			 *
			 * @param array $sections Sections keyed by id.
			 */
			$sections = (array) apply_filters( 'pixkeel_settings_sections', $this->builtin() );
			foreach ( $sections as $id => $section ) {
				$sections[ $id ] = wp_parse_args(
					(array) $section,
					array(
						'tab'         => 'general',
						'title'       => '',
						'description' => '',
						'option'      => self::OPTION,
						'fields'      => array(),
					)
				);
			}
			$this->sections = $sections;
		}
		return $this->sections;
	}

	/**
	 * Option names used by the sections of a tab.
	 *
	 * @param string|null $tab Tab id, or null for all.
	 * @return string[]
	 */
	public function option_names( $tab = null ) {
		$names = array();
		foreach ( $this->sections() as $section ) {
			if ( null === $tab || $section['tab'] === $tab ) {
				$names[] = $section['option'];
			}
		}
		return array_values( array_unique( $names ) );
	}

	/**
	 * Read a setting.
	 *
	 * @param string $section Section id.
	 * @param string $key     Field key.
	 * @return mixed
	 */
	public function get( $section, $key ) {
		$sections = $this->sections();
		$default  = $sections[ $section ]['fields'][ $key ]['default'] ?? null;
		$option   = $sections[ $section ]['option'] ?? self::OPTION;
		$stored   = $this->load( $option );
		$value    = isset( $stored[ $section ] ) && is_array( $stored[ $section ] ) && array_key_exists( $key, $stored[ $section ] ) ? $stored[ $section ][ $key ] : $default;

		/**
		 * Filter a setting at read time.
		 *
		 * @param mixed  $value   Value.
		 * @param string $section Section id.
		 * @param string $key     Field key.
		 */
		return apply_filters( 'pixkeel_setting', $value, $section, $key );
	}

	/**
	 * Load an option.
	 *
	 * @param string $option Option name.
	 * @return array
	 */
	private function load( $option ) {
		if ( ! isset( $this->values[ $option ] ) ) {
			$stored                  = get_option( $option, array() );
			$this->values[ $option ] = is_array( $stored ) ? $stored : array();
		}
		return $this->values[ $option ];
	}

	/**
	 * Sanitize every settings option on every write (forms and code alike).
	 */
	public function hook_sanitize() {
		foreach ( $this->option_names() as $option ) {
			$callback = function ( $input ) use ( $option ) {
				return $this->sanitize_option( $option, $input );
			};
			if ( ! has_filter( 'sanitize_option_' . $option ) ) {
				add_filter( 'sanitize_option_' . $option, $callback );
			}
		}
	}

	/**
	 * Save whole sections programmatically (sanitized like a form submission).
	 *
	 * @param string $section Section id.
	 * @param array  $values  Field values; fields not given keep their current value.
	 * @return bool
	 */
	public function update( $section, array $values ) {
		$sections = $this->sections();
		if ( ! isset( $sections[ $section ] ) ) {
			return false;
		}
		$option  = $sections[ $section ]['option'];
		$current = array();
		foreach ( array_keys( $sections[ $section ]['fields'] ) as $key ) {
			$current[ $key ] = $this->get( $section, $key );
		}
		// Fields not passed keep their current value (booleans are sent as 1/0).
		$merged = array_map(
			static function ( $value ) {
				return is_bool( $value ) ? (int) $value : $value;
			},
			array_merge( $current, $values )
		);
		$result = update_option( $option, array( $section => $merged ) );
		unset( $this->values[ $option ] );
		return $result;
	}

	/**
	 * Drop cached values (after an update).
	 */
	public function flush() {
		$this->values   = array();
		$this->sections = null;
	}

	/**
	 * Sanitize the submitted value of one option (register_setting callback).
	 *
	 * Only the sections listed in `__sections` are replaced, so saving one tab
	 * never clears another tab stored in the same option.
	 *
	 * @param string $option Option name.
	 * @param mixed  $input  Raw submitted value.
	 * @return array
	 */
	public function sanitize_option( $option, $input ) {
		$current = get_option( $option, array() );
		$current = is_array( $current ) ? $current : array();
		if ( ! is_array( $input ) ) {
			return $current;
		}
		// Forms list their sections; programmatic writes pass whole sections.
		$submitted = isset( $input['__sections'] ) ? array_map( 'sanitize_key', (array) $input['__sections'] ) : array_map( 'strval', array_keys( $input ) );
		foreach ( $this->sections() as $id => $section ) {
			if ( $section['option'] !== $option || ! in_array( $id, $submitted, true ) ) {
				continue;
			}
			$raw   = isset( $input[ $id ] ) && is_array( $input[ $id ] ) ? $input[ $id ] : array();
			$clean = array();
			foreach ( $section['fields'] as $key => $field ) {
				$clean[ $key ] = $this->sanitize_field( $id, $key, $field, $raw[ $key ] ?? null );
			}
			$current[ $id ] = $clean;
		}
		unset( $this->values[ $option ] );
		return $current;
	}

	/**
	 * Sanitize and validate one field.
	 *
	 * @param string $section Section id.
	 * @param string $key     Field key.
	 * @param array  $field   Field definition.
	 * @param mixed  $value   Raw value (already unslashed by options.php).
	 * @return mixed
	 */
	private function sanitize_field( $section, $key, array $field, $value ) {
		$type    = $field['type'] ?? 'text';
		$default = $field['default'] ?? '';

		if ( isset( $field['sanitize'] ) && is_callable( $field['sanitize'] ) ) {
			return call_user_func( $field['sanitize'], $value, $field );
		}

		switch ( $type ) {
			case 'bool':
				return ! empty( $value ) && '0' !== $value;

			case 'select':
				$value = is_scalar( $value ) ? (string) $value : '';
				return array_key_exists( $value, (array) ( $field['choices'] ?? array() ) ) ? $value : $default;

			case 'textarea':
				return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';

			case 'text':
			default:
				$value = is_scalar( $value ) ? trim( sanitize_text_field( (string) $value ) ) : '';
				if ( isset( $field['transform'] ) && 'upper' === $field['transform'] ) {
					$value = strtoupper( $value );
				}
				if ( '' !== $value && ! empty( $field['pattern'] ) && ! preg_match( $field['pattern'], $value ) ) {
					if ( ! function_exists( 'add_settings_error' ) ) {
						require_once ABSPATH . 'wp-admin/includes/template.php';
					}
					add_settings_error(
						'pixkeel',
						'pixkeel_invalid_' . $section . '_' . $key,
						sprintf(
							/* translators: 1: field label, 2: rejected value */
							__( '%1$s: "%2$s" is not valid and was not saved.', 'pixkeel' ),
							wp_strip_all_tags( (string) ( $field['label'] ?? $key ) ),
							$value
						)
					);
					return (string) $this->get( $section, $key );
				}
				return $value;
		}
	}
}
