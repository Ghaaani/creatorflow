// Phase 2: contact message preparation only. No server submission or persistence.
const form = document.getElementById('cf-public-contact-form');
if (form) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const status = form.querySelector('.cf-public-form-status');
        const data = new FormData(form);
        const name = String(data.get('name') || '').trim();
        const email = String(data.get('email') || '').trim();
        const subject = String(data.get('subject') || '').trim();
        const message = String(data.get('message') || '').trim();
        const show = (text) => { status.textContent = text; status.hidden = false; };
        if (!name || !subject || !message || !form.checkValidity()) {
            show(form.dataset.required);
            form.querySelector(':invalid')?.focus();
            return;
        }
        const text = [`Name: ${name}`, email ? `Email: ${email}` : null, `Subject: ${subject}`, '', message].filter(x => x !== null).join('\n');
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(text);
            } else {
                const temp = document.createElement('textarea');
                temp.value = text; document.body.appendChild(temp); temp.select();
                if (!document.execCommand('copy')) throw new Error('Copy failed');
                temp.remove();
            }
            show(form.dataset.success);
        } catch {
            show(form.dataset.fail);
            let fallback = form.querySelector('#cf-contact-copy-fallback');
            if (!fallback) {
                fallback = document.createElement('textarea');
                fallback.id = 'cf-contact-copy-fallback';
                fallback.className = 'form-control mt-2';
                fallback.readOnly = true;
                fallback.setAttribute('aria-label', form.querySelector('label[for="contact-field-3"]')?.textContent || 'Message');
                status.after(fallback);
            }
            fallback.value = text;
            fallback.focus();
            fallback.select();
        }
    });
}
