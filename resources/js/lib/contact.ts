import { usePage } from '@inertiajs/react';
import { site } from '@/lib/site';

type OwnerContact = { phone: string; phoneHref: string; whatsapp: string };

/** Opening hours used for the "replies" hint: Mon–Fri, 09:00–17:00 Nairobi time. */
export function isOpenNow(now = new Date()): boolean {
    const parts = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Africa/Nairobi',
        weekday: 'short',
        hour: 'numeric',
        hourCycle: 'h23',
    }).formatToParts(now);
    const day = parts.find((p) => p.type === 'weekday')?.value ?? '';
    const hour = Number(parts.find((p) => p.type === 'hour')?.value ?? 0);

    return !['Sat', 'Sun'].includes(day) && hour >= 9 && hour < 17;
}

const greeting =
    "Hi Wanjiru, I found you on your website and I'd like to ask about ";

/**
 * Public phone and WhatsApp: the owner's own number (Settings → Profile) when set,
 * otherwise the sample values in lib/site.ts.
 */
export function useContact() {
    const owner = usePage().props.contact as OwnerContact | null;
    const phone = owner?.phone ?? site.phone;
    const phoneHref = owner?.phoneHref ?? site.phoneHref;
    const whatsappBase = owner?.whatsapp ?? site.whatsapp;

    return {
        ...site,
        phone,
        phoneHref,
        whatsapp: `${whatsappBase}?text=${encodeURIComponent(greeting)}`,
        replyHint: isOpenNow()
            ? 'Usually replies within a few hours'
            : 'Replies next working day',
    };
}
