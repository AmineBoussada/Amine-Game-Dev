// Inventory & suppliers admin screens (Phase 7). Usage: node inventory-admin-ui.js <out-dir>  (run from the folder with inventory-setup.php)
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const OUT = process.argv[2] || '.'; const B = 'http://127.0.0.1:8080';
const WP = process.cwd();
const php = (...a) => execFileSync('php', [path.join(WP, 'inventory-setup.php'), ...a], { cwd: WP }).toString();
const state = () => JSON.parse(php('state'));
let failed = 0; const ok = (c, l) => { console.log((c ? 'PASS ' : 'FAIL ') + l); if (!c) failed++; };
const axeSrc = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
async function axe(p, sel) {
  await p.evaluate(axeSrc);
  return p.evaluate(async (s) => (await axe.run(document.querySelector(s), { runOnly: ['wcag2a', 'wcag2aa'] })).violations.map(v => v.id + ' ' + v.nodes[0].target.join(' ')), sel);
}
async function login(b, user, pass, vp) {
  const ctx = await b.newContext({ viewport: vp || { width: 1280, height: 900 }, locale: 'ar' });
  const p = await ctx.newPage();
  p.on('pageerror', e => console.log('JS error: ' + e.message));
  await p.goto(B + '/wp-login.php', { waitUntil: 'load' }); await p.fill('#user_login', user); await p.fill('#user_pass', pass);
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('#wp-submit')]);
  return p;
}
const INV = B + '/wp-admin/admin.php?page=deco-store-inventory';
const SUP = B + '/wp-admin/admin.php?page=deco-store-suppliers';
const submit = async (p, sel) => Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click(sel)]);
(async () => {
  const ids = JSON.parse(php('setup'));
  const order = parseInt(php('order'), 10);
  const b = await chromium.launch();
  try {
    ok(order > 0, 'supplier-sourced order created #' + order);
    const p = await login(b, 'admin', 'admin-pass');
    await p.goto(INV, { waitUntil: 'load' });
    ok(await p.locator('.ds-tiles .ds-tile').count() === 3, 'inventory: three stat tiles');
    const row = p.locator(`tr[data-id="${ids.product}"]`);
    ok(await row.count() === 1, 'availability table lists the product');
    ok(await p.locator('.ds-inv-table th', { hasText: 'المورد' }).count() === 1, 'admin sees the supplier column');
    const ax = await axe(p, '.ds-inventory'); ok(ax.length === 0, 'axe (inventory screen): ' + (ax.join(', ') || 'none'));
    await p.screenshot({ path: OUT + '/inventory-availability.png', fullPage: true });
    await row.locator('select').selectOption('unavailable');
    await row.locator('input[type=number]').fill('8');
    await submit(p, '.ds-inv-form button[type=submit]');
    let st = state();
    ok(/تم حفظ/.test(await p.locator('.notice-success').first().innerText()) && 8 === st.stock && 'unavailable' === st.availability, 'quick edit saved stock 5 → 8 and availability');
    await p.goto(INV + '&tab=ledger&product_id=' + ids.product, { waitUntil: 'load' });
    const ledger = await p.locator('table.ds-ledger tbody tr').first().innerText();
    ok(/\+3/.test(ledger) && /تعديل يدوي/.test(ledger) && /admin/.test(ledger), 'ledger: +3 manual change by admin');
    const csv = await p.locator('a', { hasText: 'تصدير CSV' }).getAttribute('href');
    const res = await p.request.get(csv);
    const body = await res.text();
    ok(res.status() === 200 && /text\/csv/.test(res.headers()['content-type']) && /manual|تعديل يدوي/.test(body) && body.includes('مزهرية'), 'ledger CSV download');
    // Conflict: someone else changed the stock between page load and save.
    await p.goto(INV, { waitUntil: 'load' });
    await p.locator(`tr[data-id="${ids.product}"] select`).selectOption('in_stock');
    execFileSync('php', ['-r', `$_SERVER['HTTP_HOST']='127.0.0.1:8080';$_SERVER['REQUEST_URI']='/';require 'wordpress/wp-load.php';wc_update_product_stock(${ids.product},1,'decrease');`], { cwd: WP });
    await p.locator(`tr[data-id="${ids.product}"] input[type=number]`).fill('20');
    await submit(p, '.ds-inv-form button[type=submit]');
    st = state();
    ok(7 === st.stock && 'in_stock' === st.availability && await p.locator('.notice-warning').count() === 1, 'stock changed meanwhile: not overwritten, warning shown (availability still saved)');
    await p.goto(INV + '&tab=low', { waitUntil: 'load' });
    ok(/مزهرية مخزون تجريبية/.test(await p.locator('.wrap').innerText()), 'low stock tab lists the product (7 ≤ threshold 10)');
    // Supplier.
    await p.goto(SUP + '&supplier=new', { waitUntil: 'load' });
    ok(await p.locator('#ds-sup-name[required]').count() === 1, 'supplier name is required in the form');
    await p.evaluate(() => document.querySelector('#ds-sup-name').removeAttribute('required')); // Check the server-side rule too.
    await submit(p, 'form button.button-primary');
    ok(/اسم المورد مطلوب/.test(await p.locator('.notice-error').innerText()), 'supplier without a name refused');
    await p.fill('#ds-sup-name', 'مورد واجهة تجريبي');
    await p.fill('#ds-sup-phone', '0550 00 00 01');
    await p.fill('#ds-sup-notes', 'ملاحظة سرية تجريبية');
    await submit(p, 'form button.button-primary');
    ok(/تم حفظ المورد/.test(await p.locator('.notice-success').innerText()), 'supplier saved');
    const ax2 = await axe(p, '.ds-suppliers'); ok(ax2.length === 0, 'axe (supplier screen): ' + (ax2.join(', ') || 'none'));
    // Pending line → purchase.
    await p.goto(INV + '&tab=pending', { waitUntil: 'load' });
    const pend = p.locator('.ds-pending-group').first();
    ok(/سجادة من المورد تجريبية/.test(await pend.innerText()) && /بانتظار الشراء/.test(await pend.innerText()), 'pending tab: supplier-sourced line waiting');
    await pend.locator('input[name="items[]"]').first().check();
    await submit(p, '.ds-pending-group button.button-primary');
    ok(/page=deco-store-suppliers/.test(p.url()) && /purchase=new/.test(p.url()), 'opens the purchase form');
    ok(await p.locator('select[name="lines[0][item]"]').inputValue() === `${ids.supplier_product}:0` && await p.locator('input[name="lines[0][qty]"]').inputValue() === '2' && /مرتبط بـ 1/.test(await p.locator('.ds-purchase-lines').innerText()), 'purchase form prefilled from the order line (product, qty 2)');
    // Validation keeps what was typed.
    await p.evaluate(() => document.querySelectorAll('[required]').forEach(e => e.removeAttribute('required'))); // Server-side validation.
    await p.fill('#ds-p-ref', 'FAC-UI-1');
    await p.fill('input[name="lines[0][unit_cost]"]', 'abc');
    await submit(p, '.ds-purchase-form button.button-primary');
    ok(/اختر مورداً/.test(await p.locator('.notice-error').innerText()) && /سعر الشراء غير صالح/.test(await p.locator('.notice-error').innerText()), 'invalid purchase refused with Arabic messages');
    ok(await p.locator('#ds-p-ref').inputValue() === 'FAC-UI-1' && await p.locator('input[name="lines[0][unit_cost]"]').inputValue() === 'abc' && /مرتبط بـ 1/.test(await p.locator('.ds-purchase-lines').innerText()), 'typed values kept after the error');
    await p.selectOption('#ds-p-sup', { label: 'مورد واجهة تجريبي' });
    await p.fill('input[name="lines[0][unit_cost]"]', '4500');
    await p.check('input[name="receive_now"]');
    await p.screenshot({ path: OUT + '/purchase-form.png', fullPage: true });
    await submit(p, '.ds-purchase-form button.button-primary');
    st = state();
    ok(/تم تسجيل الشراء والاستلام/.test(await p.locator('.notice-success').innerText()), 'purchase recorded and received');
    ok('received' === st.line_status && 0 === st.sup_stock, 'order line received; stock -2 + 2 = 0');
    ok(/4500/.test(await p.locator('table.ds-lots').innerText()), 'admin sees the unit cost in purchases');
    await p.screenshot({ path: OUT + '/purchases.png', fullPage: true });
    // Product screen: cost tab.
    await p.goto(`${B}/wp-admin/post.php?post=${ids.product}&action=edit`, { waitUntil: 'load' });
    ok(await p.locator('#ds_availability').count() === 1, 'product screen: availability field in the inventory tab');
    await p.click('li.ds_cost_options a, a[href="#ds_cost_data"]');
    await p.fill('#ds_purchase_cost', '3000');
    await p.selectOption('#ds_supplier_id', { label: 'مورد واجهة تجريبي' });
    await p.screenshot({ path: OUT + '/product-cost-tab.png' });
    await submit(p, '#publish');
    st = state();
    ok(parseFloat(st.cost) === 3000 && st.supplier_id > 0, 'cost and default supplier saved from the product screen');
    await p.click('a[href="#ds_cost_data"]');
    ok(/سعر البيع الحالي أقل من سعر الشراء/.test(await p.locator('#ds_cost_data').innerText()) && /سجل تغييرات التكلفة/.test(await p.locator('#ds_cost_data').innerText()), 'price below cost warning (2500 < 3000) and cost log shown');
    // Shop manager.
    const m = await login(b, 'manager', 'manager-pass');
    await m.goto(INV, { waitUntil: 'load' });
    ok(await m.locator('.ds-inv-table').count() === 1 && await m.locator('.ds-inv-table th', { hasText: 'المورد' }).count() === 0, 'shop manager: inventory screen without the supplier column');
    await m.goto(INV + '&tab=pending', { waitUntil: 'load' });
    ok(await m.locator('button', { hasText: 'إنشاء عملية شراء' }).count() === 0, 'shop manager: no purchase button');
    const r403 = await m.goto(SUP, { waitUntil: 'load' });
    ok(r403.status() === 403 || /ليس|غير مسموح|not allowed/i.test(await m.content()), 'shop manager: suppliers screen refused');
    await m.goto(`${B}/wp-admin/post.php?post=${ids.product}&action=edit`, { waitUntil: 'load' });
    const html = await m.content();
    ok(await m.locator('#ds_cost_data').count() === 0 && !html.includes('ds_purchase_cost') && !html.includes('_ds_') && !html.includes('مورد واجهة تجريبي') && await m.locator('#ds_availability').count() === 1, 'shop manager product screen: availability yes, no cost tab, no cost or supplier in the HTML');
    // Subscriber.
    const s = await login(b, 'sub', 'sub-pass');
    const r = await s.goto(INV, { waitUntil: 'load' });
    ok(r.status() === 403 || /ليس|غير مسموح|not allowed/i.test(await s.content()), 'subscriber: inventory screen refused');
    // Phone width.
    const ph = await login(b, 'admin', 'admin-pass', { width: 390, height: 844 });
    await ph.goto(INV, { waitUntil: 'load' });
    const over = await ph.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    ok(over <= 1, 'inventory screen on a phone: no page-wide horizontal scroll (' + over + 'px)');
    await ph.screenshot({ path: OUT + '/inventory-phone.png', fullPage: true });
  } finally {
    await b.close();
    php('cleanup');
  }
  console.log(failed ? 'FAILED ' + failed : 'ALL OK'); process.exit(failed ? 1 : 0);
})();
