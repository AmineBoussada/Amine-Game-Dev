# DEVELOPMENT_ROADMAP

Method: planning first, then phases; each phase ends with a report
(completed work, files created/modified, technical decisions, unresolved
issues, tests run) and **waits for explicit approval**. Nothing is
implemented until this documentation set is approved.

| Phase | Name | Deliverables | Exit tests | Status |
|---|---|---|---|---|
| 0 | Planning | These 10 documents + answers to open questions | Approval | Approved |
| 1 | Foundation | Plugin skeleton, Composer/PSR-4, requirements check, HPOS declaration, Migrator, capabilities, settings framework, Logger, child theme (RTL, Arabic font, tokens), PHPCS/PHPStan/PHPUnit/CI setup, local WP+WC test env | Activation/deactivation, lint, HPOS on/off boot | Approved |
| 2 | Geography & Delivery | `ds_geo_units`, import tool, methods/carriers/zones/rates/pickup, RateCalculator, WC ShippingMethod, Delivery admin | Unit tests rates; coverage report | Approved |
| 3 | Forms | `ds_form`, field registry, builder UI, validators, renderer, dependent selects | Validation matrix; RTL render | Approved |
| 4 | Offers | `ds_offer`, OfferEngine, resolver, simulator, DisplayProvider | Table-driven + property tests | Approved (DisplayProvider moves to Phase 6) |
| 5 | Orders | CheckoutController, tokens, idempotency, PricingService, OrderFactory, confirmation page, order admin meta box, anti-spam | Tamper/race/HPOS tests; manual COD walk-through | Approved |
| 6 | Landing pages | Registries, 3 templates, sections, product data tab, draft/preview, cache | Template contract + visual/RTL/mobile tests | Approved (fragment cache moves to Phase 9) |
| 7 | Inventory & Suppliers | Availability, ledger, pending-supplier queue, suppliers, purchases, costs, CostGuard | Cost-leak tests; stock tests | Approved |
| 8 | Reports & Dashboard | Report queries/screens, CSV, dashboard | Data verification vs raw orders | Approved (+ French admin) |
| 9 | Hardening & Launch | Security review, performance pass, plugin-compat checklist, staging UAT, docs, backup/rollback plan | UAT sign-off, go-live checklist | Approved 2026-11-29 (UAT on staging by the owner: docs/LANCEMENT.md) |
Order note: Phases 5 and 6 may swap if you want visual progress earlier;
Phase 5 requires 2–4 complete (it consumes delivery, forms, offers).

## Decisions taken (2026-11-28)
- Build order: **plugin foundation, then the order system**, then landing pages (the owner's choice).
- Every product uses the landing page; new COD orders start as `processing`.
- Elementor **Free** only; Pro is never required (theme and plugin).
- Phase 1 delivered and approved: `wp-content/plugins/deco-store-core` (see `docs/PLUGIN_PHASE1.md`). The theme (`deco-store-child`, v0.3.0) is approved.
- Order chosen by the owner: phases 2, 3, 4, then 5. Phase 2 approved. Phases 3, 4 and 5 approved. Phase 6 approved (2026-11-29). Phase 7 approved (2026-11-29). Phase 8 approved (2026-11-29, with the French admin). Phase 9 approved (2026-11-29): see `docs/PLUGIN_PHASE9.md` and the owner's launch guide `docs/LANCEMENT.md`. Project renamed Déco Store (2026-11-28).

## Cross-phase rules
Branch per phase, small commits, changelog, no core edits, i18n strings
from day one, PHPDoc, tests written with each module, migrations idempotent.

## Dependencies / prerequisites from owner
Answers to PROJECT_SPEC §9; hosting/staging access; brand assets & Arabic
copy; delivery data; approved geography source; real sample products for
testing (or approval to use clearly labelled placeholder data in dev only).

## Risks to schedule
Delivery data availability (blocks Phase 2 verification); geography source;
offer-policy decisions (blocks Phase 4 defaults); CAPTCHA choice; hosting
caching layer behaviour (validated in Phase 9).

## Definition of done (per feature)
Spec'd behaviour implemented; server-side validation; capability + nonce
checks; escaped output; i18n; tests green (incl. HPOS where order-related);
no cost leakage; docs updated; phase report delivered.
