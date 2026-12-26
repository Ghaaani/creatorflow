/**
 * CreatorFlow — creation wizard (Phase 2 interactive prototype).
 *
 * - Draft state lives in sessionStorage (this tab only) and survives reloads,
 *   step changes and visits to other pages; photos are downscaled in the
 *   browser and never uploaded.
 * - Text fields are validated client-side, then once more by the stateless
 *   server endpoint (CreatePostDraftRequest) before the demo transition.
 * - "Generate" shows a clearly labelled demo transition and opens Results,
 *   which re-uses the same draft to fill the templates. No AI call is made.
 * - Saved products come from the same demo store as My Products. Picking one
 *   COPIES its data into the draft: editing the post never changes the product.
 */
import { DRAFT_KEY, storage, readConfig, parsePrice, buildModel, hydrateDesign, formatAmount } from './demo-preview.js';
import { primaryPhotoOf } from './product-store.js';
import { workspace } from './workspace.js';
import { resolveBrand } from './brand.js';
import { checkFile, downscale, newId } from './photo-utils.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const fmt = (str, vars) => Object.entries(vars).reduce((s, [k, v]) => s.replaceAll(`:${k}`, v), str);

export function initWizard(root) {
    const cfg = readConfig();
    if (!cfg) return;
    const t = cfg.i18n;
    const form = $('#cf-wizard-form', root);
    const L = cfg.limits;
    // Shared demo stores (same instances as dashboard, products, results, history).
    const ws = workspace();
    const products = ws.products;
    // Business profile (demo store). Its values are DEFAULTS for new posts only:
    // per-post choices live in the draft and never change the saved profile.
    const profile = ws.business.get();
    let leaving = false;
    let saveTimer;

    const defaults = () => ({
        v: 1,
        step: 1,
        maxStep: 1,
        category: profile?.category || cfg.accountCategory,
        product: { name: '', description: '', price: '', promo_price: '', currency: cfg.defaults.currency, offer: '', cta: '', photos: [], primary: null, saved_id: null },
        prefs: {
            language: profile?.language || cfg.defaults.language, objective: cfg.defaults.objective, objectiveTouched: false,
            format: cfg.defaults.format, style: cfg.defaults.style, instructions: profile?.instructions || '',
            tone: profile?.tone || 'auto',
            brand_colors: profile?.brand.mode === 'custom' ? 'profile' : 'category',
            contact: profile?.ad_contact || 'none',
        },
    });

    // ---------- State ----------
    let state = defaults();
    const stored = storage.get(DRAFT_KEY);
    let restored = false;
    if (stored && stored.v === 1 && cfg.categories[stored.category]) {
        const d = defaults();
        state = { ...d, ...stored, product: { ...d.product, ...stored.product }, prefs: { ...d.prefs, ...stored.prefs } };
        restored = hasContent();
    }

    function hasContent() {
        const p = state.product;
        return Boolean(p.name.trim() || p.description.trim() || p.photos.length);
    }

    function save(immediate = false) {
        clearTimeout(saveTimer);
        const run = () => {
            try {
                storage.set(DRAFT_KEY, state);
            } catch {
                // Quota exceeded: keep only the main photo, then none.
                const main = state.product.photos.find((p) => p.id === state.product.primary);
                state.product.photos = main ? [main] : [];
                photoMessage(t.errors.storage);
                renderPhotos();
                try { storage.set(DRAFT_KEY, state); } catch { state.product.photos = []; renderPhotos(); try { storage.set(DRAFT_KEY, state); } catch { /* give up */ } }
            }
            $('[data-saved-indicator]', root).hidden = !hasContent();
        };
        immediate ? run() : (saveTimer = setTimeout(run, 200));
    }

    const getPath = (path) => path.split('.').reduce((o, k) => o?.[k], state);
    const setPath = (path, value) => {
        const keys = path.split('.');
        const last = keys.pop();
        keys.reduce((o, k) => o[k], state)[last] = value;
    };

    // ---------- Inputs <-> state ----------
    function syncInputs() {
        $$('input[name], textarea[name], select[name]', form).forEach((el) => {
            const value = getPath(el.name);
            if (el.type === 'radio') el.checked = el.value === value;
            else if (el.type !== 'file') el.value = value ?? '';
        });
        updateCounters();
    }

    form.addEventListener('input', onFieldChange);
    form.addEventListener('change', onFieldChange);
    function onFieldChange(e) {
        const el = e.target;
        if (!el.name || el.type === 'file') return;
        if (el.type === 'radio' && !el.checked) return;
        setPath(el.name, el.value);
        if (el.name === 'prefs.objective') state.prefs.objectiveTouched = true;
        clearFieldError(el.name);
        updateCounters();
        save(el.type === 'radio' || el.tagName === 'SELECT');
        renderDynamic();
    }

    function updateCounters() {
        $$('[data-counter-for]', root).forEach((c) => {
            const input = document.getElementById(c.dataset.counterFor);
            const max = Number(input.maxLength);
            const left = max - [...input.value].length;
            c.textContent = fmt(t.charsLeft, { n: left });
            // Only shown when the limit gets close, to keep labels calm.
            c.hidden = left > Math.max(10, Math.round(max * 0.25));
            c.classList.toggle('is-low', left <= 10);
        });
    }

    // ---------- Validation ----------
    function validateStep(n) {
        const e = {};
        if (n === 1 && !cfg.categories[state.category]) e.category = t.errors.category;
        if (n === 2) {
            const p = state.product;
            const name = p.name.trim();
            if (!name) e['product.name'] = t.errors.name_required;
            else if ([...name].length < 2) e['product.name'] = t.errors.name_min;
            else if ([...name].length > L.name) e['product.name'] = t.errors.name_max;
            if ([...p.description].length > L.description) e['product.description'] = t.errors.description_max;
            const price = parsePrice(p.price);
            const promo = parsePrice(p.promo_price);
            if (price !== null && (Number.isNaN(price) || price <= 0 || price > L.maxPrice)) e['product.price'] = t.errors.price_invalid;
            if (promo !== null) {
                if (Number.isNaN(promo) || promo <= 0) e['product.promo_price'] = t.errors.price_invalid;
                else if (price === null) e['product.price'] = t.errors.price_needed;
                else if (!Number.isNaN(price) && promo >= price) e['product.promo_price'] = t.errors.promo_lower;
            }
            if ([...p.offer].length > L.offer) e['product.offer'] = t.errors.offer_max;
            if ([...p.cta].length > L.cta) e['product.cta'] = t.errors.cta_max;
            if (p.photos.length > L.photos) e.photos = t.errors.photos_max;
        }
        if (n === 3 && [...state.prefs.instructions].length > L.instructions) e['prefs.instructions'] = t.errors.instructions_max;
        return e;
    }

    const stepOfField = (field) => (field === 'category' ? 1 : field.startsWith('prefs.') ? 3 : 2);

    function clearErrors() {
        $$('.is-invalid', form).forEach((el) => { el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); });
        $$('[data-error-for]', form).forEach((el) => { el.textContent = ''; });
        $('[data-error-summary]', root).hidden = true;
    }

    function clearFieldError(name) {
        const fb = $(`[data-error-for="${CSS.escape(name)}"]`, form);
        if (fb) fb.textContent = '';
        $$(`[name="${CSS.escape(name)}"]`, form).forEach((el) => { el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); });
        if (!$$('.is-invalid', form).length) $('[data-error-summary]', root).hidden = true;
    }

    function showErrors(errors) {
        clearErrors();
        let first = null;
        Object.entries(errors).forEach(([field, msg]) => {
            if (field === 'photos') { photoMessage(msg); return; }
            const fb = $(`[data-error-for="${CSS.escape(field)}"]`, form);
            if (fb) fb.textContent = Array.isArray(msg) ? msg[0] : msg;
            $$(`[name="${CSS.escape(field)}"]`, form).forEach((el) => {
                if (el.type !== 'radio') { el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true'); }
                first ??= el;
            });
        });
        const summary = $('[data-error-summary]', root);
        summary.querySelector('span').textContent = t.errors.fix_above;
        summary.hidden = false;
        (first || summary).focus({ preventScroll: false });
    }

    // ---------- Navigation ----------
    function goTo(target, { validate = true, focus = true } = {}) {
        target = Math.max(1, Math.min(4, target));
        if (validate && target > state.step) {
            for (let n = state.step; n < target; n++) {
                const errors = validateStep(n);
                if (Object.keys(errors).length) {
                    state.step = n;
                    render();
                    showErrors(errors);
                    return false;
                }
            }
        }
        if (target === 3) suggestObjective();
        state.step = target;
        state.maxStep = Math.max(state.maxStep, target);
        clearErrors();
        save(true);
        render();
        const url = new URL(location.href);
        url.searchParams.set('step', target);
        url.searchParams.delete('product');
        history.replaceState(null, '', url);
        if (focus) {
            const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, behavior: smooth ? 'smooth' : 'auto' });
            $(`[data-step="${target}"]`, root).focus({ preventScroll: true });
        }
        return true;
    }

    root.addEventListener('click', (e) => {
        const goto = e.target.closest('[data-goto]');
        if (goto && !goto.disabled) { e.preventDefault(); goTo(Number(goto.dataset.goto)); return; }
        const action = e.target.closest('[data-action]')?.dataset.action;
        if (action === 'next') goTo(state.step + 1);
        if (action === 'back') goTo(state.step - 1, { validate: false });
        if (action === 'generate') generate();
        if (action === 'start-over') window.bootstrap.Modal.getOrCreateInstance('#cf-discard-modal').show();
    });
    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-action="confirm-discard"]')) return;
        storage.remove(DRAFT_KEY);
        state = defaults();
        syncInputs();
        renderPhotos();
        photoMessage('');
        window.bootstrap.Modal.getInstance('#cf-discard-modal')?.hide();
        goTo(1, { validate: false });
    });

    // Enter in a text input = Continue (not form submit)
    form.addEventListener('submit', (e) => { e.preventDefault(); state.step < 4 ? goTo(state.step + 1) : generate(); });
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('input[type="text"]')) { e.preventDefault(); goTo(state.step + 1); }
    });

    // ---------- Objective suggestion ----------
    function suggestedObjective() {
        const p = state.product;
        return (parsePrice(p.promo_price) > 0 || p.offer.trim()) ? 'promotion' : 'launch';
    }
    function suggestObjective() {
        if (!state.prefs.objectiveTouched) state.prefs.objective = suggestedObjective();
        syncInputs();
    }

    // ---------- Saved products ----------
    root.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-saved-product]');
        if (!btn) return;
        const sp = products.get(btn.dataset.savedProduct);
        if (sp) applySavedProduct(sp);
    });
    /** Copy a saved product into the draft (all photos, main photo, prices, message). */
    function applySavedProduct(sp) {
        const photos = sp.photos.map((ph) => ({ id: newId('sp'), src: ph.src, name: ph.name, from: ph.id }));
        const main = photos.find((ph) => ph.from === primaryPhotoOf(sp)?.id) || photos[0];
        Object.assign(state.product, {
            name: sp.name, description: sp.description || '', price: sp.price ? String(sp.price) : '',
            promo_price: sp.promo_price ? String(sp.promo_price) : '', currency: sp.currency,
            offer: sp.offer || '', cta: sp.cta || '',
            photos: photos.map(({ from, ...ph }) => ph), primary: main?.id ?? null,
            saved_id: sp.id, saved_name: sp.name,
        });
        state.category = sp.category;
        state.prefs.objectiveTouched = false;
        clearErrors();
        syncInputs();
        renderPhotos();
        save();
        renderDynamic();
    }

    // ---------- Photos ----------
    const fileInput = $('#wiz-photos', root);
    const dropzone = $('[data-dropzone]', root);
    fileInput.addEventListener('change', () => { handleFiles(fileInput.files); fileInput.value = ''; });
    ['dragenter', 'dragover'].forEach((ev) => dropzone.addEventListener(ev, (e) => { e.preventDefault(); dropzone.classList.add('is-dragover'); }));
    ['dragleave', 'drop'].forEach((ev) => dropzone.addEventListener(ev, (e) => { e.preventDefault(); dropzone.classList.remove('is-dragover'); }));
    dropzone.addEventListener('drop', (e) => handleFiles(e.dataTransfer.files));

    function photoMessage(msg) { $('[data-photo-errors]', root).textContent = msg; }

    async function handleFiles(files) {
        const messages = [];
        for (const file of Array.from(files || [])) {
            if (state.product.photos.length >= L.photos) { messages.push(t.errors.photos_max); break; }
            const problem = checkFile(file, L.photoBytes);
            if (problem) { messages.push(fmt(t.errors[problem], { name: file.name })); continue; }
            try {
                const src = await downscale(file, L.photoEdge);
                const photo = { id: newId('p'), src, name: file.name };
                state.product.photos.push(photo);
                if (!state.product.primary || !state.product.photos.some((p) => p.id === state.product.primary)) state.product.primary = photo.id;
            } catch {
                messages.push(fmt(t.errors.photo_read, { name: file.name }));
            }
        }
        photoMessage([...new Set(messages)].join(' '));
        renderPhotos();
        save(true);
        renderDynamic();
    }

    function renderPhotos() {
        const grid = $('[data-photo-grid]', root);
        grid.replaceChildren();
        state.product.photos.forEach((p) => {
            const isPrimary = p.id === state.product.primary;
            const item = document.createElement('div');
            item.className = `cf-photo${isPrimary ? ' is-primary' : ''}`;
            item.dataset.photoId = p.id;
            const img = document.createElement('img');
            img.src = p.src;
            img.alt = p.name;
            item.append(img);
            if (isPrimary) {
                const badge = document.createElement('span');
                badge.className = 'cf-chip chip-navy cf-photo-main';
                badge.innerHTML = '<i class="bi bi-star-fill"></i> ';
                badge.append(t.primary);
                item.append(badge);
            } else {
                const star = document.createElement('button');
                star.type = 'button';
                star.className = 'cf-photo-star';
                star.dataset.photoPrimary = p.id;
                star.setAttribute('aria-label', `${t.makePrimary} — ${p.name}`);
                star.title = t.makePrimary;
                star.innerHTML = '<i class="bi bi-star"></i>';
                item.append(star);
            }
            const del = document.createElement('button');
            del.type = 'button';
            del.className = 'cf-photo-del';
            del.dataset.photoRemove = p.id;
            del.setAttribute('aria-label', `${t.removePhoto} — ${p.name}`);
            del.title = t.removePhoto;
            del.innerHTML = '<i class="bi bi-x-lg"></i>';
            item.append(del);
            grid.append(item);
        });
        const n = state.product.photos.length;
        dropzone.classList.toggle('is-full', n >= L.photos);
        fileInput.disabled = n >= L.photos;
        $('[data-no-photo]', root).hidden = n > 0;
    }

    root.addEventListener('click', (e) => {
        const rm = e.target.closest('[data-photo-remove]');
        const pr = e.target.closest('[data-photo-primary]');
        if (rm) {
            state.product.photos = state.product.photos.filter((p) => p.id !== rm.dataset.photoRemove);
            if (!state.product.photos.some((p) => p.id === state.product.primary)) state.product.primary = state.product.photos[0]?.id ?? null;
            photoMessage('');
            renderPhotos();
            save(true);
            renderDynamic();
            (state.product.photos.length ? $('.cf-photo-del', root) : fileInput).focus();
        } else if (pr) {
            state.product.primary = pr.dataset.photoPrimary;
            renderPhotos();
            save(true);
            renderDynamic();
            $(`[data-photo-id="${CSS.escape(pr.dataset.photoPrimary)}"] .cf-photo-del`, root)?.focus();
        }
    });

    // ---------- Rendering ----------
    const liveSnapshots = new Map();
    $$('[data-live-cat]', root).forEach((el) => liveSnapshots.set(el.dataset.liveCat, el.innerHTML));

    function render() {
        const step = state.step;
        $$('[data-step]', root).forEach((s) => { s.hidden = Number(s.dataset.step) !== step; });
        $$('[data-stepper-item]', root).forEach((li) => {
            const n = Number(li.dataset.stepperItem);
            li.classList.toggle('is-current', n === step);
            li.classList.toggle('is-done', n < step || (n <= state.maxStep && n !== step));
            const btn = li.querySelector('button');
            btn.disabled = n > state.maxStep && n !== step + 1;
            n === step ? btn.setAttribute('aria-current', 'step') : btn.removeAttribute('aria-current');
        });
        $('[data-step-of]', root).textContent = fmt(t.stepOf, { n: step });
        $('[data-step-name]', root).textContent = ` · ${t.steps[step - 1]}`;
        form.dataset.stepCurrent = step;
        const back = $('[data-action="back"]', root);
        back.style.visibility = step === 1 ? 'hidden' : '';
        back.setAttribute('aria-hidden', step === 1 ? 'true' : 'false');
        back.tabIndex = step === 1 ? -1 : 0;
        $('[data-action="next"]', root).hidden = step === 4;
        $('[data-action="generate"]', root).hidden = step !== 4;
        renderDynamic();
    }

    function renderDynamic() {
        const cat = cfg.categories[state.category];
        // Step 1 helpers
        $$('[data-cat-fan]', root).forEach((el) => { el.hidden = el.dataset.catFan !== state.category; });
        computeBrand();
        const pre = $('[data-preselected-note]', root);
        pre.hidden = !profile || state.category !== profile.category;
        if (profile) pre.querySelector('.cf-chip').lastChild.textContent = ` ${fmt(t.preselected, { name: profile.name })}`;
        const biz = document.documentElement.lang === 'ar' ? cat.business.ar : cat.business.latin;
        $('[data-example-business]', root).textContent = profile ? '' : fmt(t.exampleBusiness, { name: biz });
        // Step 2 helpers
        renderSavedStrip();
        const editing = $('[data-editing-note]', root);
        editing.hidden = !state.editing;
        if (state.editing) editing.querySelector('span').textContent = fmt(t.editing, { name: state.editing.title });
        const note = $('[data-prefilled-note]', root);
        note.hidden = !state.product.saved_id;
        if (state.product.saved_id) note.querySelector('span').textContent = fmt(t.saved.prefilled, { name: state.product.saved_name || state.product.name });
        // Step 3 helpers
        const sug = suggestedObjective();
        $$('[data-suggest]', root).forEach((b) => { b.hidden = b.dataset.suggest !== sug; });
        // Live preview
        renderBranding();
        renderLive();
        if (state.step === 4) renderReview();
    }

    /** Shortcuts: active/draft products of the selected category, most recent first. */
    function renderSavedStrip() {
        const items = products.all()
            .filter((p) => p.status !== 'archived' && p.category === state.category)
            .sort((a, b) => b.updated_at.localeCompare(a.updated_at))
            .slice(0, 8);
        $('[data-saved-block]', root).hidden = items.length === 0;
        const strip = $('[data-saved-strip]', root);
        const lang = document.documentElement.lang === 'fr' ? 'fr' : 'en';
        strip.replaceChildren(...items.map((p) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'cf-saved-item';
            b.setAttribute('role', 'listitem');
            b.dataset.savedProduct = p.id;
            const on = p.id === String(state.product.saved_id);
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
            const src = primaryPhotoOf(p)?.src;
            if (src) b.append(Object.assign(document.createElement('img'), { src, alt: '' }));
            const text = document.createElement('span');
            text.className = 'min-w-0';
            const name = Object.assign(document.createElement('span'), { className: 'cf-saved-name', textContent: p.name });
            name.dir = 'auto';
            const amount = p.promo_price || p.price;
            const price = Object.assign(document.createElement('span'), { className: 'cf-saved-price ltr-iso', textContent: amount ? `${formatAmount(amount, lang)} ${cfg.productStore.currency[p.currency] || p.currency}` : '' });
            text.append(name, price);
            b.append(text);
            return b;
        }));
    }

    /** Brand snapshot for this post (stored in the draft, reused by Results and saved creations). */
    function computeBrand() {
        state.brand = resolveBrand({
            profile,
            overrides: { colors: state.prefs.brand_colors, contact: state.prefs.contact },
            category: state.category,
            categories: cfg.categories,
            lang: state.prefs.language,
        });
    }

    function renderBranding() {
        const b = state.brand;
        const panel = $('[data-brand-panel]', root);
        if (!panel || !b) return;
        const B = t.business;
        const mark = $('[data-brand-mark]', panel);
        mark.replaceChildren();
        mark.style.background = b.palette.primary;
        mark.style.color = b.palette.onPrimary;
        if (b.logo) mark.append(Object.assign(document.createElement('img'), { src: b.logo, alt: '' }));
        else mark.textContent = b.initials;
        mark.classList.toggle('has-logo', Boolean(b.logo));
        $('[data-brand-name]', panel).textContent = b.business;
        $('[data-brand-source]', panel).textContent = { profile: B.source_profile, demo: B.source_demo, example: B.source_example }[b.source];
        $('[data-brand-logo-note]', panel).hidden = !profile || Boolean(b.logo);
        $('[data-brand-swatches]', panel).innerHTML = ['primary', 'accent', 'bg'].map((k) => `<i style="background:${b.palette[k]}"></i>`).join('');
        $('[data-brand-overrides]', panel).hidden = !profile;
        $('[data-brand-empty]', panel).hidden = Boolean(profile);
        $('[data-brand-colors-field]', panel).hidden = !profile || profile.brand.mode !== 'custom';
        if (profile) {
            // Only offer contacts that exist in the profile.
            const has = { none: true, phone: profile.contact.phone, whatsapp: profile.contact.whatsapp, instagram: profile.social.instagram, website: profile.contact.website };
            $$('#wiz-brand-contact option', panel).forEach((o) => { o.hidden = !has[o.value]; o.disabled = !has[o.value]; });
            if (!has[state.prefs.contact]) state.prefs.contact = 'none';
        }
    }

    function renderLive() {
        $$('[data-live-cat]', root).forEach((el) => {
            const active = el.dataset.liveCat === state.category;
            el.hidden = !active;
            if (!active) return;
            if (!state.product.name.trim()) {
                // Nothing entered yet: show the untouched example design.
                if (el.dataset.hydrated) { el.innerHTML = liveSnapshots.get(el.dataset.liveCat); delete el.dataset.hydrated; }
                const wrap = el.querySelector('.cfd-wrap');
                if (wrap) wrap.dataset.format = state.prefs.format;
                return;
            }
            hydrateDesign(el, buildModel(state, cfg, 0));
            el.dataset.hydrated = '1';
        });
        $('[data-live-style]', root).textContent = t.styles[state.prefs.style] || '';
        const inline = $('[data-live-inline]', root);
        if (inline && state.step === 4) {
            const src = $(`[data-live-cat="${state.category}"]`, root);
            inline.innerHTML = src ? src.innerHTML : '';
        }
    }

    function row(dl, label, value) {
        const dt = document.createElement('dt');
        dt.textContent = label;
        const dd = document.createElement('dd');
        if (value instanceof Node) dd.append(value); else dd.textContent = value || t.none;
        const wrap = document.createElement('div');
        wrap.className = 'cf-review-row';
        wrap.append(dt, dd);
        dl.append(wrap);
    }

    function renderReview() {
        const lbl = (key) => t.review[key];
        const p = state.product;
        const cat = cfg.categories[state.category];
        const uiArabic = document.documentElement.lang === 'ar';

        const b = $('[data-review="business"]', root);
        b.replaceChildren();
        row(b, lbl('category'), t.categories[state.category]);
        if (state.category !== cfg.accountCategory) row(b, lbl('example'), uiArabic ? cat.business.ar : cat.business.latin);

        const pr = $('[data-review="product"]', root);
        pr.replaceChildren();
        const name = document.createElement('span');
        name.dir = 'auto';
        name.textContent = p.name;
        row(pr, lbl('name'), name);
        const desc = document.createElement('span');
        desc.dir = 'auto';
        desc.textContent = p.description || t.none;
        row(pr, lbl('description'), desc);
        const price = parsePrice(p.price);
        const promo = parsePrice(p.promo_price);
        const priceEl = document.createElement('span');
        if (price) {
            const lang = uiArabic ? 'ar' : 'fr';
            if (promo) {
                const old = document.createElement('s');
                old.className = 'text-muted me-2 ltr-iso';
                old.textContent = formatAmount(price, lang);
                const now = document.createElement('span');
                now.className = 'ltr-iso';
                now.textContent = `${formatAmount(promo, lang)} ${p.currency}`;
                priceEl.append(old, now);
            } else {
                priceEl.className = 'ltr-iso';
                priceEl.textContent = `${formatAmount(price, lang)} ${p.currency}`;
            }
        } else priceEl.textContent = t.noPrice;
        row(pr, lbl('price'), priceEl);
        if (p.offer.trim()) row(pr, lbl('offer'), Object.assign(document.createElement('span'), { dir: 'auto', textContent: p.offer }));
        if (p.cta.trim()) row(pr, lbl('cta'), Object.assign(document.createElement('span'), { dir: 'auto', textContent: p.cta }));
        const photos = document.createElement('div');
        if (p.photos.length) {
            photos.className = 'cf-review-thumbs';
            p.photos.forEach((ph) => photos.append(Object.assign(document.createElement('img'), { src: ph.src, alt: ph.name })));
        } else {
            photos.className = 'text-muted fw-normal';
            photos.textContent = t.demoPhoto;
        }
        row(pr, lbl('photos'), photos);

        const pf = $('[data-review="prefs"]', root);
        pf.replaceChildren();
        row(pf, lbl('language'), t.languages[state.prefs.language]);
        row(pf, lbl('objective'), t.objectives[state.prefs.objective]);
        row(pf, lbl('format'), t.formats[state.prefs.format]);
        row(pf, lbl('style'), t.styles[state.prefs.style]);
        row(pf, lbl('tone'), t.tones[state.prefs.tone] || t.tones.auto);
        const B = t.business;
        row(pf, lbl('brand'), `${state.brand.business} — ${{ profile: B.source_profile, demo: B.source_demo, example: B.source_example }[state.brand.source]}`);
        if (state.prefs.instructions.trim()) row(pf, lbl('instructions'), Object.assign(document.createElement('span'), { dir: 'auto', textContent: state.prefs.instructions }));
    }

    // ---------- Generate (demo) ----------
    async function generate() {
        for (const n of [1, 2, 3]) {
            const errors = validateStep(n);
            if (Object.keys(errors).length) { state.step = n; render(); showErrors(errors); return; }
        }
        const btn = $('[data-action="generate"]', root);
        btn.disabled = true;
        const p = state.product;
        const payload = {
            category: state.category,
            product: { name: p.name, description: p.description, price: p.price, promo_price: p.promo_price, currency: p.currency, offer: p.offer, cta: p.cta, photo_count: p.photos.length },
            prefs: {
                language: state.prefs.language, objective: state.prefs.objective, format: state.prefs.format, style: state.prefs.style,
                instructions: state.prefs.instructions, tone: state.prefs.tone, brand_colors: state.prefs.brand_colors, contact: state.prefs.contact,
            },
        };
        try {
            const res = await fetch(cfg.urls.validate, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content },
                body: JSON.stringify(payload),
                credentials: 'same-origin',
            });
            if (res.status === 422) {
                const { errors = {} } = await res.json();
                const firstField = Object.keys(errors)[0] || 'product.name';
                state.step = stepOfField(firstField);
                render();
                showErrors(Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, v[0]])));
                btn.disabled = false;
                return;
            }
            if (!res.ok) throw new Error(String(res.status));
        } catch {
            const summary = $('[data-error-summary]', root);
            summary.querySelector('span').textContent = t.errors.network;
            summary.hidden = false;
            btn.disabled = false;
            return;
        }
        // History: first generation of this draft = brief created; later ones (or editing a creation) = updated.
        ws.activity.log(state.editing || state.generatedAt ? 'brief_updated' : 'brief_created', state.editing
            ? { kind: 'creation', id: state.editing.creationId, name: state.product.name.trim() }
            : { kind: 'draft', id: null, name: state.product.name.trim() });
        state.generatedAt = Date.now();
        save(true);
        const overlay = $('[data-generating]', root.ownerDocument);
        overlay.hidden = false;
        const url = new URL(cfg.urls.results);
        url.searchParams.set('source', 'wizard');
        url.searchParams.set('demo', cfg.categories[state.category].set);
        url.searchParams.set('format', state.prefs.format);
        setTimeout(() => { leaving = true; location.href = url.toString(); }, 1100);
    }

    // Never lose a pending (debounced) save on reload / navigation.
    window.addEventListener('pagehide', () => { if (saveTimer) save(true); });

    // ---------- Leave warning ----------
    window.addEventListener('beforeunload', (e) => {
        if (leaving || !hasContent()) return;
        e.preventDefault();
        e.returnValue = '';
    });

    // ---------- Boot ----------
    syncInputs();
    renderPhotos();
    const requested = cfg.initial.product ? products.get(cfg.initial.product) : null;
    const initialProduct = requested && requested.status !== 'archived' ? requested : null;
    if (cfg.initial.product && !initialProduct) {
        // Deleted, unknown or archived product reference: explain, keep the draft as is.
        const notice = $('[data-product-notice]', root);
        $('[data-product-notice-text]', notice).textContent = requested ? t.saved.archived : t.saved.missing;
        notice.hidden = false;
        const u = new URL(location.href);
        u.searchParams.delete('product');
        history.replaceState(null, '', u);
    }
    if (initialProduct) {
        applySavedProduct(initialProduct);
        state.maxStep = Math.max(state.maxStep, 2);
        state.step = 1;
        goTo(2, { focus: false });
    } else {
        // Resume where the user was (or the step asked for in the URL), but never
        // beyond the first step that is still incomplete — without showing errors.
        let target = Math.min(cfg.initial.step || state.step || 1, Math.max(state.maxStep, 1));
        for (let n = 1; n < target; n++) {
            if (Object.keys(validateStep(n)).length) { target = n; break; }
        }
        state.step = target;
        render();
        if (target > 1) goTo(target, { validate: false, focus: false });
    }
    if (restored) window.cfToast?.(t.restored);
    $('[data-saved-indicator]', root).hidden = !hasContent();
}
