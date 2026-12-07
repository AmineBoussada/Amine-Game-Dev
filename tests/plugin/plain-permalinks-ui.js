// The order form on a site with plain permalinks (?p=123, ?rest_route=...).
// Run from the folder that contains wordpress/:  node plain-permalinks-ui.js <out-dir>
const { chromium, devices } = require('playwright');
const { execFileSync } = require('child_process');
const WP = process.cwd(); const OUT = process.argv[2] || '.';
const phpEval = (code) => execFileSync('php', ['-r', `$_SERVER["HTTP_HOST"]="127.0.0.1:8080";require "wordpress/wp-load.php";${code}`], { cwd: WP }).toString();
let failed = 0; const ok = (c, l) => { console.log((c ? 'PASS ' : 'FAIL ') + l); if (!c) failed++; };
(async () => {
  const before = phpEval('echo get_option("permalink_structure");');
  phpEval('global $wp_rewrite; $wp_rewrite->set_permalink_structure(""); flush_rewrite_rules();');
  const fx = JSON.parse(phpEval('$i=wc_get_products(["limit"=>1,"status"=>"publish","price"=>4500,"return"=>"ids"]);if(!$i){$i=wc_get_products(["limit"=>1,"status"=>"publish","stock_status"=>"instock","return"=>"ids"]);}echo wp_json_encode(["url"=>get_permalink($i[0])]);'));
  const b = await chromium.launch();
  try {
    ok(/\?(p|product)=/.test(fx.url), 'site uses plain permalinks (' + fx.url + ')');
    const p = await (await b.newContext({ ...devices['Pixel 5'], locale: 'ar' })).newPage();
    const errs = []; p.on('pageerror', (e) => errs.push(e.message));
    const tokenStatus = []; p.on('response', (r) => { if (/token/.test(r.url())) tokenStatus.push(r.status()); });
    await p.goto(fx.url, { waitUntil: 'networkidle' }); await p.waitForTimeout(800);
    ok(tokenStatus.length > 0 && tokenStatus.every((s) => s === 200), 'token request answered 200 (' + tokenStatus.join(',') + ')');
    const msg = p.locator('.ds-order__message');
    ok(!(await msg.isVisible()) || !/غير متاح/.test(await msg.innerText()), 'no "unavailable" message on load');
    await p.fill('[data-maps-to="customer_name"] input', 'زبون تجريبي');
    await p.fill('[data-maps-to="phone"] input', '0555 12 34 56');
    const wil = p.locator('[data-maps-to="wilaya"] select');
    await wil.selectOption(await wil.locator('option', { hasText: 'الجزائر' }).first().getAttribute('value'));
    const com = p.locator('[data-maps-to="commune"] select');
    if (await com.count()) {
      const loaded = await p.waitForFunction(() => { const s = document.querySelector('[data-maps-to="commune"] select'); return s && (s.options.length > 1 || s.closest('.ds-field').hidden); }, null, { timeout: 8000 }).then(() => true).catch(() => false);
      ok(loaded, 'communes request works (list filled or field hidden when the wilaya has none)');
      if (await com.isVisible() && await com.locator('option').count() > 1) await com.selectOption({ index: 1 });
    }
    const home = p.locator('[data-maps-to="delivery_method"] input[value="home"]'); if (await home.count()) await home.check();
    const addr = p.locator('[data-maps-to="address"] textarea, [data-maps-to="address"] input'); if (await addr.count()) await addr.first().fill('عنوان تجريبي');
    await p.waitForTimeout(2600);
    await Promise.all([p.waitForURL(/ds_order=/, { timeout: 25000 }).catch(() => null), p.locator('.ds-submit').click({ force: true })]);
    ok(/ds_order=/.test(p.url()), 'order placed and confirmation page shown');
    await p.screenshot({ path: OUT + '/plain-permalinks-confirmation.png' });
    ok(errs.length === 0, 'no JavaScript errors');
    const id = (p.url().match(/ds_order=(\d+)/) || [])[1];
    if (id) phpEval(`wc_get_order(${id})->delete(true);`);
  } catch (e) { console.log('FAIL exception', e.message); failed++; }
  phpEval(`global $wp_rewrite; $wp_rewrite->set_permalink_structure(${JSON.stringify(before.trim())});`);
  phpEval('flush_rewrite_rules();'); // A fresh request registers the post types with the restored structure first.
  await b.close(); console.log(failed ? 'FAILED ' + failed : 'ALL OK'); process.exit(failed ? 1 : 0);
})();
