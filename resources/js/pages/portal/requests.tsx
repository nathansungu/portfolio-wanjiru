import { EmptyState } from '@/components/empty-state';
import { ClipboardList } from 'lucide-react';
import { OrdersTabs } from '@/components/portal/orders-tabs';
import { Head } from '@inertiajs/react';
import { RequestStatusBadge } from '@/components/booking/request-status-badge';
import { formatKes } from '@/lib/format';
import { index as servicesIndex } from '@/routes/services';
import type { ServiceRequest } from '@/types/services';

export default function Requests({ requests }: { requests: ServiceRequest[] }) {
    return (
        <>
            <Head title="Service orders" />
            <h1 className="mb-4 text-3xl">Orders</h1>
            <OrdersTabs />
            {requests.length === 0 ? (
                <EmptyState
                    icon={ClipboardList}
                    title="No requests yet"
                    text="Request a fixed-price service and track its progress here."
                    action={{ label: 'Browse services', href: servicesIndex() }}
                />
            ) : (
                <div className="overflow-x-auto">
                    <table className="w-full border-collapse bg-card text-sm">
                        <thead>
                            <tr className="border-b text-left">
                                <th className="p-2.5">Service</th>
                                <th className="p-2.5">Date</th>
                                <th className="p-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {requests.map((r) => (
                                <tr key={r.id} className="border-b">
                                    <td className="p-2.5">
                                        {r.serviceName}
                                        {r.priceKes !== null && (
                                            <div className="text-muted-foreground">
                                                {formatKes(r.priceKes)}
                                            </div>
                                        )}
                                    </td>
                                    <td className="p-2.5">{r.date}</td>
                                    <td className="p-2.5">
                                        <RequestStatusBadge
                                            status={r.status}
                                            label={r.statusLabel}
                                        />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </>
    );
}
