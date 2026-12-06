import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { ImageHint } from '@/components/admin/image-hint';
import InputError from '@/components/input-error';
import { Portrait } from '@/components/site/portrait';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { PreparedImage } from '@/lib/prepare-image';
import { IMAGE_ACCEPT, IMAGE_HELP, prepareImage } from '@/lib/prepare-image';
import { destroy as destroyBanner } from '@/routes/admin/about/banner';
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
    bannerUrl: string | null;
};

export default function AdminAbout({ about }: { about: AboutForm }) {
    const form = useForm<{
        lead: string;
        story: string;
        credentials: string;
        stats: string;
        photo: File | null;
        banner: File | null;
    }>({
        lead: about.lead,
        story: about.story,
        credentials: about.credentials.join('\n'),
        stats: about.stats.map((s) => `${s.value} | ${s.label}`).join('\n'),
        photo: null,
        banner: null,
    });
    const [picked, setPicked] = useState<PreparedImage | null>(null);
    const [pickedBanner, setPickedBanner] = useState<PreparedImage | null>(
        null,
    );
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
            onSuccess: () => {
                form.setData('photo', null);
                form.setData('banner', null);
                setPicked(null);
                setPickedBanner(null);
            },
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
                            accept={IMAGE_ACCEPT}
                            onChange={async (e) => {
                                const file = e.target.files?.[0];
                                const prepared = file
                                    ? await prepareImage(file, {
                                          ratio: 5 / 6,
                                          recommendedWidth: 600,
                                      })
                                    : null;
                                setPicked(prepared);
                                form.setData('photo', prepared?.file ?? null);
                            }}
                        />
                        <p className="text-sm text-muted-foreground">
                            {IMAGE_HELP} It is cropped to a 5:6 portrait.
                        </p>
                        <ImageHint image={form.data.photo ? picked : null} />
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

                <div className="grid gap-2 border-t pt-4">
                    <Label htmlFor="banner">Home page banner photo</Label>
                    {about.bannerUrl && (
                        <img
                            src={about.bannerUrl}
                            alt=""
                            className="aspect-video w-full max-w-90 rounded-md border object-cover"
                        />
                    )}
                    <Input
                        id="banner"
                        type="file"
                        accept={IMAGE_ACCEPT}
                        onChange={async (e) => {
                            const file = e.target.files?.[0];
                            const prepared = file
                                ? await prepareImage(file, {
                                      ratio: 16 / 9,
                                      recommendedWidth: 1200,
                                  })
                                : null;
                            setPickedBanner(prepared);
                            form.setData('banner', prepared?.file ?? null);
                        }}
                    />
                    <p className="text-sm text-muted-foreground">
                        {IMAGE_HELP} Shown behind &ldquo;Ready to talk
                        numbers?&rdquo; at the bottom of the home page, under a
                        dark overlay. Cropped to 16:9 and centred, so keep the
                        subject in the middle. A real photo of you at work works
                        best.
                    </p>
                    <ImageHint image={form.data.banner ? pickedBanner : null} />
                    <InputError message={errors.banner} />
                    {about.bannerUrl && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="w-fit"
                            onClick={() => {
                                if (
                                    window.confirm('Remove the banner photo?')
                                ) {
                                    router.delete(destroyBanner().url, {
                                        preserveScroll: true,
                                    });
                                }
                            }}
                        >
                            Remove banner photo
                        </Button>
                    )}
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
