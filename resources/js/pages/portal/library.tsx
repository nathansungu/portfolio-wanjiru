import { EmptyState } from '@/components/empty-state';
import { BookOpen } from 'lucide-react';
import { Head } from '@inertiajs/react';
import { BookCover } from '@/components/site/book-cover';
import { Button } from '@/components/ui/button';
import { download } from '@/routes/portal/library';
import { index as shopIndex } from '@/routes/shop';
import type { Book } from '@/types/shop';

export default function Library({ library }: { library: Book[] }) {
    return (
        <>
            <Head title="My library" />
            <h1 className="mb-4 text-3xl">My library</h1>
            {library.length === 0 ? (
                <EmptyState
                    icon={BookOpen}
                    title="No books yet"
                    text="Books you buy appear here, ready to download any time."
                    action={{ label: 'Visit the shop', href: shopIndex() }}
                />
            ) : (
                <ul className="grid gap-3 sm:grid-cols-2">
                    {library.map((b) => (
                        <li
                            key={b.id}
                            className="flex items-center gap-4 rounded-lg border bg-card p-3"
                        >
                            <BookCover
                                book={b}
                                variant="thumb"
                                className="w-10 shrink-0"
                            />
                            <div className="mr-auto">
                                <b>{b.title}</b>
                                <div className="text-sm text-muted-foreground">
                                    {b.pages} pages · PDF
                                </div>
                            </div>
                            {b.hasFile ? (
                                <Button asChild variant="outline" size="sm">
                                    <a href={download(b.slug).url}>Download</a>
                                </Button>
                            ) : (
                                <span className="text-sm text-muted-foreground">
                                    File coming soon
                                </span>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}
