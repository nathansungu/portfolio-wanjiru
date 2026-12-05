import { router, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, save } from '@/routes/admin/promotions/magnet';

/** Owner panel: the optional free PDF given to subscribers once they confirm. */
export function LeadMagnetForm({ title }: { title: string | null }) {
    const form = useForm<{ title: string; file: File | null }>({
        title: title ?? '',
        file: null,
    });

    return (
        <section className="mb-8 rounded-xl border bg-card p-5">
            <h2 className="mb-1 text-xl">Free download for subscribers</h2>
            <p className="mb-4 text-sm text-muted-foreground">
                {title
                    ? `Live: new subscribers get "${title}" after they confirm their email.`
                    : 'Optional. Upload a PDF (for example a KRA compliance checklist) and new subscribers get it after they confirm. Nothing shows on the site until you add one.'}
            </p>
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(save().url, {
                        forceFormData: true,
                        preserveScroll: true,
                        onSuccess: () => form.setData('file', null),
                    });
                }}
                className="grid max-w-xl gap-3"
            >
                <div className="grid gap-1.5">
                    <Label htmlFor="magnet-title">Title</Label>
                    <Input
                        id="magnet-title"
                        name="title"
                        value={form.data.title}
                        onChange={(e) => form.setData('title', e.target.value)}
                        placeholder="KRA compliance checklist"
                    />
                    <InputError message={form.errors.title} />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor="magnet-file">
                        PDF
                        {title ? ' (leave empty to keep the current file)' : ''}
                    </Label>
                    <Input
                        id="magnet-file"
                        name="file"
                        type="file"
                        accept="application/pdf"
                        onChange={(e) =>
                            form.setData('file', e.target.files?.[0] ?? null)
                        }
                    />
                    <InputError message={form.errors.file} />
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="submit"
                        variant="brand"
                        disabled={form.processing}
                    >
                        Save
                    </Button>
                    {title && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => {
                                if (
                                    window.confirm(
                                        'Remove the free download? New subscribers will no longer get it.',
                                    )
                                ) {
                                    router.delete(destroy().url, {
                                        preserveScroll: true,
                                    });
                                }
                            }}
                        >
                            Remove
                        </Button>
                    )}
                </div>
            </form>
        </section>
    );
}
