// Legal pages as a visitor sees them (phone). FICTIONAL business data.
// Run from the folder that contains wordpress/ and landing-setup.php:  node legal-ui.js <out-dir>
const { chromium, devices } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'); const path = require('path');
const WP = process.cwd(); const OUT = process.argv[2] || '.';
const php = (file, ...a) => execFileSync('php', [path.join(WP, file), ...a], { cwd: WP }).toString();
const phpEval = (code) => execFileSync('php', ['-r', `$_SERVER["HTTP_HOST"]="127.0.0.1:8080";require "wordpress/wp-load.php";${code}`], { cwd: WP }).toString();
const axeSrc = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
let failed = 0; const ok = (c, l) => { console.log((c ? 'PASS ' : 'FAIL ') + l); if (!c) failed++; };
const SETUP = `$o=get_option("ds_core_settings");update_option("ds_core_settings",array_merge(DecoStore\\Core\\Settings::defaults(),array("business_name"=>"متجر تجريبي","business_address"=>"الجزائر","business_phone"=>"0555000000","business_email"=>"t@example.test","return_policy"=>"none","delivery_time_text"=>"مدة تجريبية")));DecoStore\\Legal\\Pages::sync();DecoStore\\Legal\\Pages::publish();$l=get_theme_mod("nav_menu_locations");echo wp_json_encode(["orig"=>$o,"loc"=>$l]);`;
(async () => {
  const fx = JSON.parse(php('landing-setup.php', 'setup'));
  const before = JSON.parse(phpEval('echo wp_json_encode(array("loc"=>get_theme_mod("nav_menu_locations",array()),"orig"=>get_option("ds_core_settings")));'));
  // The footer menu location is emptied for the first part of the test; the site's own locations are restored at the end.
  const saved = { orig: before.orig, loc: before.loc };
  phpEval(SETUP.replace('DecoStore\\Legal\\Pages::publish();', 'DecoStore\\Legal\\Pages::publish();set_theme_mod("nav_menu_locations",array());'));
  const b = await chromium.launch();
  const ctx = await b.newContext({ ...devices['Pixel 5'], locale: 'ar' });
  const p = await ctx.newPage(); const errs = []; p.on('pageerror', (e) => errs.push(e.message));
  try {
    // 1. No footer menu at all: the footer bottom bar carries the links
    await p.goto(fx.url, { waitUntil: 'load' });
    const row = p.locator('.ds-footer__legal a');
    ok(await row.count() === 5, 'footer links the 5 published pages (' + await row.count() + ')');
    const names = await row.allInnerTexts();
    ok(names.some((n) => /الخصوصية/.test(n)) && names.some((n) => /شروط البيع/.test(n)), 'privacy and terms are in the footer');
    const h = await row.first().evaluate((e) => e.getBoundingClientRect().height);
    ok(h >= 44, 'footer links are at least 44px tall (' + Math.round(h) + ')');
    ok(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'no horizontal overflow');
    await p.locator('.ds-footer').scrollIntoViewIfNeeded();
    await p.screenshot({ path: OUT + '/legal-footer-phone.png' });
    await row.first().click(); await p.waitForLoadState('load');
    ok(/متجر تجريبي/.test(await p.locator('main').innerText()), 'the link opens the page with the business name');
    await p.goBack({ waitUntil: 'load' });

    // 2. Consent line under the order button
    const agree = p.locator('.ds-form-agree');
    ok(await agree.count() === 1 && await agree.locator('a').count() === 2 && (await agree.locator('a[target="_blank"][rel~="noopener"]').count()) === 2, 'order form: one line with the terms and privacy links, opening in a new tab');
    await agree.scrollIntoViewIfNeeded();
    await p.screenshot({ path: OUT + '/legal-agree-phone.png' });
    const ax = await p.evaluate(async (src) => { eval(src); const r = await axe.run(document, { rules: { 'color-contrast': { enabled: true } } }); return r.violations.filter((v) => /footer|ds-form-agree|link/.test(JSON.stringify(v.nodes.map((n) => n.target)) + v.id)).map((v) => v.id); }, axeSrc);
    ok(ax.length === 0, 'axe: no violation on the links (' + (ax.join(',') || 'none') + ')');

    // 3. A footer menu that already links one page: only the others are added
    phpEval(`$m=wp_create_nav_menu("tmp-legal-test");$pg=DecoStore\\Legal\\Pages::find("privacy");wp_update_nav_menu_item($m,0,array("menu-item-title"=>"x","menu-item-object"=>"page","menu-item-object-id"=>$pg->ID,"menu-item-type"=>"post_type","menu-item-status"=>"publish"));set_theme_mod("nav_menu_locations",array("menu-2"=>$m));`);
    await p.goto(fx.url, { waitUntil: 'load' });
    const rest = await p.locator('.ds-footer__legal a').allInnerTexts();
    ok(rest.length === 4 && !rest.some((n) => /الخصوصية/.test(n)), 'menu already links privacy: the bottom row adds only the other four');
    ok(await p.locator('.ds-footer__list a', { hasText: 'x' }).count() >= 1, 'the menu itself still shows');

    // 4. Without the terms page the line disappears
    phpEval(`wp_update_post(array("ID"=>DecoStore\\Legal\\Pages::find("terms")->ID,"post_status"=>"draft"));`);
    await p.goto(fx.url, { waitUntil: 'load' });
    ok(await p.locator('.ds-form-agree').count() === 0, 'terms unpublished: no consent line');
    ok(await p.locator('.ds-footer__legal a').allInnerTexts().then((a) => !a.some((n) => /شروط البيع/.test(n))), 'and not in the footer either');
    ok(errs.length === 0, 'no JavaScript errors');
  } catch (e) { console.log('FAIL exception', e.message); failed++; }
  // Cleanup
  phpEval(`foreach(array_keys(DecoStore\\Legal\\Templates::pages()) as $s){$g=DecoStore\\Legal\\Pages::find($s);if($g){wp_delete_post($g->ID,true);}}foreach(wp_get_nav_menus() as $m){if("tmp-legal-test"===$m->name||0===strpos($m->name,"الصفحات القانونية")){wp_delete_nav_menu($m->term_id);}}set_theme_mod("nav_menu_locations",json_decode(${JSON.stringify(JSON.stringify(saved.loc || {}))},true) ?: array());update_option("ds_core_settings",json_decode(${JSON.stringify(JSON.stringify(saved.orig))},true));delete_option("wp_page_for_privacy_policy");DecoStore\\Legal\\Pages::forget_links();`);
  php('landing-setup.php', 'cleanup');
  await b.close();
  console.log(failed ? 'FAILED ' + failed : 'ALL OK'); process.exit(failed ? 1 : 0);
})();
