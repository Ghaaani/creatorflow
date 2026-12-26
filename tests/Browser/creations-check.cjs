/**
 * Browser test — My creations, History, Results saving, Dashboard (Phase 2).
 *
 * Covers: gallery (examples, search, filters, sort, empty/no-results), saving
 * a selected proposal from Results, reopening the exact saved design,
 * independence from later product edits/deletion, editing a creation via the
 * wizard (update vs save as new), duplicate, reuse, delete, status, history
 * (events, newest-first order, filters, links, removed targets), dashboard
 * shortcuts from the shared store, sample-product language switching,
 * malformed stored records, storage-full handling, and for each page in
 * ar/fr/en at 390–1440 px: overflow, console errors, failed requests,
 * untranslated keys.
 *
 *   php artisan serve --port=8000
 *   node tests/Browser/creations-check.cjs      # or BASE=http://host:port
 */
const { chromium } = require('playwright');

const BASE = process.env.BASE || 'http://127.0.0.1:8000';
let checks = 0, fails = 0;
const ok = (cond, msg) => { checks++; if (!cond) { fails++; console.log('FAIL', msg); } };
const go = (p, uri, lang = 'fr') => p.goto(`${BASE}${uri}${uri.includes('?') ? '&' : '?'}lang=${lang}`, { waitUntil: 'networkidle' });
const cardIds = (p) => p.$$eval('[data-creations] [data-creation-id]', (els) => els.map((e) => e.dataset.creationId));
const store = (p, key) => p.evaluate((k) => JSON.parse(sessionStorage.getItem(k) || 'null'), key);
const designOf = (p, scope) => p.evaluate((s) => {
  const art = document.querySelector(`${s} .cfd`);
  const t = (k) => art.querySelector(`[data-cfd="${k}"]`)?.textContent.trim() ?? null;
  return { layout: art.dataset.layout, direction: art.dataset.direction, format: art.closest('.cfd-wrap').dataset.format, dir: art.dir,
    headline: t('headline'), price: t('price-amount'), cta: t('cta'), image: art.querySelector('[data-cfd="image"]').getAttribute('src') };
}, scope);

(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(e.message));
  p.on('console', (m) => m.type() === 'error' && errors.push(m.text()));
  p.on('dialog', (d) => d.accept());

  // ---------- Gallery ----------
  await go(p, '/app/creations');
  await p.evaluate(() => sessionStorage.clear());
  await go(p, '/app/creations');
  ok((await cardIds(p)).length === 6, 'six example creations');
  ok(await p.locator('[data-creations] .cfd').count() === 6, 'every card renders a real design');
  const ex1Layout = await p.getAttribute('[data-creation-id="ex-1"] .cfd', 'data-layout');
  ok(ex1Layout === 'framed_editorial', 'card renders the saved layout');
  ok((await p.getAttribute('[data-creation-id="ex-2"] .cfd-wrap', 'data-format')) === 'square', 'card renders the saved format');
  await p.fill('#crea-q', 'villa');
  await p.waitForTimeout(250);
  ok((await cardIds(p)).join() === 'ex-5', 'search');
  await p.fill('#crea-q', 'zzzz');
  await p.waitForTimeout(250);
  ok(await p.isVisible('[data-empty="results"]'), 'no-results state');
  await p.click('[data-action="clear-filters"]');
  await p.selectOption('#crea-status', 'draft');
  ok((await cardIds(p)).length === 2, 'status filter');
  await p.selectOption('#crea-status', '');
  await p.selectOption('#crea-format', 'story');
  ok((await cardIds(p)).join() === 'ex-4', 'format filter');
  await p.selectOption('#crea-format', '');
  await p.selectOption('#crea-cat', 'perfume');
  ok((await cardIds(p)).length === 2, 'category filter');
  await p.selectOption('#crea-cat', '');
  await p.selectOption('#crea-sort', 'oldest');
  ok((await cardIds(p))[0] === 'ex-6', 'sort oldest first');
  await p.selectOption('#crea-sort', 'recent');
  ok((await cardIds(p))[0] === 'ex-1', 'sort recent first');
  await p.click('[data-creation-id="ex-1"] [data-act="preview"]');
  await p.waitForSelector('#cf-creation-preview.show');
  ok((await p.getAttribute('#cf-creation-preview .cfd', 'data-layout')) === 'framed_editorial', 'full-size preview shows the saved design');
  await p.waitForTimeout(400); // let the dialog finish opening, then close it with the keyboard
  await p.keyboard.press('Escape');
  await p.waitForSelector('#cf-creation-preview', { state: 'hidden' });

  // ---------- Product → Wizard → Results → Save ----------
  await go(p, '/app/products/2');
  await p.click('[data-action="create-post"]');
  await p.waitForURL(/\/app\/create/);
  await p.waitForLoadState('networkidle');
  await p.click('[data-action="next"]');
  await p.click('[data-action="next"]');
  await p.click('[data-action="generate"]');
  await p.waitForURL(/\/app\/results\?.*source=wizard/, { timeout: 10000 });
  await p.waitForLoadState('networkidle');
  let creationsStore = await store(p, 'cf.creations.v1');
  ok(creationsStore === null, 'showing proposals saves nothing');
  ok(await p.isHidden('#cf-results-bar'), 'no save bar before choosing');
  await p.locator('.cf-proposal').nth(1).locator('.cf-select-btn').click();
  ok(await p.isVisible('[data-action="save-creation"]') && await p.isHidden('[data-saved-link]'), 'save offered after choosing');
  ok((await p.textContent('#cf-results-bar')).includes('Démo'), 'save bar labelled as demo');
  const chosen = await designOf(p, '.cf-proposal:nth-child(2)');
  await p.click('[data-bar-download]');
  ok(((await store(p, 'cf.creations.v1')) === null), 'download stays a demo (saves nothing)');
  await p.click('[data-action="save-creation"]');
  await p.waitForSelector('[data-saved-link]:not([hidden])');
  creationsStore = await store(p, 'cf.creations.v1');
  ok(creationsStore.items.length === 7, 'save adds exactly one creation');
  const saved = creationsStore.items[0];
  ok(saved.id.startsWith('c-') && saved.status === 'selected' && saved.proposal === 1 && saved.source === 'wizard', 'saved record metadata');
  ok(saved.product_ref?.id === '2', 'saved record links the product');
  ok(saved.brief.product.name === 'Coffret Argan & Rose' && saved.brief.category === 'perfume', 'brief snapshot stored');
  ok(saved.design.layout === chosen.layout && saved.design.image === chosen.image, 'design snapshot = chosen proposal');
  ok(await p.isHidden('[data-action="save-creation"]'), 'cannot save the same proposal twice');
  await p.reload({ waitUntil: 'networkidle' });
  await p.locator('.cf-proposal').nth(1).locator('.cf-select-btn').click();
  ok(await p.isVisible('[data-saved-link]') && (await store(p, 'cf.creations.v1')).items.length === 7, 'after reload the proposal is known as saved');

  // Reopen the exact design
  await p.click('[data-saved-link]');
  await p.waitForURL(/\/app\/creations\/c-/);
  await p.waitForLoadState('networkidle');
  const reopened = await designOf(p, '[data-design-slot]');
  ok(JSON.stringify(reopened) === JSON.stringify(chosen), `reopened design identical: ${JSON.stringify(reopened)} vs ${JSON.stringify(chosen)}`);
  const savedUrl = p.url();

  // ---------- Independence from product changes ----------
  await go(p, '/app/products/2/edit');
  await p.fill('#pf-name', 'Coffret renommé');
  await p.fill('#pf-price', '999');
  await p.click('[data-action="save"]');
  await p.waitForURL(/\/app\/products\/2(\?|$)/);
  await p.goto(savedUrl, { waitUntil: 'networkidle' });
  ok(JSON.stringify(await designOf(p, '[data-design-slot]')) === JSON.stringify(chosen), 'creation unchanged after product edit');
  ok((await p.textContent('[data-product-link]')).includes('Coffret renommé'), 'link shows the current product');
  await go(p, '/app/products/2');
  await p.click('[data-action="delete"]');
  await p.waitForSelector('#cf-delete-modal.show');
  await p.click('[data-action="confirm-delete"]');
  await p.waitForURL(/\/app\/products(\?|$)/);
  await p.goto(savedUrl, { waitUntil: 'networkidle' });
  ok(JSON.stringify(await designOf(p, '[data-design-slot]')) === JSON.stringify(chosen), 'creation still renders after product deletion');
  ok((await p.textContent('[data-product-link]')).includes('Coffret Argan & Rose') && !(await p.locator('[data-product-link] a').count()), 'deleted product: recorded name, no broken link');

  // ---------- Status ----------
  await p.selectOption('[data-status-select]', 'finalized');
  ok((await store(p, 'cf.creations.v1')).items.find((c) => c.id === saved.id).status === 'finalized', 'status change saved');

  // ---------- Edit the brief → update THIS creation ----------
  const ex1Before = (await store(p, 'cf.creations.v1')).items.find((c) => c.id === 'ex-1');
  await p.click('[data-action="edit"]');
  // The wizard still holds the earlier post: replacing it must be confirmed.
  await p.waitForSelector('#cf-creation-replace.show');
  ok(true, 'replacing a draft in progress asks for confirmation');
  await p.click('#cf-creation-replace [data-confirm-ok]');
  await p.waitForURL(/\/app\/create/);
  await p.waitForLoadState('networkidle');
  ok(await p.isVisible('[data-editing-note]'), 'wizard shows the creation being edited');
  ok(await p.evaluate(() => Number(document.querySelector('[data-step]:not([hidden])').dataset.step)) === 4, 'edit opens the review step');
  await p.click('[data-goto="2"]');
  ok(await p.inputValue('#wiz-name') === 'Coffret Argan & Rose', 'brief restored in the wizard');
  await p.fill('#wiz-name', 'Coffret édition fête');
  await p.click('[data-goto="3"]');
  await p.click('[data-action="next"]');
  await p.click('[data-action="generate"]');
  await p.waitForURL(/results/, { timeout: 10000 });
  await p.waitForLoadState('networkidle');
  await p.locator('.cf-proposal').nth(2).locator('.cf-select-btn').click();
  ok((await p.textContent('[data-save-label]')).includes('Mettre à jour') && await p.isVisible('[data-action="save-new"]'), 'update or save-as-new offered');
  const third = await designOf(p, '.cf-proposal:nth-child(3)');
  await p.click('[data-action="save-creation"]');
  await p.waitForSelector('[data-saved-link]:not([hidden])');
  let all = (await store(p, 'cf.creations.v1')).items;
  const upd = all.find((c) => c.id === saved.id);
  ok(all.length === 7, 'update does not add a creation');
  ok(upd.title === 'Coffret édition fête' && upd.design.layout === third.layout && upd.status === 'finalized', 'the edited creation was updated (status kept)');
  ok(JSON.stringify(all.find((c) => c.id === 'ex-1')) === JSON.stringify(ex1Before), 'other creations untouched');

  // Edit again → save as new
  await go(p, `/app/creations/${saved.id}`);
  await p.click('[data-action="edit"]');
  await p.waitForURL(/\/app\/create/);
  await p.waitForLoadState('networkidle');
  await p.click('[data-action="generate"]');
  await p.waitForURL(/results/, { timeout: 10000 });
  await p.waitForLoadState('networkidle');
  await p.locator('.cf-proposal').nth(0).locator('.cf-select-btn').click();
  await p.click('[data-action="save-new"]');
  await p.waitForSelector('[data-saved-link]:not([hidden])');
  all = (await store(p, 'cf.creations.v1')).items;
  ok(all.length === 8 && all.find((c) => c.id === saved.id).design.layout === third.layout, 'save as new keeps the original creation');

  // ---------- Duplicate / reuse / delete ----------
  await go(p, '/app/creations');
  await p.click('[data-creation-id="ex-1"] [data-bs-toggle="dropdown"]');
  await p.click('[data-creation-id="ex-1"] [data-act="duplicate"]');
  all = (await store(p, 'cf.creations.v1')).items;
  ok(all.length === 9 && all[0].status === 'draft' && all[0].title.endsWith('(copie)') && all[0].design.layout === 'framed_editorial', 'duplicate = new draft with same design');
  const dupId = all[0].id;
  await p.click('[data-creation-id="ex-3"] [data-bs-toggle="dropdown"]');
  await p.click('[data-creation-id="ex-3"] [data-act="reuse"]');
  await p.waitForSelector('#cf-creation-replace.show');
  await p.click('#cf-creation-replace [data-confirm-ok]');
  await p.waitForURL(/\/app\/create/);
  await p.waitForLoadState('networkidle');
  ok(await p.evaluate(() => Number(document.querySelector('[data-step]:not([hidden])').dataset.step)) === 2 && await p.inputValue('#wiz-name') === '', 'reuse opens step 2 with an empty product');
  ok(await p.isHidden('[data-editing-note]'), 'reuse is not an edit');
  await p.click('[data-goto="1"]');
  ok(await p.isChecked('input[name="category"][value="electronics"]'), 'reuse keeps the business');
  await go(p, '/app/creations');
  await p.click(`[data-creation-id="${dupId}"] [data-bs-toggle="dropdown"]`);
  await p.click(`[data-creation-id="${dupId}"] [data-act="delete"]`);
  await p.waitForSelector('#cf-creation-delete.show');
  ok((await p.textContent('#cf-creation-delete [data-confirm-text]')).includes('(copie)'), 'delete confirmation names the creation');
  await p.click('#cf-creation-delete [data-confirm-ok]');
  ok(await p.waitForSelector(`[data-creation-id="${dupId}"]`, { state: 'detached', timeout: 5000 }).then(() => true, () => false), 'creation deleted');
  await go(p, `/app/creations/${dupId}`);
  ok(await p.isVisible('[data-not-found]'), 'deleted creation shows not-found');

  // ---------- History ----------
  await go(p, '/app/history');
  const events = await p.$$eval('[data-activity-type]', (els) => els.map((e) => e.dataset.activityType));
  for (const t of ['brief_created', 'proposal_selected', 'creation_saved', 'product_updated', 'product_deleted', 'creation_status', 'brief_updated', 'creation_updated', 'creation_duplicated', 'creation_deleted']) {
    ok(events.includes(t), `history records ${t}`);
  }
  const times = await p.$$eval('[data-activity-type] time', (els) => els.map((e) => e.getAttribute('datetime')));
  ok(times.every((tm, i) => i === 0 || times[i - 1] >= tm), 'history newest first');
  ok(events.filter((t) => t === 'proposal_selected').length >= 2 && events.length < 40, 'no noisy events');
  await p.selectOption('#hist-type', 'group:products');
  ok((await p.$$eval('[data-activity-type]', (els) => els.map((e) => e.dataset.activityType))).every((t) => t.startsWith('product_')), 'filter by group');
  await p.selectOption('#hist-type', 'creation_deleted');
  ok(await p.locator('[data-activity-type]').count() === 1 && (await p.textContent('[data-activity-type]')).includes('Supprimé depuis'), 'deleted target is labelled, not linked');
  await p.selectOption('#hist-type', 'creation_saved');
  await p.click('[data-activity-type="creation_saved"] a');
  await p.waitForURL(/\/app\/creations\/c-/);
  ok(true, 'history link opens the existing creation');
  // Date filter: age one entry by 10 days
  await go(p, '/app/history');
  await p.evaluate(() => {
    const s = JSON.parse(sessionStorage.getItem('cf.activity.v1'));
    s.items[s.items.length - 1].at = new Date(Date.now() - 10 * 864e5).toISOString();
    sessionStorage.setItem('cf.activity.v1', JSON.stringify(s));
  });
  await p.reload({ waitUntil: 'networkidle' });
  const totalNow = await p.locator('[data-activity-type]').count();
  await p.selectOption('#hist-date', '7d');
  ok(await p.locator('[data-activity-type]').count() === totalNow - 1, 'date filter excludes older entries');
  await p.selectOption('#hist-date', 'all');

  // ---------- Dashboard uses the shared product store ----------
  await go(p, '/app');
  let dashProducts = await p.$$eval('[data-dash-product]', (els) => els.map((e) => e.dataset.dashProduct));
  ok(!dashProducts.includes('2') && !dashProducts.includes('5'), 'dashboard: deleted and archived products absent');
  ok((await p.$$eval('[data-dash-creation]', (els) => els.length)) === 4, 'dashboard: recent creations from the store');
  await go(p, '/app/products/create');
  await p.fill('#pf-name', 'Nouveau sérum');
  await p.click('[data-action="save"]');
  await p.waitForURL(/\/app\/products\/d-/);
  const newProductId = p.url().match(/products\/(d-[a-z0-9]+)/)[1];
  await go(p, '/app');
  dashProducts = await p.$$eval('[data-dash-product]', (els) => els.map((e) => e.dataset.dashProduct));
  ok(dashProducts[0] === newProductId, 'dashboard: new product first');
  ok((await p.getAttribute(`[data-dash-product="${newProductId}"]`, 'href')).includes(`product=${newProductId}`), 'dashboard shortcut opens the wizard with the product');
  await p.evaluate(() => {
    const cfg = JSON.parse(document.getElementById('cf-workspace-config').textContent);
    sessionStorage.setItem(cfg.productStore.key, JSON.stringify({ v: 1, seedVersion: cfg.productStore.seedVersion, items: [] }));
  });
  await p.reload({ waitUntil: 'networkidle' });
  ok(await p.isVisible('[data-dash-products-empty]') && await p.locator('[data-dash-product]').count() === 0, 'dashboard: graceful empty state');

  // ---------- Language: samples follow the interface until edited ----------
  await go(p, '/app/products');
  await p.evaluate(() => sessionStorage.removeItem(JSON.parse(document.getElementById('cf-workspace-config').textContent).productStore.key));
  await go(p, '/app/products/1/edit');
  await p.click('label.cf-choice:has(input[value="draft"])');
  await p.click('[data-action="save"]');
  await p.waitForURL(/\/app\/products\/1(\?|$)/);
  await go(p, '/app/products/1', 'ar');
  ok((await p.textContent('[data-name]')) === 'عطر العود الملكي', 'sample name follows the interface after an unrelated edit');
  await go(p, '/app', 'en');
  ok((await p.textContent('[data-dash-product="1"]')).includes('Royal Oud'), 'dashboard sample name localised (en)');
  await go(p, '/app/products/1/edit');
  await p.fill('#pf-name', 'Oud Royal Édition limitée');
  await p.click('[data-action="save"]');
  await p.waitForURL(/\/app\/products\/1(\?|$)/);
  await go(p, '/app/products/1', 'ar');
  ok((await p.textContent('[data-name]')) === 'Oud Royal Édition limitée', 'user-edited name is kept, never translated');
  ok((await p.textContent('[data-description]')).includes('العود'), 'unedited description still localised');

  // ---------- Malformed records ----------
  await go(p, '/app/creations');
  await p.evaluate(() => {
    const s = JSON.parse(sessionStorage.getItem('cf.creations.v1'));
    s.items.push({ id: 'bad one', title: 'x' }, { id: 'c-bad', title: 'Bad', design: { layout: 'nope' } }, 42);
    sessionStorage.setItem('cf.creations.v1', JSON.stringify(s));
    sessionStorage.setItem('cf.activity.v1', '{not json');
  });
  await p.reload({ waitUntil: 'networkidle' });
  ok(await p.isVisible('[data-damaged-note]') && (await p.textContent('[data-damaged-note]')).includes('3'), 'damaged records ignored and reported');
  ok((await cardIds(p)).length === 8, 'valid creations still listed');
  await go(p, '/app/history');
  ok(await p.isVisible('[data-empty="none"]'), 'unreadable history falls back to empty');

  // ---------- Storage full ----------
  await go(p, '/app/results?demo=tech');
  const filled = await p.evaluate(() => {
    // Fill the quota completely: big chunks first, then smaller ones.
    let i = 0;
    for (const size of [256 * 1024, 16 * 1024, 1024, 64]) {
      const chunk = 'x'.repeat(size);
      try { for (;;) sessionStorage.setItem(`cf.junk.${i++}`, chunk); } catch { /* full at this size */ }
    }
    return i;
  });
  await p.locator('.cf-proposal').nth(0).locator('.cf-select-btn').click();
  const before = (await store(p, 'cf.creations.v1')).items.length;
  await p.click('[data-action="save-creation"]');
  await p.waitForTimeout(400);
  ok((await p.textContent('#cf-toast')).includes('plein'), `storage full message shown (filled ${filled} chunks)`);
  ok((await store(p, 'cf.creations.v1')).items.length === before, 'nothing half-saved when storage is full');
  await p.evaluate(() => Object.keys(sessionStorage).filter((k) => k.startsWith('cf.junk.')).forEach((k) => sessionStorage.removeItem(k)));

  // ---------- Empty gallery ----------
  await go(p, '/app/creations');
  await p.evaluate(() => sessionStorage.setItem('cf.creations.v1', JSON.stringify({ v: 1, seedVersion: 1, items: [] })));
  await p.reload({ waitUntil: 'networkidle' });
  ok(await p.isVisible('[data-empty="none"]') && await p.isHidden('.cf-crea-toolbar'), 'empty gallery state');
  await p.click('[data-empty="none"] [data-action="restore-examples"]');
  ok((await cardIds(p)).length === 6, 'restore examples');

  ok(errors.length === 0, `no console errors: ${errors.join(' | ')}`);
  await ctx.close();

  // ---------- Pages × languages × widths ----------
  for (const lang of ['ar', 'fr', 'en']) for (const w of [390, 768, 1024, 1280, 1440]) {
    const c = await b.newContext({ viewport: { width: w, height: 900 } });
    const pg = await c.newPage();
    const errs = [], bad = [];
    pg.on('pageerror', (e) => errs.push(e.message));
    pg.on('console', (m) => m.type() === 'error' && errs.push(m.text()));
    pg.on('response', (r) => r.status() >= 400 && bad.push(`${r.status()} ${r.url()}`));
    await pg.goto(`${BASE}/app?lang=${lang}`, { waitUntil: 'networkidle' });
    await pg.evaluate(() => {
      sessionStorage.clear();
      const now = Date.now();
      const items = ['creation_saved', 'product_updated', 'proposal_selected', 'creation_deleted'].map((type, i) => ({
        id: `a-t${i}`, type, at: new Date(now - i * 36e5 * 13).toISOString(),
        target: { kind: type.startsWith('product') ? 'product' : 'creation', id: type === 'product_updated' ? '1' : 'ex-1', name: 'Un nom de produit particulièrement long pour vérifier le retour à la ligne' }, meta: { proposal: 1 },
      }));
      sessionStorage.setItem('cf.activity.v1', JSON.stringify({ v: 1, seedVersion: 1, items }));
    });
    for (const uri of ['/app', '/app/creations', '/app/creations/ex-4', '/app/history', '/app/results?selected=1']) {
      await pg.goto(`${BASE}${uri}${uri.includes('?') ? '&' : '?'}lang=${lang}`, { waitUntil: 'networkidle' });
      await pg.waitForTimeout(150);
      const tag = `${lang} ${w}px ${uri}`;
      const over = await pg.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      ok(over <= 0, `${tag} horizontal overflow +${over}px`);
      const keys = await pg.evaluate(() => document.body.innerText.match(/\b(common|marketing|app|options|designs|wizard|products|creations|history)\.[a-z_]+\.[a-z_.]+/g) || []);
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
