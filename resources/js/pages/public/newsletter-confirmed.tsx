import { Seo } from '@/components/site/seo';
import { Link } from '@inertiajs/react';
import { Container } from '@/components/site/container';
import { Button } from '@/components/ui/button';

export default function NewsletterConfirmed({
    download,
}: {
    download: { title: string; url: string } | null;
}) {
    return (
        <>
            <Seo />
            <Container className="max-w-140 py-16 text-center">
                <h1 className="mb-3 text-3xl">You are subscribed</h1>
                <p className="mb-5">
                    Thank you for confirming. You will now receive our tax tips
                    and updates.
                </p>
                {download && (
                    <div className="mb-6 rounded-xl border bg-card p-5">
                        <p className="mb-3">
                            Here is your free download, <b>{download.title}</b>.
                            We also emailed you the link.
                        </p>
                        <Button asChild variant="brand">
                            <a href={download.url}>Download the PDF</a>
                        </Button>
                    </div>
                )}
                <Button asChild variant={download ? 'outline' : 'brand'}>
                    <Link href="/">Back to the site</Link>
                </Button>
            </Container>
        </>
    );
}
