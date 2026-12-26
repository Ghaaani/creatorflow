/**
 * Browser test — Account settings, Language and Security (Phase 2).
 *
 * Covers: demo defaults (empty state), validation and feedback, live preview
 * of identity and display preferences, saving and applying them on every
 * page (top bar, greeting, <html> attributes), reverting unsaved previews,
 * reset to demo values, corrupted storage, no password/credential in
 * storage, the disabled password preview, the confirmed demo-data reset,
 * the interface language preference (ar/fr/en/automatic, RTL/LTR, shared with
 * the top-bar menu), interface vs post language, settings never touching the
 * business profile or saved creations, and for each settings page in ar/fr/en
 * at 390–1440 px (plus large text / compact density): overflow, console
 * errors, failed requests, untranslated keys.
 *
 *   php artisan serve --port=8000
 *   node tests/Browser/settings-check.cjs      # or BASE=http://host:port
 */
const { chromium } = require('playwright');

const BASE = process.env.BASE || 'http://127.0.0.1:8000';
const KEY = 'cf.account.v1';
let checks = 0, fails = 0;
const ok = (cond, msg) => { checks++; if (!cond) { fails++; console.log('FAIL', msg); } };
const go = (p, uri, lang) => p.goto(`${BASE}${uri}${lang ? `${uri.includes('?') ? '&' : '?'}lang=${lang}` : ''}`, { waitUntil: 'networkidle' });
const account = (p) => p.evaluate((k) => JSON.parse(sessionStorage.getItem(k) || 'null')?.items?.[0] ?? null, KEY);
const raw = (p, k) => p.evaluate((key) => sessionStorage.getItem(key), k);
const html = (p, attr) => p.evaluate((a) => document.documentElement.getAttribute(a), attr);
const save = async (p) => { await p.click('[data-action="save"]'); await p.waitForTimeout(600); };

(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext({ viewport: { width: 1280, height: 900 }, locale: 'en-US' });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(e.message));
  // 422s are expected validation answers; beforeunload notices come from the intended leave warning.
  p.on('console', (m) => m.type() === 'error' && !/422|beforeunload/.test(m.text()) && errors.push(m.text()));
  p.on('dialog', (d) => d.accept());

  // ---------- Seed a business profile and a saved creation (must never change) ----------
  await go(p, '/app/business', 'fr');
  await p.evaluate(() => sessionStorage.clear());
  await go(p, '/app/business', 'fr');
  await p.click('[data-action="load-demo"]');
  await p.waitForTimeout(300);
  // Persist the example creations (stored snapshots) exactly as the store does.
  await p.evaluate(() => {
    const cfg = JSON.parse(document.getElementById('cf-workspace-config').textContent).creationStore;
    sessionStorage.setItem(cfg.key, JSON.stringify({ v: 1, seedVersion: cfg.seedVersion, items: cfg.seeds }));
  });
  await go(p, '/app/creations', 'fr');
  const bizBefore = await raw(p, 'cf.business.v1');
  const creaBefore = await raw(p, 'cf.creations.v1');
  ok(bizBefore && JSON.parse(bizBefore).items[0].language === 'ary', 'business example profile seeded (Darija posts)');
  ok(creaBefore && JSON.parse(creaBefore).items.length > 0, 'saved creations present');

  // ---------- Account: demo defaults ----------
  await go(p, '/app/settings', 'fr');
  ok(await p.isVisible('[data-defaults-note]'), 'defaults note shown before personalising');
  ok(await p.inputValue('#set-name') === 'Salma Benali', 'demo display name prefilled');
  ok(!(await p.isVisible('[data-action="reset-account"]')), 'no reset button while using demo values');
  ok((await p.inputValue('#set-email')) === 'salma@example.org' && await p.getAttribute('#set-email', 'readonly') !== null, 'email is fictional and read-only');
  ok((await p.textContent('[data-post-language]')).includes('Darija'), 'account page shows post language from business profile');
  ok((await account(p)) === null, 'nothing stored before saving');

  // ---------- Validation ----------
  await p.fill('#set-name', '');
  await save(p);
  ok(await p.isVisible('[data-error-summary]'), 'empty name: error summary');
  ok(await p.getAttribute('#set-name', 'aria-invalid') === 'true', 'empty name: field flagged');
  ok((await p.textContent('[data-error-for="display_name"]')).length > 0, 'empty name: message');
  await p.fill('#set-name', '<b>Amina</b>');
  await save(p);
  ok(await p.getAttribute('#set-name', 'aria-invalid') === 'true', 'markup in name rejected');
  await p.fill('#set-name', 'Amina El Idrissi');
  await p.evaluate(() => { document.getElementById('set-role').value = 'r'.repeat(41); });
  await save(p);
  ok(await p.getAttribute('#set-role', 'aria-invalid') === 'true', 'role over 40 chars rejected');
  ok((await account(p)) === null, 'invalid settings never stored');

  // ---------- Live preview ----------
  await p.fill('#set-role', 'Responsable marketing');
  ok((await p.textContent('[data-preview-avatar]')) === 'AE', 'preview initials follow the name');
  ok((await p.textContent('[data-preview-role]')) === 'Responsable marketing', 'preview role');
  await p.click('label.cf-set-swatch:nth-child(3)');
  ok((await p.getAttribute('[data-preview-avatar]', 'style')).includes('rgb(14, 107, 92)'), 'preview colour follows the swatch');
  await p.click('label.cf-choice:has(input[name="prefs.text_size"][value="large"])');
  ok(await html(p, 'data-text-size') === 'large', 'large text previews immediately');
  await p.click('label.cf-choice:has(input[name="prefs.density"][value="compact"])');
  ok(await html(p, 'data-density') === 'compact', 'compact density previews immediately');

  // ---------- Save ----------
  await save(p);
  let acc = await account(p);
  ok(acc && acc.display_name === 'Amina El Idrissi' && acc.role === 'Responsable marketing' && acc.avatar_color === '#0E6B5C', 'settings saved');
  ok(acc && acc.prefs.text_size === 'large' && acc.prefs.density === 'compact' && acc.prefs.motion === 'system', 'display preferences saved');
  ok(acc && JSON.stringify(Object.keys(acc).sort()) === JSON.stringify(['avatar_color', 'created_at', 'display_name', 'id', 'prefs', 'role', 'updated_at']), 'only whitelisted fields stored');
  ok(await p.isVisible('[data-action="reset-account"]'), 'reset offered once personalised');
  ok(!(await p.isVisible('[data-defaults-note]')), 'defaults note hidden once personalised');
  ok((await p.textContent('[data-account-initials]')) === 'AE', 'top bar initials updated');

  // Applied on every page, before scripts (inline head script) and in the account menu/greeting.
  await go(p, '/app', 'fr');
  ok(await html(p, 'data-text-size') === 'large' && await html(p, 'data-density') === 'compact', 'preferences applied on the dashboard');
  ok((await p.textContent('[data-account-first]')) === 'Amina', 'dashboard greeting uses the display name');
  ok((await p.textContent('[data-account-name]')) === 'Amina El Idrissi', 'account menu shows the display name');
  ok((await p.getAttribute('[data-account-initials]', 'style')).includes('rgb(14, 107, 92)'), 'top bar avatar colour');
  const early = await p.evaluate(async (u) => {
    const r = await fetch(u); const t = await r.text();
    return /sessionStorage\.getItem\('cf\.account\.v1'\)/.test(t.split('</head>')[0]);
  }, `${BASE}/app/products`);
  ok(early, 'preferences script runs in <head> (no flash)');

  // Unsaved preview is not kept when leaving.
  await go(p, '/app/settings', 'fr');
  await p.click('label.cf-choice:has(input[name="prefs.text_size"][value="normal"])');
  ok(await html(p, 'data-text-size') === null, 'unsaved change previews');
  await go(p, '/app/products', 'fr');
  ok(await html(p, 'data-text-size') === 'large', 'unsaved preview discarded after leaving');

  // ---------- No credentials in browser storage ----------
  const allStorage = await p.evaluate(() => Object.keys(sessionStorage).map((k) => k + '=' + sessionStorage.getItem(k)).join('\n') + Object.keys(localStorage).join(','));
  ok(!/password|passwd|token|secret/i.test(allStorage), 'no password, token or secret in browser storage');
  ok(!(await raw(p, KEY)).includes('@'), 'no e-mail address in the account record');

  // ---------- Business profile and creations untouched ----------
  ok(await raw(p, 'cf.business.v1') === bizBefore, 'saving settings did not modify the business profile');
  ok(await raw(p, 'cf.creations.v1') === creaBefore, 'saving settings did not modify saved creations');

  // ---------- Language ----------
  await go(p, '/app/settings/language', 'fr');
  ok(await p.isChecked('input[name="ui_locale"][value="fr"]'), 'current interface language checked');
  ok((await p.textContent('[data-post-language]')).includes('Darija'), 'post language read from business profile');
  ok((await p.textContent('[data-post-language-source]')).length > 0, 'post language source explained');
  await p.click('label.cf-choice:has(input[value="en"])');
  await p.click('[data-action="apply-language"]');
  await p.waitForLoadState('networkidle');
  ok(await p.evaluate(() => [document.documentElement.lang, document.documentElement.dir].join()) === 'en,ltr', 'English applied (LTR)');
  ok(await p.isVisible('[data-language-saved]'), 'confirmation shown');
  ok((await p.textContent('.cf-topbar .cf-lang button')).includes('English'), 'top-bar menu reflects the preference');
  await go(p, '/app/creations');
  ok(await p.evaluate(() => document.documentElement.lang) === 'en', 'preference persists across pages');
  await go(p, '/app/settings/language');
  await p.click('label.cf-choice:has(input[value="ar"])');
  await p.click('[data-action="apply-language"]');
  await p.waitForLoadState('networkidle');
  ok(await p.evaluate(() => [document.documentElement.lang, document.documentElement.dir].join()) === 'ar,rtl', 'Arabic applied (RTL)');
  await p.click('label.cf-choice:has(input[value="auto"])');
  await p.click('[data-action="apply-language"]');
  await p.waitForLoadState('networkidle');
  ok(await p.evaluate(() => document.documentElement.lang) === 'en', 'automatic follows the browser language (en-US)');
  ok(await p.isChecked('input[name="ui_locale"][value="auto"]'), 'automatic stays selected');
  // Top-bar menu changes the same preference.
  await go(p, '/app/products', 'fr');
  await go(p, '/app/settings/language');
  ok(await p.isChecked('input[name="ui_locale"][value="fr"]'), 'top-bar menu and settings share the preference');
  ok(await raw(p, 'cf.business.v1') === bizBefore && await raw(p, 'cf.creations.v1') === creaBefore, 'language changes did not modify business or creations');
  ok(JSON.stringify(await account(p)) === JSON.stringify(acc), 'language changes did not modify account settings');

  // ---------- Security ----------
  await go(p, '/app/settings/security', 'fr');
  ok(await p.isVisible('[data-preview-banner]'), 'preview banner shown');
  const pw = p.locator('input[type="password"]');
  ok(await pw.count() === 3, 'three password fields shown');
  for (let i = 0; i < 3; i++) ok(await pw.nth(i).isDisabled(), `password field ${i + 1} disabled`);
  ok(await p.locator('input[type="password"][name]').count() === 0, 'password fields have no name');
  ok(await p.locator('[data-password-preview] button').isDisabled(), 'change-password button disabled');
  ok(await p.locator('input[role="switch"]').isDisabled(), 'two-step switch disabled');

  // Reset account to demo values (confirmed).
  await go(p, '/app/settings', 'fr');
  await p.click('[data-action="reset-account"]');
  await p.waitForSelector('#cf-account-reset.show');
  await p.click('#cf-account-reset [data-confirm-ok]');
  await p.waitForLoadState('networkidle');
  await p.waitForTimeout(300);
  ok((await account(p)) === null, 'account reset to demo values');
  ok(await html(p, 'data-text-size') === null && await html(p, 'data-density') === null, 'preferences cleared after reset');
  ok((await p.textContent('[data-account-initials]')).trim() === 'SB', 'top bar back to demo identity');
  ok(await raw(p, 'cf.business.v1') === bizBefore, 'account reset kept the business profile');

  // Demo data reset (confirmed) erases only cf.* keys.
  await go(p, '/app/settings/security', 'fr');
  await p.evaluate(() => sessionStorage.setItem('other.app', 'keep'));
  await p.click('[data-action="reset-demo"]');
  await p.waitForSelector('#cf-demo-reset.show');
  await p.click('#cf-demo-reset [data-confirm-ok]');
  await p.waitForLoadState('networkidle');
  await p.waitForTimeout(300);
  const keys = await p.evaluate(() => Object.keys(sessionStorage));
  ok(!keys.some((k) => /^cf\.(business|creations|products|activity|account|wizard)/.test(k)), `demo data erased (${keys.join(',')})`);
  ok(keys.includes('other.app'), 'unrelated storage kept');

  // ---------- Corrupted storage ----------
  for (const [label, value] of [
    ['not JSON', '{oops'],
    ['bad record', JSON.stringify({ v: 1, seedVersion: 1, items: [{ id: 'account', display_name: '<script>x</script>', avatar_color: 'red', prefs: { text_size: 'huge' } }] })],
  ]) {
    await p.evaluate(([k, v]) => sessionStorage.setItem(k, v), [KEY, value]);
    const before = errors.length;
    await go(p, '/app/settings', 'fr');
    ok(errors.length === before, `corrupted storage (${label}): no page error`);
    ok(await p.isVisible('[data-damaged-note]'), `corrupted storage (${label}): notice shown`);
    ok(await p.inputValue('#set-name') === 'Salma Benali', `corrupted storage (${label}): demo values used`);
    ok(await html(p, 'data-text-size') === null, `corrupted storage (${label}): unknown preference ignored`);
    await go(p, '/app', 'fr');
    ok((await p.textContent('[data-account-initials]')).trim() === 'SB', `corrupted storage (${label}): top bar safe`);
  }
  await p.evaluate((k) => sessionStorage.removeItem(k), KEY);

  ok(errors.length === 0, `console errors: ${errors.join(' | ')}`);
  await ctx.close();

  // ---------- Responsive, translations, large text ----------
  const prefsLarge = JSON.stringify({ v: 1, seedVersion: 1, items: [{ id: 'account', display_name: 'Amina Fatima-Zahra El Idrissi Benjelloun', role: 'Responsable marketing digital', avatar_color: '#6B3A75', prefs: { text_size: 'large', density: 'compact', motion: 'reduce' }, created_at: '2026-01-01T00:00:00Z', updated_at: '2026-01-01T00:00:00Z' }] });
  const runs = [];
  for (const lang of ['ar', 'fr', 'en']) {
    for (const w of [390, 768, 1024, 1280, 1440]) runs.push({ lang, w, large: false, pages: ['/app/settings', '/app/settings/language', '/app/settings/security'] });
    runs.push({ lang, w: 390, large: true, pages: ['/app/settings', '/app/settings/language', '/app/settings/security', '/app', '/app/products', '/app/creations', '/app/business', '/app/create', '/app/history'] });
  }
  for (const { lang, w, large, pages } of runs) {
    const c = await b.newContext({ viewport: { width: w, height: 900 } });
    const pg = await c.newPage();
    const errs = [], bad = [];
    pg.on('pageerror', (e) => errs.push(e.message));
    pg.on('console', (m) => m.type() === 'error' && errs.push(m.text()));
    pg.on('response', (r) => r.status() >= 400 && bad.push(`${r.status()} ${r.url()}`));
    await pg.goto(`${BASE}/app/settings?lang=${lang}`, { waitUntil: 'networkidle' });
    if (large) await pg.evaluate(([k, v]) => sessionStorage.setItem(k, v), [KEY, prefsLarge]);
    for (const uri of pages) {
      await pg.goto(`${BASE}${uri}?lang=${lang}`, { waitUntil: 'networkidle' });
      await pg.waitForTimeout(120);
      const tag = `${lang} ${w}px${large ? ' large' : ''} ${uri}`;
      if (large) ok(await pg.evaluate(() => document.documentElement.dataset.textSize) === 'large', `${tag} large text applied`);
      const over = await pg.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      ok(over <= 0, `${tag} horizontal overflow +${over}px`);
      const keys = await pg.evaluate(() => document.body.innerText.match(/\b(common|marketing|app|options|designs|wizard|products|creations|history|business|settings)\.[a-z_]+\.[a-z_.]+/g) || []);
      ok(keys.length === 0, `${tag} untranslated keys ${keys.join(',')}`);
      ok((await pg.evaluate(() => document.documentElement.dir)) === (lang === 'ar' ? 'rtl' : 'ltr'), `${tag} direction`);
    }
    ok(errs.length === 0, `${lang} ${w}px console errors: ${errs.join(' | ')}`);
    ok(bad.length === 0, `${lang} ${w}px failed requests: ${bad.join(' | ')}`);
    await c.close();
  }

  console.log(`checks=${checks} failures=${fails}`);
  await b.close();
  process.exit(fails ? 1 : 0);
})();
