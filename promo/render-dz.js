const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1080, height: 1920 } });
  await p.goto('file://' + __dirname + '/dz.html');
  await p.evaluate(() => document.getAnimations().forEach(a => a.pause()));
  const FPS = 30, N = 45 * FPS, out = process.argv[3] || 'framesdz';
  require('fs').mkdirSync(out, { recursive: true });
  const only = process.argv[2] && process.argv[2] !== 'all' ? process.argv[2].split(',') : null;
  for (let i = 0; i < N; i++) {
    if (only && !only.includes(String(i))) continue;
    await p.evaluate(t => { document.getAnimations().forEach(a => { a.currentTime = t; }); window.onFrame && window.onFrame(t); }, i / FPS * 1000);
    await p.screenshot({ path: `${out}/f${String(i).padStart(4, '0')}.jpg`, type: 'jpeg', quality: 92 });
  }
  await b.close();
})();
