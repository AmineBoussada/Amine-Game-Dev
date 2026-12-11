# Phase 8 — Reports & dashboard (plugin v0.8.0)

Spec: `docs/design/ADMIN_SCREENS.md` B8–B9, `docs/SYSTEM_ARCHITECTURE.md` §6, `docs/INVENTORY_AND_SUPPLIERS.md` §6, `docs/DELIVERY_SYSTEM.md` §7.

## What it does
**Déco Store > التقارير** (`ds_view_reports`: administrators and shop managers):
- **Period**: today, last 7 days, last 30 days (default), this month, last month, or custom dates (max one year), in the **store's time zone**. Typing a date switches to "custom". Optional **comparison with the previous period** of the same length (change in % on each tile; "no data to compare" when the previous value is 0).
- **Sales**:
  - tiles: orders, revenue (with delivery), product sales, average order value, items sold, cancellation rate,
  - two charts: orders per day and revenue per day,
  - top 20 products,
  - share by landing template at order time,
  - orders by status.
- **Offers**: per offer, the orders where it applied, their share of all orders, their revenue and the discounts in those orders; total discounts given.
- **Delivery & wilayas**: delivery fees collected; per wilaya: orders, revenue, fees, cancelled, cancellation rate; per method (home / office).
- **Stock & purchases**:
  - now: units in stock, low stock, lines waiting for purchase, unavailable products,
  - for the period: purchases by supplier (lines, quantity ordered/received),
  - supplier names only with `ds_manage_suppliers`, amounts only with `ds_view_costs`.
- **Margin** (`ds_view_costs` only: tab, figures and CSV refused with a 403 otherwise):
  - net margin, margin rate, sales with a known cost, cost of goods sold,
  - the bridge from line margin to net margin (− order-level discounts − refunds),
  - margin by product (gifts show their cost as a negative margin),
  - a warning listing lines sold without a purchase cost (left out).
- **CSV** for each table: daily, products, offers, wilayas, margin. UTF-8 with BOM; spreadsheet formulas neutralised; nonce and capability checked.
- **Charts**:
  - drawn on the server (no library, nothing loaded from outside),
  - one series and one axis per chart, in the brand's Whirlpool; grid and text in neutral colours,
  - whole-number axis steps,
  - a hover title for each day (on a full-height hit area),
  - a "show as table" view.

**Dashboard (Déco Store)**:
- today's orders and revenue, orders awaiting confirmation (on-hold),
- inventory tiles,
- latest 10 orders (number, date, status, wilaya, total),
- quick links (only the screens the user may open), then the system status.

## Definitions (as built; `Reports/Aggregator`)
- **Counted orders**: processing, on-hold, completed (filter `ds_core_report_statuses`). Cancelled, failed and refunded only feed the cancellation figures. Pending orders are ignored.
- **Revenue** = order total (products + delivery − discounts) − refunds. **Product sales** = revenue − delivery fees.
- **Average order value** = revenue / counted orders. **Cancellation rate** = cancelled / (counted + cancelled).
- **Offer discounts**: total discount of the order (line, order and delivery discounts from the price snapshot). An order with two offers counts its whole discount for each, so the per-offer column can exceed the total (stated on screen).
- **Margin**: per line, line total after discounts − unit cost snapshot × quantity. Delivery is not included (Q15). Net margin = line margins − order-level discounts − refunds.
- **Wilaya / method / template**: taken from the order's own snapshot, so later changes to delivery or landing pages do not rewrite history. The template is stored on each new order from this version (`_ds_template`); older orders show "normal product page or not recorded".
- Figures are read through WooCommerce's order API (both storages), cached 10 minutes and invalidated on any order change (new, update, status, refund, delete). At most 5,000 orders per period; a warning asks for a shorter period beyond that. Costs are read only for users allowed to see them.

## Decisions to confirm
1. **Which statuses count as sales**: processing, on-hold and completed. Should orders awaiting phone confirmation (on-hold) be left out?
2. **Refused COD deliveries** count as cancellations once cancelled in WooCommerce. A dedicated "refused" status is part of Q16.
3. **Period by order date** (creation), not by delivery or completion date.

## Not done (on purpose)
- Click-through from a table row to a filtered WooCommerce orders list (only product names and order numbers are links).
- Delivery cost paid to carriers, and margins after delivery (Q15: no data yet).
- Scheduled e-mail reports.
- Heavier performance work for very large shops (pre-aggregated tables): Phase 9 if needed.

## Files
- New:
  - `src/Reports/{Range,Aggregator,OrderRows,Module}.php`,
  - `src/Admin/{ReportsPage,Chart,Csv}.php`.
- Changed:
  - `Admin/DashboardPage.php` (today, latest orders, links), `Admin/InventoryPage.php` (CSV helper),
  - `Inventory/PurchaseService.php` (purchases by supplier), `Landing/Repository.php` (`template_for()`), `Orders/OrderFactory.php` (`_ds_template`), `Core/Plugin.php`,
  - `assets/admin.css`, `uninstall.php` (report cache), version 0.8.0.

## Tests
- **Unit** (`tests/plugin/unit/ReportsTest.php`): presets, custom and invalid dates, one-year cap, previous period, days, totals, status sets, daily series, wilayas and methods, offers counted once per order, margin (unknown cost, gift, order discount, refund), rounding, chart axis steps. Suite: **292 tests**.
- **Integration** (`tests/plugin/reports-integration.php`, 32 checks, fictional data, HPOS and legacy storage):
  - four real orders through the order pipeline (offer, order discount, one cancelled, one partly refunded),
  - every figure checked as an exact change (orders, revenue, fees, product sales, refunds, items, cancellations, discounts, wilaya, product, offers, template, day, margin bridge),
  - **verified against raw WooCommerce orders** (counts, revenue, delivery),
  - cache invalidated by order changes; later cost changes do not change past margins; empty period,
  - shop manager gets no cost data.
- **Browser** (`tests/plugin/reports-ui.js` + `reports-setup.php`, 37 checks):
  - tiles, charts (titles, hover titles, data table), 30-day chart and comparison, custom and invalid dates,
  - every tab, axe without violations on every tab and on the dashboard,
  - CSV (daily, margin; bad nonce refused),
  - dashboard, no JavaScript errors,
  - shop manager: no margin tab, margin page and margin CSV refused with 403, no amounts in purchases; subscriber refused,
  - no horizontal scroll on a phone.
- **Uninstall**: the report cache and its version are removed.
- **Regression** (full run, all green): unit 292; integration `integration`, `delivery-integration`, forms, `offers-integration`, `orders-integration`, `landing-integration`, `inventory-integration`; browser `ui`, `delivery-ui`, `forms-ui`, `forms-preview-ui`, `order-ui`, `order-admin-ui`, `landing-ui`, `landing-admin-ui`, `inventory-admin-ui`, `offers-ui`; theme `validate.js` 44 checks with and without Elementor; uninstall; phpcs clean.
