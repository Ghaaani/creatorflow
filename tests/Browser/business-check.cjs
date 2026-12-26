/**
 * Browser test — Business profile & brand identity (Phase 2).
 *
 * Covers: empty state, creation and editing, client + server validation,
 * logo add/replace/remove and invalid logos (too small, too big, SVG),
 * custom colours and contrast checks, reset colours, persistence across
 * reloads, corrupted storage, profile category → wizard, brand → Results,
 * per-post overrides that never modify the profile, saved creations keeping
 * their original branding after a profile change, XSS / unsafe URLs, profile
 * deletion, dashboard card + checklist, and for each page in ar/fr/en at
 * 390–1440 px with long content: overflow, console errors, failed requests,
 * untranslated keys.
 *
 *   php artisan serve --port=8000
 *   node tests/Browser/business-check.cjs      # or BASE=http://host:port
 */
const path = require('path');
const { chromium } = require('playwright');

const BASE = process.env.BASE || 'http://127.0.0.1:8000';
const FIX = path.join(__dirname, 'fixtures');
const KEY = 'cf.business.v1';
let checks = 0, fails = 0;
const ok = (cond, msg) => { checks++; if (!cond) { fails++; console.log('FAIL', msg); } };
const go = (p, uri, lang = 'fr') => p.goto(`${BASE}${uri}${uri.includes('?') ? '&' : '?'}lang=${lang}`, { waitUntil: 'networkidle' });
const profile = (p) => p.evaluate((k) => JSON.parse(sessionStorage.getItem(k) || 'null')?.items?.[0] ?? null, KEY);
const visible = (p, s) => p.isVisible(s);
const save = async (p) => { await p.click('[data-action="save"]'); await p.waitForTimeout(600); };
const brandOf = (p, scope) => p.evaluate((s) => {
  const art = document.querySelector(`${s} .cfd`);
  const cs = getComputedStyle(art);
  return {
    business: art.querySelector('[data-cfd="business"]')?.textContent.trim() ?? null,
    contact: art.querySelector('[data-cfd="contact"]')?.textContent.trim() ?? '',
    logo: Boolean(art.querySelector('.cfd-mark.has-logo img')),
    primary: (art.style.getPropertyValue('--c-primary') || cs.getPropertyValue('--c-primary')).trim().toLowerCase(),
  };
}, scope);

(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(e.message));
  // 422s are the expected server-validation answers; the beforeunload notice is
  // the wizard's intended leave warning when this test navigates away from a filled draft.
  p.on('console', (m) => m.type() === 'error' && !/422|beforeunload/.test(m.text()) && errors.push(m.text()));
  p.on('dialog', (d) => d.accept());

  // ---------- Empty state ----------
  await go(p, '/app/business');
  await p.evaluate(() => sessionStorage.clear());
  await go(p, '/app/business');
  ok(await visible(p, '[data-business-empty]'), 'empty state shown without a profile');
  ok(!(await visible(p, '[data-business-form]')), 'form hidden in empty state');
  await go(p, '/app');
  ok((await p.textContent('[data-dash-business]')).length > 0, 'dashboard shows a business card without profile');
  ok(await p.locator('[data-dash-business] a[href*="/app/business"]').count() > 0, 'dashboard links to the profile');

  // ---------- Validation ----------
  await go(p, '/app/business');
  await p.click('[data-action="start"]');
  ok(await visible(p, '[data-business-form]'), 'start opens the form');
  await save(p);
  ok(await visible(p, '[data-error-summary]'), 'empty name: error summary');
  ok(await p.getAttribute('#bz-name', 'aria-invalid') === 'true', 'empty name: field flagged');
  ok((await profile(p)) === null, 'invalid profile not stored');

  await p.fill('#bz-name', 'Atlas Parfums');
  await p.selectOption('#bz-category', 'fashion');
  for (const [sel, bad, field] of [
    ['#bz-whatsapp', '0612345678', 'contact.whatsapp'],
    ['#bz-website', 'javascript:alert(1)', 'contact.website'],
    ['#bz-email', 'nope@', 'contact.email'],
    ['#bz-instagram', '<img src=x onerror=alert(1)>', 'social.instagram'],
    ['#bz-facebook', 'https://evil.example/page', 'social.facebook'],
    ['#bz-other', 'data:text/html,<script>alert(1)</script>', 'social.other'],
  ]) {
    await p.fill(sel, bad);
    await save(p);
    ok(await p.getAttribute(sel, 'aria-invalid') === 'true', `${field} rejected: ${bad}`);
    ok((await profile(p)) === null, `${field} invalid value not stored`);
    await p.fill(sel, '');
  }

  // ---------- Logo ----------
  await p.setInputFiles('#bz-logo', path.join(FIX, 'tiny.png'));
  await p.waitForTimeout(400);
  ok(await visible(p, '[data-error-for="logo"]'), 'logo smaller than 64 px rejected');
  await p.setInputFiles('#bz-logo', { name: 'evil.svg', mimeType: 'image/svg+xml', buffer: Buffer.from('<svg xmlns="http://www.w3.org/2000/svg" onload="window.__pwned=1"><rect width="200" height="200"/></svg>') });
  await p.waitForTimeout(400);
  ok(await visible(p, '[data-error-for="logo"]'), 'SVG logo rejected');
  await p.setInputFiles('#bz-logo', { name: 'big.png', mimeType: 'image/png', buffer: Buffer.alloc(3 * 1024 * 1024, 7) });
  await p.waitForTimeout(400);
  ok(await visible(p, '[data-error-for="logo"]'), 'logo over 2 MB rejected');
  ok(await p.locator('[data-logo-preview] img').count() === 0, 'no preview after invalid logos');
  await p.setInputFiles('#bz-logo', path.join(FIX, 'logo.png'));
  await p.waitForSelector('[data-logo-preview] img');
  ok(!(await visible(p, '[data-error-for="logo"]')), 'valid logo clears the error');
  ok(await visible(p, '[data-action="remove-logo"]'), 'remove button offered');

  // ---------- Colours & contrast ----------
  await p.click('label.cf-choice:has(input[value="custom"])');
  await p.fill('#bz-primary-hex', '#808080');
  await p.locator('#bz-primary-hex').dispatchEvent('change');
  await p.waitForTimeout(200);
  ok(await p.locator('[data-contrast="large"], [data-contrast="low"]').count() > 0, 'mid-tone primary flagged as weaker contrast');
  ok(await visible(p, '[data-contrast-tip]'), 'contrast tip shown for weaker contrast');
  await p.click('[data-action="reset-colors"]');
  await p.waitForTimeout(200);
  const preset = await p.evaluate(() => JSON.parse(document.getElementById('cf-workspace-config').textContent).businessStore.presets.fashion.primary.toLowerCase());
  ok((await p.inputValue('#bz-primary-hex')).toLowerCase() === preset, 'reset colours restores the category preset');
  await p.fill('#bz-primary-hex', '#0E5E4E');
  await p.locator('#bz-primary-hex').dispatchEvent('change');
  await p.fill('#bz-secondary-hex', '#F4EBDD');
  await p.locator('#bz-secondary-hex').dispatchEvent('change');
  await p.waitForTimeout(200);
  ok(await p.locator('[data-contrast] [data-contrast="good"]').count() === 2, 'dark primary: both checks very readable');
  ok(!(await visible(p, '[data-contrast-tip]')), 'contrast tip hidden when readable');
  ok(await p.locator('[data-brand-preview] .cfd').count() >= 1, 'live brand preview rendered');

  // ---------- Save ----------
  await p.fill('#bz-whatsapp', '+212 0 00 00 00 00');
  await p.fill('#bz-website', 'https://atlas.example.ma');
  await p.fill('#bz-instagram', '@atlas.parfums');
  await p.fill('#bz-city', 'Fès');
  await p.selectOption('#bz-adcontact', 'instagram');
  await p.click('label.cf-pill:has(input[name="tone"][value="luxury"])');
  await p.fill('[name="instructions"]', 'Toujours mentionner la livraison gratuite.');
  await save(p);
  let pr = await profile(p);
  ok(pr && pr.name === 'Atlas Parfums' && pr.category === 'fashion', 'profile saved');
  ok(pr?.brand.mode === 'custom' && pr.brand.primary.toLowerCase() === '#0e5e4e', 'custom colours saved');
  ok(pr?.logo?.src?.startsWith('data:image/') && pr.logo.src.length <= 200 * 1024, 'logo stored as small data URL');
  ok(pr?.social.instagram === 'atlas.parfums', 'instagram handle normalised');
  ok(pr?.tone === 'luxury' && pr?.ad_contact === 'instagram', 'tone and ad contact saved');
  ok(!pr?.demo, 'user profile is not flagged as demo');

  await go(p, '/app/business');
  ok(await p.inputValue('#bz-name') === 'Atlas Parfums', 'profile survives reload');
  ok(await p.locator('[data-logo-preview] img').count() === 1, 'logo survives reload');
  ok(!(await visible(p, '[data-business-empty]')), 'no empty state once saved');

  // ---------- Profile → wizard ----------
  await go(p, '/app/create');
  await p.evaluate(() => sessionStorage.removeItem('cf.wizard.draft.v1'));
  await go(p, '/app/create');
  ok(await p.isChecked('input[name="category"][value="fashion"]'), 'wizard defaults to the profile category');
  await p.click('[data-action="next"]');
  await p.fill('#wiz-name', 'Caftan Brodé');
  await p.click('[data-action="next"]');
  await p.waitForTimeout(200);
  ok((await p.textContent('[data-brand-name]')).includes('Atlas Parfums'), 'wizard branding panel shows business name');
  ok(await p.locator('[data-brand-mark] img').count() === 1, 'wizard branding panel shows logo');
  ok(await p.isChecked('input[name="prefs.tone"][value="luxury"]'), 'wizard tone defaults to profile tone');
  ok((await p.inputValue('[name="prefs.instructions"]')).includes('livraison'), 'wizard instructions default to profile instructions');
  ok(await p.inputValue('#wiz-brand-contact') === 'instagram', 'wizard contact defaults to profile ad contact');

  // ---------- Brand → Results (with profile colours) ----------
  await p.click('[data-action="next"]');
  await p.click('[data-action="generate"]');
  await p.waitForURL(/results/, { timeout: 10000 });
  await p.waitForLoadState('networkidle');
  const r1 = await brandOf(p, '.cf-proposal:nth-of-type(1)');
  ok(r1.business === 'Atlas Parfums', `results show business name (${r1.business})`);
  ok(r1.logo, 'results show logo');
  ok(r1.primary === '#0e5e4e', `results use profile primary (${r1.primary})`);
  ok(r1.contact.includes('atlas.parfums') && !r1.contact.includes('600000000'), `results show only the chosen contact (${r1.contact})`);

  // Save the creation to compare later.
  await p.locator('.cf-proposal').nth(0).locator('.cf-select-btn').click();
  await p.click('[data-action="save-creation"]');
  await p.waitForSelector('[data-saved-link]:not([hidden])');
  const savedHref = await p.getAttribute('[data-saved-link]', 'href');

  // ---------- Per-post overrides never modify the profile ----------
  await go(p, '/app/create');
  await p.evaluate(() => sessionStorage.removeItem('cf.wizard.draft.v1'));
  await go(p, '/app/create');
  await p.click('[data-action="next"]');
  await p.fill('#wiz-name', 'Caftan Brodé');
  await p.click('[data-action="next"]');
  await p.selectOption('#wiz-brand-colors', 'category');
  await p.selectOption('#wiz-brand-contact', 'none');
  await p.click('label.cf-pill:has(input[name="prefs.tone"][value="friendly"])');
  await p.click('[data-action="next"]');
  await p.click('[data-action="generate"]');
  await p.waitForURL(/results/, { timeout: 10000 });
  await p.waitForLoadState('networkidle');
  const r2 = await brandOf(p, '.cf-proposal:nth-of-type(1)');
  ok(r2.primary !== '#0e5e4e', 'override: category colours used for this post');
  ok(!r2.contact.includes('atlas.parfums'), 'override: no contact on this post');
  pr = await profile(p);
  ok(pr.brand.primary.toLowerCase() === '#0e5e4e' && pr.ad_contact === 'instagram' && pr.tone === 'luxury', 'overrides did not modify the profile');

  // ---------- Saved creation keeps its original branding ----------
  await go(p, '/app/business');
  await p.fill('#bz-name', 'Maison Nouvelle');
  await p.fill('#bz-primary-hex', '#7A1F3D');
  await p.locator('#bz-primary-hex').dispatchEvent('change');
  await p.click('[data-action="remove-logo"]');
  await save(p);
  pr = await profile(p);
  ok(pr.name === 'Maison Nouvelle' && pr.logo === null, 'profile edited and logo removed');
  await p.goto(`${savedHref}${savedHref.includes('?') ? '&' : '?'}lang=fr`, { waitUntil: 'networkidle' });
  const kept = await brandOf(p, 'main');
  ok(kept.business === 'Atlas Parfums' && kept.logo && kept.primary === '#0e5e4e', `saved creation keeps original branding (${JSON.stringify(kept)})`);
  await go(p, '/app');
  ok((await p.textContent('[data-dash-business]')).includes('Maison Nouvelle'), 'dashboard shows edited business name');
  ok(await p.locator('[data-dash-setup] [data-item]').count() >= 5 || await p.locator('[data-dash-setup] li').count() >= 5, 'dashboard checklist rendered');

  // ---------- XSS in free text ----------
  await go(p, '/app/business');
  const evil = '<img src=x onerror="window.__pwned=1">';
  await p.fill('#bz-name', evil);
  await p.fill('#bz-tagline', '<script>window.__pwned=1</script>');
  await save(p);
  for (const uri of ['/app/business', '/app', '/app/create']) {
    await go(p, uri);
    await p.waitForTimeout(200);
    ok(!(await p.evaluate(() => window.__pwned)), `no script execution on ${uri}`);
    ok(await p.locator('img[src="x"]').count() === 0, `no injected element on ${uri}`);
  }
  await go(p, '/app/business');
  await p.fill('#bz-name', 'Atlas Parfums');
  await p.fill('#bz-tagline', '');
  await save(p);

  // ---------- Corrupted storage ----------
  for (const [label, raw] of [
    ['not JSON', '{oops'],
    ['wrong version', JSON.stringify({ v: 99, items: [{ name: 'X' }] })],
    ['invalid record', JSON.stringify({ v: 1, seedVersion: 1, items: [{ name: '', category: 'casino', social: 'x' }] })],
  ]) {
    await p.evaluate(([k, v]) => sessionStorage.setItem(k, v), [KEY, raw]);
    const before = errors.length;
    await go(p, '/app/business');
    ok(errors.length === before, `corrupted storage (${label}): no page error`);
    ok(await visible(p, '[data-business-empty]'), `corrupted storage (${label}): falls back to empty state`);
    await go(p, '/app/create');
    ok(errors.length === before, `corrupted storage (${label}): wizard still works`);
  }

  // ---------- Fictional example vs delete ----------
  await go(p, '/app/business');
  await p.click('[data-action="load-demo"]');
  await p.waitForTimeout(400);
  pr = await profile(p);
  ok(pr?.demo === true && pr.name === 'Dar Al Misk', 'example profile loaded and flagged');
  ok(await visible(p, '[data-example-note]'), 'example profile clearly labelled');
  await p.click('[data-action="reset-profile"]');
  await p.waitForTimeout(400);
  const confirm = p.locator('#cf-business-reset .btn-danger, #cf-business-reset [data-action="confirm-reset"]').first();
  if (await confirm.count()) { await confirm.click(); await p.waitForTimeout(500); }
  ok((await profile(p)) === null, 'profile deleted after confirmation');

  ok(errors.length === 0, `console errors: ${errors.join(' | ')}`);
  await ctx.close();

  // ---------- Long content, responsive, translations ----------
  const long = {
    v: 1, seedVersion: 1, items: [{
      name: 'Établissements Atlas Parfums & Cosmétiques Traditionnels Fès', category: 'perfume',
      tagline: 'Parfums marocains authentiques, faits main depuis trois générations',
      description: 'D'.repeat(1) + 'escription '.repeat(27), logo: null,
      brand: { mode: 'custom', primary: '#0E5E4E', secondary: '#F4EBDD', accent: '#F2C14E' },
      contact: { phone: '+212 0 00 00 00 00', whatsapp: '+212 0 00 00 00 00', email: 'very.long.address.for.testing@atlas-parfums.example.ma', website: 'https://www.atlas-parfums-cosmetiques.example.ma/boutique/fes' },
      address: 'Derb Sidi Ahmed Chaoui, Talaa Kebira, Médina', city: 'Fès',
      social: { facebook: 'atlas.parfums.cosmetiques.traditionnels', instagram: 'atlas.parfums.cosmetiques', tiktok: 'atlasparfums', other: 'https://linktr.ee/atlasparfumscosmetiques' },
      language: 'fr', tone: 'luxury', ad_contact: 'website', audience: 'Femmes et hommes 25–55 ans', instructions: 'I'.repeat(300),
    }],
  };
  for (const lang of ['ar', 'fr', 'en']) {
    for (const w of [390, 768, 1024, 1280, 1440]) {
      const c = await b.newContext({ viewport: { width: w, height: 900 } });
      const pg = await c.newPage();
      const errs = [], bad = [];
      pg.on('pageerror', (e) => errs.push(e.message));
      pg.on('console', (m) => m.type() === 'error' && errs.push(m.text()));
      pg.on('response', (r) => r.status() >= 400 && bad.push(`${r.status()} ${r.url()}`));
      await pg.goto(`${BASE}/app/business?lang=${lang}`, { waitUntil: 'networkidle' });
      await pg.evaluate(([k, v]) => { sessionStorage.clear(); sessionStorage.setItem(k, v); }, [KEY, JSON.stringify(long)]);
      for (const uri of ['/app/business', '/app', '/app/create']) {
        await pg.goto(`${BASE}${uri}?lang=${lang}`, { waitUntil: 'networkidle' });
        if (uri === '/app/create') { await pg.click('[data-action="next"]'); await pg.fill('#wiz-name', 'Oud'); await pg.click('[data-action="next"]'); }
        await pg.waitForTimeout(150);
        const tag = `${lang} ${w}px ${uri}`;
        const over = await pg.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        ok(over <= 0, `${tag} horizontal overflow +${over}px`);
        const keys = await pg.evaluate(() => document.body.innerText.match(/\b(common|marketing|app|options|designs|wizard|products|creations|history|business)\.[a-z_]+\.[a-z_.]+/g) || []);
        ok(keys.length === 0, `${tag} untranslated keys ${keys.join(',')}`);
        ok((await pg.evaluate(() => document.documentElement.dir)) === (lang === 'ar' ? 'rtl' : 'ltr'), `${tag} direction`);
      }
      ok(errs.length === 0, `${lang} ${w}px console errors: ${errs.join(' | ')}`);
      ok(bad.length === 0, `${lang} ${w}px failed requests: ${bad.join(' | ')}`);
      await c.close();
    }
  }

  console.log(`checks=${checks} failures=${fails}`);
  await b.close();
  process.exit(fails ? 1 : 0);
})();
