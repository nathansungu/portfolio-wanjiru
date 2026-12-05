import type { LucideIcon } from 'lucide-react';
import {
    BookOpen,
    Briefcase,
    CalendarClock,
    CalendarDays,
    CalendarPlus,
    ClipboardList,
    Inbox,
    Info,
    LayoutDashboard,
    Mail,
    Megaphone,
    MessageSquareQuote,
    Newspaper,
    Palette,
    Receipt,
    ShieldCheck,
    ShoppingCart,
    Store,
    UserCog,
    UserRound,
} from 'lucide-react';
import { about, book, contact } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { edit as aboutEdit } from '@/routes/admin/about';
import { index as adminAppointments } from '@/routes/admin/appointments';
import { edit as availabilityEdit } from '@/routes/admin/availability';
import { index as booksIndex } from '@/routes/admin/books';
import { index as adminOrders } from '@/routes/admin/orders';
import { index as postsIndex } from '@/routes/admin/posts';
import { index as promotionsIndex } from '@/routes/admin/promotions';
import { index as adminRequests } from '@/routes/admin/requests';
import { index as adminServices } from '@/routes/admin/services';
import { index as testimonialsIndex } from '@/routes/admin/testimonials';
import { edit as appearanceEdit } from '@/routes/appearance';
import { index as blogIndex } from '@/routes/blog';
import { dashboard as portalDashboard } from '@/routes/portal';
import { index as portalAppointments } from '@/routes/portal/appointments';
import { index as cartIndex } from '@/routes/portal/cart';
import { index as libraryIndex } from '@/routes/portal/library';
import { index as portalOrders } from '@/routes/portal/orders';
import { index as portalRequests } from '@/routes/portal/requests';
import { index as portalShop } from '@/routes/portal/shop';
import { edit as profileEdit } from '@/routes/profile';
import { edit as securityEdit } from '@/routes/security';
import { index as servicesIndex } from '@/routes/services';

export type NavLink = {
    title: string;
    href: string;
    icon: LucideIcon;
    /** Active only on this exact path (overview pages), not on sub-paths. */
    exact?: boolean;
    /** Show the cart count next to the link. */
    cart?: boolean;
};

export type NavGroup = { heading?: string; links: NavLink[] };

const account: NavGroup = {
    heading: 'Account',
    links: [
        { title: 'Profile', href: profileEdit().url, icon: UserCog },
        { title: 'Security', href: securityEdit().url, icon: ShieldCheck },
        { title: 'Appearance', href: appearanceEdit().url, icon: Palette },
    ],
};

/**
 * The sidebar for every signed-in page, chosen by role (never by which page is
 * open). Add a new section to the matching list here.
 */
export function signedInNav(role: string): NavGroup[] {
    if (role === 'owner') {
        return [
            {
                links: [
                    {
                        title: 'Overview',
                        href: adminDashboard().url,
                        icon: LayoutDashboard,
                        exact: true,
                    },
                    {
                        title: 'Requests',
                        href: adminRequests().url,
                        icon: Inbox,
                    },
                    {
                        title: 'Services',
                        href: adminServices().url,
                        icon: Briefcase,
                    },
                    {
                        title: 'Appointments',
                        href: adminAppointments().url,
                        icon: CalendarDays,
                    },
                    { title: 'Books', href: booksIndex().url, icon: BookOpen },
                    { title: 'Orders', href: adminOrders().url, icon: Receipt },
                    {
                        title: 'Promotions',
                        href: promotionsIndex().url,
                        icon: Megaphone,
                    },
                    { title: 'Blog', href: postsIndex().url, icon: Newspaper },
                    {
                        title: 'About page',
                        href: aboutEdit().url,
                        icon: UserRound,
                    },
                    {
                        title: 'Testimonials',
                        href: testimonialsIndex().url,
                        icon: MessageSquareQuote,
                    },
                    {
                        title: 'Availability',
                        href: availabilityEdit().url,
                        icon: CalendarClock,
                    },
                ],
            },
            account,
        ];
    }

    return [
        {
            links: [
                {
                    title: 'Overview',
                    href: portalDashboard().url,
                    icon: LayoutDashboard,
                    exact: true,
                },
                { title: 'Shop', href: portalShop().url, icon: Store },
                { title: 'My orders', href: portalOrders().url, icon: Receipt },
                {
                    title: 'My library',
                    href: libraryIndex().url,
                    icon: BookOpen,
                },
                {
                    title: 'My requests',
                    href: portalRequests().url,
                    icon: ClipboardList,
                },
                {
                    title: 'My appointments',
                    href: portalAppointments().url,
                    icon: CalendarDays,
                },
                {
                    title: 'Cart',
                    href: cartIndex().url,
                    icon: ShoppingCart,
                    cart: true,
                },
            ],
        },
        {
            heading: 'Explore',
            links: [
                {
                    title: 'Services',
                    href: servicesIndex().url,
                    icon: Briefcase,
                },
                { title: 'Insights', href: blogIndex().url, icon: Newspaper },
                { title: 'About', href: about().url, icon: Info },
                { title: 'Contact', href: contact().url, icon: Mail },
                {
                    title: 'Book a consultation',
                    href: book().url,
                    icon: CalendarPlus,
                },
            ],
        },
        account,
    ];
}
