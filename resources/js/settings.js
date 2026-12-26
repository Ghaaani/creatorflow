/**
 * CreatorFlow — Account settings, Language and Security screens (Phase 2).
 *
 * Account: edits the demo account store (validated in the browser, then by
 * the stateless server endpoint). Display preferences preview immediately and
 * are reverted if the page is left without saving.
 * Language: the interface language is a normal server form (session locale);
 * this script only shows the post-language default read from the business
 * profile, without ever writing to it.
 * Security: the only active action is the confirmed reset of demo data.
 */
import { workspace } from './workspace.js';
import { applyPrefs, normalizeAccount, StorageFullError } from './account-store.js';
import { applyAccount } from './account-prefs.js';
import { initialsOf } from './brand.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

function postLanguage(ws, languages) {
    const lang = ws.business.get()?.language;
    return lang ? languages[lang] || lang : null;
}

export function initAccountSettings(root) {
    const ws = workspace();
    const store = ws.account;
    const L = JSON.parse(root.dataset.labels);
    const form = $('[data-account-form]', root);
    const summary = $('[data-error-summary]', form);
    let dirty = false;
    let model = store.current();

    if (store.dropped) $('[data-damaged-note]', root).hidden = false;

    const pl = postLanguage(ws, L.languages);
    if (pl) $('[data-post-language]', root).textContent = pl;

    function read() {
        const val = (n) => $(`input[name="${n}"]:checked`, form)?.value;
        return {
            display_name: form.elements.display_name.value,
            role: form.elements.role.value,
            avatar_color: val('avatar_color') || '',
            prefs: { text_size: val('prefs.text_size'), density: val('prefs.density'), motion: val('prefs.motion') },
        };
    }

    function preview() {
        const v = read();
        const name = v.display_name.trim() || model.display_name;
        const av = $('[data-preview-avatar]', root);
        av.textContent = initialsOf(name);
        av.style.background = v.avatar_color || model.avatar_color;
        $('[data-preview-name]', root).textContent = name;
        $('[data-preview-role]', root).textContent = v.role.trim();
        applyPrefs(v.prefs);
    }

    function fill() {
        form.elements.display_name.value = model.display_name;
        form.elements.role.value = model.role || '';
        $$('input[name="avatar_color"]', form).forEach((el) => { el.checked = el.value.toUpperCase() === model.avatar_color.toUpperCase(); });
        for (const k of ['text_size', 'density', 'motion']) {
            $$(`input[name="prefs.${k}"]`, form).forEach((el) => { el.checked = el.value === model.prefs[k]; });
        }
        $('[data-defaults-note]', root).hidden = Boolean(store.get());
        $('[data-action="reset-account"]', form).hidden = !store.get();
        preview();
    }

    // ---------- Errors ----------
    function clearErrors() {
        $$('.is-invalid', form).forEach((el) => { el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); });
        $$('[data-error-for]', form).forEach((el) => { el.textContent = ''; });
        summary.hidden = true;
    }
    function showErrors(errors) {
        clearErrors();
        let first = null;
        for (const [field, code] of Object.entries(errors)) {
            const msg = Array.isArray(code) ? code[0] : (L.errors[code] || L.errors.invalid);
            const input = form.elements[field];
            if (input instanceof HTMLInputElement && input.type !== 'radio') {
                input.classList.add('is-invalid');
                input.setAttribute('aria-invalid', 'true');
                first ||= input;
            }
            const box = $(`[data-error-for="${CSS.escape(field)}"]`, form);
            if (box) box.textContent = msg;
        }
        summary.querySelector('span').textContent = L.errors.summary;
        summary.hidden = false;
        (first || summary).focus();
    }

    form.addEventListener('input', () => { dirty = true; preview(); });
    form.addEventListener('change', () => { dirty = true; preview(); });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = $('[data-action="save"]', form);
        const input = read();

        // 1) Browser validation: the store's strict rules, nothing committed.
        const { errors } = normalizeAccount(input, { colors: store.colors, defaults: store.defaults, strict: true });
        if (Object.keys(errors).length) { showErrors(errors); return; }

        btn.disabled = true;
        try {
            // 2) Stateless server validation (nothing is stored on the server).
            const res = await fetch(ws.cfg.urls.settingsValidate, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content },
                body: JSON.stringify(input),
            }).catch(() => null); // offline: the browser rules above still apply
            if (res && res.status === 422) { showErrors((await res.json()).errors || {}); return; }

            // 3) Save in this tab only.
            const result = store.save(input);
            if (result.errors) { showErrors(result.errors); return; }
            model = result.account;
            dirty = false;
            clearErrors();
            applyAccount(model);
            fill();
            ws.toast(L.saved);
        } catch (err) {
            summary.querySelector('span').textContent = err instanceof StorageFullError ? L.errors.storage : L.errors.invalid;
            summary.hidden = false;
            summary.focus();
        } finally {
            btn.disabled = false;
        }
    });

    // ---------- Back to the demo values ----------
    const modalEl = document.getElementById('cf-account-reset');
    $('[data-action="reset-account"]', form).addEventListener('click', () => window.bootstrap.Modal.getOrCreateInstance(modalEl).show());
    $('[data-confirm-ok]', modalEl).addEventListener('click', () => {
        store.clear();
        dirty = false;
        try { sessionStorage.setItem('cf.flash', L.resetDone); } catch { /* ignore */ }
        // Reload so the server-rendered demo identity comes back everywhere.
        window.location.reload();
    });

    // Leaving without saving: warn, and never keep an unsaved preview.
    window.addEventListener('beforeunload', (e) => {
        if (!dirty) return;
        e.preventDefault();
        e.returnValue = '';
    });
    window.addEventListener('pagehide', () => { if (dirty) applyPrefs(store.get()?.prefs); });

    fill();
    flash(ws);
}

export function initLanguageSettings(root) {
    const ws = workspace();
    const L = JSON.parse(root.dataset.labels);
    const pl = postLanguage(ws, L.languages);
    if (pl) {
        $('[data-post-language]', root).textContent = pl;
        $('[data-post-language-source]', root).textContent = L.fromProfile;
    }
}

export function initSecuritySettings(root) {
    const ws = workspace();
    const modalEl = document.getElementById('cf-demo-reset');
    $('[data-action="reset-demo"]', root).addEventListener('click', () => window.bootstrap.Modal.getOrCreateInstance(modalEl).show());
    $('[data-confirm-ok]', modalEl).addEventListener('click', () => {
        // Only CreatorFlow demo keys in this tab; nothing else is touched.
        try {
            Object.keys(sessionStorage).filter((k) => k.startsWith('cf.')).forEach((k) => sessionStorage.removeItem(k));
            sessionStorage.setItem('cf.flash', root.dataset.resetDone);
        } catch { /* storage unavailable: nothing to erase */ }
        window.location.reload();
    });
    flash(ws);
}

/** One-shot confirmation shown after a reload. */
function flash(ws) {
    try {
        const msg = sessionStorage.getItem('cf.flash');
        if (msg) { sessionStorage.removeItem('cf.flash'); ws.toast(msg); }
    } catch { /* ignore */ }
}
