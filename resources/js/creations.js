/**
 * CreatorFlow — My creations (Phase 2 interactive prototype).
 *
 * Gallery + details for saved creations from the demo creations store.
 * Every preview is re-rendered from the creation's own design snapshot
 * (renderDesign), never re-generated, so it always looks exactly as saved.
 */
import { workspace, renderDesign, esc, fmt, formatDate } from './workspace.js';
import { storage, DRAFT_KEY } from './demo-preview.js';
import { StorageFullError } from './creation-store.js';
import { newId } from './demo-store.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

function common(root) {
    const ws = workspace();
    const L = ws.labels;
    const T = L.creationToasts;
    const store = ws.creations;
    const log = (type, c, meta) => ws.activity.log(type, { kind: 'creation', id: c.id, name: c.title }, meta);
    const statusChip = (s) => `<span class="cf-chip cf-status cf-crea-status-${esc(s)}"><span class="cf-dot"></span>${esc(L.statuses[s])}</span>`;

    if (store.dropped) {
        const note = $('[data-damaged-note]', root);
        if (note) { note.querySelector('span').textContent = fmt(root.dataset.damagedTemplate, { n: store.dropped }); note.hidden = false; }
    }

    function confirm(id, name) {
        return new Promise((resolve) => {
            const el = document.getElementById(id);
            const text = $('[data-confirm-text]', el);
            text.textContent = text.dataset.template.replace('__NAME__', name || '');
            const modal = window.bootstrap.Modal.getOrCreateInstance(el);
            let ok = false;
            $('[data-confirm-ok]', el).onclick = () => { ok = true; modal.hide(); };
            el.addEventListener('hidden.bs.modal', () => resolve(ok), { once: true });
            modal.show();
        });
    }

    function preview(c) {
        const el = document.getElementById('cf-creation-preview');
        $('[data-preview-title]', el).textContent = c.title;
        const slot = $('[data-preview-slot]', el);
        slot.replaceChildren();
        const frame = renderDesign(c.design);
        if (frame) slot.append(frame);
        window.bootstrap.Modal.getOrCreateInstance(el).show();
    }

    /** Load a creation's brief into the wizard draft ('edit' keeps a link to it; 'reuse' starts a new post). */
    async function openInWizard(c, mode) {
        const current = storage.get(DRAFT_KEY);
        const busy = current?.product?.name?.trim() || current?.product?.photos?.length;
        const same = current?.editing?.creationId === c.id && mode === 'edit';
        if (busy && !same && !(await confirm('cf-creation-replace', c.title))) return;
        const b = c.brief;
        const photo = c.design.isDemoImage ? null : { id: newId('cp'), src: c.design.image, name: c.title };
        const product = mode === 'edit'
            ? { ...b.product, photos: photo ? [photo] : [], primary: photo?.id ?? null, saved_id: c.product_ref?.id ?? null, saved_name: c.product_ref?.name ?? null }
            : { name: '', description: '', price: '', promo_price: '', currency: b.product.currency, offer: '', cta: '', photos: [], primary: null, saved_id: null };
        const draft = {
            v: 1,
            step: mode === 'edit' ? 4 : 2,
            maxStep: mode === 'edit' ? 4 : 2,
            category: b.category,
            product,
            prefs: { language: b.language, objective: b.objective, objectiveTouched: true, format: b.format, style: b.style, instructions: b.instructions },
            ...(mode === 'edit' ? { editing: { creationId: c.id, title: c.title } } : {}),
        };
        try {
            storage.set(DRAFT_KEY, draft);
        } catch {
            ws.toast(L.storageFull);
            return;
        }
        location.href = `${ws.cfg.urls.wizard}?step=${draft.step}`;
    }

    function duplicate(c) {
        try {
            const copy = store.duplicate(c.id, L.copySuffix);
            if (copy) { log('creation_duplicated', c); ws.toast(T.duplicated); }
            return copy;
        } catch (e) {
            ws.toast(e instanceof StorageFullError ? L.storageFull : String(e));
            return null;
        }
    }

    async function remove(c) {
        if (!(await confirm('cf-creation-delete', c.title))) return false;
        if (store.remove(c.id)) { log('creation_deleted', c); ws.toast(T.deleted); return true; }
        return false;
    }

    return { ws, L, T, store, log, statusChip, preview, openInWizard, duplicate, remove };
}

// =====================================================================
// Gallery
// =====================================================================
export function initCreationsIndex(root) {
    const ctx = common(root);
    const { ws, L, T, store, statusChip } = ctx;
    const grid = $('[data-creations]', root);
    const params = new URLSearchParams(location.search);
    const state = {
        q: params.get('q') || '',
        status: L.statuses[params.get('status')] ? params.get('status') : '',
        category: L.categories[params.get('category')] ? params.get('category') : '',
        format: L.formats[params.get('format')] ? params.get('format') : '',
        sort: ['recent', 'oldest', 'name_asc'].includes(params.get('sort')) ? params.get('sort') : 'recent',
    };
    const fold = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ًͯ-ٟ]/g, '');

    $$('[data-filter]', root).forEach((el) => {
        el.value = state[el.dataset.filter];
        let timer;
        const run = () => { if (state[el.dataset.filter] !== el.value) { state[el.dataset.filter] = el.value; render(); } };
        const apply = () => { clearTimeout(timer); el.type === 'search' ? (timer = setTimeout(run, 150)) : run(); };
        el.addEventListener('input', apply);
        el.addEventListener('change', apply);
    });

    function list() {
        const q = fold(state.q.trim());
        const items = store.all().filter((c) => (!q || fold(c.title).includes(q) || fold(c.design.headline).includes(q))
            && (!state.status || c.status === state.status)
            && (!state.category || c.brief.category === state.category)
            && (!state.format || c.design.format === state.format));
        const coll = new Intl.Collator(document.documentElement.lang, { sensitivity: 'base', numeric: true });
        items.sort((a, b) => (state.sort === 'name_asc' ? coll.compare(a.title, b.title)
            : state.sort === 'oldest' ? a.updated_at.localeCompare(b.updated_at) : b.updated_at.localeCompare(a.updated_at)));
        return items;
    }

    function card(c) {
        const el = document.createElement('article');
        el.className = 'cf-crea-card';
        el.setAttribute('role', 'listitem');
        el.dataset.creationId = c.id;
        el.innerHTML = `
            <div class="cf-crea-media">
                <a href="${esc(ws.url('creation', c.id))}" class="cf-crea-link" tabindex="-1" aria-hidden="true" data-design-slot></a>
                <button type="button" class="cf-crea-zoom" data-act="preview" aria-label="${esc(root.dataset.previewLabel)} — ${esc(c.title)}"><i class="bi bi-arrows-angle-expand"></i></button>
            </div>
            <div class="cf-crea-body">
                <div class="cf-crea-badges">${statusChip(c.status)}${c.seed ? `<span class="cf-chip chip-outline">${esc(root.dataset.exampleLabel)}</span>` : ''}</div>
                <h2 class="cf-prod-name"><a href="${esc(ws.url('creation', c.id))}" dir="auto">${esc(c.title)}</a></h2>
                <div class="cf-crea-meta">
                    <span>${esc(L.categories[c.brief.category] || '')}</span>
                    <span>${esc(L.formats[c.design.format] || '')}</span>
                    <span>${esc(L.languages[c.design.lang] || '')}</span>
                </div>
                <div class="cf-crea-meta2"><span>${esc(L.styles[c.design.direction] || '')} · ${esc(L.layouts[c.design.layout] || '')}</span></div>
                <div class="cf-prod-meta">${esc(formatDate(c.updated_at))}</div>
            </div>
            <div class="cf-prod-actions">
                <a class="btn btn-soft btn-sm flex-grow-1" href="${esc(ws.url('creation', c.id))}"><i class="bi bi-eye"></i> ${esc(root.dataset.viewLabel)}</a>
                <div class="dropdown">
                    <button type="button" class="btn btn-ghost btn-icon btn-sm" data-bs-toggle="dropdown" aria-expanded="false" aria-label="${esc(root.dataset.moreLabel)} — ${esc(c.title)}"><i class="bi bi-three-dots"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-act="preview"><i class="bi bi-arrows-angle-expand me-2"></i>${esc(root.dataset.previewLabel)}</button></li>
                        <li><button type="button" class="dropdown-item" data-act="edit"><i class="bi bi-pencil-square me-2"></i>${esc(root.dataset.editLabel)}</button></li>
                        <li><button type="button" class="dropdown-item" data-act="reuse"><i class="bi bi-arrow-repeat me-2"></i>${esc(root.dataset.reuseLabel)}</button></li>
                        <li><button type="button" class="dropdown-item" data-act="duplicate"><i class="bi bi-copy me-2"></i>${esc(root.dataset.duplicateLabel)}</button></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><button type="button" class="dropdown-item text-danger" data-act="delete"><i class="bi bi-trash3 me-2"></i>${esc(root.dataset.deleteLabel)}</button></li>
                    </ul>
                </div>
            </div>`;
        const frame = renderDesign(c.design);
        if (frame) $('[data-design-slot]', el).append(frame);
        return el;
    }

    function render() {
        const all = store.all();
        const items = list();
        grid.replaceChildren(...items.map(card));
        $('[data-count]', root).textContent = all.length ? fmt(root.dataset.countLabel, { n: items.length }) : '';
        $('[data-empty="none"]', root).hidden = all.length > 0;
        $('[data-empty="results"]', root).hidden = !(all.length && !items.length);
        $('.cf-crea-toolbar', root).hidden = all.length === 0;
        const u = new URL(location.href);
        ['q', 'status', 'category', 'format'].forEach((k) => (state[k] ? u.searchParams.set(k, state[k]) : u.searchParams.delete(k)));
        state.sort !== 'recent' ? u.searchParams.set('sort', state.sort) : u.searchParams.delete('sort');
        history.replaceState(null, '', u);
    }

    root.addEventListener('click', async (e) => {
        const action = e.target.closest('[data-action]')?.dataset.action;
        if (action === 'restore-examples') { store.reset(); render(); ws.toast(T.restored); return; }
        if (action === 'clear-filters') {
            Object.assign(state, { q: '', status: '', category: '', format: '' });
            $$('[data-filter]', root).forEach((el) => { el.value = state[el.dataset.filter]; });
            render();
            $('#crea-q').focus();
            return;
        }
        const act = e.target.closest('[data-act]');
        if (!act) return;
        const c = store.get(act.closest('[data-creation-id]')?.dataset.creationId);
        if (!c) return;
        if (act.dataset.act === 'preview') ctx.preview(c);
        if (act.dataset.act === 'edit') ctx.openInWizard(c, 'edit');
        if (act.dataset.act === 'reuse') ctx.openInWizard(c, 'reuse');
        if (act.dataset.act === 'duplicate' && ctx.duplicate(c)) { $('#crea-sort').value = state.sort = 'recent'; render(); }
        if (act.dataset.act === 'delete' && (await ctx.remove(c))) { render(); $('#crea-q').focus(); }
    });

    render();
}

// =====================================================================
// Details
// =====================================================================
export function initCreationShow(root) {
    const ctx = common(root);
    const { ws, L, T, store, statusChip } = ctx;
    let c = store.get(root.dataset.creationId);
    if (!c) { $('[data-not-found]', root).hidden = false; return; }
    $('[data-show-body]', root).hidden = false;

    const row = (label, value, dir) => `<div class="cf-review-row"><dt>${esc(label)}</dt><dd${dir ? ' dir="auto"' : ''}>${esc(value || '—')}</dd></div>`;
    const lbl = root.dataset;

    function render() {
        const slot = $('[data-design-slot]', root);
        slot.replaceChildren();
        const frame = renderDesign(c.design);
        if (frame) slot.append(frame);
        $('[data-chips]', root).innerHTML = `${statusChip(c.status)}${c.seed ? `<span class="cf-chip chip-outline">${esc(lbl.exampleLabel)}</span>` : ''}<span class="cf-chip">${esc(L.formats[c.design.format] || '')}</span><span class="cf-chip chip-blue"><i class="bi bi-translate"></i> ${esc(L.languages[c.design.lang] || '')}</span>`;
        $('[data-title]', root).textContent = c.title;
        $('[data-dates]', root).textContent = `${lbl.createdLabel} ${formatDate(c.created_at, true)} · ${lbl.updatedLabel} ${formatDate(c.updated_at, true)}`;
        $('[data-status-select]', root).value = c.status;
        const p = c.brief.product;
        const price = c.design.priceAmount ? `${c.design.pricePrefix ? `${c.design.pricePrefix} ` : ''}${c.design.priceAmount} ${c.design.priceCurrency}${c.design.priceOld ? ` (${c.design.priceOld})` : ''}` : '';
        $('[data-brief]', root).innerHTML = row(lbl.categoryLabel, L.categories[c.brief.category])
            + row(lbl.nameLabel, p.name, true) + row(lbl.descriptionLabel, p.description, true)
            + row(lbl.priceLabel, price, true) + (p.offer ? row(lbl.offerLabel, p.offer, true) : '')
            + row(lbl.objectiveLabel, L.objectives[c.brief.objective]) + row(lbl.languageLabel, L.languages[c.brief.language])
            + row(lbl.formatLabel, L.formats[c.brief.format]) + row(lbl.styleLabel, L.styles[c.brief.style])
            + (c.brief.instructions ? row(lbl.instructionsLabel, c.brief.instructions, true) : '');
        $('[data-design-meta]', root).innerHTML = row(lbl.proposalLabel, fmt(lbl.proposalTemplate, { letter: 'ABC'[c.proposal] }))
            + row(lbl.layoutLabel, `${L.layouts[c.design.layout]} (${c.design.layout})`) + row(lbl.styleLabel, L.styles[c.design.direction]);
        const product = c.product_ref ? ws.products.get(c.product_ref.id) : null;
        const pl = $('[data-product-link]', root);
        if (!c.product_ref) pl.innerHTML = `<span class="text-muted">—</span>`;
        else if (product) pl.innerHTML = `<div class="d-flex flex-wrap align-items-center justify-content-between gap-2"><span class="fw-semibold" dir="auto">${esc(product.name)}</span><a class="btn btn-ghost btn-sm" href="${esc(ws.url('product', product.id))}"><i class="bi bi-box-arrow-up-right"></i> ${esc(lbl.productOpenLabel)}</a></div>`;
        else pl.innerHTML = `<div class="fw-semibold mb-1" dir="auto">${esc(c.product_ref.name)}</div><div class="small text-muted"><i class="bi bi-info-circle"></i> ${esc(lbl.productRemovedLabel)}</div>`;
        const cap = $('[data-caption]', root);
        cap.lang = c.design.htmlLang;
        cap.dir = c.design.dir;
        cap.textContent = `${c.caption}\n`;
        const tags = document.createElement('span');
        tags.className = 'cf-hashtags d-block';
        tags.textContent = c.hashtags.join(' ');
        cap.append(tags);
    }

    $('[data-status-select]', root).addEventListener('change', (e) => {
        try {
            const updated = store.update(c.id, { status: e.target.value });
            if (!updated) return;
            c = updated;
            ctx.log('creation_status', c, { status: c.status });
            render();
            ws.toast(T.status);
        } catch (err) {
            ws.toast(err instanceof StorageFullError ? L.storageFull : String(err));
        }
    });
    root.addEventListener('click', async (e) => {
        const action = e.target.closest('[data-action]')?.dataset.action;
        if (action === 'preview') ctx.preview(c);
        if (action === 'edit') ctx.openInWizard(c, 'edit');
        if (action === 'reuse') ctx.openInWizard(c, 'reuse');
        if (action === 'duplicate') { const copy = ctx.duplicate(c); if (copy) location.href = ws.url('creation', copy.id); }
        if (action === 'delete' && (await ctx.remove(c))) location.href = ws.cfg.urls.creations;
    });

    render();
}
