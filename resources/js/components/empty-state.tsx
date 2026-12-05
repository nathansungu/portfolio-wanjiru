import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';

/** A friendly "nothing here yet" panel with one next step. */
export function EmptyState({
    icon: Icon,
    title,
    text,
    action,
}: {
    icon: LucideIcon;
    title: string;
    text?: string;
    action?: { label: string; href: NonNullable<InertiaLinkProps['href']> };
}) {
    return (
        <div className="grid place-items-center rounded-xl border border-dashed bg-card/60 px-6 py-12 text-center">
            <span className="mb-3 grid size-12 place-items-center rounded-full bg-secondary text-brand-strong">
                <Icon className="size-6" aria-hidden />
            </span>
            <p className="font-serif text-xl font-semibold">{title}</p>
            {text && (
                <p className="mt-1 max-w-sm text-sm text-muted-foreground">
                    {text}
                </p>
            )}
            {action && (
                <Button asChild variant="brand" className="mt-5">
                    <Link href={action.href}>{action.label}</Link>
                </Button>
            )}
        </div>
    );
}
