import { Head, router, useForm } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    Eye,
    EyeOff,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import {
    DataTable,
    DataTableEmpty,
    DataTableHead,
    DataTableRow,
    RowActions,
    StatusBadge,
} from '@/components/admin/data-table';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
    destroy,
    move,
    publish,
    store,
    update,
} from '@/routes/admin/testimonials';
import type { Testimonial } from '@/types/site';

type Editing = number | 'new' | null;

const COLUMNS = 4;

export default function AdminTestimonials({
    testimonials,
    homeLimit,
}: {
    testimonials: Testimonial[];
    homeLimit: number;
}) {
    const [editing, setEditing] = useState<Editing>(null);

    // Published testimonials past the home-page limit are saved but not shown.
    const overLimit = new Set(
        testimonials
            .filter((t) => t.published)
            .slice(homeLimit)
            .map((t) => t.id),
    );

    return (
        <>
            <Head title="Testimonials" />
            <div className="mb-2 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-3xl">Testimonials</h1>
                <Button
                    onClick={() => setEditing('new')}
                    disabled={editing === 'new'}
                >
                    <Plus /> Add testimonial
                </Button>
            </div>
            <p className="mb-5 max-w-190 text-sm text-muted-foreground">
                What clients say about working with you. The home page shows the
                first {homeLimit} that are shown, in this order. Only publish
                quotes your clients agreed to share.
            </p>

            <DataTable>
                <DataTableHead>
                    <th>Testimonial</th>
                    <th className="hidden w-52 md:table-cell">Client</th>
                    <th className="w-28">Status</th>
                </DataTableHead>
                <tbody>
                    {editing === 'new' && (
                        <EditorRow
                            testimonial={null}
                            onDone={() => setEditing(null)}
                        />
                    )}

                    {testimonials.map((t, i) =>
                        editing === t.id ? (
                            <EditorRow
                                key={t.id}
                                testimonial={t}
                                onDone={() => setEditing(null)}
                            />
                        ) : (
                            <Row
                                key={t.id}
                                testimonial={t}
                                first={i === 0}
                                last={i === testimonials.length - 1}
                                overLimit={overLimit.has(t.id)}
                                onEdit={() => setEditing(t.id)}
                            />
                        ),
                    )}

                    {testimonials.length === 0 && editing !== 'new' && (
                        <DataTableEmpty colSpan={COLUMNS}>
                            No testimonials yet. The home page hides the section
                            until you add one.
                        </DataTableEmpty>
                    )}
                </tbody>
            </DataTable>
        </>
    );
}

function Row({
    testimonial: t,
    first,
    last,
    overLimit,
    onEdit,
}: {
    testimonial: Testimonial;
    first: boolean;
    last: boolean;
    overLimit: boolean;
    onEdit: () => void;
}) {
    const opts = { preserveScroll: true };
    const go = (direction: 'up' | 'down') =>
        router.patch(move(t.id).url, { direction }, opts);

    return (
        <DataTableRow muted={!t.published}>
            <td>
                <RowActions
                    label={`the testimonial from ${t.name}`}
                    actions={[
                        { label: 'Edit', icon: Pencil, onSelect: onEdit },
                        {
                            label: 'Move up',
                            icon: ArrowUp,
                            disabled: first,
                            onSelect: () => go('up'),
                        },
                        {
                            label: 'Move down',
                            icon: ArrowDown,
                            disabled: last,
                            onSelect: () => go('down'),
                        },
                        {
                            label: t.published ? 'Hide' : 'Show',
                            icon: t.published ? EyeOff : Eye,
                            onSelect: () =>
                                router.patch(
                                    publish(t.id).url,
                                    { published: !t.published },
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
                                        `Delete the testimonial from ${t.name}? This cannot be undone. Use "Hide" to keep it but take it off the site.`,
                                    )
                                ) {
                                    router.delete(destroy(t.id).url, opts);
                                }
                            },
                        },
                    ]}
                />
            </td>
            <td>
                <p className="whitespace-pre-line">“{t.quote}”</p>
                {/* Client column is hidden on small screens, so repeat it here. */}
                <p className="mt-1 text-xs text-muted-foreground md:hidden">
                    {t.name}
                    {t.role && `, ${t.role}`}
                </p>
            </td>
            <td className="hidden md:table-cell">
                <b className="font-semibold">{t.name}</b>
                {t.role && (
                    <div className="text-muted-foreground">{t.role}</div>
                )}
            </td>
            <td>
                <StatusBadge
                    on={t.published}
                    onLabel="Shown"
                    offLabel="Hidden"
                />
                {overLimit && (
                    <div className="mt-1 text-xs text-muted-foreground">
                        Over the limit
                    </div>
                )}
            </td>
        </DataTableRow>
    );
}

function EditorRow({
    testimonial: t,
    onDone,
}: {
    testimonial: Testimonial | null;
    onDone: () => void;
}) {
    const form = useForm({
        quote: t?.quote ?? '',
        name: t?.name ?? '',
        role: t?.role ?? '',
        is_published: t?.published ?? true,
    });
    const id = t ? `testimonial-${t.id}` : 'testimonial-new';

    const save = (e: React.FormEvent) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: onDone };

        if (t) {
            form.put(update(t.id).url, opts);
        } else {
            form.post(store().url, opts);
        }
    };

    return (
        <tr className="border-b bg-muted/40 last:border-b-0">
            <td colSpan={COLUMNS} className="p-3">
                <form
                    onSubmit={save}
                    onKeyDown={(e) => e.key === 'Escape' && onDone()}
                    className="grid gap-3 md:grid-cols-[1fr_14rem]"
                >
                    <div className="grid content-start gap-1.5">
                        <Label htmlFor={`${id}-quote`}>
                            {t ? 'Edit testimonial' : 'New testimonial'}
                        </Label>
                        <Textarea
                            id={`${id}-quote`}
                            rows={3}
                            maxLength={300}
                            autoFocus
                            value={form.data.quote}
                            onChange={(e) =>
                                form.setData('quote', e.target.value)
                            }
                            placeholder="What the client said"
                            aria-invalid={!!form.errors.quote}
                        />
                        <p className="text-xs text-muted-foreground">
                            {form.data.quote.length}/300
                        </p>
                        <InputError message={form.errors.quote} />
                    </div>
                    <div className="grid content-start gap-1.5">
                        <Label htmlFor={`${id}-name`}>Client name</Label>
                        <Input
                            id={`${id}-name`}
                            maxLength={60}
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            placeholder="e.g. Faith N."
                            aria-invalid={!!form.errors.name}
                        />
                        <InputError message={form.errors.name} />
                        <Label htmlFor={`${id}-role`} className="mt-1">
                            Role or company (optional)
                        </Label>
                        <Input
                            id={`${id}-role`}
                            maxLength={80}
                            value={form.data.role}
                            onChange={(e) =>
                                form.setData('role', e.target.value)
                            }
                            placeholder="e.g. Finance manager, NGO"
                            aria-invalid={!!form.errors.role}
                        />
                        <InputError message={form.errors.role} />
                    </div>
                    <div className="flex flex-wrap items-center gap-3 md:col-span-2">
                        <label className="mr-auto flex items-center gap-2">
                            <input
                                type="checkbox"
                                checked={form.data.is_published}
                                onChange={(e) =>
                                    form.setData(
                                        'is_published',
                                        e.target.checked,
                                    )
                                }
                            />
                            Show on the home page
                        </label>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={onDone}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            variant="brand"
                            size="sm"
                            disabled={form.processing}
                        >
                            Save
                        </Button>
                    </div>
                </form>
            </td>
        </tr>
    );
}
