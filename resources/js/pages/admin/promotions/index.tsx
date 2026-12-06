import { Head, Link, router } from '@inertiajs/react';
import {
    Copy,
    Mail,
    MailCheck,
    MailX,
    Plus,
    Search,
    Trash2,
    UserPlus,
    UserRoundPen,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
    DataTable,
    DataTableEmpty,
    DataTableHead,
    DataTableRow,
    RowActions,
} from '@/components/admin/data-table';
import type { RowAction } from '@/components/admin/data-table';
import { campaignActions } from '@/components/admin/campaign-actions';
import { LeadMagnetForm } from '@/components/admin/lead-magnet-form';
import { SubscriberEmailDialog } from '@/components/admin/subscriber-email-dialog';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { plural } from '@/components/admin/campaign-actions';
import { cn } from '@/lib/utils';
import { create, edit, index, show } from '@/routes/admin/promotions';
import {
    confirmation,
    destroy as destroySubscriber,
    unsubscribe,
} from '@/routes/admin/subscribers';
import type { Campaign, Subscriber } from '@/types/newsletter';
import type { PageMeta } from '@/types/pagination';

const SUBSCRIBER_STATUS: Record<
    Subscriber['status'],
    { label: string; variant: 'secondary' | 'outline' }
> = {
    pending: { label: 'Awaiting confirmation', variant: 'outline' },
    subscribed: { label: 'Subscribed', variant: 'secondary' },
    unsubscribed: { label: 'Unsubscribed', variant: 'outline' },
};

type Tab = 'campaigns' | 'subscribers' | 'download';
type Filters = { q: string; status: Subscriber['status'] | null };

const keep = { preserveScroll: true };

export default function AdminPromotions({
    tab,
    campaignCount,
    campaigns,
    subscribers,
    activeCount,
    page,
    magnet,
    filters,
}: {
    tab: Tab;
    campaignCount: number;
    campaigns: Campaign[];
    subscribers: Subscriber[];
    activeCount: number;
    page: PageMeta | null;
    magnet: { title: string | null };
    filters: Filters;
}) {
    const tabs: { value: Tab; label: string; hint: string }[] = [
        {
            value: 'campaigns',
            label: 'Campaigns',
            hint: String(campaignCount),
        },
        {
            value: 'subscribers',
            label: 'Subscribers',
            hint: `${activeCount} active`,
        },
        {
            value: 'download',
            label: 'Free download',
            hint: magnet.title ? 'on' : 'off',
        },
    ];

    return (
        <>
            <Head title="Newsletter" />
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-3xl">Newsletter</h1>
                <Button asChild>
                    <Link href={create()}>
                        <Plus /> New campaign
                    </Link>
                </Button>
            </div>

            <nav
                aria-label="Newsletter sections"
                className="mb-4 flex flex-wrap gap-6 border-b"
            >
                {tabs.map((t) => {
                    const active = tab === t.value;

                    return (
                        <Link
                            key={t.value}
                            href={index({ query: { tab: t.value } })}
                            preserveScroll
                            aria-current={active ? 'page' : undefined}
                            className={cn(
                                '-mb-px border-b-2 pb-2 text-sm font-medium transition-colors',
                                active
                                    ? 'border-brand text-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {t.label}{' '}
                            <span className="text-muted-foreground tabular-nums">
                                ({t.hint})
                            </span>
                        </Link>
                    );
                })}
            </nav>

            {tab === 'campaigns' && (
                <CampaignsTable
                    campaigns={campaigns}
                    activeCount={activeCount}
                />
            )}
            {tab === 'subscribers' && (
                <SubscribersTable
                    subscribers={subscribers}
                    page={page}
                    filters={filters}
                />
            )}
            {tab === 'download' && <LeadMagnetForm title={magnet.title} />}
        </>
    );
}

function CampaignsTable({
    campaigns,
    activeCount,
}: {
    campaigns: Campaign[];
    activeCount: number;
}) {
    return (
        <DataTable>
            <DataTableHead>
                <th>Subject</th>
                <th className="w-52">Status</th>
            </DataTableHead>
            <tbody>
                {campaigns.map((c) => (
                    <CampaignRow
                        key={c.id}
                        campaign={c}
                        activeCount={activeCount}
                    />
                ))}
                {campaigns.length === 0 && (
                    <DataTableEmpty colSpan={3}>
                        No campaigns yet.
                    </DataTableEmpty>
                )}
            </tbody>
        </DataTable>
    );
}

function CampaignRow({
    campaign: c,
    activeCount,
}: {
    campaign: Campaign;
    activeCount: number;
}) {
    const draft = c.status === 'draft';

    return (
        <DataTableRow>
            <td>
                <RowActions
                    label={`"${c.subject}"`}
                    actions={campaignActions(c, activeCount)}
                />
            </td>
            <td>
                <Link
                    href={draft ? edit(c.id) : show(c.id)}
                    className="font-medium text-foreground hover:underline"
                >
                    {c.subject}
                </Link>
                <div className="text-muted-foreground">{c.date}</div>
            </td>
            <td>
                <Badge variant={draft ? 'outline' : 'secondary'}>
                    {c.statusLabel}
                </Badge>
                {c.sentAt && (
                    <div className="mt-1 text-muted-foreground">
                        {c.sentAt} · {plural(c.recipientCount, 'recipient')}
                    </div>
                )}
                {!!c.newSubscribers && (
                    <div className="mt-1 text-xs text-brand-strong">
                        {plural(c.newSubscribers, 'new subscriber')} since
                    </div>
                )}
            </td>
        </DataTableRow>
    );
}

function SubscribersTable({
    subscribers,
    page,
    filters,
}: {
    subscribers: Subscriber[];
    page: PageMeta | null;
    filters: Filters;
}) {
    const [query, setQuery] = useState(filters.q);
    const [inviting, setInviting] = useState(false);
    const [fixing, setFixing] = useState<Subscriber | null>(null);
    const first = useRef(true);

    const visit = (q: string, status: string | null) =>
        router.get(
            index({
                query: {
                    tab: 'subscribers',
                    ...(q.trim() ? { q: q.trim() } : {}),
                    ...(status ? { status } : {}),
                },
            }).url,
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );

    // Search as you type (debounced); the URL keeps the filters.
    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const t = setTimeout(() => visit(query, filters.status), 300);

        return () => clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [query]);

    const filtered = filters.q !== '' || filters.status !== null;

    return (
        <>
            <div className="mb-4 flex flex-wrap items-center gap-3">
                <div className="relative w-full max-w-sm">
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        type="search"
                        aria-label="Search subscribers"
                        placeholder="Search by email"
                        className="pl-9"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                    />
                </div>
                <NativeSelect
                    aria-label="Filter by status"
                    value={filters.status ?? ''}
                    onChange={(e) => visit(query, e.target.value || null)}
                    className="w-52"
                >
                    <option value="">All statuses</option>
                    <option value="subscribed">Subscribed</option>
                    <option value="pending">Awaiting confirmation</option>
                    <option value="unsubscribed">Unsubscribed</option>
                </NativeSelect>
                <Button
                    variant="outline"
                    className="ml-auto"
                    onClick={() => setInviting(true)}
                >
                    <UserPlus />
                    Invite subscriber
                </Button>
            </div>

            <DataTable>
                <DataTableHead>
                    <th>Email</th>
                    <th className="hidden w-36 sm:table-cell">Since</th>
                    <th className="w-48">Status</th>
                </DataTableHead>
                <tbody>
                    {subscribers.map((s) => (
                        <DataTableRow
                            key={s.id}
                            muted={s.status === 'unsubscribed'}
                        >
                            <td>
                                <RowActions
                                    label={s.email}
                                    actions={subscriberActions(s, () =>
                                        setFixing(s),
                                    )}
                                />
                            </td>
                            <td className="break-all">
                                {s.email}
                                <div className="text-muted-foreground sm:hidden">
                                    Since {s.date}
                                </div>
                            </td>
                            <td className="hidden sm:table-cell">{s.date}</td>
                            <td>
                                <Badge
                                    variant={
                                        SUBSCRIBER_STATUS[s.status].variant
                                    }
                                >
                                    {SUBSCRIBER_STATUS[s.status].label}
                                </Badge>
                            </td>
                        </DataTableRow>
                    ))}
                    {subscribers.length === 0 && (
                        <DataTableEmpty colSpan={4}>
                            {filtered
                                ? 'No subscriber matches these filters.'
                                : 'No subscribers yet.'}
                        </DataTableEmpty>
                    )}
                </tbody>
            </DataTable>
            {page && <Pagination page={page} />}

            <SubscriberEmailDialog open={inviting} onOpenChange={setInviting} />
            <SubscriberEmailDialog
                open={fixing !== null}
                onOpenChange={(open) => !open && setFixing(null)}
                subscriber={fixing}
            />
        </>
    );
}

/**
 * The ⋮ menu for a subscriber. Nobody is put back on the list by the owner:
 * "Resend confirmation" asks them, and only their click subscribes them.
 */
function subscriberActions(s: Subscriber, onFix: () => void): RowAction[] {
    const items: (RowAction | false)[] = [
        {
            label: 'Copy email',
            icon: Copy,
            onSelect: () => void navigator.clipboard?.writeText(s.email),
        },
        { label: 'Email them', icon: Mail, external: `mailto:${s.email}` },
        s.status !== 'subscribed' && {
            label: s.canResendConfirmation
                ? 'Resend confirmation email'
                : 'Confirmation sent in the last 24 hours',
            icon: MailCheck,
            disabled: !s.canResendConfirmation,
            separated: true,
            onSelect: () => {
                if (
                    s.status === 'pending' ||
                    window.confirm(
                        `${s.email} unsubscribed. Only send this if they asked to rejoin. Send the confirmation email?`,
                    )
                ) {
                    router.post(confirmation(s.id).url, {}, keep);
                }
            },
        },
        s.status !== 'unsubscribed' && {
            label: 'Fix email address',
            icon: UserRoundPen,
            separated: s.status === 'subscribed',
            onSelect: onFix,
        },
        s.status === 'subscribed' && {
            label: 'Unsubscribe',
            icon: MailX,
            onSelect: () => {
                if (
                    window.confirm(
                        `Unsubscribe ${s.email}? They stop receiving campaigns.`,
                    )
                ) {
                    router.post(unsubscribe(s.id).url, {}, keep);
                }
            },
        },
        {
            label: 'Delete',
            icon: Trash2,
            destructive: true,
            separated: true,
            onSelect: () => {
                if (
                    window.confirm(
                        `Delete ${s.email} completely? Use this for "forget me" requests; Unsubscribe is the normal opt-out.`,
                    )
                ) {
                    router.delete(destroySubscriber(s.id).url, keep);
                }
            },
        },
    ];

    return items.filter((a): a is RowAction => a !== false);
}
