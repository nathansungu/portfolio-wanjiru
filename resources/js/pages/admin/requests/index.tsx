import { Head, router } from '@inertiajs/react';
import { CircleCheck, CircleDot, Mail } from 'lucide-react';
import {
    DataTable,
    DataTableEmpty,
    DataTableHead,
    DataTableRow,
    RowActions,
} from '@/components/admin/data-table';
import { RequestStatusBadge } from '@/components/booking/request-status-badge';
import { formatKes } from '@/lib/format';
import { status } from '@/routes/admin/requests';
import type { RequestStatusOption, ServiceRequest } from '@/types/services';

const COLUMNS = 5;

export default function AdminRequests({
    requests,
    statuses,
}: {
    requests: ServiceRequest[];
    statuses: RequestStatusOption[];
}) {
    return (
        <>
            <Head title="Requests" />
            <h1 className="mb-5 text-3xl">Service requests</h1>

            <DataTable>
                <DataTableHead>
                    <th>Client</th>
                    <th>Service</th>
                    <th className="hidden md:table-cell">Note</th>
                    <th className="w-32">Status</th>
                </DataTableHead>
                <tbody>
                    {requests.map((r) => (
                        <RequestRow
                            key={r.id}
                            request={r}
                            statuses={statuses}
                        />
                    ))}
                    {requests.length === 0 && (
                        <DataTableEmpty colSpan={COLUMNS}>
                            No requests yet. Requests from clients appear here.
                        </DataTableEmpty>
                    )}
                </tbody>
            </DataTable>
        </>
    );
}

function RequestRow({
    request: r,
    statuses,
}: {
    request: ServiceRequest;
    statuses: RequestStatusOption[];
}) {
    return (
        <DataTableRow muted={r.status === 'completed'}>
            <td>
                <RowActions
                    label={`${r.clientName}'s request for ${r.serviceName}`}
                    actions={[
                        {
                            label: 'Email client',
                            icon: Mail,
                            external: `mailto:${r.clientEmail}?subject=${encodeURIComponent(r.serviceName)}`,
                        },
                        ...statuses.map((s, i) => ({
                            label:
                                s.value === r.status
                                    ? `${s.label} (current)`
                                    : `Mark as ${s.label.toLowerCase()}`,
                            icon:
                                s.value === 'completed'
                                    ? CircleCheck
                                    : CircleDot,
                            disabled: s.value === r.status,
                            separated: i === 0,
                            onSelect: () =>
                                router.patch(
                                    status(r.id).url,
                                    { status: s.value },
                                    { preserveScroll: true },
                                ),
                        })),
                    ]}
                />
            </td>
            <td>
                <span className="font-medium text-foreground">
                    {r.clientName}
                </span>
                <div className="break-all text-muted-foreground">
                    {r.clientEmail}
                </div>
            </td>
            <td>
                {r.serviceName}
                <div className="text-muted-foreground">
                    {formatKes(r.priceKes)} · {r.date}
                </div>
                {/* The note column is hidden on small screens. */}
                {r.notes && (
                    <p className="mt-1 text-muted-foreground italic md:hidden">
                        “{r.notes}”
                    </p>
                )}
            </td>
            <td className="hidden max-w-64 md:table-cell">
                {r.notes ? (
                    <span className="whitespace-pre-line">{r.notes}</span>
                ) : (
                    <span className="text-muted-foreground">-</span>
                )}
            </td>
            <td>
                <RequestStatusBadge status={r.status} label={r.statusLabel} />
            </td>
        </DataTableRow>
    );
}
