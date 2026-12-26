/**
 * Results page (Phase 2): selecting a proposal and saving it as a creation.
 *
 * - Showing proposals saves nothing. Only "Save creation" writes to the demo
 *   creations store (this tab only, never the server).
 * - The saved record is a snapshot: the brief plus the exact design data of
 *   the chosen proposal (from the wizard draft, or from the server's example
 *   records), so My creations re-renders the same design later.
 * - When the draft was opened from an existing creation ("Edit the brief"),
 *   the user chooses between updating THAT creation or saving a new one.
 * - Download stays a labelled demo action.
 */
import { workspace, fmt } from './workspace.js';
import { storage, DRAFT_KEY, readConfig, buildModel, demoCaption } from './demo-preview.js';
import { designFromModel, StorageFullError } from './creation-store.js';

const SAVED_KEY = 'cf.results.saved.v1';
const LAST_SELECT_KEY = 'cf.results.selected.v1';

export function initResultsSave() {
    const ws = workspace();
    const bar = document.getElementById('cf-results-bar');
    if (!ws || !bar) return;
    const S = ws.labels.save;
    const T = ws.labels.creationToasts;
    const $ = (s) => bar.querySelector(s);

    const serverRecords = readConfig('cf-results-records') || [];
    const fromWizard = Boolean(document.querySelector('[data-wizard-results]'));
    const draft = fromWizard ? storage.get(DRAFT_KEY) : null;
    const wcfg = fromWizard ? readConfig('cf-wizard-config') : null;
    const useDraft = Boolean(draft?.product?.name?.trim() && wcfg?.categories?.[draft.category]);
    const context = useDraft ? `w-${draft.generatedAt || 0}` : `x-${new URLSearchParams(location.search).get('demo') || 'perfume'}-${new URLSearchParams(location.search).get('format') || ''}`;
    let selected = null;

    const readMap = (k) => { try { return JSON.parse(sessionStorage.getItem(k) || '{}') || {}; } catch { return {}; } };
    const writeMap = (k, v) => { try { sessionStorage.setItem(k, JSON.stringify(v)); } catch { /* ignore */ } };
    const editing = () => (useDraft && draft.editing?.creationId ? ws.creations.get(draft.editing.creationId) : null);
    const titleOf = () => (useDraft ? draft.product.name.trim() : serverRecords[0]?.title || '');

    function recordFor(i) {
        if (useDraft) {
            const m = buildModel(draft, wcfg, i);
            const p = draft.product;
            return {
                title: p.name.trim(),
                status: 'selected',
                product_ref: p.saved_id ? { id: String(p.saved_id), name: p.saved_name || p.name } : null,
                brief: {
                    category: draft.category,
                    language: draft.prefs.language, objective: draft.prefs.objective, format: draft.prefs.format,
                    style: draft.prefs.style, instructions: draft.prefs.instructions,
                    tone: draft.prefs.tone || 'auto', brand_source: draft.brand?.source || 'example',
                    product: { name: p.name, description: p.description, price: p.price, promo_price: p.promo_price, currency: p.currency, offer: p.offer, cta: p.cta },
                },
                design: designFromModel(m),
                caption: demoCaption(m, i),
                hashtags: m.hashtags,
                proposal: i,
                source: 'wizard',
            };
        }
        return serverRecords[i] ? { ...serverRecords[i], status: 'selected' } : null;
    }

    function savedId(i) {
        const id = readMap(SAVED_KEY)[`${context}:${i}`];
        return id && ws.creations.get(id) ? id : null;
    }

    function refresh() {
        if (selected === null) return;
        const done = savedId(selected);
        const edit = editing();
        $('[data-action="save-creation"]').hidden = Boolean(done);
        $('[data-action="save-new"]').hidden = Boolean(done) || !edit;
        $('[data-save-label]').textContent = edit ? fmt(S.update, { name: edit.title.length > 24 ? `${edit.title.slice(0, 22)}…` : edit.title }) : S.save;
        const link = $('[data-saved-link]');
        link.hidden = !done;
        if (done) link.href = ws.url('creation', done);
    }

    function remember(i, id) {
        const map = readMap(SAVED_KEY);
        map[`${context}:${i}`] = id;
        writeMap(SAVED_KEY, map);
    }

    function save(asNew) {
        if (selected === null) return;
        const record = recordFor(selected);
        if (!record) return;
        const edit = asNew ? null : editing();
        try {
            if (edit) {
                const updated = ws.creations.update(edit.id, { ...record, status: edit.status === 'finalized' ? 'finalized' : 'selected' });
                if (!updated) return;
                ws.activity.log('creation_updated', { kind: 'creation', id: updated.id, name: updated.title }, { proposal: selected });
                remember(selected, updated.id);
                ws.toast(T.updated);
            } else {
                const created = ws.creations.save(record);
                if (!created) return;
                ws.activity.log('creation_saved', { kind: 'creation', id: created.id, name: created.title }, { proposal: selected });
                remember(selected, created.id);
                ws.toast(T.saved);
            }
        } catch (e) {
            ws.toast(e instanceof StorageFullError ? ws.labels.storageFull : String(e.message || e));
            return;
        }
        refresh();
        $('[data-saved-link]').focus();
    }

    document.addEventListener('cf:proposal-selected', (e) => {
        selected = e.detail.index;
        // History: one "proposal chosen" entry per distinct choice (no repeats for re-clicks).
        const key = `${context}:${selected}`;
        if (sessionStorage.getItem(LAST_SELECT_KEY) !== key) {
            const edit = editing();
            ws.activity.log('proposal_selected', edit ? { kind: 'creation', id: edit.id, name: titleOf() } : { kind: 'draft', id: null, name: titleOf() }, { proposal: selected });
            try { sessionStorage.setItem(LAST_SELECT_KEY, key); } catch { /* ignore */ }
        }
        refresh();
    });

    // A proposal may already be selected (URL pre-selection or a click before this module loaded).
    const pre = document.querySelector('.cf-proposal.is-selected');
    if (pre) { selected = Number(pre.dataset.index); refresh(); }

    $('[data-action="save-creation"]').addEventListener('click', () => save(false));
    $('[data-action="save-new"]').addEventListener('click', () => save(true));
}
