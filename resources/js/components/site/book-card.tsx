import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/site/book-cover';
import { formatKes } from '@/lib/format';
import { show } from '@/routes/shop';
import type { Book } from '@/types/shop';

export function BookCard({ book }: { book: Book }) {
    return (
        <Link
            href={show(book.slug)}
            className="group card-interactive block rounded-lg border bg-card p-4"
        >
            <div className="mb-3 grid h-48 place-items-center rounded-md bg-muted/60">
                <BookCover book={book} variant="3d" className="w-28" />
            </div>
            <h3 className="text-lg">{book.title}</h3>
            <p className="line-clamp-2 text-sm text-muted-foreground">
                {book.description}
            </p>
            <p className="mt-2 font-serif text-xl font-semibold text-primary">
                {formatKes(book.priceKes)}
            </p>
        </Link>
    );
}
