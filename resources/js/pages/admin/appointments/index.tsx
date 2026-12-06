import { Head, Link, router } from '@inertiajs/react';
import { Ban, Mail, Phone, Plus } from 'lucide-react';
import { useState } from 'react';
import {
    DataTable,
    DataTableEmpty,
    DataTableHead,
    DataTableRow,
    RowActions,
} from '@/components/admin/data-table';
import { StatusBadge as AppointmentStatusBadge } from '@/components/booking/status-badge';
import { cn } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import { cancel, create } from '@/routes/admin/appointments';
import type { Appointment } from '@/types/booking';

const COLUMNS = 5;

function Table({ rows, empty }: { rows: Appointment[]; empty: string }) {
    return (
        <DataTable>
            <DataTableHead>
                <th>Client</th>
                <th>What</th>
                <th className="hidden w-44 md:table-cell">When</th>
                <th className="w-28">Status</th>
            </DataTableHead>
            <tbody>
                {rows.map((a) => (
                    <AppointmentRow key={a.id} appointment={a} />
                ))}
                {rows.length === 0 && (
                    <DataTableEmpty colSpan={COLUMNS}>{empty}</DataTableEmpty>
                )}
            </tbody>
        </DataTable>
    );
}

function AppointmentRow({ appointment: a }: { appointment: Appointment }) {
    return (
        <DataTableRow muted={a.status === 'cancelled'}>
            <td>
                <RowActions
                    label={`the appointment with ${a.name}`}
                    actions={[
                        {
                            label: 'Email client',
                            icon: Mail,
                            external: `mailto:${a.email}`,
                        },
                        !!a.phone && {
                            label: 'Call client',
                            icon: Phone,
                            external: `tel:${a.phone.replace(/\s+/g, '')}`,
                        },
                        a.canCancel && {
                            label: 'Cancel appointment',
                            icon: Ban,
                            destructive: true,
                            separated: true,
                            onSelect: () => {
                                if (
                                    window.confirm(
                                        `Cancel the appointment with ${a.name} (${a.when})? The client is emailed and the slot opens up again.`,
                                    )
                                ) {
                                    router.post(
                                        cancel(a.id).url,
                                        {},
                                        {
                                            preserveScroll: true,
                                            preserveState: true,
                                        },
                                    );
                                }
                            },
                        },
                    ]}
                />
            </td>
            <td>
                <span className="font-medium text-foreground">{a.name}</span>
                <div className="break-all text-muted-foreground">{a.email}</div>
                {a.phone && (
                    <div className="text-muted-foreground">{a.phone}</div>
                )}
                {a.addedByOwner && (
                    <div className="mt-0.5 text-xs text-muted-foreground">
                        Added by you
                    </div>
                )}
            </td>
            <td>
                {a.type} ({a.durationMinutes} min)
                <div className="text-muted-foreground">{a.mode}</div>
                {/* The When column is hidden on small screens. */}
                <div className="font-medium md:hidden">{a.when}</div>
                {a.notes && (
                    <div className="mt-1 max-w-72 text-muted-foreground italic">
                        “{a.notes}”
                    </div>
                )}
            </td>
            <td className="hidden whitespace-nowrap md:table-cell">{a.when}</td>
            <td>
                <AppointmentStatusBadge
                    status={a.status}
                    label={a.statusLabel}
                />
            </td>
        </DataTableRow>
    );
}

type Filter = 'all' | 'upcoming' | 'past' | 'cancelled';

const EMPTY: Record<Filter, string> = {
    all: 'No appointments yet. Bookings made on the Book page appear here.',
    upcoming:
        'No upcoming appointments. Bookings made on the Book page appear here.',
    past: 'No past appointments yet.',
    cancelled: 'No cancelled appointments.',
};

export default function AdminAppointments({
    upcoming,
    past,
}: {
    upcoming: Appointment[];
    past: Appointment[];
}) {
    const [filter, setFilter] = useState<Filter>('upcoming');

    const lists: Record<Filter, Appointment[]> = {
        all: [...upcoming, ...past],
        upcoming,
        past: past.filter((a) => a.status !== 'cancelled'),
        cancelled: past.filter((a) => a.status === 'cancelled'),
    };

    const tabs: { value: Filter; label: string }[] = [
        { value: 'all', label: 'All' },
        { value: 'upcoming', label: 'Upcoming' },
        { value: 'past', label: 'Past' },
        { value: 'cancelled', label: 'Cancelled' },
    ];

    return (
        <>
            <Head title="Appointments" />
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-3xl">Appointments</h1>
                <Button asChild variant="brand">
                    <Link href={create()}>
                        <Plus />
                        New appointment
                    </Link>
                </Button>
            </div>

            <div
                role="tablist"
                aria-label="Filter appointments"
                className="mb-3 flex flex-wrap gap-6"
            >
                {tabs.map((tab) => {
                    const active = filter === tab.value;

                    return (
                        <button
                            key={tab.value}
                            type="button"
                            role="tab"
                            aria-selected={active}
                            onClick={() => setFilter(tab.value)}
                            className={cn(
                                'text-sm font-medium underline-offset-8 transition-colors',
                                active
                                    ? 'text-foreground underline decoration-brand decoration-2'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {tab.label}{' '}
                            <span className="text-muted-foreground tabular-nums">
                                ({lists[tab.value].length})
                            </span>
                        </button>
                    );
                })}
            </div>

            <Table rows={lists[filter]} empty={EMPTY[filter]} />
        </>
    );
}
