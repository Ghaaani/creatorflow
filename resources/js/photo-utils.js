/**
 * Photo helpers shared by the creation wizard and the product form.
 * Photos are read and downscaled in the browser; nothing is uploaded.
 */
export const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/** Returns an error key ('photo_type' | 'photo_size') or null. */
export function checkFile(file, maxBytes) {
    if (!ACCEPTED_TYPES.includes(file.type)) return 'photo_type';
    if (file.size > maxBytes) return 'photo_size';
    return null;
}

/** Downscale to `edge` px on the longest side and re-encode as JPEG (strips metadata). */
export async function downscale(file, edge, quality = 0.85) {
    const url = URL.createObjectURL(file);
    try {
        const img = new Image();
        img.src = url;
        await img.decode();
        const s = Math.min(1, edge / Math.max(img.naturalWidth, img.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(img.naturalWidth * s);
        canvas.height = Math.round(img.naturalHeight * s);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL('image/jpeg', quality);
    } finally {
        URL.revokeObjectURL(url);
    }
}

export const newId = (prefix = 'p') => `${prefix}${Date.now().toString(36)}${Math.random().toString(36).slice(2, 7)}`;

/** Only same-origin URLs or local JPEG/PNG/WebP data URLs are accepted as image sources. */
export function isSafeImageSrc(src) {
    if (typeof src !== 'string') return false;
    if (/^data:image\/(jpeg|png|webp);base64,/.test(src)) return true;
    try { return new URL(src, location.href).origin === location.origin; } catch { return false; }
}
