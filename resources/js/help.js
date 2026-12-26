/** Help and support prototype. FAQ lives in translated Blade markup; nothing is sent to a server. */
export function normalizeSearch(value) {
    return String(value || '').normalize('NFKD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase().trim();
}
export function filterHelpItems(items, query, category) {
    const needle = normalizeSearch(query);
    return items.filter((item) => (category === 'all' || item.category === category) && normalizeSearch(item.text).includes(needle));
}
export function buildSupportDraft(topic, subject, message) {
    return `${topic}\n${subject.trim()}\n\n${message.trim()}`;
}
export function initHelp(root) {
    const search = root.querySelector('[data-help-search]');
    const filters = [...root.querySelectorAll('[data-help-category]')];
    const entries = [...root.querySelectorAll('[data-help-item]')];
    const count = root.querySelector('[data-help-count]');
    const empty = root.querySelector('[data-help-empty]');
    let category = 'all';
    const update = () => {
        const matches = new Set(filterHelpItems(entries.map((element) => ({ element, text: element.textContent, category: element.dataset.category })), search.value, category).map((x) => x.element));
        entries.forEach((element) => { element.hidden = !matches.has(element); if (element.hidden) element.open = false; });
        count.textContent = String(matches.size);
        empty.hidden = matches.size !== 0;
        filters.forEach((button) => {
            const active = button.dataset.helpCategory === category;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', String(active));
        });
    };
    search.addEventListener('input', update);
    filters.forEach((button) => button.addEventListener('click', () => { category = button.dataset.helpCategory; update(); }));
    root.querySelector('[data-help-clear]').addEventListener('click', () => { search.value = ''; category = 'all'; update(); search.focus(); });
    update();

    const form = root.querySelector('[data-help-form]');
    const state = root.querySelector('[data-help-copy-state]');
    const fallback = root.querySelector('[data-help-fallback]');
    const draft = root.querySelector('[data-help-draft]');
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const subject = form.elements.namedItem('subject');
        const message = form.elements.namedItem('message');
        if (!subject.value.trim() || message.value.trim().length < 10) {
            state.textContent = root.dataset.required;
            state.hidden = false;
            (subject.value.trim() ? message : subject).focus();
            return;
        }
        const topic = form.elements.namedItem('topic');
        const option = topic.options[topic.selectedIndex];
        const content = buildSupportDraft(option.textContent, subject.value, message.value);
        try {
            if (!navigator.clipboard?.writeText) throw new Error('Clipboard unavailable');
            await navigator.clipboard.writeText(content);
            state.textContent = root.dataset.copied;
            state.hidden = false;
            fallback.hidden = true;
        } catch (_) {
            draft.value = content;
            fallback.hidden = false;
            state.textContent = root.dataset.failed;
            state.hidden = false;
            draft.focus();
            draft.select();
        }
    });
}
