import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { PageMeta } from '@/types/pagination';

export function Pagination({ page }: { page: PageMeta }) {
    if (page.lastPage <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Pagination"
            className="mt-4 flex items-center justify-between gap-3 text-sm"
        >
            <span className="text-muted-foreground">
                Page {page.currentPage} of {page.lastPage} · {page.total} total
            </span>
            <div className="flex gap-2">
                {page.prevUrl ? (
                    <Button asChild variant="outline" size="sm">
                        <Link href={page.prevUrl} preserveScroll>
                            Previous
                        </Link>
                    </Button>
                ) : null}
                {page.nextUrl ? (
                    <Button asChild variant="outline" size="sm">
                        <Link href={page.nextUrl} preserveScroll>
                            Next
                        </Link>
                    </Button>
                ) : null}
            </div>
        </nav>
    );
}
