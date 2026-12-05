import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { MoreVertical } from 'lucide-react';
import { Fragment } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

/**
 * Owner dashboard list tables: a bordered card, a muted header row, and a ⋮
 * actions menu in the first column of every row. Hide secondary columns below
 * md (and repeat their key facts under the main cell) instead of letting the
 * table scroll sideways on a phone.
 */
export function DataTable({
    children,
    className,
}: {
    children: React.ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'overflow-hidden rounded-md border bg-card',
                className,
            )}
        >
            <table className="w-full border-collapse text-sm">{children}</table>
        </div>
    );
}

/**
 * Header row: the actions column comes first; pass the other `<th>`s as children.
 * Set `actions={false}` (here and on each row) for read-only lists.
 */
export function DataTableHead({
    children,
    actions = true,
}: {
    children: React.ReactNode;
    actions?: boolean;
}) {
    return (
        <thead>
            <tr className="border-b bg-muted/50 text-left [&>th]:p-2.5 [&>th]:font-semibold">
                {actions && (
                    <th className="w-12">
                        <span className="sr-only">Actions</span>
                    </th>
                )}
                {children}
            </tr>
        </thead>
    );
}

export function DataTableRow({
    children,
    muted = false,
    actions = true,
    className,
}: {
    children: React.ReactNode;
    /** Dim the row, e.g. for hidden or unpublished items. */
    muted?: boolean;
    /** The first cell holds the ⋮ menu (tighter padding). */
    actions?: boolean;
    className?: string;
}) {
    return (
        <tr
            className={cn(
                'border-b align-top transition-colors last:border-b-0 hover:bg-muted/30 [&>td]:p-2.5',
                actions && '[&>td:first-child]:p-1.5',
                muted && 'text-muted-foreground',
                className,
            )}
        >
            {children}
        </tr>
    );
}

export function DataTableEmpty({
    colSpan,
    children,
}: {
    colSpan: number;
    children: React.ReactNode;
}) {
    return (
        <tr>
            <td
                colSpan={colSpan}
                className="p-6 text-center text-muted-foreground"
            >
                {children}
            </td>
        </tr>
    );
}

export type RowAction = {
    label: string;
    icon: LucideIcon;
    /** Inertia link inside the app. */
    href?: string;
    /** Opens in a new tab (e.g. the public page). */
    external?: string;
    onSelect?: () => void;
    disabled?: boolean;
    destructive?: boolean;
    /** Draw a separator above this item. */
    separated?: boolean;
};

/** The ⋮ button that opens a row's actions. `label` names the row for screen readers. */
export function RowActions({
    label,
    actions,
}: {
    label: string;
    actions: (RowAction | false | null | undefined)[];
}) {
    const items = actions.filter((a): a is RowAction => !!a);

    if (items.length === 0) {
        return null;
    }

    return (
        <DropdownMenu modal={false}>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-8"
                    aria-label={`Actions for ${label}`}
                >
                    <MoreVertical />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="min-w-44">
                {items.map((a) => {
                    const body = (
                        <>
                            <a.icon /> {a.label}
                        </>
                    );

                    return (
                        <Fragment key={a.label}>
                            {a.separated && <DropdownMenuSeparator />}
                            {a.href ? (
                                <DropdownMenuItem asChild disabled={a.disabled}>
                                    <Link href={a.href}>{body}</Link>
                                </DropdownMenuItem>
                            ) : a.external ? (
                                <DropdownMenuItem asChild disabled={a.disabled}>
                                    <a
                                        href={a.external}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        {body}
                                    </a>
                                </DropdownMenuItem>
                            ) : (
                                <DropdownMenuItem
                                    disabled={a.disabled}
                                    variant={
                                        a.destructive
                                            ? 'destructive'
                                            : 'default'
                                    }
                                    onSelect={a.onSelect}
                                >
                                    {body}
                                </DropdownMenuItem>
                            )}
                        </Fragment>
                    );
                })}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/** Published / hidden style status pill used across the dashboard tables. */
export function StatusBadge({
    on,
    onLabel,
    offLabel,
}: {
    on: boolean;
    onLabel: string;
    offLabel: string;
}) {
    return (
        <Badge variant={on ? 'secondary' : 'outline'}>
            {on ? onLabel : offLabel}
        </Badge>
    );
}
