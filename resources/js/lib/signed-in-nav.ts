import type { LucideIcon } from 'lucide-react';
import {
    BookOpen,
    Briefcase,
    CalendarClock,
    CalendarDays,
    Inbox,
    LayoutDashboard,
    Megaphone,
    MessageSquareQuote,
    Newspaper,
    Receipt,
    Store,
    UserRound,
    Users,
} from 'lucide-react';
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
import { index as adminUsers } from '@/routes/admin/users';
import { index as blogIndex } from '@/routes/blog';
import { dashboard as portalDashboard } from '@/routes/portal';
import { index as portalAppointments } from '@/routes/portal/appointments';
import { index as cartIndex } from '@/routes/portal/cart';
import { index as libraryIndex } from '@/routes/portal/library';
import { index as portalOrders } from '@/routes/portal/orders';
import { index as portalRequests } from '@/routes/portal/requests';
import { index as portalShop } from '@/routes/portal/shop';
import { index as servicesIndex } from '@/routes/services';

export type NavLink = {
    title: string;
    href: string;
    icon: LucideIcon;
    /** Active only on this exact path (overview pages), not on sub-paths. */
    exact?: boolean;
    /** Other path prefixes that also mark this link active (e.g. tabs). */
    alsoActive?: string[];
    /** Key into the shared `ownerBadges` counts; shows a count when above zero. */
    badge?: OwnerBadgeKey;
};

/** Mirrors App\Support\OwnerBadges::counts(). */
export type OwnerBadges = Record<OwnerBadgeKey, number>;
export type OwnerBadgeKey = 'requests' | 'appointments' | 'orders';

export type NavGroup = { heading?: string; links: NavLink[] };

/**
 * The sidebar for every signed-in page, chosen by role (never by which page is
 * open). Account settings and log out live in the header's user menu, not
 * here. Add a new section to the matching list here.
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
                ],
            },
            {
                // What is waiting for her, most urgent first. Badges count what needs action.
                heading: 'Work',
                links: [
                    {
                        title: 'Requests',
                        href: adminRequests().url,
                        icon: Inbox,
                        badge: 'requests',
                    },
                    {
                        title: 'Appointments',
                        href: adminAppointments().url,
                        icon: CalendarDays,
                        badge: 'appointments',
                    },
                    {
                        title: 'Orders',
                        href: adminOrders().url,
                        icon: Receipt,
                        badge: 'orders',
                    },
                    {
                        title: 'Clients',
                        href: adminUsers().url,
                        icon: Users,
                    },
                ],
            },
            {
                heading: 'What I offer',
                links: [
                    {
                        title: 'Services',
                        href: adminServices().url,
                        icon: Briefcase,
                    },
                    { title: 'Books', href: booksIndex().url, icon: BookOpen },
                    {
                        title: 'Booking hours',
                        href: availabilityEdit().url,
                        icon: CalendarClock,
                    },
                ],
            },
            {
                heading: 'Website',
                links: [
                    { title: 'Blogs', href: postsIndex().url, icon: Newspaper },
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
                        title: 'Newsletter',
                        href: promotionsIndex().url,
                        icon: Megaphone,
                    },
                ],
            },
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
                {
                    title: 'Shop',
                    href: portalShop().url,
                    icon: Store,
                    alsoActive: [cartIndex().url],
                },
                {
                    title: 'Orders',
                    href: portalOrders().url,
                    icon: Receipt,
                    alsoActive: [portalRequests().url],
                },
                {
                    title: 'My library',
                    href: libraryIndex().url,
                    icon: BookOpen,
                },
                {
                    title: 'Appointments',
                    href: portalAppointments().url,
                    icon: CalendarDays,
                },
                {
                    title: 'Services',
                    href: servicesIndex().url,
                    icon: Briefcase,
                },
                { title: 'Blogs', href: blogIndex().url, icon: Newspaper },
            ],
        },
    ];
}
