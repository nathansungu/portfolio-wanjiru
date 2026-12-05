import { Seo } from '@/components/site/seo';
import { Link, usePage } from '@inertiajs/react';
import { Section } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { book, dashboard } from '@/routes';
import type { Appointment } from '@/types/booking';

export default function BookingConfirmed({
    appointment,
    accountCreated,
}: {
    appointment: Appointment;
    accountCreated: boolean;
}) {
    const user = (usePage().props.auth as { user: unknown }).user;

    return (
        <>
            <Seo />
            <Section>
                <h1 className="mb-3 text-4xl">You are booked</h1>
                <p className="mb-3 max-w-prose">
                    {appointment.type} on <b>{appointment.when} EAT</b>. A
                    confirmation has been sent to {appointment.email}.
                </p>
                {accountCreated && (
                    <p className="mb-3 max-w-prose rounded border border-l-4 border-l-brand bg-card p-3">
                        We created an account for you. Check your email for a
                        link to set your password, then log in next time to see
                        or cancel your bookings.
                    </p>
                )}
                <div className="mt-5 flex flex-wrap gap-3">
                    <Button asChild variant="brand">
                        <a
                            href={appointment.calendarUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Add to Google Calendar
                        </a>
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={book()}>Book another</Link>
                    </Button>
                    {user ? (
                        <Button asChild variant="outline">
                            <Link href={dashboard()}>My account</Link>
                        </Button>
                    ) : null}
                </div>
            </Section>
        </>
    );
}
