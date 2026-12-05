import { Head, Link, router, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Portrait } from '@/components/site/portrait';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy } from '@/routes/admin/about/photo';
import { update as updateAbout } from '@/routes/admin/about';
import { index as testimonialsIndex } from '@/routes/admin/testimonials';
import type { Stat } from '@/types/site';

type AboutForm = {
    lead: string;
    story: string;
    credentials: string[];
    stats: Stat[];
    photoUrl: string | null;
};

export default function AdminAbout({ about }: { about: AboutForm }) {
    const form = useForm<{
        lead: string;
        story: string;
        credentials: string;
        stats: string;
        photo: File | null;
    }>({
        lead: about.lead,
        story: about.story,
        credentials: about.credentials.join('\n'),
        stats: about.stats.map((s) => `${s.value} | ${s.label}`).join('\n'),
        photo: null,
    });
    const errors = form.errors as Record<string, string>;
    const credentialError = Object.entries(errors).find(([k]) =>
        k.startsWith('credentials'),
    )?.[1];
    const statsError = Object.entries(errors).find(([k]) =>
        k.startsWith('stats'),
    )?.[1];

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d,
            credentials: d.credentials
                .split('\n')
                .map((l) => l.trim())
                .filter(Boolean),
            stats: d.stats
                .split('\n')
                .map((l) => l.trim())
                .filter(Boolean)
                .map((l) => {
                    const [value, ...label] = l.split('|');

                    return {
                        value: value.trim(),
                        label: label.join('|').trim(),
                    };
                }),
        }));
        form.post(updateAbout().url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.setData('photo', null),
        });
    };

    const area = 'rounded-md border bg-background px-3 py-2 text-sm';

    return (
        <>
            <Head title="About page" />
            <h1 className="mb-4 text-3xl">About page</h1>

            <form
                onSubmit={submit}
                className="grid max-w-190 gap-4 rounded border bg-card p-5"
            >
                <div className="grid items-start gap-4 sm:grid-cols-[140px_1fr]">
                    <Portrait src={about.photoUrl} className="w-35" />
                    <div className="grid gap-2">
                        <Label htmlFor="photo">Profile photo</Label>
                        <Input
                            id="photo"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(e) =>
                                form.setData(
                                    'photo',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                        />
                        <p className="text-sm text-muted-foreground">
                            JPG, PNG or WebP, at least 200×200, up to 4 MB.
                        </p>
                        <InputError message={errors.photo} />
                        {about.photoUrl && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="w-fit"
                                onClick={() => {
                                    if (
                                        window.confirm(
                                            'Remove the profile photo?',
                                        )
                                    ) {
                                        router.delete(destroy().url, {
                                            preserveScroll: true,
                                        });
                                    }
                                }}
                            >
                                Remove photo
                            </Button>
                        )}
                    </div>
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="lead">
                        Short introduction (also shown on the home page)
                    </Label>
                    <textarea
                        id="lead"
                        rows={3}
                        value={form.data.lead}
                        onChange={(e) => form.setData('lead', e.target.value)}
                        className={area}
                    />
                    <InputError message={form.errors.lead} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="story">
                        My story (blank line between paragraphs)
                    </Label>
                    <textarea
                        id="story"
                        rows={10}
                        value={form.data.story}
                        onChange={(e) => form.setData('story', e.target.value)}
                        className={area}
                    />
                    <InputError message={form.errors.story} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="credentials">
                        Credentials (one per line)
                    </Label>
                    <textarea
                        id="credentials"
                        rows={5}
                        value={form.data.credentials}
                        onChange={(e) =>
                            form.setData('credentials', e.target.value)
                        }
                        className={area}
                    />
                    <InputError message={credentialError} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="stats">
                        Home page figures (one per line, value | label, max 4)
                    </Label>
                    <textarea
                        id="stats"
                        rows={4}
                        value={form.data.stats}
                        onChange={(e) => form.setData('stats', e.target.value)}
                        placeholder="12+ | years of experience"
                        className={area}
                    />
                    <p className="text-xs text-muted-foreground">
                        Shown under the headline on the home page. Use real,
                        verifiable figures only.
                    </p>
                    <InputError message={statsError} />
                </div>
                <p className="text-sm text-muted-foreground">
                    Client testimonials have their own page:{' '}
                    <Link
                        href={testimonialsIndex()}
                        className="underline underline-offset-4"
                    >
                        Testimonials
                    </Link>
                    .
                </p>

                <div>
                    <Button
                        type="submit"
                        variant="brand"
                        disabled={form.processing}
                    >
                        Save
                    </Button>
                </div>
            </form>
        </>
    );
}
