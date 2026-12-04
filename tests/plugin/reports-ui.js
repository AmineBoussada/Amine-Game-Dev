// Reports and dashboard screens (Phase 8). Usage: node reports-ui.js <out-dir>  (run from the folder with reports-setup.php)
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const OUT = process.argv[2] || '.'; const B = 'http://127.0.0.1:8080';
const WP = process.cwd();
const php = (...a) => execFileSync('php', [path.join(WP, 'reports-setup.php'), ...a], { cwd: WP }).toString();
let failed = 0; const ok = (c, l) => { console.log((c ? 'PASS ' : 'FAIL ') + l); if (!c) failed++; };
const axeSrc = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
async function axe(p, sel) {
  await p.evaluate(axeSrc);
  return p.evaluate(async (s) => (await axe.run(document.querySelector(s), { runOnly: ['wcag2a', 'wcag2aa'] })).violations.map(v => v.id + ' ' + v.nodes[0].target.join(' ')), sel);
}
async function login(b, user, pass, vp) {
  const ctx = await b.newContext({ viewport: vp || { width: 1280, height: 900 }, locale: 'ar' });
  const p = await ctx.newPage();
  p.errors = []; p.on('pageerror', e => p.errors.push(e.message));
  await p.goto(B + '/wp-login.php', { waitUntil: 'load' }); await p.fill('#user_login', user); await p.fill('#user_pass', pass);
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('#wp-submit')]);
  return p;
}
const REP = B + '/wp-admin/admin.php?page=deco-store-reports';
(async () => {
  const fx = JSON.parse(php('setup'));
  const b = await chromium.launch();
  try {
    ok(fx.orders.every(n => n > 0), 'two fictional orders created');
    const p = await login(b, 'admin', 'admin-pass');
    await p.goto(REP + '&preset=today', { waitUntil: 'load' });
    ok(await p.locator('.ds-report-tiles .ds-tile').count() === 6, 'sales: six tiles');
    const tiles = await p.locator('.ds-report-tiles').innerText();
    ok(/الطلبات/.test(tiles) && /متوسط قيمة الطلب/.test(tiles) && /نسبة الإلغاء/.test(tiles), 'tiles: orders, average order value, cancellation rate');
    ok(await p.locator('figure.ds-chart').count() === 2 && await p.locator('#ds-ch-orders .ds-chart__bar').count() >= 1, 'two single-series charts with bars');
    ok(await p.locator('#ds-ch-orders svg[role="img"] > title').count() === 1 && await p.locator('#ds-ch-orders .ds-chart__hit title').count() === 1, 'chart has a title and a hover title per day');
    await p.locator('#ds-ch-orders details summary').click();
    ok(await p.locator('#ds-ch-orders details table tbody tr').count() === 1, 'chart data available as a table');
    ok(/منتج شاشة التقارير/.test(await p.locator('.ds-report-card').first().innerText()), 'top products lists the fictional product');
    const ax = await axe(p, '.ds-reports'); ok(ax.length === 0, 'axe (reports, sales): ' + (ax.join(', ') || 'none'));
    await p.screenshot({ path: OUT + '/reports-sales.png', fullPage: true });
    // 30 days + comparison.
    await p.goto(REP + '&preset=30d&compare=1', { waitUntil: 'load' });
    ok(await p.locator('#ds-ch-revenue .ds-chart__hit').count() === 30 && await p.locator('.ds-tile__d').count() >= 1, '30-day chart (30 days) and comparison lines on the tiles');
    // Custom range typed: the preset switches to custom.
    await p.fill('#ds-r-from', '2000-01-01'); await p.fill('#ds-r-to', '2000-01-10');
    ok(await p.locator('#ds-r-preset').inputValue() === 'custom', 'typing a date selects "custom"');
    await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('.ds-report-filters button')]);
    ok(/2000-01-01/.test(await p.locator('.ds-period').innerText()) && /لا توجد طلبات/.test(await p.content()), 'custom empty period: clear empty state');
    await p.goto(REP + '&preset=custom&from=2026-13-40&to=x', { waitUntil: 'load' });
    ok(await p.locator('.notice-warning').count() === 1, 'invalid dates: warning, last 30 days shown');
    // Other tabs.
    for (const [tab, re] of [['offers', /أداء العروض/], ['delivery', /ولاية شاشة التقارير/], ['stock', /القطع في المخزون الآن/], ['margin', /صافي الهامش/]]) {
      await p.goto(REP + '&preset=today&tab=' + tab, { waitUntil: 'load' });
      ok(re.test(await p.locator('.wrap').innerText()), 'tab ' + tab + ' renders');
      const a = await axe(p, '.ds-reports'); ok(a.length === 0, 'axe (' + tab + '): ' + (a.join(', ') || 'none'));
    }
    const marginText = await p.locator('.wrap').innerText();
    ok(/منتج شاشة التقارير/.test(marginText) && /4[\s٬,.]?500/.test(marginText), 'margin by product: (4000 − 2500) × 3 = 4500 shown');
    await p.screenshot({ path: OUT + '/reports-margin.png', fullPage: true });
    // CSV.
    await p.goto(REP + '&preset=today', { waitUntil: 'load' });
    const csvUrl = await p.locator('a.ds-csv').first().getAttribute('href');
    const res = await p.request.get(csvUrl); const body = await res.text();
    ok(res.status() === 200 && /text\/csv/.test(res.headers()['content-type']) && /^﻿?date,orders,revenue/.test(body), 'daily CSV download');
    await p.goto(REP + '&preset=today&tab=margin', { waitUntil: 'load' });
    const mUrl = await p.locator('a.ds-csv').first().getAttribute('href');
    const mres = await p.request.get(mUrl); const mbody = await mres.text();
    ok(mres.status() === 200 && /margin/.test(mbody) && mbody.includes('منتج شاشة التقارير'), 'margin CSV for the administrator');
    const bad = await p.request.get(csvUrl.replace(/_wpnonce=[^&]+/, '_wpnonce=bad'));
    ok(bad.status() === 403 || /expired|انتهت|link you followed/i.test(await bad.text()), 'CSV with a wrong nonce refused');
    // Dashboard.
    await p.goto(B + '/wp-admin/admin.php?page=deco-store', { waitUntil: 'load' });
    const dash = await p.locator('.wrap').innerText();
    ok(/طلبات اليوم/.test(dash) && /بانتظار التأكيد/.test(dash) && /آخر الطلبات/.test(dash) && /روابط سريعة/.test(dash), 'dashboard: today, awaiting confirmation, latest orders, quick links');
    ok(await p.locator('table.ds-latest tbody tr').count() >= 2, 'dashboard lists the latest orders');
    const ad = await axe(p, '.ds-admin'); ok(ad.length === 0, 'axe (dashboard): ' + (ad.join(', ') || 'none'));
    await p.screenshot({ path: OUT + '/dashboard.png', fullPage: true });
    ok(p.errors.length === 0, 'no JavaScript errors (' + p.errors.join('; ') + ')');
    // Shop manager.
    const m = await login(b, 'manager', 'manager-pass');
    await m.goto(REP + '&preset=today', { waitUntil: 'load' });
    ok(await m.locator('.nav-tab', { hasText: 'الهامش' }).count() === 0, 'shop manager: no margin tab');
    const mr = await m.goto(REP + '&tab=margin', { waitUntil: 'load' });
    ok(mr.status() === 403, 'shop manager: margin tab refused (403)');
    await m.goto(REP + '&preset=today', { waitUntil: 'load' });
    const mcsv = (await m.locator('a.ds-csv').first().getAttribute('href')).replace('table=daily', 'table=margin');
    const mm = await m.request.get(mcsv);
    ok(mm.status() === 403, 'shop manager: margin CSV refused (403)');
    await m.goto(REP + '&preset=today&tab=stock', { waitUntil: 'load' });
    ok(!/المبلغ/.test(await m.locator('.wrap').innerText()), 'shop manager stock tab: no purchase amounts');
    ok(!(await m.content()).includes('_ds_'), 'no internal keys in the manager pages');
    // Subscriber.
    const s = await login(b, 'sub', 'sub-pass');
    const sr = await s.goto(REP, { waitUntil: 'load' });
    ok(sr.status() === 403 || /ليس|غير مسموح|not allowed/i.test(await s.content()), 'subscriber: reports refused');
    // Phone.
    const ph = await login(b, 'admin', 'admin-pass', { width: 390, height: 844 });
    for (const u of [REP + '&preset=30d', REP + '&preset=today&tab=delivery', B + '/wp-admin/admin.php?page=deco-store']) {
      await ph.goto(u, { waitUntil: 'load' });
      const over = await ph.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
      ok(over <= 1, 'phone: no page-wide horizontal scroll (' + u.split('?')[1] + ', ' + over + 'px)');
    }
    await ph.goto(REP + '&preset=30d', { waitUntil: 'load' });
    await ph.screenshot({ path: OUT + '/reports-phone.png', fullPage: true });
  } finally {
    await b.close();
    php('cleanup');
  }
  console.log(failed ? 'FAILED ' + failed : 'ALL OK'); process.exit(failed ? 1 : 0);
})();
