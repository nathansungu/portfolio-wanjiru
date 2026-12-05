import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Send, Trash2 } from 'lucide-react';
import {
    DataTable,
    DataTableEmpty,
    DataTableHead,
    DataTableRow,
    RowActions,
} from '@/components/admin/data-table';
import { LeadMagnetForm } from '@/components/admin/lead-magnet-form';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { create, destroy, edit, index, send } from '@/routes/admin/promotions';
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

export default function AdminPromotions({
    tab,
    campaignCount,
    campaigns,
    subscribers,
    activeCount,
    page,
    magnet,
}: {
    tab: Tab;
    campaignCount: number;
    campaigns: Campaign[];
    subscribers: Subscriber[];
    activeCount: number;
    page: PageMeta | null;
    magnet: { title: string | null };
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
            <Head title="Promotions" />
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-3xl">Promotions</h1>
                <Button asChild>
                    <Link href={create()}>
                        <Plus /> New campaign
                    </Link>
                </Button>
            </div>

            <nav
                aria-label="Promotions sections"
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
                <SubscribersTable subscribers={subscribers} page={page} />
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
                <th className="w-48">Status</th>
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

function SubscribersTable({
    subscribers,
    page,
}: {
    subscribers: Subscriber[];
    page: PageMeta | null;
}) {
    return (
        <>
            <DataTable>
                <DataTableHead actions={false}>
                    <th>Email</th>
                    <th className="hidden w-36 sm:table-cell">Since</th>
                    <th className="w-48">Status</th>
                </DataTableHead>
                <tbody>
                    {subscribers.map((s) => (
                        <DataTableRow
                            key={s.id}
                            actions={false}
                            muted={s.status === 'unsubscribed'}
                        >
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
                        <DataTableEmpty colSpan={3}>
                            No subscribers yet.
                        </DataTableEmpty>
                    )}
                </tbody>
            </DataTable>
            {page && <Pagination page={page} />}
        </>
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
                {/* Sent campaigns are immutable, so they have no actions. */}
                <RowActions
                    label={`"${c.subject}"`}
                    actions={
                        draft
                            ? [
                                  {
                                      label: 'Edit',
                                      icon: Pencil,
                                      href: edit(c.id).url,
                                  },
                                  {
                                      label: `Send to ${activeCount} subscribers`,
                                      icon: Send,
                                      disabled: activeCount === 0,
                                      onSelect: () => {
                                          if (
                                              window.confirm(
                                                  `Send "${c.subject}" to ${activeCount} subscribers? This cannot be undone.`,
                                              )
                                          ) {
                                              router.post(
                                                  send(c.id).url,
                                                  {},
                                                  { preserveScroll: true },
                                              );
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
                                                  `Delete the draft "${c.subject}"?`,
                                              )
                                          ) {
                                              router.delete(destroy(c.id).url, {
                                                  preserveScroll: true,
                                              });
                                          }
                                      },
                                  },
                              ]
                            : []
                    }
                />
            </td>
            <td>
                {draft ? (
                    <Link
                        href={edit(c.id)}
                        className="font-medium text-foreground hover:underline"
                    >
                        {c.subject}
                    </Link>
                ) : (
                    <span className="font-medium">{c.subject}</span>
                )}
                <div className="text-muted-foreground">{c.date}</div>
            </td>
            <td>
                <Badge variant={draft ? 'outline' : 'secondary'}>
                    {c.statusLabel}
                </Badge>
                {c.sentAt && (
                    <div className="mt-1 text-muted-foreground">
                        {c.sentAt} · {c.recipientCount} recipients
                    </div>
                )}
            </td>
        </DataTableRow>
    );
}
