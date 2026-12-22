# PixKeel

Free WordPress plugin that adds the Meta Pixel, Google Analytics 4 and a Google Ads conversion tag, with the standard WooCommerce events. It works in the browser only and makes no server-side requests.

The WordPress.org listing is [readme.txt](readme.txt). The public PHP hooks and JavaScript API are documented in [docs/HOOKS.md](docs/HOOKS.md).

## Requirements

- PHP 7.4+
- WordPress 6.2+
- WooCommerce 7.0+ (optional)

## Development setup

There is no build step and there are no dependencies to install. Clone into the plugins folder of a WordPress site and activate it:

```bash
cd wp-content/plugins
git clone git@github.com:omexer/pixkeel.git
wp plugin activate pixkeel
```

Check syntax before committing:

```bash
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
node --check assets/js/pixkeel.js
```

After changing translatable strings:

```bash
wp i18n make-pot . languages/pixkeel.pot --domain=pixkeel
```

`.distignore` lists the files left out of the release zip.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
