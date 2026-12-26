/**
 * Browser test for the Phase 2 creation wizard.
 *
 * Covers: step navigation, validation, state preservation (reload, back,
 * edit from review), photo previews (add, primary, remove, rejected type),
 * saved-product shortcut, start-over confirmation, demo transition to
 * Results (filled with the draft), the "no draft" banner, and — for every
 * step in ar/fr/en at 390/768/1024/1280/1440 px — console errors, failed
 * requests, untranslated keys and horizontal overflow.
 *
 * Requires Playwright and a running app:
 *   php artisan serve --port=8000
 *   node tests/Browser/wizard-check.cjs        # or BASE=http://host:port
 */
const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');
const os = require('os');

const BASE = process.env.BASE || 'http://127.0.0.1:8000';
const DEMO = path.resolve(__dirname, '../../public/demo');
let checks = 0, fails = 0;
const ok = (cond, msg) => { checks++; if (!cond) { fails++; console.log('FAIL', msg); } };

async function fresh(page, query = '') {
  await page.goto(`${BASE}/app/create?lang=fr${query}`, { waitUntil: 'networkidle' });
  await page.evaluate(() => sessionStorage.clear());
  await page.goto(`${BASE}/app/create?lang=fr${query}`, { waitUntil: 'networkidle' });
}
const visibleStep = (p) => p.evaluate(() => Number(document.querySelector('[data-step]:not([hidden])').dataset.step));

(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext({ viewport: { width: 1280, height: 900 } });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(e.message));
  p.on('console', (m) => m.type() === 'error' && errors.push(m.text()));
  p.on('dialog', (d) => d.accept());

  // 1. Starts on step 1 with the account category preselected
  await fresh(p);
  ok(await visibleStep(p) === 1, 'starts on step 1');
  ok(await p.isChecked('input[name="category"][value="perfume"]'), 'account category preselected');

  // 2. Category change updates the example business + preview
  await p.click('label.cf-cat-card:has(input[value="restaurant"])');
  ok((await p.textContent('[data-example-business]')).includes('Café Zellige'), 'example business shown for another category');
  ok(await p.isVisible('[data-live-cat="restaurant"]'), 'live preview follows category');
  await p.click('label.cf-cat-card:has(input[value="perfume"])');

  // 3. Validation blocks step 2 without a name
  await p.click('[data-action="next"]');
  ok(await visibleStep(p) === 2, 'continue goes to step 2');
  await p.click('[data-action="next"]');
  ok(await visibleStep(p) === 2, 'empty name blocks continue');
  ok(await p.isVisible('[data-error-for="product.name"]:not(:empty)'), 'name error shown');
  ok(await p.getAttribute('#wiz-name', 'aria-invalid') === 'true', 'name marked aria-invalid');
  ok(await p.evaluate(() => document.activeElement?.id) === 'wiz-name', 'focus moves to the invalid field');

  // 4. Price rules
  await p.fill('#wiz-name', 'Coffret Argan & Rose');
  await p.fill('#wiz-price', '100');
  await p.fill('#wiz-promo', '150');
  await p.click('[data-action="next"]');
  ok(await visibleStep(p) === 2 && (await p.textContent('[data-error-for="product.promo_price"]')).length > 0, 'promo >= price rejected');
  await p.fill('#wiz-price', 'abc');
  await p.fill('#wiz-promo', '');
  await p.click('[data-action="next"]');
  ok((await p.textContent('[data-error-for="product.price"]')).length > 0, 'non-numeric price rejected');
  await p.fill('#wiz-price', '320');
  await p.fill('#wiz-promo', '280');
  await p.fill('#wiz-desc', 'Huile d’argan et eau de rose.');
  await p.fill('#wiz-offer', 'Livraison offerte');

  // 5. Photos: rejected type, add two, change primary, remove
  const bad = path.join(os.tmpdir(), 'cf-not-an-image.txt');
  fs.writeFileSync(bad, 'not an image');
  await p.setInputFiles('#wiz-photos', bad);
  ok((await p.textContent('[data-photo-errors]')).includes('cf-not-an-image.txt'), 'non-image file rejected with message');
  await p.setInputFiles('#wiz-photos', [path.join(DEMO, 'cosmetics-natural-oils.jpg'), path.join(DEMO, 'cosmetics-cream.jpg')]);
  await p.waitForSelector('.cf-photo:nth-child(2)');
  ok(await p.locator('.cf-photo').count() === 2, 'two photo previews');
  ok((await p.getAttribute('.cf-photo:nth-child(1) img', 'src')).startsWith('data:image/jpeg'), 'preview is a local downscaled data URL');
  ok(await p.locator('.cf-photo.is-primary').count() === 1, 'one primary photo');
  await p.click('.cf-photo:nth-child(2) [data-photo-primary]');
  ok(await p.evaluate(() => document.querySelector('.cf-photo:nth-child(2)').classList.contains('is-primary')), 'primary photo can be changed');
  await p.click('.cf-photo:nth-child(1) [data-photo-remove]');
  ok(await p.locator('.cf-photo').count() === 1, 'photo removed');
  ok(await p.evaluate(() => document.querySelector('.cf-photo').classList.contains('is-primary')), 'remaining photo is primary');
  ok(await p.isHidden('[data-no-photo]'), 'no-photo hint hidden when a photo exists');

  // 6. Live preview reflects the entered data
  ok((await p.textContent('[data-live-cat="perfume"] [data-cfd="headline"]')).includes('Coffret Argan'), 'live preview headline = product name');
  ok((await p.textContent('[data-live-cat="perfume"] [data-cfd="price-amount"]')).includes('280'), 'live preview shows promo price');

  // 7. State survives a reload (step + values + photo)
  await p.click('[data-action="next"]');
  ok(await visibleStep(p) === 3, 'step 3 reached');
  ok(await p.isChecked('input[name="prefs.objective"][value="promotion"]'), 'objective suggested from promo price');
  await p.click('label.cf-choice:has(input[name="prefs.language"][value="ary"])');
  await p.click('label.cf-choice:has(input[name="prefs.format"][value="square"])');
  await p.click('label.cf-pill:has(input[name="prefs.style"][value="bold"])');
  await p.reload({ waitUntil: 'networkidle' });
  ok(await visibleStep(p) === 3, 'reload keeps the current step');
  ok(await p.isChecked('input[name="prefs.language"][value="ary"]'), 'reload keeps language');
  ok(await p.isChecked('input[name="prefs.style"][value="bold"]'), 'reload keeps style');
  await p.click('[data-goto="2"]');
  ok(await p.inputValue('#wiz-name') === 'Coffret Argan & Rose', 'reload keeps product name');
  ok(await p.locator('.cf-photo').count() === 1, 'reload keeps photo');

  // 8. Review, edit a previous step, come back
  ok(await p.isDisabled('[data-goto="4"]'), 'unvisited step 4 cannot be skipped to from step 2');
  await p.click('[data-goto="3"]');
  await p.click('[data-action="next"]');
  ok(await visibleStep(p) === 4, 'review reached');
  const review = await p.textContent('[data-review="product"]');
  ok(review.includes('Coffret Argan & Rose') && review.includes('280') && review.includes('Livraison offerte'), 'review lists product data');
  ok((await p.textContent('[data-review="prefs"]')).includes('Darija'), 'review lists preferences');
  ok(await p.isVisible('[data-action="generate"]') && await p.isHidden('[data-action="next"]'), 'generate replaces continue on step 4');
  await p.click('.cf-review:has([data-review="product"]) [data-goto="2"]');
  ok(await visibleStep(p) === 2, 'edit returns to step 2');
  await p.fill('#wiz-name', 'Coffret Argan & Rose Deluxe');
  await p.click('[data-goto="4"]');
  ok((await p.textContent('[data-review="product"]')).includes('Deluxe'), 'edit is reflected in review');

  // 9. Demo transition to Results with the draft
  await p.click('[data-action="generate"]');
  ok(await p.waitForSelector('[data-generating]:not([hidden])', { timeout: 5000 }).then(() => true, () => false), 'demo generating overlay shown');
  await p.waitForURL(/\/app\/results\?.*source=wizard/, { timeout: 10000 });
  await p.waitForLoadState('networkidle');
  ok(await p.isVisible('[data-wizard-banner="demo"]'), 'results show the demo banner');
  ok((await p.textContent('.cf-proposal:nth-child(1) [data-cfd="headline"]')).includes('Deluxe'), 'results headline = product name');
  ok((await p.getAttribute('.cf-proposal:nth-child(1) [data-cfd="image"]', 'src')).startsWith('data:image/jpeg'), 'results use the uploaded photo');
  ok(await p.evaluate(() => [...document.querySelectorAll('.cf-proposal .cfd-wrap')].every((w) => w.dataset.format === 'square')), 'results use the chosen format');
  ok(await p.evaluate(() => [...document.querySelectorAll('.cf-proposal .cfd')].every((a) => a.classList.contains('cfd--bold') && a.lang === 'ar-MA' && a.dir === 'rtl')), 'results use style + Darija direction');
  ok(new Set(await p.$$eval('.cf-proposal .cfd', (els) => els.map((e) => e.dataset.layout))).size === 3, 'three distinct layouts');
  ok((await p.textContent('[data-brief-chips]')).includes('Deluxe'), 'brief chips reflect the draft');

  // 10. "Edit in the wizard" keeps the draft
  await p.click('[data-wizard-banner="demo"] a');
  await p.waitForLoadState('networkidle');
  ok(await visibleStep(p) === 4, 'edit link reopens the review step');

  // 11. Start over asks for confirmation and clears the draft
  await p.click('[data-action="start-over"]');
  await p.waitForSelector('#cf-discard-modal.show');
  await p.click('[data-action="confirm-discard"]');
  await p.waitForSelector('#cf-discard-modal', { state: 'hidden' });
  ok(await visibleStep(p) === 1, 'start over returns to step 1');
  await p.click('[data-action="next"]');
  ok(await p.inputValue('#wiz-name') === '', 'start over cleared the product');

  // 12. Results without a draft show the explanatory banner
  await p.evaluate(() => sessionStorage.clear());
  await p.goto(`${BASE}/app/results?lang=fr&source=wizard&demo=perfume`, { waitUntil: 'networkidle' });
  ok(await p.isVisible('[data-wizard-banner="empty"]') && await p.isHidden('[data-wizard-banner="demo"]'), 'no-draft banner on results');

  // 13. Dashboard shortcut (?product=2) preselects a saved product on step 2
  await fresh(p, '&product=2');
  ok(await visibleStep(p) === 2, 'product shortcut opens step 2');
  ok(await p.inputValue('#wiz-name') === 'Coffret Argan & Rose', 'saved product prefilled');
  ok(await p.getAttribute('[data-saved-product="2"]', 'aria-pressed') === 'true', 'saved product marked active');

  // 14. Keyboard: Enter in a text field continues, never submits the page
  await p.focus('#wiz-name');
  await p.keyboard.press('Enter');
  ok(await visibleStep(p) === 3, 'Enter continues to the next step');

  ok(errors.length === 0, `no console errors in the journey: ${errors.join(' | ')}`);
  await ctx.close();

  // 15. Every step × language × width: overflow, console, assets, keys
  for (const lang of ['ar', 'fr', 'en']) for (const w of [390, 768, 1024, 1280, 1440]) {
    const c = await b.newContext({ viewport: { width: w, height: 900 } });
    const pg = await c.newPage();
    const errs = [], bad = [];
    pg.on('pageerror', (e) => errs.push(e.message));
    pg.on('console', (m) => m.type() === 'error' && errs.push(m.text()));
    pg.on('response', (r) => r.status() >= 400 && bad.push(`${r.status()} ${r.url()}`));
    pg.on('dialog', (d) => d.accept());
    await pg.goto(`${BASE}/app/create?lang=${lang}&product=1`, { waitUntil: 'networkidle' });
    await pg.evaluate(() => sessionStorage.clear());
    await pg.goto(`${BASE}/app/create?lang=${lang}&product=1`, { waitUntil: 'networkidle' });
    for (const step of [1, 2, 3, 4]) {
      await pg.click(`[data-goto="${step}"]`).catch(() => {});
      await pg.waitForTimeout(400);
      const tag = `${lang} ${w}px step ${step}`;
      ok(await visibleStep(pg) === step, `${tag} reachable`);
      const over = await pg.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      ok(over <= 0, `${tag} horizontal overflow +${over}px`);
      const keys = await pg.evaluate(() => document.body.innerText.match(/\b(common|marketing|app|options|designs|wizard)\.[a-z_]+\.[a-z_.]+/g) || []);
      ok(keys.length === 0, `${tag} untranslated keys ${keys.join(',')}`);
    }
    ok(errs.length === 0, `${lang} ${w}px console errors: ${errs.join(' | ')}`);
    ok(bad.length === 0, `${lang} ${w}px failed requests: ${bad.join(' | ')}`);
    await c.close();
  }

  console.log(`checks=${checks} failures=${fails}`);
  await b.close();
  process.exit(fails ? 1 : 0);
})();
