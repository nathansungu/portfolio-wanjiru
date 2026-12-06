import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Eye, EyeOff, ExternalLink, Pencil, Plus, Trash2 } from 'lucide-react';
import {
    DataTable,
    DataTableEmpty,
    DataTableHead,
    DataTableRow,
    RowActions,
    StatusBadge,
} from '@/components/admin/data-table';
import { Button } from '@/components/ui/button';
import { formatKes } from '@/lib/format';
import {
    create,
    destroy,
    edit,
    pricesVisibility,
    publish,
} from '@/routes/admin/services';
import { show } from '@/routes/services';
import type { Service } from '@/types/services';

const COLUMNS = 4;

export default function AdminServices({
    services,
    pricesPublic,
}: {
    services: Service[];
    pricesPublic: boolean;
}) {
    return (
        <>
            <Head title="Services" />
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-3xl">Services</h1>
                <Button asChild>
                    <Link href={create()}>
                        <Plus /> Add a service
                    </Link>
                </Button>
            </div>

            <PricesVisibility pricesPublic={pricesPublic} />

            <DataTable>
                <DataTableHead>
                    <th>Service</th>
                    <th className="w-32">Price</th>
                    <th className="w-28">Status</th>
                </DataTableHead>
                <tbody>
                    {services.map((s) => (
                        <ServiceRow key={s.id} service={s} />
                    ))}
                    {services.length === 0 && (
                        <DataTableEmpty colSpan={COLUMNS}>
                            No services yet. Add one so clients can request it.
                        </DataTableEmpty>
                    )}
                </tbody>
            </DataTable>
        </>
    );
}

function ServiceRow({ service: s }: { service: Service }) {
    const opts = { preserveScroll: true };

    return (
        <DataTableRow muted={!s.published}>
            <td>
                <RowActions
                    label={`"${s.name}"`}
                    actions={[
                        { label: 'Edit', icon: Pencil, href: edit(s.id).url },
                        s.published && {
                            label: 'View on site',
                            icon: ExternalLink,
                            external: show(s.slug).url,
                        },
                        {
                            label: s.published ? 'Unpublish' : 'Publish',
                            icon: s.published ? EyeOff : Eye,
                            onSelect: () =>
                                router.patch(
                                    publish(s.id).url,
                                    { published: !s.published },
                                    opts,
                                ),
                        },
                        {
                            label: 'Delete',
                            icon: Trash2,
                            destructive: true,
                            separated: true,
                            onSelect: () => {
                                if (
                                    window.confirm(
                                        `Delete "${s.name}"? It leaves the site, but existing requests keep their records.`,
                                    )
                                ) {
                                    router.delete(destroy(s.id).url, opts);
                                }
                            },
                        },
                    ]}
                />
            </td>
            <td>
                <Link
                    href={edit(s.id)}
                    className="font-medium text-foreground hover:underline"
                >
                    {s.name}
                </Link>
                <div className="text-muted-foreground">{s.turnaround}</div>
            </td>
            <td className="whitespace-nowrap">
                {s.priceKes !== null && formatKes(s.priceKes)}
            </td>
            <td>
                <StatusBadge
                    on={s.published}
                    onLabel="Published"
                    offLabel="Hidden"
                />
            </td>
        </DataTableRow>
    );
}

/** Site-wide switch: are service prices shown to visitors and clients? */
function PricesVisibility({ pricesPublic }: { pricesPublic: boolean }) {
    const [saving, setSaving] = useState(false);

    return (
        <div className="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-card p-4">
            <div className="max-w-xl">
                <p className="font-medium">
                    {pricesPublic
                        ? 'Prices are shown on the site'
                        : 'Prices are hidden from visitors and clients'}
                </p>
                <p className="text-sm text-muted-foreground">
                    {pricesPublic
                        ? 'Visitors see each service’s price, and clients see it on their requests and emails.'
                        : 'Service pages say the fee is confirmed before work starts. You still see every price here and on requests.'}
                </p>
            </div>
            <Button
                variant={pricesPublic ? 'outline' : 'brand'}
                disabled={saving}
                onClick={() =>
                    router.put(
                        pricesVisibility().url,
                        { public: !pricesPublic },
                        {
                            preserveScroll: true,
                            onStart: () => setSaving(true),
                            onFinish: () => setSaving(false),
                        },
                    )
                }
            >
                {pricesPublic ? <EyeOff /> : <Eye />}
                {pricesPublic ? 'Hide prices' : 'Show prices on the site'}
            </Button>
        </div>
    );
}
