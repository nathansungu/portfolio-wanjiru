import { cn } from '@/lib/utils';
import type { RequestStatus } from '@/types/services';

export function RequestStatusBadge({
    status,
    label,
}: {
    status: RequestStatus;
    label: string;
}) {
    return (
        <span
            className={cn(
                'inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold',
                status === 'submitted' &&
                    'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-300',
                status === 'in_review' &&
                    'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300',
                status === 'in_progress' &&
                    'bg-indigo-100 text-indigo-800 dark:bg-indigo-950 dark:text-indigo-300',
                status === 'completed' &&
                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
            )}
        >
            {label}
        </span>
    );
}
