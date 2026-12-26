/**
 * CreatorFlow — applies the saved account settings on every workspace page:
 * display preferences on <html> and the name / initials / colour in the
 * account menu and greetings. Text is always inserted with textContent.
 */
import { workspace } from './workspace.js';
import { applyPrefs } from './account-store.js';
import { initialsOf } from './brand.js';

const firstName = (name) => String(name || '').trim().split(/\s+/)[0] || '';

export function applyAccount(account) {
    applyPrefs(account.prefs);
    document.querySelectorAll('[data-account-name]').forEach((el) => { el.textContent = account.display_name; });
    document.querySelectorAll('[data-account-first]').forEach((el) => { el.textContent = firstName(account.display_name); });
    document.querySelectorAll('[data-account-initials]').forEach((el) => {
        el.textContent = initialsOf(account.display_name);
        el.style.background = account.avatar_color;
    });
}

export function initAccountPrefs() {
    const ws = workspace();
    if (!ws?.account) return;
    const sync = () => { const a = ws.account.get(); if (a) applyAccount(a); else applyPrefs(null); };
    sync();
    window.addEventListener('cf:store-changed', (e) => { if (e.detail?.key === ws.cfg.accountStore.key) sync(); });
}
