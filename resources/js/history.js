/**
 * CreatorFlow — History (Phase 2 interactive prototype).
 *
 * Timeline of the demo activity log, newest first, grouped by day. Links are
 * offered only while the target still exists in the demo stores; removed
 * targets keep their recorded name with a "since deleted" label.
 */
import { workspace, esc, fmt, formatDate, formatTime } from './workspace.js';
import { ACTIVITY_GROUPS } from './activity-store.js';

const $ = (s, r = document) => r.querySelector(s);
const ICONS = {
    product_created: 'bi-plus-circle', product_updated: 'bi-pencil', product_duplicated: 'bi-copy', product_deleted: 'bi-trash3',
    brief_created: 'bi-card-text', brief_updated: 'bi-pencil-square', proposal_selected: 'bi-hand-index-thumb',
    profile_saved: 'bi-shop', profile_deleted: 'bi-shop-window',
    creation_saved: 'bi-bookmark-check', creation_updated: 'bi-arrow-repeat', creation_duplicated: 'bi-copy', creation_deleted: 'bi-trash3', creation_status: 'bi-flag',
};

export function initHistory(root) {
    const ws = workspace();
    const L = ws.labels;
    const H = JSON.parse(root.dataset.labels);
    const timeline = $('[data-timeline]', root);
    const state = { type: '', date: 'all' };
    const params = new URLSearchParams(location.search);
    if (params.get('type')) state.type = params.get('type');
    if (['all', 'today', '7d', '30d'].includes(params.get('date'))) state.date = params.get('date');

    root.querySelectorAll('[data-filter]').forEach((el) => {
        el.value = state[el.dataset.filter];
        if (el.value !== state[el.dataset.filter]) { state[el.dataset.filter] = el.dataset.filter === 'date' ? 'all' : ''; el.value = state[el.dataset.filter]; }
        el.addEventListener('change', () => { state[el.dataset.filter] = el.value; render(); });
    });

    const startOfDay = (d) => { const x = new Date(d); x.setHours(0, 0, 0, 0); return x; };

    function filtered() {
        const now = new Date();
        const from = state.date === 'today' ? startOfDay(now)
            : state.date === '7d' ? new Date(now - 7 * 864e5)
                : state.date === '30d' ? new Date(now - 30 * 864e5) : null;
        const types = state.type.startsWith('group:') ? ACTIVITY_GROUPS[state.type.slice(6)] || [] : (state.type ? [state.type] : null);
        return ws.activity.all().filter((e) => (!types || types.includes(e.type)) && (!from || new Date(e.at) >= from));
    }

    function dayLabel(iso) {
        const d = startOfDay(iso).getTime();
        const today = startOfDay(new Date()).getTime();
        if (d === today) return H.today;
        if (d === today - 864e5) return H.yesterday;
        return formatDate(iso);
    }

    function target(e) {
        const t = e.target;
        if (t.kind === 'business') {
            return e.type === 'profile_saved' && ws.business.get() ? `<a class="btn btn-ghost btn-sm flex-none" href="${esc(ws.cfg.urls.business)}">${esc(H.open)} <i class="bi bi-arrow-right bi-flip"></i></a>` : '';
        }
        if (!t.id || t.kind === 'draft') return '';
        const exists = t.kind === 'product' ? ws.products.get(t.id) : ws.creations.get(t.id);
        const deletedType = e.type === 'product_deleted' || e.type === 'creation_deleted';
        if (exists && !deletedType) {
            return `<a class="btn btn-ghost btn-sm flex-none" href="${esc(ws.url(t.kind === 'product' ? 'product' : 'creation', t.id))}">${esc(H.open)} <i class="bi bi-arrow-right bi-flip"></i></a>`;
        }
        return exists ? '' : `<span class="cf-chip flex-none">${esc(H.removed)}</span>`;
    }

    function item(e) {
        const type = L.activity[e.type];
        const desc = fmt(type.d, {
            name: e.target.name,
            letter: H.letters[e.meta.proposal ?? 0],
            status: L.statuses[e.meta.status] || '',
        });
        return `<li class="cf-hist-item" data-activity-type="${esc(e.type)}">
            <span class="cf-hist-ico cf-hist-${esc(e.type.split('_')[0])}" aria-hidden="true"><i class="bi ${ICONS[e.type]}"></i></span>
            <div class="cf-hist-main min-w-0">
                <div class="cf-hist-head"><strong>${esc(type.t)}</strong><time datetime="${esc(e.at)}" title="${esc(formatDate(e.at, true))}">${esc(formatTime(e.at))}</time></div>
                <p class="cf-hist-desc" dir="auto">${esc(desc)}</p>
            </div>
            ${target(e)}
        </li>`;
    }

    function render() {
        const all = ws.activity.all();
        const items = filtered();
        const groups = [];
        for (const e of items) {
            const label = dayLabel(e.at);
            const last = groups[groups.length - 1];
            if (last && last.label === label) last.items.push(e); else groups.push({ label, items: [e] });
        }
        timeline.innerHTML = groups.map((g) => `<section class="cf-hist-day"><h2 class="cf-hist-dayname">${esc(g.label)}</h2><ol class="cf-hist-list">${g.items.map(item).join('')}</ol></section>`).join('');
        $('[data-count]', root).textContent = all.length ? fmt(H.count, { n: items.length }) : '';
        $('[data-empty="none"]', root).hidden = all.length > 0;
        $('[data-empty="results"]', root).hidden = !(all.length && !items.length);
        $('[data-toolbar]', root).hidden = all.length === 0;
        $('[data-action="clear-history"]', root).hidden = all.length === 0;
        const u = new URL(location.href);
        state.type ? u.searchParams.set('type', state.type) : u.searchParams.delete('type');
        state.date !== 'all' ? u.searchParams.set('date', state.date) : u.searchParams.delete('date');
        history.replaceState(null, '', u);
    }

    root.addEventListener('click', (e) => {
        const action = e.target.closest('[data-action]')?.dataset.action;
        if (action === 'clear-filters') {
            state.type = ''; state.date = 'all';
            root.querySelectorAll('[data-filter]').forEach((el) => { el.value = state[el.dataset.filter]; });
            render();
        }
        if (action === 'clear-history') {
            const el = document.getElementById('cf-history-clear');
            const modal = window.bootstrap.Modal.getOrCreateInstance(el);
            el.querySelector('[data-confirm-ok]').onclick = () => { ws.activity.clear(); modal.hide(); render(); ws.toast(H.cleared); };
            modal.show();
        }
    });

    render();
}
