=== Déco Store Core ===
Contributors: decostore
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 0.13.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Business logic for the Déco Store shop: landing pages, cash-on-delivery orders, offers, delivery, inventory and reports. Works with Elementor Free; Elementor Pro is never required.

== Description ==

Phase 1 (this version) is the foundation:

* Requirements check (PHP, WordPress, WooCommerce) with a clear admin notice.
* HPOS (High-Performance Order Storage) compatibility declared; orders are only ever handled through WooCommerce order objects.
* Custom capabilities (ds_manage_landing, ds_manage_offers, ds_manage_forms, ds_manage_delivery, ds_manage_inventory, ds_manage_suppliers, ds_view_costs, ds_view_reports, ds_manage_settings). Purchase costs and suppliers are administrator-only by default.
* Settings (Déco Store > Settings): initial order status (default: processing), diagnostics logging, delete-data-on-uninstall.
* Status dashboard (Déco Store > Dashboard).
* Versioned migrations, privacy-safe logging through WooCommerce logs.

Landing pages, the order form, offers, inventory and reports arrive in later versions.

Elementor: the plugin does not use Elementor at all. It never requires Elementor Pro (no Theme Builder, WooCommerce Builder, Popup Builder or Pro forms).

== Installation ==

1. Install and activate WooCommerce.
2. Upload deco-store-core.zip in Plugins > Add New > Upload Plugin, then activate.
3. Open Déco Store > Dashboard and review the status list.

== Uninstall ==

Deactivating or deleting the plugin keeps your data unless "delete data on uninstall" is ticked in Déco Store > Settings > General. Orders are WooCommerce data and are never deleted by this plugin.

== Changelog ==

= 0.13.6 =
* When a product cannot be ordered, customers still see «هذا المنتج غير متاح للطلب حالياً», and the store owner (logged in) also sees what to fix: not published, no price, variable product without a priced variation, product type not sold by the form, or sold out. The product box shows the same line.

= 0.13.5 =
* Product page (deco): the product title is centred.
* Product box: a "Motifs" line under the order form settings says whether customers see the motif lines, and if not what is missing (fewer than 2 motifs, not published yet, landing page off, not a simple product, or the chosen form has its own quantity field).

= 0.13.4 =
* Product page (deco): the trust badges (cash on delivery, delivery…) now come after the product details instead of right under the price. Existing pages move them on update, unless the owner had already placed them elsewhere (database version 7). The order can still be changed with the arrows in the product box.

= 0.13.3 =
* Wording: the multi-motif order says «موتيف» instead of «مرجع» (form, summary, error message, order line, confirmation page and the product box). Orders already placed keep their old label.

= 0.13.2 =
* Product page (deco): the "+N" on the thumbnail strip is replaced by a light down arrow over the faded last thumbnail (tap it to scroll); when the gallery is first seen, the thumbnails slide up a little and back twice to show they scroll (off when the device asks for reduced motion).

= 0.13.1 =
* Order button: it stays in its place under the form while the form is on screen (it no longer covers the fields), and is pinned to the bottom of the screen only elsewhere on the page.
* Clean-up after review, no other behaviour change: one place reads a page's motifs, one stock limit helper, gallery images loaded in one query, no new price request when only a reference is picked, duplicated CSS merged; the order check and the form agree when a form has its own quantity field.

= 0.13.0 =
* Several motifs in one order: in the landing box, section "order form", add each motif with its image and reference number (2 or more turn it on). The customer picks the first reference, then "+" adds a line per motif, each with its own quantity; picking a reference shows that motif as the main image. Choose between a drop-down list and an image grid in the same section. Price and quantity offers count the total; the order line shows the references (e.g. 0176 × 1، 432 × 2) and so does the confirmation page.
* Fix: the main product image could stay empty when the page script did not run (the discount badge made every image hide). Images that fail to load now fall back to the original file.

= 0.12.5 =
* Product page (deco): the thumbnail strip ends level with the main image and scrolls; the last visible thumbnail shows "+N" for the images still below.
* Product details are no longer tabs: description, specifications and reviews follow each other with plain headings (saved pages keep working).
* Order form: field names inside grey fields (labels kept for screen readers), the "cash on delivery" note under the button is gone, summary amounts on the left, each in its own run so Arabic reads in order.
* Fix: near the end of a page the pinned order button could flicker between pinned and in place (and refuse taps); the page now keeps the same height either way.

= 0.12.4 =
* JavaScript clean-up, no behaviour change: ESLint (recommended rules) now reports no problem; the REST URL helper exists once (forms.js) and order.js reuses it.

= 0.12.3 =
* Code clean-up, no behaviour change: unused import and method removed, CSS of the retired order buttons removed, the retired "sticky bar" setting is no longer stored.

= 0.12.2 =
* Fix: a sales page saved with an older template and switched to «ديكو» showed the description (and the reviews / plain specifications) twice: once in its own section and again in the details tabs. When the tabs are shown, those sections are no longer repeated; their data is kept, so switching back shows them again.

= 0.12.1 =
* Fix: on sites with plain permalinks (?p=123) the order form showed «هذا المنتج غير متاح للطلب حالياً» and communes never loaded, because query parameters were appended to a REST base that already holds ?rest_route=. URLs are now built correctly for both permalink styles.

= 0.12.0 =
* New default product page template «ديكو» from the owner's design: gallery with thumbnails, arrows and swipe; sale badge and «وفّر» computed from the real regular and sale prices; features from the short description; real rating; trust row; details in tabs (description, specifications, reviews). Products already set up keep their template.
* Quantity − / + buttons; round WhatsApp button beside the pinned order button (number from the theme's Customizer, filter ds_core_whatsapp_number).
* Neutral light surfaces instead of cream.

= 0.11.0 =
* New palette (with theme 0.4.0): the order button is Orange Zest with dark text; fallbacks follow the new theme tokens. Storefront polish: touch behaviour, steady price digits, address autofill.

= 0.10.2 =
* Clearer order-form messages: a sold-out product (stock status or the owner's "unavailable" setting) now says «نفدت الكمية» and the form is stopped; a rate limit no longer reads as "product unavailable". Settings > Status lists published products customers cannot order.

= 0.10.1 =
* Legal pages: a line under the order button («by ordering you accept the terms of sale and the privacy policy») linking both pages, shown once they are published; the theme (0.3.4) links every published legal page in the footer.

= 0.10.0 =
* Legal pages (privacy, terms, returns, delivery, contact) generated from business details the owner enters; a page with missing fields cannot be published. Tracking: Facebook Pixel and TikTok Pixel with server-side Purchase events (Conversions API / Events API), a consent bar, hashed customer data, background sending with retries. Open Graph tags on sales pages. Orders no longer keep WooCommerce's raw visitor IP and browser (only the keyed hash).

= 0.9.2 =
* One order button per page: the order form's «اطلب الآن» button stays pinned to the bottom of the screen and settles under the form when the customer reaches it. The hero button, the separate sticky bar and the «اطلب الآن» band sections are retired (saved bands are kept but no longer shown). Migration 6 renames forms still using the old default label «تأكيد الطلب».

= 0.9.1 =
* Prices read correctly in Arabic: amounts such as 6 500 no longer show as "500 6" and never split across lines (number kept left-to-right with no-break spaces). Algerian dinar shown as "دج" (filter ds_core_currency_symbol). Spreadsheet exports stay clean.

= 0.9.0 =
* Hardening & performance (Phase 9): client address source setting for rate limits behind Cloudflare or a host proxy; rate limits on the token and quote endpoints; WordPress privacy exporter/eraser for Déco Store order data and suggested privacy-policy text; blank index.php in every folder. Landing pages no longer load jQuery, WooCommerce single-product scripts, block or Elementor styles (LCP 3.6 s → 1.6 s on a throttled phone); page images loaded in one query; small options autoloaded (migration 5). Verified on MariaDB 10.11.

= 0.8.1 =
* French administration: complete French translation of every Déco Store screen (languages/deco-store-core-fr_FR.po/.mo). Each staff member picks French or Arabic in their WordPress profile; customers always see the Arabic storefront. The "site is not RTL" checks now look at the site language, not the staff member's admin language. List separators follow the admin language.

= 0.8.0 =
* Reports & dashboard (Phase 8): reports screen with period presets and comparison (sales, offers, delivery by wilaya, stock and purchases, margin for cost-capable users), accessible single-series charts with data tables, CSV per table, figures built from WooCommerce orders with a 10-minute cache dropped on any order change; dashboard with today's orders and revenue, orders awaiting confirmation, latest orders and quick links; landing template stored on each new order.

= 0.7.0 =
* Inventory & suppliers (Phase 7): availability per product/variation (in stock, from supplier after the order, unavailable) applied to WooCommerce's own stock answers, stock movement ledger with CSV export and reconciliation report, low-stock list, supplier-sourced order lines queue, private supplier records, purchases with full or partial receipt into stock, purchase cost (manual, last purchase or weighted average) snapshotted on every order line, cost protection (capability, REST/export stripping, write guard at the metadata layer).

= 0.6.0 =
* Landing pages (Phase 6): every product page becomes a landing page built from WooCommerce data (store setting + per-product switch), 4 templates (longform, standard, promo, premium), 17 section types, offer cards with server-computed savings, sticky order bar, product-screen editor with draft, signed preview, publish and rollback.

= 0.5.0 =
* Orders (Phase 5): order form widget ([ds_order_form]) with live server-side price summary, submission pipeline (signed token, honeypot, rate limit, idempotency, server validation and pricing), real WooCommerce cash-on-delivery orders with price/delivery/form snapshots, confirmation page, order screen box and list column, duplicate flag. Works with HPOS and legacy order storage.
* WooCommerce REST responses no longer include Déco Store internal meta.

= 0.4.0 =
* Offers (Phase 4): server-side pricing engine (quantity tiers, bundles, free gifts, custom rules with a closed vocabulary), offers editor, "who wins and why" price simulator, overlap warnings, settings for gifts per order and a minimum-price guard.
* Every price is computed on the server from WooCommerce prices; the browser never supplies a price.

= 0.3.0 =
* Form builder (Phase 3): forms as private records, builder with arrow reordering, 14 field types, conditional visibility rules, a default form (name, phone, wilaya, commune, delivery method, office, address, note), duplicate / set default / delete.
* Server-side validation of every submission (hidden fields are discarded), dependent wilaya > commune > office lists through public read-only REST routes, phone rule setting (generic or Algerian mobile preset).

= 0.2.0 =
* Delivery (Phase 2): wilayas and communes (CSV import from the owner's approved source, nothing pre-loaded), delivery methods (home, delivery office), rates per wilaya with commune overrides and a default, explicit "not served" areas, free-delivery threshold, pickup points, price preview, WooCommerce shipping method "Déco Store — Delivery" and one-click shipping zone setup.
* Every import shows a dry run first; the confirmed import applies exactly the previewed rows.

= 0.1.0 =
* Foundation: requirements, HPOS declaration, capabilities, settings, migrations, logger, status dashboard.
