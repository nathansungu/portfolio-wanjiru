/**
 * Site-wide public details. Sample values — replace with the real ones.
 */
export const site = {
    name: 'Wanjiru Kamau, CPA(K)',
    shortName: 'Wanjiru Kamau',
    tagline: 'Audit, Tax and Advisory',
    icpak: 'ICPAK member no. 12345 (sample)',
    address: 'Delta Towers, Westlands, Nairobi',
    hours: 'Mon–Fri, 9:00–17:00 EAT',
    phone: '+254 700 000 000',
    phoneHref: 'tel:+254700000000',
    email: 'hello@wkamau.example',
    whatsapp: 'https://wa.me/254700000000',
    kraPin: 'KRA PIN P000000000X (sample)',
    replyTime: 'Messages are answered within one working day.',
} as const;

/** Who she works with, shown in the strip under the home hero. Sample list. */
export const sectors = [
    'SMEs',
    'SACCOs',
    'NGOs',
    'Schools',
    'Churches',
    'Family businesses',
    'Start-ups',
    'Professionals',
] as const;

export type PublicNavItem = { title: string; href: string };

/**
 * Only pages that exist are listed. Services, Shop and Blogs are appended
 * as their steps are built.
 */
export const publicNav: PublicNavItem[] = [
    { title: 'Home', href: '/' },
    { title: 'About', href: '/about' },
    { title: 'Expertise', href: '/expertise' },
    { title: 'Services', href: '/services' },
    { title: 'Blogs', href: '/blog' },
    { title: 'Contact', href: '/contact' },
];
