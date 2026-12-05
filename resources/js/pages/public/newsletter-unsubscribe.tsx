import { Seo } from '@/components/site/seo';
import { useForm } from '@inertiajs/react';
import { Container } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { store } from '@/routes/newsletter/unsubscribe';

export default function NewsletterUnsubscribe({
    token,
    done,
}: {
    token: string;
    done: boolean;
}) {
    const form = useForm({});

    return (
        <>
            <Seo />
            <Container className="max-w-140 py-16 text-center">
                {done ? (
                    <>
                        <h1 className="mb-3 text-3xl">You are unsubscribed</h1>
                        <p>You will not receive any more newsletters.</p>
                    </>
                ) : (
                    <>
                        <h1 className="mb-3 text-3xl">Unsubscribe</h1>
                        <p className="mb-5">
                            Stop receiving newsletters and promotions?
                        </p>
                        <Button
                            variant="brand"
                            disabled={form.processing}
                            onClick={() => form.post(store.url(token))}
                        >
                            Yes, unsubscribe me
                        </Button>
                    </>
                )}
            </Container>
        </>
    );
}
