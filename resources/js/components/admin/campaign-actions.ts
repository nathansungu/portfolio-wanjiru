import { router } from '@inertiajs/react';
import {
    CopyPlus,
    Eye,
    FlaskConical,
    Pencil,
    Send,
    Trash2,
    UsersRound,
} from 'lucide-react';
import type { RowAction } from '@/components/admin/data-table';
import {
    destroy,
    duplicate,
    edit,
    send,
    sendToNew,
    show,
    test,
} from '@/routes/admin/promotions';
import type { Campaign } from '@/types/newsletter';

const keep = { preserveScroll: true };

export const plural = (n: number, word: string) =>
    `${n} ${word}${n === 1 ? '' : 's'}`;

/** The ⋮ menu for a campaign. Sent campaigns are never edited or re-sent to everyone. */
export function campaignActions(
    c: Campaign,
    activeCount: number,
    { onShowPage = false }: { onShowPage?: boolean } = {},
): RowAction[] {
    const draft = c.status === 'draft';
    const testCopy: RowAction = {
        label: 'Send a test to myself',
        icon: FlaskConical,
        onSelect: () => router.post(test(c.id).url, {}, keep),
    };
    const copy: RowAction = {
        label: draft ? 'Duplicate' : 'Duplicate as new draft',
        icon: CopyPlus,
        onSelect: () => router.post(duplicate(c.id).url),
    };

    if (draft) {
        return compact([
            { label: 'Edit', icon: Pencil, href: edit(c.id).url },
            !onShowPage && {
                label: 'Preview',
                icon: Eye,
                href: show(c.id).url,
            },
            testCopy,
            {
                label: `Send to ${plural(activeCount, 'subscriber')}`,
                icon: Send,
                disabled: activeCount === 0,
                separated: true,
                onSelect: () => {
                    if (
                        window.confirm(
                            `Send "${c.subject}" to ${plural(activeCount, 'subscriber')}? This cannot be undone.`,
                        )
                    ) {
                        router.post(send(c.id).url, {}, keep);
                    }
                },
            },
            { ...copy, separated: true },
            {
                label: 'Delete',
                icon: Trash2,
                destructive: true,
                onSelect: () => {
                    if (window.confirm(`Delete the draft "${c.subject}"?`)) {
                        router.delete(destroy(c.id).url, keep);
                    }
                },
            },
        ]);
    }

    const fresh = c.newSubscribers ?? 0;

    return compact([
        !onShowPage && { label: 'View', icon: Eye, href: show(c.id).url },
        copy,
        {
            label:
                fresh > 0
                    ? `Send to ${plural(fresh, 'new subscriber')}`
                    : 'Send to new subscribers (none yet)',
            icon: UsersRound,
            disabled: fresh === 0,
            separated: true,
            onSelect: () => {
                if (
                    window.confirm(
                        `Send "${c.subject}" to the ${plural(fresh, 'subscriber')} who joined after it went out? Nobody gets it twice.`,
                    )
                ) {
                    router.post(sendToNew(c.id).url, {}, keep);
                }
            },
        },
        testCopy,
    ]);
}

const compact = (items: (RowAction | false)[]): RowAction[] =>
    items.filter((a): a is RowAction => a !== false);
