import { Head, Link, useForm } from '@inertiajs/react';
import { ClientSearch } from '@/components/admin/client-search';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatKes } from '@/lib/format';
import { index, store } from '@/routes/admin/requests';
import type { RequestStatusOption, ServiceOption } from '@/types/services';
import type { ClientOption } from '@/types/shop';

export default function CreateRequest({
    clients,
    services,
    statuses,
    selectedClientId,
}: {
    clients: ClientOption[];
    selectedClientId: number | null;
    services: ServiceOption[];
    statuses: RequestStatusOption[];
}) {
    const form = useForm({
        user_id: selectedClientId ? String(selectedClientId) : '',
        service_id: '',
        status: 'submitted',
        notes: '',
    });

    const service = services.find((s) => String(s.id) === form.data.service_id);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post(store().url);
    };

    return (
        <>
            <Head title="New request" />
            <p className="mb-3">
                <Link
                    href={index()}
                    className="text-brand-strong underline underline-offset-4"
                >
                    Back to requests
                </Link>
            </p>
            <h1 className="mb-1 text-3xl">New request</h1>
            <p className="mb-5 text-muted-foreground">
                Open a service request for a client, for example after a call.
                They are emailed and can follow it in their account, exactly
                like a request they made themselves.
            </p>

            <form onSubmit={submit} className="grid max-w-160 gap-5">
                <ClientSearch
                    clients={clients}
                    value={form.data.user_id}
                    error={form.errors.user_id}
                    onChange={(id) => form.setData('user_id', id)}
                />

                <section className="grid gap-4 rounded border bg-card p-5">
                    <h2 className="text-lg">Service</h2>

                    <div className="grid gap-2">
                        <Label htmlFor="service_id">Service</Label>
                        <NativeSelect
                            id="service_id"
                            value={form.data.service_id}
                            onChange={(e) =>
                                form.setData('service_id', e.target.value)
                            }
                        >
                            <option value="">Choose a service</option>
                            {services.map((s) => (
                                <option key={s.id} value={s.id}>
                                    {s.name} · {formatKes(s.priceKes)}
                                    {s.published ? '' : ' (hidden from public)'}
                                </option>
                            ))}
                        </NativeSelect>
                        <InputError message={form.errors.service_id} />
                        {service && (
                            <p className="text-sm text-muted-foreground">
                                Charged at the catalogue price,{' '}
                                {formatKes(service.priceKes)}.
                                {!service.published &&
                                    ' This service is hidden from the public, but you can still open requests for it.'}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-2 sm:max-w-1/2">
                        <Label htmlFor="status">Starting status</Label>
                        <NativeSelect
                            id="status"
                            value={form.data.status}
                            onChange={(e) =>
                                form.setData('status', e.target.value)
                            }
                        >
                            {statuses.map((s) => (
                                <option key={s.value} value={s.value}>
                                    {s.label}
                                </option>
                            ))}
                        </NativeSelect>
                        <InputError message={form.errors.status} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="notes">
                            Notes{' '}
                            <span className="font-normal text-muted-foreground">
                                (optional, e.g. what was agreed)
                            </span>
                        </Label>
                        <Textarea
                            id="notes"
                            rows={3}
                            value={form.data.notes}
                            onChange={(e) =>
                                form.setData('notes', e.target.value)
                            }
                        />
                        <InputError message={form.errors.notes} />
                    </div>
                </section>

                <div className="flex gap-3">
                    <Button
                        type="submit"
                        variant="brand"
                        disabled={
                            form.processing ||
                            services.length === 0 ||
                            form.data.user_id === ''
                        }
                    >
                        {form.processing && <Spinner />}
                        Open request and email client
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={index()}>Cancel</Link>
                    </Button>
                </div>
            </form>
        </>
    );
}
