import { SkipLink } from '@/components/skip-link';
import { Link, usePage } from '@inertiajs/react';
import { Eye, MessageCircle, Menu, ShoppingCart, User } from 'lucide-react';
import { useState } from 'react';
import SignedInLayout from '@/layouts/signed-in-layout';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { useContact } from '@/lib/contact';
import { publicNav } from '@/lib/site';
import { NewsletterForm } from '@/components/site/newsletter-form';
import { cn } from '@/lib/utils';
import { useVisitorPreview } from '@/lib/visitor-preview';
import { book, dashboard, login } from '@/routes';
import { index as cartIndex } from '@/routes/portal/cart';
import { index as shopIndex } from '@/routes/shop';

function GuestLayout({ children }: { children: React.ReactNode }) {
    const site = useContact();
    useFlashToast();

    const { auth, cartCount } = usePage().props;
    const { url } = usePage();
    const [open, setOpen] = useState(false);
    const path = url.split('?')[0];

    return (
        <div className="flex min-h-screen flex-col pb-16 md:pb-0">
            <SkipLink />
            <header className="sticky top-0 z-30 bg-header text-header-foreground">
                <div className="mx-auto flex min-h-15 w-full max-w-7xl items-center gap-2 px-3 md:gap-4 md:px-5">
                    <Sheet open={open} onOpenChange={setOpen}>
                        <SheetTrigger asChild>
                            <Button
                                variant="ghost"
                                size="sm"
                                className="gap-2 text-white hover:bg-white/10 hover:text-white md:hidden"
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
                            <SheetTitle className="sr-only">
                                Site menu
                            </SheetTitle>
                            <SheetDescription className="sr-only">
                                Pages on this site
                            </SheetDescription>
                            <nav
                                aria-label="Main"
                                className="flex h-full flex-col p-3"
                            >
                                <p className="mb-2 border-b px-3 pb-3 font-serif text-base font-semibold">
                                    {site.name}
                                </p>
                                {publicNav.map((item) => (
                                    <Link
                                        key={item.href}
                                        href={item.href}
                                        onClick={() => setOpen(false)}
                                        aria-current={
                                            path === item.href
                                                ? 'page'
                                                : undefined
                                        }
                                        className={cn(
                                            'rounded-md px-3 py-2.5 text-sm transition-colors hover:bg-muted',
                                            path === item.href &&
                                                'bg-primary text-primary-foreground hover:bg-primary',
                                        )}
                                    >
                                        {item.title}
                                    </Link>
                                ))}
                                <Link
                                    href={shopIndex()}
                                    onClick={() => setOpen(false)}
                                    className="rounded-md px-3 py-2.5 text-sm transition-colors hover:bg-muted"
                                >
                                    Shop
                                </Link>
                                <div className="mt-4 grid gap-2 border-t px-3 pt-4">
                                    <Button asChild variant="brand">
                                        <Link
                                            href={book()}
                                            onClick={() => setOpen(false)}
                                        >
                                            Book a consultation
                                        </Link>
                                    </Button>
                                    <Button asChild variant="outline">
                                        <Link
                                            href={
                                                auth.user
                                                    ? dashboard()
                                                    : login()
                                            }
                                            onClick={() => setOpen(false)}
                                        >
                                            {auth.user
                                                ? 'My account'
                                                : 'Log in'}
                                        </Link>
                                    </Button>
                                </div>
                            </nav>
                        </SheetContent>
                    </Sheet>

                    <Link
                        href="/"
                        className="mr-auto truncate font-serif text-lg font-semibold"
                    >
                        <span className="md:hidden">{site.shortName}</span>
                        <span className="hidden md:inline">{site.name}</span>
                    </Link>

                    <nav aria-label="Main" className="hidden gap-4 md:flex">
                        {publicNav.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                aria-current={
                                    path === item.href ? 'page' : undefined
                                }
                                className={cn(
                                    'border-b-2 border-transparent py-2 text-sm text-white/80 hover:text-white',
                                    path === item.href &&
                                        'border-brand text-white',
                                )}
                            >
                                {item.title}
                            </Link>
                        ))}
                    </nav>

                    <Button
                        asChild
                        variant="brand"
                        size="sm"
                        className="hidden md:inline-flex"
                    >
                        <Link href={book()}>Book a call</Link>
                    </Button>

                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="text-white hover:bg-white/10 hover:text-white md:hidden"
                    >
                        <Link
                            href={auth.user ? cartIndex() : shopIndex()}
                            aria-label={
                                auth.user ? `Cart, ${cartCount} items` : 'Shop'
                            }
                            className="relative"
                        >
                            <ShoppingCart />
                            {cartCount > 0 && (
                                <span className="absolute -top-1 -right-1 grid size-4 place-items-center rounded-full bg-brand text-[10px] font-bold text-white">
                                    {cartCount}
                                </span>
                            )}
                        </Link>
                    </Button>

                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="hidden text-white hover:bg-white/10 hover:text-white md:inline-flex"
                    >
                        <Link href={shopIndex()}>
                            Shop{cartCount > 0 && ` (${cartCount})`}
                        </Link>
                    </Button>

                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="text-white hover:bg-white/10 hover:text-white"
                    >
                        <Link
                            href={auth.user ? dashboard() : login()}
                            aria-label={auth.user ? 'My account' : 'Log in'}
                        >
                            <User />
                            <span className="hidden sm:inline">
                                {auth.user ? 'My account' : 'Log in'}
                            </span>
                        </Link>
                    </Button>
                </div>
            </header>

            <main id="main" tabIndex={-1} className="flex-1 outline-none">
                {children}
            </main>

            {/* One row on desktop: details, links, contact and the newsletter side by side. */}
            <footer className="mt-10 bg-header py-6 text-sm text-white/80">
                <div className="mx-auto grid w-full max-w-7xl gap-x-8 gap-y-5 px-5 sm:grid-cols-2 lg:grid-cols-[1fr_auto_auto_1.4fr]">
                    <div>
                        <h3 className="mb-1.5 text-base text-white">
                            {site.name}
                        </h3>
                        <p>{site.icpak}</p>
                        <p>{site.address}</p>
                        <p>{site.hours}</p>
                    </div>
                    <div>
                        <h3 className="mb-1.5 text-base text-white">Explore</h3>
                        <ul className="grid grid-cols-2 gap-x-6 gap-y-1">
                            {publicNav.map((item) => (
                                <li key={item.href}>
                                    <Link
                                        href={item.href}
                                        className="hover:text-white hover:underline"
                                    >
                                        {item.title}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>
                    <div>
                        <h3 className="mb-1.5 text-base text-white">
                            Get in touch
                        </h3>
                        <ul className="space-y-1">
                            <li>
                                <a href={site.phoneHref}>{site.phone}</a>
                            </li>
                            <li>
                                <a href={`mailto:${site.email}`}>
                                    {site.email}
                                </a>
                            </li>
                            <li>
                                <a
                                    href={site.whatsapp}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    WhatsApp
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 className="mb-1.5 text-base text-white">
                            Newsletter
                        </h3>
                        <NewsletterForm />
                    </div>
                </div>
                <div className="mx-auto mt-5 flex w-full max-w-7xl flex-wrap justify-between gap-2 border-t border-white/10 px-5 pt-3 text-xs">
                    <span>
                        © {new Date().getFullYear()} {site.name}. All rights
                        reserved.
                    </span>
                    <span className="flex flex-wrap gap-x-4 gap-y-1">
                        <Link href="/privacy" className="hover:underline">
                            Privacy and terms
                        </Link>
                        <span>
                            Powered by{' '}
                            <a
                                href="mailto:dev@bucenta.co.ke"
                                className="hover:text-white hover:underline"
                            >
                                dev@bucenta.co.ke
                            </a>
                        </span>
                    </span>
                </div>
            </footer>

            <a
                href={site.whatsapp}
                target="_blank"
                rel="noopener noreferrer"
                aria-label={`Chat on WhatsApp. ${site.replyHint}`}
                title={site.replyHint}
                className="fixed right-4 bottom-20 z-20 grid size-13 place-items-center rounded-full bg-[#25D366] text-white shadow-lg md:bottom-5"
            >
                <MessageCircle />
            </a>

            <div className="fixed inset-x-0 bottom-0 z-20 border-t bg-card p-2.5 md:hidden">
                <Button asChild variant="brand" size="lg" className="w-full">
                    <Link href={book()}>Book a consultation</Link>
                </Button>
            </div>
        </div>
    );
}

/** Shown above the public header while a signed-in user previews the site as a visitor. */
function PreviewBanner({ onExit }: { onExit: () => void }) {
    return (
        <div className="flex items-center justify-center gap-3 bg-brand px-3 py-1.5 text-sm text-white">
            <Eye className="size-4 shrink-0" />
            <span>You are seeing the site as visitors do.</span>
            <button
                type="button"
                onClick={onExit}
                className="font-semibold underline underline-offset-2"
            >
                Exit preview
            </button>
        </div>
    );
}

/**
 * Visitors get the public header and footer; signed-in users get their account
 * shell, unless they opened "View site" (visitor preview) in this tab.
 */
export default function PublicLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const { auth } = usePage().props;
    const preview = useVisitorPreview();

    if (auth.user && !preview.active) {
        return <SignedInLayout>{children}</SignedInLayout>;
    }

    return (
        <>
            {auth.user && <PreviewBanner onExit={preview.exit} />}
            <GuestLayout>{children}</GuestLayout>
        </>
    );
}
