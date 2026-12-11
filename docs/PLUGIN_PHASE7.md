# Phase 7 — Inventory & suppliers (plugin v0.7.0)

Spec: `docs/INVENTORY_AND_SUPPLIERS.md`. WooCommerce stays the authority for stock quantities. Nothing is seeded: no supplier, cost or product is created by the plugin.

## What it does
- **Availability per product and variation** (`_ds_availability`):
  - `in_stock`: WooCommerce decides, as before.
  - `from_supplier`: bought from the supplier after the order. The product can be ordered even with no stock on hand; WooCommerce counts it like a backorder (stock can go below 0).
  - `unavailable`: cannot be ordered, whatever the stock (the quantity is not touched).

  A variation with no state of its own follows its product. The state is applied through WooCommerce's own answers (`is_in_stock`, `backorders_allowed`), so the landing page, the cart, the REST API and the admin all agree.
- **Delivery-time text** (`_ds_lead_time_text`): shown above the order form for a supplier-sourced product, **only if the owner typed it** (nothing invented).
- **Stock ledger** (`ds_stock_movements`, append-only): every stock change made through WooCommerce is recorded with its reason, reference, resulting balance and user:
  - `order` (stock reduced by an order, linked to it),
  - `return` (stock restored, e.g. cancelled or refused COD order),
  - `purchase` (goods received from a supplier),
  - `manual` (Déco Store inventory screen),
  - `correction` (product screen, quick edit, REST, import, first stock of a new product).

  It is an audit trail only, never the source of availability. A reconciliation report compares it with the WooCommerce stock and lists the differences (report only, nothing corrected).
- **Supplier-sourced orders**: when an order contains a `from_supplier` line, the quantity not covered by stock on hand gets a procurement status (`pending → ordered → received`, or `cancelled`) and the order is flagged `_ds_needs_purchase`. **The WooCommerce order status is never changed** by procurement (decision Q16 still open). A cancelled order cancels its lines not yet ordered.
- **Suppliers**: private post type `ds_supplier` (not public, not in REST): name, contact (phone, e-mail, address), internal notes, active/archived. A supplier with purchases or linked products can only be archived, not deleted. Each product/variation can have a default supplier (`_ds_supplier_id`).
- **Purchases** (`ds_purchase_lots`, one row per product line, lines of one purchase share a `batch`): supplier, reference, date, note, lines (product/variation, quantity, unit cost, which may be left empty = unknown). Goods can be received at once or in several parts; each receipt can add the quantity to the WooCommerce stock. Waiting order lines linked to the purchase are closed oldest first as the quantity arrives. A purchase line can be cancelled while nothing has been received; its order lines wait again.
- **Purchase cost** (`_ds_purchase_cost`, per product, optional per variation, else the product's):
  - method chosen in *Settings > المخزون والتكلفة*: `manual` (default), `last_purchase` or `weighted_average` (all received lots, half-up rounding; partial receipts count with what was received),
  - every change is logged on the product (user, time, old → new, manual or from purchases),
  - **each order line keeps the unit cost at order time** (`_ds_unit_cost_snapshot`), so margins never change afterwards. Margin (for Phase 8) = line total after discounts − unit cost × quantity, delivery not included (Q15).
  - warning on the product screen when the selling price is below the cost.

## Cost protection (spec §5)
- Capabilities, default: costs and suppliers for **administrators only** (`ds_view_costs`, `ds_manage_suppliers`); shop managers keep `ds_manage_inventory` (stock and availability, no costs, no supplier names). Changeable with the `ds_core_role_caps` filter (Q10).
- Read side:
  - cost data lives only in underscore meta, the private post type and the custom tables,
  - `_ds_` entries are removed from WooCommerce REST responses (products, variations, orders, line items),
  - the product CSV export never contains Déco Store meta, even with "export custom meta",
  - order line cost/procurement keys are hidden on the order screen; underscore keys never appear in e-mails or customer pages,
  - the cost tab and supplier column are not rendered at all without the capability.
- Write side: a signed-in user without `ds_view_costs` cannot add, change or delete a cost or supplier key by any path (product screen, quick edit, REST API, CSV import, direct meta calls): blocked at the WordPress metadata layer (`CostGuard`). Déco Store's own writes (order snapshot, purchase receipt) are marked as trusted, so a shop manager can still place an order.
- Logger already masks `cost` and `supplier` keys.

## Admin screens
- **Déco Store > المخزون** (`ds_manage_inventory`):
  - tiles: low stock, waiting for purchase, unavailable,
  - **التوفر**: products and variations with availability, stock, low-stock threshold, supplier (supplier capability only), delivery-time text; one save button. A stock value changed meanwhile (e.g. by a new order) is **not overwritten**: a warning asks to check it,
  - **سجل الحركة**: filters (product, reason, dates) and CSV export (spreadsheet formulas neutralised),
  - **مخزون منخفض**: items at or below their threshold, with "create purchase",
  - **بانتظار الشراء**: waiting order lines grouped by supplier; tick lines → "create purchase" (prefilled) or "cancel",
  - **أدوات**: reconciliation report and "record current stock as starting point" for items with no history yet.
- **Déco Store > الموردون** (`ds_manage_suppliers`): supplier list and record (linked products, purchases), purchase form (prefilled from waiting lines or a low-stock item), purchases list with receive (quantity + "to stock") and cancel. Unit costs only with `ds_view_costs`. Invalid input: nothing saved, Arabic messages, typed values kept.
- **Product screen**: availability and delivery-time text in the Inventory tab (and per variation); tab **المورد والتكلفة** (cost capability only) with default supplier, cost, below-cost warning and cost log.
- **Order screen**: the Déco Store box lists supplier-sourced lines and their status (no cost).
- **Dashboard**: inventory tiles.

## Decisions to confirm
1. **Who sees costs and suppliers** (Q10): administrators only for now.
2. **Cost method** (Q15): manual by default; last purchase or weighted average available.
3. **Margin**: without delivery cost (Q15), used in Phase 8.
4. **Procurement and order status** (Q16): kept separate; the order status is not changed.
5. **Purchase without a cost**: allowed (stored as unknown, not 0) and ignored by the cost methods.

## Not done (on purpose)
- No supplier portal, e-mail to suppliers or purchase-order PDF.
- No automatic correction of stock differences (report only, per spec).
- Delivery cost per order (needed only if the owner wants it in the margin, Q15).
- Margin and purchase reports: Phase 8.

## Files
- New: `src/Inventory/{Availability,AvailabilityService,CostCalculator,Costs,CostGuard,Ledger,Module,OrderHooks,ProcurementState,PurchaseService,Reconciler,SupplierRepository}.php`, `src/Admin/{InventoryPage,SuppliersPage,ProductInventoryBox,Notices}.php`.
- Changed: `Core/{Schema,Migrator,Plugin,Settings}.php` (migration 4: two tables; setting `cost_method`), `Orders/OrderFactory.php` (annotate the order, trusted save), `Orders/OrderWidget.php` (delivery-time text), `Admin/{OrderAdmin,DashboardPage,SettingsPage}.php`, `assets/{admin,forms}.css`, `uninstall.php` (supplier posts, inventory/cost meta, tables), version 0.7.0.

## Tests
- **Unit** (`tests/plugin/unit/InventoryTest.php`, `SettingsTest.php`): availability rules, quantity to buy, weighted average (half up, partial receipts, unknown costs), last purchase, fallback to manual, margin, reconciliation, procurement transitions, receipts covering lines oldest first, `cost_method` setting. Suite: **284 tests**.
- **Integration** (`tests/plugin/inventory-integration.php`, 78 checks, fictional data, **HPOS and legacy order storage**): migration and idempotence; ledger on product edit, API change, order, cancellation; cost snapshot frozen; unavailable refused; supplier-sourced order accepted with the right quantity to buy and status untouched; lead text shown only when typed; supplier rules; purchases with partial/full receipt, stock, ledger, cost methods, cancel; variations inherit; reconciliation finds an outside change; **cost-leak checks**: storefront pages, Store API, confirmation page, e-mails, order notes, WooCommerce REST as shop manager, CSV export, and shop-manager writes through product API, post meta, REST and order line meta all refused.
- **Browser** (`tests/plugin/inventory-admin-ui.js` + `inventory-setup.php`, 31 checks): quick edit, ledger and CSV, conflicting stock not overwritten, low stock, supplier creation and validation, waiting line → prefilled purchase → validation keeps typed values → purchase received, product cost tab with below-cost warning and log, shop manager (no supplier column, no purchase button, suppliers screen refused, no cost in the product screen HTML), subscriber refused, axe without violations, no horizontal scroll on a phone.
- **Uninstall** (`uninstall-data-check.php`): suppliers, inventory/cost meta and tables removed; orders kept.
- **Regression**: unit 284; integration suites of phases 1–6 (`integration`, `delivery-integration`, forms, `offers-integration`, `orders-integration`, `landing-integration`); browser suites `ui`, `delivery-ui`, `forms-ui`, `forms-preview-ui`, `offers-ui`, `order-ui`, `order-admin-ui`, `landing-ui`, `landing-admin-ui`; theme `validate.js` 44 checks with and without Elementor (landing off); phpcs clean (plugin and theme). `offers-ui.js` needs a product priced 1000 as its first argument and an empty offers list.
