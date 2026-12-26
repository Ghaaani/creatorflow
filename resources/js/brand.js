/**
 * CreatorFlow — brand identity helpers (Phase 2, pure functions).
 *
 * Turns a business profile (or the fictional example business of a
 * category) into the values a design template needs, while keeping text
 * readable: the colour used on top of the primary colour is chosen with the
 * WCAG contrast formula, so a light brand colour gets dark text.
 */

export const HEX_RE = /^#[0-9a-f]{6}$/i;
const WHITE = '#FFFFFF';
const INK = '#1B1F24';

export function normalizeHex(v) {
    let s = String(v ?? '').trim();
    if (/^[0-9a-f]{6}$/i.test(s)) s = `#${s}`;
    if (/^#[0-9a-f]{3}$/i.test(s)) s = `#${s[1]}${s[1]}${s[2]}${s[2]}${s[3]}${s[3]}`;
    return HEX_RE.test(s) ? s.toUpperCase() : null;
}

function rgb(hex) {
    const n = parseInt(hex.slice(1), 16);
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
}

function toHex([r, g, b]) {
    return `#${[r, g, b].map((c) => Math.round(Math.max(0, Math.min(255, c))).toString(16).padStart(2, '0')).join('')}`.toUpperCase();
}

export function luminance(hex) {
    const [r, g, b] = rgb(hex).map((c) => {
        const s = c / 255;
        return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

export function contrast(a, b) {
    const [l1, l2] = [luminance(a), luminance(b)].sort((x, y) => y - x);
    return (l1 + 0.05) / (l2 + 0.05);
}

/** 'good' ≥ 4.5 (body text), 'large' ≥ 3 (titles only), 'low' otherwise. */
export function readability(ratio) {
    return ratio >= 4.5 ? 'good' : ratio >= 3 ? 'large' : 'low';
}

export function mix(a, b, t) {
    const [x, y] = [rgb(a), rgb(b)];
    return toHex(x.map((c, i) => c + (y[i] - c) * t));
}

/** Text colour (white or ink) with the best contrast on a background. */
export function textOn(bg) {
    return contrast(bg, WHITE) >= contrast(bg, INK) ? WHITE : INK;
}

/** Brand colours → design palette (primary, accent, bg, ink, onPrimary). */
export function derivePalette({ primary, secondary, accent }) {
    const p = normalizeHex(primary) || '#102A43';
    const s = normalizeHex(secondary) || mix(p, WHITE, 0.6);
    const a = normalizeHex(accent) || s;
    return {
        primary: p,
        accent: a,
        bg: mix(s, WHITE, 0.88),
        ink: INK,
        onPrimary: textOn(p),
    };
}

export function initialsOf(name) {
    const words = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (!words.length) return '';
    if (/[؀-ۿ]/.test(words[0])) return words[0].replace(/^ال/, '').charAt(0) || words[0].charAt(0);
    return (words.length > 1 ? words[0][0] + words[1][0] : words[0].slice(0, 2)).toUpperCase();
}

/** Contact shown on a design: only the one the user chose (never everything). */
export function contactLine(profile, choice) {
    const c = profile?.contact || {};
    const s = profile?.social || {};
    switch (choice) {
        case 'phone': return c.phone || '';
        case 'whatsapp': return c.whatsapp ? `WhatsApp ${c.whatsapp}` : '';
        case 'instagram': return s.instagram ? `@${s.instagram}` : '';
        case 'website': return c.website ? c.website.replace(/^https?:\/\//, '').replace(/\/$/, '') : '';
        default: return '';
    }
}

/**
 * Branding used by a post.
 * - With a profile: the user's name, logo, city and chosen contact; colours
 *   from the profile (custom) or the category's preset (automatic / override).
 * - Without a profile: the fictional example business of the category.
 */
export function resolveBrand({ profile, overrides = {}, category, categories, lang }) {
    const cat = categories[category];
    const arabic = lang === 'ar' || lang === 'ary';
    if (!profile) {
        return {
            source: 'example',
            business: arabic ? cat.business.ar : cat.business.latin,
            initials: arabic ? cat.initials.ar : cat.initials.latin,
            logo: '',
            palette: { ...cat.palette, onPrimary: WHITE },
            contact: `${cat.phone}  ·  ${cat.instagram}`,
            city: arabic ? cat.city.ar : (cat.city[lang] || cat.city.fr),
            colors: 'category',
        };
    }
    const useProfileColors = (overrides.colors ?? 'profile') === 'profile' && profile.brand.mode === 'custom';
    return {
        source: profile.demo ? 'demo' : 'profile',
        business: profile.name,
        initials: initialsOf(profile.name),
        logo: profile.logo?.src || '',
        palette: useProfileColors ? derivePalette(profile.brand) : { ...cat.palette, onPrimary: WHITE },
        contact: contactLine(profile, overrides.contact ?? profile.ad_contact),
        city: profile.city || '',
        colors: useProfileColors ? 'profile' : 'category',
    };
}
