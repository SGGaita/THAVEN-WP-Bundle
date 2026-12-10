# THAVEN: WooCommerce template for electronics stores

**THAVEN** by [Ascension Dynamics](https://ascensiondynamics.co/) is a WordPress + WooCommerce template for stores that sell new and ex-UK laptops, spare parts and accessories, and offer repairs. It is compatible with **Elementor** and **Elementor Pro**.

| Part | Folder | What it does |
|---|---|---|
| THAVEN theme | `themes/thaven` | Classic theme: search-first header, shop and product layouts, Customizer presets and colours (live preview), Elementor Theme Builder locations, THAVEN Full Width template. |
| THAVEN Core | `plugins/thaven-core` | Condition grades, specs, compatible models, model/part-number search, spec filters, WhatsApp ordering, compare, wishlist, extended warranty, same-day countdown, order tracking (Packed / Out for delivery), repair bookings with deposit, repair board, store dashboard, setup wizard, demo content (57 products), 13 Elementor widgets, Help Center, contextual help tabs, customer Help & FAQ and documentation. |

This repository is the site's `wp-content` folder; only the THAVEN theme and plugin are tracked.

## Install

1. WooCommerce 8.0+ on WordPress 6.6+ with PHP 7.4+.
2. Upload `thaven.zip` (Appearance › Themes) and `thaven-core.zip` (Plugins), activate both.
3. Follow **THAVEN › Setup wizard**, optionally import the demo.
4. Optional: install Elementor.

Help for store staff is built in (**THAVEN › Help**, and the Help tab on THAVEN screens). Full documentation: `plugins/thaven-core/docs/index.html` (linked from the Help Center).

## Develop

```bash
composer install                     # PHPCS (WordPress standards) + PHPUnit
vendor/bin/phpcs -n                  # coding standards
node tests/bin/check-js.mjs          # JS syntax
bash tests/bin/install-wp-tests.sh --sqlite 7.0
THAVEN_WC_DIR=/path/to/woocommerce WP_TESTS_DIR=/tmp/wordpress-tests-lib vendor/bin/phpunit
npm install && npm run env:start     # wp-env with the demo imported
npm run test:e2e                     # Playwright
bash tests/bin/build-zips.sh         # dist/thaven.zip and dist/thaven-core.zip
```

Developer notes: [docs/developer](docs/developer/README.md).

## License

GPL-2.0-or-later. © 2026 Ascension Dynamics.
