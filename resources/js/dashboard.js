/**
 * Dashboard (Phase 2): product shortcuts and recent creations come from the
 * shared demo stores, so they always match My Products, the wizard and
 * My creations (created, edited, archived or deleted items included).
 */
import { workspace, renderDesign, esc, fmt, formatDate } from './workspace.js';
import { primaryPhotoOf } from './product-store.js';
import { formatAmount } from './demo-preview.js';
import { completion } from './business-store.js';
import { derivePalette, initialsOf } from './brand.js';

export function initDashboard(root) {
    const ws = workspace();
    if (!ws) return;
    const currency = JSON.parse(root.dataset.currency);
    const lang = document.documentElement.lang === 'fr' ? 'fr' : 'en';
    const creations = ws.creations.all().sort((a, b) => b.updated_at.localeCompare(a.updated_at));

    const profile = ws.business.get();

    // ----- Your business card -----
    const biz = root.querySelector('[data-dash-business]');
    biz.querySelector('[data-dash-business-filled]').hidden = !profile;
    biz.querySelector('[data-dash-business-none]').hidden = Boolean(profile);
    if (profile) {
        const pal = derivePalette(profile.brand.mode === 'custom' ? profile.brand : ws.cfg.businessStore.presets[profile.category]);
        const mark = biz.querySelector('[data-dash-business-mark]');
        mark.style.background = profile.logo ? '#fff' : pal.primary;
        mark.style.color = pal.onPrimary;
        mark.classList.toggle('has-logo', Boolean(profile.logo));
        if (profile.logo) mark.replaceChildren(Object.assign(document.createElement('img'), { src: profile.logo.src, alt: '' }));
        else mark.textContent = initialsOf(profile.name);
        biz.querySelector('[data-dash-business-name]').textContent = profile.name;
        biz.querySelector('[data-dash-business-meta]').textContent = `${ws.labels.categories[profile.category]} · ${fmt(root.dataset.metaTemplate, { p: completion(profile).percent })}`;
        biz.querySelector('[data-dash-business-demo]').hidden = !profile.demo;
    }

    // ----- Setup checklist: real demo state -----
    const done = {
        business: Boolean(profile),
        logo: Boolean(profile?.logo),
        colors: profile?.brand.mode === 'custom',
        product: ws.products.all().some((p) => !p.seed),
        post: creations.some((c) => c.source === 'wizard'),
    };
    const count = Object.values(done).filter(Boolean).length;
    root.querySelectorAll('[data-setup]').forEach((li) => {
        const on = done[li.dataset.setup];
        li.classList.toggle('is-done', on);
        li.querySelector('[data-setup-arrow]').hidden = on;
    });
    root.querySelector('[data-setup-count]').textContent = `${count}/5`;
    const bar = root.querySelector('[data-setup-progress]');
    bar.setAttribute('aria-valuenow', count);
    bar.firstElementChild.style.width = `${count * 20}%`;

    // ----- Product shortcuts: active/draft products; the profile's category first, then most recent -----
    const products = ws.products.all()
        .filter((p) => p.status !== 'archived')
        .sort((a, b) => (profile ? Number(b.category === profile.category) - Number(a.category === profile.category) : 0) || b.updated_at.localeCompare(a.updated_at))
        .slice(0, 4);
    const pBox = root.querySelector('[data-dash-products]');
    pBox.innerHTML = products.map((p) => {
        const img = primaryPhotoOf(p)?.src;
        const amount = p.promo_price || p.price;
        const used = creations.filter((c) => c.product_ref?.id === p.id).length;
        return `<div class="col-sm-6">
            <a href="${esc(`${ws.cfg.urls.wizard}?product=${encodeURIComponent(p.id)}`)}" class="cf-quick-product" data-dash-product="${esc(p.id)}">
                <span class="cf-thumb">${img ? `<img src="${esc(img)}" alt="">` : '<i class="bi bi-box-seam"></i>'}</span>
                <span class="min-w-0">
                    <span class="cf-qp-name d-block text-truncate" dir="auto">${esc(p.name)}</span>
                    <span class="cf-qp-meta">${amount ? `<span class="ltr-iso">${esc(formatAmount(amount, lang))}</span> ${esc(currency[p.currency] || p.currency)} · ` : ''}${esc(fmt(root.dataset.quickMeta, { count: used }))}</span>
                </span>
                <span class="cf-qp-go"><i class="bi bi-magic"></i></span>
            </a></div>`;
    }).join('');
    root.querySelector('[data-dash-products-empty]').hidden = products.length > 0;

    // ----- Recent creations: re-rendered from their saved design snapshots -----
    const cBox = root.querySelector('[data-dash-creations]');
    cBox.replaceChildren(...creations.slice(0, 4).map((c) => {
        const col = document.createElement('div');
        col.className = 'col-6 col-md-3';
        col.innerHTML = `<a href="${esc(ws.url('creation', c.id))}" class="cf-creation" data-dash-creation="${esc(c.id)}">
            <div data-slot></div>
            <div class="cf-creation-meta">
                <p class="cf-creation-title" dir="auto">${esc(c.title)}</p>
                <div class="cf-creation-sub"><span>${esc(formatDate(c.updated_at))}</span> · <span>${esc(ws.labels.statuses[c.status])}</span></div>
            </div></a>`;
        const frame = renderDesign(c.design);
        if (frame) col.querySelector('[data-slot]').append(frame);
        return col;
    }));
    root.querySelector('[data-dash-creations-empty]').hidden = creations.length > 0;
}
