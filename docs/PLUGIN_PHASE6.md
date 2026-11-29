# Phase 6 — Landing pages (plugin v0.6.0)

## What it does
- **Every product page is a landing page** (owner decision): store setting *Settings > صفحات الهبوط* (on by default) + a per-product switch (follow the store / on / off). Off = the normal WooCommerce product page.
- A product with no setup gets the **longform** template built from its WooCommerce data only: title, price, main image, description, gallery, attributes/dimensions, real reviews, the order form, and trust badges from the real settings (cash on delivery + the delivery methods that are switched on). **No marketing text is invented**: content sections (pain points, benefits, before/after, steps, FAQ, delivery text, images, videos) stay hidden until the owner fills them.
- **4 templates**, defined as data (`TemplateRegistry`) + CSS:
  - `longform`: the approved prototype; phone-width column, order form near the top.
  - `standard`: two columns on desktop.
  - `promo`: offers right after the hero, bigger cards.
  - `premium`: full-width image, more space, subtle offers.

  Every template can show every section, so switching template never loses content.
- **17 section types**: hero, reviews (real only), order form, offers, pain points, benefits, specifications (WooCommerce attributes + extra rows), before/after, "order now" band, steps, trust badges, FAQ, description, gallery, full-width image (for creatives made in other tools), video (YouTube without cookies / Vimeo), delivery info.
- **Offer cards**: for each offer the customer may pick, the server computes the saving at the quantity the offer needs (real pricing engine) and marks **"الأكثر توفيراً"** on the best one. Picking a card sets the needed quantity; the order total is still recomputed when the order is sent.
- **Page behaviour**:
  - a sticky "اطلب الآن — الدفع عند الاستلام" bar, hidden at the top and while the form is on screen; tapping it scrolls to the form and focuses the first field,
  - "order now" bands and offer links scroll to the form,
  - back-to-top button,
  - FAQ that works without JavaScript.
- **SEO**:
  - one `<h1>` (hidden if the hero is hidden),
  - WooCommerce product JSON-LD kept, canonical = product link,
  - optional SEO title/description (ignored when Yoast or Rank Math is active).
- **Safety**:
  - a stored page that no longer validates falls back to the normal product page (never blank), with a notice for staff only,
  - all owner text escaped; images need alt text; video URLs restricted to YouTube/Vimeo (https),
  - assets only on landing pages,
  - `_ds_lp_*` meta removed from WooCommerce REST responses.

## Editor (product screen, box "Déco Store — صفحة الهبوط")
- **Status and checklist**: status (WooCommerce page / automatic page / published / unpublished changes) and checklist (price, image, form, delivery method, available).
- **Switch and template**: the per-product switch and the template choice (cards).
- **Sections**: show/hide, move with arrow buttons (keyboard and touch), add, remove (the order form cannot be hidden or removed), and edit each one. The editor handles repeaters and images from the WordPress media library (alt text pre-filled from the library).
- **Order form, call to action and offers**: form choice, button text, sticky bar on/off, preselected offer.
- **SEO**: title and description.
- **Draft → preview → publish → rollback**:
  - saving the product (or "حفظ كمسودة") saves a **draft**; visitors keep seeing the published page,
  - "معاينة المسودة" opens a signed link valid 2 h for its author only; it shows a banner, is `noindex` and the form cannot send,
  - "نشر" publishes; the page that was live is kept, and "استرجاع" puts it back,
  - invalid input (e.g. a video from another site, an image without alt text): nothing is saved, the reasons are listed in Arabic and the typed values stay in the editor.
- **Permissions**: `ds_manage_landing` + the right to edit the product (administrator and shop manager by default), with a nonce.

## Decisions to confirm
1. Every product uses the landing page by default; each product can opt out.
2. Without owner content, a page shows only WooCommerce data and real settings (nothing invented).
3. The form's position is simply where the "order form" section sits in the list.
4. Not done in this phase:
   - a pop-up (modal) form mode,
   - swatches for variations (a drop-down for now),
   - HTML fragment caching (Phase 9; prices stay live).

## Files
- **New**:
  - `src/Landing/{SectionTypes,TemplateRegistry,LandingConfig,PreviewToken,Repository,ViewModel,SectionRenderer,Router,Module}.php`,
  - `src/Offers/DisplayProvider.php`, `src/Admin/ProductLandingBox.php`,
  - `templates/landing.php`, `assets/landing.css`, `assets/landing.js`, `assets/landing-admin.js`.
- **Changed**:
  - `Orders/OrderWidget` (offer cards, product line, preselect, preview mode) and `assets/order.js` (nothing sent in preview; the card sets the quantity),
  - `forms.css` (cards; button style no longer overridden by the parent theme's reset),
  - settings tab, `uninstall.php` (removes `_ds_lp_*`).

## Tests
- **PHPUnit**: 273 tests (20 new: config validation and idempotence, order form always present, unknown/duplicate sections, alt text, video hosts incl. injection attempts, limits, safe ids, template switch keeping content, preview token: expiry/other product/other user/visitor/forged).
- **Integration `landing-integration.php`** (28 checks):
  - default page, one h1, JSON-LD, canonical, empty sections hidden,
  - store setting and per-product switch,
  - draft not visible until published, escaping of owner text, the 4 templates,
  - rollback, invalid config → WooCommerce page,
  - preview tokens, no `_ds_` meta in WooCommerce REST.
- **Browser `landing-ui.js`** (22 checks):
  - phone: no overflow, axe clean,
  - sticky bar hidden/shown/hidden, scroll and focus to the form,
  - best-saving card, the card sets the quantity, server summary 9600,
  - **order placed from the landing page** (10 000 with delivery),
  - 4 templates × phone/desktop: one h1, no overflow, axe clean,
  - no JS errors.
- **Browser `landing-admin-ui.js`** (23 checks):
  - editing: add a benefit, reorder, image from the media library with alt,
  - draft hidden from visitors, preview with banner and disabled form,
  - publish, bad video refused with the typed value kept, template switch keeps content, rollback,
  - shop manager allowed, subscriber blocked, forged request without nonce ignored.
- **With Elementor deactivated**: `landing-integration.php` and `landing-ui.js` pass (the landing page does not use Elementor).
- **Uninstall** (`uninstall-data-check.php`): removes `_ds_lp_*` meta and keeps products.
- **Re-run**: all suites of phases 1–5 pass. The theme suite (44 checks, with and without Elementor) also passes; it now runs with `landing-toggle.php off`, because it checks WooCommerce's own product page (still used when a product's landing page is switched off).
