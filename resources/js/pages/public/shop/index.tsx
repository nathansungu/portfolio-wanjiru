import { Seo } from '@/components/site/seo';
import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { BookCard } from '@/components/site/book-card';
import { Container, Eyebrow } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { index as portalShop } from '@/routes/portal/shop';
import { index } from '@/routes/shop';
import type { Book } from '@/types/shop';

type Filters = { q: string; category: string; sort: string };

export default function Shop({
    books,
    categories,
    filters,
}: {
    books: Book[];
    categories: string[];
    filters: Filters;
}) {
    const { auth } = usePage().props;
    const [q, setQ] = useState(filters.q);
    const first = useRef(true);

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

    return (
        <>
            <Seo />
            <Container className="py-12">
                <Eyebrow>Books and toolkits</Eyebrow>
                <h1 className="mb-6 text-4xl">Shop</h1>

                {auth.user && (
                    <Button asChild variant="brand" className="mb-6">
                        <Link href={portalShop()}>
                            Browse all products and order
                        </Link>
                    </Button>
                )}

                <div className="mb-6 flex flex-wrap items-center gap-3">
                    <Input
                        type="search"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        placeholder="Search books"
                        aria-label="Search books"
                        className="max-w-xs"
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

                <div className="mb-6 flex flex-wrap gap-2">
                    {['All', ...categories].map((c) => (
                        <button
                            key={c}
                            type="button"
                            aria-pressed={filters.category === c}
                            onClick={() => apply({ category: c })}
                            className={cn(
                                'rounded-full border bg-card px-3.5 py-1.5 text-sm',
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
                        No books match your search.
                    </p>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 md:grid-cols-4">
                        {books.map((b) => (
                            <BookCard key={b.id} book={b} />
                        ))}
                    </div>
                )}
            </Container>
        </>
    );
}
