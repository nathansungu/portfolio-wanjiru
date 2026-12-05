import { Head, Link, router } from '@inertiajs/react';
import { useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { formatKes } from '@/lib/format';
import { dashboard } from '@/routes';
import { index as cartIndex } from '@/routes/portal/cart';
import type { Order } from '@/types/shop';

export default function OrderPage({ order }: { order: Order }) {
    const paid = order.status === 'paid';
    const pending = order.status === 'pending';
    const cancelled = order.status === 'cancelled';
    const unpaid = order.status === 'failed' || cancelled;

    // Safaricom confirms asynchronously: poll until the order settles.
    useEffect(() => {
        if (!pending) {
            return;
        }

        const id = window.setInterval(
            () => router.reload({ only: ['order'] }),
            3000,
        );

        return () => window.clearInterval(id);
    }, [pending]);

    return (
        <>
            <Head title={`Order ${order.reference}`} />
            <div className="max-w-170">
                <h1 className="mb-2 text-3xl">
                    {paid
                        ? 'Thank you for your order'
                        : pending
                          ? 'Waiting for your M-Pesa payment'
                          : cancelled
                            ? 'Order cancelled'
                            : 'Payment not completed'}
                </h1>
                <p className="mb-6 text-muted-foreground">
                    {order.reference} · {order.date} · {order.method}
                </p>

                <div className="mb-6 rounded-lg border bg-card p-5">
                    <ul className="mb-3 grid gap-2">
                        {order.items.map((i) => (
                            <li
                                key={i.title}
                                className="flex justify-between gap-3"
                            >
                                <span>{i.title}</span>
                                <span>{formatKes(i.priceKes)}</span>
                            </li>
                        ))}
                    </ul>
                    <p className="flex justify-between border-t pt-3 text-lg">
                        <span>Total</span>
                        <b>{formatKes(order.totalKes)}</b>
                    </p>
                </div>

                {pending && (
                    <p className="mb-4" role="status">
                        We sent an M-Pesa prompt to {order.phone}. Enter your
                        PIN on your phone to approve it. This page updates by
                        itself.
                    </p>
                )}
                {order.status === 'failed' && (
                    <p className="mb-4 text-destructive" role="alert">
                        {order.failureReason ??
                            'The payment did not go through.'}{' '}
                        Your cart is unchanged, so you can try again.
                    </p>
                )}
                {cancelled && (
                    <p className="mb-4 text-muted-foreground" role="status">
                        This order was cancelled and nothing was charged. If you
                        think this is a mistake, please contact us.
                    </p>
                )}
                {paid && (
                    <p className="mb-4">
                        A receipt was emailed to {order.customerEmail}. Your
                        books are in your library.
                    </p>
                )}
                {paid && order.receipt && (
                    <p className="mb-4 text-sm text-muted-foreground">
                        M-Pesa receipt: {order.receipt}
                    </p>
                )}
                {unpaid ? (
                    <Button asChild variant="brand">
                        <Link href={cartIndex()}>Back to cart</Link>
                    </Button>
                ) : (
                    <Button asChild variant="brand">
                        <Link href={dashboard()}>Go to my library</Link>
                    </Button>
                )}
            </div>
        </>
    );
}
