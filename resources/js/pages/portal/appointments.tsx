import { EmptyState } from '@/components/empty-state';
import { CalendarDays } from 'lucide-react';
import { Head, Link } from '@inertiajs/react';
import { StatusBadge } from '@/components/booking/status-badge';
import { Button } from '@/components/ui/button';
import { book } from '@/routes';
import { cancel } from '@/routes/portal/appointments';
import type { Appointment } from '@/types/booking';

export default function Appointments({
    appointments,
}: {
    appointments: Appointment[];
}) {
    return (
        <>
            <Head title="My appointments" />
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-3xl">My appointments</h1>
                <Button asChild variant="brand">
                    <Link href={book()}>Book a consultation</Link>
                </Button>
            </div>
            {appointments.length === 0 ? (
                <EmptyState
                    icon={CalendarDays}
                    title="No appointments yet"
                    text="Book a consultation and it will appear here with a reminder before it starts."
                    action={{ label: 'Book a consultation', href: book() }}
                />
            ) : (
                <div className="overflow-x-auto">
                    <table className="w-full border-collapse bg-card text-sm">
                        <thead>
                            <tr className="border-b text-left">
                                <th className="p-2.5">What</th>
                                <th className="p-2.5">When</th>
                                <th className="p-2.5">Status</th>
                                <th className="p-2.5" />
                            </tr>
                        </thead>
                        <tbody>
                            {appointments.map((a) => (
                                <tr key={a.id} className="border-b align-top">
                                    <td className="p-2.5">
                                        {a.type}
                                        <div className="text-muted-foreground">
                                            {a.mode}
                                        </div>
                                    </td>
                                    <td className="p-2.5">{a.when}</td>
                                    <td className="p-2.5">
                                        <StatusBadge
                                            status={a.status}
                                            label={a.statusLabel}
                                        />
                                    </td>
                                    <td className="p-2.5">
                                        {a.canCancel && (
                                            <Button
                                                asChild
                                                variant="outline"
                                                size="sm"
                                            >
                                                <Link
                                                    href={cancel(a.id)}
                                                    as="button"
                                                    preserveScroll
                                                    onBefore={() =>
                                                        window.confirm(
                                                            'Cancel this appointment?',
                                                        )
                                                    }
                                                >
                                                    Cancel
                                                </Link>
                                            </Button>
                                        )}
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
