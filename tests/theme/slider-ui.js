// Homepage slider behaviour. Needs two slides set in the Customizer (the runner sets them).
// node slider-ui.js  (from the folder that contains wordpress/)
const { chromium, devices } = require('playwright');
const { execFileSync } = require('child_process');
const WP = process.cwd(); const B = 'http://127.0.0.1:8080/';
const phpEval = (code) => execFileSync('php', ['-r', `$_SERVER["HTTP_HOST"]="127.0.0.1:8080";require "wordpress/wp-load.php";${code}`], { cwd: WP }).toString();
let failed = 0; const ok = (c, l) => { console.log((c ? 'PASS ' : 'FAIL ') + l); if (!c) failed++; };
const active = (p) => p.evaluate(() => [...document.querySelectorAll('.ds-slide')].findIndex((s) => s.classList.contains('is-active')));
(async () => {
  const before = JSON.parse(phpEval('$k=["ds_slide_1_image","ds_slide_2_title","ds_slide_2_accent","ds_slide_2_image","ds_slide_3_title","ds_slide_3_image"];$o=[];foreach($k as $x){$o[$x]=get_theme_mod($x,null);}echo wp_json_encode($o);'));
  phpEval('$i=get_posts(["post_type"=>"attachment","post_mime_type"=>"image","numberposts"=>2,"fields"=>"ids"]);set_theme_mod("ds_slide_1_image",$i[0]);set_theme_mod("ds_slide_2_title","شريحة اختبار");set_theme_mod("ds_slide_2_image",$i[1]);set_theme_mod("ds_slide_3_title","بدون صورة");remove_theme_mod("ds_slide_3_image");');
  const b = await chromium.launch();
  try {
    const p = await (await b.newContext({ ...devices['Pixel 5'], locale: 'ar' })).newPage(); const errs = []; p.on('pageerror', (e) => errs.push(e.message));
    await p.goto(B, { waitUntil: 'networkidle' });
    ok(await p.locator('.ds-slide').count() === 2, 'a slide without an image is not shown (2 of 3)');
    ok(await p.locator('h1').count() === 1 && await p.locator('.ds-slide h2').count() === 1, 'one h1 (first slide), the others h2');
    ok(await p.locator('.ds-slide__image').first().getAttribute('fetchpriority') === 'high' && await p.locator('.ds-slide__image').nth(1).getAttribute('loading') === 'lazy', 'first image high priority, the next lazy');
    ok(await active(p) === 0, 'starts on slide 1');
    await p.mouse.move(1, 700); await p.waitForTimeout(6600);
    ok(await active(p) === 1, 'advances by itself after 6 s');
    ok(await p.locator('.ds-slide').first().evaluate((e) => e.inert === true), 'hidden slide is inert (no hidden links in the tab order)');
    await p.locator('[data-ds-slider-toggle]').click(); await p.mouse.move(1, 1500);
    const at = await active(p); await p.waitForTimeout(6600);
    ok(await active(p) === at && /تشغيل/.test(await p.locator('[data-ds-slider-toggle]').getAttribute('aria-label')), 'pause button stops it and says "play"');
    await p.locator('[data-ds-slide-to="0"]').click();
    ok(await active(p) === 0 && await p.locator('[data-ds-slide-to="0"]').getAttribute('aria-current') === 'true', 'dot goes to its slide and is marked current');
    await p.locator('[data-ds-slide-to="0"]').focus(); await p.keyboard.press('ArrowLeft');
    ok(await active(p) === 1, 'keyboard: left arrow goes forward on an RTL page');
    ok(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'no horizontal overflow on a phone');
    ok(errs.length === 0, 'no JavaScript errors');
    const r = await (await b.newContext({ ...devices['Pixel 5'], locale: 'ar', reducedMotion: 'reduce' })).newPage();
    await r.goto(B, { waitUntil: 'networkidle' }); await r.mouse.move(1, 1500); await r.waitForTimeout(6600);
    ok(await active(r) === 0, 'reduced motion: no automatic change');
    const n = await (await b.newContext({ ...devices['Pixel 5'], locale: 'ar', javaScriptEnabled: false })).newPage();
    await n.goto(B + '#ds-slide-2', { waitUntil: 'load' });
    ok(await n.locator('#ds-slide-2').isVisible() && !(await n.locator('#ds-slide-1').isVisible()), 'without JavaScript the dots still show their slide');
  } catch (e) { console.log('FAIL exception', e.message); failed++; }
  phpEval(`foreach(json_decode(${JSON.stringify(JSON.stringify(before))},true) as $k=>$v){ if(null===$v){remove_theme_mod($k);}else{set_theme_mod($k,$v);} }`);
  await b.close(); console.log(failed ? 'FAILED ' + failed : 'ALL OK'); process.exit(failed ? 1 : 0);
})();
