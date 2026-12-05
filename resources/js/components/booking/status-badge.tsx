import { cn } from '@/lib/utils';
import type { Appointment } from '@/types/booking';

export function StatusBadge({
    status,
    label,
}: Pick<Appointment, 'status'> & { label: string }) {
    return (
        <span
            className={cn(
                'inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold',
                status === 'confirmed' &&
                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
                status === 'cancelled' && 'bg-muted text-muted-foreground',
                status === 'completed' &&
                    'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300',
            )}
        >
            {label}
        </span>
    );
}
