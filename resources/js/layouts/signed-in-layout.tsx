import { Link, usePage } from '@inertiajs/react';
import {
    CalendarPlus,
    ExternalLink,
    Globe,
    Menu,
    ShoppingBag,
} from 'lucide-react';
import { useState } from 'react';
import { SkipLink } from '@/components/skip-link';
import { ThemeToggle } from '@/components/theme-toggle';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { UserMenu } from '@/components/user-menu';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { signedInNav } from '@/lib/signed-in-nav';
import type { OwnerBadgeKey, OwnerBadges } from '@/lib/signed-in-nav';
import type { NavLink } from '@/lib/signed-in-nav';
import { site } from '@/lib/site';
import { cn } from '@/lib/utils';
import { VISITOR_PREVIEW_URL } from '@/lib/visitor-preview';
import { book } from '@/routes';
import { dashboard as portalDashboard } from '@/routes/portal';
import { index as cartIndex } from '@/routes/portal/cart';

const headerButton = 'text-white hover:bg-white/10 hover:text-white';

function SideNav({ onNavigate }: { onNavigate?: () => void }) {
    const { url, props } = usePage();
    const path = url.split('?')[0];
    const isOwner = props.auth.user.role === 'owner';
    const badges = props.ownerBadges as OwnerBadges | null | undefined;

    const active = (l: NavLink) =>
        l.exact
            ? path === l.href
            : [l.href, ...(l.alsoActive ?? [])].some((p) => path.startsWith(p));

    const rowClass =
        'flex items-center gap-3 rounded-md px-3 py-2.5 text-sm transition-colors hover:bg-muted';

    return (
        <nav
            aria-label={isOwner ? 'Dashboard' : 'My account'}
            className="flex h-full flex-col p-3"
        >
            <div className="mb-2 border-b px-3 pb-3">
                {isOwner ? (
                    <p className="truncate font-serif text-base font-semibold">
                        Dashboard
                    </p>
                ) : (
                    <Link
                        href={portalDashboard()}
                        onClick={onNavigate}
                        className="block truncate font-serif text-base font-semibold hover:text-brand-strong"
                    >
                        {site.shortName}
                    </Link>
                )}
            </div>

            {signedInNav(props.auth.user.role).map((group, i) => (
                <div key={group.heading ?? i}>
                    {group.heading && (
                        <p className="px-3 pt-4 pb-1 text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                            {group.heading}
                        </p>
                    )}
                    {group.links.map((l) => (
                        <Link
                            key={l.href}
                            href={l.href}
                            onClick={onNavigate}
                            aria-current={active(l) ? 'page' : undefined}
                            className={cn(
                                rowClass,
                                active(l) &&
                                    'bg-primary text-primary-foreground hover:bg-primary',
                            )}
                        >
                            <l.icon className="size-4 shrink-0" />
                            <span className="truncate">{l.title}</span>
                            {l.badge && (
                                <NavBadge
                                    count={badges?.[l.badge] ?? 0}
                                    label={BADGE_LABELS[l.badge]}
                                    active={active(l)}
                                />
                            )}
                        </Link>
                    ))}
                </div>
            ))}

            <div className="mt-auto border-t pt-3">
                {isOwner ? (
                    <a
                        href={VISITOR_PREVIEW_URL}
                        target="_blank"
                        rel="noopener"
                        onClick={onNavigate}
                        className={rowClass}
                    >
                        <Globe className="size-4 shrink-0" />
                        View site
                        <ExternalLink className="ml-auto size-3.5 text-muted-foreground" />
                        <span className="sr-only">(opens in a new tab)</span>
                    </a>
                ) : (
                    <Button asChild variant="brand" className="w-full">
                        <Link href={book()} onClick={onNavigate}>
                            <CalendarPlus className="size-4" />
                            Book a consultation
                        </Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}

/**
 * The one shell for every signed-in page (portal, owner dashboard, settings,
 * and public pages while signed in). The sidebar's links depend on the role,
 * never on which page is open. The top bar holds the cart (clients), the
 * light/dark toggle and the account menu; on mobile it also opens the sidebar.
 */
export default function SignedInLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    useFlashToast();

    const { cartCount, auth } = usePage().props;
    const [open, setOpen] = useState(false);
    const isOwner = auth.user.role === 'owner';

    return (
        <div className="min-h-screen md:grid md:grid-cols-[250px_minmax(0,1fr)]">
            <SkipLink />
            <aside className="sticky top-0 hidden h-screen overflow-y-auto border-r bg-card md:block">
                <SideNav />
            </aside>

            <div className="flex min-w-0 flex-col">
                <header className="sticky top-0 z-30 flex h-12 items-center gap-1 bg-header px-2 text-header-foreground md:px-6">
                    <Sheet open={open} onOpenChange={setOpen}>
                        <SheetTrigger asChild>
                            <Button
                                variant="ghost"
                                size="sm"
                                className={cn('gap-2 md:hidden', headerButton)}
                                aria-label="Open menu"
                            >
                                <Menu className="size-5" />
                                Menu
                            </Button>
                        </SheetTrigger>
                        <SheetContent
                            side="left"
                            className="w-72 max-w-[85vw] overflow-y-auto p-0"
                        >
                            <SheetTitle className="sr-only">Menu</SheetTitle>
                            <SheetDescription className="sr-only">
                                {isOwner
                                    ? 'Dashboard sections'
                                    : 'Your account sections'}
                            </SheetDescription>
                            <SideNav onNavigate={() => setOpen(false)} />
                        </SheetContent>
                    </Sheet>
                    {isOwner ? (
                        <span className="mr-auto truncate font-serif text-base md:hidden">
                            Dashboard
                        </span>
                    ) : (
                        <Link
                            href={portalDashboard()}
                            className="mr-auto truncate font-serif text-base md:hidden"
                        >
                            {site.shortName}
                        </Link>
                    )}
                    <span className="hidden md:mr-auto md:block" />

                    {!isOwner && (
                        <Button
                            asChild
                            variant="ghost"
                            size="icon"
                            className={cn('relative size-9', headerButton)}
                        >
                            <Link
                                href={cartIndex()}
                                aria-label={`Cart, ${cartCount} items`}
                            >
                                <ShoppingBag className="size-5" />
                                {cartCount > 0 && (
                                    <span className="absolute -top-0.5 -right-0.5 grid size-4 place-items-center rounded-full bg-brand text-[10px] font-bold text-white">
                                        {cartCount}
                                    </span>
                                )}
                            </Link>
                        </Button>
                    )}
                    <ThemeToggle className={headerButton} />
                    <UserMenu className={headerButton} />
                </header>

                <main
                    id="main"
                    tabIndex={-1}
                    className="min-w-0 flex-1 px-4 py-6 outline-none md:px-8 md:py-8"
                >
                    {children}
                </main>
            </div>
        </div>
    );
}

/** Read after the count by screen readers, e.g. "3 new". */
const BADGE_LABELS: Record<OwnerBadgeKey, string> = {
    requests: 'new',
    appointments: 'today',
    orders: 'awaiting payment',
};

/** Count of items waiting on a sidebar link; hidden at zero. */
function NavBadge({
    count,
    label,
    active,
}: {
    count: number;
    label: string;
    active: boolean;
}) {
    if (count <= 0) {
        return null;
    }

    return (
        <span
            className={cn(
                'ml-auto min-w-5 rounded-full px-1.5 py-0.5 text-center text-xs leading-none font-semibold tabular-nums',
                active
                    ? 'bg-primary-foreground text-primary'
                    : 'bg-cta text-cta-foreground',
            )}
        >
            {count > 99 ? '99+' : count}
            <span className="sr-only"> {label}</span>
        </span>
    );
}
