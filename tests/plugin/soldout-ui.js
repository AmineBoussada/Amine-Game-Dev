// What the customer sees when the token request fails (server answers stubbed in the browser).
// Run from the folder that contains wordpress/ and landing-setup.php:  node soldout-ui.js <out-dir>
const { chromium, devices } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const WP = process.cwd(); const OUT = process.argv[2] || '.';
const php = (file, ...a) => execFileSync('php', [path.join(WP, file), ...a], { cwd: WP }).toString();
let failed = 0; const ok = (c, l) => { console.log((c ? 'PASS ' : 'FAIL ') + l); if (!c) failed++; };
(async () => {
  const fx = JSON.parse(php('landing-setup.php', 'setup'));
  const b = await chromium.launch();
  const run = async (status, body, check, shot) => {
    const ctx = await b.newContext({ ...devices['Pixel 5'], locale: 'ar' });
    await ctx.route(/\/token\?/, (r) => r.fulfill({ status, contentType: 'application/json', body: JSON.stringify(body) }));
    const p = await ctx.newPage();
    await p.goto(fx.url, { waitUntil: 'load' }); await p.waitForTimeout(600);
    await check(p);
    if (shot) { await p.locator('.ds-order__message').scrollIntoViewIfNeeded(); await p.screenshot({ path: OUT + '/' + shot }); }
    await ctx.close();
  };
  try {
    await run(404, { error: 'sold_out' }, async (p) => {
      ok(/نفدت الكمية/.test(await p.locator('.ds-order__message').innerText()), 'sold out: «نفدت الكمية» shown');
      ok(await p.locator('.ds-submit').isDisabled() && await p.locator('form[data-ds-order] input:not([type=hidden])').first().isDisabled(), 'sold out: button and fields disabled');
    }, 'soldout-phone.png');
    await run(429, { error: 'too_many' }, async (p) => {
      const t = await p.locator('.ds-order__message').innerText();
      ok(/محاولات كثيرة/.test(t) && !/غير متاح/.test(t), 'rate limit: says "too many attempts", not "unavailable"');
    });
    await run(404, { error: 'product_unavailable' }, async (p) => {
      ok(/غير متاح للطلب/.test(await p.locator('.ds-order__message').innerText()), 'other failure: generic unavailable message kept');
    });
  } catch (e) { console.log('FAIL exception', e.message); failed++; }
  php('landing-setup.php', 'cleanup'); await b.close();
  console.log(failed ? 'FAILED ' + failed : 'ALL OK'); process.exit(failed ? 1 : 0);
})();
