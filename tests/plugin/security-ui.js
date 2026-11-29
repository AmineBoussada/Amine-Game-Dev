// Phase 9 security checks in a real browser. Usage: node security-ui.js  (run from the folder with security-setup.php)
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const B = 'http://127.0.0.1:8080'; const WP = process.cwd();
const php = (...a) => execFileSync('php', [path.join(WP, 'security-setup.php'), ...a], { cwd: WP }).toString();
let failed = 0; const ok = (c, l) => { console.log((c ? 'PASS ' : 'FAIL ') + l); if (!c) failed++; };
async function login(b, u, pw) {
  const p = await (await b.newContext({ viewport: { width: 1280, height: 900 } })).newPage();
  p.dialogs = []; p.on('dialog', d => { p.dialogs.push(d.message()); d.dismiss(); });
  await p.goto(B + '/wp-login.php'); await p.fill('#user_login', u); await p.fill('#user_pass', pw);
  await Promise.all([p.waitForNavigation(), p.click('#wp-submit')]);
  return p;
}
const ADMIN = B + '/wp-admin/admin.php?page=';
const PAGES = { 'deco-store-inventory': 'save_availability', 'deco-store-suppliers': 'save_supplier', 'deco-store-offers': 'delete_offer', 'deco-store-forms': 'delete_form', 'deco-store-delivery': 'save_settings' };
const refused = (status, body) => status === 403 || /ليست لديك|link you followed has expired|انتهت صلاحية|Sorry, you are not allowed|عذرًا/i.test(body);
(async () => {
  const fx = JSON.parse(php('setup'));
  const b = await chromium.launch();
  try {
    const a = await login(b, 'admin', 'admin-pass');
    for (const [pg, action] of Object.entries(PAGES)) {
      const r = await a.request.post(ADMIN + pg, { form: { ds_action: action, offer_id: '1', supplier_id: '0', name: 'x' } });
      ok(refused(r.status(), await r.text()), 'admin without nonce refused: ' + pg);
    }
    for (const t of ['ds_report_csv&table=daily', 'ds_ledger_csv']) {
      const r = await a.request.get(B + '/wp-admin/admin-post.php?action=' + t);
      ok(refused(r.status(), await r.text()), 'CSV without nonce refused: ' + t.split('&')[0]);
    }
    const opt = await a.request.post(B + '/wp-admin/options.php', { form: { option_page: 'ds_core_settings_group', 'ds_core_settings[debug_logging]': '1' } });
    ok(refused(opt.status(), await opt.text()), 'settings without nonce refused');
    // Markup typed by staff is shown as text everywhere.
    const seen = [];
    for (const u of [ADMIN + 'deco-store-offers', ADMIN + 'deco-store-suppliers', ADMIN + 'deco-store-suppliers&supplier=' + fx.supplier, ADMIN + 'deco-store-inventory', ADMIN + 'deco-store-reports&tab=offers', fx.url]) {
      await a.goto(u, { waitUntil: 'load' });
      const html = await a.content();
      seen.push(u.split('page=')[1] || 'landing page');
      ok(!/<img src=x onerror|<script>alert\(2\)/i.test(html) && await a.locator('img[src="x"]').count() === 0, 'markup escaped on ' + (u.split('page=')[1] || 'landing page'));
    }
    ok(a.dialogs.length === 0, 'no script ran (no alert) on ' + seen.length + ' pages');
    // Subscriber and shop manager.
    const s = await login(b, 'sub', 'sub-pass');
    for (const pg of Object.keys(PAGES).concat(['deco-store-reports', 'deco-store-settings'])) {
      const r = await s.goto(ADMIN + pg, { waitUntil: 'load' });
      ok(refused(r.status(), await s.content()), 'subscriber refused: ' + pg);
    }
    const m = await login(b, 'manager', 'manager-pass');
    for (const pg of ['deco-store-suppliers', 'deco-store-settings']) {
      const r = await m.goto(ADMIN + pg, { waitUntil: 'load' });
      ok(refused(r.status(), await m.content()), 'shop manager refused (admin only): ' + pg);
    }
    // Visitor: REST answers are not cached, confirmation without key is 404.
    const v = await (await b.newContext()).newPage();
    const tok = await v.request.get(B + '/wp-json/ds-core/v1/token?product=' + fx.product + '&form=1');
    ok(/no-store/.test(tok.headers()['cache-control'] || ''), 'REST token answer: Cache-Control no-store');
    const conf = await v.goto(B + '/?ds_order=1&key=wrong', { waitUntil: 'load' });
    ok(conf.status() === 404, 'confirmation page with a wrong key: 404');
  } finally {
    await b.close();
    php('cleanup');
  }
  console.log(failed ? 'FAILED ' + failed : 'ALL OK'); process.exit(failed ? 1 : 0);
})();
