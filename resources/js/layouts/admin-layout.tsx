import { Link, usePage } from '@inertiajs/react';
import { LayoutDashboard, LogOut } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { cn } from '@/lib/utils';
import { logout } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';

/** Owner sections are appended here as each admin tab is built. */
const adminNav = [
    { title: 'Overview', href: adminDashboard(), icon: LayoutDashboard },
];

export default function AdminLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    useFlashToast();

    const { url } = usePage();

    return (
        <div className="min-h-screen">
            <header className="bg-header text-header-foreground">
                <div className="mx-auto flex min-h-15 w-full max-w-300 items-center gap-4 px-5">
                    <Link href="/" className="mr-auto font-serif text-lg">
                        Owner dashboard
                    </Link>
                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="text-white hover:bg-white/10 hover:text-white"
                    >
                        <Link href="/">View site</Link>
                    </Button>
                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="text-white hover:bg-white/10 hover:text-white"
                    >
                        <Link href={logout()} method="post" as="button">
                            <LogOut /> Log out
                        </Link>
                    </Button>
                </div>
            </header>

            <div className="mx-auto grid w-full max-w-300 gap-6 px-5 py-8 md:grid-cols-[200px_1fr]">
                <nav
                    aria-label="Dashboard"
                    className="flex gap-1.5 overflow-x-auto md:flex-col md:self-start"
                >
                    {adminNav.map((item) => {
                        const href =
                            typeof item.href === 'string'
                                ? item.href
                                : item.href.url;

                        return (
                            <Link
                                key={href}
                                href={item.href}
                                className={cn(
                                    'flex items-center gap-2 rounded-md border bg-card px-3.5 py-2 text-sm whitespace-nowrap',
                                    url.split('?')[0] === href &&
                                        'border-primary bg-primary text-primary-foreground',
                                )}
                            >
                                <item.icon className="size-4" />
                                {item.title}
                            </Link>
                        );
                    })}
                </nav>
                <main>{children}</main>
            </div>
        </div>
    );
}
