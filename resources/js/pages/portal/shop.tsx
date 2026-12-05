import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { BookCover } from '@/components/site/book-cover';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { formatKes } from '@/lib/format';
import { cn } from '@/lib/utils';
import { add, index as cartIndex } from '@/routes/portal/cart';
import { index as libraryIndex } from '@/routes/portal/library';
import { index } from '@/routes/portal/shop';
import type { Book } from '@/types/shop';

type Filters = { q: string; category: string; sort: string };

export default function PortalShop({
    books,
    categories,
    filters,
}: {
    books: Book[];
    categories: string[];
    filters: Filters;
}) {
    const [q, setQ] = useState(filters.q);
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const first = useRef(true);
    const selected = books.find((b) => b.id === selectedId) ?? null;

    const apply = (next: Partial<Filters>) =>
        router.get(
            index().url,
            { ...filters, ...next },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const id = window.setTimeout(() => apply({ q }), 300);

        return () => window.clearTimeout(id);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);

    const order = (book: Book, buyNow: boolean) =>
        router.post(
            add(book.slug).url,
            { buy_now: buyNow },
            {
                preserveScroll: true,
                onSuccess: () => setSelectedId(null),
            },
        );

    return (
        <>
            <Head title="Shop" />
            <h1 className="mb-1 text-3xl">Shop</h1>
            <p className="mb-5 text-muted-foreground">
                Choose a product to see what is inside and order it.
            </p>

            <div className="mb-4 flex flex-wrap gap-3">
                <Input
                    type="search"
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    placeholder="Search products"
                    aria-label="Search products"
                    className="w-full sm:max-w-xs"
                />
                <select
                    aria-label="Sort"
                    value={filters.sort}
                    onChange={(e) => apply({ sort: e.target.value })}
                    className="h-9 rounded-md border bg-card px-3 text-sm"
                >
                    <option value="new">Newest</option>
                    <option value="price_asc">Price: low to high</option>
                    <option value="price_desc">Price: high to low</option>
                </select>
            </div>

            <div className="mb-5 flex gap-2 overflow-x-auto pb-1">
                {['All', ...categories].map((c) => (
                    <button
                        key={c}
                        type="button"
                        aria-pressed={filters.category === c}
                        onClick={() => apply({ category: c })}
                        className={cn(
                            'rounded-full border bg-card px-3.5 py-1.5 text-sm whitespace-nowrap',
                            filters.category === c &&
                                'border-primary bg-primary text-primary-foreground',
                        )}
                    >
                        {c}
                    </button>
                ))}
            </div>

            {books.length === 0 ? (
                <p className="text-muted-foreground">
                    No products match your search.
                </p>
            ) : (
                <ul className="grid gap-3">
                    {books.map((b) => (
                        <li key={b.id}>
                            <button
                                type="button"
                                onClick={() => setSelectedId(b.id)}
                                className="flex w-full items-center gap-4 rounded-lg border bg-card p-3 text-left transition hover:shadow-md"
                            >
                                <BookCover
                                    book={b}
                                    variant="thumb"
                                    className="w-10 shrink-0"
                                />
                                <span className="mr-auto min-w-0">
                                    <b className="block truncate">{b.title}</b>
                                    <span className="block truncate text-sm text-muted-foreground">
                                        {b.category} · {b.pages} pages
                                    </span>
                                </span>
                                <span className="text-right">
                                    <span className="block font-serif font-semibold text-primary">
                                        {formatKes(b.priceKes)}
                                    </span>
                                    {b.owned && (
                                        <span className="text-xs text-muted-foreground">
                                            Owned
                                        </span>
                                    )}
                                    {!b.owned && b.inCart && (
                                        <span className="text-xs text-muted-foreground">
                                            In cart
                                        </span>
                                    )}
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            )}

            <Dialog
                open={selected !== null}
                onOpenChange={(open) => !open && setSelectedId(null)}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto">
                    {selected && (
                        <>
                            <DialogHeader>
                                <DialogTitle>{selected.title}</DialogTitle>
                                <DialogDescription>
                                    {selected.category} · {selected.pages} pages
                                    · PDF download
                                </DialogDescription>
                            </DialogHeader>
                            <p>{selected.description}</p>
                            <ul className="list-disc pl-5 text-sm">
                                {selected.inclusions.map((i) => (
                                    <li key={i}>{i}</li>
                                ))}
                            </ul>
                            <p className="font-serif text-2xl font-semibold text-primary">
                                {formatKes(selected.priceKes)}
                            </p>
                            <DialogFooter className="gap-2 sm:gap-2">
                                {selected.owned ? (
                                    <Button asChild variant="outline">
                                        <Link href={libraryIndex()}>
                                            It is in your library
                                        </Link>
                                    </Button>
                                ) : selected.inCart ? (
                                    <Button asChild variant="brand">
                                        <Link href={cartIndex()}>
                                            Go to cart
                                        </Link>
                                    </Button>
                                ) : (
                                    <>
                                        <Button
                                            variant="outline"
                                            onClick={() =>
                                                order(selected, false)
                                            }
                                        >
                                            Add to cart
                                        </Button>
                                        <Button
                                            variant="brand"
                                            onClick={() =>
                                                order(selected, true)
                                            }
                                        >
                                            Order now
                                        </Button>
                                    </>
                                )}
                            </DialogFooter>
                        </>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
