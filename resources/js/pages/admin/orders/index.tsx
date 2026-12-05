import { Head, Link, router, useForm } from '@inertiajs/react';
import { Ban, Check, Copy, Eye, Mail, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    DataTable,
    DataTableEmpty,
    DataTableHead,
    DataTableRow,
    RowActions,
} from '@/components/admin/data-table';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { OrderStatusBadge } from '@/components/shop/order-status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatKes } from '@/lib/format';
import {
    approve,
    cancel,
    check,
    create,
    resendReceipt,
} from '@/routes/admin/orders';
import type { PageMeta } from '@/types/pagination';
import type { Option, Order } from '@/types/shop';

function OrderActions({
    order,
    onApprove,
    onView,
}: {
    order: Order;
    onApprove: () => void;
    onView: () => void;
}) {
    const pending = order.status === 'pending';
    const canApprove = pending || order.status === 'failed';

    const post = (url: string) =>
        router.post(url, {}, { preserveScroll: true, preserveState: true });

    const copyReference = () => {
        void navigator.clipboard
            .writeText(order.reference)
            .then(() => toast.success(`Copied ${order.reference}`));
    };

    return (
        <RowActions
            label={`order ${order.reference}`}
            actions={[
                { label: 'View details', icon: Eye, onSelect: onView },
                canApprove && {
                    label: 'Mark as paid…',
                    icon: Check,
                    onSelect: onApprove,
                },
                order.canCheckPayment && {
                    label: 'Check M-Pesa status',
                    icon: RefreshCw,
                    onSelect: () => post(check(order.id).url),
                },
                order.status === 'paid' && {
                    label: 'Resend receipt email',
                    icon: Mail,
                    onSelect: () => post(resendReceipt(order.id).url),
                },
                {
                    label: 'Copy reference',
                    icon: Copy,
                    onSelect: copyReference,
                },
                pending && {
                    label: 'Cancel order',
                    icon: Ban,
                    destructive: true,
                    separated: true,
                    onSelect: () => {
                        if (
                            window.confirm(
                                `Cancel order ${order.reference} for ${order.customerName}?`,
                            )
                        ) {
                            post(cancel(order.id).url);
                        }
                    },
                },
            ]}
        />
    );
}

function ApproveDialog({
    order,
    methods,
    onClose,
}: {
    order: Order | null;
    methods: Option[];
    onClose: () => void;
}) {
    const form = useForm({
        payment_method: methods[0]?.value ?? '',
        reference: '',
        notes: '',
    });

    const close = () => {
        form.reset();
        form.clearErrors();
        onClose();
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        if (!order) {
            return;
        }

        form.post(approve(order.id).url, {
            preserveScroll: true,
            onSuccess: close,
        });
    };

    return (
        <Dialog open={order !== null} onOpenChange={(open) => !open && close()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Mark order as paid</DialogTitle>
                        <DialogDescription>
                            {order &&
                                `${order.reference} · ${order.customerName} · ${formatKes(order.totalKes)}. `}
                            The books unlock and the client gets a receipt
                            email.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <Label htmlFor="approve_method">Paid by</Label>
                        <NativeSelect
                            id="approve_method"
                            value={form.data.payment_method}
                            onChange={(e) =>
                                form.setData('payment_method', e.target.value)
                            }
                        >
                            {methods.map((m) => (
                                <option key={m.value} value={m.value}>
                                    {m.label}
                                </option>
                            ))}
                        </NativeSelect>
                        <InputError message={form.errors.payment_method} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="approve_reference">
                            Receipt / reference{' '}
                            <span className="font-normal text-muted-foreground">
                                (optional)
                            </span>
                        </Label>
                        <Input
                            id="approve_reference"
                            placeholder="e.g. SLK4H7XYZ2"
                            value={form.data.reference}
                            onChange={(e) =>
                                form.setData('reference', e.target.value)
                            }
                        />
                        <InputError message={form.errors.reference} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="approve_notes">
                            Notes{' '}
                            <span className="font-normal text-muted-foreground">
                                (optional, only you see these)
                            </span>
                        </Label>
                        <Textarea
                            id="approve_notes"
                            rows={2}
                            value={form.data.notes}
                            onChange={(e) =>
                                form.setData('notes', e.target.value)
                            }
                        />
                        <InputError message={form.errors.notes} />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={close}>
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            variant="brand"
                            disabled={form.processing}
                        >
                            {form.processing && <Spinner />}
                            Mark as paid
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function DetailsDialog({
    order,
    onClose,
}: {
    order: Order | null;
    onClose: () => void;
}) {
    const rows: [string, string | null | undefined][] = order
        ? [
              ['Customer', `${order.customerName} (${order.customerEmail})`],
              ['Phone', order.phone],
              ['Payment', order.method],
              ['M-Pesa receipt', order.receipt],
              ['Reference', order.paymentReference],
              ['Failure reason', order.failureReason],
              ['Recorded by', order.recordedBy],
              ['Notes', order.notes],
          ]
        : [];

    return (
        <Dialog
            open={order !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent>
                {order && (
                    <>
                        <DialogHeader>
                            <DialogTitle className="flex items-center gap-3">
                                {order.reference}
                                <OrderStatusBadge
                                    status={order.status}
                                    label={order.statusLabel}
                                />
                            </DialogTitle>
                            <DialogDescription>{order.date}</DialogDescription>
                        </DialogHeader>

                        <ul className="grid gap-1.5 rounded-md border p-3 text-sm">
                            {order.items.map((i) => (
                                <li
                                    key={i.title}
                                    className="flex justify-between gap-3"
                                >
                                    <span>{i.title}</span>
                                    <span>{formatKes(i.priceKes)}</span>
                                </li>
                            ))}
                            <li className="mt-1 flex justify-between gap-3 border-t pt-2 font-semibold">
                                <span>Total</span>
                                <span>{formatKes(order.totalKes)}</span>
                            </li>
                        </ul>

                        <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-sm">
                            {rows
                                .filter(([, value]) => value)
                                .map(([label, value]) => (
                                    <div key={label} className="contents">
                                        <dt className="text-muted-foreground">
                                            {label}
                                        </dt>
                                        <dd className="break-words whitespace-pre-line">
                                            {value}
                                        </dd>
                                    </div>
                                ))}
                        </dl>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}

export default function AdminOrders({
    orders,
    page,
    manualMethods,
}: {
    orders: Order[];
    page: PageMeta;
    manualMethods: Option[];
}) {
    const [approving, setApproving] = useState<Order | null>(null);
    const [viewing, setViewing] = useState<Order | null>(null);

    return (
        <>
            <Head title="Orders" />
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-3xl">Orders</h1>
                <Button asChild variant="brand">
                    <Link href={create()}>New order</Link>
                </Button>
            </div>

            <DataTable>
                <DataTableHead>
                    <th>Order</th>
                    <th>Customer</th>
                    <th className="hidden lg:table-cell">Items</th>
                    <th className="hidden w-32 sm:table-cell">Total</th>
                    <th className="w-28">Status</th>
                </DataTableHead>
                <tbody>
                    {orders.map((o) => (
                        <DataTableRow
                            key={o.id}
                            muted={o.status === 'cancelled'}
                        >
                            <td>
                                <OrderActions
                                    order={o}
                                    onApprove={() => setApproving(o)}
                                    onView={() => setViewing(o)}
                                />
                            </td>
                            <td>
                                <button
                                    type="button"
                                    onClick={() => setViewing(o)}
                                    className="text-left font-medium text-foreground hover:underline"
                                >
                                    {o.reference}
                                </button>
                                <div className="text-muted-foreground">
                                    {o.date}
                                </div>
                                {/* Total is hidden on the smallest screens. */}
                                <div className="sm:hidden">
                                    {formatKes(o.totalKes)}
                                </div>
                            </td>
                            <td>
                                {o.customerName}
                                <div className="break-all text-muted-foreground">
                                    {o.customerEmail}
                                </div>
                            </td>
                            <td className="hidden lg:table-cell">
                                {o.items.map((i) => i.title).join(', ')}
                            </td>
                            <td className="hidden whitespace-nowrap sm:table-cell">
                                {formatKes(o.totalKes)}
                                <div className="text-muted-foreground">
                                    {o.method}
                                </div>
                            </td>
                            <td>
                                <OrderStatusBadge
                                    status={o.status}
                                    label={o.statusLabel}
                                />
                            </td>
                        </DataTableRow>
                    ))}
                    {orders.length === 0 && (
                        <DataTableEmpty colSpan={6}>
                            No orders yet.
                        </DataTableEmpty>
                    )}
                </tbody>
            </DataTable>
            <Pagination page={page} />

            <ApproveDialog
                order={approving}
                methods={manualMethods}
                onClose={() => setApproving(null)}
            />
            <DetailsDialog order={viewing} onClose={() => setViewing(null)} />
        </>
    );
}
