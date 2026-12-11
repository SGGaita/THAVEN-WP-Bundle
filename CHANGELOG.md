# Changelog

## Unreleased

- M-Pesa built in (#28, #31): STK Push gateway with Demo, Sandbox and Live modes, block and classic checkout. "Check your phone" screen with a countdown; the callback (or a status query when M-Pesa cannot reach the site) moves the order to Processing and saves the receipt code; on timeout or cancel the shopper can send the prompt again or pay another way without losing the order. Setup wizard option and Help article.
- Checkout (#26): when M-Pesa is chosen the phone must be a Kenyan mobile (07XX, 01XX, +254), in both block and classic checkout; the number is kept on the order as 2547… for the STK push. Kenyan addresses say County and Town, postcode optional, phone hint under the field.
- Hero slides: new THAVEN › Hero slides screen. Any number of slides, each with a picture-on-the-right or full-background layout, label, offer line, two buttons, WhatsApp button and colour; height presets (Compact, Medium, Tall, Full screen) or custom, separate phone height; swipe, arrows, dots, autoplay with pause (off for reduced motion).
- Home sections: [thaven_category_grid] picture cards, [thaven_product_tabs] one tab per category, [thaven_category_rows] a product row per category; matching Elementor widgets.
- Demo: three hero slides, new Home layout with the category sections, and an "Update demo Home page" button for existing installs.
- Product cards: picture slider (swipe, arrows on hover, dots) when a product has gallery pictures; demo laptops get keyboard and lid views (Demo content › Re-import adds them to an existing demo).
- Product cards: buttons stay side by side after adding to cart, with a tick on the button and a full-width "View cart" link below.
- My account: fixed the two-column layout (WooCommerce's clearfix took a grid cell), added a profile card, menu icons and a new dashboard with welcome actions, totals, latest order tracking, repairs progress, recent orders and a help strip.
- Wider layout: the default content width is now 1600px (Customizer › THAVEN › Layout, 960–1920px). Elementor containers now follow it even when Elementor Site Settings set their own width.
- Addresses page: fixed the two-column layout and styled each address as a card.
- Home: the filter bar now lines up with the tiles and products.
- Demo menus skip pages that no longer exist.

## 1.0.0 — 2026-12-10

First release of the THAVEN theme and THAVEN Core plugin.

- Classic WooCommerce theme with Customizer presets, colours, header and footer options (live preview).
- Elementor and Elementor Pro compatibility: Theme Builder locations, THAVEN Full Width template, 13 THAVEN widgets.
- Product condition grades, specifications, model and compatible models; model/part-number search with live suggestions.
- Spec filters (brand, processor, RAM, storage, condition, price) with chips and a phone filter drawer.
- WhatsApp buttons, floating chat and click statistics.
- Compare (up to 4) and wishlist (guests and customers).
- Extended warranty (+6/+12 months) carried to cart and order.
- Same-day delivery countdown; Packed and Out for delivery statuses; tracking timeline; rider field.
- Repair bookings with a diagnosis deposit paid at checkout, quotes, approvals, emails, repair board.
- Store dashboard, setup wizard (currency, payments, shipping zones, launch), demo content (57 products).
- Help Center, contextual help tabs, customer Help & FAQ, bundled documentation.
