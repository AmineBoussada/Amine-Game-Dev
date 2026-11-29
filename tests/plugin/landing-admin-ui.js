// Landing page editor on the product screen. FICTIONAL data.
// Usage (from the folder with wordpress/ and landing-setup.php): node landing-admin-ui.js <out-dir>
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const OUT = process.argv[2] || '.'; const B = 'http://127.0.0.1:8080';
const WP = process.cwd();
const php = (...a) => execFileSync('php', [path.join(WP, 'landing-setup.php'), ...a], { cwd: WP }).toString();
let failed = 0; const ok = (c, l) => { console.log((c ? 'PASS ' : 'FAIL ') + l); if (!c) failed++; };
async function login(b, u, pw) {
  const c = await b.newContext({ viewport: { width: 1280, height: 900 }, locale: 'ar' }); const p = await c.newPage();
  await p.goto(B + '/wp-login.php', { waitUntil: 'load' }); await p.fill('#user_login', u); await p.fill('#user_pass', pw);
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('#wp-submit')]); return p;
}
(async () => {
  php('cleanup');
  const fx = JSON.parse(php('setup'));
  const b = await chromium.launch();
  const visitor = await (await b.newContext({ locale: 'ar' })).newPage();
  const front = async () => { await visitor.goto(fx.url, { waitUntil: 'load' }); return visitor.content(); };
  try {
    const p = await login(b, 'admin', 'admin-pass');
    const edit = `${B}/wp-admin/post.php?post=${fx.product}&action=edit`;
    const errors = []; p.on('pageerror', e => errors.push(e.message));
    await p.goto(edit, { waitUntil: 'load' });
    const box = p.locator('#ds-landing-box');
    ok(await box.count() === 1, 'Déco Store landing box on the product screen');
    ok(/منشورة/.test(await box.locator('.ds-lp-box__status').innerText()), 'status: published');
    ok(await box.locator('.ds-lp-item[data-type="order_form"] input[data-act="visible"]').isDisabled(), 'order form cannot be hidden');
    // Add a benefit
    await box.locator('.ds-lp-item[data-type="benefits"] [data-act="edit"]').click();
    await box.locator('.ds-lp-item[data-type="benefits"] [data-act="add-item"]').click();
    const titles = box.locator('.ds-lp-item[data-type="benefits"] .ds-lp-rep__item input[type="text"]');
    await titles.nth(await titles.count() - 1).fill('ميزة أضافها المحرر');
    // Move FAQ up one place
    const faqIndex = async () => (await box.locator('.ds-lp-item').evaluateAll(els => els.map(e => e.dataset.type))).indexOf('faq');
    const before = await faqIndex();
    await box.locator('.ds-lp-item[data-type="faq"] [data-act="up"]').click();
    ok(await faqIndex() === before - 1, 'section moved up with the arrow button');
    // Add a full-width image from the media library
    await p.selectOption('#ds-lp-add-type', 'image'); await p.click('#ds-lp-add');
    const imgItem = box.locator('.ds-lp-item[data-type="image"]').last();
    await imgItem.locator('button', { hasText: 'اختيار صورة' }).click();
    await p.waitForSelector('.media-modal', { state: 'visible' });
    const libTab = p.locator('.media-modal .media-menu-item, .media-modal .media-router button', { hasText: 'مكتبة الوسائط' }).first();
    if (await libTab.count()) await libTab.click(); // WordPress may open on the "upload" tab first.
    await p.waitForSelector('.media-modal .attachment', { timeout: 20000 });
    await p.locator(`.media-modal .attachment[data-id="${fx.image}"]`).click();
    await p.locator('.media-modal .media-button-select').click();
    ok(await imgItem.locator('.ds-lp-img__thumb img').count() === 1, 'image chosen from the media library (thumbnail shown)');
    ok((await imgItem.locator('.ds-lp-img input[type="text"]').inputValue()) !== '', 'alt text filled from the media library');
    // Save draft
    await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), box.locator('button[value="draft"]').click()]);
    ok(/مسودة/.test(await p.locator('.ds-lp-notice').innerText()), 'draft saved');
    ok(/غير منشورة/.test(await p.locator('#ds-landing-box .ds-lp-box__status').innerText()), 'status shows unpublished changes');
    ok(!(await front()).includes('ميزة أضافها المحرر'), 'visitors do not see the draft');
    // Preview
    const previewUrl = await p.locator('#ds-landing-box a', { hasText: 'معاينة' }).getAttribute('href');
    const pv = await p.context().newPage();
    await pv.goto(previewUrl, { waitUntil: 'load' });
    ok(await pv.locator('.ds-lp-preview-banner').isVisible() && (await pv.content()).includes('ميزة أضافها المحرر'), 'preview shows the draft with a banner');
    ok(await pv.locator('form[data-ds-order][data-preview]').count() === 1, 'preview: the order form cannot send');
    ok(/noindex/.test(await pv.locator('meta[name="robots"]').getAttribute('content')), 'preview is noindex');
    await pv.screenshot({ path: OUT + '/lp-preview.png' });
    await pv.close();
    // Publish
    await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.locator('#ds-landing-box button[value="publish"]').click()]);
    ok(/نشر/.test(await p.locator('.ds-lp-notice').innerText()), 'published');
    const html = await front();
    ok(html.includes('ميزة أضافها المحرر') && html.includes('ds-lp-creative'), 'visitors see the new benefit and the image');
    // Invalid video URL: nothing saved, typed value kept
    await p.selectOption('#ds-lp-add-type', 'video'); await p.click('#ds-lp-add');
    await p.locator('#ds-landing-box .ds-lp-item[data-type="video"] input[type="url"]').fill('https://evil.example.com/video');
    await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.locator('#ds-landing-box button[value="draft"]').click()]);
    ok(/يوتيوب/.test(await p.locator('.ds-lp-notice').innerText()), 'bad video URL refused with an Arabic reason');
    await p.locator('#ds-landing-box .ds-lp-item[data-type="video"] [data-act="edit"]').click();
    ok((await p.locator('#ds-landing-box .ds-lp-item[data-type="video"] input[type="url"]').inputValue()) === 'https://evil.example.com/video', 'typed value kept after the refusal');
    await p.locator('#ds-landing-box .ds-lp-item[data-type="video"] [data-act="remove"]').click();
    // Template switch keeps content
    await p.locator('#ds-landing-box input[name="ds_lp[template]"][value="promo"]').check();
    await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.locator('#ds-landing-box button[value="publish"]').click()]);
    const order = await p.locator('#ds-landing-box .ds-lp-item').evaluateAll(els => els.map(e => e.dataset.type));
    ok(order[0] === 'hero' && order[1] === 'offers', 'switching to promo reorders sections (offers right after the hero)');
    const promo = await front();
    ok(promo.includes('ds-lp--promo') && promo.includes('ميزة أضافها المحرر'), 'promo template live and content kept');
    // Rollback
    await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.locator('#ds-landing-box button[value="rollback"]').click()]);
    ok((await front()).includes('ds-lp--longform'), 'rollback restores the previous published page');
    await p.screenshot({ path: OUT + '/lp-admin.png', fullPage: true });
    ok(errors.length === 0, 'no JavaScript errors in the editor: ' + (errors.join(' | ') || 'none'));
    // Roles
    const m = await login(b, 'manager', 'manager-pass');
    await m.goto(edit, { waitUntil: 'load' });
    ok(await m.locator('#ds-landing-box').count() === 1, 'shop manager can edit landing pages');
    const s = await login(b, 'sub', 'sub-pass');
    const r = await s.goto(edit, { waitUntil: 'load' });
    ok(await s.locator('#ds-landing-box').count() === 0, 'subscriber cannot open the editor (' + r.status() + ')');
    // A POST without the box nonce changes nothing
    const res = await s.request.post(`${B}/wp-admin/post.php`, { form: { action: 'editpost', post_ID: String(fx.product), ds_lp_sections: '[]', ds_lp_action: 'publish' } });
    ok((await front()).includes('ds-lp--longform'), 'forged request without nonce: page unchanged (HTTP ' + res.status() + ')');
  } finally {
    await b.close();
    php('cleanup');
  }
  console.log(failed ? 'FAILED ' + failed : 'ALL OK'); process.exit(failed ? 1 : 0);
})();
