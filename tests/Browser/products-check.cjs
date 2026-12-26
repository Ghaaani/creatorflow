/**
 * Browser test for My Products (Phase 2) and its integration with the wizard.
 *
 * Covers: listing, search, filters, sorting, grid/list, URL state, empty and
 * no-results states, create (validation, photos: type check, primary,
 * reorder, remove), edit, duplicate, delete with confirmation, details,
 * product → wizard transfer (all photos + main photo), editing the post
 * without changing the product, deleted/archived/unknown references,
 * long names, and for every page in ar/fr/en at 390–1440 px: overflow,
 * console errors, failed requests and untranslated keys.
 *
 *   php artisan serve --port=8000
 *   node tests/Browser/products-check.cjs        # or BASE=http://host:port
 */
const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');
const os = require('os');

const BASE = process.env.BASE || 'http://127.0.0.1:8000';
const DEMO = path.resolve(__dirname, '../../public/demo');
let checks = 0, fails = 0;
const ok = (cond, msg) => { checks++; if (!cond) { fails++; console.log('FAIL', msg); } };
const cards = (p) => p.$$eval('[data-products] [data-product-id]', (els) => els.map((e) => ({ id: e.dataset.productId, name: e.querySelector('.cf-prod-name').textContent.trim() })));
const count = async (p) => (await cards(p)).length;
const total = async (p) => Number(((await p.textContent('[data-count]')) || '0').match(/\d+/)?.[0] || 0);
const go = (p, uri) => p.goto(`${BASE}${uri}${uri.includes('?') ? '&' : '?'}lang=fr`, { waitUntil: 'networkidle' });

(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(e.message));
  p.on('console', (m) => m.type() === 'error' && errors.push(m.text()));
  p.on('dialog', (d) => d.accept());

  // ---------- Listing ----------
  await go(p, '/app/products');
  await p.evaluate(() => sessionStorage.clear());
  await go(p, '/app/products');
  ok(await count(p) === 11, 'lists the 11 seed products');
  ok((await p.textContent('[data-count]')).includes('11'), 'count shown');
  ok((await cards(p))[0].id === '1', 'default sort: most recently updated first');

  // Search (accent-insensitive)
  await p.fill('#prod-q', 'creme');
  await p.waitForTimeout(300);
  ok(await count(p) === 1 && (await cards(p))[0].name.startsWith('Crème'), 'search is accent-insensitive');
  await p.fill('#prod-q', 'zzzz');
  await p.waitForTimeout(300);
  ok(await p.isVisible('[data-empty="results"]') && await count(p) === 0, 'no-results state');
  ok(await p.isHidden('[data-empty="none"]'), 'no-results is distinct from empty state');
  await p.click('[data-action="clear-filters"]');
  ok(await count(p) === 11 && await p.inputValue('#prod-q') === '', 'clear filters restores the list');

  // Filters
  await p.selectOption('#prod-cat', 'fashion');
  ok(await count(p) === 1, 'category filter');
  await p.selectOption('#prod-cat', '');
  await p.selectOption('#prod-status', 'archived');
  ok(await count(p) === 1 && (await cards(p))[0].id === '5', 'status filter (archived)');
  ok(await p.isDisabled('[data-product-id="5"] .cf-prod-actions button.btn-soft'), 'archived product cannot create a post');
  await p.selectOption('#prod-status', 'draft');
  ok(await count(p) === 2, 'status filter (draft)');
  await p.selectOption('#prod-status', '');

  // Sorting
  await p.selectOption('#prod-sort', 'name_asc');
  const asc = (await cards(p)).map((c) => c.name);
  ok(JSON.stringify(asc) === JSON.stringify([...asc].sort((x, y) => x.localeCompare(y, 'fr', { sensitivity: 'base' }))), 'sort by name A→Z');
  await p.selectOption('#prod-sort', 'name_desc');
  ok((await cards(p))[0].name === asc[asc.length - 1], 'sort by name Z→A');

  // List view + URL state survives reload
  await p.click('[data-view="list"]');
  ok(await p.locator('.cf-prod-list .cf-prod-row').count() === 11, 'list view');
  await p.click('[data-product-id="1"] [data-bs-toggle="dropdown"]');
  ok(await p.isVisible('[data-product-id="1"] .dropdown-menu a[href*="/app/create?product=1"]'), 'actions menu offers Create post');
  await p.click('[data-count]');
  await p.click('[data-product-id="5"] [data-bs-toggle="dropdown"]');
  ok(await p.locator('[data-product-id="5"] .dropdown-menu a[href*="/app/create"]').count() === 0, 'no Create post in the menu of an archived product');
  await p.click('[data-count]');
  await p.selectOption('#prod-cat', 'perfume');
  await p.reload({ waitUntil: 'networkidle' });
  const restored = [await p.locator('.cf-prod-row').count(), await p.inputValue('#prod-cat'), await p.inputValue('#prod-sort'), p.url()];
  ok(restored[0] === 5 && restored[1] === 'perfume' && restored[2] === 'name_desc', 'filters, sort and view restored from the URL ' + JSON.stringify(restored));
  await go(p, '/app/products');

  // ---------- Create (validation, photos) ----------
  await go(p, '/app/products/create');
  await p.click('[data-action="save"]');
  ok(await p.isVisible('[data-error-for="name"]:not(:empty)') && await p.getAttribute('#pf-name', 'aria-invalid') === 'true', 'name required');
  ok(await p.evaluate(() => document.activeElement?.id) === 'pf-name', 'focus on first invalid field');
  await p.fill('#pf-name', 'Savon noir à l’eucalyptus');
  await p.fill('#pf-price', '60');
  await p.fill('#pf-promo', '80');
  await p.click('[data-action="save"]');
  ok((await p.textContent('[data-error-for="promo_price"]')).length > 0, 'promo must be lower than price');
  await p.fill('#pf-promo', '49');
  await p.fill('#pf-desc', 'Savon traditionnel pour le hammam.');
  await p.fill('#pf-offer', '2 achetés = 1 offert');
  await p.selectOption('#pf-category', 'perfume');
  const bad = path.join(os.tmpdir(), 'cf-not-image.txt');
  fs.writeFileSync(bad, 'nope');
  await p.setInputFiles('#pf-photos', bad);
  ok((await p.textContent('[data-photo-errors]')).includes('cf-not-image.txt'), 'non-image rejected');
  await p.setInputFiles('#pf-photos', ['cosmetics-care-set.jpg', 'cosmetics-cream.jpg', 'perfume-amber.jpg'].map((f) => path.join(DEMO, f)));
  await p.waitForSelector('.cf-photo:nth-child(3)');
  ok(await p.locator('.cf-photo').count() === 3 && (await p.textContent('[data-photo-count]')).includes('3/4'), '3 photo previews');
  ok((await p.getAttribute('.cf-photo:nth-child(1) img', 'src')).startsWith('data:image/jpeg'), 'photos downscaled locally (data URL)');
  ok(await p.evaluate(() => document.querySelector('.cf-photo:nth-child(1)').classList.contains('is-primary')), 'first photo is primary by default');
  await p.click('.cf-photo:nth-child(3) [data-photo-primary]');
  ok(await p.evaluate(() => document.querySelector('.cf-photo:nth-child(3)').classList.contains('is-primary')), 'primary can be changed');
  const thirdSrc = await p.getAttribute('.cf-photo:nth-child(3) img', 'src');
  await p.click('.cf-photo:nth-child(3) [data-photo-move="-1"]');
  ok(await p.getAttribute('.cf-photo:nth-child(2) img', 'src') === thirdSrc, 'photo moved earlier');
  await p.click('.cf-photo:nth-child(1) [data-photo-remove]');
  ok(await p.locator('.cf-photo').count() === 2, 'photo removed');
  ok(await p.evaluate(() => document.querySelector('.cf-photo:nth-child(1)').classList.contains('is-primary')), 'primary kept after removal/reorder');
  const primarySrc = await p.getAttribute('.cf-photo.is-primary img', 'src');
  await p.click('[data-action="save"]');
  await p.waitForURL(/\/app\/products\/d-[a-z0-9]+(\?|$)/);
  await p.waitForLoadState('networkidle');
  const newId = p.url().match(/products\/(d-[a-z0-9]+)/)[1];
  ok((await p.textContent('[data-name]')) === 'Savon noir à l’eucalyptus', 'details show the new product');
  ok(await p.getAttribute('[data-main-photo]', 'src') === primarySrc, 'details main photo = primary');
  ok(await p.locator('.cf-prod-thumb').count() === 2, 'details thumbnails');
  ok(await p.waitForSelector('#cf-toast.show', { timeout: 3000 }).then(() => true, () => false), 'save feedback toast');

  // Appears in the list (first, most recent) and in wizard shortcuts
  await go(p, '/app/products');
  ok(await count(p) === 12 && (await cards(p))[0].id === newId, 'new product listed first');
  await go(p, '/app/create?step=2');
  ok(await p.locator(`[data-saved-product="${newId}"]`).count() === 1, 'new product in wizard shortcuts');
  ok(await p.locator('[data-saved-product="5"]').count() === 0, 'archived product not in wizard shortcuts');

  // ---------- Edit ----------
  await go(p, `/app/products/${newId}/edit`);
  ok(await p.inputValue('#pf-name') === 'Savon noir à l’eucalyptus' && await p.locator('.cf-photo').count() === 2, 'edit form prefilled');
  await p.fill('#pf-name', 'Savon noir premium');
  await p.click('label.cf-choice:has(input[value="draft"])');
  await p.click('[data-action="save"]');
  await p.waitForURL(new RegExp(`/app/products/${newId}(\\?|$)`));
  await p.waitForLoadState('networkidle');
  ok((await p.textContent('[data-name]')) === 'Savon noir premium' && (await p.textContent('[data-chips]')).includes('Brouillon'), 'edit saved');

  // ---------- Product → wizard ----------
  await p.click('[data-action="create-post"]');
  await p.waitForURL(/\/app\/create/);
  await p.waitForLoadState('networkidle');
  ok(await p.evaluate(() => Number(document.querySelector('[data-step]:not([hidden])').dataset.step)) === 2, 'wizard opens at step 2');
  ok(await p.inputValue('#wiz-name') === 'Savon noir premium', 'wizard name prefilled');
  ok(await p.inputValue('#wiz-price') === '60' && await p.inputValue('#wiz-promo') === '49', 'wizard prices prefilled');
  ok(await p.inputValue('#wiz-offer') === '2 achetés = 1 offert', 'wizard offer prefilled');
  ok(await p.locator('.cf-photo').count() === 2, 'wizard received all photos');
  ok(await p.getAttribute('.cf-photo.is-primary img', 'src') === primarySrc, 'wizard main photo = product primary');
  ok(await p.isVisible('[data-prefilled-note]'), 'wizard explains the copy semantics');
  await p.fill('#wiz-name', 'Nom modifié pour la pub');
  await p.fill('#wiz-price', '55');
  await p.click('.cf-photo:not(.is-primary) [data-photo-remove]');
  await go(p, `/app/products/${newId}`);
  ok((await p.textContent('[data-name]')) === 'Savon noir premium', 'editing the post did not rename the product');
  ok((await p.textContent('[data-price]')).includes('49') && (await p.textContent('[data-price]')).includes('60'), 'editing the post did not change prices');
  ok(await p.locator('.cf-prod-thumb').count() === 2, 'editing the post did not remove product photos');

  // ---------- Duplicate ----------
  await go(p, '/app/products');
  await p.click(`[data-product-id="${newId}"] [data-bs-toggle="dropdown"]`);
  await p.click(`[data-product-id="${newId}"] [data-act="duplicate"]`);
  ok(await total(p) === 13 && await count(p) === 12, 'duplicate adds a product (page shows 12, total 13)');
  ok(await p.isVisible('[data-action="show-more"]'), 'show more appears beyond one page');
  const copy = (await cards(p))[0];
  ok(copy.name === 'Savon noir premium (copie)' && copy.id !== newId, 'duplicate named with suffix, new id');
  ok((await p.textContent(`[data-product-id="${copy.id}"] .cf-status`)).includes('Brouillon'), 'duplicate is a draft');

  // ---------- Delete with confirmation ----------
  await p.click(`[data-product-id="${copy.id}"] [data-bs-toggle="dropdown"]`);
  await p.click(`[data-product-id="${copy.id}"] [data-act="delete"]`);
  await p.waitForSelector('#cf-delete-modal.show');
  ok((await p.textContent('[data-delete-text]')).includes('Savon noir premium (copie)'), 'confirmation names the product');
  await p.click('#cf-delete-modal [data-bs-dismiss="modal"]');
  await p.waitForSelector('#cf-delete-modal', { state: 'hidden' });
  ok(await total(p) === 13, 'cancel keeps the product');
  await p.click(`[data-product-id="${copy.id}"] [data-bs-toggle="dropdown"]`);
  await p.click(`[data-product-id="${copy.id}"] [data-act="delete"]`);
  await p.waitForSelector('#cf-delete-modal.show');
  await p.click('[data-action="confirm-delete"]');
  await p.waitForSelector('#cf-delete-modal', { state: 'hidden' });
  ok(await total(p) === 12 && await p.locator(`[data-product-id="${copy.id}"]`).count() === 0 && await p.isHidden('[data-action="show-more"]'), 'confirm deletes the product');

  // Delete from details, then reference it from the wizard
  await go(p, `/app/products/${newId}`);
  await p.click('[data-action="delete"]');
  await p.waitForSelector('#cf-delete-modal.show');
  await p.click('[data-action="confirm-delete"]');
  await p.waitForURL(/\/app\/products(\?|$)/);
  await p.waitForLoadState('networkidle');
  ok(await count(p) === 11, 'deleted from details');
  await go(p, `/app/products/${newId}`);
  ok(await p.isVisible('[data-not-found]'), 'deleted product details show not-found');
  await go(p, `/app/products/${newId}/edit`);
  ok(await p.isVisible('[data-not-found]') && await p.locator('#cf-product-form').count() === 0, 'deleted product edit shows not-found');

  await p.evaluate(() => sessionStorage.removeItem('cf.wizard.draft.v1'));
  await go(p, `/app/create?product=${newId}`);
  ok(await p.isVisible('[data-product-notice]') && (await p.textContent('[data-product-notice-text]')).includes('n’existe plus'), 'wizard: deleted product notice');
  ok(await p.inputValue('#wiz-name').catch(() => '') === '', 'wizard: nothing prefilled for a deleted product');
  await go(p, '/app/create?product=5');
  ok((await p.textContent('[data-product-notice-text]')).includes('archivé'), 'wizard: archived product notice');
  await go(p, '/app/create?product=nope');
  ok(await p.isVisible('[data-product-notice]'), 'wizard: unknown product notice');
  await go(p, '/app/products/5');
  ok(await p.isVisible('[data-archived-note]') && await p.getAttribute('[data-action="create-post"]', 'aria-disabled') === 'true', 'archived details: create post disabled with explanation');

  // ---------- Empty state + restore ----------
  await go(p, '/app/products');
  await p.evaluate(() => {
    const cfg = JSON.parse(document.getElementById('cf-products-config').textContent);
    sessionStorage.setItem(cfg.storeKey, JSON.stringify({ v: 1, seedVersion: cfg.seedVersion, items: [] }));
  });
  await p.reload({ waitUntil: 'networkidle' });
  ok(await p.isVisible('[data-empty="none"]') && await p.isHidden('.cf-prod-toolbar'), 'empty state when no products');
  await p.click('[data-empty="none"] [data-action="restore-demo"]');
  ok(await count(p) === 11, 'restore example products');

  ok(errors.length === 0, `no console errors: ${errors.join(' | ')}`);
  await ctx.close();

  // ---------- Long names + every page × language × width ----------
  const longFr = 'Coffret prestige huile d’argan bio et eau de rose de Kelâa M’Gouna';
  const longAr = 'صندوق فاخر من زيت الأركان العضوي وماء الورد من قلعة مكونة للعناية';
  for (const lang of ['ar', 'fr', 'en']) for (const w of [390, 768, 1024, 1280, 1440]) {
    const c = await b.newContext({ viewport: { width: w, height: 900 } });
    const pg = await c.newPage();
    const errs = [], badReq = [];
    pg.on('pageerror', (e) => errs.push(e.message));
    pg.on('console', (m) => m.type() === 'error' && errs.push(m.text()));
    pg.on('response', (r) => r.status() >= 400 && badReq.push(`${r.status()} ${r.url()}`));
    pg.on('dialog', (d) => d.accept());
    await pg.goto(`${BASE}/app/products?lang=${lang}`, { waitUntil: 'networkidle' });
    await pg.evaluate(({ name }) => {
      sessionStorage.clear();
      const cfg = JSON.parse(document.getElementById('cf-products-config').textContent);
      const items = cfg.seeds.map((s) => ({ ...s }));
      items[0].name = name.slice(0, 60);
      items[0].description = (name + ' ').repeat(3).slice(0, 160);
      sessionStorage.setItem(cfg.storeKey, JSON.stringify({ v: 1, seedVersion: cfg.seedVersion, items }));
    }, { name: lang === 'ar' ? longAr : longFr });
    const pages = ['/app/products?view=grid', '/app/products?view=list', '/app/products/create', '/app/products/1', '/app/products/1/edit', '/app/products/d-missing'];
    for (const uri of pages) {
      await pg.goto(`${BASE}${uri}${uri.includes('?') ? '&' : '?'}lang=${lang}`, { waitUntil: 'networkidle' });
      await pg.waitForTimeout(150);
      const tag = `${lang} ${w}px ${uri}`;
      const over = await pg.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      ok(over <= 0, `${tag} horizontal overflow +${over}px`);
      const keys = await pg.evaluate(() => document.body.innerText.match(/\b(common|marketing|app|options|designs|wizard|products)\.[a-z_]+\.[a-z_.]+/g) || []);
      ok(keys.length === 0, `${tag} untranslated keys ${keys.join(',')}`);
      ok((await pg.evaluate(() => document.documentElement.dir)) === (lang === 'ar' ? 'rtl' : 'ltr'), `${tag} direction`);
    }
    ok(errs.length === 0, `${lang} ${w}px console errors: ${errs.join(' | ')}`);
    ok(badReq.length === 0, `${lang} ${w}px failed requests: ${badReq.join(' | ')}`);
    await c.close();
  }

  console.log(`checks=${checks} failures=${fails}`);
  await b.close();
  process.exit(fails ? 1 : 0);
})();
