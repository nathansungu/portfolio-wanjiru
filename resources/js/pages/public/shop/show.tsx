import { Seo } from '@/components/site/seo';
import { Link, router, usePage } from '@inertiajs/react';
import { BookCover } from '@/components/site/book-cover';
import { Container, Eyebrow } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { formatKes } from '@/lib/format';
import { dashboard } from '@/routes';
import { add, index as cartIndex } from '@/routes/portal/cart';
import { index, start } from '@/routes/shop';
import type { Book } from '@/types/shop';

export default function BookPage({ book }: { book: Book }) {
    const { auth } = usePage().props;
    const user = auth.user as unknown as { id: number } | null;

    return (
        <>
            <Seo />
            <Container className="grid gap-9 py-12 md:grid-cols-[280px_1fr]">
                <div className="group grid place-items-center self-start rounded-lg bg-muted/60 px-6 py-10">
                    <BookCover
                        book={book}
                        variant="3d"
                        sizes="208px"
                        priority
                        className="w-full max-w-52"
                    />
                </div>
                <div>
                    <p className="mb-3">
                        <Link
                            href={index()}
                            className="text-brand-strong underline"
                        >
                            Back to shop
                        </Link>
                    </p>
                    <Eyebrow>{book.category}</Eyebrow>
                    <h1 className="mb-3 text-4xl">{book.title}</h1>
                    <p className="mb-4">{book.description}</p>
                    <p className="mb-2 text-sm text-muted-foreground">
                        {book.pages} pages · PDF download
                    </p>
                    <h2 className="mb-2 text-xl">What is inside</h2>
                    <ul className="mb-5 list-disc pl-5">
                        {book.inclusions.map((i) => (
                            <li key={i}>{i}</li>
                        ))}
                    </ul>
                    <p className="mb-4 font-serif text-3xl font-semibold text-primary">
                        {formatKes(book.priceKes)}
                    </p>

                    {book.owned ? (
                        <Button asChild variant="outline">
                            <Link href={dashboard()}>
                                In your library: open My account
                            </Link>
                        </Button>
                    ) : book.inCart ? (
                        <Button asChild variant="brand">
                            <Link href={cartIndex()}>Go to cart</Link>
                        </Button>
                    ) : user ? (
                        <Button
                            variant="brand"
                            onClick={() =>
                                router.post(
                                    add(book.slug).url,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Add to cart
                        </Button>
                    ) : (
                        <Button asChild variant="brand">
                            <Link href={start(book.slug)}>
                                Log in to add to cart
                            </Link>
                        </Button>
                    )}
                </div>
            </Container>
        </>
    );
}
