import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { ImageHint } from '@/components/admin/image-hint';
import { RichTextEditor } from '@/components/admin/rich-text-editor';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { PreparedImage } from '@/lib/prepare-image';
import { IMAGE_ACCEPT, IMAGE_HELP, prepareImage } from '@/lib/prepare-image';
import { index, store, update } from '@/routes/admin/posts';
import type { Post } from '@/types/blog';

export default function PostForm({
    post,
    categories,
}: {
    post: Post | null;
    categories: string[];
}) {
    const form = useForm<{
        title: string;
        category: string;
        body: string;
        publish: boolean;
        cover: File | null;
        remove_cover: boolean;
    }>({
        title: post?.title ?? '',
        category: post?.category ?? 'General',
        body: post?.body ?? '',
        publish: true,
        cover: null,
        remove_cover: false,
    });

    const [pickedImage, setPickedImage] = useState<PreparedImage | null>(null);
    const picked = useMemo(
        () =>
            form.data.cover && pickedImage?.previewable !== false
                ? URL.createObjectURL(form.data.cover)
                : null,
        [form.data.cover, pickedImage],
    );
    useEffect(
        () => () => {
            if (picked) {
                URL.revokeObjectURL(picked);
            }
        },
        [picked],
    );
    const preview =
        picked ??
        (form.data.remove_cover || form.data.cover
            ? null
            : (post?.coverUrl ?? null));

    const save = (publish: boolean) => {
        // Files need multipart, which PHP only parses on POST: updates spoof PUT.
        form.transform((d) => ({
            ...d,
            publish,
            ...(post ? { _method: 'put' } : {}),
        }));
        form.post(post ? update(post.id).url : store().url, {
            forceFormData: true,
        });
    };

    const published = post?.published ?? false;

    return (
        <>
            <Head title={post ? 'Edit post' : 'Write a new post'} />
            <p className="mb-3">
                <Link
                    href={index()}
                    className="text-brand-strong underline underline-offset-4"
                >
                    Back to posts
                </Link>
            </p>
            <h1 className="mb-4 text-3xl">
                {post ? 'Edit post' : 'Write a new post'}
            </h1>

            <form
                onSubmit={(e) => e.preventDefault()}
                className="grid max-w-190 gap-4 rounded border bg-card p-5"
            >
                <div className="grid gap-2">
                    <Label htmlFor="title">Title</Label>
                    <Input
                        id="title"
                        value={form.data.title}
                        onChange={(e) => form.setData('title', e.target.value)}
                    />
                    <InputError message={form.errors.title} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="category">Category</Label>
                    <Input
                        id="category"
                        list="post-categories"
                        value={form.data.category}
                        onChange={(e) =>
                            form.setData('category', e.target.value)
                        }
                    />
                    <datalist id="post-categories">
                        {categories.map((c) => (
                            <option key={c} value={c} />
                        ))}
                    </datalist>
                    <InputError message={form.errors.category} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="cover">
                        Cover image{' '}
                        <span className="font-normal text-muted-foreground">
                            (optional)
                        </span>
                    </Label>
                    {preview && (
                        <img
                            src={preview}
                            alt="Cover preview"
                            className="aspect-[1200/630] w-full max-w-md rounded-md border object-cover"
                        />
                    )}
                    <Input
                        id="cover"
                        type="file"
                        accept={IMAGE_ACCEPT}
                        onChange={async (e) => {
                            const file = e.target.files?.[0];
                            const prepared = file
                                ? await prepareImage(file, {
                                      ratio: 1200 / 630,
                                      recommendedWidth: 1200,
                                  })
                                : null;
                            setPickedImage(prepared);
                            form.setData((d) => ({
                                ...d,
                                cover: prepared?.file ?? null,
                                remove_cover: false,
                            }));
                        }}
                    />
                    <p className="text-sm text-muted-foreground">
                        {IMAGE_HELP} It is cropped to 1200 × 630, which is also
                        the picture shown when the post is shared on WhatsApp or
                        LinkedIn.
                    </p>
                    <ImageHint image={form.data.cover ? pickedImage : null} />
                    {post?.coverUrl && !form.data.cover && (
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.remove_cover}
                                onChange={(e) =>
                                    form.setData(
                                        'remove_cover',
                                        e.target.checked,
                                    )
                                }
                            />
                            Remove the current cover
                        </label>
                    )}
                    <InputError message={form.errors.cover} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="post-body">Body</Label>
                    <RichTextEditor
                        value={form.data.body}
                        onChange={(html) => form.setData('body', html)}
                        invalid={!!form.errors.body}
                    />
                    <InputError message={form.errors.body} />
                </div>

                <div className="flex flex-wrap gap-2">
                    <Button
                        variant="brand"
                        disabled={form.processing}
                        onClick={() => save(true)}
                    >
                        {published ? 'Save changes' : 'Publish'}
                    </Button>
                    <Button
                        variant="outline"
                        disabled={form.processing}
                        onClick={() => save(false)}
                    >
                        {published ? 'Unpublish (save as draft)' : 'Save draft'}
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={index()}>Cancel</Link>
                    </Button>
                </div>
            </form>
        </>
    );
}
