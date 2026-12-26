/**
 * CreatorFlow — My Products (Phase 2 interactive prototype).
 *
 * Page controllers for the product list, the add/edit form and the details
 * view. All data comes from the demo product store (product-store.js), so
 * the same products appear in the creation wizard. Server calls are limited
 * to stateless validation of the form's text fields.
 */
import { readConfig, parsePrice, formatAmount } from './demo-preview.js';
import { primaryPhotoOf, flash, StorageFullError } from './product-store.js';
import { workspace } from './workspace.js';
import { checkFile, downscale, newId } from './photo-utils.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const fmt = (str, vars) => Object.entries(vars).reduce((s, [k, v]) => s.replaceAll(`:${k}`, v), str);
const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const uiLang = () => document.documentElement.lang;
const toast = (m) => window.cfToast?.(m);
const fold = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ًͯ-ٟ]/g, '');

function setup() {
    const cfg = readConfig('cf-products-config');
    // Same store instance as the rest of the workspace (dashboard, wizard, history).
    const ws = workspace();
    const store = ws.products;
    const log = (type, product) => ws.activity.log(type, { kind: 'product', id: product.id, name: product.name });
    const t = cfg.i18n;
    const url = (name, id) => cfg.urls[name].replace('__ID__', encodeURIComponent(id));
    const money = (n, cur) => `${formatAmount(n, uiLang() === 'fr' ? 'fr' : 'en')} ${t.currency[cur] || cur}`;
    const date = (iso) => {
        try { return new Intl.DateTimeFormat(uiLang() === 'ar' ? 'ar-MA' : uiLang(), { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(iso)); } catch { return iso.slice(0, 10); }
    };
    const priceHtml = (p) => {
        if (!p.price) return `<span class="text-muted fw-normal">${esc(t.noPrice)}</span>`;
        if (p.promo_price && p.promo_price < p.price) {
            return `<s class="cf-prod-old ltr-iso">${esc(money(p.price, p.currency))}</s> <span class="ltr-iso">${esc(money(p.promo_price, p.currency))}</span>`;
        }
        return `<span class="ltr-iso">${esc(money(p.price, p.currency))}</span>`;
    };
    const statusChip = (s) => `<span class="cf-chip cf-status cf-status-${esc(s)}"><span class="cf-dot"></span>${esc(t.statuses[s])}</span>`;
    const catLabel = (c) => cfg.categories[c]?.label || c;
    const catIcon = (c) => cfg.categories[c]?.icon || 'bi-box';
    const imgOf = (p) => primaryPhotoOf(p)?.src || '';

    const flashMsg = flash.take();
    if (flashMsg) setTimeout(() => toast(flashMsg), 150);

    /** Shared delete flow (list + details). */
    function confirmDelete(product, onDone) {
        const modalEl = $('#cf-delete-modal');
        const text = $('[data-delete-text]', modalEl);
        text.textContent = text.dataset.template.replace('__NAME__', product.name);
        const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
        $('[data-action="confirm-delete"]', modalEl).onclick = () => {
            if (store.remove(product.id)) log('product_deleted', product);
            modal.hide();
            onDone();
        };
        modal.show();
    }

    function duplicate(product) {
        try {
            const copy = store.duplicate(product.id, t.copySuffix);
            if (copy) log('product_duplicated', copy);
            return copy;
        } catch (e) {
            if (e instanceof StorageFullError) toast(t.errors.storage);
            return null;
        }
    }

    return { ws, log, cfg, store, t, url, money, date, priceHtml, statusChip, catLabel, catIcon, imgOf, confirmDelete, duplicate };
}

// =====================================================================
// List
// =====================================================================
export function initProductsIndex(root) {
    const ctx = setup();
    const { cfg, store, t, url, priceHtml, statusChip, catLabel, catIcon, imgOf, date } = ctx;
    const list = $('[data-products]', root);
    const params = new URLSearchParams(location.search);
    const state = {
        q: params.get('q') || '',
        category: cfg.categories[params.get('category')] ? params.get('category') : '',
        status: cfg.statuses.includes(params.get('status')) ? params.get('status') : '',
        sort: ['recent', 'name_asc', 'name_desc'].includes(params.get('sort')) ? params.get('sort') : 'recent',
        view: ['grid', 'list'].includes(params.get('view')) ? params.get('view') : (sessionStorage.getItem('cf.products.view') || 'grid'),
        shown: cfg.limits.pageSize,
    };

    $$('[data-filter]', root).forEach((el) => {
        el.value = state[el.dataset.filter];
        let timer;
        const run = () => {
            if (state[el.dataset.filter] === el.value) return;
            state[el.dataset.filter] = el.value;
            state.shown = cfg.limits.pageSize;
            render();
        };
        // Only typing is debounced; selects apply immediately (URL updated at once).
        const apply = () => { clearTimeout(timer); el.type === 'search' ? (timer = setTimeout(run, 150)) : run(); };
        el.addEventListener('input', apply);
        el.addEventListener('change', apply);
    });

    function syncUrl() {
        const u = new URL(location.href);
        ['q', 'category', 'status'].forEach((k) => (state[k] ? u.searchParams.set(k, state[k]) : u.searchParams.delete(k)));
        state.sort !== 'recent' ? u.searchParams.set('sort', state.sort) : u.searchParams.delete('sort');
        u.searchParams.set('view', state.view);
        history.replaceState(null, '', u);
    }

    function filtered() {
        const q = fold(state.q.trim());
        const items = store.all().filter((p) => (!q || fold(p.name).includes(q))
            && (!state.category || p.category === state.category)
            && (!state.status || p.status === state.status));
        const collator = new Intl.Collator(uiLang(), { sensitivity: 'base', numeric: true });
        items.sort((a, b) => {
            if (state.sort === 'name_asc') return collator.compare(a.name, b.name);
            if (state.sort === 'name_desc') return collator.compare(b.name, a.name);
            return b.updated_at.localeCompare(a.updated_at);
        });
        return items;
    }

    function actionsMenu(p) {
        return `<div class="dropdown">
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-bs-toggle="dropdown" aria-expanded="false" aria-label="${esc(t.actions.more)} — ${esc(p.name)}"><i class="bi bi-three-dots"></i></button>
            <ul class="dropdown-menu dropdown-menu-end">
                ${p.status === 'archived' ? '' : `<li><a class="dropdown-item fw-semibold text-blue" href="${esc(url('wizard', p.id))}"><i class="bi bi-magic me-2"></i>${esc(t.actions.create_post)}</a></li><li><hr class="dropdown-divider"></li>`}
                <li><a class="dropdown-item" href="${esc(url('show', p.id))}"><i class="bi bi-eye me-2"></i>${esc(t.actions.view)}</a></li>
                <li><a class="dropdown-item" href="${esc(url('edit', p.id))}"><i class="bi bi-pencil me-2"></i>${esc(t.actions.edit)}</a></li>
                <li><button type="button" class="dropdown-item" data-act="duplicate" data-id="${esc(p.id)}"><i class="bi bi-copy me-2"></i>${esc(t.actions.duplicate)}</button></li>
                <li><hr class="dropdown-divider"></li>
                <li><button type="button" class="dropdown-item text-danger" data-act="delete" data-id="${esc(p.id)}"><i class="bi bi-trash3 me-2"></i>${esc(t.actions.delete)}</button></li>
            </ul></div>`;
    }

    function createPostBtn(p, cls) {
        return p.status === 'archived'
            ? `<button type="button" class="btn ${cls}" disabled title="${esc(t.statuses.archived)}"><i class="bi bi-magic"></i> ${esc(t.actions.create_post)}</button>`
            : `<a class="btn ${cls}" href="${esc(url('wizard', p.id))}" data-act="create-post"><i class="bi bi-magic"></i> ${esc(t.actions.create_post)}</a>`;
    }

    const thumb = (p) => (imgOf(p)
        ? `<img src="${esc(imgOf(p))}" alt="" loading="lazy">`
        : `<span class="cf-prod-noimg"><i class="bi ${esc(catIcon(p.category))}"></i></span>`);

    function card(p) {
        return `<article class="cf-prod-card" role="listitem" data-product-id="${esc(p.id)}">
            <a class="cf-prod-media" href="${esc(url('show', p.id))}" tabindex="-1" aria-hidden="true">${thumb(p)}
                ${statusChip(p.status)}
                ${p.photos.length > 1 ? `<span class="cf-prod-pcount"><i class="bi bi-images"></i> ${p.photos.length}</span>` : ''}</a>
            <div class="cf-prod-body">
                <div class="cf-prod-cat"><i class="bi ${esc(catIcon(p.category))}"></i> ${esc(catLabel(p.category))}</div>
                <h2 class="cf-prod-name"><a href="${esc(url('show', p.id))}" dir="auto">${esc(p.name)}</a></h2>
                <div class="cf-prod-price">${priceHtml(p)}</div>
                <div class="cf-prod-meta">${esc(fmt(t.updated, { date: date(p.updated_at) }))}</div>
            </div>
            <div class="cf-prod-actions">${createPostBtn(p, 'btn-soft btn-sm flex-grow-1')}${actionsMenu(p)}</div>
        </article>`;
    }

    function row(p) {
        return `<article class="cf-prod-row" role="listitem" data-product-id="${esc(p.id)}">
            <a class="cf-prod-row-thumb" href="${esc(url('show', p.id))}" tabindex="-1" aria-hidden="true">${thumb(p)}</a>
            <div class="cf-prod-row-main min-w-0">
                <h2 class="cf-prod-name"><a href="${esc(url('show', p.id))}" dir="auto">${esc(p.name)}</a></h2>
                <div class="cf-prod-cat"><i class="bi ${esc(catIcon(p.category))}"></i> ${esc(catLabel(p.category))}</div>
            </div>
            <div class="cf-prod-price">${priceHtml(p)}</div>
            <div class="cf-prod-row-status">${statusChip(p.status)}</div>
            <div class="cf-prod-meta cf-prod-row-date">${esc(date(p.updated_at))}</div>
            <div class="cf-prod-actions">${createPostBtn(p, 'btn-soft btn-sm')}${actionsMenu(p)}</div>
        </article>`;
    }

    function render() {
        const all = store.all();
        const items = filtered();
        const visible = items.slice(0, state.shown);
        list.className = state.view === 'list' ? 'cf-prod-list' : 'cf-prod-grid';
        list.innerHTML = visible.map(state.view === 'list' ? row : card).join('');
        $('[data-count]', root).textContent = all.length ? fmt(t.count, { n: items.length }) : '';
        $('[data-empty="none"]', root).hidden = all.length > 0;
        $('[data-empty="results"]', root).hidden = !(all.length > 0 && items.length === 0);
        $('[data-action="show-more"]', root).hidden = items.length <= state.shown;
        $$('[data-view]', root).forEach((b) => b.setAttribute('aria-pressed', b.dataset.view === state.view ? 'true' : 'false'));
        $('.cf-prod-toolbar', root).hidden = all.length === 0;
        syncUrl();
    }

    root.addEventListener('click', (e) => {
        const view = e.target.closest('[data-view]');
        if (view) { state.view = view.dataset.view; try { sessionStorage.setItem('cf.products.view', state.view); } catch { /* ignore */ } render(); return; }
        const action = e.target.closest('[data-action]')?.dataset.action;
        if (action === 'show-more') { state.shown += cfg.limits.pageSize; render(); }
        if (action === 'clear-filters') {
            Object.assign(state, { q: '', category: '', status: '' });
            $$('[data-filter]', root).forEach((el) => { el.value = state[el.dataset.filter]; });
            render();
            $('#prod-q').focus();
        }
        if (action === 'restore-demo') { store.reset(); render(); toast(t.toasts.restored); }
        const act = e.target.closest('[data-act]');
        if (!act || !act.dataset.id) return;
        const product = store.get(act.dataset.id);
        if (!product) return;
        if (act.dataset.act === 'duplicate') {
            const copy = ctx.duplicate(product);
            if (copy) { state.sort = 'recent'; $('#prod-sort').value = 'recent'; render(); toast(t.toasts.duplicated); }
        }
        if (act.dataset.act === 'delete') ctx.confirmDelete(product, () => { render(); toast(t.toasts.deleted); $('#prod-q').focus(); });
    });

    window.addEventListener('cf:products-changed', render);
    render();
}

// =====================================================================
// Add / edit form
// =====================================================================
export function initProductForm(root) {
    const ctx = setup();
    const { cfg, store, t, url, log } = ctx;
    const L = cfg.limits;
    const id = root.dataset.productId || null;
    const form = $('#cf-product-form', root);
    let existing = null;
    let dirty = false;
    let leaving = false;

    if (id) {
        existing = store.get(id);
        if (!existing) { $('[data-not-found]', root).hidden = false; form.remove(); return; }
    }
    form.hidden = false;

    const model = existing ? { ...existing, price: existing.price ?? '', promo_price: existing.promo_price ?? '' } : {
        name: '', description: '', category: cfg.accountCategory, price: '', promo_price: '', currency: 'MAD', offer: '', cta: '', status: 'active', photos: [], primary: null,
    };

    // ----- fields -----
    $$('input[name], textarea[name], select[name]', form).forEach((el) => {
        if (el.type === 'radio') el.checked = el.value === model[el.name];
        else if (el.type !== 'file') el.value = model[el.name] ?? '';
    });
    form.addEventListener('input', onInput);
    form.addEventListener('change', onInput);
    function onInput(e) {
        const el = e.target;
        if (!el.name || el.type === 'file' || (el.type === 'radio' && !el.checked)) return;
        model[el.name] = el.value;
        dirty = true;
        clearError(el.name);
        counters();
    }
    function counters() {
        $$('[data-counter-for]', form).forEach((c) => {
            const input = document.getElementById(c.dataset.counterFor);
            const max = Number(input.maxLength);
            const left = max - [...input.value].length;
            c.textContent = fmt(t.charsLeft, { n: left });
            c.hidden = left > Math.max(10, Math.round(max * 0.25));
            c.classList.toggle('is-low', left <= 10);
        });
    }
    counters();

    // ----- validation -----
    function validate() {
        const e = {};
        const name = model.name.trim();
        if (!name) e.name = t.errors.name_required;
        else if ([...name].length < 2) e.name = t.errors.name_min;
        else if ([...name].length > L.name) e.name = t.errors.name_max;
        if ([...model.description].length > L.description) e.description = t.errors.description_max;
        if (!cfg.categories[model.category]) e.category = t.errors.category;
        const price = parsePrice(model.price);
        const promo = parsePrice(model.promo_price);
        if (price !== null && (Number.isNaN(price) || price <= 0 || price > L.maxPrice)) e.price = t.errors.price_invalid;
        if (promo !== null) {
            if (Number.isNaN(promo) || promo <= 0) e.promo_price = t.errors.price_invalid;
            else if (price === null) e.price = t.errors.price_needed;
            else if (!Number.isNaN(price) && promo >= price) e.promo_price = t.errors.promo_lower;
        }
        if ([...model.offer].length > L.offer) e.offer = t.errors.offer_max;
        if ([...model.cta].length > L.cta) e.cta = t.errors.cta_max;
        if (!cfg.statuses.includes(model.status)) e.status = t.errors.status;
        return e;
    }
    function clearError(name) {
        const fb = $(`[data-error-for="${CSS.escape(name)}"]`, form);
        if (fb) fb.textContent = '';
        $$(`[name="${CSS.escape(name)}"]`, form).forEach((el) => { el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); });
        if (!$('.is-invalid', form)) $('[data-error-summary]', form).hidden = true;
    }
    function showErrors(errors) {
        $$('.is-invalid', form).forEach((el) => { el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); });
        $$('[data-error-for]', form).forEach((el) => { el.textContent = ''; });
        let first = null;
        Object.entries(errors).forEach(([field, msg]) => {
            const fb = $(`[data-error-for="${CSS.escape(field)}"]`, form);
            if (fb) fb.textContent = Array.isArray(msg) ? msg[0] : msg;
            $$(`[name="${CSS.escape(field)}"]`, form).forEach((el) => {
                if (el.type !== 'radio') { el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true'); }
                first ??= el;
            });
        });
        const summary = $('[data-error-summary]', form);
        summary.querySelector('span').textContent = t.errors.fix_above;
        summary.hidden = false;
        (first || summary).focus();
    }

    // ----- photos -----
    const grid = $('[data-photo-grid]', form);
    const input = $('#pf-photos', form);
    const dropzone = $('[data-dropzone]', form);
    const photoMsg = (m) => { $('[data-photo-errors]', form).textContent = m; };
    input.addEventListener('change', () => { addFiles(input.files); input.value = ''; });
    ['dragenter', 'dragover'].forEach((ev) => dropzone.addEventListener(ev, (e) => { e.preventDefault(); dropzone.classList.add('is-dragover'); }));
    ['dragleave', 'drop'].forEach((ev) => dropzone.addEventListener(ev, (e) => { e.preventDefault(); dropzone.classList.remove('is-dragover'); }));
    dropzone.addEventListener('drop', (e) => addFiles(e.dataTransfer.files));

    async function addFiles(files) {
        const msgs = [];
        for (const file of Array.from(files || [])) {
            if (model.photos.length >= L.photos) { msgs.push(t.errors.photos_max); break; }
            const problem = checkFile(file, L.photoBytes);
            if (problem) { msgs.push(fmt(t.errors[problem], { name: file.name })); continue; }
            try {
                const src = await downscale(file, L.photoEdge, 0.82);
                model.photos.push({ id: newId('ph'), src, name: file.name });
                if (!model.primary) model.primary = model.photos[0].id;
                dirty = true;
            } catch {
                msgs.push(fmt(t.errors.photo_read, { name: file.name }));
            }
        }
        photoMsg([...new Set(msgs)].join(' '));
        renderPhotos();
    }

    function renderPhotos() {
        grid.replaceChildren();
        model.photos.forEach((p, i) => {
            const isPrimary = p.id === model.primary;
            const item = document.createElement('div');
            item.className = `cf-photo${isPrimary ? ' is-primary' : ''}`;
            item.dataset.photoId = p.id;
            item.innerHTML = `<img src="" alt="">
                ${isPrimary ? `<span class="cf-chip chip-navy cf-photo-main"><i class="bi bi-star-fill"></i> ${esc(t.primary)}</span>`
                    : `<button type="button" class="cf-photo-star" data-photo-primary aria-label="${esc(t.makePrimary)} — ${esc(p.name)}" title="${esc(t.makePrimary)}"><i class="bi bi-star"></i></button>`}
                <button type="button" class="cf-photo-del" data-photo-remove aria-label="${esc(t.removePhoto)} — ${esc(p.name)}" title="${esc(t.removePhoto)}"><i class="bi bi-x-lg"></i></button>
                <div class="cf-photo-move">
                    <button type="button" data-photo-move="-1" ${i === 0 ? 'disabled' : ''} aria-label="${esc(t.moveEarlier)} — ${esc(p.name)}" title="${esc(t.moveEarlier)}"><i class="bi bi-chevron-left bi-flip"></i></button>
                    <button type="button" data-photo-move="1" ${i === model.photos.length - 1 ? 'disabled' : ''} aria-label="${esc(t.moveLater)} — ${esc(p.name)}" title="${esc(t.moveLater)}"><i class="bi bi-chevron-right bi-flip"></i></button>
                </div>`;
            const img = item.querySelector('img');
            img.src = p.src;
            img.alt = p.name;
            grid.append(item);
        });
        const n = model.photos.length;
        dropzone.classList.toggle('is-full', n >= L.photos);
        input.disabled = n >= L.photos;
        $('[data-photo-count]', form).textContent = fmt(t.photoCount, { n });
        $('[data-reorder-hint]', form).hidden = n < 2;
    }

    grid.addEventListener('click', (e) => {
        const item = e.target.closest('.cf-photo');
        if (!item) return;
        const pid = item.dataset.photoId;
        const idx = model.photos.findIndex((p) => p.id === pid);
        let focusSel = null;
        if (e.target.closest('[data-photo-remove]')) {
            model.photos.splice(idx, 1);
            if (model.primary === pid) model.primary = model.photos[0]?.id ?? null;
            focusSel = model.photos.length ? '.cf-photo-del' : null;
        } else if (e.target.closest('[data-photo-primary]')) {
            model.primary = pid;
            focusSel = `[data-photo-id="${CSS.escape(pid)}"] .cf-photo-del`;
        } else if (e.target.closest('[data-photo-move]')) {
            const dir = Number(e.target.closest('[data-photo-move]').dataset.photoMove);
            const to = idx + dir;
            if (to < 0 || to >= model.photos.length) return;
            [model.photos[idx], model.photos[to]] = [model.photos[to], model.photos[idx]];
            focusSel = `[data-photo-id="${CSS.escape(pid)}"] [data-photo-move="${dir}"]:not(:disabled), [data-photo-id="${CSS.escape(pid)}"] [data-photo-move]:not(:disabled)`;
        } else return;
        dirty = true;
        photoMsg('');
        renderPhotos();
        (focusSel ? $(focusSel, grid) : input)?.focus();
    });
    renderPhotos();

    // ----- save -----
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const errors = validate();
        if (Object.keys(errors).length) { showErrors(errors); return; }
        const btn = $('[data-action="save"]', form);
        btn.disabled = true;
        const payload = { ...model, photo_count: model.photos.length };
        delete payload.photos;
        try {
            const res = await fetch(cfg.urls.validate, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content },
                body: JSON.stringify(payload),
                credentials: 'same-origin',
            });
            if (res.status === 422) {
                const { errors: srv = {} } = await res.json();
                showErrors(Object.fromEntries(Object.entries(srv).map(([k, v]) => [k, v[0]])));
                btn.disabled = false;
                return;
            }
            if (!res.ok) throw new Error(String(res.status));
        } catch {
            showErrors({ _: t.errors.network });
            $('[data-error-summary] span', form).textContent = t.errors.network;
            btn.disabled = false;
            return;
        }
        try {
            const saved = id ? store.update(id, model) : store.create(model);
            if (!saved) throw new Error('invalid');
            log(id ? 'product_updated' : 'product_created', saved);
            leaving = true;
            flash.set(id ? t.toasts.updated : t.toasts.created);
            location.href = url('show', saved.id);
        } catch (err) {
            btn.disabled = false;
            const summary = $('[data-error-summary]', form);
            summary.querySelector('span').textContent = err instanceof StorageFullError ? t.errors.storage : t.errors.generic;
            summary.hidden = false;
            summary.focus?.();
        }
    });

    window.addEventListener('beforeunload', (e) => {
        if (!dirty || leaving) return;
        e.preventDefault();
        e.returnValue = '';
    });
    $('[data-action="cancel"]', form).addEventListener('click', () => { leaving = true; });
}

// =====================================================================
// Details
// =====================================================================
export function initProductShow(root) {
    const ctx = setup();
    const { store, t, url, priceHtml, statusChip, catLabel, catIcon, date } = ctx;
    const id = root.dataset.productId;
    const p = store.get(id);
    if (!p) { $('[data-not-found]', root).hidden = false; return; }
    $('[data-show-body]', root).hidden = false;

    const main = $('[data-main-photo]', root);
    const thumbs = $('[data-thumbs]', root);
    const primary = primaryPhotoOf(p);
    if (primary) { main.src = primary.src; main.alt = p.name; } else {
        main.replaceWith(Object.assign(document.createElement('span'), { className: 'cf-prod-noimg', innerHTML: `<i class="bi ${esc(catIcon(p.category))}"></i>` }));
    }
    p.photos.forEach((ph) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = `cf-prod-thumb${ph.id === primary?.id ? ' is-active' : ''}`;
        b.setAttribute('role', 'listitem');
        b.setAttribute('aria-label', ph.name);
        b.setAttribute('aria-pressed', ph.id === primary?.id ? 'true' : 'false');
        b.innerHTML = `<img src="" alt="">${ph.id === p.primary ? '<span class="cf-prod-thumb-star"><i class="bi bi-star-fill"></i></span>' : ''}`;
        b.querySelector('img').src = ph.src;
        b.addEventListener('click', () => {
            main.src = ph.src;
            $$('.cf-prod-thumb', thumbs).forEach((x) => { x.classList.toggle('is-active', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        });
        thumbs.append(b);
    });
    thumbs.hidden = p.photos.length < 2;

    $('[data-chips]', root).innerHTML = `${statusChip(p.status)}<span class="cf-chip"><i class="bi ${esc(catIcon(p.category))}"></i> ${esc(catLabel(p.category))}</span>`;
    $('[data-name]', root).textContent = p.name;
    $('[data-price]', root).innerHTML = priceHtml(p);
    const desc = $('[data-description]', root);
    desc.textContent = p.description || t.none;
    desc.classList.toggle('text-muted', !p.description);
    $('[data-offer]', root).textContent = p.offer || t.none;
    $('[data-cta]', root).textContent = p.cta || t.none;
    $('[data-created]', root).textContent = date(p.created_at);
    $('[data-updated]', root).textContent = date(p.updated_at);
    $('[data-action="edit"]', root).href = url('edit', p.id);

    const create = $('[data-action="create-post"]', root);
    if (p.status === 'archived') {
        create.classList.add('disabled');
        create.setAttribute('aria-disabled', 'true');
        create.removeAttribute('href');
        $('[data-archived-note]', root).hidden = false;
        $('[data-create-hint]', root).hidden = true;
    } else {
        create.href = url('wizard', p.id);
    }

    $('[data-action="duplicate"]', root).addEventListener('click', () => {
        const copy = ctx.duplicate(p);
        if (copy) { flash.set(t.toasts.duplicated); location.href = url('edit', copy.id); }
    });
    $('[data-action="delete"]', root).addEventListener('click', () => {
        ctx.confirmDelete(p, () => { flash.set(t.toasts.deleted); location.href = ctx.cfg.urls.index; });
    });
}
