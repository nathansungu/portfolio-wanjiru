import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/site/book-cover';
import { Eyebrow } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { formatKes } from '@/lib/format';
import { index as shopIndex, show } from '@/routes/shop';
import type { Book } from '@/types/shop';

/** One toolkit on the home page; the full catalogue lives in the shop. */
export function FeaturedBook({ book }: { book: Book }) {
    return (
        <div className="grid items-center gap-6 rounded-2xl border bg-card p-6 sm:grid-cols-[auto_1fr] md:gap-10 md:p-8">
            <Link
                href={show(book.slug)}
                className="mx-auto grid w-36 place-items-center md:w-44"
                tabIndex={-1}
                aria-hidden
            >
                <BookCover
                    book={book}
                    variant="3d"
                    className="w-full transition-transform duration-300 hover:-rotate-2"
                />
            </Link>
            <div>
                <Eyebrow>From the shop</Eyebrow>
                <h2 className="mb-2 text-3xl">{book.title}</h2>
                <p className="mb-4 line-clamp-3 max-w-prose text-muted-foreground">
                    {book.description}
                </p>
                <div className="flex flex-wrap items-center gap-x-5 gap-y-3">
                    <span className="font-serif text-2xl font-semibold text-primary">
                        {formatKes(book.priceKes)}
                    </span>
                    <Button asChild variant="brand">
                        <Link href={show(book.slug)}>View toolkit</Link>
                    </Button>
                    <Link
                        href={shopIndex()}
                        className="text-brand-strong underline"
                    >
                        Visit the shop →
                    </Link>
                </div>
            </div>
        </div>
    );
}
