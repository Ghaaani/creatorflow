/**
 * CreatorFlow — generic DEMO-ONLY collection store (Phase 2).
 *
 * A versioned list of validated records in sessionStorage:
 *   { v: 1, seedVersion: n, items: [...] }
 * - Scoped to one browser tab, erased when it closes, never sent to a server.
 * - Every record is validated on load; malformed records are dropped and
 *   counted (`dropped`) so pages can say so. Unreadable or outdated blobs fall
 *   back to the seeds.
 * - Writes throw StorageFullError when the browser quota (~5 MB) is reached;
 *   the in-memory and stored data then stay unchanged.
 * Phase 3 replaces these stores with Laravel models behind a JSON API.
 */
export class StorageFullError extends Error {}

export const ID_RE = /^[A-Za-z0-9_-]{1,40}$/;

export const newId = (prefix) => `${prefix}${Date.now().toString(36)}${Math.random().toString(36).slice(2, 7)}`;

export const clone = (v) => JSON.parse(JSON.stringify(v));

export function isIsoDate(v) {
    return typeof v === 'string' && !Number.isNaN(Date.parse(v));
}

export function str(v, max) {
    return typeof v === 'string' ? v.trim().slice(0, max) : '';
}

export function createCollection({ key, seedVersion, seeds = [], validate, max = Infinity }) {
    let dropped = 0;
    const fresh = () => ({ v: 1, seedVersion, items: seeds.map((s) => validate(s)).filter(Boolean) });

    let data = (() => {
        let raw = null;
        try {
            const text = sessionStorage.getItem(key);
            if (text === null) return fresh();
            raw = JSON.parse(text);
        } catch {
            dropped = 1; // unreadable blob
            return fresh();
        }
        if (!raw || raw.v !== 1 || raw.seedVersion !== seedVersion || !Array.isArray(raw.items)) return fresh();
        const items = [];
        const seen = new Set();
        for (const item of raw.items) {
            const valid = validate(item);
            if (!valid || seen.has(valid.id)) { dropped++; continue; }
            seen.add(valid.id);
            items.push(valid);
        }
        return { v: 1, seedVersion, items };
    })();

    function commit(items) {
        const next = { v: 1, seedVersion, items: items.slice(0, max) };
        try {
            sessionStorage.setItem(key, JSON.stringify(next));
        } catch {
            throw new StorageFullError('storage');
        }
        data = next;
        window.dispatchEvent(new CustomEvent('cf:store-changed', { detail: { key } }));
    }

    return {
        get dropped() { return dropped; },
        items: () => clone(data.items),
        find: (id) => { const r = data.items.find((x) => x.id === String(id)); return r ? clone(r) : null; },
        commit,
        reset() {
            try { sessionStorage.removeItem(key); } catch { /* ignore */ }
            data = fresh();
            window.dispatchEvent(new CustomEvent('cf:store-changed', { detail: { key } }));
        },
    };
}
