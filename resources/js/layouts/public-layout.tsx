import { Link, usePage } from '@inertiajs/react';
import { MessageCircle, Menu, ShoppingBag, User, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { publicNav, site } from '@/lib/site';
import { cn } from '@/lib/utils';
import { dashboard, login } from '@/routes';

export default function PublicLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    useFlashToast();

    const { auth } = usePage().props;
    const { url } = usePage();
    const [open, setOpen] = useState(false);
    const path = url.split('?')[0];

    return (
        <div className="flex min-h-screen flex-col pb-16 md:pb-0">
            <header className="sticky top-0 z-30 bg-header text-header-foreground">
                <div className="mx-auto flex min-h-15 w-full max-w-270 items-center gap-4 px-5">
                    <Link
                        href="/"
                        className="mr-auto font-serif text-lg font-semibold"
                    >
                        {site.name}
                    </Link>

                    <nav
                        aria-label="Main"
                        className={cn(
                            'gap-4 md:flex',
                            open
                                ? 'absolute inset-x-0 top-full flex flex-col bg-header px-5 pb-4'
                                : 'hidden',
                        )}
                    >
                        {publicNav.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                onClick={() => setOpen(false)}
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
                        <Link href="/book">Book a call</Link>
                    </Button>

                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="text-white hover:bg-white/10 hover:text-white"
                    >
                        <Link href="/shop" aria-label="Shop">
                            <ShoppingBag />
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

                    <Button
                        variant="ghost"
                        size="sm"
                        className="text-white hover:bg-white/10 hover:text-white md:hidden"
                        aria-label="Menu"
                        aria-expanded={open}
                        onClick={() => setOpen((v) => !v)}
                    >
                        {open ? <X /> : <Menu />}
                    </Button>
                </div>
            </header>

            <main className="flex-1">{children}</main>

            <footer className="mt-10 bg-header py-9 text-sm text-white/80">
                <div className="mx-auto grid w-full max-w-270 gap-8 px-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <h3 className="mb-2 text-base text-white">
                            {site.name}
                        </h3>
                        <p>{site.icpak}</p>
                        <p>{site.address}</p>
                        <p>{site.hours}</p>
                    </div>
                    <div>
                        <h3 className="mb-2 text-base text-white">Explore</h3>
                        <ul className="space-y-1.5">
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
                        <h3 className="mb-2 text-base text-white">
                            Get in touch
                        </h3>
                        <ul className="space-y-1.5">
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
                </div>
                <div className="mx-auto mt-6 flex w-full max-w-270 flex-wrap justify-between gap-2 border-t border-white/10 px-5 pt-4 text-xs">
                    <span>
                        © {new Date().getFullYear()} {site.name}. All rights
                        reserved.
                    </span>
                    <Link href="/privacy" className="hover:underline">
                        Privacy and terms
                    </Link>
                </div>
            </footer>

            <a
                href={site.whatsapp}
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Chat on WhatsApp"
                className="fixed right-4 bottom-20 z-20 grid size-13 place-items-center rounded-full bg-[#25D366] text-white shadow-lg md:bottom-5"
            >
                <MessageCircle />
            </a>

            <div className="fixed inset-x-0 bottom-0 z-20 border-t bg-card p-2.5 md:hidden">
                <Button asChild variant="brand" size="lg" className="w-full">
                    <Link href="/book">Book a call</Link>
                </Button>
            </div>
        </div>
    );
}
