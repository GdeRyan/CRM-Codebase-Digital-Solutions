/**
 * Util template dan tautan WhatsApp.
 */

/**
 * Normalisasi nomor telepon Indonesia ke format internasional tanpa tanda plus.
 */
export function normalizeWhatsAppPhone(phone) {
    let digits = String(phone || '').replace(/\D+/g, '');

    if (digits.startsWith('0')) {
        digits = `62${digits.slice(1)}`;
    } else if (digits.startsWith('8')) {
        digits = `62${digits}`;
    }

    return digits;
}

/**
 * Buat tautan wa.me dengan pesan yang sudah di-encode.
 */
export function buildWhatsAppUrl(phone, message) {
    const normalized = normalizeWhatsAppPhone(phone);

    if (!normalized) {
        return null;
    }

    const text = encodeURIComponent(String(message || '').trim());

    return text ? `https://wa.me/${normalized}?text=${text}` : `https://wa.me/${normalized}`;
}

/**
 * Ganti placeholder {nama} pada template dengan nilai dari konteks.
 */
export function renderWhatsAppMessage(template, context = {}) {
    return String(template || '')
        .replace(/\{(\w+)\}/g, (match, key) => {
            const value = context[key];

            return value === null || value === undefined ? '' : String(value);
        })
        .replace(/[ \t]{2,}/g, ' ')
        .trim();
}
