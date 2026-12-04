# Phase 9 — Hardening & launch (plugin v0.9.0, theme v0.3.2)

The owner's launch guide (French: cache settings, staging acceptance script, go-live checklist, backup and rollback) is `docs/LANCEMENT.md`.

## 1. Security review
**Scope**:
- every entry point: 5 public REST routes, 7 admin screens with POST handlers, 2 `admin-post` CSV downloads, settings through `options.php`, product and order screen hooks, confirmation page, landing preview;
- every `phpcs:ignore` on a WordPress security rule;
- direct file access; personal data.

**Confirmed by review and tests**:
- admin writes: capability + nonce on every action, no `nopriv` admin action;
- input: read through `wp_unslash` + sanitisers or schema normalisers (`FormSchema`, `OfferSchema`, `LandingConfig`, `SupplierRepository::normalize`, `PurchaseService::validate`);
- output escaped; SQL through `$wpdb->prepare` (table names are fixed constants);
- prices computed on the server only; signed form tokens; idempotency; honeypot;
- costs guarded at the metadata layer (Phase 7); confirmation page by order key.

**Found and fixed**:

| # | Finding | Fix |
|---|---|---|
| S1 | Rate limit used only `REMOTE_ADDR`: behind Cloudflare or a host proxy every customer shares the proxy's address, so 20 orders / 10 min would block the whole shop. | `Orders/ClientIp` + setting *Orders > client address source* (direct (default), Cloudflare `CF-Connecting-IP`, `X-Real-IP`, last `X-Forwarded-For` hop). Invalid header → falls back to `REMOTE_ADDR`. Filter `ds_core_client_ip`. |
| S2 | `/token` and `/quote` (public, read-only) had no rate limit. | Generous per-address limits: 300 and 600 per 10 min (mobile networks share addresses), filter `ds_core_rest_limit`. |
| S3 | Déco Store order data not covered by WordPress privacy tools. | `Orders/Privacy`: exporter (extra form answers, delivery area; never the address hash) and eraser (answers + address hash, only when WooCommerce's "remove personal data from orders on request" is on, otherwise reported as retained); suggested privacy-policy text. Requests are matched by e-mail: orders without e-mail are handled from the order screen. |
| S4 | Folders without `index.php` (listing on servers that list folders). | Blank `index.php` in every plugin and theme folder. |

**Recommended HTTP headers** (set at the web server or CDN, not by the plugin):
- `Strict-Transport-Security: max-age=31536000` once HTTPS works everywhere;
- `X-Content-Type-Options: nosniff`;
- `Referrer-Policy: strict-origin-when-cross-origin`;
- `X-Frame-Options: SAMEORIGIN`;
- `Permissions-Policy: camera=(), microphone=(), geolocation=()`.

A Content-Security-Policy must allow WordPress/WooCommerce inline scripts; start it in `Report-Only` mode.

## 2. Performance pass
**Measured**: landing page, Pixel 5 profile, ~1.6 Mbit/s with 150 ms latency, CPU slowed ×4, median of 5 runs, test server without gzip.

| | Before | After |
|---|---|---|
| LCP | 3.6 s | **1.6 s** (target ≤ 2.5 s) |
| Load event | 4.7 s | 2.1 s |
| Requests | 39 | 20 |
| CSS (uncompressed) | 394 KB | 93 KB |
| JS (uncompressed) | 255 KB | 38 KB (jQuery gone) |
| Déco Store SQL queries | 19 | 9 |
| CLS | 0.001 | 0 |

**Changes**:
- `Landing/Router::trim_assets()`, landing pages only, removes what they do not use:
  - WooCommerce single-product scripts and styles (jQuery chain, zoom, slider, lightbox and its footer markup, add-to-cart, cookie, order attribution, cart fragments),
  - block library, Elementor frontend and kit styles.

  List filterable with `ds_core_landing_dequeue` (for example to keep a tracking script). The normal WooCommerce product page is untouched. A side effect fixed a blank gallery image that a lazy-load style hid.
- `ViewModel::prime_images()`: every image of the page in 2 queries instead of 2 per image.
- Migration 5: `ds_core_db_version`, `ds_default_form_id`, `ds_delivery_settings` autoloaded (small, read on every product page); later saves keep them autoloaded.

**Budget**:
- Déco Store JS on a landing page: 7.7 KB gzip (target < 30 KB); CSS 5.4 KB gzip.
- Fonts (theme): 4 files, 170 KB. Above the "≤ 2 files" budget of `DESIGN_SYSTEM.md`, kept because the approved design uses two Arabic weights plus Latin digits. Reducing them is a design decision.

**Fragment cache: not added** (planned in Phase 6):
- building a landing page costs 2.8 ms in Déco Store code;
- a fragment cache would risk stale prices, offers or stock for a negligible gain.

**Full-page cache is compatible**: the order form fetches its signed token after load (`/token`, `no-store`), totals are recomputed on submit and a changed total is confirmed by the customer. Exclusions are listed in `LANCEMENT.md`.

## 3. Compatibility
**Tested in this repository's suites**:
- PHP 8.3.6, WordPress 7.1.5, WooCommerce 11.3.1, Elementor 4.4.2 (free) on and off, Hello Elementor 3.5.2;
- order storage HPOS and legacy posts;
- databases **SQLite** (development) and **MariaDB 10.11**: all integration suites, uninstall and reinstall included, with both order storages;
- site language Arabic; admin in Arabic or French per user.

**To check on staging** (not installable here, or depends on the host):
- the host's MySQL / MariaDB version and PHP version;
- the cache plugin and server cache chosen by the host (LiteSpeed Cache, WP Rocket, W3TC, Varnish, Cloudflare);
- the SEO plugin (Yoast or Rank Math: the landing SEO fields step aside automatically);
- a security plugin or firewall (it must not block `/wp-json/ds-core/v1/`);
- an SMTP plugin for e-mails.

## 4. Files
- New:
  - `src/Orders/{ClientIp,Privacy}.php`,
  - tests `tests/plugin/{security-integration.php,security-setup.php,security-ui.js,performance-integration.php}`, `tests/plugin/unit/ClientIpTest.php`,
  - `docs/LANCEMENT.md`, blank `index.php` files.
- Changed:
  - `Rest/OrderController.php`, `Core/{Settings,Migrator}.php`, `Admin/{SettingsPage,DeliveryPage}.php`, `Forms/FormRepository.php`, `Landing/{Router,ViewModel}.php`, `Admin/StatusChecks.php`,
  - French translation (+9 strings), theme `inc/setup.php` (Phase 8.1), versions.

## 5. Tests
- **Unit**: 297.
- **Security**:
  - `security-integration.php` (25): REST limits, client address source, privacy export/erase, direct access, folder guards, every PHP file exits outside WordPress;
  - `security-ui.js` (26): no-nonce requests refused on every admin screen, CSV and settings; markup typed by staff escaped and no script run on 6 screens and the landing page; subscriber and shop-manager limits; REST `no-store`; confirmation 404 with a wrong key.
- **Performance**: `performance-integration.php` (21): assets removed on landing pages only, own assets present, script count, image priority and lazy loading, normal product page untouched, autoloaded options.
- **MariaDB 10.11**: every integration suite, both order storages, uninstall.
- **Regression on SQLite**: every suite of phases 1–8; theme 44 checks with and without Elementor.
