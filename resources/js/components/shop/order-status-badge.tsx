import { cn } from '@/lib/utils';
import type { OrderStatus } from '@/types/shop';

export function OrderStatusBadge({
    status,
    label,
}: {
    status: OrderStatus;
    label: string;
}) {
    return (
        <span
            className={cn(
                'inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold',
                status === 'paid' &&
                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
                status === 'pending' &&
                    'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
                status === 'failed' &&
                    'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300',
                status === 'cancelled' && 'bg-muted text-muted-foreground',
            )}
        >
            {label}
        </span>
    );
}
