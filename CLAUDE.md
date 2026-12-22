# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

PixKeel is a free WordPress plugin (Meta Pixel, GA4, Google Ads tag, optional WooCommerce events). It is browser-only: no server-side requests. The commercial add-on lives next to it in `../pixkeel-pro` (separate git repo) and extends this plugin only through its public hooks.

## Commands

There is no build step, package manager, linter config or test suite in this repo; PHP, JS and CSS are shipped as written.

```bash
# Syntax checks
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
node --check assets/js/pixkeel.js

# Regenerate the translation template after changing strings
wp i18n make-pot . languages/pixkeel.pot --domain=pixkeel
```

The nearest automated tests are PixKeel Pro's, which run against this plugin inside a real WordPress install with WooCommerce, EDD and CartFlows active:

```bash
cd ../pixkeel-pro
php tests/run.php              # all suites
php tests/run.php <filter>     # suites matching a name
```

They load the surrounding `wp-load.php`; set `PIXKEEL_PRO_WP_LOAD=/path/to/wp-load.php` to use another install (this tree had no `wp-config.php` when this file was written).

## Architecture

### Boot order

`pixkeel.php` → `PixKeel::boot` on `plugins_loaded` priority 5 → `pixkeel_loaded` fires → integrations register on `init` priority 0 (`pixkeel_register_integrations`), then `PixKeel_Settings::hook_sanitize()`. Settings sections must therefore be added before `init`. `pixkeel()` is the service container (`settings()`, `registry()`, `collector()`).

The autoloader maps `PixKeel_Foo_Bar` to `class-pixkeel-foo-bar.php` in `includes/` or its listed subfolders; a new subfolder must be added to `PixKeel_Autoloader::$dirs`. `PixKeel_Pro*` names are skipped on purpose.

### Event pipeline (PHP → browser)

1. Sources add generic `PixKeel_Event`s (canonical Meta-style names, normalized `commerce` data) to `PixKeel_Collector` on `pixkeel_collect_events`. `PixKeel_Woocommerce` is the built-in source; PageView is added by the collector.
2. `PixKeel_Collector::prepare()` filters each event and has every active `PixKeel_Integration` translate it into `$event->platforms[slug]` (`name`, `params`, `ids`, extras). Names come from `PixKeel_Event_Names` (`false` = not sent to that platform; a missing entry = canonical name unchanged). Events no integration accepts are dropped.
3. `PixKeel_Frontend::attach_config()` prints it all as `window.pixkeelConfig` in `wp_footer` priority 5, late enough to include products registered while the page body rendered.
4. `assets/js/pixkeel.js` loads each platform script once consent allows, and fires the payloads.

Static events fire on page load. Dynamic events are bound by a JS trigger: for AddToCart, the page event only declares the trigger and which platforms may receive it, while the per-product payloads sit in the collector's *catalog* and are looked up by product/variation ID at click time and scaled by quantity.

A platform has two halves that share a slug: a `PixKeel_Integration` subclass in PHP and a `Platforms` entry / `PixKeel.registerPlatform()` in JS. Adding one also needs a settings section (by default the section ID is the slug) and event name mappings.

### Behaviour that is easy to break

- **Purchase fires once per order**: `purchase_event()` writes the `_pixkeel_purchase_tracked` order meta as it creates the event, so building the collector on an order-received page consumes that purchase. `uninstall.php` keeps this meta deliberately.
- **GA4 page_view** is sent by `gtag('config')`; the PageView payload is marked `configOnly` so JS does not send it again.
- **Google Ads** only receives Purchase, and only when a conversion label is set.
- **Consent**: Meta and Google Ads need `marketing`, GA4 needs `statistics` (WP Consent API). `boot()` in JS re-runs on consent change and tracks fired events per event and platform, so it must stay idempotent. The `<noscript>` fallback is not printed while consent is required.
- **Order access**: `received_order()` re-checks the order key or customer; keep that check when touching the thank-you page.

### Settings

Sections and fields are declared as data in `PixKeel_Settings::builtin()`; admin rendering, defaults and sanitization all derive from that definition, so a normal new setting needs only a field there. Everything is stored in the `pixkeel_settings` option as `[section][field]`, unless a section sets its own `option`.

Sanitization runs through `sanitize_option_*` on every write, including direct `update_option()`. Only submitted sections are replaced (forms list theirs in `__sections`), but within a submitted section missing fields are reset (a missing bool becomes false). Use `settings()->update()` for partial writes.

## Conventions

- The hooks and the `window.PixKeel` JS API are a public contract used by PixKeel Pro and third parties. Document changes in `docs/HOOKS.md`, and check `../pixkeel-pro` for usages before changing a hook, a public method or a payload shape.
- `pixkeel.js` is dependency-free, ES5-style browser code with no transpiling; keep it that way.
- Minimum versions: PHP 7.4, WordPress 6.2, WooCommerce 7.0. WooCommerce is optional, and order access must stay HPOS-compatible (use the `WC_Order` API, not post meta).
- On release, keep the version in sync in the `pixkeel.php` header, `PIXKEEL_VERSION`, and `readme.txt` (`Stable tag`, changelog).
- `readme.txt` is the WordPress.org listing. Its "External services" section must describe every third-party request and the data sent, so update it when tracking changes. The free plugin contains no locked features.
