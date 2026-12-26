/**
 * CreatorFlow — DEMO-ONLY creations store (Phase 2).
 *
 * A creation is a SNAPSHOT of a chosen proposal: the advertising brief and
 * the exact design data needed to re-render it (layout, style, palette,
 * texts, price, photo). It never depends on the product still existing.
 * Schema: app/Support/Demo/DemoCreations.php and docs/PHASE2_CREATIONS.md.
 */
import { createCollection, StorageFullError, ID_RE, newId, isIsoDate, str, clone } from './demo-store.js';
import { isSafeImageSrc } from './photo-utils.js';

export { StorageFullError };

const HEX = /^#[0-9a-f]{6}$/i;

export function createCreationStore({ key, seedVersion, seeds, max }, enums) {
    const oneOf = (v, list, fallback) => (list.includes(v) ? v : fallback);

    function validDesign(d) {
        if (!d || typeof d !== 'object') return null;
        if (!enums.layouts.includes(d.layout) || !isSafeImageSrc(d.image)) return null;
        const pal = d.palette || {};
        if (!['primary', 'accent', 'bg', 'ink'].every((k) => HEX.test(pal[k] || ''))) return null;
        const lang = oneOf(d.lang, enums.languages, null);
        if (!lang) return null;
        return {
            layout: d.layout,
            direction: oneOf(d.direction, enums.styles.filter((s) => s !== 'auto'), 'elegant'),
            format: oneOf(d.format, enums.formats, 'portrait'),
            lang,
            htmlLang: str(d.htmlLang, 10) || lang,
            dir: d.dir === 'rtl' ? 'rtl' : 'ltr',
            palette: { primary: pal.primary, accent: pal.accent, bg: pal.bg, ink: pal.ink },
            business: str(d.business, 80),
            initials: str(d.initials, 4),
            contact: str(d.contact, 120),
            product: str(d.product, 80),
            headline: str(d.headline, 120),
            sub: str(d.sub, 200),
            tag: str(d.tag, 60),
            kicker: str(d.kicker, 120),
            cta: str(d.cta, 60),
            pricePrefix: str(d.pricePrefix, 30),
            priceAmount: str(d.priceAmount, 30),
            priceOld: str(d.priceOld, 30),
            priceCurrency: str(d.priceCurrency, 40),
            image: d.image,
            isDemoImage: Boolean(d.isDemoImage),
            // Brand snapshot fields (step 5); absent in older creations, which still render.
            logo: typeof d.logo === 'string' && d.logo.length <= 200 * 1024 && /^data:image\/(png|jpeg|webp);base64,/.test(d.logo) ? d.logo : '',
            onPrimary: HEX.test(d.onPrimary || '') ? d.onPrimary : '',
        };
    }

    function validBrief(b) {
        b = b && typeof b === 'object' ? b : {};
        const p = b.product && typeof b.product === 'object' ? b.product : {};
        return {
            category: oneOf(b.category, enums.categories, enums.categories[0]),
            language: oneOf(b.language, enums.languages, 'fr'),
            objective: oneOf(b.objective, enums.objectives, 'launch'),
            format: oneOf(b.format, enums.formats, 'portrait'),
            style: oneOf(b.style, enums.styles, 'auto'),
            tone: oneOf(b.tone, ['auto', 'professional', 'elegant', 'friendly', 'energetic', 'luxury'], 'auto'),
            brand_source: ['profile', 'demo', 'example'].includes(b.brand_source) ? b.brand_source : 'example',
            instructions: str(b.instructions, 300),
            product: {
                name: str(p.name, 60), description: str(p.description, 160),
                price: str(String(p.price ?? ''), 20), promo_price: str(String(p.promo_price ?? ''), 20),
                currency: ['MAD', 'EUR', 'USD'].includes(p.currency) ? p.currency : 'MAD',
                offer: str(p.offer, 40), cta: str(p.cta, 30),
            },
        };
    }

    function validate(raw) {
        if (!raw || typeof raw !== 'object' || !ID_RE.test(String(raw.id ?? ''))) return null;
        const design = validDesign(raw.design);
        if (!design) return null;
        const title = str(raw.title, 80) || design.product || design.headline.replace(/<\/?b>/g, '');
        if (!title) return null;
        const ref = raw.product_ref && ID_RE.test(String(raw.product_ref.id ?? ''))
            ? { id: String(raw.product_ref.id), name: str(raw.product_ref.name, 80) } : null;
        return {
            id: String(raw.id),
            seed: Boolean(raw.seed),
            title,
            status: oneOf(raw.status, enums.statuses, 'draft'),
            product_ref: ref,
            brief: validBrief(raw.brief),
            design,
            caption: str(raw.caption, 2200),
            hashtags: (Array.isArray(raw.hashtags) ? raw.hashtags : []).map((h) => str(h, 60)).filter(Boolean).slice(0, 12),
            proposal: [0, 1, 2].includes(raw.proposal) ? raw.proposal : 0,
            source: raw.source === 'wizard' ? 'wizard' : 'example',
            created_at: isIsoDate(raw.created_at) ? raw.created_at : new Date().toISOString(),
            updated_at: isIsoDate(raw.updated_at) ? raw.updated_at : new Date().toISOString(),
        };
    }

    const col = createCollection({ key, seedVersion, seeds, validate, max });

    return {
        get dropped() { return col.dropped; },
        get max() { return max; },
        all: () => col.items(),
        get: (id) => col.find(id),
        validate,

        /** Save a new creation (never overwrites another one). */
        save(input) {
            const now = new Date().toISOString();
            const rec = validate({ ...input, id: newId('c-'), seed: false, created_at: now, updated_at: now });
            if (!rec) return null;
            col.commit([rec, ...col.items()]);
            return clone(rec);
        },

        /** Update one creation by id; returns null if it no longer exists. */
        update(id, patch) {
            const current = col.find(id);
            if (!current) return null;
            const rec = validate({ ...current, ...patch, id: current.id, seed: current.seed, created_at: current.created_at, updated_at: new Date().toISOString() });
            if (!rec) return null;
            col.commit(col.items().map((x) => (x.id === current.id ? rec : x)));
            return clone(rec);
        },

        duplicate(id, suffix) {
            const src = col.find(id);
            if (!src) return null;
            return this.save({ ...src, title: `${src.title} ${suffix}`.slice(0, 80), status: 'draft', source: src.source });
        },

        remove(id) {
            const exists = Boolean(col.find(id));
            if (exists) col.commit(col.items().filter((x) => x.id !== String(id)));
            return exists;
        },

        reset: () => col.reset(),
    };
}

/** Keep only the fields hydrateDesign() needs (drops helpers such as `copy`). */
export function designFromModel(m) {
    const keys = ['layout', 'direction', 'format', 'lang', 'htmlLang', 'dir', 'palette', 'business', 'initials', 'contact', 'product',
        'headline', 'sub', 'tag', 'kicker', 'cta', 'pricePrefix', 'priceAmount', 'priceOld', 'priceCurrency', 'image', 'isDemoImage', 'logo', 'onPrimary'];
    return Object.fromEntries(keys.map((k) => [k, m[k] ?? (k === 'palette' ? {} : '')]));
}
