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
} as const;

export type PublicNavItem = { title: string; href: string };

/** Paths are plain strings until each page's route exists (step 2 onwards). */
export const publicNav: PublicNavItem[] = [
    { title: 'Home', href: '/' },
    { title: 'About', href: '/about' },
    { title: 'Expertise', href: '/expertise' },
    { title: 'Services', href: '/services' },
    { title: 'Shop', href: '/shop' },
    { title: 'Insights', href: '/blog' },
    { title: 'Contact', href: '/contact' },
];
