const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1920, height: 1080 } });
  await p.goto('file://' + __dirname + '/index.html');
  await p.evaluate(() => document.getAnimations().forEach(a => a.pause()));
  const FPS = 30, N = 30 * FPS;
  require('fs').mkdirSync('frames', { recursive: true });
  const only = process.argv[2];
  for (let i = 0; i < N; i++) {
    if (only && !only.split(',').includes(String(i))) continue;
    const t = i / FPS * 1000;
    await p.evaluate(t => document.getAnimations().forEach(a => { a.currentTime = t; }), t);
    await p.screenshot({ path: `frames/f${String(i).padStart(4, '0')}.jpg`, type: 'jpeg', quality: 92 });
  }
  await b.close();
})();
