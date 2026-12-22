# PixKeel extension API

PixKeel is built so that other plugins (such as PixKeel Pro) can add integrations, events, settings and browser behaviour without changing PixKeel's code.

## Detecting PixKeel

```php
add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'PixKeel' ) || ! defined( 'PIXKEEL_VERSION' ) || version_compare( PIXKEEL_VERSION, '1.0.0', '<' ) ) {
		return; // PixKeel missing or too old.
	}
	// Hook in here (pixkeel_loaded has already fired at priority 5).
}, 20 );
```

Constants: `PIXKEEL_VERSION`, `PIXKEEL_FILE`, `PIXKEEL_PATH`, `PIXKEEL_URL`, `PIXKEEL_BASENAME`.
Main instance: `pixkeel()` / `PixKeel::instance()`. Services: `pixkeel()->settings()`, `pixkeel()->registry()`, `pixkeel()->collector()`.

## PHP actions

| Hook | Arguments | When |
|---|---|---|
| `pixkeel_loaded` | `PixKeel $plugin` | After PixKeel registered its hooks (`plugins_loaded`, priority 5). |
| `pixkeel_register_integrations` | `PixKeel_Registry $registry` | On `init`. Call `$registry->register( new My_Integration() )` (same slug replaces a built-in one) or `->unregister( 'meta' )`. |
| `pixkeel_collect_events` | `PixKeel_Collector $collector` | While building the page events. Call `$collector->add( PixKeel_Event )` or `->add_catalog( $group, $id, PixKeel_Event )` for per-item events picked at click time. |
| `pixkeel_event_translated` | `PixKeel_Event $event` | After an event was translated for every integration (`$event->platforms` is filled). |
| `pixkeel_admin_tab_{tab}` | — | Inside the settings page, after the tab's settings form. |

## PHP filters

| Hook | Arguments | Purpose |
|---|---|---|
| `pixkeel_event` | `PixKeel_Event $event` | Change or drop (return non-event) any event before translation. |
| `pixkeel_event_params` | `array $params, PixKeel_Event $event` | Generic params. |
| `pixkeel_standard_params` | `array $params` | Params added to PageView and WooCommerce events. |
| `pixkeel_event_names` | `array $names` | Canonical name → `[ slug => platform name or false ]`. |
| `pixkeel_event_payload` | `array $payload, PixKeel_Event $event, PixKeel_Integration $integration` | Final browser payload of one integration (`name`, `params`, `ids`, …). Return a non-array to drop it. |
| `pixkeel_integration_allows_event` | `bool $allowed, PixKeel_Event, PixKeel_Integration` | Per-integration gate. |
| `pixkeel_integration_active` | `bool $active, PixKeel_Integration` | Whether an integration outputs anything on this request. |
| `pixkeel_integration_browser_options` | `array $options, PixKeel_Integration` | Options passed to the browser platform. |
| `pixkeel_{slug}_ids` | `string[] $ids, PixKeel_Integration` | Extra IDs (e.g. a second pixel). |
| `pixkeel_item_id` | `string $id, array $item, PixKeel_Integration` | Content ID of a product. |
| `pixkeel_google_ads_labels` | `string[] $labels, PixKeel_Event` | Google Ads `send_to` conversion labels. |
| `pixkeel_browser_config` | `array $config` | The full `window.pixkeelConfig`. |
| `pixkeel_should_track` | `bool $track` | Suppress all front-end output. |
| `pixkeel_consent_required` | `bool $required, string $mode` | Whether pixels wait for consent. |
| `pixkeel_settings_sections` | `array $sections` | Add settings sections (see below). |
| `pixkeel_setting` | `mixed $value, string $section, string $key` | Read-time override of a setting. |
| `pixkeel_admin_tabs` | `array $tabs` | Add settings tabs (`id => label`). Each tab is an item under PixKeel in the admin menu; add the filter before `admin_menu`. |
| `pixkeel_admin_capability` | `string $capability` | Capability for the settings page (default `manage_options`). |
| `pixkeel_upgrade_url` | `string $url` | "Upgrade to Pro" link; `''` hides it. |
| `pixkeel_woo_event_enabled` | `bool $enabled, string $key` | Switch WooCommerce events (`view_content`, `add_to_cart`, `initiate_checkout`, `purchase`). |
| `pixkeel_woo_item` | `array $item, WC_Product $product` | Normalized product item. |
| `pixkeel_woo_purchase_event` | `PixKeel_Event|null $event, WC_Order $order` | Purchase event; return null to drop it. |
| `pixkeel_woo_purchase_once` | `bool $once, WC_Order $order` | Print the Purchase only once per order (default true). |
| `pixkeel_woo_received_order_id` | `int $order_id` | Order of the order-received page. |
| `pixkeel_woo_max_variations` | `int $max` | Variations registered per variable product (default 50). |

### Settings sections

```php
add_filter( 'pixkeel_settings_sections', function ( $sections ) {
	$sections['my_section'] = array(
		'tab'    => 'my_tab',          // Must exist in pixkeel_admin_tabs.
		'title'  => 'My section',
		'option' => 'my_plugin_settings', // Optional: own option (default pixkeel_settings).
		'fields' => array(
			'token' => array( 'type' => 'text', 'default' => '', 'label' => 'Token', 'pattern' => '/^[A-Za-z0-9]+$/' ),
			'on'    => array( 'type' => 'bool', 'default' => false, 'label' => 'Enable' ),
			'mode'  => array( 'type' => 'select', 'default' => 'a', 'label' => 'Mode', 'choices' => array( 'a' => 'A', 'b' => 'B' ) ),
			'raw'   => array( 'type' => 'text', 'default' => '', 'sanitize' => 'my_sanitizer' ),
		),
	);
	return $sections;
} );
// Read: pixkeel()->settings()->get( 'my_section', 'token' ).
// Write: pixkeel()->settings()->update( 'my_section', array( 'on' => true ) ).
```

Add sections before `init` (for example on `pixkeel_loaded`): PixKeel hooks the sanitizer of every settings option on `init`.

### Integrations

Extend `PixKeel_Integration` and implement `slug()`, `label()`, `enabled()`, `ids()` and `params( PixKeel_Event $event, $name )`. Optional: `consent_category()`, `browser_options()`, `extra()`, `head_markup()`, `noscript()`. A browser platform with the same slug must be registered in JavaScript.

## JavaScript API (`window.PixKeel`)

Enqueue your script with the dependency `pixkeel` (in the footer). It runs before PixKeel initializes on `DOMContentLoaded`.

| Method | Purpose |
|---|---|
| `registerPlatform( slug, { load( options ), fire( payload, eventID, event ) } )` | Browser side of an integration. |
| `registerTrigger( type, function ( event, trigger, api ) {} )` | Bind dynamic events whose `trigger.type` matches. |
| `addFilter( name, fn, priority )` / `applyFilters` | Filters: `consent( granted, slug, category )`, `event( event, extra, only )`, `payload( payload, slug, event, eventID )`, `metaUserData( data, options )`, `ga4Config( config, id, options )`, `googleAdsConfig( config, id, options )`, `scaleParams( params, original, qty )`. |
| `addAction( name, fn, priority )` / `doAction` | Actions: `init( api )`, `ready( api )`, `gtagInit( gtag )`, `platformLoaded( slug, options )`, `fired( slug, payload, event, eventID )`. |
| `fire( event, extra, only )`, `fireKey( key, extra )`, `fireCatalog( group, id, gate, qty )` | Fire events. |
| `consentChanged()` | Re-check consent and fire waiting events. |
| `consentGiven( slug )`, `isLoaded( slug )`, `loadScript( src, attrs )`, `utils` | Helpers. |

A `pixkeel:event` DOM event is dispatched on `window` after every event.
