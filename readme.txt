=== MoreConvert Compare for WooCommerce ===
Contributors: moreconvert
Donate link: https://moreconvert.com/donations/moreconvert-compare-for-woocommerce/
Tags: woocommerce, compare, product compare, woocommerce compare, product comparison
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 8.0
WC requires at least: 6.3
WC tested up to: 11.3
Stable tag: 2.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Instant, cache-friendly WooCommerce product comparison. The list lives in the visitor browser; only shared comparisons are stored on the server.

== Description ==

MoreConvert Compare for WooCommerce lets customers compare products side by side with zero friction: adding, removing, reordering and switching a variation happen instantly in the browser, with no cookies, no sessions and no per-visitor database writes. Full-page caches are safe by design.

= Key Features =

**Comparison Surfaces**

* **Sticky comparison bar** — full-width dock or floating bubble mode, top/bottom position, left/right alignment, drag-and-drop reordering, thumbnail or text items, live counter badge.
* **Comparison popup** — two switchable layouts: product-card **grid** (horizontal carousel) or a real **table** with frozen header and label column. Visitors can choose their preferred layout.
* **Slide-in comparison sidebar** — mirrors the comparison list with per-product variation selection, price, stock and add-to-cart. Activated automatically when any configured action opens it.
* **Quick comparison table** — compares the current product with related products on single product pages. Independent field set, optional label column, three placement modes (above/under/replace related products).
* **Comparison list page** — dedicated WordPress page or My Account "Compare" tab, injected automatically or via shortcode.

**Comparison Rules & Scope**

* Three scope modes: **Same category (ask before switching)**, **Same category only (block)**, **Any product (no restriction)**.
* **Ignored categories** — promotional/SEO categories (e.g. "Black Friday") excluded from category matching, with automatic fallback so no product becomes non-comparable.
* Configurable **maximum entries** per comparison (1–100).
* New products appended or prepended to the list.

**Variation Support**

* **Comparison unit**: each entry is a whole product (variation changeable inside the comparison) or one exact variation (compare variations of the same product with grouped column headers and automatic identical-row hiding).
* **Selection location**: inside the comparison only, on the product page only, or both.
* **Selector styles**: compact chip + popover (one line per product), single list of all combinations, or full attribute list (legacy).
* **Adding without selection**: open the variation picker first, add anyway (values stay pending), or block with a message.
* Instant client-side variation resolution under a configurable dataset limit; server-side resolution above it.
* Add to cart is strictly re-validated by the WooCommerce Cart API — the server never trusts client price or variation data.

**Visitor Preferences**

* Visitors can choose visible fields, field order (drag-and-drop or arrow buttons), layout (grid/table/default), and difference tools (only differences, highlight differences, show empty fields).
* All preferences stored in localStorage only — no cookie, no server write.
* Admin-configurable defaults; visitors can reset to defaults at any time.

**Smart Filter**

* Optional filter by any public product taxonomy (category, color, size…).
* Available in the sticky bar and the comparison toolbar.
* Hides non-matching columns and empty rows after filtering.

**Sharing**

* Share comparisons with expiring links — hashed tokens (SHA-256), rate limited, automatic daily cleanup via WP-Cron.
* Configurable link lifetime (1–365 days) and per-visitor rate limit.
* Shared lists load with a confirmation prompt before replacing the current list.
* Hidden products included in a share remain visible to the recipient (capability-based access).

**Printing**

* Print-ready comparison output with a dedicated print stylesheet.
* Print button in the bar and toolbar; optional Ctrl/Cmd+P interception while the comparison is open.

**Product Search**

* "Add a product" modal with category-scoped search, infinite scroll, and optional SKU search.
* Respects WooCommerce catalog visibility — hidden and search-excluded products are never suggested.
* Configurable results per page and sort order (title, price, date).

**Buttons & Placement**

* "Add to Compare" button on single product pages and product loops with configurable positions (before/after add-to-cart, top/bottom of card, or shortcode).
* Two button types: **Button** (AJAX) or **Link** (URL parameter, works without JavaScript).
* Icon position: left, right, icon-only, or no icon.
* Extensive styling: colors, border type/width/radius, icon size, font size — separately for single and loop contexts.
* Optional category gate: show the button only in selected categories.

**Navigation & Integration**

* Menu item with live counter badge added to selected navigation menus.
* Counter link shortcode for custom placements.
* Custom opener CSS selector for theme/builder integration.
* My Account "Compare" tab with automatic endpoint registration.
* Four shortcodes: button, counter link, comparison list, quick table.

**Visibility & Access Control**

* Hide on cart and checkout pages.
* Hide badges and links when the list is empty.
* Optional logged-in users only mode (guests see a message).

**Performance**

* Product data fetched once per product in coalesced batches, cached in the browser (localStorage with TTL) and on the server (object cache or transients).
* Configurable server cache lifetime and instant variation dataset limit.
* Asset loading can be limited to shop pages only (sticky bar disabled on non-shop pages).
* Images lazy-load with srcset.
* No cookies set by the plugin.

**Developer & Extensibility**

* Field provider architecture (`Field_Provider` interface) for custom comparison rows.
* Extensive filter and action hooks throughout.
* Template overrides via theme (`woocommerce/` directory).
* WPML string registration for all labels and messages.
* RTL support.
* WooCommerce HPOS compatible.
* PHPCS (WordPress coding standards) and ESLint configurations included.

= Privacy =

The comparison list, cached product data and visitor preferences are stored only in the visitor browser (localStorage). The server stores nothing per visitor. When a visitor clicks "Share comparison", a snapshot containing product ids, an optional user id, a hashed random token and an expiry date is stored and removed automatically after it expires. No cookies are set by the plugin.

The Appsero SDK collects telemetry only after the administrator explicitly opts in.

= External Services =

* Appsero: optional telemetry after user confirmation. https://appsero.com/privacy-policy/
* icanhazip.com: used by the Appsero SDK to determine the server public IP. https://www.cloudflare.com/privacypolicy/

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install the ZIP through WordPress.
2. Activate the plugin (WooCommerce must be active).
3. Configure buttons, table sections, comparison rules, sticky bar, sidebar, sharing and messages under **MC Compare > Settings** and **MC Compare > Text**.

== Frequently Asked Questions ==

= Does it work for guests and with caching plugins? =

Yes. The list lives in the browser (localStorage), so guests compare without cookies and cached pages never carry per-visitor state. Only "Share comparison" and "Add to cart" send a request to the server.

= Which products can be compared? =

By default, products that share a product category (with a confirmation prompt when switching categories). You can restrict comparisons to the same category only, or allow any product, under **MC Compare > Settings > Comparison Rules**. Promotional categories can be ignored for matching.

= Can customers compare variations? =

Yes. Each comparison entry can hold an exact selected variation. Price, stock, image, SKU and variation-specific fields follow the selection. You can also set the comparison unit to "One exact variation" so variations of the same product appear as separate columns. Add to cart uses the selected variation and is strictly re-validated server-side.

= Where are settings stored? =

In the `moreconvert_compare_options` option, managed by the bundled MCTOptions framework. Export and import buttons are available under **Settings > General > Data**.

= Can I limit where the assets load? =

Yes. Under **Settings > General > Performance**, you can choose to load assets on every page (sticky bar available everywhere) or only on shop, product, cart, checkout and account pages. Pages with a comparison shortcode always load the assets.

= Is the comparison data safe when I update products? =

Yes. A global catalog version is bumped whenever a product, stock, category or attribute changes. The browser detects the version change and refreshes its cached data automatically.

= Does it support hidden products? =

Hidden products (catalog visibility "hidden") never appear in the comparison catalog, product search or quick table. However, if a hidden product is included in a shared comparison link, the recipient can still see it through that link (capability-based access).

== Screenshots ==

1. **Admin Settings Page**: general options.
2. **Admin Settings Page**: button styles and positions.
3. **Admin Settings Page**: comparison table options.
4. **Admin Settings Page**: comparison rules.
5. **Admin Settings Page**: Sticky bar and Search options.
6. **Admin Settings Page**: Sidebar Options.
7. **Admin Settings Page**: Quick Table options.
8. **Admin Settings Page**: Menu and Page options.
9. **Admin Settings Page**: Sharing options.
10. **Text Customization**: Easily translate and customize all user-facing text.
11. **Frontend Sticky bar and Compare**: The comparison list lives in the visitor browser, so adding and removing products is instant and never touches the database.
12. **Frontend visitor preferences**: Preferences are stored in the visitor browser only. No cookie, no server write.
13. **Fronend Sidebar **: A slide-in panel that mirrors the comparison list.
14. **Comparison Popup Table**: Side-by-side product comparison with images, prices, and attributes.

== Changelog ==

= 2.0.0 =

* **New architecture**: client-first design — the comparison list, catalog cache and visitor preferences live entirely in the browser (localStorage). No cookies, no sessions, no per-visitor database writes. Full-page caches are safe by design.
* **New surfaces**: grid/table comparison popup with visitor layout switching, slide-in sidebar with variation selection and add-to-cart, quick related-products table on single product pages, dedicated comparison list page and My Account tab.
* **New variation system**: comparison unit (product or exact variation), three selector styles (compact chip + popover, combination list, inline attributes), selection location control (table, product page, or both), add-time variation picker modal, instant client-side resolution under a configurable dataset cap.
* **New visitor preferences modal**: choose visible fields, field order (drag-and-drop), layout and difference tools — stored locally with admin-configurable defaults.
* **New smart filter**: filter compared products by any public product taxonomy, available in the bar and toolbar.
* **New sharing**: expiring share links with hashed tokens (SHA-256 at rest), per-visitor rate limiting, automatic daily cleanup via WP-Cron, configurable lifetime, hidden-product capability access.
* **New printing**: print-ready output with dedicated stylesheet, print button and optional Ctrl/Cmd+P interception.
* **New bar features**: bubble mode (floating button), top/bottom position, collapse/restore, drag-and-drop reordering (mouse + touch + keyboard), thumbnail or text items, configurable colors.
* **New search**: "Add a product" modal with category-scoped search, infinite scroll, SKU search support, respects WooCommerce catalog visibility.
* **New menu integration**: menu item with live counter badge, counter link shortcode, custom opener CSS selector, automatic My Account endpoint.
* **New comparison rules**: three scope modes (soft/strict/any), ignored categories for promotional/SEO terms, configurable entry limit and add order.
* **New button options**: button or link type, four icon positions, separate styling for single and loop, category gate, multiple placement hooks.
* **Reliability**: modals no longer stack under the sidebar; non-blocking toasts replace blocking alerts; honest copy feedback; storage-blocked warning; confirmation before a shared list replaces the current one; cross-tab synchronization via storage events.
* **Accessibility**: WCAG-AA text contrast, screen-reader friendly counters and remove labels, table header scopes, keyboard reordering (Alt+Arrow), focus trapping in modals, Escape to close, carousel keyboard navigation, touch drag-and-drop.
* **SEO**: nofollow on link-type buttons, noindex for action/share parameter URLs with clean canonicals.
* **Security/privacy**: hidden products excluded from search and catalog payloads; rate-limited share and resolve endpoints; private cache headers on per-user REST responses; hashed share tokens; strict server-side cart validation.
* **Performance**: coalesced batch catalog requests, browser + server caching with TTL, configurable asset scope (everywhere or shop-only), lazy-loaded images with srcset, per-request invalidation guard with coalescing window.
* **Extensibility**: Field_Provider interface for custom rows, 40+ filter/action hooks, template overrides, WPML string registration, RTL support, HPOS compatibility.

= 1.0.2 =

* Fixed: fix svg-sanitize files.

= 1.0.1 =

* Fixed: enforce binary attributes for images and fonts.
* Fixed: fix option framework.

= 1.0.0 =

* Initial release.
