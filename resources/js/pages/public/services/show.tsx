import { Seo } from '@/components/site/seo';
import { Form, Link, usePage } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import InputError from '@/components/input-error';
import { RequestStatusBadge } from '@/components/booking/request-status-badge';
import { Section } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatKes } from '@/lib/format';
import { dashboard } from '@/routes';
import { store } from '@/routes/portal/requests';
import { index, request } from '@/routes/services';
import type { Service, ServiceRequest } from '@/types/services';

export default function ServiceShow({
    service,
    openRequest,
}: {
    service: Service;
    openRequest: ServiceRequest | null;
}) {
    // `auth.user` is null for guests at runtime, even though the shared type says otherwise.
    const user = (usePage().props.auth as { user: unknown }).user;

    return (
        <>
            <Seo />
            <Section>
                <p className="mb-3">
                    <Link
                        href={index()}
                        className="text-brand-strong underline underline-offset-4"
                    >
                        Back to services
                    </Link>
                </p>
                <h1 className="mb-2 text-4xl">{service.name}</h1>
                {service.priceKes !== null ? (
                    <p className="mb-3 font-serif text-2xl font-semibold text-primary">
                        {formatKes(service.priceKes)}
                    </p>
                ) : (
                    <p className="mb-3 text-muted-foreground">
                        The fee depends on the size of the job. I confirm it
                        with you before any work starts.
                    </p>
                )}
                <p className="mb-8 max-w-prose">{service.description}</p>

                <div className="grid gap-8 md:grid-cols-2">
                    <div>
                        <h2 className="mb-2 text-2xl">What is included</h2>
                        <ul className="mb-4 list-disc space-y-1 pl-5">
                            {service.inclusions.map((x) => (
                                <li key={x}>{x}</li>
                            ))}
                        </ul>
                        <p>
                            <b>Turnaround:</b> {service.turnaround}
                        </p>
                    </div>

                    <div className="max-w-140 rounded border bg-card p-5">
                        {!user ? (
                            <>
                                <h2 className="mb-2 text-2xl">
                                    Request this service
                                </h2>
                                <p className="mb-4">
                                    Log in or create a free account so we can
                                    keep your request on record.
                                </p>
                                <Button asChild>
                                    <Link href={request(service.slug)}>
                                        Log in to request
                                    </Link>
                                </Button>
                            </>
                        ) : openRequest ? (
                            <>
                                <h2 className="mb-2 text-2xl">Request sent</h2>
                                <p>
                                    Status:{' '}
                                    <RequestStatusBadge
                                        status={openRequest.status}
                                        label={openRequest.statusLabel}
                                    />
                                    . Track it in{' '}
                                    <Link
                                        href={dashboard()}
                                        className="text-brand-strong underline"
                                    >
                                        your account
                                    </Link>
                                    .
                                </p>
                            </>
                        ) : (
                            <Form
                                {...store.form(service.slug)}
                                options={{ preserveScroll: true }}
                                className="grid gap-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <h2 className="text-2xl">
                                            Request this service
                                        </h2>
                                        <div className="grid gap-2">
                                            <Label htmlFor="notes">
                                                Notes for me (optional)
                                            </Label>
                                            <Textarea
                                                id="notes"
                                                name="notes"
                                                rows={4}
                                                placeholder="Tell me about your business"
                                            />
                                            <InputError
                                                message={errors.notes}
                                            />
                                        </div>
                                        <Button
                                            disabled={processing}
                                            className="justify-self-start"
                                        >
                                            {processing && (
                                                <LoaderCircle className="animate-spin" />
                                            )}
                                            Send request
                                        </Button>
                                    </>
                                )}
                            </Form>
                        )}
                    </div>
                </div>
            </Section>
        </>
    );
}
