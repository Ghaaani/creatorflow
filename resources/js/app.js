import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

// ---------- Toast ----------
let toastTimer;
function toast(message) {
    let el = $('#cf-toast');
    if (!el) {
        el = document.createElement('div');
        el.id = 'cf-toast';
        el.className = 'cf-toast';
        el.setAttribute('role', 'status');
        el.setAttribute('aria-live', 'polite');
        document.body.appendChild(el);
    }
    el.innerHTML = `<i class="bi bi-check-circle-fill"></i><span></span>`;
    el.querySelector('span').textContent = message;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 2200);
}
window.cfToast = toast;

// ---------- Public navbar shadow on scroll ----------
const navbar = $('.cf-navbar');
if (navbar) {
    const onScroll = () => navbar.classList.toggle('is-scrolled', window.scrollY > 8);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
}

// ---------- Copy to clipboard ----------
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-copy-target]');
    if (!btn) return;
    e.preventDefault();
    const target = document.querySelector(btn.dataset.copyTarget);
    if (!target) return;
    const text = target.innerText.trim();
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
    }
    toast(btn.dataset.copiedLabel || 'Copied');
});

// ---------- Results: select a proposal ----------
const proposals = $$('.cf-proposal');
const bar = $('#cf-results-bar');
function selectProposal(card) {
    proposals.forEach((p) => {
        const on = p === card;
        p.classList.toggle('is-selected', on);
        const b = $('.cf-select-btn', p);
        if (b) b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    if (bar && card) {
        bar.hidden = false;
        $('[data-bar-name]', bar).textContent = card.dataset.name;
        const dl = $('[data-bar-download]', bar);
        if (dl) dl.dataset.proposal = card.dataset.index;
    }
}
// User choice only (not the initial pre-selection): lets results-save.js log and offer saving.
const announceSelection = (card) => document.dispatchEvent(new CustomEvent('cf:proposal-selected', { detail: { index: Number(card.dataset.index) } }));
proposals.forEach((card) => {
    $('.cf-select-btn', card)?.addEventListener('click', () => {
        selectProposal(card);
        announceSelection(card);
        toast(card.dataset.selectedLabel || 'Selected');
    });
});
const preselected = proposals.find((p) => p.classList.contains('is-selected'));
if (preselected) selectProposal(preselected);

// Mobile/tablet carousel dots
const track = $('.cf-proposals');
const dots = $$('.cf-results-dots button');
if (track && dots.length) {
    dots.forEach((d, i) => d.addEventListener('click', () => {
        proposals[i]?.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    }));
    const io = new IntersectionObserver((entries) => {
        entries.forEach((en) => {
            if (en.isIntersecting) {
                const i = proposals.indexOf(en.target);
                dots.forEach((d, j) => d.classList.toggle('active', i === j));
            }
        });
    }, { root: track, threshold: 0.6 });
    proposals.forEach((p) => io.observe(p));
}

// ---------- Preview modal: clone the selected design into the modal ----------
const previewModal = $('#cf-preview-modal');
if (previewModal) {
    previewModal.addEventListener('show.bs.modal', (e) => {
        const trigger = e.relatedTarget;
        const card = trigger?.closest('.cf-proposal') || $(`.cf-proposal[data-index="${trigger?.dataset.index}"]`);
        if (!card) return;
        $('[data-preview-canvas]', previewModal).innerHTML = $('.cf-post-frame', card).outerHTML;
        $('[data-preview-caption]', previewModal).innerHTML = $('.cf-caption-content', card).innerHTML;
        $('[data-preview-name]', previewModal).textContent = card.dataset.name;
        $('[data-preview-select]', previewModal).onclick = () => {
            selectProposal(card);
            announceSelection(card);
            bootstrap.Modal.getInstance(previewModal)?.hide();
            toast(card.dataset.selectedLabel || 'Selected');
        };
    });
}

// ---------- Edit-text modal: prefill from the proposal ----------
const editModal = $('#cf-edit-modal');
if (editModal) {
    editModal.addEventListener('show.bs.modal', (e) => {
        const card = e.relatedTarget?.closest('.cf-proposal');
        if (!card) return;
        const data = JSON.parse(card.dataset.text || '{}');
        $$('[data-field]', editModal).forEach((f) => { f.value = data[f.dataset.field] ?? ''; f.dir = data.dir || 'auto'; });
        $('[data-edit-name]', editModal).textContent = card.dataset.name;
    });
}

// ---------- Regenerate modal: show which proposal (A/B/C) is concerned ----------
const regenModal = $('#cf-regen-modal');
if (regenModal) {
    regenModal.addEventListener('show.bs.modal', (e) => {
        const letter = e.relatedTarget?.dataset.letter;
        const title = $('#cf-regen-title', regenModal);
        if (letter && title?.dataset.titleTemplate) {
            title.textContent = title.dataset.titleTemplate.replace('__LETTER__', letter);
        }
    });
}

// ---------- Prototype-only actions (no backend in Phase 2) ----------
document.addEventListener('click', (e) => {
    const el = e.target.closest('[data-proto-toast]');
    if (!el) return;
    e.preventDefault();
    const modal = el.closest('.modal');
    if (modal) bootstrap.Modal.getInstance(modal)?.hide();
    toast(el.dataset.protoToast);
});

// ---------- Upload preview (product photo) ----------
$$('[data-upload-preview]').forEach((input) => {
    input.addEventListener('change', () => {
        const file = input.files?.[0];
        const img = document.querySelector(input.dataset.uploadPreview);
        if (file && img) {
            img.src = URL.createObjectURL(file);
            img.closest('[hidden]')?.removeAttribute('hidden');
        }
    });
});

// ---------- Creation wizard and its demo hand-off to Results (Phase 2) ----------
const wizardRoot = document.querySelector('[data-wizard]');
if (wizardRoot) import('./wizard.js').then(({ initWizard }) => initWizard(wizardRoot));
const resultsReady = document.querySelector('[data-wizard-results]')
    ? import('./wizard-results.js').then(({ applyWizardResults }) => applyWizardResults())
    : Promise.resolve();
if (document.getElementById('cf-results-bar')) resultsReady.then(() => import('./results-save.js')).then(({ initResultsSave }) => initResultsSave());

// ---------- My Products (Phase 2 demo store) ----------
const productsRoot = document.querySelector('[data-products-index], [data-product-form], [data-product-show]');
if (productsRoot) {
    import('./products.js').then((m) => {
        if (productsRoot.matches('[data-products-index]')) m.initProductsIndex(productsRoot);
        else if (productsRoot.matches('[data-product-form]')) m.initProductForm(productsRoot);
        else m.initProductShow(productsRoot);
    });
}

// ---------- Dashboard, My creations, History (Phase 2 demo stores) ----------
const dashRoot = document.querySelector('[data-dashboard]');
if (dashRoot) import('./dashboard.js').then(({ initDashboard }) => initDashboard(dashRoot));
const creaRoot = document.querySelector('[data-creations-index], [data-creation-show]');
if (creaRoot) {
    import('./creations.js').then((m) => (creaRoot.matches('[data-creations-index]') ? m.initCreationsIndex(creaRoot) : m.initCreationShow(creaRoot)));
}
const histRoot = document.querySelector('[data-history]');
if (histRoot) import('./history.js').then(({ initHistory }) => initHistory(histRoot));

const bizRoot = document.querySelector('[data-business]');
if (bizRoot) import('./business.js').then(({ initBusiness }) => initBusiness(bizRoot));

// Account settings: display preferences + identity on every workspace page.
if (document.getElementById('cf-workspace-config')) {
    import('./account-prefs.js').then(({ initAccountPrefs }) => initAccountPrefs());
}
const settingsRoot = document.querySelector('[data-account-settings], [data-language-settings], [data-security-settings]');
if (settingsRoot) {
    import('./settings.js').then((m) => {
        if (settingsRoot.matches('[data-account-settings]')) m.initAccountSettings(settingsRoot);
        else if (settingsRoot.matches('[data-language-settings]')) m.initLanguageSettings(settingsRoot);
        else m.initSecuritySettings(settingsRoot);
    });
}

// Tooltips
$$('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

// Subscription & credits: read-only demo, never changes credits or plan.
const subscriptionRoot = document.querySelector('[data-subscription]');
if (subscriptionRoot) import('./subscription.js').then(({ initSubscription }) => initSubscription(subscriptionRoot));

// Help centre: FAQ search, category filtering and client-side draft copying only.
const helpRoot = document.querySelector('[data-help-center]');
if (helpRoot) import('./help.js').then(({ initHelp }) => initHelp(helpRoot));
