// Several motifs in one order, as a customer (phone + desktop), list and image grid styles. FICTIONAL data.
// Usage (from the folder with wordpress/, order-setup.php and motifs-setup.php): node motifs-ui.js <out-dir>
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

(async () => {
  php('order-setup.php', 'setup'); // Delivery area (500 home) used by the form.
  const b = await chromium.launch();
  const errors = [];
  try {
    for (const style of ['list', 'grid']) {
      const fx = JSON.parse(php('motifs-setup.php', 'setup', style));
      for (const [label, opts] of [['phone', { ...devices['Pixel 5'], locale: 'ar' }], ['desktop', { viewport: { width: 1280, height: 900 }, locale: 'ar' }]]) {
        const p = await (await b.newContext(opts)).newPage();
        p.on('pageerror', e => errors.push(e.message));
        await p.goto(fx.url, { waitUntil: 'networkidle' });
        const tag = `${style} (${label})`;
        const lines = p.locator('[data-ds-motif]');
        const active = () => p.evaluate(() => document.querySelector('.ds-lp-gal__slide.is-active').getAttribute('data-image-id'));
        const pick = async (i, ref) => {
          const line = lines.nth(i);
          if ('grid' === style) { await line.locator(`.ds-motif__opt:has(input[value="${ref}"])`).click(); } else { await line.locator('select').selectOption(ref); }
        };
        const more = async (i, n) => { for (let k = 1; k < n; k++) { await lines.nth(i).locator('.ds-qty__btn').nth(1).click(); } };
        ok(await lines.count() === 1 && await p.locator('[name="ds_qty"]').count() === 0 && await p.locator('.ds-motif__remove:visible').count() === 0, `${tag}: one motif line, no separate quantity, nothing to remove`);
        await pick(0, '0176');
        await p.waitForFunction(id => document.querySelector('.ds-lp-gal__slide.is-active').getAttribute('data-image-id') === id, String(fx.images['0176']));
        await p.locator('[data-ds-motif-add]').click();
        ok(await lines.count() === 2 && await p.evaluate(() => document.activeElement.closest('[data-ds-motif]') === document.querySelectorAll('[data-ds-motif]')[1]), `${tag}: "+" adds a line and moves the focus to it`);
        await pick(1, '432'); await more(1, 2);
        ok(await active() === String(fx.images['432']), `${tag}: choosing a reference shows its image in the gallery`);
        await p.locator('[data-ds-motif-add]').click(); await pick(2, '056'); await more(2, 4);
        await p.locator('[data-ds-motif-add]').click();
        await lines.nth(3).locator('.ds-motif__remove').click();
        ok(await lines.count() === 3, `${tag}: "×" removes a line`);
        await p.waitForFunction(() => /0176 × 1، 432 × 2، 056 × 4/.test(document.querySelector('.ds-order__summary').textContent) && /×\s*7/.test(document.querySelector('.ds-order__summary').textContent), null, { timeout: 10000 });
        ok(true, `${tag}: summary shows 7 rolls and the references`);
        if ('phone' === label) {
          const ax = await axe(p); ok(ax.length === 0, `${tag}: axe ${ax.join(', ') || 'clean'}`);
          ok(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${tag}: no horizontal overflow`);
          // A line left without a reference: nothing is sent.
          await p.locator('[data-ds-motif-add]').click();
          await p.fill('[data-maps-to="customer_name"] input', 'زبون موتيفات تجريبي');
          const phone = '0777' + String(Math.floor(100000 + Math.random() * 899999));
          await p.fill('[data-maps-to="phone"] input', phone);
          const wil = p.locator('[data-maps-to="wilaya"] select');
          await wil.selectOption(await wil.locator('option', { hasText: 'للواجهة' }).first().getAttribute('value'));
          await p.waitForFunction(() => { const s = document.querySelector('[data-maps-to="commune"] select'); return s && !s.disabled && s.options.length > 1; }, null, { timeout: 10000 });
          await p.locator('[data-maps-to="commune"] select').selectOption({ index: 1 });
          await p.locator('[data-maps-to="delivery_method"] input[value="home"]').check();
          await p.fill('[data-maps-to="address"] textarea, [data-maps-to="address"] input', 'حي تجريبي');
          await p.waitForTimeout(2300); // Past the 2-second bot check.
          await p.locator('.ds-submit').click();
          await p.waitForFunction(() => /اختر الموتيف/.test(document.querySelector('.ds-order__message').textContent), null, { timeout: 5000 });
          ok(php('order-setup.php', 'count', phone) === '0', `${tag}: line without a reference: asked to choose, no order`);
          await lines.nth(3).locator('.ds-motif__remove').click();
          await p.waitForFunction(() => /×\s*7/.test(document.querySelector('.ds-order__summary').textContent) && /6[\s٬,.]?800/.test(document.querySelector(".ds-order__lines").textContent), null, { timeout: 10000 });
          await Promise.all([p.waitForURL(/ds_order=/, { timeout: 20000 }), p.locator('.ds-submit').click()]);
          const conf = await p.locator('main').innerText();
          ok(/0176 × 1، 432 × 2، 056 × 4/.test(conf) && /6[\s٬,.]?800/.test(conf), `${tag}: order placed: 7 × 900 + 500 = 6800, references on the confirmation`);
          await p.screenshot({ path: `${OUT}/motifs-${style}-confirmation.png`, fullPage: true });
        } else {
          await p.locator('.ds-lp-order').screenshot({ path: `${OUT}/motifs-${style}-form-desktop.png` });
        }
        await p.context().close();
      }
    }
    ok(errors.length === 0, 'no JavaScript errors: ' + (errors.join(' | ') || 'none'));
  } finally {
    await b.close();
    php('motifs-setup.php', 'cleanup');
    php('order-setup.php', 'cleanup');
  }
  console.log(failed ? 'FAILED ' + failed : 'ALL OK'); process.exit(failed ? 1 : 0);
})();
