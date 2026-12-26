/**
 * CreatorFlow — shared access to the Phase 2 demo stores and helpers used by
 * the dashboard, products, wizard, results, creations and history pages.
 */
import { readConfig, hydrateDesign } from './demo-preview.js';
import { createProductStore } from './product-store.js';
import { createCreationStore } from './creation-store.js';
import { createActivityLog } from './activity-store.js';
import { createBusinessStore } from './business-store.js';
import { createAccountStore } from './account-store.js';

let ws = null;

export function workspace() {
    if (ws) return ws;
    const cfg = readConfig('cf-workspace-config');
    if (!cfg) return null;
    ws = {
        cfg,
        labels: cfg.labels,
        products: createProductStore(cfg.productStore),
        creations: createCreationStore(cfg.creationStore, cfg.enums),
        activity: createActivityLog(cfg.activityStore),
        business: createBusinessStore(cfg.businessStore),
        account: createAccountStore(cfg.accountStore),
        url: (name, id) => cfg.urls[name].replace('__ID__', encodeURIComponent(id ?? '')),
        toast: (m) => window.cfToast?.(m),
    };
    return ws;
}

/** Render a saved design snapshot with the matching server-rendered layout template. */
export function renderDesign(design) {
    const tpl = document.querySelector(`template[data-design-template="${design.layout}"]`);
    if (!tpl) return null;
    const frame = tpl.content.firstElementChild.cloneNode(true);
    hydrateDesign(frame, design);
    return frame;
}

export const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
export const fmt = (s, vars) => Object.entries(vars).reduce((acc, [k, v]) => acc.replaceAll(`:${k}`, v), s);

export function formatDate(iso, withTime = false) {
    const lang = document.documentElement.lang === 'ar' ? 'ar-MA' : document.documentElement.lang;
    const opts = withTime ? { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' } : { day: 'numeric', month: 'short', year: 'numeric' };
    try { return new Intl.DateTimeFormat(lang, opts).format(new Date(iso)); } catch { return iso.slice(0, 16).replace('T', ' '); }
}

export function formatTime(iso) {
    const lang = document.documentElement.lang === 'ar' ? 'ar-MA' : document.documentElement.lang;
    try { return new Intl.DateTimeFormat(lang, { hour: '2-digit', minute: '2-digit' }).format(new Date(iso)); } catch { return iso.slice(11, 16); }
}
