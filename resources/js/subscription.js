/** CreatorFlow Phase 2 — subscription prototype. No credit or payment state is mutated. */
export function initSubscription(root) {
    const select = root.querySelector('[data-movement-filter]');
    const entries = [...root.querySelectorAll('[data-movement]')];
    const empty = root.querySelector('[data-ledger-empty]');
    const renderFilter = () => {
        const filter = select.value;
        let shown = 0;
        for (const item of entries) {
            const display = filter === 'all' || item.dataset.movement === filter;
            item.hidden = !display;
            if (display) shown++;
        }
        empty.hidden = shown > 0;
    };
    select?.addEventListener('change', renderFilter);
    renderFilter();

    const feedback = root.querySelector('#cf-bill-plan-feedback');
    const name = feedback.querySelector('[data-plan-name]');
    const buttons = [...root.querySelectorAll('[data-plan-preview]')];
    buttons.forEach((button) => button.addEventListener('click', () => {
        const card = button.closest('[data-plan-card]');
        root.querySelectorAll('[data-plan-card]').forEach((node) => node.classList.toggle('is-previewed', node === card));
        buttons.forEach((b) => b.setAttribute('aria-expanded', String(b === button)));
        name.textContent = card.querySelector('h3').textContent;
        feedback.hidden = false;
        feedback.scrollIntoView({ block: 'nearest', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
    }));
    feedback.querySelector('[data-close-preview]').addEventListener('click', () => {
        feedback.hidden = true;
        buttons.forEach((b) => b.setAttribute('aria-expanded', 'false'));
        root.querySelectorAll('[data-plan-card]').forEach((node) => node.classList.remove('is-previewed'));
    });
}
