import { Link } from '@inertiajs/react';
import { Container } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { book } from '@/routes';

/** The banner master is saved 1600px wide; the WebP copies stop at 960. */
const BANNER_MASTER_WIDTH = 1600;

export function CtaBand({
    title = 'Ready to talk numbers?',
    text = 'Book a free 30-minute intro call. No obligation.',
    imageUrl = null,
    imageSrcSet = null,
}: {
    title?: string;
    text?: string;
    /** Optional background photo (the owner's home banner), under a dark overlay. */
    imageUrl?: string | null;
    imageSrcSet?: string | null;
}) {
    return (
        <section className="relative isolate overflow-hidden bg-header py-14 text-center text-header-foreground md:py-20">
            {imageUrl && (
                <>
                    <img
                        src={imageUrl}
                        srcSet={
                            imageSrcSet
                                ? `${imageSrcSet}, ${imageUrl} ${BANNER_MASTER_WIDTH}w`
                                : undefined
                        }
                        sizes="100vw"
                        alt=""
                        loading="lazy"
                        decoding="async"
                        className="absolute inset-0 -z-20 size-full object-cover"
                    />
                    {/* Keeps the white text readable on any photo (WCAG contrast). */}
                    <div
                        aria-hidden
                        className="absolute inset-0 -z-10 bg-linear-to-r from-header/95 via-header/85 to-header/70"
                    />
                </>
            )}
            <Container>
                <h2 className="mb-2 text-3xl text-white md:text-4xl">
                    {title}
                </h2>
                <p className="mx-auto mb-5 text-white/80">{text}</p>
                <Button asChild variant="brand" size="lg">
                    <Link href={book()}>Book a consultation</Link>
                </Button>
            </Container>
        </section>
    );
}
