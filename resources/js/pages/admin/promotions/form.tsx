import { Head, Link, useForm } from '@inertiajs/react';
import { RichTextEditor } from '@/components/admin/rich-text-editor';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store, update } from '@/routes/admin/promotions';
import type { Campaign } from '@/types/newsletter';

export default function CampaignForm({
    campaign,
}: {
    campaign: Campaign | null;
}) {
    const form = useForm({
        subject: campaign?.subject ?? '',
        body: campaign?.body ?? '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        if (campaign) {
            form.put(update(campaign.id).url);
        } else {
            form.post(store().url);
        }
    };

    return (
        <>
            <Head title={campaign ? 'Edit campaign' : 'New campaign'} />
            <p className="mb-3">
                <Link
                    href={index()}
                    className="text-brand-strong underline underline-offset-4"
                >
                    Back to promotions
                </Link>
            </p>
            <h1 className="mb-4 text-3xl">
                {campaign ? 'Edit campaign' : 'New campaign'}
            </h1>

            <form
                onSubmit={submit}
                className="grid max-w-190 gap-4 rounded border bg-card p-5"
            >
                <div className="grid gap-2">
                    <Label htmlFor="subject">Subject</Label>
                    <Input
                        id="subject"
                        value={form.data.subject}
                        onChange={(e) =>
                            form.setData('subject', e.target.value)
                        }
                    />
                    <InputError message={form.errors.subject} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="post-body">Message</Label>
                    <RichTextEditor
                        value={form.data.body}
                        onChange={(html) => form.setData('body', html)}
                        invalid={!!form.errors.body}
                    />
                    <InputError message={form.errors.body} />
                </div>
                <div className="flex gap-2">
                    <Button
                        type="submit"
                        variant="brand"
                        disabled={form.processing}
                    >
                        Save draft
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={index()}>Cancel</Link>
                    </Button>
                </div>
                <p className="text-sm text-muted-foreground">
                    Sending is a separate step on the Promotions page.
                </p>
            </form>
        </>
    );
}
