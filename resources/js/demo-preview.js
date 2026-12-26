/**
 * CreatorFlow — Phase 2 demo preview helpers.
 *
 * Fills server-rendered design templates (data-cfd hooks) with the user's
 * own wizard data, entirely in the browser. Nothing here is AI-generated:
 * the headline is the product name, the short text is the user's
 * description, and CTA/tag fall back to neutral per-language defaults.
 */

export const DRAFT_KEY = 'cf.wizard.draft.v1';
export const RESULT_KEY = 'cf.wizard.result.v1';

export const storage = {
    get(key) {
        try { return JSON.parse(sessionStorage.getItem(key) || 'null'); } catch { return null; }
    },
    set(key, value) {
        // Throws on quota errors so callers can degrade (e.g. drop extra photos).
        sessionStorage.setItem(key, JSON.stringify(value));
    },
    remove(key) {
        try { sessionStorage.removeItem(key); } catch { /* ignore */ }
    },
};

export function readConfig(id = 'cf-wizard-config') {
    const el = document.getElementById(id);
    if (!el) return null;
    try { return JSON.parse(el.textContent); } catch { return null; }
}

export function parsePrice(value) {
    if (value === null || value === undefined) return null;
    const clean = String(value).replace(/[\s  ]/g, '').replace(',', '.');
    if (clean === '') return null;
    return /^\d+(\.\d{1,2})?$/.test(clean) ? Number(clean) : NaN;
}

export function formatAmount(n, lang) {
    if (n === null || n === undefined || Number.isNaN(n)) return '';
    const [int, dec] = (Math.round(n * 100) / 100).toFixed(Number.isInteger(n) ? 0 : 2).split('.');
    const grouped = int.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    return dec ? grouped + (lang === 'fr' ? ',' : '.') + dec : grouped;
}

function scale(len, tiers) {
    for (const [max, s] of tiers) if (len <= max) return s;
    return tiers[tiers.length - 1][1];
}
// Same tiers as resources/views/components/design.blade.php
const headlineScale = (len) => scale(len, [[16, 1], [24, 0.9], [32, 0.78], [44, 0.68], [Infinity, 0.58]]);
const priceScale = (len) => scale(len, [[4, 1], [7, 0.82], [Infinity, 0.62]]);

export function primaryPhoto(state) {
    const photos = state?.product?.photos || [];
    return photos.find((p) => p.id === state.product.primary) || photos[0] || null;
}

/** Build the view-model for one proposal (index 0..2) from wizard state. */
export function buildModel(state, config, index = 0) {
    const cat = config.categories[state.category];
    const lang = state.prefs.language;
    const lc = config.contentLanguages[lang];
    const arabic = lc.script === 'arab';
    const copy = config.copy[lang];
    const objective = state.prefs.objective;
    const p = state.product;
    const price = parsePrice(p.price);
    const promo = parsePrice(p.promo_price);
    const hasPromo = price && promo && promo < price;
    const amount = hasPromo ? promo : price;
    const currency = config.currencies[p.currency || 'MAD'][lang];
    // Branding: the post's brand snapshot (business profile + per-post choices), or the
    // fictional example business of the category when no profile exists.
    const brand = state.brand || null;
    const city = brand ? brand.city : (arabic ? cat.city.ar : (cat.city[lang] || cat.city.fr));
    const business = brand ? brand.business : (arabic ? cat.business.ar : cat.business.latin);
    const layout = cat.layouts[index];
    const photo = primaryPhoto(state);

    return {
        layout: layout.layout,
        direction: state.prefs.style && state.prefs.style !== 'auto' ? state.prefs.style : layout.direction,
        format: state.prefs.format,
        lang,
        htmlLang: lc.html_lang,
        dir: lc.dir,
        palette: brand ? brand.palette : cat.palette,
        business,
        initials: brand ? brand.initials : (arabic ? cat.initials.ar : cat.initials.latin),
        logo: brand?.logo || '',
        onPrimary: brand?.palette?.onPrimary || '',
        contact: brand ? brand.contact : `${cat.phone}  ·  ${cat.instagram}`,
        product: p.name.trim(),
        headline: p.name.trim(),
        sub: (p.description || '').trim(),
        tag: (p.offer || '').trim() || copy.tag[objective],
        kicker: city ? `${business} · ${city}` : business,
        cta: (p.cta || '').trim() || copy.cta[objective],
        priceAmount: amount ? formatAmount(amount, lang) : '',
        priceOld: hasPromo ? formatAmount(price, lang) : '',
        priceCurrency: currency,
        image: photo ? photo.src : cat.image,
        isDemoImage: !photo,
        hashtags: [`#${business.replace(/[\s'’.]+/g, '_')}`, ...(city ? [`#${city.replace(/\s+/g, '_')}`] : [])],
        copy,
    };
}

function setText(root, key, value) {
    root.querySelectorAll(`[data-cfd="${key}"]`).forEach((el) => {
        el.textContent = value || '';
        el.hidden = !value;
    });
}

/** Apply a model to a rendered `.cfd-wrap` (or an element containing one). */
export function hydrateDesign(container, m) {
    const wrap = container.classList?.contains('cfd-wrap') ? container : container.querySelector('.cfd-wrap');
    if (!wrap) return;
    const art = wrap.querySelector('.cfd');
    wrap.dataset.format = m.format;
    art.lang = m.htmlLang;
    art.dir = m.dir;
    art.classList.remove(`cfd--${art.dataset.direction}`);
    art.classList.add(`cfd--${m.direction}`);
    art.dataset.direction = m.direction;
    art.style.setProperty('--c-primary', m.palette.primary);
    art.style.setProperty('--c-accent', m.palette.accent);
    art.style.setProperty('--c-bg', m.palette.bg);
    art.style.setProperty('--c-ink', m.palette.ink);
    // Readable text on the primary colour (computed from contrast when a brand is used).
    art.style.setProperty('--c-on-primary', m.onPrimary || m.palette.onPrimary || '#FFFFFF');
    const plainHeadline = String(m.headline || '').replace(/<\/?b>/g, '');
    art.style.setProperty('--hs', headlineScale([...plainHeadline].length));
    art.style.setProperty('--ps', priceScale([...m.priceAmount].length));
    art.setAttribute('aria-label', plainHeadline);

    setText(art, 'headline', plainHeadline);
    // Saved designs may emphasise words with <b> (and nothing else): escape everything, then restore <b>.
    if (/<b>/.test(m.headline || '')) {
        const safe = String(m.headline).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))
            .replace(/&lt;b&gt;/g, '<b>').replace(/&lt;\/b&gt;/g, '</b>');
        art.querySelectorAll('[data-cfd="headline"]').forEach((el) => { el.innerHTML = safe; });
    }
    setText(art, 'sub', m.sub);
    setText(art, 'tag', m.tag);
    setText(art, 'kicker', m.kicker);
    setText(art, 'cta', m.cta);
    setText(art, 'business', m.business);
    setText(art, 'initials', m.initials);
    // Logo (data URL from the business profile) replaces the initials in the brand mark.
    if (m.logo && /^data:image\/(png|jpeg|webp);base64,/.test(m.logo)) {
        art.querySelectorAll('[data-cfd="initials"]').forEach((el) => {
            const img = document.createElement('img');
            img.src = m.logo;
            img.alt = '';
            el.replaceChildren(img);
            el.classList.add('has-logo');
            el.hidden = false;
        });
    } else {
        art.querySelectorAll('[data-cfd="initials"]').forEach((el) => el.classList.remove('has-logo'));
    }
    setText(art, 'product', m.product);
    setText(art, 'contact', m.contact);
    setText(art, 'price-amount', m.priceAmount);
    setText(art, 'price-old', m.priceOld);
    setText(art, 'price-currency', m.priceCurrency);
    setText(art, 'price-prefix', m.pricePrefix || '');
    art.querySelectorAll('[data-cfd="price-suffix"]').forEach((el) => el.remove());
    const hasPrice = Boolean(m.priceAmount);
    art.querySelectorAll('[data-cfd="price"], [data-cfd-price-box]').forEach((el) => { el.hidden = !hasPrice; });
    art.querySelectorAll('[data-cfd="image"]').forEach((img) => { if (img.getAttribute('src') !== m.image) img.src = m.image; });

    // Split layout: when there is no tag, the headline takes the free space.
    const splitHeadline = art.matches('.cfd-l-split') && art.querySelector('[data-cfd="headline"]');
    if (splitHeadline) splitHeadline.style.marginTop = m.tag ? '' : 'auto';
}

/** Example caption assembled only from the user's information (demo). */
export function demoCaption(m, index) {
    const lines = [];
    if (index === 1 && m.tag) lines.push(`${m.tag} · ${m.headline}`); else lines.push(m.headline);
    if (m.sub && index !== 2) lines.push(m.sub);
    if (m.priceAmount) {
        let line = m.copy.price_line.replace(':price', `${m.priceAmount} ${m.priceCurrency}`);
        if (m.priceOld) line += ` (${m.copy.instead_of.replace(':price', `${m.priceOld} ${m.priceCurrency}`)})`;
        lines.push(line);
    }
    lines.push(`👉 ${m.cta}`);
    return lines.join('\n');
}
