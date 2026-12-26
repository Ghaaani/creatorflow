/**
 * CreatorFlow — Business profile (Phase 2 interactive prototype).
 *
 * Edits the single profile in the demo business store. Validation runs in
 * the browser (normalizeProfile, strict) and once more on the stateless
 * server endpoint; the logo is resized locally and never uploaded. A save is
 * all-or-nothing: on a storage quota error nothing is changed.
 */
import { workspace, fmt } from './workspace.js';
import { hydrateDesign } from './demo-preview.js';
import { normalizeProfile, completion, StorageFullError, LOGO_MAX_CHARS } from './business-store.js';
import { normalizeHex, contrast, readability, derivePalette, initialsOf, contactLine, textOn } from './brand.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const clone = (v) => JSON.parse(JSON.stringify(v));

const FIELD_ERROR = {
    'contact.phone': 'phone', 'contact.whatsapp': 'whatsapp', 'contact.email': 'email', 'contact.website': 'url',
    'social.facebook': 'social', 'social.instagram': 'social', 'social.tiktok': 'social', 'social.other': 'url',
};

export function initBusiness(root) {
    const ws = workspace();
    const store = ws.business;
    const L = JSON.parse(root.dataset.labels);
    const presets = ws.cfg.businessStore.presets;
    const form = $('[data-business-form]', root);
    let dirty = false;
    let leaving = false;

    const blank = () => ({
        name: '', category: 'perfume', tagline: '', description: '', logo: null,
        brand: { mode: 'auto', primary: '', secondary: '', accent: '' },
        contact: { phone: '', whatsapp: '', email: '', website: '' }, address: '', city: '',
        social: { facebook: '', instagram: '', tiktok: '', other: '' },
        language: '', tone: 'auto', ad_contact: 'none', audience: '', instructions: '',
    });
    let model = store.get() ? clone(store.get()) : blank();

    if (store.dropped) {
        const n = $('[data-damaged-note]', root);
        n.querySelector('span').textContent = L.errors.invalid;
        n.hidden = false;
    }

    const getPath = (path) => path.split('.').reduce((o, k) => o?.[k], model);
    const setPath = (path, v) => { const ks = path.split('.'); const last = ks.pop(); ks.reduce((o, k) => o[k], model)[last] = v; };

    // ---------- Views ----------
    function showForm(on) {
        $('[data-business-empty]', root).hidden = on;
        form.hidden = !on;
        $('[data-completion]', root).hidden = !on;
    }

    function fill() {
        $$('input[name], textarea[name], select[name]', form).forEach((el) => {
            if (el.type === 'file') return;
            const v = getPath(el.name);
            if (el.type === 'radio') el.checked = el.value === v;
            else el.value = v ?? '';
        });
        syncPickers();
        renderAll();
    }

    function syncPickers() {
        for (const k of ['primary', 'secondary', 'accent']) {
            const hex = normalizeHex(model.brand[k]) || normalizeHex(presets[model.category][k]) || '#1769AA';
            $(`[data-color-picker="${k}"]`, form).value = hex.toLowerCase();
        }
    }

    function effectiveColors() {
        if (model.brand.mode === 'custom' && normalizeHex(model.brand.primary)) return model.brand;
        return presets[model.category];
    }

    function renderAll() {
        $('[data-colors]', form).hidden = model.brand.mode !== 'custom';
        renderLogo();
        renderContrast();
        renderPreview();
        renderCompletion();
        $('[data-example-note]', root).hidden = !store.get()?.demo;
        $('[data-action="reset-profile"]', form).hidden = !store.get();
    }

    function renderLogo() {
        const box = $('[data-logo-preview]', form);
        box.replaceChildren();
        const pal = derivePalette(effectiveColors());
        box.style.background = model.logo ? '#fff' : pal.primary;
        box.style.color = pal.onPrimary;
        if (model.logo) box.append(Object.assign(document.createElement('img'), { src: model.logo.src, alt: '' }));
        else box.textContent = initialsOf(model.name) || '?';
        $('[data-action="remove-logo"]', form).hidden = !model.logo;
        $('[data-logo-add-label]', form).textContent = model.logo ? L.logoReplace : L.logoAdd;
    }

    function renderContrast() {
        const pal = derivePalette(effectiveColors());
        const checks = [
            ['primary', pal.primary, textOn(pal.primary)],
            ['bg', pal.bg, pal.ink],
        ];
        let weak = false;
        $('[data-contrast]', form).innerHTML = '';
        for (const [key, bg, fg] of checks) {
            const r = contrast(bg, fg);
            const level = readability(r);
            weak ||= level !== 'good';
            const chip = document.createElement('span');
            chip.className = `cf-chip cf-contrast-${level}`;
            chip.dataset.contrast = level;
            chip.innerHTML = `<span class="cf-contrast-swatch" style="background:${bg};color:${fg}">Aa</span>`;
            const label = L.contrastChecks?.[key] || key;
            chip.append(` ${label} — ${L.contrast[level]} · ${r.toFixed(1)}:1`);
            chip.title = label;
            $('[data-contrast]', form).append(chip);
        }
        $('[data-contrast-tip]', form).hidden = !weak;
    }

    function previewModel(layout, design) {
        const pal = derivePalette(effectiveColors());
        const name = model.name.trim() || L.sample.business;
        return {
            ...design,
            layout,
            palette: pal,
            onPrimary: pal.onPrimary,
            business: name,
            initials: initialsOf(name),
            logo: model.logo?.src || '',
            headline: model.tagline.trim() || L.sample.headline,
            sub: model.description.trim().slice(0, 90) || L.sample.sub,
            cta: L.sample.cta,
            kicker: model.city ? `${name} · ${model.city}` : name,
            contact: contactLine(model, model.ad_contact),
        };
    }

    function renderPreview() {
        const box = $('[data-brand-preview]', form);
        box.replaceChildren();
        for (const layout of ['hero_center', 'split']) {
            const tpl = document.querySelector(`template[data-design-template="${layout}"]`);
            if (!tpl) continue;
            const frame = tpl.content.firstElementChild.cloneNode(true);
            const art = frame.querySelector('.cfd');
            const dir = document.documentElement.dir;
            hydrateDesign(frame, previewModel(layout, {
                direction: art.dataset.direction, format: 'portrait', lang: document.documentElement.lang,
                htmlLang: document.documentElement.lang, dir,
                image: art.querySelector('[data-cfd="image"]').getAttribute('src'),
                priceAmount: art.querySelector('[data-cfd="price-amount"]')?.textContent || '',
                priceCurrency: art.querySelector('[data-cfd="price-currency"]')?.textContent || '',
                tag: '', priceOld: '', pricePrefix: '', product: L.sample.headline,
            }));
            box.append(frame);
        }
    }

    function renderCompletion() {
        const c = completion(normalizeProfile(model).profile);
        const ring = $('[data-completion-ring]', root);
        ring.style.setProperty('--p', c.percent);
        $('[data-completion-value]', root).textContent = `${c.percent}%`;
        $('[data-completion-text]', root).textContent = fmt(L.completion, { p: c.percent });
        $$('[data-completion-list] [data-item]', form).forEach((li) => li.classList.toggle('is-done', Boolean(c.items[li.dataset.item])));
    }

    // ---------- Inputs ----------
    form.addEventListener('input', onInput);
    form.addEventListener('change', onInput);
    function onInput(e) {
        const el = e.target;
        if (el.dataset.colorPicker) {
            const k = el.dataset.colorPicker;
            model.brand[k] = el.value.toUpperCase();
            $(`[name="brand.${k}"]`, form).value = model.brand[k];
            clearError(`brand.${k}`);
        } else if (el.name && el.type !== 'file' && !(el.type === 'radio' && !el.checked)) {
            setPath(el.name, el.value);
            clearError(el.name);
            if (el.name === 'brand.mode' && el.value === 'custom' && !normalizeHex(model.brand.primary)) {
                Object.assign(model.brand, presets[model.category]);
                fill();
            }
            if (el.name.startsWith('brand.') && el.name !== 'brand.mode') {
                const hex = normalizeHex(el.value);
                if (hex) $(`[data-color-picker="${el.name.split('.')[1]}"]`, form).value = hex.toLowerCase();
            }
            if (el.name === 'category' && model.brand.mode !== 'custom') syncPickers();
        } else return;
        dirty = true;
        renderAll();
    }

    $('[data-action="reset-colors"]', form).addEventListener('click', () => {
        Object.assign(model.brand, presets[model.category]);
        dirty = true;
        fill();
    });

    // ---------- Logo ----------
    const logoInput = $('#bz-logo', form);
    logoInput.addEventListener('change', async () => {
        const file = logoInput.files?.[0];
        logoInput.value = '';
        if (!file) return;
        clearError('logo');
        try {
            model.logo = await readLogo(file);
            dirty = true;
            renderAll();
        } catch (err) {
            showFieldError('logo', L.errors[err.message] || L.errors.logo_read);
        }
    });
    $('[data-action="remove-logo"]', form).addEventListener('click', () => {
        model.logo = null;
        dirty = true;
        renderAll();
        logoInput.focus();
    });

    async function readLogo(file) {
        if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) throw new Error('logo_type');
        if (file.size > 2 * 1024 * 1024) throw new Error('logo_size');
        const url = URL.createObjectURL(file);
        try {
            const img = new Image();
            img.src = url;
            await img.decode().catch(() => { throw new Error('logo_read'); });
            if (img.naturalWidth < 64 || img.naturalHeight < 64) throw new Error('logo_small');
            // Keep logos small: longest side 256 px, re-encoded (metadata dropped).
            const s = Math.min(1, 256 / Math.max(img.naturalWidth, img.naturalHeight));
            const w = Math.max(16, Math.round(img.naturalWidth * s));
            const h = Math.max(16, Math.round(img.naturalHeight * s));
            const canvas = Object.assign(document.createElement('canvas'), { width: w, height: h });
            canvas.getContext('2d').drawImage(img, 0, 0, w, h);
            // PNG keeps transparency; fall back to WebP, then to JPEG on white, if too large.
            let src = canvas.toDataURL('image/png');
            if (src.length > LOGO_MAX_CHARS) src = canvas.toDataURL('image/webp', 0.9);
            if (src.length > LOGO_MAX_CHARS || !/^data:image\/(png|webp)/.test(src)) {
                const ctx = canvas.getContext('2d');
                ctx.globalCompositeOperation = 'destination-over';
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, w, h);
                src = canvas.toDataURL('image/jpeg', 0.85);
            }
            if (src.length > LOGO_MAX_CHARS) throw new Error('logo_size');
            return { src, w, h };
        } finally {
            URL.revokeObjectURL(url);
        }
    }

    // ---------- Errors ----------
    function clearError(name) {
        const fb = $(`[data-error-for="${CSS.escape(name)}"]`, form);
        if (fb) fb.textContent = '';
        $$(`[name="${CSS.escape(name)}"]`, form).forEach((el) => { el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); });
        if (!$('.is-invalid', form)) $('[data-error-summary]', form).hidden = true;
    }
    function showFieldError(name, msg) {
        const fb = $(`[data-error-for="${CSS.escape(name)}"]`, form);
        if (fb) fb.textContent = msg;
        $$(`[name="${CSS.escape(name)}"]`, form).forEach((el) => { if (el.type !== 'radio') { el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true'); } });
    }
    function showErrors(errors) {
        $$('.is-invalid', form).forEach((el) => { el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); });
        $$('[data-error-for]', form).forEach((el) => { el.textContent = ''; });
        let first = null;
        for (const [field, code] of Object.entries(errors)) {
            const msg = Array.isArray(code) ? code[0] : (L.errors[code === 'invalid' ? (FIELD_ERROR[field] || 'invalid') : code] || code);
            showFieldError(field, msg);
            first ??= $(`[name="${CSS.escape(field)}"]`, form) || $(`[data-error-for="${CSS.escape(field)}"]`, form);
        }
        const summary = $('[data-error-summary]', form);
        summary.querySelector('span').textContent = L.errors.fix_above;
        summary.hidden = false;
        (first || summary).focus?.();
    }

    // ---------- Save ----------
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const { profile, errors } = normalizeProfile(model, { strict: true });
        if (Object.keys(errors).length) { showErrors(errors); return; }
        const btn = $('[data-action="save"]', form);
        btn.disabled = true;
        const payload = { ...profile, has_logo: Boolean(profile.logo) };
        delete payload.logo;
        delete payload.id;
        delete payload.demo;
        try {
            const res = await fetch(ws.cfg.urls.businessValidate, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content },
                body: JSON.stringify(payload),
                credentials: 'same-origin',
            });
            if (res.status === 422) {
                const { errors: srv = {} } = await res.json();
                showErrors(srv);
                btn.disabled = false;
                return;
            }
            if (!res.ok) throw new Error(String(res.status));
        } catch {
            const summary = $('[data-error-summary]', form);
            summary.querySelector('span').textContent = L.errors.network;
            summary.hidden = false;
            btn.disabled = false;
            return;
        }
        const previous = store.get();
        // An example profile stays marked as fictional until the user gives it their own name.
        const demo = Boolean(previous?.demo && previous.name === profile.name);
        try {
            const result = store.save({ ...profile, demo });
            if (result.errors) { showErrors(result.errors); btn.disabled = false; return; }
            model = clone(result.profile);
            ws.activity.log('profile_saved', { kind: 'business', id: null, name: model.name });
            dirty = false;
            fill();
            ws.toast(L.saved);
        } catch (err) {
            const summary = $('[data-error-summary]', form);
            summary.querySelector('span').textContent = err instanceof StorageFullError ? L.errors.storage : L.errors.invalid;
            summary.hidden = false;
            summary.focus();
        }
        btn.disabled = false;
    });

    // ---------- Empty state, example, delete ----------
    root.addEventListener('click', (e) => {
        const action = e.target.closest('[data-action]')?.dataset.action;
        if (action === 'start') { model = blank(); showForm(true); fill(); $('#bz-name', form).focus(); }
        if (action === 'load-demo') {
            try {
                model = clone(store.loadDemo());
                showForm(true);
                fill();
                ws.toast(L.demoLoaded);
            } catch {
                ws.toast(L.errors.storage);
            }
        }
        if (action === 'reset-profile') {
            const el = document.getElementById('cf-business-reset');
            const modal = window.bootstrap.Modal.getOrCreateInstance(el);
            el.querySelector('[data-confirm-ok]').onclick = () => {
                const name = store.get()?.name || model.name;
                store.clear();
                ws.activity.log('profile_deleted', { kind: 'business', id: null, name });
                modal.hide();
                model = blank();
                dirty = false;
                showForm(false);
                renderAll();
                ws.toast(L.resetDone);
            };
            modal.show();
        }
    });

    window.addEventListener('beforeunload', (e) => {
        if (!dirty || leaving) return;
        e.preventDefault();
        e.returnValue = '';
    });

    showForm(Boolean(store.get()));
    fill();
}
