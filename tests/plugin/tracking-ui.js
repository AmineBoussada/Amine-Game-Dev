// Tracking in a real browser (phone). The platforms' scripts are stubbed: nothing leaves the machine.
// Run from the folder that contains wordpress/:  node tracking-ui.js <out-dir>
const { chromium, devices } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');
const WP = process.cwd(); const OUT = process.argv[2] || '.';
const php = (file, ...a) => execFileSync('php', [path.join(WP, file), ...a], { cwd: WP }).toString();
const phpEval = (code) => execFileSync('php', ['-r', `$_SERVER["HTTP_HOST"]="127.0.0.1:8080";require "wordpress/wp-load.php";${code}`], { cwd: WP }).toString();
let failed = 0; const ok = (c, l) => { console.log((c ? 'PASS ' : 'FAIL ') + l); if (!c) failed++; };
const CFG = (mode) => `DecoStore\\Tracking\\Config::save(array_merge(DecoStore\\Tracking\\Config::defaults(),array("enabled"=>true,"consent"=>"${mode}","fb_pixel_id"=>"123456789012","tt_pixel_id"=>"CTESTPIXEL12345")));`;
(async () => {
  const fx = JSON.parse(php('landing-setup.php', 'setup'));
  const b = await chromium.launch();
  const mk = async () => {
    const ctx = await b.newContext({ ...devices['Pixel 5'], locale: 'ar' });
    const reqs = [];
    await ctx.route(/connect\.facebook\.net|analytics\.tiktok\.com/, (r) => { reqs.push(r.request().url()); r.fulfill({ status: 200, contentType: 'application/javascript', body: '' }); });
    const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(e.message));
    return { ctx, p, reqs, errs };
  };
  const calls = (p) => p.evaluate(() => ({ fbq: window.fbq ? Array.from(window.fbq.queue, (a) => Array.from(a)) : null, ttq: window.ttq ? Array.from(window.ttq, (a) => Array.from(a)) : null }));
  try {
    // 1. Consent bar: nothing loads until the visitor agrees
    phpEval(CFG('banner'));
    let { ctx, p, reqs, errs } = await mk();
    await p.goto(fx.url, { waitUntil: 'load' });
    ok(await p.locator('.ds-consent').count() === 1, 'consent bar shown');
    ok(reqs.length === 0 && (await calls(p)).fbq === null, 'before agreeing: no request to Facebook or TikTok, no pixel object');
    await p.screenshot({ path: OUT + '/trk-consent-phone.png' });
    await p.locator('button[data-ds-consent="accepted"]').click(); await p.waitForTimeout(500);
    ok(await p.locator('.ds-consent').count() === 0, 'bar disappears after answering');
    let c = await calls(p);
    ok(reqs.some((u) => /fbevents\.js/.test(u)) && reqs.some((u) => /analytics\.tiktok\.com/.test(u) && /CTESTPIXEL12345/.test(u)), 'after agreeing: both pixel scripts requested');
    ok(c.fbq.some((a) => a[0] === 'init' && a[1] === '123456789012') && c.fbq.some((a) => a[0] === 'track' && a[1] === 'PageView'), 'facebook: init + PageView');
    ok(c.fbq.some((a) => a[0] === 'track' && a[1] === 'ViewContent' && a[2].content_ids.length === 1 && a[2].currency), 'facebook: ViewContent with product id and currency');
    ok(c.ttq.some((a) => a[0] === 'page') && c.ttq.some((a) => a[0] === 'track' && a[1] === 'ViewContent'), 'tiktok: page + ViewContent');
    ok(c.fbq.filter((a) => a[1] === 'InitiateCheckout').length === 0, 'no checkout event before the form is touched');
    await p.locator('form[data-ds-order] input:not([type=hidden])').first().focus(); await p.locator('form[data-ds-order] textarea').first().focus().catch(() => {}); await p.locator('form[data-ds-order] input:not([type=hidden])').first().focus();
    c = await calls(p);
    ok(c.fbq.filter((a) => a[1] === 'InitiateCheckout').length === 1 && c.ttq.filter((a) => a[1] === 'InitiateCheckout').length === 1, 'InitiateCheckout once per platform, however often fields are focused');
    await p.reload({ waitUntil: 'load' }); await p.waitForTimeout(300);
    ok(await p.locator('.ds-consent').count() === 0, 'answer remembered: no bar on the next page');
    ok((await calls(p)).fbq.some((a) => a[1] === 'PageView'), 'pixel starts straight away after a remembered yes');
    ok(errs.length === 0, 'no JavaScript errors');
    await ctx.close();

    // 2. Declining
    ({ ctx, p, reqs, errs } = await mk());
    await p.goto(fx.url, { waitUntil: 'load' });
    await p.locator('button[data-ds-consent="declined"]').click(); await p.waitForTimeout(300);
    await p.reload({ waitUntil: 'load' }); await p.waitForTimeout(300);
    ok(reqs.length === 0 && (await calls(p)).fbq === null && await p.locator('.ds-consent').count() === 0, 'declined: nothing loads, the bar does not come back');
    await ctx.close();

    // 3. Purchase on the confirmation page, once, with the shared event id
    phpEval(CFG('always'));
    const conf = JSON.parse(phpEval(`$o=wc_create_order(["status"=>"processing","created_via"=>"ds_landing"]);$o->update_meta_data("_ds_source",DecoStore\\Orders\\OrderFactory::SOURCE);$i=new WC_Order_Item_Product();$i->set_product(wc_get_product(${fx.product}));$i->set_quantity(1);$i->set_total("4000");$o->add_item($i);$o->set_total("4400");$o->set_currency("DZD");$o->save();echo wp_json_encode(["id"=>$o->get_id(),"url"=>DecoStore\\Orders\\Checkout::confirmation_url($o)]);`));
    ({ ctx, p, reqs, errs } = await mk());
    await p.goto(conf.url, { waitUntil: 'load' }); await p.waitForTimeout(400);
    ok(await p.locator('.ds-consent').count() === 0, 'always-mode: no consent bar');
    c = await calls(p);
    const buy = c.fbq.find((a) => a[1] === 'Purchase');
    ok(buy && buy[2].value === 4400 && buy[2].currency === 'DZD' && buy[3] && buy[3].eventID === 'ds_purchase_' + conf.id, 'facebook Purchase: order total, DZD, shared event id');
    const tb = c.ttq.find((a) => a[1] === 'CompletePayment');
    ok(tb && tb[2].value === 4400 && tb[3] && tb[3].event_id === 'ds_purchase_' + conf.id, 'tiktok CompletePayment with the same event id');
    await p.screenshot({ path: OUT + '/trk-confirmation-phone.png' });
    await p.reload({ waitUntil: 'load' }); await p.waitForTimeout(400);
    c = await calls(p);
    ok(!c.fbq.some((a) => a[1] === 'Purchase') && !c.ttq.some((a) => a[1] === 'CompletePayment'), 'reloading the confirmation page does not count the sale again');
    ok(errs.length === 0, 'no JavaScript errors on the confirmation page');
    await ctx.close();
    phpEval(`wc_get_order(${conf.id})->delete(true);`);

    // 4. Off: nothing at all
    phpEval(`DecoStore\\Tracking\\Config::save(array_merge(DecoStore\\Tracking\\Config::defaults(),array("enabled"=>false)));`);
    ({ ctx, p, reqs, errs } = await mk());
    await p.goto(fx.url, { waitUntil: 'load' });
    ok(await p.evaluate(() => !window.dsTracking) && await p.locator('.ds-consent').count() === 0 && reqs.length === 0, 'tracking off: no script, no bar, no request');
    await ctx.close();
  } catch (e) { console.log('FAIL exception', e.message); failed++; }
  phpEval('delete_option("ds_core_tracking");');
  php('landing-setup.php', 'cleanup');
  await b.close();
  console.log(failed ? 'FAILED ' + failed : 'ALL OK'); process.exit(failed ? 1 : 0);
})();
