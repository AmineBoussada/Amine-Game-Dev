// Landing page as a customer (phone + desktop), 4 templates, order from the page. FICTIONAL data.
// Usage (from the folder with wordpress/, landing-setup.php and order-setup.php): node landing-ui.js <out-dir>
const { chromium, devices } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const OUT = process.argv[2] || '.';
const WP = process.cwd();
const php = (file, ...a) => execFileSync('php', [path.join(WP, file), ...a], { cwd: WP }).toString();
let failed = 0; const ok = (c, l) => { console.log((c ? 'PASS ' : 'FAIL ') + l); if (!c) failed++; };
const axeSrc = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
async function axe(p) {
  await p.evaluate(axeSrc);
  return p.evaluate(async () => (await axe.run(document.querySelector('main') || document, { runOnly: ['wcag2a', 'wcag2aa'] })).violations.map(v => v.id + ' ' + v.nodes[0].target.join(' ')));
}
const setTemplate = (pid, tpl) => execFileSync('php', ['-r', `$_SERVER["HTTP_HOST"]="127.0.0.1:8080";require "wordpress/wp-load.php"; $p=wc_get_product(${pid}); DecoStore\\Landing\\Repository::save_draft($p,"",DecoStore\\Landing\\LandingConfig::switch_template(DecoStore\\Landing\\Repository::draft($p)["config"],"${tpl}")); DecoStore\\Landing\\Repository::publish(wc_get_product(${pid}));`], { cwd: WP });

(async () => {
  php('landing-setup.php', 'cleanup');
  const fx = JSON.parse(php('landing-setup.php', 'setup'));
  const b = await chromium.launch();
  const ctx = await b.newContext({ ...devices['Pixel 5'], locale: 'ar' });
  const p = await ctx.newPage();
  const errors = []; p.on('pageerror', e => errors.push(e.message));
  try {
    await p.goto(fx.url, { waitUntil: 'load' });
    ok(await p.locator('main.ds-lp--longform').count() === 1, 'longform landing page');
    ok(await p.locator('h1').count() === 1, 'one h1');
    ok(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'phone: no horizontal overflow');
    const a1 = await axe(p); ok(a1.length === 0, 'axe (landing, phone): ' + (a1.join(', ') || 'none'));
    // One order button only: the form's, pinned to the bottom of the screen until its place is reached
    ok(await p.locator('.ds-submit').count() === 1 && await p.locator('[data-ds-sticky], .ds-lp-btn, .ds-lp-band').count() === 0, 'one order button on the page');
    ok(/اطلب الآن/.test(await p.locator('.ds-submit').innerText()), 'button reads «اطلب الآن»');
    const dock = p.locator('[data-ds-dock]');
    const inView = () => p.locator('.ds-submit').evaluate(e => { const r = e.getBoundingClientRect(); return r.bottom <= innerHeight + 1 && r.top >= 0; });
    await p.waitForTimeout(300);
    ok(await dock.evaluate(e => e.classList.contains('is-floating')) && await inView(), 'button pinned at the top of the page');
    await p.screenshot({ path: OUT + '/lp-dock-top-phone.png' });
    await dock.evaluate(e => e.scrollIntoView({ block: 'center' })); await p.waitForTimeout(400);
    ok(!(await dock.evaluate(e => e.classList.contains('is-floating'))), 'button settles under the form');
    await p.locator('form[data-ds-order] input').first().evaluate(e => e.scrollIntoView({ block: 'start' })); await p.waitForTimeout(400);
    ok(!(await dock.evaluate(e => e.classList.contains('is-floating'))), 'button stays under the form while filling its first fields');
    await p.evaluate(() => scrollTo(0, document.body.scrollHeight)); await p.waitForTimeout(400);
    ok(await dock.evaluate(e => e.classList.contains('is-floating')) && await inView(), 'button pinned again after the form');
    await p.screenshot({ path: OUT + '/lp-dock-after-phone.png' });
    await p.locator('.ds-submit').click(); await p.waitForTimeout(900);
    ok(await p.evaluate(() => !!document.activeElement.closest('#ds-lp-order')), 'clicking with an empty form takes the customer to the form');
    ok(await p.evaluate(() => { const r = document.activeElement.getBoundingClientRect(); const bar = document.querySelector('.ds-form-actions').getBoundingClientRect(); return r.top >= 0 && (r.bottom <= bar.top + 1 || !document.querySelector('[data-ds-dock]').classList.contains('is-floating')); }), 'focused field not hidden by the button');
    await p.locator('.ds-errors').evaluate(e => { e.hidden = true; });
    // Offer cards computed on the server
    const best = p.locator('.ds-offer-card.is-best');
    ok(await best.count() === 1 && /3 قطع/.test(await best.innerText()) && /وفّر/.test(await best.innerText()), 'best-saving card marked (3 pieces −20 %)');
    await best.click();
    ok(await p.inputValue('[name="ds_qty"]') === '3', 'picking an offer sets the quantity it needs');
    await p.waitForFunction(() => /9[\s٬,.]?600/.test(document.querySelector('.ds-order__summary').textContent), null, { timeout: 10000 });
    ok(true, 'summary: 3 × 4000 − 20 % = 9600 (server)');
    // Order from the landing page
    await p.waitForTimeout(2200);
    await p.fill('[data-maps-to="customer_name"] input', 'زبون صفحة تجريبي');
    await p.fill('[data-maps-to="phone"] input', '0788000001');
    const wil = p.locator('[data-maps-to="wilaya"] select');
    await wil.selectOption(await wil.locator('option', { hasText: 'للصفحات' }).first().getAttribute('value'));
    await p.waitForFunction(() => { const s = document.querySelector('[data-maps-to="commune"] select'); return s && !s.disabled && s.options.length > 1; });
    await p.locator('[data-maps-to="commune"] select').selectOption({ index: 1 });
    await p.locator('[data-maps-to="delivery_method"] input[value="home"]').check();
    await p.fill('[data-maps-to="address"] textarea, [data-maps-to="address"] input', 'حي تجريبي');
    await p.waitForFunction(() => /10[\s٬,.]?000/.test(document.querySelector('.ds-order__summary').textContent), null, { timeout: 10000 });
    await Promise.all([p.waitForURL(/ds_order=/, { timeout: 20000 }), p.locator('.ds-submit').click()]);
    ok(/10[\s٬,.]?000/.test(await p.locator('.ds-confirmation__total').innerText()), 'order placed from the landing page: 9600 + 400 delivery = 10000');
    // Each template on phone and desktop
    const desk = await b.newContext({ viewport: { width: 1280, height: 900 }, locale: 'ar' });
    const d = await desk.newPage(); d.on('pageerror', e => errors.push(e.message));
    for (const tpl of ['deco', 'longform', 'standard', 'promo', 'premium']) {
      setTemplate(fx.product, tpl);
      for (const [pg, label] of [[p, 'phone'], [d, 'desktop']]) {
        await pg.goto(fx.url, { waitUntil: 'load' });
        const good = await pg.locator('main.ds-lp--' + tpl).count() === 1 && await pg.locator('h1').count() === 1 && await pg.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1);
        const ax = await axe(pg);
        ok(good && ax.length === 0, `${tpl} (${label}): renders, one h1, no overflow, axe ${ax.join(', ') || 'clean'}`);
        await pg.screenshot({ path: `${OUT}/lp-${tpl}-${label}.png`, fullPage: false });
        if ('deco' === tpl && await pg.locator('.ds-lp-gal__rail').count()) {
          // The thumbnail strip ends level with the main image; details are plain blocks, no tabs.
          const g = await pg.evaluate(() => ({ main: document.querySelector('.ds-lp-gal__main').getBoundingClientRect().height, rail: document.querySelector('.ds-lp-gal__rail').getBoundingClientRect().height, tabs: document.querySelectorAll('[role=tab],[role=tablist]').length }));
          ok(Math.abs(g.main - g.rail) <= 1 && g.tabs === 0, `deco (${label}): thumbnails as tall as the main image (${Math.round(g.rail)}/${Math.round(g.main)}), no tabs`);
        }
      }
      if ('deco' === tpl) {
        // The main image never waits for JavaScript (it stayed empty when the script did not run).
        const nojs = await (await b.newContext({ ...devices['Pixel 5'], javaScriptEnabled: false })).newPage();
        await nojs.goto(fx.url, { waitUntil: 'load' });
        const shown = await nojs.evaluate(() => { const s = document.querySelector('.ds-lp-gal__slide'); return !s || ('block' === getComputedStyle(s).display && s.querySelector('img').getBoundingClientRect().height > 50); });
        ok(shown, 'deco: main image visible without JavaScript');
        await nojs.context().close();
      }
    }
    ok(errors.length === 0, 'no JavaScript errors: ' + (errors.join(' | ') || 'none'));
  } finally {
    await b.close();
    php('landing-setup.php', 'cleanup');
  }
  console.log(failed ? 'FAILED ' + failed : 'ALL OK'); process.exit(failed ? 1 : 0);
})();
