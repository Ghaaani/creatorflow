/**
 * CreatorFlow — DEMO-ONLY product store (Phase 2, schema v2).
 *
 * One product model shared by My Products, the creation wizard and the
 * dashboard (documented in app/Support/Demo/DemoProducts.php and
 * docs/PHASE2_PRODUCTS.md). Built on the generic collection store
 * (demo-store.js): sessionStorage, one tab, validated records.
 *
 * Localised samples: seed products carry `i18n` text for ar/fr/en and store
 * `name`/`description`/`offer` as null, so they follow the interface
 * language. Only a field the user actually changes is stored as their own
 * text (never auto-translated). Products created by the user store plain text.
 */
import { parsePrice } from './demo-preview.js';
import { isSafeImageSrc } from './photo-utils.js';
import { createCollection, StorageFullError, ID_RE, newId, isIsoDate, str } from './demo-store.js';

export { StorageFullError };
export const STATUSES = ['active', 'draft', 'archived'];
export const CATEGORIES = ['perfume', 'fashion', 'restaurant', 'realestate', 'services', 'education', 'electronics'];
const LOCALISED = ['name', 'description', 'offer'];
const LIMITS = { name: 60, description: 160, offer: 40 };

const uiLocale = () => (document.documentElement.lang || 'fr').slice(0, 2);
const num = (v) => { const n = parsePrice(v); return n === null || Number.isNaN(n) || n <= 0 ? null : n; };

function cleanI18n(i18n) {
    if (!i18n || typeof i18n !== 'object') return null;
    const out = {};
    for (const f of LOCALISED) {
        const t = i18n[f];
        if (t && typeof t === 'object') {
            const entry = {};
            for (const l of ['ar', 'fr', 'en']) entry[l] = str(t[l], LIMITS[f]);
            if (Object.values(entry).some(Boolean)) out[f] = entry;
        }
    }
    return Object.keys(out).length ? out : null;
}

/** Validate a stored (or seed) record; returns null when unusable. */
function validate(raw) {
    if (!raw || typeof raw !== 'object' || !ID_RE.test(String(raw.id ?? ''))) return null;
    if (!CATEGORIES.includes(raw.category)) return null;
    const i18n = raw.seed ? cleanI18n(raw.i18n) : null;
    const rec = {
        id: String(raw.id),
        seed: Boolean(raw.seed),
        i18n,
        category: raw.category,
        price: num(raw.price),
        promo_price: num(raw.promo_price),
        currency: ['MAD', 'EUR', 'USD'].includes(raw.currency) ? raw.currency : 'MAD',
        cta: str(raw.cta, 30),
        status: STATUSES.includes(raw.status) ? raw.status : 'active',
        photos: (Array.isArray(raw.photos) ? raw.photos : []).filter((ph) => ph && ID_RE.test(String(ph.id ?? '')) && isSafeImageSrc(ph.src)).slice(0, 4)
            .map((ph) => ({ id: String(ph.id), src: ph.src, name: str(ph.name, 120) })),
        primary: null,
        created_at: isIsoDate(raw.created_at) ? raw.created_at : new Date().toISOString(),
        updated_at: isIsoDate(raw.updated_at) ? raw.updated_at : new Date().toISOString(),
    };
    if (rec.promo_price && (!rec.price || rec.promo_price >= rec.price)) rec.promo_price = null;
    rec.primary = rec.photos.some((ph) => ph.id === raw.primary) ? raw.primary : (rec.photos[0]?.id ?? null);
    for (const f of LOCALISED) {
        // Seeds arrive from the server already resolved; keep them localised (null) when i18n exists.
        const own = raw.seed && i18n?.[f] && (raw.__fromServer || raw[f] === undefined || raw[f] === null) ? null : raw[f];
        rec[f] = own === null || own === undefined ? (i18n?.[f] ? null : '') : str(own, LIMITS[f]);
    }
    if (!rec.name && !i18n?.name) return null;
    return rec;
}

/** Record → product as displayed now (localised sample text resolved). */
function resolve(rec, locale = uiLocale()) {
    const out = { ...rec };
    for (const f of LOCALISED) {
        out[f] = rec[f] !== null ? rec[f] : (rec.i18n?.[f]?.[locale] || rec.i18n?.[f]?.fr || rec.i18n?.[f]?.en || '');
    }
    delete out.i18n;
    return out;
}

export function primaryPhotoOf(product) {
    return product?.photos?.find((ph) => ph.id === product.primary) || product?.photos?.[0] || null;
}

export function createProductStore({ key, seedVersion, seeds }) {
    const col = createCollection({
        key,
        seedVersion,
        seeds: seeds.map((s) => ({ ...s, __fromServer: true })),
        validate,
    });

    const build = (input, base) => validate({ ...base, ...input, seed: base?.seed, i18n: base?.i18n });

    return {
        get dropped() { return col.dropped; },
        all: () => col.items().map((r) => resolve(r)),
        get: (id) => { const r = col.find(id); return r ? resolve(r) : null; },

        create(input) {
            const now = new Date().toISOString();
            const rec = validate({ ...input, id: newId('d-'), seed: false, created_at: now, updated_at: now });
            if (!rec) return null;
            col.commit([rec, ...col.items()]);
            return resolve(rec);
        },

        update(id, input) {
            const current = col.find(id);
            if (!current) return null;
            const shown = resolve(current);
            const patch = { ...input };
            // A localised sample field stays localised unless the user changed its text.
            for (const f of LOCALISED) {
                if (current.i18n?.[f] && current[f] === null && String(input[f] ?? '').trim() === shown[f]) patch[f] = null;
            }
            const rec = build({ ...patch, id: current.id, created_at: current.created_at, updated_at: new Date().toISOString() }, current);
            if (!rec) return null;
            col.commit(col.items().map((x) => (x.id === current.id ? rec : x)));
            return resolve(rec);
        },

        duplicate(id, suffix) {
            const src = col.find(id);
            if (!src) return null;
            const shown = resolve(src);
            const photos = src.photos.map((ph) => ({ ...ph, id: newId('ph') }));
            const primaryIndex = Math.max(0, src.photos.findIndex((ph) => ph.id === src.primary));
            // The copy is the user's own product: its text is plain (not localised) from now on.
            return this.create({ ...shown, name: `${shown.name} ${suffix}`.slice(0, 60), status: 'draft', photos, primary: photos[primaryIndex]?.id });
        },

        remove(id) {
            const exists = Boolean(col.find(id));
            if (exists) col.commit(col.items().filter((x) => x.id !== String(id)));
            return exists;
        },

        reset: () => col.reset(),
    };
}

/** One-shot message shown on the next page (e.g. "Product added"). */
export const flash = {
    set(message) { try { sessionStorage.setItem('cf.flash', message); } catch { /* ignore */ } },
    take() {
        try { const m = sessionStorage.getItem('cf.flash'); sessionStorage.removeItem('cf.flash'); return m; } catch { return null; }
    },
};
