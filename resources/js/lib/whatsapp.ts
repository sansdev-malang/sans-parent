export interface HelpdeskContactItem {
    id: number;
    name: string;
    category: string;
    unit: string;
    whatsapp: string;
    whatsapp_url?: string | null;
    service_hours?: string | null;
    description?: string | null;
    show_on_login: boolean;
    is_active: boolean;
    order: number;
}

/**
 * Normalisasi nomor HP/WA Indonesia ke format digit 62... untuk wa.me.
 */
export function formatWhatsappDigits(phone?: string | null): string | null {
    if (!phone) return null;
    const digits = phone.replace(/[^0-9]/g, '');
    if (!digits) return null;
    if (digits.startsWith('0')) {
        return '62' + digits.slice(1);
    }
    if (digits.startsWith('8')) {
        return '62' + digits;
    }
    return digits;
}

/**
 * Bangun URL WhatsApp Chat dari nomor HP/WA.
 */
export function buildWhatsappUrl(
    phone?: string | null,
    message?: string,
): string | null {
    const digits = formatWhatsappDigits(phone);
    if (!digits) return null;
    const base = `https://wa.me/${digits}`;
    return message ? `${base}?text=${encodeURIComponent(message)}` : base;
}
