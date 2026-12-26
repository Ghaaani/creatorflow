/**
 * Results page, Phase 2: when opened from the wizard (?source=wizard), fill
 * the three server-rendered proposals with the browser-side draft.
 * Clearly bannered as a demo; no AI text, nothing sent to the server.
 */
import { DRAFT_KEY, storage, readConfig, buildModel, hydrateDesign, demoCaption } from './demo-preview.js';

export function applyWizardResults() {
    const cfg = readConfig();
    const state = storage.get(DRAFT_KEY);
    const banner = (k) => document.querySelector(`[data-wizard-banner="${k}"]`);
    if (!cfg || !state?.product?.name?.trim() || !cfg.categories[state.category]) {
        banner('empty').hidden = false;
        return;
    }
    banner('demo').hidden = false;
    const t = cfg.i18n;

    document.querySelectorAll('.cf-proposal').forEach((card, i) => {
        const m = buildModel(state, cfg, i);
        hydrateDesign(card.querySelector('.cf-post-frame'), m);

        const styleName = t.styles[m.direction] || m.direction;
        card.querySelector('.cf-proposal-name').textContent = styleName;
        card.dataset.name = `${card.dataset.name.split('·')[0].trim()} · ${styleName}`;

        const caption = demoCaption(m, i);
        const body = card.querySelector('.cf-caption-body');
        body.lang = m.htmlLang;
        body.dir = m.dir;
        body.textContent = `${caption}\n`;
        const tags = document.createElement('span');
        tags.className = 'cf-hashtags d-block';
        tags.textContent = m.hashtags.join(' ');
        body.append(tags);
        const note = document.createElement('span');
        note.className = 'd-block small text-muted mt-2';
        note.lang = document.documentElement.lang;
        note.dir = document.documentElement.dir;
        note.textContent = t.captionNote;
        body.append(note);

        const cta = card.querySelector('.cf-caption-cta span[lang]');
        if (cta) { cta.textContent = m.cta; cta.lang = m.htmlLang; cta.dir = m.dir; }

        card.dataset.text = JSON.stringify({ headline: m.headline, sub: m.sub, cta: m.cta, caption, hashtags: m.hashtags.join(' '), dir: m.dir });
    });

    const chips = document.querySelector('[data-brief-chips]');
    if (chips) {
        const chip = (text, cls = '', icon = '') => {
            const c = document.createElement('span');
            c.className = `cf-chip ${cls}`.trim();
            if (icon) c.innerHTML = `<i class="bi ${icon}"></i> `;
            c.append(text);
            return c;
        };
        const name = chip(state.product.name.trim(), 'chip-navy', 'bi-box-seam');
        name.dir = 'auto';
        chips.replaceChildren(
            name,
            chip(t.categories[state.category]),
            chip(t.objectives[state.prefs.objective]),
            chip(t.formats[state.prefs.format]),
            chip(t.languages[state.prefs.language], 'chip-blue', 'bi-translate'),
            chip(t.styles[state.prefs.style]),
        );
    }
}
