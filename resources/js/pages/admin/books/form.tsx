import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { ImageHint } from '@/components/admin/image-hint';
import { BookCover } from '@/components/site/book-cover';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { PreparedImage } from '@/lib/prepare-image';
import { IMAGE_ACCEPT, IMAGE_HELP, prepareImage } from '@/lib/prepare-image';
import { index, store, update } from '@/routes/admin/books';
import type { Book } from '@/types/shop';

export default function BookForm({
    book,
    categories,
}: {
    book: Book | null;
    categories: string[];
}) {
    const form = useForm<{
        title: string;
        category: string;
        price_kes: number | string;
        pages: number | string;
        description: string;
        inclusions: string;
        is_published: boolean;
        file: File | null;
        cover: File | null;
        remove_cover: boolean;
    }>({
        title: book?.title ?? '',
        category: book?.category ?? categories[0] ?? 'General',
        price_kes: book?.priceKes ?? '',
        pages: book?.pages ?? '',
        description: book?.description ?? '',
        inclusions: (book?.inclusions ?? []).join('\n'),
        is_published: book?.published ?? true,
        file: null,
        cover: null,
        remove_cover: false,
    });

    const coverInput = useRef<HTMLInputElement>(null);
    const [picked, setPicked] = useState<PreparedImage | null>(null);

    // Preview: the newly picked file, else the saved cover unless it is being removed.
    const pickedUrl = useMemo(
        () =>
            form.data.cover && picked?.previewable !== false
                ? URL.createObjectURL(form.data.cover)
                : null,
        [form.data.cover, picked],
    );
    useEffect(
        () => () => {
            if (pickedUrl) {
                URL.revokeObjectURL(pickedUrl);
            }
        },
        [pickedUrl],
    );
    const savedUrl =
        form.data.remove_cover || form.data.cover
            ? null
            : (book?.coverUrl ?? null);
    const previewUrl = pickedUrl ?? savedUrl;

    const errors = form.errors as Record<string, string>;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            ...d,
            inclusions: d.inclusions
                .split('\n')
                .map((l) => l.trim())
                .filter(Boolean),
        }));

        // Multipart updates go through POST (PHP cannot read files from PUT).
        form.post(book ? update(book.id).url : store().url, {
            forceFormData: true,
        });
    };

    const area = 'rounded-md border bg-background px-3 py-2 text-sm';

    return (
        <>
            <Head title={book ? 'Edit book' : 'Add a book'} />
            <p className="mb-3">
                <Link
                    href={index()}
                    className="text-brand-strong underline underline-offset-4"
                >
                    Back to books
                </Link>
            </p>
            <h1 className="mb-4 text-3xl">
                {book ? 'Edit book' : 'Add a book'}
            </h1>

            <form
                onSubmit={submit}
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
                <div className="grid gap-4 sm:grid-cols-3">
                    <div className="grid gap-2">
                        <Label htmlFor="category">Category</Label>
                        <Input
                            id="category"
                            list="book-categories"
                            value={form.data.category}
                            onChange={(e) =>
                                form.setData('category', e.target.value)
                            }
                        />
                        <datalist id="book-categories">
                            {categories.map((c) => (
                                <option key={c} value={c} />
                            ))}
                        </datalist>
                        <InputError message={form.errors.category} />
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
                        <Label htmlFor="pages">Pages</Label>
                        <Input
                            id="pages"
                            type="number"
                            min={1}
                            value={form.data.pages}
                            onChange={(e) =>
                                form.setData('pages', e.target.value)
                            }
                        />
                        <InputError message={form.errors.pages} />
                    </div>
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="description">Description</Label>
                    <textarea
                        id="description"
                        rows={4}
                        value={form.data.description}
                        onChange={(e) =>
                            form.setData('description', e.target.value)
                        }
                        className={area}
                    />
                    <InputError message={form.errors.description} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="inclusions">
                        What is inside (one per line)
                    </Label>
                    <textarea
                        id="inclusions"
                        rows={4}
                        value={form.data.inclusions}
                        onChange={(e) =>
                            form.setData('inclusions', e.target.value)
                        }
                        className={area}
                    />
                    <InputError message={errors.inclusions} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="file">
                        PDF file
                        {book?.hasFile
                            ? ' (uploading replaces the current one)'
                            : ''}
                    </Label>
                    <Input
                        id="file"
                        type="file"
                        accept="application/pdf"
                        onChange={(e) =>
                            form.setData('file', e.target.files?.[0] ?? null)
                        }
                    />
                    <InputError message={errors.file} />
                </div>
                <div className="grid gap-2">
                    <Label htmlFor="cover">
                        Cover image{' '}
                        <span className="font-normal text-muted-foreground">
                            (optional)
                        </span>
                    </Label>
                    <div className="flex items-start gap-5 rounded-md border bg-muted/40 p-4">
                        <BookCover
                            book={{
                                title: form.data.title || 'Book title',
                                category: form.data.category || 'Category',
                                coverColor:
                                    book?.coverColor ?? 'var(--primary)',
                                coverUrl: previewUrl,
                                coverSrcSet: pickedUrl
                                    ? null
                                    : (book?.coverSrcSet ?? null),
                            }}
                            sizes="96px"
                            className="w-24 shrink-0"
                        />
                        <div className="grid min-w-0 flex-1 gap-2">
                            <Input
                                ref={coverInput}
                                id="cover"
                                type="file"
                                accept={IMAGE_ACCEPT}
                                onChange={async (e) => {
                                    const file = e.target.files?.[0];
                                    const prepared = file
                                        ? await prepareImage(file, {
                                              ratio: 3 / 4,
                                              recommendedWidth: 600,
                                          })
                                        : null;
                                    setPicked(prepared);
                                    form.setData((d) => ({
                                        ...d,
                                        cover: prepared?.file ?? null,
                                        remove_cover: false,
                                    }));
                                }}
                            />
                            <p className="text-sm text-muted-foreground">
                                {IMAGE_HELP} It is cropped to a 3:4 portrait.
                                Without an image, the shop shows the drawn
                                cover.
                            </p>
                            <ImageHint
                                image={form.data.cover ? picked : null}
                            />
                            {(form.data.cover || savedUrl) && (
                                <div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => {
                                            if (coverInput.current) {
                                                coverInput.current.value = '';
                                            }
                                            setPicked(null);
                                            form.setData((d) => ({
                                                ...d,
                                                cover: null,
                                                remove_cover: !!book?.coverUrl,
                                            }));
                                        }}
                                    >
                                        Use the drawn cover instead
                                    </Button>
                                </div>
                            )}
                            {form.data.remove_cover && (
                                <p className="text-sm text-muted-foreground">
                                    The current image will be removed when you
                                    save.{' '}
                                    <button
                                        type="button"
                                        className="underline underline-offset-4"
                                        onClick={() =>
                                            form.setData('remove_cover', false)
                                        }
                                    >
                                        Undo
                                    </button>
                                </p>
                            )}
                            <InputError message={errors.cover} />
                        </div>
                    </div>
                </div>
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={form.data.is_published}
                        onChange={(e) =>
                            form.setData('is_published', e.target.checked)
                        }
                    />
                    Published (visible in the shop)
                </label>

                <div className="flex gap-2">
                    <Button
                        type="submit"
                        variant="brand"
                        disabled={form.processing}
                    >
                        Save
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={index()}>Cancel</Link>
                    </Button>
                </div>
            </form>
        </>
    );
}
