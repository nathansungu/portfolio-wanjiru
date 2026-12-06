import { Head, Link, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { index, store, update } from '@/routes/admin/services';
import type { Service } from '@/types/services';

export default function ServiceForm({ service }: { service: Service | null }) {
    const form = useForm({
        name: service?.name ?? '',
        description: service?.description ?? '',
        price_kes: service ? String(service.priceKes ?? '') : '',
        turnaround: service?.turnaround ?? '',
        // One inclusion per line in the UI; sent as a list.
        inclusions: service?.inclusions.join('\n') ?? '',
        is_published: service?.published ?? true,
    });

    const errors = form.errors as Record<string, string>;
    const inclusionError =
        errors.inclusions ??
        Object.entries(errors).find(([k]) => k.startsWith('inclusions.'))?.[1];

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        form.transform((d) => ({
            ...d,
            inclusions: d.inclusions
                .split('\n')
                .map((l) => l.trim())
                .filter(Boolean),
        }));

        if (service) {
            form.put(update(service.id).url);
        } else {
            form.post(store().url);
        }
    };

    return (
        <>
            <Head title={service ? 'Edit service' : 'Add a service'} />
            <p className="mb-3">
                <Link
                    href={index()}
                    className="text-brand-strong underline underline-offset-4"
                >
                    Back to services
                </Link>
            </p>
            <h1 className="mb-4 text-3xl">
                {service ? 'Edit service' : 'Add a service'}
            </h1>

            <form
                onSubmit={submit}
                className="grid max-w-160 gap-4 rounded border bg-card p-5"
            >
                <div className="grid gap-2">
                    <Label htmlFor="name">Name</Label>
                    <Input
                        id="name"
                        value={form.data.name}
                        onChange={(e) => form.setData('name', e.target.value)}
                    />
                    <InputError message={form.errors.name} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="price_kes">Price (KES)</Label>
                    <Input
                        id="price_kes"
                        type="number"
                        min={1}
                        value={form.data.price_kes}
                        onChange={(e) =>
                            form.setData('price_kes', e.target.value)
                        }
                    />
                    <InputError message={form.errors.price_kes} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="turnaround">Turnaround</Label>
                    <Input
                        id="turnaround"
                        placeholder="e.g. 3 working days"
                        value={form.data.turnaround}
                        onChange={(e) =>
                            form.setData('turnaround', e.target.value)
                        }
                    />
                    <InputError message={form.errors.turnaround} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="description">Description</Label>
                    <Textarea
                        id="description"
                        rows={3}
                        value={form.data.description}
                        onChange={(e) =>
                            form.setData('description', e.target.value)
                        }
                    />
                    <InputError message={form.errors.description} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="inclusions">
                        What is included (one per line)
                    </Label>
                    <Textarea
                        id="inclusions"
                        rows={5}
                        value={form.data.inclusions}
                        onChange={(e) =>
                            form.setData('inclusions', e.target.value)
                        }
                    />
                    <InputError message={inclusionError} />
                </div>

                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={form.data.is_published}
                        onChange={(e) =>
                            form.setData('is_published', e.target.checked)
                        }
                    />
                    Published (visible on the public site)
                </label>

                <div className="flex gap-2">
                    <Button disabled={form.processing}>
                        {service ? 'Save changes' : 'Add service'}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={index()}>Cancel</Link>
                    </Button>
                </div>
            </form>
        </>
    );
}
