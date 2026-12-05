import { Head, Link, usePage } from '@inertiajs/react';
import { StatusBadge } from '@/components/booking/status-badge';
import { Button } from '@/components/ui/button';
import { formatKes } from '@/lib/format';
import { book } from '@/routes';
import { index as appointmentsIndex } from '@/routes/portal/appointments';
import { index as libraryIndex } from '@/routes/portal/library';
import {
    index as ordersIndex,
    show as orderShow,
} from '@/routes/portal/orders';
import { index as requestsIndex } from '@/routes/portal/requests';
import { index as shopIndex } from '@/routes/shop';
import type { Appointment } from '@/types/booking';
import type { ServiceRequest } from '@/types/services';
import type { Book, Order } from '@/types/shop';

export default function PortalDashboard({
    appointments,
    requests,
    library,
    orders,
}: {
    appointments: Appointment[];
    requests: ServiceRequest[];
    library: Book[];
    orders: Order[];
}) {
    const { auth } = usePage().props;
    const upcoming = appointments.filter((a) => a.canCancel);

    const tiles = [
        { n: orders.length, label: 'Recent orders', href: ordersIndex().url },
        { n: library.length, label: 'My books', href: libraryIndex().url },
        { n: requests.length, label: 'My requests', href: requestsIndex().url },
        {
            n: upcoming.length,
            label: 'Upcoming appointments',
            href: appointmentsIndex().url,
        },
    ];

    return (
        <>
            <Head title="My account" />
            <h1 className="mb-1 text-3xl">Hello, {auth.user.name}</h1>
            <p className="mb-6 text-muted-foreground">
                Everything you have bought, requested or booked is here.
            </p>

            <div className="mb-8 grid grid-cols-2 gap-3 lg:grid-cols-4">
                {tiles.map((t) => (
                    <Link
                        key={t.label}
                        href={t.href}
                        className="rounded-lg border bg-card p-4 transition hover:-translate-y-0.5 hover:shadow-md"
                    >
                        <b className="block font-serif text-2xl text-primary">
                            {t.n}
                        </b>
                        <span className="text-sm text-muted-foreground">
                            {t.label}
                        </span>
                    </Link>
                ))}
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <section className="rounded-lg border bg-card p-4">
                    <div className="mb-3 flex items-center justify-between">
                        <h2 className="text-xl">Next appointments</h2>
                        <Link
                            href={appointmentsIndex()}
                            className="text-sm text-brand-strong underline"
                        >
                            View all
                        </Link>
                    </div>
                    {upcoming.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Nothing booked.{' '}
                            <Link
                                href={book()}
                                className="text-brand-strong underline"
                            >
                                Book a consultation
                            </Link>
                        </p>
                    ) : (
                        <ul className="grid gap-2 text-sm">
                            {upcoming.slice(0, 3).map((a) => (
                                <li
                                    key={a.id}
                                    className="flex items-center justify-between gap-2"
                                >
                                    <span>
                                        {a.type}
                                        <span className="block text-muted-foreground">
                                            {a.when}
                                        </span>
                                    </span>
                                    <StatusBadge
                                        status={a.status}
                                        label={a.statusLabel}
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="rounded-lg border bg-card p-4">
                    <div className="mb-3 flex items-center justify-between">
                        <h2 className="text-xl">Recent orders</h2>
                        <Link
                            href={ordersIndex()}
                            className="text-sm text-brand-strong underline"
                        >
                            View all
                        </Link>
                    </div>
                    {orders.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No orders yet.{' '}
                            <Link
                                href={shopIndex()}
                                className="text-brand-strong underline"
                            >
                                Visit the shop
                            </Link>
                        </p>
                    ) : (
                        <ul className="grid gap-2 text-sm">
                            {orders.slice(0, 3).map((o) => (
                                <li
                                    key={o.id}
                                    className="flex items-center justify-between gap-2"
                                >
                                    <Link
                                        href={orderShow(o.id)}
                                        className="text-brand-strong underline"
                                    >
                                        {o.reference}
                                    </Link>
                                    <span>
                                        {formatKes(o.totalKes)} ·{' '}
                                        {o.statusLabel}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="rounded-lg border bg-card p-4">
                    <div className="mb-3 flex items-center justify-between">
                        <h2 className="text-xl">My library</h2>
                        <Link
                            href={libraryIndex()}
                            className="text-sm text-brand-strong underline"
                        >
                            View all
                        </Link>
                    </div>
                    {library.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No books yet.
                        </p>
                    ) : (
                        <ul className="grid gap-1 text-sm">
                            {library.slice(0, 4).map((b) => (
                                <li key={b.id}>{b.title}</li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="rounded-lg border bg-card p-4">
                    <div className="mb-3 flex items-center justify-between">
                        <h2 className="text-xl">Service requests</h2>
                        <Link
                            href={requestsIndex()}
                            className="text-sm text-brand-strong underline"
                        >
                            View all
                        </Link>
                    </div>
                    {requests.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No requests yet.
                        </p>
                    ) : (
                        <ul className="grid gap-1 text-sm">
                            {requests.slice(0, 4).map((r) => (
                                <li
                                    key={r.id}
                                    className="flex justify-between gap-2"
                                >
                                    {r.serviceName}
                                    <span className="text-muted-foreground">
                                        {r.statusLabel}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>

            <div className="mt-6">
                <Button asChild variant="brand">
                    <Link href={shopIndex()}>Browse the shop</Link>
                </Button>
            </div>
        </>
    );
}
