/**
 * CreatorFlow — DEMO-ONLY activity history (Phase 2).
 *
 * Append-only log of meaningful, successful actions (no keystrokes, no
 * previews). Entries keep the target's name at the time of the action, so
 * deleting a product or creation never erases its history. Capped at `max`
 * entries (oldest dropped); logging never breaks the action that triggered it.
 */
import { createCollection, ID_RE, newId, isIsoDate, str } from './demo-store.js';

export const ACTIVITY_TYPES = [
    'product_created', 'product_updated', 'product_duplicated', 'product_deleted',
    'brief_created', 'brief_updated', 'proposal_selected',
    'creation_saved', 'creation_updated', 'creation_duplicated', 'creation_deleted', 'creation_status',
    'profile_saved', 'profile_deleted',
];

export const ACTIVITY_GROUPS = {
    products: ['product_created', 'product_updated', 'product_duplicated', 'product_deleted'],
    briefs: ['brief_created', 'brief_updated', 'proposal_selected'],
    creations: ['creation_saved', 'creation_updated', 'creation_duplicated', 'creation_deleted', 'creation_status'],
    business: ['profile_saved', 'profile_deleted'],
};

function validate(raw) {
    if (!raw || typeof raw !== 'object' || !ID_RE.test(String(raw.id ?? ''))) return null;
    if (!ACTIVITY_TYPES.includes(raw.type) || !isIsoDate(raw.at)) return null;
    const t = raw.target || {};
    if (!['product', 'creation', 'draft', 'business'].includes(t.kind)) return null;
    const meta = {};
    if (raw.meta && typeof raw.meta === 'object') {
        if ([0, 1, 2].includes(raw.meta.proposal)) meta.proposal = raw.meta.proposal;
        if (typeof raw.meta.status === 'string') meta.status = str(raw.meta.status, 20);
    }
    return {
        id: String(raw.id),
        type: raw.type,
        at: raw.at,
        target: { kind: t.kind, id: ID_RE.test(String(t.id ?? '')) ? String(t.id) : null, name: str(t.name, 120) },
        meta,
    };
}

export function createActivityLog({ key, seedVersion, max }) {
    const col = createCollection({ key, seedVersion, seeds: [], validate, max });

    return {
        get dropped() { return col.dropped; },
        /** Newest first. */
        all: () => col.items().sort((a, b) => b.at.localeCompare(a.at)),
        log(type, target, meta = {}) {
            const entry = validate({ id: newId('a-'), type, at: new Date().toISOString(), target, meta });
            if (!entry) return null;
            let items = [entry, ...col.items()];
            for (let attempt = 0; attempt < 3; attempt++) {
                try { col.commit(items); return entry; } catch { items = items.slice(0, Math.ceil(items.length / 2)); }
            }
            return null; // storage unavailable: the action itself still succeeded
        },
        clear: () => col.reset(),
    };
}
