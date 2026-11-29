=== MoreConvert Compare for WooCommerce ===
Contributors: moreconvert
Donate link: https://moreconvert.com/donations/moreconvert-compare-for-woocommerce/
Tags: woocommerce, compare, product compare, woocommerce compare, product comparison
Requires at least: 6.7
Tested up to: 7.0
Requires PHP: 8.0
WC requires at least: 6.3
WC tested up to: 11.3
Stable tag: 2.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Instant, cache-friendly WooCommerce product comparison. The list lives in the visitor browser; only shared comparisons are stored on the server.

== Description ==
MoreConvert Compare for WooCommerce lets customers compare products side by side with zero friction:
adding, removing, reordering and switching a variation happen instantly in the browser, with no
cookies, no sessions and no per-visitor database writes. Full-page caches are safe by design.

= Key features =
* Sticky comparison bar (full-width dock or floating bubble) with live counters.
* Comparison popup with two layouts: product-card grid or a real table with frozen header/label column.
* Slide-in comparison sidebar with per-product variation selection and add to cart.
* Quick comparison table with related products on single product pages.
* Visitor preferences: choose visible fields, their order, layout and difference tools — stored locally.
* Smart filter by any public product taxonomy (category, color, size…).
* Comparison rules: same category (ask), same category only, or any product; ignored categories.
* Exact variation selection per column; add to cart is strictly re-validated by the WooCommerce Cart API.
* Share comparisons with expiring links (hashed tokens, rate limited, automatic cleanup).
* Print-ready comparison output.
* My Account "Compare" tab, menu item with counter, and shortcodes for buttons, counter link, list and quick table.
* Category-scoped product search with SKU support; hidden products are never suggested.
* Translation-ready, WPML string registration, RTL support, WooCommerce HPOS compatible.

= Performance =
Product data is fetched once per product in coalesced batches and cached in the browser and on the
server (object cache or transients). Asset loading can be limited to shop pages. Images lazy-load with srcset.

== Privacy ==
The comparison list, cached product data and visitor preferences are stored only in the visitor browser
(localStorage). The server stores nothing per visitor. When a visitor clicks "Share comparison", a
snapshot containing product ids, an optional user id, a hashed random token and an expiry date is stored
and removed automatically after it expires. No cookies are set by the plugin.
The Appsero SDK collects telemetry only after the administrator explicitly opts in.

== External Services ==
* Appsero: optional telemetry after user confirmation. https://appsero.com/privacy-policy/
* icanhazip.com: used by the Appsero SDK to determine the server public IP. https://www.cloudflare.com/privacypolicy/

== Installation ==
1. Upload the plugin folder to /wp-content/plugins/ or install the ZIP through WordPress.
2. Activate the plugin (WooCommerce must be active).
3. Configure buttons, table sections, comparison rules and messages under MC Compare > Settings and MC Compare > Text.

== Frequently Asked Questions ==
= Does it work for guests and with caching plugins? =
Yes. The list lives in the browser, so guests compare without cookies and cached pages never carry
per-visitor state. Only "Share" and "Add to cart" talk to the server.
= Which products can be compared? =
By default, products that share a product category. You can restrict comparisons to the same category
or allow any product under MC Compare > Settings > Comparison Rules.
= Can customers compare variations? =
The comparison unit is the parent product, but each column can hold an exact selected variation.
Price, stock, image, SKU and variation-specific fields follow the selection, and add to cart uses that variation.
= Where are settings stored? =
In the moreconvert_compare_options option, managed by the bundled MCTOptions framework.

== Changelog ==
= 5.0.0 =
* New client-first architecture: list, catalog cache and visitor preferences live in the browser; no cookies, no per-visitor tables.
* New: grid/table layouts, slide-in sidebar, quick related-products table, visitor preferences modal, smart taxonomy filter, print, expiring share links.
* New: My Account Compare tab (works immediately after activation), menu counter, four shortcodes.
* New: option to limit asset loading to shop pages; lazy-loaded images with srcset.
* Reliability: fixed a catalog-cache crash affecting heavy browsers; modals no longer stack under the sidebar; non-blocking toasts replace blocking alerts; honest copy feedback; storage-blocked warning; confirmation before a shared list replaces the current one.
* Accessibility: WCAG-AA text contrast, screen-reader friendly counters and remove labels, table header scopes, keyboard reordering and touch drag-and-drop.
* SEO: nofollow on link-type buttons, noindex for action/share parameter URLs with clean canonicals.
* Security/privacy: hidden products excluded from search and catalog payloads; scoped JSON uploads; per-client rate limits with proxy support; private cache headers on per-user REST responses.
