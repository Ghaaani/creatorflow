/**
 * Browser layout regression check (Phase 2 audit fixes).
 *
 * Checks Home, Dashboard, Results and the design gallery in ar/fr/en at
 * 390, 768, 1024, 1280, 1400, 1440 and 1536 px for: html dir, JS errors,
 * failed asset requests, untranslated keys, horizontal overflow, language
 * dropdowns staying inside the viewport, the regenerate modal title (A/B/C)
 * and long-title truncation.
 *
 * Requires Playwright (preinstalled in the dev container) and a running app:
 *   php artisan serve --port=8000
 *   node tests/Browser/layout-check.cjs            # or BASE=http://host:port
 * Exits with code 1 if any check fails.
 */
const { chromium } = require('playwright');
const BASE = process.env.BASE || 'http://127.0.0.1:8000';
(async () => {
  const b = await chromium.launch();
  let fails = 0, checks = 0;
  const fail = (m) => { fails++; console.log('FAIL', m); };
  const widths = [390, 768, 1024, 1280, 1400, 1440, 1536];
  const pages = ['/', '/app', '/app/create', '/app/results', '/prototype/designs'];
  for (const w of widths) for (const l of ['ar', 'fr', 'en']) {
    const ctx = await b.newContext({ viewport: { width: w, height: 900 } });
    const p = await ctx.newPage();
    for (const path of pages) {
      const errs = [], bad = [];
      p.removeAllListeners();
      p.on('console', m => m.type() === 'error' && errs.push(m.text()));
      p.on('pageerror', e => errs.push(e.message));
      p.on('response', r => r.status() >= 400 && bad.push(r.status() + ' ' + r.url()));
      await p.goto(`${BASE}${path}?lang=${l}`, { waitUntil: 'networkidle' });
      checks++;
      const tag = `${w} ${l} ${path}`;
      const dir = await p.evaluate(() => document.documentElement.dir);
      if (dir !== (l === 'ar' ? 'rtl' : 'ltr')) fail(`${tag} dir=${dir}`);
      if (errs.length) fail(`${tag} js: ${errs.join(' | ')}`);
      if (bad.length) fail(`${tag} assets: ${bad.join(' | ')}`);
      const sw = await p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      if (sw > 0) fail(`${tag} horizontal overflow +${sw}px`);
      if (!path.startsWith('/prototype')) {
        const keys = await p.evaluate(() => document.body.innerText.match(/\b(common|marketing|app|options|designs)\.[a-z_]+\.[a-z_.]+/g) || []);
        if (keys.length) fail(`${tag} untranslated keys: ${[...new Set(keys)].join(', ')}`);
      }
      // Open every visible language dropdown: menu must stay inside the viewport and not create scroll
      const toggles = await p.$$('.cf-lang [data-bs-toggle="dropdown"]');
      for (const t of toggles) {
        if (!(await t.isVisible())) continue;
        await t.scrollIntoViewIfNeeded(); await t.click(); await p.waitForTimeout(150);
        const r = await p.evaluate(() => {
          const m = document.querySelector('.cf-lang .dropdown-menu.show'); if (!m) return 'not opened';
          const bb = m.getBoundingClientRect(), W = document.documentElement.clientWidth;
          const s = document.documentElement.scrollWidth - W;
          return (bb.left < 0 || bb.right > W) ? `menu outside viewport [${Math.round(bb.left)},${Math.round(bb.right)}] W=${W}` : (s > 0 ? `scroll +${s}` : 'ok');
        });
        checks++;
        if (r !== 'ok') fail(`${tag} dropdown ${r}`);
        await p.keyboard.press('Escape'); await p.waitForTimeout(100);
      }
      if (path === '/app/results') {
        for (const letter of ['A', 'B', 'C']) {
          const btn = p.locator(`.cf-tool-btn[data-letter="${letter}"]`);
          await btn.scrollIntoViewIfNeeded(); await btn.click();
          await p.waitForSelector('#cf-regen-modal.show');
          const title = await p.textContent('#cf-regen-title');
          checks++;
          if (!title.includes(letter) || title.includes('__LETTER__')) fail(`${tag} regen title "${title}"`);
          await p.waitForTimeout(350); await p.click('#cf-regen-modal [data-bs-dismiss="modal"]'); await p.waitForSelector('#cf-regen-modal', { state: 'hidden' });
        }
        // Long-text truncation: results bar name + topbar title
        await p.locator('.cf-select-btn').first().scrollIntoViewIfNeeded();
        await p.locator('.cf-select-btn').first().click();
        const tr = await p.evaluate(() => {
          const long = 'Proposition A · ' + 'Très long nom de design pour vérifier la troncature '.repeat(4);
          document.querySelector('[data-bar-name]').textContent = long;
          document.querySelector('.cf-topbar-title').textContent = long;
          const W = document.documentElement.clientWidth;
          const bar = document.querySelector('#cf-results-bar').getBoundingClientRect();
          const tb = document.querySelector('.cf-topbar').getBoundingClientRect();
          const t = document.querySelector('.cf-topbar-title');
          return { overflow: document.documentElement.scrollWidth - W, barOk: bar.right <= W + 1 && bar.left >= -1, topOk: tb.right <= W + 1, titleTruncated: t.scrollWidth > t.clientWidth };
        });
        checks++;
        if (tr.overflow > 0 || !tr.barOk || !tr.topOk || !tr.titleTruncated) fail(`${tag} truncation ${JSON.stringify(tr)}`);
      }
    }
    await ctx.close();
  }
  console.log(`checks=${checks} failures=${fails}`);
  await b.close();
  process.exit(fails ? 1 : 0);
})();
