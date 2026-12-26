/**
 * CreatorFlow — DEMO-ONLY business profile store (Phase 2).
 *
 * One profile record (id "profile") in the generic collection store
 * (sessionStorage key `cf.business.v1`): this tab only, never sent to a
 * server. No profile exists until the user creates one or explicitly loads
 * the fictional example (`demo: true`). Every field is validated and
 * normalised on load and on save; URLs are restricted to http(s) and to the
 * expected social networks; the logo must be a small PNG/JPEG/WebP data URL.
 * Schema: docs/PHASE2_BUSINESS.md.
 */
import { createCollection, StorageFullError, isIsoDate, str } from './demo-store.js';
import { normalizeHex } from './brand.js';

export { StorageFullError };

export const TONES = ['auto', 'professional', 'elegant', 'friendly', 'energetic', 'luxury'];
export const AD_CONTACTS = ['none', 'phone', 'whatsapp', 'instagram', 'website'];
export const LANGS = ['ar', 'ary', 'fr', 'en'];
export const CATEGORIES = ['perfume', 'fashion', 'restaurant', 'realestate', 'services', 'education', 'electronics'];
export const LOGO_MAX_CHARS = 200 * 1024; // ~150 KB once decoded

const SOCIAL_HOSTS = {
    facebook: ['facebook.com', 'fb.com', 'm.facebook.com'],
    instagram: ['instagram.com'],
    tiktok: ['tiktok.com'],
};

/** http(s) URL → normalised string, or null. Never returns javascript:/data: etc. */
export function safeUrl(input, { allowBare = true } = {}) {
    let s = String(input ?? '').trim();
    if (!s) return '';
    if (allowBare && !/^[a-z][a-z0-9+.-]*:/i.test(s)) s = `https://${s}`;
    try {
        const u = new URL(s);
        if (!['http:', 'https:'].includes(u.protocol) || !u.hostname.includes('.') || u.username || u.password) return null;
        return u.toString().slice(0, 200);
    } catch {
        return null;
    }
}

/** Social profile: a handle ("@shop", "shop") or a URL on the right network → handle; null if invalid. */
export function socialHandle(network, input) {
    let s = String(input ?? '').trim();
    if (!s) return '';
    if (/^[a-z][a-z0-9+.-]*:/i.test(s) || s.includes('/') || /\.(com|net)$/i.test(s.split('?')[0])) {
        const url = safeUrl(s);
        if (!url) return null;
        const u = new URL(url);
        const host = u.hostname.replace(/^www\./, '');
        if (!SOCIAL_HOSTS[network].includes(host)) return null;
        s = u.pathname.split('/').filter(Boolean)[0] || '';
    }
    s = s.replace(/^@/, '');
    return /^[A-Za-z0-9._]{1,50}$/.test(s) ? s : null;
}

export function socialUrl(network, handle) {
    if (!handle) return '';
    return { facebook: `https://www.facebook.com/${handle}`, instagram: `https://www.instagram.com/${handle}`, tiktok: `https://www.tiktok.com/@${handle}` }[network];
}

export const normalizePhone = (v) => {
    const s = String(v ?? '').trim().replace(/[^\d+ ()-]/g, '');
    if (!s) return '';
    const digits = s.replace(/\D/g, '');
    return digits.length >= 6 && digits.length <= 15 && !/\+.*\+/.test(s) ? s.replace(/\s+/g, ' ') : null;
};

/** WhatsApp needs the international code: +212 6xx… → "+212 6xx…" (E.164 length). */
export const normalizeWhatsapp = (v) => {
    const s = String(v ?? '').trim();
    if (!s) return '';
    const compact = s.replace(/[\s().-]/g, '').replace(/^00/, '+');
    return /^\+[1-9]\d{7,14}$/.test(compact) ? compact.replace(/^(\+\d{3})(\d+)$/, '$1 $2') : null;
};

export const normalizeEmail = (v) => {
    const s = String(v ?? '').trim().toLowerCase();
    if (!s) return '';
    return /^[^\s@<>"']{1,64}@[a-z0-9.-]+\.[a-z]{2,}$/.test(s) && s.length <= 120 ? s : null;
};

function validLogo(logo) {
    if (!logo || typeof logo !== 'object') return null;
    if (typeof logo.src !== 'string' || logo.src.length > LOGO_MAX_CHARS) return null;
    if (!/^data:image\/(png|jpeg|webp);base64,[A-Za-z0-9+/=]+$/.test(logo.src)) return null;
    const w = Number(logo.w), h = Number(logo.h);
    if (!(w >= 16 && w <= 512 && h >= 16 && h <= 512)) return null;
    return { src: logo.src, w, h };
}

/**
 * Normalise a profile. With `strict`, invalid optional values become errors
 * (form submission); without it (loading stored data) they are dropped.
 * Returns { profile, errors }.
 */
export function normalizeProfile(raw, { strict = false } = {}) {
    const errors = {};
    const r = raw && typeof raw === 'object' ? raw : {};
    const opt = (key, value, normalized) => {
        if (normalized === null) { if (strict) errors[key] = 'invalid'; return ''; }
        return normalized;
    };
    const name = str(r.name, 60);
    if ([...name].length < 2) errors.name = name ? 'name_min' : 'name_required';
    if (!CATEGORIES.includes(r.category)) errors.category = 'category';
    const contact = r.contact || {};
    const social = r.social || {};
    const brand = r.brand || {};
    const mode = brand.mode === 'custom' ? 'custom' : 'auto';
    const colors = {};
    for (const k of ['primary', 'secondary', 'accent']) {
        const v = brand[k] ? normalizeHex(brand[k]) : '';
        if (v === null) { if (strict && mode === 'custom') errors[`brand.${k}`] = 'color'; colors[k] = ''; } else colors[k] = v;
    }
    if (mode === 'custom' && !colors.primary && strict) errors['brand.primary'] = 'color_required';
    const logo = r.logo ? validLogo(r.logo) : null;
    if (r.logo && !logo && strict) errors.logo = 'logo';

    const profile = {
        id: 'profile',
        demo: Boolean(r.demo),
        name,
        category: CATEGORIES.includes(r.category) ? r.category : 'perfume',
        tagline: str(r.tagline, 80),
        description: str(r.description, 300),
        logo,
        brand: { mode: mode === 'custom' && colors.primary ? 'custom' : 'auto', primary: colors.primary, secondary: colors.secondary, accent: colors.accent },
        contact: {
            phone: opt('contact.phone', contact.phone, normalizePhone(contact.phone)),
            whatsapp: opt('contact.whatsapp', contact.whatsapp, normalizeWhatsapp(contact.whatsapp)),
            email: opt('contact.email', contact.email, normalizeEmail(contact.email)),
            website: opt('contact.website', contact.website, safeUrl(contact.website)),
        },
        address: str(r.address, 120),
        city: str(r.city, 60),
        social: {
            facebook: opt('social.facebook', social.facebook, socialHandle('facebook', social.facebook)),
            instagram: opt('social.instagram', social.instagram, socialHandle('instagram', social.instagram)),
            tiktok: opt('social.tiktok', social.tiktok, socialHandle('tiktok', social.tiktok)),
            other: opt('social.other', social.other, safeUrl(social.other)),
        },
        language: LANGS.includes(r.language) ? r.language : '',
        tone: TONES.includes(r.tone) ? r.tone : 'auto',
        ad_contact: AD_CONTACTS.includes(r.ad_contact) ? r.ad_contact : 'none',
        audience: str(r.audience, 200),
        instructions: str(r.instructions, 300),
        created_at: isIsoDate(r.created_at) ? r.created_at : new Date().toISOString(),
        updated_at: isIsoDate(r.updated_at) ? r.updated_at : new Date().toISOString(),
    };
    // The chosen ad contact must exist, otherwise nothing is shown on designs.
    const available = { phone: profile.contact.phone, whatsapp: profile.contact.whatsapp, instagram: profile.social.instagram, website: profile.contact.website };
    if (profile.ad_contact !== 'none' && !available[profile.ad_contact]) {
        if (strict) errors.ad_contact = 'ad_contact';
        else profile.ad_contact = 'none';
    }
    return { profile, errors };
}

/** Meaningful fields for the completion indicator (no padding with trivia). */
export function completion(p) {
    if (!p) return { done: 0, total: 6, percent: 0, items: {} };
    const items = {
        identity: Boolean(p.name && p.category),
        description: Boolean(p.description || p.tagline),
        logo: Boolean(p.logo),
        colors: p.brand.mode === 'custom',
        contact: Boolean(p.contact.phone || p.contact.whatsapp || p.contact.email || p.contact.website),
        social: Boolean(p.social.facebook || p.social.instagram || p.social.tiktok || p.social.other),
    };
    const done = Object.values(items).filter(Boolean).length;
    return { done, total: 6, percent: Math.round((done / 6) * 100), items };
}

export function createBusinessStore({ key, seedVersion, demo }) {
    const col = createCollection({
        key,
        seedVersion,
        seeds: [],
        validate: (raw) => {
            const { profile, errors } = normalizeProfile(raw);
            return raw?.id === 'profile' && !errors.name && !errors.category ? profile : null;
        },
        max: 1,
    });

    return {
        get dropped() { return col.dropped; },
        get: () => col.find('profile'),
        /** Validate strictly and save; returns { profile } or { errors }. Throws StorageFullError. */
        save(input) {
            const current = col.find('profile');
            const { profile, errors } = normalizeProfile({ ...input, id: 'profile', demo: input.demo ?? false, created_at: current?.created_at, updated_at: new Date().toISOString() }, { strict: true });
            if (Object.keys(errors).length) return { errors };
            col.commit([profile]);
            return { profile };
        },
        loadDemo() {
            const now = new Date().toISOString();
            const { profile } = normalizeProfile({ ...demo, id: 'profile', demo: true, created_at: now, updated_at: now });
            col.commit([profile]);
            return profile;
        },
        clear: () => col.reset(),
    };
}
