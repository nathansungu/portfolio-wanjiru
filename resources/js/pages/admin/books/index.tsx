import { Head, Link, router } from '@inertiajs/react';
import { Eye, EyeOff, ExternalLink, Pencil, Plus, Trash2 } from 'lucide-react';
import {
    DataTable,
    DataTableEmpty,
    DataTableHead,
    DataTableRow,
    RowActions,
    StatusBadge,
} from '@/components/admin/data-table';
import { BookCover } from '@/components/site/book-cover';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatKes } from '@/lib/format';
import { create, destroy, edit, publish } from '@/routes/admin/books';
import { show as shopShow } from '@/routes/shop';
import type { Book } from '@/types/shop';

const COLUMNS = 5;

export default function AdminBooks({ books }: { books: Book[] }) {
    return (
        <>
            <Head title="Books" />
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-3xl">Books</h1>
                <Button asChild>
                    <Link href={create()}>
                        <Plus /> Add a book
                    </Link>
                </Button>
            </div>

            <DataTable>
                <DataTableHead>
                    <th>Book</th>
                    <th className="w-28">Price</th>
                    <th className="hidden w-28 md:table-cell">PDF</th>
                    <th className="w-28">Status</th>
                </DataTableHead>
                <tbody>
                    {books.map((b) => (
                        <BookRow key={b.id} book={b} />
                    ))}
                    {books.length === 0 && (
                        <DataTableEmpty colSpan={COLUMNS}>
                            No books yet. Add one to start selling.
                        </DataTableEmpty>
                    )}
                </tbody>
            </DataTable>
        </>
    );
}

function BookRow({ book: b }: { book: Book }) {
    const opts = { preserveScroll: true };

    return (
        <DataTableRow muted={!b.published}>
            <td>
                <RowActions
                    label={`"${b.title}"`}
                    actions={[
                        { label: 'Edit', icon: Pencil, href: edit(b.id).url },
                        b.published && {
                            label: 'View in shop',
                            icon: ExternalLink,
                            external: shopShow(b.slug).url,
                        },
                        {
                            label: b.published ? 'Unpublish' : 'Publish',
                            icon: b.published ? EyeOff : Eye,
                            onSelect: () =>
                                router.patch(
                                    publish(b.id).url,
                                    { published: !b.published },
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
                                        `Delete "${b.title}"? It leaves the shop, but buyers keep access and orders keep their records.`,
                                    )
                                ) {
                                    router.delete(destroy(b.id).url, opts);
                                }
                            },
                        },
                    ]}
                />
            </td>
            <td>
                <div className="flex items-start gap-3">
                    <BookCover
                        book={b}
                        variant="thumb"
                        className="w-9 shrink-0"
                    />
                    <div className="min-w-0">
                        <Link
                            href={edit(b.id)}
                            className="font-medium text-foreground hover:underline"
                        >
                            {b.title}
                        </Link>
                        <div className="text-muted-foreground">
                            {b.category}
                            {b.pages > 0 && ` · ${b.pages} pages`}
                        </div>
                        {/* The PDF column is hidden on small screens. */}
                        {!b.hasFile && (
                            <Badge
                                variant="outline"
                                className="mt-1 border-destructive/40 text-destructive md:hidden"
                            >
                                PDF missing
                            </Badge>
                        )}
                    </div>
                </div>
            </td>
            <td className="whitespace-nowrap">{formatKes(b.priceKes)}</td>
            <td className="hidden md:table-cell">
                {b.hasFile ? (
                    <span className="text-muted-foreground">Uploaded</span>
                ) : (
                    <Badge
                        variant="outline"
                        className="border-destructive/40 text-destructive"
                    >
                        Missing
                    </Badge>
                )}
            </td>
            <td>
                <StatusBadge
                    on={b.published}
                    onLabel="Published"
                    offLabel="Hidden"
                />
            </td>
        </DataTableRow>
    );
}
