import { Link } from '@inertiajs/react';
import { Container } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { book } from '@/routes';

export function CtaBand({
    title = 'Ready to talk numbers?',
    text = 'Book a free 30-minute intro call. No obligation.',
}: {
    title?: string;
    text?: string;
}) {
    return (
        <section className="bg-header py-14 text-center text-header-foreground">
            <Container>
                <h2 className="mb-2 text-3xl text-white">{title}</h2>
                <p className="mx-auto mb-5 text-white/80">{text}</p>
                <Button asChild variant="brand" size="lg">
                    <Link href={book()}>Book a consultation</Link>
                </Button>
            </Container>
        </section>
    );
}
