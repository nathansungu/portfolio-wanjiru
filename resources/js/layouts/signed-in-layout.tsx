import { Link, usePage } from '@inertiajs/react';
import { Globe, LogOut, Menu, ShoppingBag } from 'lucide-react';
import { useState } from 'react';
import { SkipLink } from '@/components/skip-link';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { signedInNav } from '@/lib/signed-in-nav';
import type { NavLink } from '@/lib/signed-in-nav';
import { site } from '@/lib/site';
import { cn } from '@/lib/utils';
import { logout } from '@/routes';
import { index as cartIndex } from '@/routes/portal/cart';

function SideNav({ onNavigate }: { onNavigate?: () => void }) {
    const { url, props } = usePage();
    const path = url.split('?')[0];
    const user = props.auth.user;
    const cartCount = props.cartCount;
    const isOwner = user.role === 'owner';

    const active = (l: NavLink) =>
        l.exact ? path === l.href : path.startsWith(l.href);

    const rowClass =
        'flex items-center gap-3 rounded-md px-3 py-2.5 text-sm transition-colors hover:bg-muted';

    return (
        <nav
            aria-label={isOwner ? 'Dashboard' : 'My account'}
            className="flex h-full flex-col p-3"
        >
            <div className="mb-2 border-b px-3 pb-3">
                <p className="truncate font-serif text-base font-semibold">
                    {isOwner ? 'Dashboard' : site.shortName}
                </p>
                <p className="truncate text-sm">{user.name}</p>
                <p className="truncate text-xs text-muted-foreground">
                    {user.email}
                </p>
            </div>

            {signedInNav(user.role).map((group, i) => (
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
                            {l.cart && cartCount > 0 ? (
                                <span className="ml-auto grid min-w-5 place-items-center rounded-full bg-brand px-1.5 text-xs font-bold text-white">
                                    {cartCount}
                                </span>
                            ) : null}
                        </Link>
                    ))}
                </div>
            ))}

            <div className="mt-2 border-t pt-2">
                {isOwner && (
                    <Link href="/" onClick={onNavigate} className={rowClass}>
                        <Globe className="size-4 shrink-0" />
                        View site
                    </Link>
                )}
                <Link
                    href={logout()}
                    method="post"
                    as="button"
                    onClick={onNavigate}
                    className={cn(rowClass, 'w-full text-left')}
                >
                    <LogOut className="size-4 shrink-0" />
                    Log out
                </Link>
            </div>
        </nav>
    );
}

/**
 * The one shell for every signed-in page (portal, owner dashboard, settings,
 * and public pages while signed in). The sidebar's links depend on the role,
 * never on which page is open. Desktop: full-height sidebar. Mobile: a slim
 * menu bar opens the same sidebar from the left.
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
                <div className="sticky top-0 z-30 flex h-12 items-center gap-2 bg-header px-2 text-header-foreground md:hidden">
                    <Sheet open={open} onOpenChange={setOpen}>
                        <SheetTrigger asChild>
                            <Button
                                variant="ghost"
                                size="sm"
                                className="gap-2 text-white hover:bg-white/10 hover:text-white"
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
                                    ? 'Dashboard sections and account options'
                                    : 'Your account options'}
                            </SheetDescription>
                            <SideNav onNavigate={() => setOpen(false)} />
                        </SheetContent>
                    </Sheet>
                    <span className="mr-auto truncate font-serif text-base">
                        {isOwner ? 'Dashboard' : site.shortName}
                    </span>
                    {!isOwner && (
                        <Button
                            asChild
                            variant="ghost"
                            size="sm"
                            className="relative text-white hover:bg-white/10 hover:text-white"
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
                </div>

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
