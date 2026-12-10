# THAVEN developer notes

## Layout

```
themes/thaven/            classic theme (no WooCommerce template overrides; hooks + CSS)
  inc/setup.php           supports, menus, sidebars, assets
  inc/customizer.php      presets, colours (CSS variables), header/footer/layout options
  inc/woocommerce.php     wrappers, shop sidebar with filters, columns, cart fragment
  inc/elementor.php       Theme Builder locations, Elementor defaults
plugins/thaven-core/
  includes/               store features (one class each), REST (thaven/v1), shortcodes
  includes/elementor/     widgets: each wraps a shortcode
  includes/help/          Help Center and customer FAQ articles
  admin/                  menu, dashboard, repair board, setup wizard, demo importer
  templates/              overridable in your-theme/thaven-core/
  demo/                   products.json + images
  docs/index.html         user documentation
```

## Conventions

- Prefixes: `thaven_` / `Thaven_`, meta `_th_`, repair meta `_th_r_`, CSS `.th-`, REST `thaven/v1`.
- Text domains: `thaven` (theme), `thaven-core` (plugin). PHP 7.4+, no build step (plain JS/CSS).
- Shortcodes are the building blocks; Elementor widgets wrap them.
- Colours are CSS variables `--th-primary`, `--th-band`, `--th-wa`, `--th-accent`.
- Update Help articles (`includes/help/*.php`) and `docs/index.html` when behaviour or screens change.

## Hooks

See the Developers section of `plugins/thaven-core/docs/index.html`.

## Tests

- PHPUnit (`tests/phpunit`): helpers, search, warranty, delivery, compare, wishlist, orders, repairs, shortcodes, help, settings, demo import/remove.
- Playwright (`tests/e2e`): storefront journeys and admin screens; `tests/e2e/setup.php` prepares a site.
