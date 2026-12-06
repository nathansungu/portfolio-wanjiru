import { Link, usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { index as ordersIndex } from '@/routes/portal/orders';
import { index as requestsIndex } from '@/routes/portal/requests';

/**
 * Book orders and service requests share one "Orders" sidebar entry; these
 * tabs switch between them. Each tab is its own URL, so links and the back
 * button keep working.
 */
export function OrdersTabs() {
    const path = usePage().url.split('?')[0];
    const tabs = [
        { label: 'Books', href: ordersIndex().url },
        { label: 'Services', href: requestsIndex().url },
    ];

    return (
        <nav aria-label="Order type" className="mb-6 flex gap-1 border-b">
            {tabs.map((t) => {
                const active = path.startsWith(t.href);

                return (
                    <Link
                        key={t.href}
                        href={t.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            '-mb-px border-b-2 px-4 py-2 text-sm font-medium transition-colors',
                            active
                                ? 'border-brand text-foreground'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {t.label}
                    </Link>
                );
            })}
        </nav>
    );
}
