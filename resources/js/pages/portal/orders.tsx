import { EmptyState } from '@/components/empty-state';
import { Receipt } from 'lucide-react';
import { OrdersTabs } from '@/components/portal/orders-tabs';
import { Head, Link } from '@inertiajs/react';
import { Pagination } from '@/components/pagination';
import { formatKes } from '@/lib/format';
import { show } from '@/routes/portal/orders';
import { index as shopIndex } from '@/routes/shop';
import type { PageMeta } from '@/types/pagination';
import type { Order } from '@/types/shop';

export default function Orders({
    orders,
    page,
}: {
    orders: Order[];
    page: PageMeta;
}) {
    return (
        <>
            <Head title="Book orders" />
            <h1 className="mb-4 text-3xl">Orders</h1>
            <OrdersTabs />
            {orders.length === 0 ? (
                <EmptyState
                    icon={Receipt}
                    title="No orders yet"
                    text="Your receipts and payment status will show here."
                    action={{ label: 'Visit the shop', href: shopIndex() }}
                />
            ) : (
                <div className="overflow-x-auto">
                    <table className="w-full border-collapse bg-card text-sm">
                        <thead>
                            <tr className="border-b text-left">
                                <th className="p-2.5">Order</th>
                                <th className="p-2.5">Items</th>
                                <th className="p-2.5">Total</th>
                                <th className="p-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {orders.map((o) => (
                                <tr key={o.id} className="border-b align-top">
                                    <td className="p-2.5">
                                        <Link
                                            href={show(o.id)}
                                            className="text-brand-strong underline"
                                        >
                                            {o.reference}
                                        </Link>
                                        <div className="text-muted-foreground">
                                            {o.date}
                                        </div>
                                    </td>
                                    <td className="p-2.5">
                                        {o.items.map((i) => i.title).join(', ')}
                                    </td>
                                    <td className="p-2.5">
                                        {formatKes(o.totalKes)}
                                    </td>
                                    <td className="p-2.5">{o.statusLabel}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            <Pagination page={page} />
        </>
    );
}
