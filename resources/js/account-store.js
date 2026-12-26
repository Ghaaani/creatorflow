/**
 * CreatorFlow — DEMO-ONLY account settings store (Phase 2).
 *
 * One record (id "account") in sessionStorage key `cf.account.v1`: display
 * name, role, avatar colour and display preferences. Only these whitelisted
 * fields are ever kept, so no password, e-mail or credential can end up in
 * browser storage. Separate from the business profile (`cf.business.v1`) and
 * from saved creations: saving settings never touches them.
 */
import { createCollection, StorageFullError, isIsoDate } from './demo-store.js';

export { StorageFullError };

export const TEXT_SIZES = ['normal', 'large'];
export const DENSITIES = ['comfortable', 'compact'];
export const MOTIONS = ['system', 'reduce'];

// eslint-disable-next-line no-control-regex
const BAD_CHARS = /[\u0000-\u001F<>]/;

const pick = (v, list, fallback) => (list.includes(v) ? v : fallback);

/**
 * Normalise account settings. With `strict`, problems become error codes
 * instead of being silently replaced by defaults.
 */
export function normalizeAccount(raw, { colors, defaults, strict = false }) {
    const errors = {};
    const r = raw && typeof raw === 'object' ? raw : {};
    const name = typeof r.display_name === 'string' ? r.display_name.trim().replace(/\s+/g, ' ') : '';
    const role = typeof r.role === 'string' ? r.role.trim().replace(/\s+/g, ' ') : '';

    if (!name) errors.display_name = 'name_required';
    else if (name.length < 2) errors.display_name = 'name_min';
    else if (name.length > 60) errors.display_name = 'name_max';
    else if (BAD_CHARS.test(name)) errors.display_name = 'chars';
    if (role.length > 40) errors.role = 'role_max';
    else if (BAD_CHARS.test(role)) errors.role = 'chars';

    const color = String(r.avatar_color || '').toUpperCase();
    if (!colors.includes(color)) errors.avatar_color = 'invalid';

    const p = r.prefs && typeof r.prefs === 'object' ? r.prefs : {};
    const prefs = {
        text_size: pick(p.text_size, TEXT_SIZES, null),
        density: pick(p.density, DENSITIES, null),
        motion: pick(p.motion, MOTIONS, null),
    };
    for (const [k, v] of Object.entries(prefs)) {
        if (v === null) { errors[`prefs.${k}`] = 'invalid'; prefs[k] = defaults.prefs[k]; }
    }

    const account = {
        id: 'account',
        display_name: errors.display_name ? defaults.display_name : name,
        role: errors.role ? '' : role,
        avatar_color: errors.avatar_color ? defaults.avatar_color : color,
        prefs,
        created_at: isIsoDate(r.created_at) ? r.created_at : new Date().toISOString(),
        updated_at: isIsoDate(r.updated_at) ? r.updated_at : new Date().toISOString(),
    };
    return { account, errors: strict || errors.display_name ? errors : {} };
}

export function createAccountStore({ key, seedVersion, colors, defaults }) {
    const col = createCollection({
        key,
        seedVersion,
        seeds: [],
        max: 1,
        validate: (raw) => {
            if (raw?.id !== 'account') return null;
            const { account, errors } = normalizeAccount(raw, { colors, defaults, strict: true });
            return Object.keys(errors).length ? null : account;
        },
    });

    return {
        defaults,
        colors,
        get dropped() { return col.dropped; },
        /** Saved settings, or null while the demo defaults are in use. */
        get: () => col.find('account'),
        /** Saved settings or the demo defaults. */
        current: () => col.find('account') || { id: 'account', ...JSON.parse(JSON.stringify(defaults)) },
        /** Validate strictly and save; returns { account } or { errors }. Throws StorageFullError. */
        save(input) {
            const now = new Date().toISOString();
            const { account, errors } = normalizeAccount({ ...input, id: 'account', created_at: col.find('account')?.created_at || now, updated_at: now }, { colors, defaults, strict: true });
            if (Object.keys(errors).length) return { errors };
            col.commit([account]);
            return { account };
        },
        clear: () => col.reset(),
    };
}

/** Apply display preferences to <html> (only whitelisted values). */
export function applyPrefs(prefs, root = document.documentElement) {
    const set = (attr, on, value) => (on ? root.setAttribute(attr, value) : root.removeAttribute(attr));
    set('data-text-size', prefs?.text_size === 'large', 'large');
    set('data-density', prefs?.density === 'compact', 'compact');
    set('data-motion', prefs?.motion === 'reduce', 'reduce');
}
